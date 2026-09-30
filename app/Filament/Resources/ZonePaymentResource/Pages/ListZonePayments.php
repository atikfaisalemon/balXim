<?php

namespace App\Filament\Resources\ZonePaymentResource\Pages;

use App\Filament\Resources\ZonePaymentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListZonePayments extends ListRecords
{
    protected static string $resource = ZonePaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('exportCsv')
                ->label('Export Collections (CSV)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(fn () => route('zone-payments.export-csv'))
                ->openUrlInNewTab(),
            Actions\CreateAction::make()->label('Record Zone Collection'),
        ];
    }
}
