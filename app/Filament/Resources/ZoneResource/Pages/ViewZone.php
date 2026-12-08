<?php

namespace App\Filament\Resources\ZoneResource\Pages;

use App\Filament\Resources\ZonePaymentResource;
use App\Filament\Resources\ZoneResource;
use App\Models\Zone;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Hash;

class ViewZone extends ViewRecord
{
    protected static string $resource = ZoneResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()->label('Edit Zone Info'),

            // 1. Add Payment / Deposit
            Actions\Action::make('addPayment')
                ->authorize(fn (): bool => ZonePaymentResource::canCreate())
                ->label('Record Payment')
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->form([
                    Forms\Components\TextInput::make('amount')
                        ->label('Amount Paid (৳)')
                        ->numeric()
                        ->prefix('৳')
                        ->required(),
                    Forms\Components\DateTimePicker::make('payment_date')
                        ->label('Payment Date')
                        ->default(now())
                        ->required(),
                    Forms\Components\Select::make('payment_method')
                        ->label('Payment Method')
                        ->options([
                            'cash' => 'Cash',
                            'bank_transfer' => 'Bank Transfer',
                            'cheque' => 'Cheque',
                            'bkash' => 'bKash',
                            'nagad' => 'Nagad',
                            'rocket' => 'Rocket',
                        ])
                        ->default('cash')
                        ->required()
                        ->live(),
                    ZonePaymentResource::receivingAccountField(),
                    Forms\Components\TextInput::make('receipt_number')
                        ->label('Receipt # / Trx ID'),
                    Forms\Components\TextInput::make('received_by')
                        ->label('Received By'),
                    Forms\Components\Fieldset::make('Cheque Details')
                        ->schema([
                            Forms\Components\TextInput::make('cheque_number')->label('Cheque No'),
                            Forms\Components\TextInput::make('cheque_bank')->label('Bank Name'),
                            Forms\Components\DatePicker::make('cheque_date')->label('Cheque Date'),
                            Forms\Components\Select::make('cheque_type')->options(['AC Payee' => 'AC Payee', 'Cash' => 'Cash'])->default('AC Payee'),
                        ])
                        ->visible(fn (Forms\Get $get) => $get('payment_method') === 'cheque')
                        ->columns(2),
                    Forms\Components\Textarea::make('remarks')
                        ->label('Notes / Remarks')
                        ->columnSpanFull(),
                ])
                ->action(function (array $data) {
                    /** @var Zone $zone */
                    $zone = $this->record;
                    $zone->addPayment($data, auth()->user()?->name ?? 'Admin');

                    Notification::make()
                        ->title('Payment Added to Zone')
                        ->body('৳'.number_format($data['amount'], 2)." credited to {$zone->name}.")
                        ->success()
                        ->send();

                    $this->refreshFormData(['balance']);
                }),

            // 2. Adjust Overdraft (OD) Limit
            Actions\Action::make('adjustOd')
                ->authorize(fn (): bool => ZoneResource::canManageSettings())
                ->label('Adjust OD Limit')
                ->icon('heroicon-o-credit-card')
                ->color('warning')
                ->form([
                    Forms\Components\TextInput::make('new_od')
                        ->label('New Overdraft Limit (৳)')
                        ->numeric()
                        ->prefix('৳')
                        ->default(fn (): float => (float) $this->record->overdraft_limit)
                        ->required(),
                    Forms\Components\Textarea::make('remarks')
                        ->label('Reason / Approval Remarks')
                        ->placeholder('e.g. Temporary credit extension for festival')
                        ->required(),
                ])
                ->action(function (array $data) {
                    /** @var Zone $zone */
                    $zone = $this->record;
                    $zone->adjustOverdraft((float) $data['new_od'], $data['remarks'], auth()->user()?->name ?? 'Admin');

                    Notification::make()
                        ->title('OD Limit Updated')
                        ->body("{$zone->name} limit set to ৳".number_format($data['new_od'], 2))
                        ->success()
                        ->send();

                    $this->refreshFormData(['overdraft_limit']);
                }),

            // 3. Password Management (Change Password)
            Actions\Action::make('changePassword')
                ->authorize(fn (): bool => auth()->user()?->isMainPop() && auth()->user()->hasActionPermission('reset_zone_password'))
                ->label('Change Password')
                ->icon('heroicon-o-key')
                ->color('gray')
                ->form([
                    Forms\Components\TextInput::make('new_password')
                        ->label('New Operator Password')
                        ->password()
                        ->revealable()
                        ->required()
                        ->minLength(4),
                ])
                ->action(function (array $data) {
                    /** @var Zone $zone */
                    $zone = $this->record;
                    $zone->update([
                        'password' => Hash::make($data['new_password']),
                        'plain_password_hint' => $data['new_password'],
                    ]);

                    Notification::make()
                        ->title('Password Updated')
                        ->body("Zone credentials for {$zone->login_username} updated successfully.")
                        ->success()
                        ->send();
                }),

            // 4. View / Reveal Password
            Actions\Action::make('viewPassword')
                ->authorize(fn (): bool => ZoneResource::canManageSettings())
                ->label('View Password')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->modalHeading('Zone Operator Login Credentials')
                ->modalDescription(function (): string {
                    $hint = $this->record->plain_password_hint ?? 'Not recorded (hashed)';
                    $user = $this->record->login_username ?? 'No username set';

                    return "Username: {$user} | Password: {$hint}";
                }),

            // 5. Action & Menu Permissions
            Actions\Action::make('permissions')
                ->authorize(fn (): bool => ZoneResource::canManageSettings())
                ->label('Permissions')
                ->icon('heroicon-o-shield-check')
                ->color('info')
                ->form([
                    Forms\Components\CheckboxList::make('permissions')
                        ->label('Grant Selective Rights to this Zone Operator')
                        ->options(Zone::PERMISSIONS)
                        ->default(fn (): array => $this->record->permissions ?? [])
                        ->columns(2),
                ])
                ->action(function (array $data) {
                    /** @var Zone $zone */
                    $zone = $this->record;
                    $zone->update(['permissions' => $data['permissions'] ?? []]);

                    Notification::make()
                        ->title('Zone Rights Saved')
                        ->body("Updated permissions for {$zone->name}.")
                        ->success()
                        ->send();
                }),

            // 6. Billing Cycle Settings
            Actions\Action::make('billingCycle')
                ->authorize(fn (): bool => ZoneResource::canManageSettings())
                ->label('Billing Cycle')
                ->icon('heroicon-o-calendar')
                ->color('gray')
                ->form([
                    Forms\Components\DatePicker::make('billing_date')
                        ->label('Zone Regular Billing Date')
                        ->default(fn () => $this->record->billing_date),
                    Forms\Components\Toggle::make('billing_cycle_change_allowed')
                        ->label('Allow Zone Operator to Change Subscriber Billing Cycles')
                        ->default(fn () => $this->record->billing_cycle_change_allowed),
                ])
                ->action(function (array $data) {
                    /** @var Zone $zone */
                    $zone = $this->record;
                    $zone->update([
                        'billing_date' => $data['billing_date'],
                        'billing_cycle_change_allowed' => (bool) $data['billing_cycle_change_allowed'],
                    ]);

                    Notification::make()
                        ->title('Billing Cycle Updated')
                        ->success()
                        ->send();
                }),
        ];
    }
}
