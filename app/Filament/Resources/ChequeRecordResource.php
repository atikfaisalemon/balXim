<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ChequeRecordResource\Pages;
use App\Models\CashBankAccount;
use App\Models\ChequeRecord;
use App\Models\Pop;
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
use Illuminate\Support\Facades\DB;

class ChequeRecordResource extends Resource
{
    protected static ?string $model = ChequeRecord::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Cheque Report';

    protected static ?int $navigationSort = 7;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('cheque_report')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->latest('cheque_date');
        $user = Auth::user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isMainPop()) {
            return $query->where(fn (Builder $cheques) => $cheques
                ->whereHas('cashBankAccount', fn (Builder $account) => $account->availableTo($user))
                ->orWhere(fn (Builder $unlinked) => $unlinked->whereNull('cash_bank_account_id')
                    ->when(! $user->canManageMainBankMappings(), fn (Builder $records) => $records->where('created_by', $user->id))
                    ->where(fn (Builder $main) => $main->whereNull('pop_id')
                        ->orWhereHas('pop', fn (Builder $pop) => $pop->where('is_main', true)))));
        }

        return $query->whereIn('pop_id', $user->operatorZone()?->customerPops()->select('id') ?? [])
            ->where(fn (Builder $cheques) => $cheques->where(fn (Builder $unlinked) => $unlinked->whereNull('cash_bank_account_id')
                ->when(! $user->managedZone, fn (Builder $records) => $records->where('created_by', $user->id)))
                ->orWhereHas('cashBankAccount', fn (Builder $account) => $account->availableTo($user)));
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        return $user?->isMainPop() && ($user->canManageMainBankMappings() || static::depositAccounts()->exists());
    }

    public static function canEdit(Model $record): bool
    {
        return static::canPostCheque($record) && ! $record->zone_payment_id;
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    private static function canPostCheque(ChequeRecord $record, string $permission = 'can_deposit'): bool
    {
        return static::canCreate() && ($record->cash_bank_account_id === null
            || CashBankAccount::active()->availableTo(Auth::user(), $permission)->whereKey($record->cash_bank_account_id)->exists());
    }

    private static function depositAccounts(): Builder
    {
        return CashBankAccount::active()->availableTo(Auth::user(), 'can_deposit')->whereIn('type', ['bank', 'cash']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Cheque Information')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('customer_name')
                            ->label('Customer / Issuer Name')
                            ->required(),

                        Forms\Components\Select::make('subscriber_id')
                            ->label('Linked Subscriber (Optional)')
                            ->options(Subscriber::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\TextInput::make('amount')
                            ->label('Cheque Amount (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->required(),

                        Forms\Components\TextInput::make('bank_name')
                            ->label('Issuing Bank')
                            ->placeholder('e.g. Dutch-Bangla Bank, Islami Bank')
                            ->required(),

                        Forms\Components\TextInput::make('cheque_no')
                            ->label('Cheque Number')
                            ->placeholder('e.g. CHQ-981240')
                            ->required(),

                        Forms\Components\DatePicker::make('received_date')
                            ->label('Received Date')
                            ->default(now())
                            ->required(),

                        Forms\Components\DatePicker::make('cheque_date')
                            ->label('Cheque Date')
                            ->default(now())
                            ->required(),

                        Forms\Components\DatePicker::make('deposit_date')
                            ->label('Deposit Date')
                            ->nullable(),

                        Forms\Components\Select::make('cash_bank_account_id')
                            ->label('Deposit Bank Account')
                            ->options(fn () => static::depositAccounts()->pluck('name', 'id'))
                            ->in(fn (): array => static::depositAccounts()->pluck('id')->all())
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\Select::make('status')
                            ->label('Cheque Status')
                            ->options([
                                'received' => 'Cheque Received',
                                'deposited' => 'Deposited',
                                'cleared' => 'Cleared',
                                'bounced' => 'Bounced',
                                'canceled' => 'Canceled',
                            ])
                            ->default('received')
                            ->required(),

                        Forms\Components\Select::make('pop_id')
                            ->label('POP')
                            ->options(fn () => Pop::where('is_main', true)->pluck('name', 'id'))
                            ->in(fn (): array => Pop::where('is_main', true)->pluck('id')->all())
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\FileUpload::make('image_path')
                            ->label('Cheque Scan / Photo')
                            ->image()
                            ->directory('cheques')
                            ->nullable(),

                        Forms\Components\Textarea::make('remarks')
                            ->label('Remarks')
                            ->columnSpanFull()
                            ->nullable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Customer Name')
                    ->weight('bold')
                    ->searchable(),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount')
                    ->money('BDT')
                    ->weight('bold')
                    ->sortable(),

                Tables\Columns\TextColumn::make('cheque_no')
                    ->label('Cheque Info')
                    ->description(fn (ChequeRecord $r) => $r->bank_name),

                Tables\Columns\TextColumn::make('received_date')
                    ->label('Rcv Date')
                    ->date('d-M-Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('cheque_date')
                    ->label('Cheque Date')
                    ->date('d-M-Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('deposit_date')
                    ->label('Deposit Date')
                    ->date('d-M-Y')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'received' => 'Cheque Received',
                        'deposited' => 'Deposited',
                        'cleared' => 'Cleared',
                        'bounced' => 'Bounced',
                        'canceled' => 'Canceled',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'cleared' => 'success',
                        'deposited' => 'info',
                        'received' => 'warning',
                        'bounced' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('remarks')
                    ->label('Remarks')
                    ->limit(20)
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'received' => 'Cheque Received',
                        'deposited' => 'Deposited',
                        'cleared' => 'Cleared',
                        'bounced' => 'Bounced',
                        'canceled' => 'Canceled',
                    ]),
            ])
            ->actions([
                // 1. Mark Deposited Action
                Tables\Actions\Action::make('mark_deposited')
                    ->authorize(fn (ChequeRecord $record): bool => static::canPostCheque($record))
                    ->label('Deposit')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('info')
                    ->visible(fn (ChequeRecord $record) => $record->status === 'received' && ! $record->zone_payment_id)
                    ->form([
                        Forms\Components\Select::make('cash_bank_account_id')
                            ->label('Deposit to Bank Account')
                            ->options(fn () => static::depositAccounts()->pluck('name', 'id'))
                            ->in(fn (): array => static::depositAccounts()->pluck('id')->all())
                            ->required(),

                        Forms\Components\DatePicker::make('deposit_date')
                            ->label('Deposit Date')
                            ->default(now())
                            ->required(),
                    ])
                    ->action(function (ChequeRecord $record, array $data) {
                        $record->update([
                            'status' => 'deposited',
                            'cash_bank_account_id' => $data['cash_bank_account_id'],
                            'deposit_date' => $data['deposit_date'],
                        ]);
                        Notification::make()->title('Cheque Marked as Deposited')->info()->send();
                    }),

                // 2. Clear Cheque Action
                Tables\Actions\Action::make('mark_cleared')
                    ->authorize(fn (ChequeRecord $record): bool => static::canPostCheque($record))
                    ->label('Clear')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ChequeRecord $record) => in_array($record->status, ['received', 'deposited']))
                    ->requiresConfirmation()
                    ->action(function (ChequeRecord $record) {
                        DB::transaction(function () use ($record): void {
                            $cheque = ChequeRecord::query()->lockForUpdate()->findOrFail($record->id);
                            abort_unless(in_array($cheque->status, ['received', 'deposited'], true), 409);

                            if ($cheque->zone_payment_id) {
                                $voucher = app(AccountingService::class)->syncZonePaymentCollection($cheque->zonePayment);
                                abort_unless($voucher, 422, 'Set up a main-panel receiving account before clearing this cheque.');
                                $cheque->cash_bank_account_id = $voucher->to_account_id;
                            } else {
                                $bankAccount = static::depositAccounts()
                                    ->when($cheque->cash_bank_account_id, fn (Builder $accounts) => $accounts->whereKey($cheque->cash_bank_account_id))
                                    ->orderBy('id')->lockForUpdate()->first();
                                abort_unless($bankAccount, 422, 'Choose a receiving account with entry permission.');

                                app(AccountingService::class)->recordCashIn(
                                    to: $bankAccount,
                                    amount: (float) $cheque->amount,
                                    notes: "Cheque Cleared: #{$cheque->cheque_no} ({$cheque->bank_name}) from {$cheque->customer_name}",
                                    by: Auth::user()
                                );
                            }

                            $cheque->status = 'cleared';
                            $cheque->save();
                        });
                        Notification::make()->title('Cheque Cleared and Deposited')->success()->send();
                    }),

                // 3. Bounce Cheque Action
                Tables\Actions\Action::make('mark_bounced')
                    ->authorize(fn (ChequeRecord $record): bool => static::canPostCheque($record, 'can_withdraw'))
                    ->label('Bounce')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (ChequeRecord $record) => in_array($record->status, ['received', 'deposited']))
                    ->requiresConfirmation()
                    ->action(function (ChequeRecord $record) {
                        DB::transaction(function () use ($record): void {
                            $cheque = ChequeRecord::query()->lockForUpdate()->findOrFail($record->id);
                            abort_unless(in_array($cheque->status, ['received', 'deposited'], true), 409);

                            $cheque->zonePayment?->delete();
                            $cheque->update(['status' => 'bounced']);
                        });
                        Notification::make()->title('Cheque Marked as Bounced')->danger()->send();
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChequeRecords::route('/'),
            'create' => Pages\CreateChequeRecord::route('/create'),
            'edit' => Pages\EditChequeRecord::route('/{record}/edit'),
        ];
    }
}
