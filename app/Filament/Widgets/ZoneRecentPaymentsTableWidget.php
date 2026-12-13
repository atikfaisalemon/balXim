<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\SubscriberResource;
use App\Models\Payment;
use App\Services\PanelDashboardService;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class ZoneRecentPaymentsTableWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = -1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PanelDashboardService::canView();
    }

    public function table(Table $table): Table
    {
        $service = app(PanelDashboardService::class);

        return $table
            ->heading('Recent Customer Payments')
            ->header(fn (Table $table): View => view('filament.hooks.responsive-table-columns', ['table' => $table]))
            ->queryStringIdentifier('dashboardPayments')
            ->query(fn (): Builder => $service->homePayments(auth()->user())->with('subscriber')->latest('payment_date'))
            ->columns([
                Tables\Columns\TextColumn::make('receipt_no')
                    ->label('Receipt / Trx')
                    ->badge()
                    ->color('gray')
                    ->copyable()
                    ->searchable()
                    ->default(fn (Payment $record): string => $record->transaction_id ?? "REC-{$record->id}"),

                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Payment Date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),

                Tables\Columns\TextColumn::make('subscriber.name')
                    ->label('Customer')
                    ->extraHeaderAttributes(['class' => 'responsive-table-identity'])
                    ->extraCellAttributes(['class' => 'responsive-table-identity'])
                    ->wrap()
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (Payment $record): string => $record->subscriber?->pppoe_username ?? '-'),

                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->color(fn (string $state): string => match (strtolower($state)) {
                        'cash' => 'success',
                        'bkash' => 'danger',
                        'nagad' => 'warning',
                        'bank' => 'info',
                        'credit' => 'gray',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount Paid')
                    ->extraHeaderAttributes(['class' => 'responsive-table-primary responsive-table-amount'])
                    ->extraCellAttributes(['class' => 'responsive-table-primary'])
                    ->alignEnd()
                    ->wrapHeader()
                    ->weight('bold')
                    ->color('success')
                    ->formatStateUsing(fn ($state): string => '৳'.number_format((float) $state, 2))
                    ->sortable(),

                Tables\Columns\TextColumn::make('received_by')
                    ->label('Collected By')
                    ->placeholder('N/A')
                    ->badge()
                    ->color('gray'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('newPayment')
                    ->label('New Payment')
                    ->icon('heroicon-m-plus')
                    ->button()
                    ->color('success')
                    ->size('sm')
                    ->url(fn (): string => PaymentResource::getUrl('create'))
                    ->visible(fn (): bool => PaymentResource::canCreate()),
            ])
            ->actions(Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('viewSubscriber')
                    ->label('Customer')
                    ->icon('heroicon-m-user')
                    ->color('gray')
                    ->visible(fn (Payment $record): bool => $record->subscriber && SubscriberResource::canView($record->subscriber))
                    ->url(fn (Payment $record): string => SubscriberResource::getUrl('view', ['record' => $record->subscriber_id])),
            ])->extraAttributes(['aria-label' => 'Recent payment actions']))
            ->emptyStateHeading('No Payments Recorded Yet')
            ->emptyStateDescription('Payments collected from customers in this panel will appear here.')
            ->emptyStateIcon('heroicon-o-currency-dollar')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
