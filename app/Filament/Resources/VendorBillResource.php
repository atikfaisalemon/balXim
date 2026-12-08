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
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VendorBillResource extends Resource
{
    protected static ?string $model = VendorBill::class;

    protected static ?string $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Bill Entry';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user && ($user->isMainPop() || $user->hasZoneMenuLinkPermission('bill_entry') || $user->hasMenuPermission('vendor'));
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny() && $record->status === 'unpaid';
    }

    public static function canDelete(Model $record): bool
    {
        return (Auth::user()?->isMainPop() ?? false) && static::canEdit($record);
    }

    public static function getNavigationUrl(): string
    {
        return static::getUrl('create');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isMainPop()) {
            return $query->where(fn (Builder $bills): Builder => $bills->whereNull('pop_id')
                ->orWhereHas('pop', fn (Builder $pop): Builder => $pop->where('is_main', true)));
        }

        return $query->whereIn('pop_id', $user->operatorZone()?->customerPops()->select('id') ?? []);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Invoice Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('vendor_name')
                            ->label('Company')
                            ->placeholder('Search or enter company name')
                            ->datalist(fn (): array => static::getEloquentQuery()
                                ->select('vendor_name')->distinct()->orderBy('vendor_name')->pluck('vendor_name')->all())
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->required(),

                        Forms\Components\TextInput::make('amount')
                            ->label('Invoice Amount')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(9999999999999.99)
                            ->step(0.01)
                            ->prefix('৳')
                            ->required(),

                        Forms\Components\TextInput::make('bill_no')
                            ->label('Invoice No')
                            ->maxLength(255)
                            ->required(),

                        Forms\Components\DatePicker::make('bill_date')
                            ->label('Invoice Date')
                            ->default(now())
                            ->required(),

                        Forms\Components\DatePicker::make('due_date')
                            ->label('Due Date')
                            ->default(now()->addDays(15))
                            ->afterOrEqual('bill_date')
                            ->required(fn (string $operation): bool => $operation === 'create'),

                        Forms\Components\DatePicker::make('period_from')
                            ->label('From Date')
                            ->nullable(),

                        Forms\Components\DatePicker::make('period_to')
                            ->label('To Date')
                            ->afterOrEqual(fn (Forms\Get $get): ?string => filled($get('period_from')) ? 'period_from' : null)
                            ->nullable(),

                        Forms\Components\Textarea::make('remarks')
                            ->label('Remarks')
                            ->columnSpanFull()
                            ->nullable(),
                    ]),
                Forms\Components\Section::make('Accounting')
                    ->schema([
                        Forms\Components\Select::make('account_head_id')
                            ->label('Expense Head')
                            ->options(fn () => AccountHead::active()->whereIn('type', ['expense', 'cogs', 'asset'])->orderBy('name')->pluck('name', 'id'))
                            ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                            ->searchable(),
                        Forms\Components\Select::make('pop_id')
                            ->label('POP')
                            ->options(fn () => Pop::where('is_main', true)->orderBy('name')->pluck('name', 'id'))
                            ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                            ->default(fn (): ?int => Auth::user()->pop_id)
                            ->visible(fn (): bool => Auth::user()->isMainPop()),
                    ])->columns(2)->collapsible()->collapsed(),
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
            ->defaultSort('bill_date', 'desc')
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
                    ->authorize(fn (): bool => Auth::user()->isMainPop()
                        || Auth::user()->hasMenuPermission('vendor'))
                    ->label('Pay Bill')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (VendorBill $record) => $record->status !== 'paid')
                    ->form([
                        Forms\Components\Select::make('from_account_id')
                            ->label('Pay From (Cash/Bank Account)')
                            ->options(fn () => CashBankAccount::active()->availableTo(Auth::user(), 'can_withdraw')->orderBy('name')->pluck('name', 'id'))
                            ->required()
                            ->searchable(),

                        Forms\Components\TextInput::make('amount')
                            ->label('Payment Amount (৳)')
                            ->numeric()
                            ->minValue(0.01)
                            ->step(0.01)
                            ->maxValue(fn (VendorBill $record): float => round((float) $record->amount - (float) $record->paid_amount, 2))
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
                    ->action(function (VendorBill $record, array $data, AccountingService $accounting, HasTable $livewire): void {
                        $statePath = $livewire->getMountedTableActionForm()->getStatePath();

                        DB::transaction(function () use ($record, $data, $accounting, $statePath): void {
                            $bill = static::getEloquentQuery()->lockForUpdate()->findOrFail($record->getKey());
                            $user = Auth::user();
                            $fromAccount = CashBankAccount::active()->availableTo($user, 'can_withdraw')->find($data['from_account_id']);
                            $expenseHead = $bill->accountHead ?? AccountHead::active()->where('code', '6000')->first();
                            $amount = round((float) $data['amount'], 2);
                            $remaining = round((float) $bill->amount - (float) $bill->paid_amount, 2);

                            if (! $fromAccount || ! $expenseHead) {
                                throw ValidationException::withMessages(["{$statePath}.from_account_id" => 'Select an available withdrawal account and configure an expense head.']);
                            }

                            if ($amount <= 0 || $amount > $remaining) {
                                throw ValidationException::withMessages(["{$statePath}.amount" => 'Enter an amount within the outstanding balance.']);
                            }

                            $accounting->recordExpense(
                                from: $fromAccount,
                                expenseHead: $expenseHead,
                                amount: $amount,
                                notes: "Bill #{$bill->bill_no} to {$bill->vendor_name}".(filled($data['notes'] ?? null) ? " - {$data['notes']}" : ''),
                                by: $user,
                                date: $data['payment_date'],
                            );

                            $bill->update([
                                'paid_amount' => round((float) $bill->paid_amount + $amount, 2),
                                'status' => $amount === $remaining ? 'paid' : 'partially_paid',
                            ]);
                        });

                        Notification::make()
                            ->title('Bill Payment Recorded')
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
