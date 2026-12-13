<?php

namespace App\Filament\Resources;

use App\Filament\Pages\OltPortsPage;
use App\Filament\Resources\OltResource\Pages;
use App\Models\Olt;
use App\Services\OltService;
use App\Services\OltSnmpClient;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class OltResource extends Resource
{
    private const BRANDS = [
        'bdcom' => 'BDCOM',
        'vsol' => 'VSOL',
        'hsgq' => 'HSGQ',
        'hioso' => 'Hioso',
        'huawei' => 'Huawei SmartAX',
        'zte' => 'ZTE',
        'generic' => 'Generic EPON/GPON',
    ];

    protected static ?string $model = Olt::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationGroup = 'FTTH';

    protected static ?string $navigationLabel = 'List SW/OLT';

    protected static ?int $navigationSort = 1;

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
                Forms\Components\Section::make('OLT Hardware Specification')
                    ->description('Connection parameters for the Optical Line Terminal')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('OLT Name / Label')
                            ->placeholder('e.g. Core POP BDCOM OLT')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('brand')
                            ->label('Manufacturer / Brand')
                            ->options(self::BRANDS)
                            ->afterStateHydrated(fn (Forms\Components\Select $component, ?string $state) => $component->state($state === null ? null : strtolower($state)))
                            ->default('bdcom')
                            ->required(),
                        Forms\Components\TextInput::make('ip_address')
                            ->label('Management IP Address')
                            ->placeholder('10.10.10.2')
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active / Online')
                            ->default(true),
                    ])->columns(2),

                Forms\Components\Section::make('Telemetry & Management Credentials')
                    ->schema([
                        Forms\Components\TextInput::make('snmp_read_community')
                            ->label('Read-only SNMP Community')
                            ->password()
                            ->autocomplete('off')
                            ->maxLength(255)
                            ->afterStateHydrated(fn (Forms\Components\TextInput $component) => $component->state(null))
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('Leave blank to keep the current value. Use the eye button to check the saved community.')
                            ->suffixAction(
                                Forms\Components\Actions\Action::make('viewSnmpCommunity')
                                    ->label('View saved SNMP community')
                                    ->icon('heroicon-m-eye')
                                    ->authorize(fn (?Olt $record): bool => $record !== null && static::canEdit($record))
                                    ->disabled(fn (Forms\Components\Actions\Action $action): bool => ! $action->isAuthorized())
                                    ->fillForm(fn (Olt $record): array => ['current_community' => $record->snmpReadCommunity()])
                                    ->form([
                                        Forms\Components\TextInput::make('current_community')
                                            ->label('Current SNMP community')
                                            ->password()
                                            ->revealable()
                                            ->autocomplete('off')
                                            ->readOnly(),
                                    ])
                                    ->modalSubmitAction(false)
                                    ->modalCancelActionLabel('Close'),
                            ),
                        Forms\Components\TextInput::make('snmp_port')
                            ->label('SNMP Port')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(65535)
                            ->default(161)
                            ->helperText('Use the external UDP port when MikroTik forwards SNMP to this OLT.')
                            ->required(),
                        Forms\Components\Toggle::make('snmp_monitoring_enabled')
                            ->label('Automatic ONU monitoring')
                            ->helperText('Poll this OLT every five minutes using its management IP and read-only SNMP settings.')
                            ->default(false),
                        Forms\Components\TextInput::make('telnet_ssh_port')
                            ->label('Telnet / CLI Port')
                            ->numeric()
                            ->default(23),
                        Forms\Components\TextInput::make('username')
                            ->label('CLI Username')
                            ->placeholder('admin'),
                        Forms\Components\TextInput::make('password')
                            ->label('CLI Password')
                            ->password()
                            ->revealable(),
                        Forms\Components\Textarea::make('description')
                            ->label('Location / POP Notes')
                            ->placeholder('e.g. Central NOC, Rack 1, Slot 4')
                            ->columnSpanFull(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->header(view('filament.hooks.responsive-table-columns'))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('OLT Name')
                    ->extraHeaderAttributes(['class' => 'responsive-table-identity'])
                    ->extraCellAttributes(['class' => 'responsive-table-identity'])
                    ->wrapHeader()
                    ->wrap()
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('brand')
                    ->label('Brand')
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('Management IP')
                    ->searchable()
                    ->description(fn (Olt $record): string => 'SNMP UDP '.$record->snmp_port)
                    ->copyable(),
                Tables\Columns\TextColumn::make('snmp_community_status')
                    ->label('SNMP Community')
                    ->state(fn (Olt $record): string => match (true) {
                        filled($record->getRawOriginal('snmp_read_community')) => 'Configured',
                        $record->snmp_community === 'public' => 'Default community',
                        filled($record->snmp_community) => 'Legacy community',
                        default => 'Missing',
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Configured' => 'success',
                        'Legacy community' => 'gray',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('inventory_snapshot.olt_type')
                    ->label('OLT Type')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('inventory_snapshot.pon_ports')
                    ->label('PON Ports')
                    ->description(fn (Olt $record): ?string => isset($record->inventory_snapshot['split_ratio'])
                        ? 'Split ratio: '.$record->inventory_snapshot['split_ratio']
                        : null)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('inventory_snapshot.ge_ports')
                    ->label('GE')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('inventory_snapshot.sfp_ports')
                    ->label('SFP')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('inventory_snapshot.sfp_plus_ports')
                    ->label('SFP+')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('inventory_snapshot.owner')
                    ->label('Owner')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('inventory_snapshot.maxim_last_sync')
                    ->label('maXim Last Sync')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('onus_count')
                    ->label('Connected ONUs')
                    ->counts('onus')
                    ->badge()
                    ->color('info'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->extraHeaderAttributes(['class' => 'responsive-table-primary'])
                    ->extraCellAttributes(['class' => 'responsive-table-primary'])
                    ->wrapHeader()
                    ->alignCenter()
                    ->boolean(),
                Tables\Columns\TextColumn::make('last_polled_at')
                    ->label('Last Polled')
                    ->since()
                    ->placeholder('Never'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('brand')
                    ->options(self::BRANDS)
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $devices): Builder => $devices->whereRaw('LOWER(brand) = ?', [$data['value']]),
                    )),
                Tables\Filters\TernaryFilter::make('is_active'),
            ])
            ->actions(Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('testOlt')
                    ->label('Ping (ICMP)')
                    ->icon('heroicon-o-signal')
                    ->color('success')
                    ->authorize(fn (): bool => Auth::user()?->hasPopPermission('manage_olts') ?? false)
                    ->action(function (Olt $record, OltService $oltService): void {
                        $result = $oltService->ping($record);
                        Notification::make()
                            ->title('ICMP Ping')
                            ->body($result['message'])
                            ->status($result['success'] ? 'success' : 'warning')
                            ->persistent()
                            ->send();
                    }),
                Tables\Actions\Action::make('testTcp')
                    ->label('Test TCP')
                    ->icon('heroicon-o-command-line')
                    ->authorize(fn (): bool => Auth::user()?->hasPopPermission('manage_olts') ?? false)
                    ->action(function (Olt $record, OltService $oltService): void {
                        $result = $oltService->testConnection($record);
                        Notification::make()
                            ->title('OLT TCP Connection')
                            ->body($result['message'])
                            ->status($result['success'] ? 'success' : 'warning')
                            ->persistent()
                            ->send();
                    }),
                Tables\Actions\Action::make('listPorts')
                    ->label('List Ports')
                    ->icon('heroicon-o-list-bullet')
                    ->visible(fn (): bool => OltPortsPage::canAccess())
                    ->url(fn (Olt $record): string => OltPortsPage::getUrl(['olt' => $record->getKey()])),
                Tables\Actions\Action::make('testSnmp')
                    ->label('Test SNMP')
                    ->icon('heroicon-o-wifi')
                    ->authorize(fn (): bool => Auth::user()?->isMainPop() && Auth::user()->hasPopPermission('manage_olts'))
                    ->action(function (Olt $record, OltSnmpClient $client): void {
                        $notification = Notification::make()->title('OLT SNMP connection')->persistent();
                        try {
                            $client->probe($record);
                            $notification->success()->body('The configured management endpoint replied to SNMP.');
                        } catch (RuntimeException $exception) {
                            $notification->warning()->body($exception->getMessage());
                        }
                        $notification->send();
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])->extraAttributes(['aria-label' => 'OLT actions']))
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
            'index' => Pages\ListOlts::route('/'),
            'create' => Pages\CreateOlt::route('/create'),
            'edit' => Pages\EditOlt::route('/{record}/edit'),
        ];
    }
}
