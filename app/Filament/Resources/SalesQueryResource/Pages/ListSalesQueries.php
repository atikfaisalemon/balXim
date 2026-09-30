<?php

namespace App\Filament\Resources\SalesQueryResource\Pages;

use App\Filament\Resources\SalesQueryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListSalesQueries extends ListRecords
{
    protected static string $resource = SalesQueryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->mutateFormDataUsing(function (array $data): array {
                    $data['entry_by'] = Auth::id();

                    return $data;
                }),
        ];
    }
}
