<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceResource\Pages;
use App\Models\Invoice;
use App\Models\Subscriber;
use App\Services\BillingService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'Invoices';

    protected static ?int $navigationSort = 20;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('payments') || $user?->hasActionPermission('btrc_form_view') || $user?->hasActionPermission('view_reports')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user && ! $user->isMainPop()) {
            $query->whereHas('subscriber', fn ($q) => $q->visibleTo($user));
        }

        return $query;
    }

    public static function canView(Model $record): bool
    {
        $user = Auth::user();
        if ($user && ! $user->isMainPop()) {
            return static::getEloquentQuery()->whereKey($record->getKey())->exists();
        }

        return true;
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->isMainPop() ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return static::canCreate();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canCreate() && $record->billed_zone_id === null;
    }

    public static function canDeleteAny(): bool
    {
        return static::canCreate();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Invoice Overview')
                    ->schema([
                        Forms\Components\TextInput::make('invoice_number')
                            ->label('Invoice Number')
                            ->default(fn () => 'INV-'.date('Ym').'-'.mt_rand(1000, 9999))
                            ->required()
                            ->unique(ignoreRecord: true),
                        Forms\Components\Select::make('subscriber_id')
                            ->label('Customer / Subscriber')
                            ->relationship(
                                name: 'subscriber',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) => Auth::user() && ! Auth::user()->isMainPop()
                                    ? $query->visibleTo(Auth::user())
                                    : $query
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $sub = Subscriber::find($state);
                                    if ($sub) {
                                        $set('package_id', $sub->package_id);
                                        $set('amount', $sub->package?->price ?? 0);
                                        $set('due_date', $sub->expiry_date ? $sub->expiry_date->format('Y-m-d') : now()->addDays(3)->format('Y-m-d'));
                                    }
                                }
                            }),
                        Forms\Components\Select::make('package_id')
                            ->label('Internet Package')
                            ->relationship('package', 'name')
                            ->required(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Invoice Total (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Payment Due Date')
                            ->default(now()->addDays(3))
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Payment Status')
                            ->options([
                                'unpaid' => 'Unpaid',
                                'paid' => 'Paid',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('unpaid')
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Invoice Notes / Remarks')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Invoice #')
                    ->searchable()
                    ->weight('bold')
                    ->copyable(),
                Tables\Columns\TextColumn::make('subscriber.name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (Invoice $record): string => $record->subscriber ? ($record->subscriber->pppoe_username.' | '.$record->subscriber->phone) : 'No user'),
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount')
                    ->money('BDT')
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('zone_wholesale_amount')
                    ->label('Zone Wallet Charge')
                    ->money('BDT')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'unpaid' => 'danger',
                        'cancelled' => 'gray',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Paid At')
                    ->dateTime('d M Y, h:i A')
                    ->placeholder('Unpaid'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'paid' => 'Paid',
                        'cancelled' => 'Cancelled',
                    ]),
            ])
            ->actions([
                // Quick Collect Payment Action
                Tables\Actions\Action::make('collectPayment')
                    ->authorize(fn (): bool => Auth::user()->isMainPop() || Auth::user()->hasActionPermission('add_payment'))
                    ->label('Collect Bill')
                    ->icon('heroicon-o-currency-dollar')
                    ->color('success')
                    ->visible(fn (Invoice $record): bool => in_array($record->status, ['unpaid', 'partial'], true))
                    ->modalHeading('Collect Customer Payment')
                    ->modalDescription('Settling this invoice will automatically extend the customer subscription and re-enable their internet access on MikroTik.')
                    ->form([
                        Forms\Components\Select::make('payment_method')
                            ->label('Payment Method')
                            ->options([
                                'cash' => 'Cash',
                                'bkash' => 'bKash',
                                'nagad' => 'Nagad',
                                'rocket' => 'Rocket',
                                'bank_transfer' => 'Bank Transfer',
                            ])
                            ->default('cash')
                            ->required(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Amount Received')
                            ->numeric()
                            ->prefix('৳')
                            ->default(fn (Invoice $record): float => $record->outstandingAmount())
                            ->minValue(0.01)
                            ->maxValue(fn (Invoice $record): float => $record->outstandingAmount())
                            ->required(),
                        Forms\Components\TextInput::make('transaction_id')
                            ->label('Transaction ID / Reference')
                            ->placeholder('e.g. bKash TrxID or Money Receipt #'),
                        Forms\Components\TextInput::make('notes')
                            ->label('Payment Notes')
                            ->placeholder('Optional notes'),
                    ])
                    ->action(function (Invoice $record, array $data, BillingService $billingService) {
                        $payment = $billingService->collectPayment(
                            invoice: $record,
                            amount: (float) $data['amount'],
                            method: $data['payment_method'],
                            transactionId: $data['transaction_id'] ?? null,
                            receivedBy: Auth::user()?->name ?? 'Admin',
                            notes: $data['notes'] ?? null
                        );

                        Notification::make()
                            ->title('Payment Collected Successfully!')
                            ->body("৳{$payment->amount} received for {$record->subscriber->name}.")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('printReceipt')
                    ->label('Print Receipt')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn (Invoice $record): string => route('invoices.print', $record))
                    ->openUrlInNewTab(),

                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->recordAction(Tables\Actions\ViewAction::class)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->before(fn (Collection $records) => abort_if(
                            $records->contains(fn (Invoice $invoice): bool => $invoice->billed_zone_id !== null),
                            422,
                            'The selection includes a posted reseller invoice.',
                        )),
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
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
