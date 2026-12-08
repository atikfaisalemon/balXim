<?php

namespace App\Filament\Resources\PopResource\Pages;

use App\Filament\Resources\PopResource;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePop extends CreateRecord
{
    protected static string $resource = PopResource::class;

    protected static string $view = 'filament.resources.pop-resource.pages.create-pop';

    public function getHeading(): string
    {
        return '';
    }

    public function form(Form $form): Form
    {
        return PopResource::creationForm($form);
    }

    protected function handleRecordCreation(array $data): Model
    {
        return PopResource::createOwnedPop($data);
    }

    protected function getRedirectUrl(): string
    {
        return PopResource::getUrl('index');
    }
}
