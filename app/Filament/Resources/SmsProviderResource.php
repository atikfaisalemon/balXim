<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SmsProviderResource\Pages;
use App\Models\SmsProvider;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SmsProviderResource extends Resource
{
    protected static ?string $model = SmsProvider::class;

    protected static ?string $navigationIcon = 'heroicon-o-server-stack';

    protected static ?string $navigationGroup = 'SMS';

    protected static ?string $navigationLabel = 'SMS Provider Settings';

    protected static ?int $navigationSort = 7;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user?->hasZoneMenuLinkPermission('sms_providers', $user->hasActionPermission('sms_settings')) ?? false;
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        return $user?->isMainPop() && $user->hasActionPermission('sms_settings');
    }

    public static function canEdit(Model $record): bool
    {
        return static::canCreate();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canCreate();
    }

    public static function canDeleteAny(): bool
    {
        return static::canCreate();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Provider / Gateway Name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('provider_type')
                    ->label('Gateway Protocol')
                    ->options([
                        'SMS' => 'SMS Gateway (HTTP/REST)',
                        'WAPP' => 'WhatsApp Business Cloud',
                    ])
                    ->default('SMS')
                    ->required(),
                Forms\Components\TextInput::make('api_url')
                    ->label('API Endpoint URL')
                    ->url()
                    ->maxLength(255),
                Forms\Components\TextInput::make('api_key')
                    ->label('API Key / Token')
                    ->password()
                    ->revealable()
                    ->maxLength(255),
                Forms\Components\TextInput::make('sender_id')
                    ->label('Sender Mask / ID')
                    ->placeholder('e.g. SignalIcon')
                    ->maxLength(100),
                Forms\Components\TextInput::make('rate_per_sms')
                    ->label('Cost Rate Per SMS (BDT)')
                    ->numeric()
                    ->step(0.0001)
                    ->default(0.2500)
                    ->prefix('৳')
                    ->required(),
                Forms\Components\TextInput::make('balance')
                    ->label('Current Balance (BDT)')
                    ->numeric()
                    ->step(0.01)
                    ->default(0.00)
                    ->prefix('৳')
                    ->required(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active Gateway')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Provider Name')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\BadgeColumn::make('provider_type')
                    ->label('Type')
                    ->colors([
                        'info' => 'SMS',
                        'success' => 'WAPP',
                    ]),
                Tables\Columns\TextColumn::make('sender_id')
                    ->label('Mask / Sender ID')
                    ->default('-'),
                Tables\Columns\TextColumn::make('rate_per_sms')
                    ->label('Rate/SMS')
                    ->money('BDT'),
                Tables\Columns\TextColumn::make('balance')
                    ->label('Balance')
                    ->money('BDT')
                    ->weight('bold')
                    ->color('success'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean(),
            ])
            ->actions([
                Tables\Actions\Action::make('top_up')
                    ->authorize(fn (): bool => static::canCreate())
                    ->label('Top-up Balance')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('amount')
                            ->label('Recharge Amount (BDT)')
                            ->numeric()
                            ->required()
                            ->prefix('৳')
                            ->minValue(10),
                    ])
                    ->action(function (SmsProvider $record, array $data): void {
                        $record->topUp((float) $data['amount']);
                        Notification::make()
                            ->title("Recharged ৳{$data['amount']} to {$record->name}")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSmsProviders::route('/'),
        ];
    }
}
