<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RouterResource\Pages;
use App\Models\Router;
use App\Services\MikrotikService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class RouterResource extends Resource
{
    protected static ?string $model = Router::class;

    protected static ?string $navigationIcon = 'heroicon-o-server-stack';

    protected static ?string $navigationGroup = 'SETTINGS';

    protected static ?string $navigationLabel = 'Router Settings';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->isMainPop()) {
            return true;
        }

        return $user->hasMenuPermission('settings');
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('manage_router_records');
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('manage_router_records');
    }

    public static function canDelete(Model $record): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('delete_router');
    }

    public static function canDeleteAny(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('delete_router');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Router Connection Details')
                    ->description('Connection parameters for MikroTik RouterOS API')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Router Name / Label')
                            ->placeholder('e.g. Core BRAS Router')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('ip_address')
                            ->label('IP Address / Host')
                            ->placeholder('192.168.88.1')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('api_port')
                            ->label('API Port')
                            ->required()
                            ->numeric()
                            ->default(8728)
                            ->helperText('Default is 8728, or 8729 for API-SSL'),
                        Forms\Components\TextInput::make('username')
                            ->label('API Username')
                            ->placeholder('admin')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('password')
                            ->label('API Password')
                            ->password()
                            ->revealable()
                            ->required(),
                        Forms\Components\Toggle::make('use_ssl')
                            ->label('Use SSL / TLS')
                            ->default(false),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Enabled')
                            ->default(true),
                    ])->columns(2),

                Forms\Components\Section::make('System Info (Auto-detected)')
                    ->schema([
                        Forms\Components\TextInput::make('identity')
                            ->label('Router Identity')
                            ->disabled(),
                        Forms\Components\TextInput::make('routeros_version')
                            ->label('RouterOS Version')
                            ->disabled(),
                        Forms\Components\DateTimePicker::make('last_connected_at')
                            ->label('Last Verified At')
                            ->disabled(),
                        Forms\Components\Textarea::make('description')
                            ->label('Notes / Location')
                            ->columnSpanFull(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable(),
                Tables\Columns\TextColumn::make('identity')
                    ->label('Identity')
                    ->badge()
                    ->color('info')
                    ->placeholder('Not synced'),
                Tables\Columns\TextColumn::make('routeros_version')
                    ->label('Version')
                    ->placeholder('N/A'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('subscribers_count')
                    ->label('Subscribers')
                    ->counts('subscribers')
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('last_connected_at')
                    ->label('Last Connected')
                    ->since()
                    ->sortable()
                    ->placeholder('Never'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Active Status'),
            ])
            ->actions([
                Tables\Actions\Action::make('testConnection')
                    ->label('Test Connection')
                    ->icon('heroicon-o-signal')
                    ->color('success')
                    ->action(function (Router $record, MikrotikService $mikrotik) {
                        $res = $mikrotik->testConnection($record);
                        if ($res['success']) {
                            Notification::make()
                                ->title('Connected Successfully!')
                                ->body("Connected to {$res['identity']} (RouterOS {$res['version']}) | Uptime: {$res['uptime']} | CPU: {$res['cpu_load']}")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Connection Failed')
                                ->body($res['message'])
                                ->danger()
                                ->persistent()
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
            'index' => Pages\ListRouters::route('/'),
            'create' => Pages\CreateRouter::route('/create'),
            'edit' => Pages\EditRouter::route('/{record}/edit'),
        ];
    }
}
