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

        return ($user?->isMainPop() || $user?->hasMenuPermission('sms') || $user?->hasActionPermission('sms_send') || $user?->hasActionPermission('sms_to_all')) ?? false;
    }

    public ?array $data = [];

    public int $estimatedRecipients = 0;

    public function mount(): void
    {
        $this->form->fill([
            'target_group' => 'all_active',
            'is_unicode' => false,
        ]);
        $this->updateRecipientEstimate('all_active');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Campaign Audience')
                    ->schema([
                        Forms\Components\Select::make('target_group')
                            ->label('Target Audience Group')
                            ->options([
                                'all_active' => 'All Active Customers',
                                'all_due' => 'All Due / Expired Customers',
                                'pop' => 'Customers in Specific POP',
                                'zone' => 'Customers in Specific Zone',
                                'custom_numbers' => 'Custom Mobile Numbers (Direct)',
                            ])
                            ->default('all_active')
                            ->reactive()
                            ->afterStateUpdated(fn ($state) => $this->updateRecipientEstimate($state))
                            ->required(),
                        Forms\Components\Select::make('pop_id')
                            ->label('Select POP')
                            ->options(Pop::pluck('name', 'id'))
                            ->visible(fn (callable $get) => $get('target_group') === 'pop')
                            ->reactive()
                            ->afterStateUpdated(fn ($state) => $this->updateRecipientEstimate('pop', $state)),
                        Forms\Components\Select::make('zone_id')
                            ->label('Select Zone')
                            ->options(Zone::pluck('name', 'id'))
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

    public function updateRecipientEstimate(string $group, $id = null): void
    {
        if ($group === 'all_active') {
            $this->estimatedRecipients = Subscriber::where('status', 'active')->count();
        } elseif ($group === 'all_due') {
            $this->estimatedRecipients = Subscriber::where('balance', '<', 0)->orWhere('status', 'expired')->count();
        } elseif ($group === 'pop') {
            $this->estimatedRecipients = Subscriber::where('pop_id', $id)->count();
        } elseif ($group === 'zone') {
            $this->estimatedRecipients = Subscriber::where('zone_id', $id)->count();
        } else {
            $this->estimatedRecipients = 0;
        }
    }

    public function sendCampaign(): void
    {
        $formData = $this->form->getState();
        $msg = $formData['message'];
        $group = $formData['target_group'];

        $subscribers = collect();

        if ($group === 'all_active') {
            $subscribers = Subscriber::where('status', 'active')->get();
        } elseif ($group === 'all_due') {
            $subscribers = Subscriber::where('balance', '<', 0)->orWhere('status', 'expired')->get();
        } elseif ($group === 'pop' && ! empty($formData['pop_id'])) {
            $subscribers = Subscriber::where('pop_id', $formData['pop_id'])->get();
        } elseif ($group === 'zone' && ! empty($formData['zone_id'])) {
            $subscribers = Subscriber::where('zone_id', $formData['zone_id'])->get();
        }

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
