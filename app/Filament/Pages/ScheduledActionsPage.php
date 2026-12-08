<?php

namespace App\Filament\Pages;

use App\Models\ScheduledAction;
use App\Models\Subscriber;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ScheduledActionsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'USERS';

    protected static ?string $navigationLabel = 'Schedule Actions';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.scheduled-actions-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('scheduled_actions')) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ScheduledAction::query()
                ->whereHas('subscriber', fn (Builder $customers): Builder => $customers->visibleTo(Auth::user()))
                ->latest('id'))
            ->headerActions([
                Tables\Actions\Action::make('schedule_action')
                    ->label('Schedule New Action')
                    ->icon('heroicon-o-plus')
                    ->form([
                        Forms\Components\Select::make('subscriber_id')
                            ->label('Target Customer')
                            ->options(fn () => Subscriber::visibleTo(Auth::user())->orderBy('pppoe_username')->pluck('pppoe_username', 'id'))
                            ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('action')
                            ->label('Scheduled Job Action')
                            ->options([
                                'Disconnect' => 'Auto-Disconnect (Payment Due)',
                                'Change Package' => 'Upgrade / Downgrade Package',
                                'Reconnect' => 'Auto-Reconnect',
                                'Apply Discount' => 'Apply Special Discount',
                            ])
                            ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                            ->required(),
                        Forms\Components\DatePicker::make('scheduled_date')
                            ->label('Execution Date')
                            ->default(now()->addDays(3))
                            ->required(),
                        Forms\Components\Textarea::make('remarks')
                            ->label('Remarks / Reason')
                            ->rows(2),
                    ])
                    ->action(function (array $data): void {
                        ScheduledAction::create([
                            'subscriber_id' => $data['subscriber_id'],
                            'action' => $data['action'],
                            'scheduled_date' => $data['scheduled_date'],
                            'remarks' => $data['remarks'] ?? null,
                            'status' => 'Pending',
                            'entry_by' => Auth::id(),
                        ]);

                        Notification::make()
                            ->title('Action Scheduled Successfully')
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('subscriber.name')
                    ->label('Customer')
                    ->description(fn (ScheduledAction $r): string => $r->subscriber?->pppoe_username ?? '')
                    ->searchable(),
                Tables\Columns\BadgeColumn::make('action')
                    ->label('Action')
                    ->colors([
                        'danger' => 'Disconnect',
                        'info' => 'Change Package',
                        'success' => 'Reconnect',
                    ]),
                Tables\Columns\TextColumn::make('scheduled_date')
                    ->label('Schedule Date')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'Pending',
                        'success' => 'Executed',
                        'danger' => 'Failed',
                    ]),
                Tables\Columns\TextColumn::make('remarks')->label('Remarks')->default('-'),
                Tables\Columns\TextColumn::make('entryUser.name')->label('Entry By')->default('System'),
            ])
            ->actions([
                Tables\Actions\Action::make('execute_now')
                    ->label('Execute Now')
                    ->icon('heroicon-o-bolt')
                    ->color('primary')
                    ->visible(fn (ScheduledAction $r): bool => $r->status === 'Pending')
                    ->requiresConfirmation()
                    ->action(function (ScheduledAction $record) {
                        $record->update(['status' => 'Executed']);
                        Notification::make()->title('Scheduled job executed')->success()->send();
                    }),
            ]);
    }
}
