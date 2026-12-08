<?php

namespace App\Filament\Pages;

use App\Services\PanelDashboardService;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class LoginMessagesPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'DASHBOARD';

    protected static ?string $navigationLabel = 'Login Msg';

    protected static ?string $title = 'Login Messages';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.login-messages-page';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasZoneMenuLinkPermission('login_messages') ?? false;
    }

    public function table(Table $table): Table
    {
        abort_unless(static::canAccess(), 403);

        return $table
            ->query(app(PanelDashboardService::class)->subscribers(auth()->user())->with('router:id,name')->whereNotNull('last_seen_online'))
            ->defaultSort('last_seen_online', 'desc')
            ->columns([
                TextColumn::make('last_seen_online')->label('Last Seen Online')->dateTime()->sortable(),
                TextColumn::make('pppoe_username')->label('Username')->searchable(),
                TextColumn::make('name')->label('Customer Name')->searchable(),
                TextColumn::make('router.name')->label('Router'),
                TextColumn::make('mac_address')->label('MAC Address'),
            ])
            ->emptyStateHeading('No subscriber connections recorded');
    }
}
