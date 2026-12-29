<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TicketResource\Pages;
use App\Models\Subscriber;
use App\Models\Ticket;
use App\Models\TicketTopic;
use App\Models\User;
use App\Services\PanelDashboardService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'TICKETS';

    protected static ?string $navigationLabel = 'List All Tickets';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('list_tickets', $user->hasActionPermission('create_ticket') || $user->hasActionPermission('close_ticket'))) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();

        return $user && ! $user->isMainPop()
            ? app(PanelDashboardService::class)->tickets($user)
            : parent::getEloquentQuery();
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        return $user?->hasActionPermission('create_ticket') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Ticket Details')
                    ->schema([
                        Forms\Components\Select::make('subscriber_id')
                            ->label('Customer')
                            ->relationship('subscriber', 'name', fn (Builder $query) => $query->visibleTo(Auth::user()))
                            ->searchable()
                            ->preload()
                            ->getSearchResultsUsing(fn (string $search): array => Subscriber::visibleTo(Auth::user())
                                ->where(fn (Builder $customers): Builder => $customers->whereLike('name', "%{$search}%")
                                    ->orWhereLike('pppoe_username', "%{$search}%")
                                    ->orWhereLike('phone', "%{$search}%")
                                    ->orWhereLike('customer_id', "%{$search}%"))
                                ->limit(20)
                                ->get()
                                ->mapWithKeys(fn ($sub) => [$sub->id => ($sub->is_vip ? '[⭐ VIP] ' : ($sub->is_free ? '[FREE] ' : ''))."{$sub->name} ({$sub->pppoe_username}) - {$sub->phone}"])
                                ->toArray()
                            )
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $sub = Subscriber::visibleTo(Auth::user())->find($state);
                                    if ($sub?->is_vip) {
                                        $set('priority', 'high');
                                    }
                                }
                            })
                            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (! Subscriber::visibleTo(Auth::user())->whereKey($value)->exists()) {
                                    $fail('Select a customer from your panel.');
                                }
                            })
                            ->required(),
                        Forms\Components\Select::make('topic_id')
                            ->label('Complain Type / Topic')
                            ->options(TicketTopic::where('is_active', true)->pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(fn ($state, callable $set) => $set('topic_name', TicketTopic::find($state)?->name)),
                        Forms\Components\Hidden::make('topic_name'),
                        Forms\Components\Select::make('assigned_to')
                            ->label('Assigned To')
                            ->options(fn () => User::where('status', 'active')
                                ->when(! Auth::user()->isMainPop(), fn (Builder $staff) => $staff->visibleTo(Auth::user()))
                                ->pluck('name', 'id'))
                            ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                            ->searchable(),
                        Forms\Components\Select::make('priority')
                            ->options([
                                'low' => 'Low',
                                'medium' => 'Medium',
                                'high' => 'High',
                                'urgent' => 'Urgent',
                            ])
                            ->default('medium')
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->options([
                                'open' => 'Open',
                                'in_progress' => 'In Progress',
                                'resolved' => 'Resolved',
                                'closed' => 'Closed',
                            ])
                            ->default('open')
                            ->required(),
                        Forms\Components\Textarea::make('details')
                            ->label('Complain Details')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('instructions')
                            ->label('Internal Technical Instructions')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->header(view('filament.hooks.responsive-table-columns'))
            ->columns([
                Tables\Columns\TextColumn::make('ticket_number')
                    ->label('TKT #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary'),
                Tables\Columns\TextColumn::make('subscriber.name')
                    ->label('Customer')
                    ->placeholder('General / Unassigned')
                    ->extraHeaderAttributes(['class' => 'responsive-table-identity'])
                    ->extraCellAttributes(['class' => 'responsive-table-identity'])
                    ->wrap()
                    ->description(fn (Ticket $record): string => "{$record->subscriber?->pppoe_username} | {$record->subscriber?->phone}")
                    ->searchable(['name', 'pppoe_username', 'phone'])
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('topic_name')
                    ->label('Type')
                    ->default(fn (Ticket $record) => $record->topic?->name ?? 'Complain')
                    ->colors([
                        'danger' => fn ($state) => str_contains(strtolower((string) $state), 'red') || str_contains(strtolower((string) $state), 'loss'),
                        'warning' => fn ($state) => str_contains(strtolower((string) $state), 'slow'),
                        'info' => fn ($state) => true,
                    ]),
                Tables\Columns\TextColumn::make('assignee.name')
                    ->label('Assigned To')
                    ->default('Unassigned')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                Tables\Columns\TextColumn::make('details')
                    ->label('Details')
                    ->limit(25)
                    ->tooltip(fn (Ticket $record): string => $record->details ?? ''),
                Tables\Columns\TextColumn::make('last_comment')
                    ->label('Last Comment')
                    ->limit(20)
                    ->default('-')
                    ->tooltip(fn (Ticket $record): string => $record->last_comment ?? '-'),
                Tables\Columns\TextColumn::make('subscriber.box.name')
                    ->label('Box / vLan')
                    ->default('-'),
                Tables\Columns\TextColumn::make('subscriber.pop.name')
                    ->label('POP')
                    ->default('Main POP'),
                Tables\Columns\TextColumn::make('subscriber.address')
                    ->label('Addr')
                    ->limit(15)
                    ->default('-'),
                Tables\Columns\TextColumn::make('age')
                    ->label('Age')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('instructions')
                    ->label('Instructions')
                    ->limit(15)
                    ->default('-'),
                Tables\Columns\TextColumn::make('opener.name')
                    ->label('Open By')
                    ->default('System'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->extraHeaderAttributes(['class' => 'responsive-table-primary'])
                    ->extraCellAttributes(['class' => 'responsive-table-primary'])
                    ->colors([
                        'danger' => 'open',
                        'warning' => 'in_progress',
                        'success' => 'resolved',
                        'gray' => 'closed',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),
                Tables\Columns\TextColumn::make('closer.name')
                    ->label('Close By')
                    ->default('-'),
                Tables\Columns\TextColumn::make('closed_at')
                    ->label('Close Dt')
                    ->dateTime('d M Y, h:i A')
                    ->placeholder('-'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'open' => 'Open',
                        'in_progress' => 'In Progress',
                        'resolved' => 'Resolved',
                        'closed' => 'Closed',
                    ]),
                Tables\Filters\SelectFilter::make('topic_id')
                    ->label('Topic')
                    ->options(TicketTopic::pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('assigned_to')
                    ->label('Staff')
                    ->options(fn () => User::query()
                        ->when(! Auth::user()->isMainPop(), fn (Builder $staff) => $staff->visibleTo(Auth::user()))
                        ->pluck('name', 'id')),
            ])
            ->actions(Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('comment')
                    ->label('Comments')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('info')
                    ->modalHeading(fn (Ticket $record): string => "Ticket {$record->ticket_number} - Comments")
                    ->form([
                        Forms\Components\Placeholder::make('customer_info')
                            ->label('Customer')
                            ->content(fn (Ticket $record): string => "{$record->subscriber?->name} ({$record->subscriber?->pppoe_username}) - Issue: {$record->details}"),
                        Forms\Components\Textarea::make('new_comment')
                            ->label('Add New Comment')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Ticket $record, array $data): void {
                        $user = Auth::user();
                        $record->comments()->create([
                            'user_id' => $user?->id,
                            'comment' => $data['new_comment'],
                        ]);
                        $record->update([
                            'last_comment' => $data['new_comment'],
                        ]);

                        Notification::make()
                            ->title('Comment Added')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('close_ticket')
                    ->label('Close')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Ticket $record): bool => $record->status !== 'closed')
                    ->authorize(fn (): bool => Auth::user()?->hasActionPermission('close_ticket') ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Resolve and Close Ticket')
                    ->form([
                        Forms\Components\Textarea::make('resolution_note')
                            ->label('Resolution Note')
                            ->placeholder('Describe what was done to resolve the issue...')
                            ->required(),
                    ])
                    ->action(function (Ticket $record, array $data): void {
                        $user = Auth::user();
                        $record->close($user, $data['resolution_note']);

                        Notification::make()
                            ->title("Ticket {$record->ticket_number} Closed")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\EditAction::make(),
            ])->extraAttributes(['aria-label' => 'Ticket actions']))
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTickets::route('/'),
            'create' => Pages\CreateTicket::route('/create'),
            'edit' => Pages\EditTicket::route('/{record}/edit'),
        ];
    }
}
