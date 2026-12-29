<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use App\Models\UserActivityLog;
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

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'Customer Payments';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        return $user ? $query->whereHas('subscriber', fn ($customers) => $customers->visibleTo($user))
            : $query->whereRaw('1 = 0');
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('customer_payments', $user->hasActionPermission('add_payment') || $user->hasActionPermission('renew_subscriber'))) ?? false;
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        return $user && ($user->canReceiveCustomerPayments()
            || ($user->isMainPop() && $user->hasMenuPermission('add_customer_payment')));
    }

    public static function canView(Model $record): bool
    {
        $user = Auth::user();
        if ($user && ! $user->isMainPop()) {
            return static::getEloquentQuery()->whereKey($record->getKey())->exists();
        }

        return true;
    }

    public static function canEdit(Model $record): bool
    {
        $user = Auth::user();

        return $user?->isMainPop() && $user->hasActionPermission('edit_customer_payment');
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record) && Auth::user()->hasActionPermission('return_payment');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Payment Transaction')
                    ->schema([
                        Forms\Components\Select::make('invoice_id')
                            ->label('Invoice')
                            ->relationship(
                                name: 'invoice',
                                titleAttribute: 'invoice_number',
                                modifyQueryUsing: fn (Builder $query) => Auth::user() && ! Auth::user()->isMainPop()
                                    ? $query->whereHas('subscriber', fn ($q) => $q->visibleTo(Auth::user()))
                                    : $query
                            )
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('subscriber_id')
                            ->label('Customer')
                            ->relationship(
                                name: 'subscriber',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) => Auth::user() && ! Auth::user()->isMainPop()
                                    ? $query->visibleTo(Auth::user())
                                    : $query
                            )
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Amount Paid')
                            ->numeric()
                            ->prefix('৳')
                            ->required(),
                        Forms\Components\Select::make('payment_method')
                            ->label('Payment Method')
                            ->options([
                                'cash' => 'Cash',
                                'bkash' => 'bKash',
                                'nagad' => 'Nagad',
                                'rocket' => 'Rocket',
                                'bank_transfer' => 'Bank Transfer',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('transaction_id')
                            ->label('Transaction ID / Receipt #'),
                        Forms\Components\TextInput::make('received_by')
                            ->label('Collected By'),
                        Forms\Components\DateTimePicker::make('payment_date')
                            ->label('Date of Payment')
                            ->default(now())
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->header(view('filament.hooks.responsive-table-columns'))
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('Receipt #')
                    ->formatStateUsing(fn (int $state): string => 'RCP-'.str_pad((string) $state, 5, '0', STR_PAD_LEFT))
                    ->weight('bold')
                    ->sortable(),
                Tables\Columns\TextColumn::make('subscriber.name')
                    ->label('Customer')
                    ->extraHeaderAttributes(['class' => 'responsive-table-identity'])
                    ->extraCellAttributes(['class' => 'responsive-table-identity'])
                    ->wrapHeader()
                    ->wrap()
                    ->searchable()
                    ->description(fn (Payment $record): string => $record->subscriber?->phone ?? ''),
                Tables\Columns\TextColumn::make('invoice.invoice_number')
                    ->label('Invoice #')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount Paid')
                    ->extraHeaderAttributes(['class' => 'responsive-table-primary responsive-table-amount'])
                    ->extraCellAttributes(['class' => 'responsive-table-primary'])
                    ->wrapHeader()
                    ->alignEnd()
                    ->formatStateUsing(fn ($state): string => '৳'.number_format((float) $state, 2))
                    ->sortable()
                    ->weight('bold')
                    ->color('success'),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'bkash' => 'danger',
                        'nagad' => 'warning',
                        'cash' => 'success',
                        'bank_transfer' => 'info',
                        default => 'primary',
                    })
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                Tables\Columns\TextColumn::make('transaction_id')
                    ->label('Trx ID')
                    ->placeholder('None')
                    ->copyable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('received_by')
                    ->label('Collected By')
                    ->placeholder('System'),
                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Paid Date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('payment_method')
                    ->options([
                        'cash' => 'Cash',
                        'bkash' => 'bKash',
                        'nagad' => 'Nagad',
                        'rocket' => 'Rocket',
                        'bank_transfer' => 'Bank Transfer',
                    ]),
            ])
            ->actions(Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('printReceipt')
                    ->label('Print Receipt')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn (Payment $record): string => route('payments.print', $record))
                    ->openUrlInNewTab(),

                Tables\Actions\Action::make('undoRecharge')
                    ->label('Undo Recharge')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->visible(fn (): bool => Auth::user()?->canUndoCustomerRecharge() ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Undo Recharge / Reverse Payment')
                    ->modalDescription('This will reverse the payment amount from the subscriber balance, remove this receipt, and record an Undo Recharge audit log.')
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('Undo Reason / Remarks')
                            ->required()
                            ->placeholder('e.g. Wrong customer recharged or duplicate entry'),
                    ])
                    ->action(function (Payment $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $subscriber = $record->subscriber;
                            $amount = (float) $record->amount;

                            if ($subscriber) {
                                $subscriber->decrement('balance', $amount);
                            }

                            UserActivityLog::create([
                                'user_id' => Auth::id(),
                                'subscriber_id' => $subscriber?->id,
                                'action' => 'Undo Recharge',
                                'module' => 'HOME / SOHO',
                                'remarks' => sprintf(
                                    'Undid receipt %s (৳%s). Reason: %s',
                                    $record->receipt_number ?? ('#'.$record->id),
                                    number_format($amount, 2),
                                    $data['reason']
                                ),
                                'amount' => -$amount,
                                'balance' => $subscriber?->fresh()?->balance,
                                'pop_id' => $subscriber?->pop_id ?? Auth::user()?->pop_id,
                                'ip_address' => request()->ip(),
                                'created_at' => now(),
                            ]);

                            $record->delete();
                        });

                        Notification::make()
                            ->title('Recharge Undone')
                            ->body('Payment reversed and logged in User Activity Log.')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])->extraAttributes(['aria-label' => 'Payment actions']))
            ->recordAction(Tables\Actions\ViewAction::class)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'create' => Pages\CreatePayment::route('/create'),
            'edit' => Pages\EditPayment::route('/{record}/edit'),
        ];
    }
}
