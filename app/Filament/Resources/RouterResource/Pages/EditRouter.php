<?php

namespace App\Filament\Resources\RouterResource\Pages;

use App\Filament\Resources\RouterResource;
use App\Services\MikrotikService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditRouter extends EditRecord
{
    protected static string $resource = RouterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('testConnection')
                ->label('Test Connection')
                ->icon('heroicon-o-signal')
                ->color('success')
                ->action(function (MikrotikService $mikrotik) {
                    $res = $mikrotik->testConnection($this->record);
                    if ($res['success']) {
                        Notification::make()
                            ->title('Connected Successfully!')
                            ->body("Connected to {$res['identity']} (RouterOS {$res['version']}) | Uptime: {$res['uptime']} | CPU: {$res['cpu_load']}")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Connection Failed')
                            ->body($res['message'])
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
            Actions\DeleteAction::make(),
        ];
    }
}
