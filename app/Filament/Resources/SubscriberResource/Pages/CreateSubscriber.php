<?php

namespace App\Filament\Resources\SubscriberResource\Pages;

use App\Filament\Resources\SubscriberResource;
use App\Models\Pop;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateSubscriber extends CreateRecord
{
    protected static string $resource = SubscriberResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();

        if ($user && ! $user->isMainPop()) {
            // Branch POP can only create subscribers belonging to their own POP
            $data['pop_id'] = $user->pop_id;
        } elseif (empty($data['pop_id'])) {
            // When Main POP creates a user and no POP is specified, default to Main POP
            $data['pop_id'] = $user?->pop_id ?? Pop::where('is_main', true)->value('id');
        }

        return $data;
    }
}
