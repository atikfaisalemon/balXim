<?php

namespace App\Filament\Pages;

use App\Models\Ticket;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class MyTicketsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $navigationGroup = 'TICKETS';

    protected static ?string $navigationLabel = 'List MY Ticket';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.my-tickets-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('list_my_tickets', $user->hasActionPermission('create_ticket') || $user->hasActionPermission('close_ticket'))) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Ticket::query()
                    ->where(function (Builder $query) {
                        $user = Auth::user();
                        if ($user) {
                            $query->where('assigned_to', $user->id)
                                ->orWhere('opened_by', $user->id);
                        }
                    })
            )
            ->columns([
                Tables\Columns\TextColumn::make('ticket_number')
                    ->label('TKT #')
                    ->weight('bold')
                    ->color('primary'),
                Tables\Columns\TextColumn::make('subscriber.name')
                    ->label('Customer')
                    ->description(fn (Ticket $record): string => "{$record->subscriber?->pppoe_username} | {$record->subscriber?->phone}"),
                Tables\Columns\BadgeColumn::make('topic_name')
                    ->label('Type')
                    ->default(fn (Ticket $record) => $record->topic?->name ?? 'Complain'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d M Y, h:i A'),
                Tables\Columns\TextColumn::make('details')
                    ->label('Details')
                    ->limit(30),
                Tables\Columns\TextColumn::make('last_comment')
                    ->label('Last Comment')
                    ->default('-'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('TKT Status')
                    ->colors([
                        'danger' => 'open',
                        'warning' => 'in_progress',
                        'success' => 'resolved',
                        'gray' => 'closed',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('resolve')
                    ->label('Mark Resolved')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Ticket $record): bool => in_array($record->status, ['open', 'in_progress']))
                    ->action(function (Ticket $record) {
                        $record->update(['status' => 'resolved']);
                        Notification::make()->title('Ticket marked as resolved')->success()->send();
                    }),
            ]);
    }
}
