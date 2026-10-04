<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VendorBillResource\Pages;
use App\Models\AccountHead;
use App\Models\CashBankAccount;
use App\Models\Pop;
use App\Models\VendorBill;
use App\Services\AccountingService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class VendorBillResource extends Resource
{
    protected static ?string $model = VendorBill::class;

    protected static ?string $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Bill Entry';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('vendor')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->latest('bill_date');
        $user = Auth::user();

        if ($user && ! $user->isMainPop()) {
            $query->where('pop_id', $user->pop_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Invoice / Bill Information')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('vendor_name')
                            ->label('Search Company / Vendor Name')
                            ->placeholder('e.g. Summit Communications, Fiber@Home, Link3')
                            ->required(),

                        Forms\Components\Select::make('account_head_id')
                            ->label('Account / Expense Head')
                            ->options(AccountHead::whereIn('type', ['expense', 'cogs', 'asset'])->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\TextInput::make('bill_no')
                            ->label('Invoice / Bill No')
                            ->placeholder('e.g. SCL-2026-9021')
                            ->required(),

                        Forms\Components\TextInput::make('amount')
                            ->label('Invoice Amount (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->required(),

                        Forms\Components\DatePicker::make('bill_date')
                            ->label('Invoice Date')
                            ->default(now())
                            ->required(),

                        Forms\Components\DatePicker::make('due_date')
                            ->label('Due Date')
                            ->default(now()->addDays(15))
                            ->nullable(),

                        Forms\Components\DatePicker::make('period_from')
                            ->label('Billing Period: From')
                            ->nullable(),

                        Forms\Components\DatePicker::make('period_to')
                            ->label('Billing Period: To')
                            ->nullable(),

                        Forms\Components\Select::make('pop_id')
                            ->label('POP')
                            ->options(Pop::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\Textarea::make('remarks')
                            ->label('Remarks / Item Details')
                            ->placeholder('Bandwidth Mbps breakdown, fiber core count, payment terms')
                            ->columnSpanFull()
                            ->nullable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('bill_no')
                    ->label('Bill No')
                    ->weight('bold')
                    ->searchable(),

                Tables\Columns\TextColumn::make('vendor_name')
                    ->label('Company / Vendor')
                    ->weight('bold')
                    ->searchable(),

                Tables\Columns\TextColumn::make('accountHead.name')
                    ->label('Expense Head')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('bill_date')
                    ->label('Bill Date')
                    ->date('d-M-Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date('d-M-Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Bill Amount')
                    ->money('BDT')
                    ->weight('bold')
                    ->sortable(),

                Tables\Columns\TextColumn::make('paid_amount')
                    ->label('Paid')
                    ->money('BDT')
                    ->color('success'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state)))
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partially_paid' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'partially_paid' => 'Partially Paid',
                        'paid' => 'Paid',
                    ]),
            ])
            ->actions([
                // Record Payment Action
                Tables\Actions\Action::make('pay')
                    ->label('Pay Bill')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (VendorBill $record) => $record->status !== 'paid')
                    ->form([
                        Forms\Components\Select::make('from_account_id')
                            ->label('Pay From (Cash/Bank Account)')
                            ->options(CashBankAccount::pluck('name', 'id'))
                            ->required()
                            ->searchable(),

                        Forms\Components\TextInput::make('amount')
                            ->label('Payment Amount (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->default(fn (VendorBill $record) => $record->amount - $record->paid_amount)
                            ->required(),

                        Forms\Components\DatePicker::make('payment_date')
                            ->label('Payment Date')
                            ->default(now())
                            ->required(),

                        Forms\Components\Textarea::make('notes')
                            ->label('Payment Notes')
                            ->placeholder('Cheque number, transaction ID, voucher notes')
                            ->nullable(),
                    ])
                    ->action(function (VendorBill $record, array $data) {
                        $fromAccount = CashBankAccount::findOrFail($data['from_account_id']);
                        $amount = (float) $data['amount'];
                        $expenseHead = $record->accountHead ?? AccountHead::where('code', '6000')->first();

                        if ($expenseHead) {
                            app(AccountingService::class)->recordExpense(
                                from: $fromAccount,
                                expenseHead: $expenseHead,
                                amount: $amount,
                                notes: "Bill #{$record->bill_no} to {$record->vendor_name}".($data['notes'] ? " - {$data['notes']}" : ''),
                                by: Auth::user()
                            );
                        }

                        $newPaid = (float) $record->paid_amount + $amount;
                        $newStatus = $newPaid >= (float) $record->amount ? 'paid' : 'partially_paid';

                        $record->update([
                            'paid_amount' => $newPaid,
                            'status' => $newStatus,
                        ]);

                        Notification::make()
                            ->title('Bill Payment Recorded')
                            ->body('৳'.number_format($amount, 2)." paid from {$fromAccount->name}")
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
            'index' => Pages\ListVendorBills::route('/'),
            'create' => Pages\CreateVendorBill::route('/create'),
            'edit' => Pages\EditVendorBill::route('/{record}/edit'),
        ];
    }
}
