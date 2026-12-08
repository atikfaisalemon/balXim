<?php

namespace App\Filament\Pages;

use App\Models\Pop;
use App\Models\Subscriber;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ConnectionLinkInfoPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationGroup = 'REPORTS';

    protected static ?string $navigationLabel = 'Conn Link Info';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.connection-link-info-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('connection_link_info', $user->hasActionPermission('link_info_edit'))) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Subscriber::visibleTo(Auth::user())->with(['pop', 'box', 'onu', 'package'])->latest('id'))
            ->columns([
                Tables\Columns\TextColumn::make('customer_id')->label('Customer ID')->weight('bold')->color('primary')->searchable(),
                Tables\Columns\TextColumn::make('name')->label('First Name')->searchable(),
                Tables\Columns\TextColumn::make('pppoe_username')->label('User Name')->searchable()->fontFamily('mono'),
                Tables\Columns\TextColumn::make('phone')->label('Mobile No')->searchable(),
                Tables\Columns\TextColumn::make('address')->label('Address')->limit(20)->default('-'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('ST')
                    ->colors(['success' => 'active', 'danger' => 'expired', 'warning' => 'disabled']),
                Tables\Columns\TextColumn::make('onu.last_rx_power')
                    ->label('LS (dBm)')
                    ->default(fn (Subscriber $r) => $r->onu?->last_rx_power ? "{$r->onu->last_rx_power}" : '-'),
                Tables\Columns\TextColumn::make('balance')->label('Balance')->money('BDT'),
                Tables\Columns\TextColumn::make('connection_type')->label('Connection Type')->default('Home PPPoE'),
                Tables\Columns\TextColumn::make('pop.uplink_type')->label('Cable ID')->default('24-Core ADSS'),
                Tables\Columns\TextColumn::make('pop.core_color')->label('Cable Core / Color')->default('Blue Core 1'),
                Tables\Columns\TextColumn::make('pop.uplink_length')->label('Length/Distance')->default(fn (Subscriber $r) => ($r->pop?->uplink_length ?? 350).'m'),
                Tables\Columns\TextColumn::make('box.name')->label('Box/VLAN')->default('-'),
                Tables\Columns\TextColumn::make('onu.name')->label('CPE / ONU')->default(fn (Subscriber $r) => $r->onu?->name ?? 'Standard ONU'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('pop_id')
                    ->label('POP')
                    ->options(fn () => Auth::user()->isMainPop()
                        ? Pop::pluck('name', 'id')
                        : Auth::user()->operatorZone()?->customerPops()->pluck('name', 'id') ?? []),
            ]);
    }
}
