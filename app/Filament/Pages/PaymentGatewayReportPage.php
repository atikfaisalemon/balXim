<?php

namespace App\Filament\Pages;

use App\Models\MobileBankingLog;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class PaymentGatewayReportPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'REPORTS';

    protected static ?string $navigationLabel = 'Payment GW Report';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.payment-gateway-report-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('payment_gateway_report')) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(MobileBankingLog::visibleTo(Auth::user())->where('channel', 'PGW')->latest('id'))
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Txn Date')->dateTime('d M Y, h:i A')->sortable(),
                Tables\Columns\TextColumn::make('subscriber.customer_id')->label('Cust ID')->default('-'),
                Tables\Columns\TextColumn::make('trx_id')->label('Order / Trx ID')->copyable()->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('subscriber.name')->label('Customer Name')->default(fn (MobileBankingLog $r) => $r->customer_username),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors(['success' => 'completed', 'danger' => 'failed']),
                Tables\Columns\TextColumn::make('amount')->label('Amount')->money('BDT')->weight('bold'),
                Tables\Columns\BadgeColumn::make('gateway')->label('PGW')->colors(['danger' => 'BKASH', 'warning' => 'NAGAD']),
                Tables\Columns\TextColumn::make('ref')->label('Card / Channel')->default('MFS Wallet'),
                Tables\Columns\TextColumn::make('pop.name')->label('Owner POP')->default('Main POP'),
                Tables\Columns\TextColumn::make('remarks')->label('Remarks')->limit(20)->default('-'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('gateway')
                    ->options([
                        'BKASH' => 'bKash',
                        'NAGAD' => 'Nagad',
                        'SSLCOMMERZ' => 'SSLCommerz',
                    ]),
            ]);
    }
}
