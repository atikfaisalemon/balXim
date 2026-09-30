<?php

namespace App\Filament\Resources\SmsLogResource\Pages;

use App\Filament\Resources\SmsLogResource;
use App\Models\Subscriber;
use App\Services\SmsService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListSmsLogs extends ListRecords
{
    protected static string $resource = SmsLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('sendSms')
                ->label('Send Custom SMS')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->form([
                    Forms\Components\Select::make('subscriber_id')
                        ->label('Select Subscriber (Optional)')
                        ->options(Subscriber::all()->pluck('name', 'id'))
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function ($state, Forms\Set $set) {
                            if ($state) {
                                $sub = Subscriber::find($state);
                                if ($sub) {
                                    $set('phone', $sub->phone);
                                }
                            }
                        }),
                    Forms\Components\TextInput::make('phone')
                        ->label('Recipient Phone Number')
                        ->tel()
                        ->placeholder('01700000000')
                        ->required(),
                    Forms\Components\Textarea::make('message')
                        ->label('SMS Message')
                        ->rows(3)
                        ->placeholder('Type message text here...')
                        ->required(),
                ])
                ->action(function (array $data, SmsService $smsService) {
                    $sub = ! empty($data['subscriber_id']) ? Subscriber::find($data['subscriber_id']) : null;
                    $smsService->send($data['phone'], $data['message'], $sub);

                    Notification::make()
                        ->title('SMS Dispatched')
                        ->body("SMS successfully sent to {$data['phone']}.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
