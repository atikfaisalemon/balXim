<?php

namespace App\Filament\Resources\BankMappingResource\Pages;

use App\Filament\Resources\BankMappingResource;
use Filament\Actions;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListBankMappings extends ListRecords
{
    protected static string $resource = BankMappingResource::class;

    protected function authorizeAccess(): void
    {
        abort_unless(BankMappingResource::canViewAny(), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('assignBankCash')
                ->label('Assign Bank/Cash')
                ->authorize(fn (): bool => BankMappingResource::canCreate())
                ->form(fn (Form $form): Form => BankMappingResource::form($form))
                ->modalSubmitActionLabel('Save')
                ->action(function (array $data, Form $form): void {
                    BankMappingResource::saveMapping($data, statePath: $form->getStatePath());

                    Notification::make()->title('Bank/Cash assigned')->success()->send();
                }),
        ];
    }
}
