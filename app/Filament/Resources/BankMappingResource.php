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
use Illuminate\Support\Facades\Auth;

class BankMappingResource extends Resource
{
    protected static ?string $model = BankMapping::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-pointing-in';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Bank Mapping';

    protected static ?int $navigationSort = 6;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('ledgers')) ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Assign Bank/Cash Drawer to User')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('cash_bank_account_id')
                            ->label('Bank / Cash Account')
                            ->options(CashBankAccount::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Select::make('user_id')
                            ->label('Allowed Staff / User')
                            ->options(User::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Toggle::make('can_deposit')
                            ->label('Can Deposit / Collect Cash IN')
                            ->default(true),

                        Forms\Components\Toggle::make('can_withdraw')
                            ->label('Can Withdraw / Transfer / Expense')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('cashBankAccount.name')
                    ->label('Bank/Cash Account')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Allowed User / Operator')
                    ->weight('medium')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\IconColumn::make('can_deposit')
                    ->label('Deposit')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),

                Tables\Columns\IconColumn::make('can_withdraw')
                    ->label('Withdraw')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),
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
