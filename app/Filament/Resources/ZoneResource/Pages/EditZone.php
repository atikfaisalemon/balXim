<?php

namespace App\Filament\Resources\ZoneResource\Pages;

use App\Filament\Resources\ZoneResource;
use App\Models\Zone;
use App\Support\ResellerSettings;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EditZone extends EditRecord
{
    protected static string $resource = ZoneResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        unset($data['password']);

        if (! auth()->user()->hasActionPermission('view_passwords')) {
            unset($data['plain_password_hint']);
        }

        $data['reseller_settings'] = array_replace(
            $data['reseller_settings'] ?? [],
            ResellerSettings::formValues($this->record),
        );

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($data['login_username'] !== $this->record->login_username) {
            validator($data, ['login_username' => ['required', Rule::unique('users', 'username')]])->validate();
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $zone = Zone::query()->lockForUpdate()->findOrFail($record->getKey());
            if (isset($data['reseller_settings'])) {
                $data['reseller_settings'] = array_replace(
                    $zone->reseller_settings ?? [],
                    array_intersect_key($data['reseller_settings'], ResellerSettings::FIELDS),
                );
            }

            $updated = parent::handleRecordUpdate($zone, $data);
            $record->refresh();

            return $updated;
        }, attempts: 3);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
