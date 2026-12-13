<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\SubscriberResource;
use App\Models\Subscriber;
use App\Services\PanelDashboardService;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ZoneCustomerDueTableWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = -2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PanelDashboardService::canView();
    }

    public function table(Table $table): Table
    {
        $service = app(PanelDashboardService::class);

        return $table
            ->heading('Customer Outstanding Dues')
            ->header(fn (Table $table): View => view('filament.hooks.responsive-table-columns', ['table' => $table]))
            ->queryStringIdentifier('dashboardDue')
            ->query(fn (): Builder => $service->homeSubscribers(Auth::user())->where('balance', '<', 0)->orderBy('balance'))
            ->columns([
                Tables\Columns\TextColumn::make('customer_id')
                    ->label('Cust ID')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Customer')
                    ->extraHeaderAttributes(['class' => 'responsive-table-identity'])
                    ->extraCellAttributes(['class' => 'responsive-table-identity'])
                    ->wrap()
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (Subscriber $record): string => $record->phone ?? '-'),

                Tables\Columns\TextColumn::make('pppoe_username')
                    ->label('PPPoE Username')
                    ->copyable()
                    ->searchable()
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->badge()
                    ->color('info')
                    ->placeholder('N/A'),

                Tables\Columns\TextColumn::make('net_monthly_bill')
                    ->label('Monthly Fee')
                    ->money('BDT'),

                Tables\Columns\TextColumn::make('expiry_date')
                    ->label('Expiry Date')
                    ->date('d M Y')
                    ->sortable()
                    ->badge()
                    ->color(fn (Subscriber $record): string => $record->expiry_date && $record->expiry_date->isPast() ? 'danger' : 'warning'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'expired' => 'danger',
                        'disabled' => 'gray',
                        default => 'warning',
                    }),

                Tables\Columns\TextColumn::make('balance')
                    ->label('Outstanding Due')
                    ->extraHeaderAttributes(['class' => 'responsive-table-primary responsive-table-amount'])
                    ->extraCellAttributes(['class' => 'responsive-table-primary'])
                    ->alignEnd()
                    ->wrapHeader()
                    ->weight('bold')
                    ->color('danger')
                    ->formatStateUsing(fn ($state): string => '৳'.number_format(abs((float) $state), 2))
                    ->sortable(),
            ])
            ->actions(Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('collectDue')
                    ->label('Collect Due')
                    ->icon('heroicon-m-banknotes')
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->visible(fn (Subscriber $record): bool => SubscriberResource::canView($record)
                        && (Auth::user()->hasActionPermission('add_payment') || Auth::user()->hasActionPermission('renew_subscriber')))
                    ->url(fn (Subscriber $record): string => SubscriberResource::getUrl('view', ['record' => $record, 'action' => 'receivePayment'])),

                Tables\Actions\Action::make('view')
                    ->label('View')
                    ->icon('heroicon-m-eye')
                    ->color('gray')
                    ->visible(fn (Subscriber $record): bool => SubscriberResource::canView($record))
                    ->url(fn (Subscriber $record): string => SubscriberResource::getUrl('view', ['record' => $record])),
            ])->extraAttributes(['aria-label' => 'Customer due actions']))
            ->emptyStateHeading('No Outstanding Customer Dues')
            ->emptyStateDescription('All customers in this panel have zero overdue balance.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
