<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CorporateInvoiceResource\Pages;
use App\Models\CashBankAccount;
use App\Models\CorporateInvoice;
use App\Models\Subscriber;
use App\Services\AccountingService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CorporateInvoiceResource extends Resource
{
    protected static ?string $model = CorporateInvoice::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-currency-bangladeshi';

    protected static ?string $navigationGroup = 'CORPORATE';

    protected static ?string $navigationLabel = 'All Invoice';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('corporate_invoices', $user->hasActionPermission('corp_edit_payment'))) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();

        return parent::getEloquentQuery()
            ->whereHas('subscriber', fn (Builder $query) => $query->visibleTo($user));
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('manage_corporate_invoices');
    }

    public static function canEdit(Model $record): bool
    {
        return static::canCreate() && ! $record->receipts()->exists();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    public static function canDeleteAny(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('manage_corporate_invoices');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('subscriber_id')
                    ->label('Corporate Client')
                    ->options(Subscriber::where('is_corporate', true)->pluck('company_name', 'id'))
                    ->searchable()
                    ->required(),
                Forms\Components\TextInput::make('invoice_for_month')
                    ->label('Invoice Month (YYYY-MM)')
                    ->default(now()->format('Y-m'))
                    ->required(),
                Forms\Components\TextInput::make('amount')
                    ->label('Service Amount (BDT)')
                    ->numeric()
                    ->prefix('৳')
                    ->required(),
                Forms\Components\TextInput::make('vat_amount')
                    ->label('VAT / Tax (5%)')
                    ->numeric()
                    ->prefix('৳')
                    ->default(0.00),
                Forms\Components\TextInput::make('total_amount')
                    ->label('Grand Total')
                    ->numeric()
                    ->prefix('৳')
                    ->required(),
                Forms\Components\Select::make('payment_terms')
                    ->options([
                        'Prepaid' => 'Prepaid',
                        '30/3' => '30/3',
                        '30/7' => '30/7',
                        '30/10' => '30/10',
                        '30/15' => '30/15',
                        '30/30' => '30/30',
                    ])
                    ->default('30/15'),
                Forms\Components\Select::make('status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'paid' => 'Paid',
                        'partial' => 'Partial',
                    ])
                    ->default('unpaid'),
                Forms\Components\DatePicker::make('due_date')
                    ->label('Payment Due Date')
                    ->default(now()->addDays(15)),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Invoice #')
                    ->weight('bold')
                    ->color('primary')
                    ->searchable(),
                Tables\Columns\TextColumn::make('subscriber.company_name')
                    ->label('Company Name')
                    ->description(fn (CorporateInvoice $record): string => "Attn: {$record->subscriber?->contact_person} | {$record->subscriber?->phone}")
                    ->searchable(),
                Tables\Columns\TextColumn::make('invoice_for_month')
                    ->label('Invoice For')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount')
                    ->money('BDT'),
                Tables\Columns\TextColumn::make('vat_amount')
                    ->label('VAT')
                    ->money('BDT'),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('BDT')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('paid_amount')
                    ->label('Paid')
                    ->money('BDT')
                    ->color('success'),
                Tables\Columns\TextColumn::make('due_amount')
                    ->label('Due')
                    ->money('BDT')
                    ->color(fn ($state) => (float) $state > 0 ? 'danger' : 'gray'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'danger' => 'unpaid',
                        'warning' => 'partial',
                        'success' => 'paid',
                    ]),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'paid' => 'Paid',
                        'unpaid' => 'Unpaid',
                        'partial' => 'Partial',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('pay')
                    ->label('Record Payment')
                    ->icon('heroicon-o-currency-bangladeshi')
                    ->color('success')
                    ->authorize(fn (): bool => Auth::user()->hasActionPermission('corp_edit_payment'))
                    ->visible(fn (CorporateInvoice $record): bool => $record->due_amount > 0)
                    ->form([
                        Forms\Components\TextInput::make('payment_amount')
                            ->label('Received Amount (BDT)')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(fn (CorporateInvoice $record): float => (float) $record->due_amount)
                            ->required()
                            ->default(fn (CorporateInvoice $record) => $record->due_amount),
                        Forms\Components\Select::make('cash_bank_account_id')
                            ->label('Receiving Account')
                            ->options(fn () => CashBankAccount::active()->availableTo(Auth::user(), 'can_deposit')->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (CorporateInvoice $record, array $data, AccountingService $accounting): void {
                        $accounting->recordCorporatePayment($record, (int) $data['cash_bank_account_id'], (float) $data['payment_amount'], Auth::user());

                        Notification::make()
                            ->title('Payment Recorded')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCorporateInvoices::route('/'),
        ];
    }
}
