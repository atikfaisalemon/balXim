<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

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

        if ($user && ! $user->isMainPop()) {
            $query->whereHas('subscriber', fn ($q) => $q->where('pop_id', $user->pop_id));
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('payments') || $user?->hasActionPermission('add_payment') || $user?->hasActionPermission('renew_subscriber')) ?? false;
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasActionPermission('add_payment') || $user?->hasActionPermission('renew_subscriber')) ?? false;
    }

    public static function canView(Model $record): bool
    {
        $user = Auth::user();
        if ($user && ! $user->isMainPop()) {
            return $record->subscriber?->pop_id === $user->pop_id;
        }

        return true;
    }

    public static function canEdit(Model $record): bool
    {
        $user = Auth::user();
        if ($user && ! $user->isMainPop()) {
            return $record->subscriber?->pop_id === $user->pop_id;
        }

        return true;
    }

    public static function canDelete(Model $record): bool
    {
        $user = Auth::user();
        if ($user && ! $user->isMainPop()) {
            return false;
        }

        return true;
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
                                    ? $query->whereHas('subscriber', fn ($q) => $q->where('pop_id', Auth::user()->pop_id))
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
                                    ? $query->where('pop_id', Auth::user()->pop_id)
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
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('Receipt #')
                    ->formatStateUsing(fn (int $state): string => 'RCP-'.str_pad((string) $state, 5, '0', STR_PAD_LEFT))
                    ->weight('bold')
                    ->sortable(),
                Tables\Columns\TextColumn::make('subscriber.name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (Payment $record): string => $record->subscriber?->phone ?? ''),
                Tables\Columns\TextColumn::make('invoice.invoice_number')
                    ->label('Invoice #')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount Paid')
                    ->money('BDT')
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
            ->actions([
                Tables\Actions\Action::make('printReceipt')
                    ->label('Print Receipt')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn (Payment $record): string => route('payments.print', $record))
                    ->openUrlInNewTab(),

                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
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
