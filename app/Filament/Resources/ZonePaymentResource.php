<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ZonePaymentResource\Pages;
use App\Models\ZonePayment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ZonePaymentResource extends Resource
{
    protected static ?string $model = ZonePayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationGroup = 'SDT / ZONE';

    protected static ?string $navigationLabel = 'Payments';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('sdt_zone') || $user?->hasMenuPermission('payments')) ?? false;
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasActionPermission('add_payment')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user && ! $user->isMainPop()) {
            $query->whereHas('zone', fn ($q) => $q->where('pop_id', $user->pop_id));
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Payment Details')
                    ->schema([
                        Forms\Components\Select::make('zone_id')
                            ->label('Zone / SDT')
                            ->relationship('zone', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Paid Amount (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->required(),
                        Forms\Components\DateTimePicker::make('payment_date')
                            ->label('Date of Payment')
                            ->default(now())
                            ->required(),
                        Forms\Components\Select::make('payment_method')
                            ->label('Payment Method')
                            ->options([
                                'cash' => 'Cash',
                                'bank_transfer' => 'Bank Transfer',
                                'cheque' => 'Cheque',
                                'bkash' => 'bKash',
                                'nagad' => 'Nagad',
                                'rocket' => 'Rocket',
                            ])
                            ->default('cash')
                            ->required()
                            ->live(),
                        Forms\Components\TextInput::make('receipt_number')
                            ->label('Money Receipt # / Trx ID')
                            ->placeholder('e.g. MR-2026-001'),
                        Forms\Components\TextInput::make('received_by')
                            ->label('Received / Collected By')
                            ->placeholder('e.g. Accounts In-Charge'),
                        Forms\Components\Fieldset::make('Cheque Details')
                            ->schema([
                                Forms\Components\TextInput::make('cheque_number')->label('Cheque No'),
                                Forms\Components\TextInput::make('cheque_bank')->label('Bank Name'),
                                Forms\Components\DatePicker::make('cheque_date')->label('Cheque Date'),
                                Forms\Components\Select::make('cheque_type')->options(['AC Payee' => 'AC Payee', 'Cash' => 'Cash'])->default('AC Payee'),
                            ])
                            ->visible(fn (Forms\Get $get) => $get('payment_method') === 'cheque')
                            ->columns(2),
                        Forms\Components\Textarea::make('remarks')
                            ->label('Remarks / Notes')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Pay Date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                Tables\Columns\TextColumn::make('zone.name')
                    ->label('Zone Name')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ZonePayment $record) => $record->zone?->sdt_id ? "SDT: {$record->zone->sdt_id}" : ''),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Paid Amount')
                    ->money('BDT')
                    ->weight('bold')
                    ->color('success')
                    ->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('BDT')),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Pay Type')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'cash' => 'success',
                        'cheque' => 'warning',
                        'bank_transfer' => 'info',
                        default => 'primary',
                    }),
                Tables\Columns\TextColumn::make('receipt_number')
                    ->label('Money Receipt')
                    ->placeholder('N/A')
                    ->copyable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('cheque_number')
                    ->label('Cheque Info')
                    ->formatStateUsing(fn ($record) => $record->cheque_number ? "Chq #{$record->cheque_number} ({$record->cheque_bank})" : 'N/A')
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('received_by')
                    ->label('Received By')
                    ->placeholder('N/A')
                    ->searchable(),
                Tables\Columns\TextColumn::make('entry_by')
                    ->label('Entry By')
                    ->badge()
                    ->color('gray')
                    ->placeholder('Admin'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('zone_id')
                    ->label('Filter by Zone')
                    ->relationship('zone', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('Payment Method')
                    ->options([
                        'cash' => 'Cash',
                        'bank_transfer' => 'Bank Transfer',
                        'cheque' => 'Cheque',
                        'bkash' => 'bKash',
                        'nagad' => 'Nagad',
                        'rocket' => 'Rocket',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->after(function (ZonePayment $record) {
                        $record->zone?->decrement('balance', (float) $record->amount);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListZonePayments::route('/'),
            'create' => Pages\CreateZonePayment::route('/create'),
        ];
    }
}
