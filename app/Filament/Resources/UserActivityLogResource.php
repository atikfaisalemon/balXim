<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserActivityLogResource\Pages;
use App\Models\Pop;
use App\Models\User;
use App\Models\UserActivityLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UserActivityLogResource extends Resource
{
    protected static ?string $model = UserActivityLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-finger-print';

    protected static ?string $navigationGroup = 'USERS';

    protected static ?string $navigationLabel = 'User Activity Log';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('activity_log')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        $query = parent::getEloquentQuery();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $query->where(fn (Builder $entries) => $entries
            ->whereHas('user', fn (Builder $staff) => $staff->visibleTo($user))
            ->when($user->isMainPop(), fn (Builder $main) => $main->orWhereNull('user_id')));

        if (! $user->isMainPop()) {
            $query->where(fn (Builder $entries) => $entries->whereNull('subscriber_id')
                ->orWhereHas('subscriber', fn (Builder $subscriber) => $subscriber->visibleTo($user)));
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('action')->disabled(),
                Forms\Components\TextInput::make('module')->disabled(),
                Forms\Components\Textarea::make('remarks')->disabled()->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('subscriber.customer_id')
                    ->label('Customer ID/Uname')
                    ->description(fn (UserActivityLog $r): string => $r->subscriber?->pppoe_username ?? '-')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('subscriber.status')
                    ->label('Status')
                    ->default('active')
                    ->colors(['success' => 'active', 'danger' => 'expired']),
                Tables\Columns\TextColumn::make('action')
                    ->label('Action')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                Tables\Columns\TextColumn::make('remarks')
                    ->label('Remarks')
                    ->limit(25)
                    ->tooltip(fn (UserActivityLog $r): string => $r->remarks ?? '-'),
                Tables\Columns\TextColumn::make('balance')
                    ->label('Balance')
                    ->money('BDT')
                    ->default('-'),
                Tables\Columns\TextColumn::make('rate')
                    ->label('Rate')
                    ->money('BDT')
                    ->default('-'),
                Tables\Columns\TextColumn::make('subscriber.address')
                    ->label('Addr')
                    ->limit(15)
                    ->default('-'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount')
                    ->money('BDT')
                    ->default('-'),
                Tables\Columns\TextColumn::make('old_value')
                    ->label('Old Value')
                    ->limit(15)
                    ->default('-'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('User / Actor')
                    ->default('System / SuperAdmin')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                Tables\Columns\TextColumn::make('pop.name')
                    ->label('POP')
                    ->default('Main POP'),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('R IP')
                    ->fontFamily('mono')
                    ->default('127.0.0.1'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Staff / Actor')
                    ->options(fn () => User::visibleTo(Auth::user())->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('pop_id')
                    ->label('POP')
                    ->options(fn () => Auth::user()->isMainPop()
                        ? Pop::where('is_main', true)->pluck('name', 'id')
                        : Auth::user()->operatorZone()?->customerPops()->pluck('name', 'id') ?? []),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUserActivityLogs::route('/'),
        ];
    }
}
