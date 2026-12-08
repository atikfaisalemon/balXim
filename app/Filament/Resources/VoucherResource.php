<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VoucherResource\Pages;
use App\Models\AccountHead;
use App\Models\CashBankAccount;
use App\Models\Pop;
use App\Models\Subscriber;
use App\Models\Voucher;
use App\Models\Zone;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class VoucherResource extends Resource
{
    protected static ?string $model = Voucher::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Voucher Entry';

    protected static ?int $navigationSort = 3;

    public static function getNavigationUrl(): string
    {
        return Auth::user()?->isMainPop() === false
            ? CashBankAccountResource::getUrl('entry', ['operation' => 'voucher'])
            : parent::getNavigationUrl();
    }

    public static function getNavigationItems(): array
    {
        [$item] = parent::getNavigationItems();

        return [$item->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.*')
            || (request()->routeIs(CashBankAccountResource::getRouteBaseName().'.entry')
                && request()->route('operation') === 'voucher'))];
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('voucher_entry')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->latest('date');
        $user = Auth::user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $query->where(fn (Builder $vouchers) => $vouchers->whereNull('from_account_id')
            ->orWhereHas('fromAccount', fn (Builder $account) => $account->availableTo($user)))
            ->where(fn (Builder $vouchers) => $vouchers->whereNull('to_account_id')
                ->orWhereHas('toAccount', fn (Builder $account) => $account->availableTo($user)));

        if ($user->isMainPop()) {
            return $query->where(fn (Builder $vouchers) => $vouchers->whereNull('pop_id')
                ->orWhereHas('pop', fn (Builder $pop) => $pop->where('is_main', true)));
        }

        return $query->whereIn('pop_id', $user->operatorZone()?->customerPops()->select('id') ?? []);
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return (Auth::user()?->isMainPop() ?? false) && ! $record->ledgerEntries()->exists();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        $pops = fn (): Builder => Auth::user()->isMainPop()
            ? Pop::where('is_main', true)
            : Pop::whereKey(Auth::user()->pop_id);

        return $form
            ->schema([
                Forms\Components\Section::make('Voucher Header')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('voucher_type')
                            ->label('Voucher Type')
                            ->options([
                                'journal' => 'Journal Voucher',
                                'receipt' => 'Receipt Voucher (Cash IN)',
                                'payment' => 'Payment Voucher (Cash OUT)',
                                'contra' => 'Contra Voucher (Bank/Cash Transfer)',
                                'expense' => 'Expense Voucher',
                            ])
                            ->default('journal')
                            ->required(),

                        Forms\Components\Select::make('category')
                            ->label('Cash Flow Category')
                            ->options([
                                'inflow' => 'Inflow',
                                'outflow' => 'Outflow',
                                'expense' => 'Expense',
                                'internal' => 'Internal / Transfer',
                            ])
                            ->default('internal')
                            ->required(),

                        Forms\Components\DateTimePicker::make('date')
                            ->label('Transaction Date & Time')
                            ->default(now())
                            ->required(),

                        Forms\Components\TextInput::make('amount')
                            ->label('Amount (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->required()
                            ->minValue(0.01),

                        Forms\Components\Select::make('status')
                            ->label('Audit Status')
                            ->options([
                                'raw' => 'Raw (Pending Check)',
                                'checked' => 'Checked',
                                'approved' => 'Approved',
                            ])
                            ->default('raw')
                            ->required(),

                        Forms\Components\Select::make('pop_id')
                            ->label('POP')
                            ->options(fn () => $pops()->pluck('name', 'id'))
                            ->in(fn (): array => $pops()->pluck('id')->all())
                            ->searchable()
                            ->preload()
                            ->nullable(),
                    ]),

                Forms\Components\Section::make('Double-Entry Accounts')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('from_account_id')
                            ->label('From / Credit (Cash/Bank)')
                            ->options(fn () => CashBankAccount::active()->availableTo(Auth::user(), 'can_withdraw')->pluck('name', 'id'))
                            ->in(fn (): array => CashBankAccount::active()->availableTo(Auth::user(), 'can_withdraw')->pluck('id')->all())
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('Account where money leaves / pays out'),

                        Forms\Components\Select::make('to_account_id')
                            ->label('To / Debit (Cash/Bank)')
                            ->options(fn () => CashBankAccount::active()->availableTo(Auth::user(), 'can_deposit')->pluck('name', 'id'))
                            ->in(fn (): array => CashBankAccount::active()->availableTo(Auth::user(), 'can_deposit')->pluck('id')->all())
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('Account where money enters / deposits'),

                        Forms\Components\Select::make('account_head_id')
                            ->label('Chart of Account Head')
                            ->options(AccountHead::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('Corresponding Income, Expense, or Liability head'),
                    ]),

                Forms\Components\Section::make('Particulars & Reference')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('subscriber_id')
                            ->label('Subscriber / Customer (Optional)')
                            ->options(fn () => Subscriber::visibleTo(Auth::user())->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\Select::make('zone_id')
                            ->label('Zone / SDT (Optional)')
                            ->options(fn () => Zone::visibleTo(Auth::user())->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\Textarea::make('description')
                            ->label('Description / Particulars')
                            ->placeholder('Describe transaction purpose, reference vouchers, etc.')
                            ->columnSpanFull()
                            ->nullable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('voucher_no')
                    ->label('Voucher No')
                    ->weight('bold')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('date')
                    ->label('Date')
                    ->dateTime('d-M-Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('voucher_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->color(fn (string $state): string => match ($state) {
                        'receipt' => 'success',
                        'payment' => 'warning',
                        'contra' => 'info',
                        'expense' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount')
                    ->money('BDT')
                    ->weight('bold')
                    ->sortable(),

                Tables\Columns\TextColumn::make('fromAccount.name')
                    ->label('From (Credit)')
                    ->badge()
                    ->color('warning')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('toAccount.name')
                    ->label('To (Debit)')
                    ->badge()
                    ->color('success')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('accountHead.name')
                    ->label('Head')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'raw' => 'warning',
                        'checked' => 'info',
                        'approved' => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('createdBy.name')
                    ->label('Entry By')
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'raw' => 'Raw',
                        'checked' => 'Checked',
                        'approved' => 'Approved',
                    ]),

                Tables\Filters\SelectFilter::make('voucher_type')
                    ->options([
                        'receipt' => 'Receipt',
                        'payment' => 'Payment',
                        'contra' => 'Contra',
                        'expense' => 'Expense',
                        'journal' => 'Journal',
                    ]),

                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'inflow' => 'Inflow',
                        'outflow' => 'Outflow',
                        'expense' => 'Expense',
                        'internal' => 'Internal',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('check')
                    ->label('Check')
                    ->icon('heroicon-o-check')
                    ->color('info')
                    ->visible(fn (Voucher $record) => $record->status === 'raw')
                    ->action(function (Voucher $record) {
                        $record->check(Auth::user());
                        Notification::make()->title('Voucher Checked')->success()->send();
                    }),

                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Voucher $record) => in_array($record->status, ['raw', 'checked']))
                    ->action(function (Voucher $record) {
                        $record->approve(Auth::user());
                        Notification::make()->title('Voucher Approved')->success()->send();
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('batch_check')
                        ->label('Check Selected')
                        ->icon('heroicon-o-check')
                        ->color('info')
                        ->action(fn ($records) => $records->each(fn (Voucher $v) => $v->check(Auth::user()))),

                    Tables\Actions\BulkAction::make('batch_approve')
                        ->label('Approve Selected')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->action(fn ($records) => $records->each(fn (Voucher $v) => $v->approve(Auth::user()))),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVouchers::route('/'),
            'create' => Pages\CreateVoucher::route('/create'),
            'edit' => Pages\EditVoucher::route('/{record}/edit'),
        ];
    }
}
