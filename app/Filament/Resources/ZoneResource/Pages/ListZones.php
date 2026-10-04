<?php

namespace App\Filament\Resources\ZoneResource\Pages;

use App\Filament\Resources\ZoneResource;
use App\Models\User;
use App\Models\Zone;
use App\Services\SmsService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ListZones extends ListRecords
{
    protected static string $resource = ZoneResource::class;

    protected static string $view = 'filament.resources.zone-resource.pages.list-zones';

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    public string $statusFilter = 'active';

    public string $search = '';

    public int $perPage = 25;

    public string $sortColumn = 'name';

    public string $sortDirection = 'asc';

    public ?int $activeModalZoneId = null;

    public ?string $activeModalType = null;

    /** @var array<int, int|string> */
    public array $selectedZoneIds = [];

    public bool $showSendSms = false;

    public string $smsMessage = '';

    public string $smsTemplate = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage('zonePage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('zonePage');
    }

    public function updatedPerPage(): void
    {
        $this->resetPage('zonePage');
    }

    public function sortBy(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }
    }

    public function getZonesProperty(): LengthAwarePaginator
    {
        $query = Zone::query()->with(['accountManager', 'pop', 'subscribers']);

        $user = Auth::user();
        if ($user && ! $user->isMainPop()) {
            $query->where('pop_id', $user->pop_id);
        }

        if ($this->statusFilter === 'active') {
            $query->where('status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('status', 'inactive');
        }

        if (filled($this->search)) {
            $search = trim($this->search);
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sdt_id', 'like', "%{$search}%")
                    ->orWhere('reseller_id', 'like', "%{$search}%")
                    ->orWhere('login_username', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('district', 'like', "%{$search}%")
                    ->orWhere('thana', 'like', "%{$search}%");
            });
        }

        $direction = in_array(strtolower($this->sortDirection), ['asc', 'desc'], true) ? $this->sortDirection : 'asc';

        return $query->orderBy($this->sortColumn, $direction)->paginate($this->perPage, ['*'], 'zonePage');
    }

    public function getActiveZoneProperty(): ?Zone
    {
        if (! $this->activeModalZoneId) {
            return null;
        }

        return Zone::find($this->activeModalZoneId);
    }

    public function openModal(int $zoneId, string $type): void
    {
        $user = Auth::user();
        $isMain = $user?->isMainPop() ?? false;

        if (in_array($type, ['action', 'menu'], true) && ! ($isMain || $user?->hasActionPermission('user_edit_action') || $user?->hasActionPermission('user_edit_links'))) {
            Notification::make()->title('Permission Denied')->danger()->send();

            return;
        }

        if (in_array($type, ['viewPass', 'changePass'], true) && ! ($isMain || $user?->hasActionPermission('view_passwords') || $user?->hasActionPermission('reset_passwords'))) {
            Notification::make()->title('Permission Denied')->danger()->send();

            return;
        }

        if (in_array($type, ['od', 'payment'], true) && ! ($isMain || $user?->hasActionPermission('adjust_od') || $user?->hasActionPermission('add_payment'))) {
            Notification::make()->title('Permission Denied')->danger()->send();

            return;
        }

        $this->activeModalZoneId = $zoneId;
        $this->activeModalType = $type;
    }

    public function closeModal(): void
    {
        $this->activeModalZoneId = null;
        $this->activeModalType = null;
    }

    public function toggleAllSelection(bool $checked): void
    {
        if ($checked) {
            $this->selectedZoneIds = $this->zones->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        } else {
            $this->selectedZoneIds = [];
        }
    }

    public function executeAddZonePayment(int $zoneId, array $data): void
    {
        $zone = Zone::findOrFail($zoneId);
        $receivedBy = $data['received_by'] ?? (Auth::user()?->name ?? 'Admin');
        $zone->addPayment($data, $receivedBy);

        $bankInfo = ! empty($data['bank_name']) ? " via {$data['bank_name']}" : '';

        Notification::make()
            ->title('Payment Credited')
            ->body('৳'.number_format((float) $data['amount'], 2)." credited to {$zone->name}{$bankInfo} (Received by: {$receivedBy}).")
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeAdjustOd(int $zoneId, array $data): void
    {
        $zone = Zone::findOrFail($zoneId);
        $zone->adjustOverdraft(
            (float) $data['overdraft_limit'],
            $data['od_reason'] ?? null,
            Auth::user()?->name ?? 'Admin',
            $data['withdraw_date'] ?? null,
            isset($data['od_after_withdraw']) ? (float) $data['od_after_withdraw'] : null
        );

        Notification::make()
            ->title('OD Limit Updated')
            ->body("{$zone->name} OD limit set to ৳".number_format((float) $data['overdraft_limit'], 2))
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeSaveResellerSetting(int $zoneId, string $key, mixed $val): void
    {
        $zone = Zone::findOrFail($zoneId);
        $settings = $zone->reseller_settings ?? [];
        $settings[$key] = $val;
        $zone->update(['reseller_settings' => $settings]);

        Notification::make()
            ->title('Setting Saved')
            ->body("Setting {$key} updated for {$zone->name}.")
            ->success()
            ->send();
    }

    public function executeSaveAllResellerSettings(int $zoneId, array $settings): void
    {
        $zone = Zone::findOrFail($zoneId);
        $current = $zone->reseller_settings ?? [];
        $zone->update(['reseller_settings' => array_merge($current, $settings)]);

        Notification::make()
            ->title('All Settings Saved')
            ->body("Reseller settings for {$zone->name} successfully saved.")
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeChangePassword(int $zoneId, string $newPassword): void
    {
        $zone = Zone::findOrFail($zoneId);
        $zone->update([
            'password' => Hash::make($newPassword),
            'plain_password_hint' => $newPassword,
        ]);

        Notification::make()
            ->title('Password Changed')
            ->body("Password for {$zone->login_username} updated successfully.")
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeToggleLock(int $zoneId, string $comment): void
    {
        $zone = Zone::findOrFail($zoneId);
        $newStatus = $zone->status === 'active' ? 'inactive' : 'active';
        $zone->update([
            'status' => $newStatus,
            'lock_reason' => $comment,
        ]);

        Notification::make()
            ->title("Zone {$newStatus}")
            ->body("Status updated for {$zone->name}. Reason: {$comment}")
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeSaveGps(int $zoneId, string $coordinates, string $address): void
    {
        $zone = Zone::findOrFail($zoneId);
        $zone->update([
            'gps_coordinates' => $coordinates,
            'address' => $address,
        ]);

        Notification::make()
            ->title('Location Updated')
            ->body("GPS coordinates and address updated for {$zone->name}.")
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeAssignManager(int $zoneId, int $managerId): void
    {
        $zone = Zone::findOrFail($zoneId);
        $mgr = User::find($managerId);
        $zone->update([
            'account_manager_id' => $mgr?->id,
            'account_manager_name' => $mgr?->name,
        ]);

        Notification::make()
            ->title('Account Manager Assigned')
            ->body("{$mgr?->name} assigned to {$zone->name}.")
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeCopySettings(int $targetZoneId, int $sourceZoneId): void
    {
        $target = Zone::findOrFail($targetZoneId);
        $source = Zone::findOrFail($sourceZoneId);
        $target->update([
            'menu_permissions' => $source->menu_permissions,
            'action_permissions' => $source->action_permissions,
            'account_heads' => $source->account_heads,
            'permissions' => $source->permissions,
            'reseller_settings' => $source->reseller_settings,
            'billing_cycle_change_allowed' => $source->billing_cycle_change_allowed,
        ]);

        if ($target->pop && $source->permissions) {
            $target->pop->update(['permissions' => $source->permissions]);
        }

        Notification::make()
            ->title('Settings Copied')
            ->body("Policy settings & permissions copied from {$source->name} to {$target->name}.")
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeSaveMenuPermissions(int $zoneId, array $permissions): void
    {
        $user = Auth::user();
        if (! ($user?->isMainPop() || $user?->hasActionPermission('user_edit_links'))) {
            Notification::make()->title('Unauthorized')->danger()->send();

            return;
        }

        $zone = Zone::findOrFail($zoneId);
        $validKeys = array_keys(User::MENU_PERMISSIONS);
        $sanitized = array_values(array_intersect($permissions, $validKeys));

        $zone->update(['menu_permissions' => $sanitized]);

        if (! empty($zone->login_username)) {
            User::where('username', $zone->login_username)->update([
                'menu_permissions' => $sanitized,
            ]);
        }

        Notification::make()
            ->title('Menu Links Updated')
            ->body("Allowed menu links for {$zone->name} updated (".count($sanitized).' granted).')
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeSaveActionPermissions(int $zoneId, array $permissions): void
    {
        $user = Auth::user();
        if (! ($user?->isMainPop() || $user?->hasActionPermission('user_edit_action'))) {
            Notification::make()->title('Unauthorized')->danger()->send();

            return;
        }

        $zone = Zone::findOrFail($zoneId);
        $validKeys = array_keys(User::ACTION_PERMISSIONS);
        $sanitized = array_values(array_intersect($permissions, $validKeys));

        $zone->update([
            'action_permissions' => $sanitized,
            'permissions' => $sanitized,
        ]);

        if ($zone->pop) {
            $zone->pop->update(['permissions' => $sanitized]);
        }

        if (! empty($zone->login_username)) {
            User::where('username', $zone->login_username)->update([
                'action_permissions' => $sanitized,
            ]);
        }

        Notification::make()
            ->title('Action Permissions Updated')
            ->body("Operational permissions for {$zone->name} updated (".count($sanitized).' granted).')
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeSaveBillCycle(int $zoneId, array $data): void
    {
        $zone = Zone::findOrFail($zoneId);
        $settings = $zone->reseller_settings ?? [];
        $settings['allowed_bill_cycles'] = $data['allowed_bill_cycles'] ?? [];
        $zone->update([
            'billing_date' => $data['billing_date'] ?: $zone->billing_date,
            'billing_cycle_change_allowed' => (bool) ($data['billing_cycle_change_allowed'] ?? false),
            'reseller_settings' => $settings,
        ]);

        Notification::make()
            ->title('Bill Cycle Updated')
            ->body("Billing cycle policy for {$zone->name} updated.")
            ->success()
            ->send();

        $this->closeModal();
    }

    public function sendBulkSms(): void
    {
        if (empty($this->selectedZoneIds)) {
            Notification::make()->title('No zones selected for SMS')->warning()->send();

            return;
        }

        if (empty(trim($this->smsMessage))) {
            Notification::make()->title('Please enter an SMS message body')->warning()->send();

            return;
        }

        $zones = Zone::whereIn('id', $this->selectedZoneIds)->whereNotNull('phone')->where('phone', '!=', '')->get();
        $smsService = app(SmsService::class);
        $sentCount = 0;

        foreach ($zones as $zone) {
            $msg = str_replace(
                ['#USERNAME#', '#CUSTOMER_ID#', '#BALANCE#', '#DUE#', '#DUE_DATE#'],
                [
                    $zone->login_username ?? '',
                    $zone->sdt_id ?? '',
                    number_format((float) $zone->balance, 2),
                    (float) $zone->balance < 0 ? number_format(abs((float) $zone->balance), 2) : '0.00',
                    $zone->billing_date ? $zone->billing_date->format('d/m/Y') : '',
                ],
                $this->smsMessage
            );

            $smsService->send(trim($zone->phone), $msg);
            $sentCount++;
        }

        Notification::make()
            ->title("SMS Dispatched to {$sentCount} Zone Operators")
            ->success()
            ->send();

        $this->showSendSms = false;
        $this->smsMessage = '';
        $this->selectedZoneIds = [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('sendSms')
                ->label('Send SMS to Zones')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->color('info')
                ->modalHeading('Broadcast SMS to Zone Operators')
                ->modalDescription('Send an SMS notification or maintenance advisory directly to Reseller/Zone mobile numbers.')
                ->modalWidth('lg')
                ->form([
                    Forms\Components\Select::make('target')
                        ->label('Target Audience')
                        ->options([
                            'active' => 'All Active Zones',
                            'all' => 'All Zones (Active & Inactive)',
                            'specific' => 'Select Specific Zones',
                        ])
                        ->default('active')
                        ->required()
                        ->live(),
                    Forms\Components\Select::make('zone_ids')
                        ->label('Choose Zones')
                        ->options(fn () => Zone::orderBy('name')->pluck('name', 'id'))
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->visible(fn (Forms\Get $get) => $get('target') === 'specific')
                        ->required(fn (Forms\Get $get) => $get('target') === 'specific'),
                    Forms\Components\Textarea::make('message')
                        ->label('SMS Message Content')
                        ->rows(4)
                        ->required()
                        ->maxLength(500)
                        ->helperText('Standard SMS length: 160 characters for English. Unicode characters may reduce segment limit.')
                        ->placeholder('Dear Partner, Please be informed about our emergency network maintenance tonight. - Signal Icon'),
                ])
                ->action(function (array $data, SmsService $smsService): void {
                    $query = Zone::query();

                    if ($data['target'] === 'active') {
                        $query->where('status', 'active');
                    } elseif ($data['target'] === 'specific' && ! empty($data['zone_ids'])) {
                        $query->whereIn('id', $data['zone_ids']);
                    }

                    $zones = $query->whereNotNull('phone')->where('phone', '!=', '')->get();
                    $sentCount = 0;

                    foreach ($zones as $zone) {
                        $phone = trim($zone->phone);
                        if (! empty($phone)) {
                            $smsService->send($phone, $data['message']);
                            $sentCount++;
                        }
                    }

                    Notification::make()
                        ->title("SMS Dispatched to {$sentCount} Zone Operators")
                        ->success()
                        ->send();
                }),

            Actions\Action::make('exportCsv')
                ->label('Export SDT / Zone List')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(fn () => route('zones.export-csv'))
                ->openUrlInNewTab(),

            Actions\CreateAction::make()->label('Create New Zone / SDT'),
        ];
    }
}
