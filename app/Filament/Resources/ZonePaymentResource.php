<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ZonePaymentResource\Pages;
use App\Models\CashBankAccount;
use App\Models\Zone;
use App\Models\ZonePayment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ZonePaymentResource extends Resource
{
    protected static ?string $model = ZonePayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationGroup = 'SDT / ZONE';

    protected static ?string $navigationLabel = 'Customer Payments';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('zone_payments') || $user?->hasMenuPermission('sdt_zone')) ?? false;
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        return $user?->isMainPop() && $user->hasAnyActionPermission('add_zone_payment', 'receive_zone_payment');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user && ! $user->isMainPop()) {
            $query->whereHas('zone', fn (Builder $zone) => $zone->visibleTo($user));
        }

        return $query;
    }

    public static function canDelete(Model $record): bool
    {
        return ZoneResource::canManageSettings() && empty($record->cheque_number);
    }

    public static function receivingAccountField(): Forms\Components\Select
    {
        return Forms\Components\Select::make('cash_bank_account_id')
            ->label('Main-panel receiving account')
            ->placeholder('Use the default receiving account')
            ->options(fn () => CashBankAccount::active()->availableTo(Auth::user(), 'can_deposit')->orderBy('name')->pluck('name', 'id'))
            ->searchable();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Payment Details')
                    ->schema([
                        Forms\Components\Select::make('zone_id')
                            ->label('Zone / SDT')
                            ->relationship('zone', 'name', fn (Builder $query) => $query->visibleTo(Auth::user()))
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
                            ->options(ZonePayment::METHODS)
                            ->default('cash')
                            ->required()
                            ->live(),
                        static::receivingAccountField(),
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
                Tables\Columns\TextColumn::make('bankAccount.name')->label('Receiving Account')->toggleable(),
                Tables\Columns\TextColumn::make('ledger_status')
                    ->label('Ledger Status')
                    ->badge()
                    ->state(fn (ZonePayment $payment): string => match (true) {
                        ! $payment->ledger_entries_exists => 'Posting missing',
                        ! $payment->cash_bank_account_id => 'Account link missing',
                        default => 'Posted',
                    })
                    ->color(fn (string $state): string => $state === 'Posted' ? 'success' : 'warning')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('remarks')->searchable()->limit(45)->toggleable(),
                Tables\Columns\TextColumn::make('entry_by')
                    ->label('Entry By')
                    ->badge()
                    ->color('gray')
                    ->placeholder('Admin'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withExists('ledgerEntries'))
            ->defaultSort('payment_date', 'desc')
            ->filters([
                Tables\Filters\Filter::make('report')
                    ->form([
                        Forms\Components\DatePicker::make('from_date')->label('Paid From'),
                        Forms\Components\DatePicker::make('to_date')->label('Paid Through')->afterOrEqual('from_date'),
                        Forms\Components\Select::make('zone_id')
                            ->label('Zone')
                            ->options(fn () => Zone::visibleTo(Auth::user())->orderBy('name')->pluck('name', 'id'))
                            ->searchable(),
                        Forms\Components\Select::make('payment_method')
                            ->label('Payment Method')->options(ZonePayment::METHODS),
                        Forms\Components\Select::make('received_by')
                            ->label('Received By')->options(fn (): array => static::operatorOptions('received_by'))->searchable(),
                        Forms\Components\Select::make('entry_by')
                            ->label('Entry By')->options(fn (): array => static::operatorOptions('entry_by'))->searchable(),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query->forReport($data))
                    ->indicateUsing(fn (array $data): ?string => collect($data)->filter(fn ($value): bool => filled($value))->isNotEmpty() ? 'Settlement filters' : null),
            ], layout: Tables\Enums\FiltersLayout::AboveContentCollapsible)
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    private static function operatorOptions(string $column): array
    {
        return static::getEloquentQuery()->whereNotNull($column)->where($column, '<>', '')
            ->distinct()->orderBy($column)->pluck($column, $column)->all();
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
