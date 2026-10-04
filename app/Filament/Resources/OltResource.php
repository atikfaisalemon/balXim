<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OltResource\Pages;
use App\Models\Olt;
use App\Services\OltService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class OltResource extends Resource
{
    protected static ?string $model = Olt::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationGroup = 'FTTH';

    protected static ?string $navigationLabel = 'List SW/OLT';

    protected static ?int $navigationSort = 2;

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
                            ->options([
                                'bdcom' => 'BDCOM (EPON / GPON)',
                                'vsol' => 'VSOL',
                                'huawei' => 'Huawei SmartAX',
                                'zte' => 'ZTE',
                                'generic' => 'Generic EPON/GPON',
                            ])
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
                        Forms\Components\TextInput::make('snmp_community')
                            ->label('SNMP Community String')
                            ->default('public')
                            ->required(),
                        Forms\Components\TextInput::make('snmp_port')
                            ->label('SNMP Port')
                            ->numeric()
                            ->default(161)
                            ->required(),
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
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('OLT Name')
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
                    ->copyable(),
                Tables\Columns\TextColumn::make('onus_count')
                    ->label('Connected ONUs')
                    ->counts('onus')
                    ->badge()
                    ->color('info'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('last_polled_at')
                    ->label('Last Polled')
                    ->since()
                    ->placeholder('Never'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('brand')
                    ->options([
                        'bdcom' => 'BDCOM',
                        'vsol' => 'VSOL',
                        'huawei' => 'Huawei',
                        'zte' => 'ZTE',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active'),
            ])
            ->actions([
                Tables\Actions\Action::make('testOlt')
                    ->label('Test Ping')
                    ->icon('heroicon-o-signal')
                    ->color('success')
                    ->action(function (Olt $record, OltService $oltService) {
                        $result = $oltService->testConnection($record);
                        if ($result['success']) {
                            Notification::make()
                                ->title('OLT Reachable')
                                ->body($result['message'])
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('OLT Connection Status')
                                ->body($result['message'])
                                ->warning()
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
            'index' => Pages\ListOlts::route('/'),
            'create' => Pages\CreateOlt::route('/create'),
            'edit' => Pages\EditOlt::route('/{record}/edit'),
        ];
    }
}
