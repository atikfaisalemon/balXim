<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BankMappingResource\Pages;
use App\Models\BankMapping;
use App\Models\CashBankAccount;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BankMappingResource extends Resource
{
    protected static ?string $model = BankMapping::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-pointing-in';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Bank Mapping';

    protected static ?int $navigationSort = 6;

    private const PERMISSIONS = [
        'entry' => 'Entry and View',
        'view' => 'View Only',
    ];

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('bank_mapping')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $query->whereHas('cashBankAccount', fn (Builder $account) => $account->availableTo($user))
            ->whereHas('user', fn (Builder $staff) => $staff->visibleTo($user));

        if (! static::canCreate()) {
            $query->where('user_id', $user->id);
        }

        return $query;
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->isMainPop()) {
            return $user->canManageMainBankMappings() && ! UserResource::isStaffPreview();
        }

        return $user->operatorZone() !== null
            && $user->hasZoneMenuLinkPermission('bank_mapping')
            && ($user->managedZone !== null || $user->hasActionPermission('bank_manage_mappings'));
    }

    public static function canEdit(Model $record): bool
    {
        $user = Auth::user();

        return static::canCreate()
            && ($user->isMainPop() || $record->user_id !== $user->id)
            && static::entryAccounts($user)->whereKey($record->cash_bank_account_id)->exists();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    private static function entryAccounts(User $user): Builder
    {
        return CashBankAccount::query()
            ->availableTo($user, 'can_deposit')
            ->availableTo($user, 'can_withdraw');
    }

    private static function assignableUsers(User $user): Builder
    {
        $query = User::visibleTo($user);

        return $query->whereKeyNot($user->id);
    }

    public static function form(Form $form): Form
    {
        $user = Auth::user();

        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('cash_bank_account_id')
                            ->label('Bank/Cash')
                            ->live()
                            ->options(fn () => static::entryAccounts($user)->active()->orderBy('name')->pluck('name', 'id'))
                            ->in(fn (): array => static::entryAccounts($user)->active()->orderBy('name')->pluck('id')->all())
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Select::make('user_id')
                            ->label('Employee')
                            ->disabled(fn (?BankMapping $record): bool => $user->isMainPop() && $record !== null)
                            ->rules(fn (Forms\Get $get, ?BankMapping $record): array => $user->isMainPop() ? [] : [
                                Rule::unique('bank_mappings', 'user_id')
                                    ->where('cash_bank_account_id', $get('cash_bank_account_id'))
                                    ->ignore($record),
                            ])
                            ->options(fn () => static::assignableUsers($user)->pluck('name', 'id'))
                            ->in(fn (): array => static::assignableUsers($user)->pluck('id')->all())
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Select::make('permission')
                            ->label('Permission')
                            ->options(fn (?BankMapping $record): array => static::permissionOptions($record))
                            ->in(fn (?BankMapping $record): array => array_keys(static::permissionOptions($record)))
                            ->required()
                            ->afterStateHydrated(function (Forms\Components\Select $component, ?BankMapping $record): void {
                                $component->state(match (true) {
                                    $record === null => null,
                                    $record->can_deposit && $record->can_withdraw => 'entry',
                                    ! $record->can_deposit && ! $record->can_withdraw => 'view',
                                    $record->can_deposit => 'deposit',
                                    default => 'withdrawal',
                                });
                            }),
                    ]),
            ]);
    }

    /** @return array<string, string> */
    private static function permissionOptions(?BankMapping $record): array
    {
        return self::PERMISSIONS + match (true) {
            $record === null || $record->can_deposit === $record->can_withdraw => [],
            $record->can_deposit => ['deposit' => 'Deposit and View'],
            default => ['withdrawal' => 'Withdrawal and View'],
        };
    }

    public static function saveMapping(array $data, ?BankMapping $record = null, string $statePath = 'data'): BankMapping
    {
        $actor = Auth::user();
        abort_unless($record ? static::canEdit($record) : static::canCreate(), 403);

        $isMain = $actor->isMainPop();
        $employeeId = $isMain && $record ? $record->user_id : $data['user_id'];

        return DB::transaction(function () use ($actor, $isMain, $employeeId, $data, $record, $statePath): BankMapping {
            $employee = static::assignableUsers($actor)->lockForUpdate()->findOrFail($employeeId);
            $account = static::entryAccounts($actor)->active()->lockForUpdate()->findOrFail($data['cash_bank_account_id']);
            $mapping = $record ? BankMapping::query()->lockForUpdate()->findOrFail($record->id) : new BankMapping;
            $checksDuplicate = ! $isMain || ! $mapping->exists || $mapping->cash_bank_account_id !== $account->id;
            $assignments = BankMapping::query()->where('user_id', $employee->id)
                ->when($mapping->exists, fn (Builder $query) => $query->whereKeyNot($mapping->id))
                ->when($isMain,
                    fn (Builder $query) => $query->whereHas('cashBankAccount', fn (Builder $bank) => $bank->mainPanel()),
                    fn (Builder $query) => $query->where('cash_bank_account_id', $account->id),
                );

            if ($checksDuplicate && $assignments->exists()) {
                throw ValidationException::withMessages([
                    $statePath.'.user_id' => $isMain
                        ? 'This employee already has a bank assignment. Edit the existing mapping to change it.'
                        : 'This employee already has access to this account.',
                ]);
            }

            $mapping->fill([
                'cash_bank_account_id' => $account->id,
                'user_id' => $employee->id,
                'can_deposit' => in_array($data['permission'], ['entry', 'deposit'], true),
                'can_withdraw' => in_array($data['permission'], ['entry', 'withdrawal'], true),
            ])->save();

            return $mapping;
        });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('cashBankAccount.name')
                    ->label('Bank/Cash')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Allowed To')
                    ->weight('medium')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('permission')
                    ->label('Permission')
                    ->state(fn (BankMapping $mapping): string => match (true) {
                        $mapping->can_deposit && $mapping->can_withdraw => 'Entry and View',
                        $mapping->can_deposit => 'Deposit and View',
                        $mapping->can_withdraw => 'Withdrawal and View',
                        default => 'View Only',
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBankMappings::route('/'),
            'create' => Pages\CreateBankMapping::route('/create'),
            'edit' => Pages\EditBankMapping::route('/{record}/edit'),
        ];
    }
}
