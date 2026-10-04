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
use Illuminate\Support\Facades\Auth;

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

        return ($user?->isMainPop() || $user?->hasMenuPermission('ledgers')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->latest('cheque_date');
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
                            ->options(CashBankAccount::whereIn('type', ['bank', 'cash'])->pluck('name', 'id'))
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
                            ->options(Pop::pluck('name', 'id'))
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
                    ->label('Deposit')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('info')
                    ->visible(fn (ChequeRecord $record) => $record->status === 'received')
                    ->form([
                        Forms\Components\Select::make('cash_bank_account_id')
                            ->label('Deposit to Bank Account')
                            ->options(CashBankAccount::pluck('name', 'id'))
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
                    ->label('Clear')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ChequeRecord $record) => in_array($record->status, ['received', 'deposited']))
                    ->requiresConfirmation()
                    ->action(function (ChequeRecord $record) {
                        $bankAccount = $record->cashBankAccount ?? CashBankAccount::first();

                        if ($bankAccount) {
                            app(AccountingService::class)->recordCashIn(
                                to: $bankAccount,
                                amount: (float) $record->amount,
                                notes: "Cheque Cleared: #{$record->cheque_no} ({$record->bank_name}) from {$record->customer_name}",
                                by: Auth::user()
                            );
                        }

                        $record->update(['status' => 'cleared']);
                        Notification::make()->title('Cheque Cleared and Deposited')->success()->send();
                    }),

                // 3. Bounce Cheque Action
                Tables\Actions\Action::make('mark_bounced')
                    ->label('Bounce')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (ChequeRecord $record) => in_array($record->status, ['received', 'deposited']))
                    ->requiresConfirmation()
                    ->action(function (ChequeRecord $record) {
                        $record->update(['status' => 'bounced']);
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
