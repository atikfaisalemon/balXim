<?php

namespace App\Filament\Pages;

use App\Models\Subscriber;
use App\Models\Ticket;
use App\Models\TicketTopic;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class CreateTicketPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-plus-circle';

    protected static ?string $navigationGroup = 'TICKETS';

    protected static ?string $navigationLabel = 'Create Ticket';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.create-ticket-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user?->hasActionPermission('create_ticket') && $user->hasZoneMenuLinkPermission('add_ticket', default: true);
    }

    public ?array $data = [];

    public ?Subscriber $selectedSubscriber = null;

    public function mount(): void
    {
        $this->form->fill([
            'priority' => 'medium',
            'opened_by' => Auth::id(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Customer Selection')
                    ->description('Search customer by Username, Name, Phone, or Customer ID')
                    ->schema([
                        Forms\Components\Select::make('subscriber_id')
                            ->label('Client ID / Username *')
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => Subscriber::visibleTo(Auth::user())
                                ->where(fn (Builder $customers): Builder => $customers->whereLike('name', "%{$search}%")
                                    ->orWhereLike('pppoe_username', "%{$search}%")
                                    ->orWhereLike('phone', "%{$search}%")
                                    ->orWhereLike('customer_id', "%{$search}%"))
                                ->limit(25)
                                ->get()
                                ->mapWithKeys(fn ($sub) => [$sub->id => ($sub->is_vip ? '[⭐ VIP] ' : ($sub->is_free ? '[FREE] ' : ''))."[{$sub->customer_id}] {$sub->name} ({$sub->pppoe_username}) - {$sub->phone} - POP: ".($sub->pop?->name ?? 'Main')])
                                ->toArray()
                            )
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $this->selectedSubscriber = $state ? Subscriber::visibleTo(Auth::user())->with(['pop', 'package', 'box', 'onu'])->find($state) : null;
                                if ($this->selectedSubscriber?->is_vip) {
                                    $set('priority', 'high');
                                }
                            })
                            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (! Subscriber::visibleTo(Auth::user())->whereKey($value)->exists()) {
                                    $fail('Select a customer from your panel.');
                                }
                            })
                            ->required(),
                    ]),

                Forms\Components\Section::make('Issue Details & Assignment')
                    ->schema([
                        Forms\Components\Select::make('topic_id')
                            ->label('Complain Topic *')
                            ->options(TicketTopic::where('is_active', true)->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('assigned_to')
                            ->label('Assign To Staff')
                            ->options(fn () => User::where('status', 'active')
                                ->when(! Auth::user()->isMainPop(), fn (Builder $staff): Builder => $staff->visibleTo(Auth::user()))
                                ->pluck('name', 'id'))
                            ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                            ->searchable(),
                        Forms\Components\Select::make('priority')
                            ->label('Priority')
                            ->options([
                                'low' => 'Low',
                                'medium' => 'Medium',
                                'high' => 'High',
                                'urgent' => 'Urgent',
                            ])
                            ->default('medium')
                            ->required(),
                        Forms\Components\Textarea::make('details')
                            ->label('Problem Description / Complain Details *')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('instructions')
                            ->label('Technical Notes / Instructions for Field Staff')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(3),
            ])
            ->statePath('data');
    }

    public function submit(): void
    {
        abort_unless(static::canAccess(), 403);

        $formData = $this->form->getState();

        $topic = TicketTopic::find($formData['topic_id']);

        $ticket = Ticket::create([
            'subscriber_id' => $formData['subscriber_id'],
            'topic_id' => $formData['topic_id'],
            'topic_name' => $topic?->name,
            'assigned_to' => $formData['assigned_to'] ?? null,
            'opened_by' => Auth::id(),
            'priority' => $formData['priority'],
            'details' => $formData['details'],
            'instructions' => $formData['instructions'] ?? null,
            'status' => 'open',
        ]);

        Notification::make()
            ->title("Ticket Created Successfully: {$ticket->ticket_number}")
            ->success()
            ->send();

        $this->redirectRoute('filament.'.Auth::user()->assignedPanelId().'.resources.tickets.index');
    }
}
