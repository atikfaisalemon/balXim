<?php

namespace App\Filament\Resources\SubscriberResource\RelationManagers;

use App\Models\Invoice;
use App\Services\BillingService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Billing Invoices Ledger';

    protected static ?string $icon = 'heroicon-o-document-text';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (auth()->user()?->hasAnyActionPermission('view_customer_invoice', 'view_reports') ?? false)
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('invoice_number')
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Invoice #')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->badge()
                    ->color('primary')
                    ->placeholder('Custom Plan'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount')
                    ->money('BDT')
                    ->weight('bold'),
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
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Settled At')
                    ->dateTime('d M Y, h:i A')
                    ->placeholder('Pending'),
            ])
            ->actions([
                // Quick Collect Bill Action
                Tables\Actions\Action::make('collect')
                    ->authorize(fn (): bool => (Auth::user()?->isMainPop() || Auth::user()?->hasActionPermission('add_payment')) ?? false)
                    ->label('Collect Bill')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (Invoice $record): bool => in_array($record->status, ['unpaid', 'partial'], true))
                    ->modalHeading('Collect Invoice Payment')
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
                            ->label('Amount (৳)')
                            ->numeric()
                            ->default(fn (Invoice $record): float => $record->outstandingAmount())
                            ->minValue(0.01)
                            ->maxValue(fn (Invoice $record): float => $record->outstandingAmount())
                            ->required(),
                        Forms\Components\TextInput::make('transaction_id')
                            ->label('Transaction ID / Ref #')
                            ->placeholder('e.g. TRX12345'),
                    ])
                    ->action(function (Invoice $record, array $data, BillingService $billingService) {
                        $payment = $billingService->collectPayment(
                            invoice: $record,
                            amount: (float) $data['amount'],
                            method: $data['payment_method'],
                            transactionId: $data['transaction_id'] ?? null,
                            receivedBy: Auth::user()?->name ?? 'Admin'
                        );

                        Notification::make()
                            ->title('Payment Received!')
                            ->body("৳{$payment->amount} collected.")
                            ->success()
                            ->send();
                    }),

                // Print Receipt Action
                Tables\Actions\Action::make('print')
                    ->label('Print Receipt')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (Invoice $record): string => route('invoices.print', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
