<?php

namespace App\Filament\Pages;

use App\Models\MobileBankingLog;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class MobileBankingLogPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?string $navigationGroup = 'REPORTS';

    protected static ?string $navigationLabel = 'Mobile Banking Log';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.mobile-banking-log-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('bkash_api_log')) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(MobileBankingLog::visibleTo(Auth::user())->latest('id'))
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('SL')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->label('Date')->dateTime('d M Y, h:i A')->sortable(),
                Tables\Columns\TextColumn::make('subscriber.customer_id')->label('Cust ID')->default('-'),
                Tables\Columns\TextColumn::make('customer_username')->label('Username')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('amount')->label('Amount')->money('BDT')->weight('bold')->color('success'),
                Tables\Columns\TextColumn::make('trx_id')->label('TrnxID')->copyable()->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('remarks')->label('Remarks')->limit(25)->default('-'),
                Tables\Columns\TextColumn::make('ref')->label('Ref')->default('-'),
                Tables\Columns\TextColumn::make('pop.name')->label('POP')->default('Main POP'),
                Tables\Columns\BadgeColumn::make('gateway')
                    ->label('Channel')
                    ->colors([
                        'danger' => 'BKASH',
                        'warning' => 'NAGAD',
                        'info' => 'SSLCOMMERZ',
                        'success' => 'SHURJOPAY',
                    ]),
                Tables\Columns\TextColumn::make('sender_number')->label('Sender')->default('-'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('gateway')
                    ->options([
                        'BKASH' => 'bKash',
                        'NAGAD' => 'Nagad',
                        'SSLCOMMERZ' => 'SSLCommerz',
                        'SHURJOPAY' => 'Shurjopay',
                    ]),
            ]);
    }
}
