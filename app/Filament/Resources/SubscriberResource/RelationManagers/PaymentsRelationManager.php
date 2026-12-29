<?php

namespace App\Filament\Resources\SubscriberResource\RelationManagers;

use App\Filament\Resources\PaymentResource;
use App\Models\Payment;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Payment Collections Ledger';

    protected static ?string $icon = 'heroicon-o-banknotes';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return ((auth()->user()?->hasAnyActionPermission('view_customer_payment_history', 'view_reports') ?? false)
            || PaymentResource::canViewAny())
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('transaction_id')
            ->defaultSort('payment_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('transaction_id')
                    ->label('Trx ID / Receipt #')
                    ->weight('bold')
                    ->searchable()
                    ->default(fn (Payment $record): string => 'CASH-REC-'.$record->id),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount Paid')
                    ->money('BDT')
                    ->weight('bold')
                    ->color('success'),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Payment Date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                Tables\Columns\TextColumn::make('received_by')
                    ->label('Collected By')
                    ->placeholder('System'),
            ])
            ->actions([
                Tables\Actions\Action::make('print')
                    ->label('Print Receipt')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->visible(fn (Payment $record): bool => ! empty($record->invoice_id))
                    ->url(fn (Payment $record): string => route('invoices.print', $record->invoice_id))
                    ->openUrlInNewTab(),
            ]);
    }
}
