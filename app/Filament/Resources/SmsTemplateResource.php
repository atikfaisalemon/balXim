<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SmsTemplateResource\Pages;
use App\Models\SmsTemplate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class SmsTemplateResource extends Resource
{
    protected static ?string $model = SmsTemplate::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'SMS';

    protected static ?string $navigationLabel = 'Message Templates';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('sms') || $user?->hasActionPermission('sms_settings')) ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Template Name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('type')
                    ->label('Alert Event')
                    ->options([
                        'billing' => 'Billing / Expiry Reminder',
                        'payment' => 'Payment Confirmation',
                        'welcome' => 'Welcome Customer',
                        'ticket_open' => 'Ticket Open Alert',
                        'ticket_close' => 'Ticket Close Alert',
                        'custom' => 'Custom Campaign',
                    ])
                    ->default('custom')
                    ->required(),
                Forms\Components\Toggle::make('is_unicode')
                    ->label('Bengali / Unicode (70 chars/SMS)')
                    ->helperText('Enable if the message contains Bengali or non-ASCII characters.')
                    ->default(false),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
                Forms\Components\Textarea::make('message')
                    ->label('SMS Body Text')
                    ->required()
                    ->rows(4)
                    ->helperText('Placeholders: #CUSTOMER_ID#, #EXPIRY_DATE#, #EXPIRY_DATE-1#, #AMOUNT#, #BALANCE#, #DUE+RATE#, #PACKAGE#')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Template Name')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Event')
                    ->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state)))
                    ->colors([
                        'warning' => 'billing',
                        'success' => 'payment',
                        'info' => 'welcome',
                        'primary' => 'ticket_open',
                        'gray' => 'custom',
                    ]),
                Tables\Columns\TextColumn::make('message')
                    ->label('Message Content')
                    ->limit(60)
                    ->tooltip(fn (SmsTemplate $record): string => $record->message),
                Tables\Columns\IconColumn::make('is_unicode')
                    ->label('Unicode')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->actions([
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
            'index' => Pages\ListSmsTemplates::route('/'),
        ];
    }
}
