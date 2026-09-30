<?php

namespace App\Filament\Resources\TicketTopicResource\Pages;

use App\Filament\Resources\TicketTopicResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTicketTopics extends ListRecords
{
    protected static string $resource = TicketTopicResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
