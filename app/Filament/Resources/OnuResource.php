<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OnuResource\Pages;
use App\Models\Onu;
use App\Services\OltService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class OnuResource extends Resource
{
    protected static ?string $model = Onu::class;

    protected static ?string $navigationIcon = 'heroicon-o-variable';

    protected static ?string $navigationGroup = 'FTTH';

    protected static ?string $navigationLabel = 'Unified Ports / ONUs';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return (Auth::user()?->hasPopPermission('manage_olts') || Auth::user()?->hasMenuPermission('olt_sw')) ?? false;
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->isMainPop() ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->isMainPop() ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return Auth::user()?->isMainPop() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('PON Assignment')
                    ->schema([
                        Forms\Components\Select::make('olt_id')
                            ->label('Connected OLT')
                            ->relationship('olt', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('subscriber_id')
                            ->label('Assigned Customer / Subscriber')
                            ->relationship('subscriber', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\TextInput::make('pon_port')
                            ->label('PON Port')
                            ->placeholder('e.g. EPON0/1 or GPON0/1/1')
                            ->required(),
                        Forms\Components\TextInput::make('onu_id')
                            ->label('ONU / ONT ID')
                            ->numeric()
                            ->default(1)
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('ONU Hardware')
                    ->schema([
                        Forms\Components\TextInput::make('mac_or_sn')
                            ->label('MAC / Serial Number')
                            ->placeholder('e.g. E067.B3A1.2290 or HWTC992837'),
                        Forms\Components\TextInput::make('name')
                            ->label('Device Name / Label')
                            ->placeholder('e.g. BDCOM 1004TB or VSOL V2801'),
                    ])->columns(2),

                Forms\Components\Section::make('Latest Optical Power Readings')
                    ->schema([
                        Forms\Components\TextInput::make('last_rx_power')
                            ->label('RX Optical Power (dBm)')
                            ->suffix('dBm')
                            ->disabled(),
                        Forms\Components\TextInput::make('last_tx_power')
                            ->label('TX Optical Power (dBm)')
                            ->suffix('dBm')
                            ->disabled(),
                        Forms\Components\TextInput::make('status')
                            ->label('Signal Status')
                            ->disabled(),
                        Forms\Components\DateTimePicker::make('last_checked_at')
                            ->label('Last Checked At')
                            ->disabled(),
                    ])->columns(4),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('subscriber.name')
                    ->label('Customer')
                    ->searchable()
                    ->placeholder('Unassigned / Spare')
                    ->description(fn (Onu $record): string => $record->subscriber ? ($record->subscriber->pppoe_username.' | '.$record->subscriber->phone) : 'No user'),
                Tables\Columns\TextColumn::make('olt.name')
                    ->label('OLT')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('pon_port')
                    ->label('PON Port & ID')
                    ->formatStateUsing(fn (Onu $record): string => "{$record->pon_port}:{$record->onu_id}")
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('mac_or_sn')
                    ->label('MAC / SN')
                    ->searchable()
                    ->copyable()
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('last_rx_power')
                    ->label('RX Optical Power')
                    ->formatStateUsing(fn (?string $state): string => $state !== null ? "{$state} dBm" : 'No Data')
                    ->weight('bold')
                    ->badge()
                    ->color(function (Onu $record): string {
                        return match ($record->getLaserHealth()) {
                            'good' => 'success',
                            'warning' => 'warning',
                            'critical' => 'danger',
                            default => 'gray',
                        };
                    })
                    ->description(function (Onu $record): string {
                        return match ($record->getLaserHealth()) {
                            'good' => 'Optimal Signal',
                            'warning' => 'High Attenuation',
                            'critical' => 'Critical Loss',
                            default => 'Pending Check',
                        };
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'online' => 'success',
                        'offline' => 'gray',
                        'los' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('last_checked_at')
                    ->label('Last Checked')
                    ->since()
                    ->placeholder('Never'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('olt_id')
                    ->label('OLT')
                    ->relationship('olt', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'online' => 'Online',
                        'offline' => 'Offline',
                        'los' => 'Loss of Signal (LOS)',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('checkLaser')
                    ->label('Check Laser')
                    ->icon('heroicon-o-bolt')
                    ->color('warning')
                    ->action(function (Onu $record, OltService $oltService) {
                        $result = $oltService->checkLaserPower($record);

                        if ($result['success']) {
                            $health = $result['health'];
                            Notification::make()
                                ->title("Laser Power: {$result['rx_power']} dBm ({$health['label']})")
                                ->body("TX: {$result['tx_power']} dBm | {$health['description']}")
                                ->color($health['color'])
                                ->duration(8000)
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Laser Check Failed')
                                ->body($result['message'])
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->recordAction(Tables\Actions\ViewAction::class)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOnus::route('/'),
            'create' => Pages\CreateOnu::route('/create'),
            'edit' => Pages\EditOnu::route('/{record}/edit'),
        ];
    }
}
