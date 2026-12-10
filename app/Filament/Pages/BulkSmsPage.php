<?php

namespace App\Filament\Pages;

use App\Models\Pop;
use App\Models\SmsLog;
use App\Models\SmsTemplate;
use App\Models\Subscriber;
use App\Models\Zone;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class BulkSmsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $navigationGroup = 'SMS';

    protected static ?string $navigationLabel = 'Send SMS';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.bulk-sms-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user?->hasZoneMenuLinkPermission('send_sms', $user->hasAnyActionPermission('sms_send', 'sms_to_all')) ?? false;
    }

    public ?array $data = [];

    public int $estimatedRecipients = 0;

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill([
            'target_group' => array_key_first($this->audienceOptions()),
            'is_unicode' => false,
        ]);
        if ($this->data['target_group'] !== null) {
            $this->updateRecipientEstimate($this->data['target_group']);
        }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Campaign Audience')
                    ->schema([
                        Forms\Components\Select::make('target_group')
                            ->label('Target Audience Group')
                            ->options(fn (): array => $this->audienceOptions())
                            ->in(fn (): array => array_keys($this->audienceOptions()))
                            ->reactive()
                            ->afterStateUpdated(fn ($state) => $this->updateRecipientEstimate($state))
                            ->required(),
                        Forms\Components\Select::make('pop_id')
                            ->label('Select POP')
                            ->options(fn () => Pop::whereIn('id', Subscriber::visibleTo(Auth::user())->select('pop_id'))->pluck('name', 'id'))
                            ->visible(fn (callable $get) => $get('target_group') === 'pop')
                            ->reactive()
                            ->afterStateUpdated(fn ($state) => $this->updateRecipientEstimate('pop', $state)),
                        Forms\Components\Select::make('zone_id')
                            ->label('Select Zone')
                            ->options(fn () => Zone::whereIn('id', Subscriber::visibleTo(Auth::user())->select('zone_id'))->pluck('name', 'id'))
                            ->visible(fn (callable $get) => $get('target_group') === 'zone')
                            ->reactive()
                            ->afterStateUpdated(fn ($state) => $this->updateRecipientEstimate('zone', $state)),
                        Forms\Components\Textarea::make('custom_numbers')
                            ->label('Custom Numbers (Comma or newline separated)')
                            ->placeholder("01700000000\n01800000000\n01900000000")
                            ->visible(fn (callable $get) => $get('target_group') === 'custom_numbers')
                            ->rows(3),
                    ])->columns(2),

                Forms\Components\Section::make('Message Compose')
                    ->schema([
                        Forms\Components\Select::make('template_id')
                            ->label('Load Predefined Template')
                            ->options(SmsTemplate::pluck('name', 'id'))
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $tmpl = SmsTemplate::find($state);
                                    if ($tmpl) {
                                        $set('message', $tmpl->message);
                                        $set('is_unicode', $tmpl->is_unicode);
                                    }
                                }
                            }),
                        Forms\Components\Toggle::make('is_unicode')
                            ->label('Unicode Mode (Bengali/Unicode)')
                            ->default(false),
                        Forms\Components\Textarea::make('message')
                            ->label('SMS Text Message *')
                            ->rows(4)
                            ->required()
                            ->helperText('Placeholders: #CUSTOMER_ID#, #EXPIRY_DATE#, #DUE+RATE#, #AMOUNT#')
                            ->columnSpanFull(),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function updateRecipientEstimate(?string $group, int|string|null $id = null): void
    {
        $this->estimatedRecipients = $group === null ? 0 : ($this->campaignSubscribers($group, $id)?->count() ?? 0);
    }

    /** @return array<string, string> */
    private function audienceOptions(): array
    {
        $user = Auth::user();
        $options = [];
        if ($user->hasActionPermission('sms_to_all')) {
            $options = ['all_active' => 'All Active Customers', 'all_due' => 'All Due / Expired Customers'];
        }
        if ($user->hasActionPermission('sms_send')) {
            $options += [
                'pop' => 'Customers in Specific POP',
                'zone' => 'Customers in Specific Zone',
                'custom_numbers' => 'Custom Mobile Numbers (Direct)',
            ];
        }

        return $options;
    }

    private function campaignSubscribers(string $group, int|string|null $id = null): ?Builder
    {
        if (! static::canAccess() || ! array_key_exists($group, $this->audienceOptions())) {
            return null;
        }

        $customers = Subscriber::visibleTo(Auth::user());

        return match ($group) {
            'all_active' => $customers->where('status', 'active'),
            'all_due' => $customers->where(fn (Builder $query) => $query->where('balance', '<', 0)->orWhere('status', 'expired')),
            'pop' => filled($id) ? $customers->where('pop_id', $id) : null,
            'zone' => filled($id) ? $customers->where('zone_id', $id) : null,
            default => null,
        };
    }

    public function sendCampaign(): void
    {
        abort_unless(static::canAccess(), 403);
        $formData = $this->form->getState();
        $msg = $formData['message'];
        $group = $formData['target_group'];

        abort_unless(array_key_exists($group, $this->audienceOptions()), 403);
        $subscribers = $this->campaignSubscribers($group, $formData['pop_id'] ?? $formData['zone_id'] ?? null)?->get() ?? collect();

        $sentCount = 0;
        foreach ($subscribers as $sub) {
            if ($sub->phone) {
                $rendered = str_replace(
                    ['#CUSTOMER_ID#', '#EXPIRY_DATE#', '#DUE+RATE#'],
                    [$sub->pppoe_username, $sub->expiry_date?->format('d-M-Y') ?? '', number_format($sub->due_amount + $sub->net_monthly_bill, 2)],
                    $msg
                );

                SmsLog::create([
                    'subscriber_id' => $sub->id,
                    'phone' => $sub->phone,
                    'message' => $rendered,
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
                $sentCount++;
            }
        }

        // Handle custom numbers
        if ($group === 'custom_numbers' && ! empty($formData['custom_numbers'])) {
            $numbers = preg_split('/[\r\n,]+/', $formData['custom_numbers']);
            foreach ($numbers as $num) {
                $cleanNum = trim($num);
                if (! empty($cleanNum)) {
                    SmsLog::create([
                        'phone' => $cleanNum,
                        'message' => $msg,
                        'status' => 'sent',
                        'sent_at' => now(),
                    ]);
                    $sentCount++;
                }
            }
        }

        Notification::make()
            ->title("SMS Dispatched to {$sentCount} Recipients")
            ->success()
            ->send();

        $this->redirect('/admin/sms-logs');
    }
}
