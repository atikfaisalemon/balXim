<?php

namespace App\Filament\Pages;

use App\Models\Olt;
use App\Models\OltTrap;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class OltTrapsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationGroup = 'FTTH';

    protected static ?string $navigationLabel = 'OLT Traps';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.olt-traps-page';

    public static function canAccess(): bool
    {
        return (Auth::user()?->hasPopPermission('manage_olts') || Auth::user()?->hasMenuPermission('olt_sw')) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(OltTrap::query()->latest('id'))
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Date')->dateTime('d M Y, h:i:s A')->sortable(),
                Tables\Columns\TextColumn::make('olt.name')->label('Switch / OLT')->default('Core OLT'),
                Tables\Columns\TextColumn::make('pon_port')->label('Port')->default('EPON0/1'),
                Tables\Columns\BadgeColumn::make('severity')
                    ->label('Status')
                    ->colors([
                        'danger' => 'critical',
                        'warning' => 'warning',
                        'info' => 'normal',
                    ]),
                Tables\Columns\TextColumn::make('trap_type')->label('Trap Event')->weight('bold'),
                Tables\Columns\TextColumn::make('info')->label('Info')->limit(40)->tooltip(fn (OltTrap $r): string => $r->info ?? ''),
                Tables\Columns\TextColumn::make('mac_address')->label('MAC')->default('-'),
                Tables\Columns\TextColumn::make('serial_number')->label('SL#')->default('-'),
                Tables\Columns\IconColumn::make('is_online')->label('Online')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('olt_id')
                    ->label('OLT Switch')
                    ->options(Olt::pluck('name', 'id')),
            ]);
    }
}
