<?php

namespace App\Filament\Resources;

use App\Filament\Pages\LedgerReportPage;
use App\Filament\Resources\CashBankAccountResource\Pages;
use App\Models\AccountHead;
use App\Models\CashBankAccount;
use App\Models\Pop;
use App\Models\User;
use App\Services\AccountingService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class CashBankAccountResource extends Resource
{
    protected static ?string $model = CashBankAccount::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Cash/Bank List';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('ledgers')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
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
                Forms\Components\Section::make('Account Information')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Account Name')
                            ->placeholder('e.g. Signal Icon, Petty Cash, City Bank')
                            ->required(),

                        Forms\Components\Select::make('type')
                            ->label('Account Type')
                            ->options([
                                'cash' => 'Cash Drawer',
                                'bank' => 'Bank Account',
                                'mobile_banking' => 'Mobile Banking (bKash/Nagad)',
                            ])
                            ->default('cash')
                            ->required()
                            ->reactive(),

                        Forms\Components\Select::make('user_id')
                            ->label('Assigned Operator / Cashier')
                            ->options(User::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\Select::make('pop_id')
                            ->label('Assigned POP')
                            ->options(Pop::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\TextInput::make('bank_name')
                            ->label('Bank Name')
                            ->visible(fn (Forms\Get $get) => in_array($get('type'), ['bank', 'mobile_banking']))
                            ->nullable(),

                        Forms\Components\TextInput::make('account_number')
                            ->label('Account / Wallet Number')
                            ->visible(fn (Forms\Get $get) => in_array($get('type'), ['bank', 'mobile_banking']))
                            ->nullable(),

                        Forms\Components\TextInput::make('branch_name')
                            ->label('Branch Name')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'bank')
                            ->nullable(),

                        Forms\Components\Select::make('account_head_id')
                            ->label('Linked Asset Account Head')
                            ->options(AccountHead::where('type', 'asset')->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\TextInput::make('current_balance')
                            ->label('Opening / Current Balance (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0.00)
                            ->required(),

                        Forms\Components\TextInput::make('cash_limit')
                            ->label('Cash Holding Limit (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0.00)
                            ->helperText('Warning appears if drawer balance exceeds this limit'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Active Account')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (CashBankAccount $r) => $r->bank_name ? "{$r->bank_name} ({$r->account_number})" : ($r->user?->name ? "Cashier: {$r->user->name}" : '')),

                Tables\Columns\TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'cash' => 'Cash',
                        'bank' => 'Bank',
                        'mobile_banking' => 'MFS',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'cash' => 'primary',
                        'bank' => 'success',
                        'mobile_banking' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('current_balance')
                    ->label('Balance')
                    ->money('BDT')
                    ->weight('bold')
                    ->color(fn (CashBankAccount $record) => $record->current_balance >= 0 ? 'success' : 'danger')
                    ->sortable(),

                Tables\Columns\TextColumn::make('cash_limit')
                    ->label('Cash Limit')
                    ->money('BDT')
                    ->color('gray')
                    ->sortable(),

                Tables\Columns\IconColumn::make('limit_status')
                    ->label('Limit Alert')
                    ->boolean()
                    ->state(fn (CashBankAccount $record): bool => ! $record->hasExceededLimit())
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-exclamation-triangle')
                    ->trueColor('gray')
                    ->falseColor('danger')
                    ->tooltip(fn (CashBankAccount $record) => $record->hasExceededLimit() ? 'Balance has EXCEEDED cash limit!' : 'Within limit'),

                Tables\Columns\TextColumn::make('pop.name')
                    ->label('POP')
                    ->badge()
                    ->color('info')
                    ->toggleable(),
            ])
            ->actions([
                // 1. Transfer / Cash Out Action
                Tables\Actions\Action::make('transfer')
                    ->label('Cash Out / Transfer')
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('warning')
                    ->modalHeading(fn (CashBankAccount $record) => "Transfer Cash from [{$record->name}]")
                    ->form([
                        Forms\Components\Select::make('to_account_id')
                            ->label('Destination Account (To)')
                            ->options(fn (CashBankAccount $record) => CashBankAccount::where('id', '!=', $record->id)->pluck('name', 'id'))
                            ->required()
                            ->searchable(),

                        Forms\Components\TextInput::make('amount')
                            ->label('Transfer Amount (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->required()
                            ->minValue(1),

                        Forms\Components\Textarea::make('description')
                            ->label('Remarks / Particulars')
                            ->placeholder('e.g. Daily collection handover / bank deposit')
                            ->nullable(),
                    ])
                    ->action(function (CashBankAccount $record, array $data) {
                        $toAccount = CashBankAccount::findOrFail($data['to_account_id']);
                        $amount = (float) $data['amount'];

                        app(AccountingService::class)->transferCash(
                            from: $record,
                            to: $toAccount,
                            amount: $amount,
                            notes: $data['description'] ?? null,
                            by: Auth::user()
                        );

                        Notification::make()
                            ->title('Cash Transferred Successfully')
                            ->body('৳'.number_format($amount, 2)." transferred to {$toAccount->name}")
                            ->success()
                            ->send();
                    }),

                // 2. Cash IN Action
                Tables\Actions\Action::make('cash_in')
                    ->label('Cash IN')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->modalHeading(fn (CashBankAccount $record) => "Cash IN to [{$record->name}]")
                    ->form([
                        Forms\Components\TextInput::make('amount')
                            ->label('Amount Received (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->required()
                            ->minValue(1),

                        Forms\Components\Select::make('account_head_id')
                            ->label('Income / Source Account Head')
                            ->options(AccountHead::whereIn('type', ['income', 'liability', 'equity'])->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\Textarea::make('description')
                            ->label('Description / Particulars')
                            ->placeholder('e.g. Cash injected / Capital deposit / Miscellaneous receipt')
                            ->nullable(),
                    ])
                    ->action(function (CashBankAccount $record, array $data) {
                        $amount = (float) $data['amount'];
                        $head = ! empty($data['account_head_id']) ? AccountHead::find($data['account_head_id']) : null;

                        app(AccountingService::class)->recordCashIn(
                            to: $record,
                            amount: $amount,
                            sourceHead: $head,
                            notes: $data['description'] ?? null,
                            by: Auth::user()
                        );

                        Notification::make()
                            ->title('Cash Received')
                            ->body('৳'.number_format($amount, 2)." deposited into {$record->name}")
                            ->success()
                            ->send();
                    }),

                // 3. Expense Entry Action
                Tables\Actions\Action::make('expense')
                    ->label('Expense')
                    ->icon('heroicon-o-banknotes')
                    ->color('danger')
                    ->modalHeading(fn (CashBankAccount $record) => "Record Direct Expense from [{$record->name}]")
                    ->form([
                        Forms\Components\Select::make('account_head_id')
                            ->label('Expense Category / Head')
                            ->options(AccountHead::whereIn('type', ['expense', 'cogs'])->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\TextInput::make('amount')
                            ->label('Expense Amount (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->required()
                            ->minValue(1),

                        Forms\Components\Textarea::make('description')
                            ->label('Expense Details / Reason')
                            ->placeholder('e.g. Splice tray purchase, generator fuel, tea snack')
                            ->required(),
                    ])
                    ->action(function (CashBankAccount $record, array $data) {
                        $head = AccountHead::findOrFail($data['account_head_id']);
                        $amount = (float) $data['amount'];

                        app(AccountingService::class)->recordExpense(
                            from: $record,
                            expenseHead: $head,
                            amount: $amount,
                            notes: $data['description'] ?? null,
                            by: Auth::user()
                        );

                        Notification::make()
                            ->title('Expense Recorded')
                            ->body('৳'.number_format($amount, 2)." paid for {$head->name}")
                            ->danger()
                            ->send();
                    }),

                // 4. Cash Limit Modal
                Tables\Actions\Action::make('set_limit')
                    ->label('Cash Limit')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('info')
                    ->form([
                        Forms\Components\TextInput::make('cash_limit')
                            ->label('New Cash Holding Limit (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->default(fn (CashBankAccount $record) => $record->cash_limit)
                            ->required(),
                    ])
                    ->action(function (CashBankAccount $record, array $data) {
                        $record->update(['cash_limit' => $data['cash_limit']]);
                        Notification::make()
                            ->title('Cash Limit Updated')
                            ->success()
                            ->send();
                    }),

                // 5. View Ledger Action
                Tables\Actions\Action::make('view_ledger')
                    ->label('Ledger')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->url(fn (CashBankAccount $record): string => LedgerReportPage::getUrl(['account_id' => $record->id, 'type' => 'cash_account']))
                    ->openUrlInNewTab(),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCashBankAccounts::route('/'),
            'create' => Pages\CreateCashBankAccount::route('/create'),
            'edit' => Pages\EditCashBankAccount::route('/{record}/edit'),
        ];
    }
}
