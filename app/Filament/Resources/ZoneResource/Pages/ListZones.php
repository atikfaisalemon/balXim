<?php

namespace App\Filament\Resources\ZoneResource\Pages;

use App\Filament\Resources\ZonePaymentResource;
use App\Filament\Resources\ZoneResource;
use App\Models\BillingCycle;
use App\Models\CashBankAccount;
use App\Models\Package;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZonePackageRate;
use App\Services\SmsService;
use App\Support\ZonePermissionCatalog;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

class ListZones extends ListRecords
{
    protected static string $resource = ZoneResource::class;

    protected function authorizeAccess(): void
    {
        abort_unless(ZoneResource::canViewAny(), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    protected static string $view = 'filament.resources.zone-resource.pages.list-zones';

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getTitle(): string
    {
        return 'List ZONE';
    }

    public string $statusFilter = 'active';

    public string $search = '';

    public int $perPage = 100;

    public string $sortColumn = 'name';

    public string $sortDirection = 'asc';

    #[Locked]
    public ?int $activeModalZoneId = null;

    #[Locked]
    public ?string $activeModalType = null;

    #[Locked]
    public ?int $ratePackageId = null;

    /** @var array{custom_price?: numeric-string, vat_percent?: numeric-string, one_time_charge?: numeric-string} */
    public array $rateForm = [];

    /** @var array{billing_date?: string, billing_cycle_change_allowed?: bool} */
    public array $billCycleForm = [];

    public ?string $odHistoryFrom = null;

    public ?string $odHistoryThrough = null;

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
        $query = ZoneResource::getListQuery($this->statusFilter, $this->search)
            ->with(['accountManager', 'pop', 'subscribers']);

        $direction = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $column = in_array($this->sortColumn, ['name', 'balance', 'created_at'], true) ? $this->sortColumn : 'name';
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 100;

        return $query->orderBy($column, $direction)->orderBy('id')->paginate($perPage, ['*'], 'zonePage');
    }

    public function getActiveZoneProperty(): ?Zone
    {
        if (! $this->activeModalZoneId) {
            return null;
        }

        return ZoneResource::getEloquentQuery()->find($this->activeModalZoneId);
    }

    public function openModal(int $zoneId, string $type): void
    {
        abort_unless(ZoneResource::canViewAny(), 403);
        $actor = Auth::user();
        $allowed = match ($type) {
            'details', 'odrep', 'listTicket' => true,
            'payrep' => $actor->hasActionPermission('view_zone_payment_report'),
            'rates' => $actor->hasActionPermission('view_zone_package_rates'),
            'payment' => ZonePaymentResource::canCreate(),
            'changePass' => $actor->hasActionPermission('reset_zone_password'),
            'viewPass' => $actor->hasActionPermission('view_passwords'),
            'billCycle' => $actor->hasActionPermission('allow_zone_billing_cycle'),
            default => ZoneResource::canManageSettings(),
        };
        abort_unless($allowed, 403);

        if ($zoneId) {
            ZoneResource::getEloquentQuery()->findOrFail($zoneId);
        } else {
            abort_unless(in_array($type, ['chequeReport', 'settingsReport'], true), 404);
        }

        $this->activeModalZoneId = $zoneId;
        $this->activeModalType = $type;
        $this->reset('ratePackageId', 'rateForm', 'billCycleForm', 'odHistoryFrom', 'odHistoryThrough');
        $this->resetPage('odHistoryPage');
        $this->resetValidation();

        if ($type === 'billCycle') {
            $zone = $this->activeZone;
            $this->billCycleForm = [
                'billing_date' => $zone->billing_date?->toDateString() ?? '',
                'billing_cycle_change_allowed' => $zone->allowsBillingCycleChanges(),
            ];
        }
    }

    public function closeModal(): void
    {
        $this->activeModalZoneId = null;
        $this->activeModalType = null;
        $this->reset('ratePackageId', 'rateForm', 'billCycleForm', 'odHistoryFrom', 'odHistoryThrough');
        $this->resetPage('odHistoryPage');
    }

    /** @return Collection<int, ZonePackageRate> */
    public function getAssignedRatesProperty(): Collection
    {
        return $this->activeZone->packageRates()->with('package:id,name,mikrotik_profile')->where('is_enabled', true)->orderBy('package_id')->get();
    }

    /** @return Collection<int, Package> */
    public function getAvailableRatePackagesProperty(): Collection
    {
        return Package::where('is_active', true)->whereNotIn('id', $this->activeZone->packageRates()->where('is_enabled', true)->select('package_id'))
            ->orderBy('name')->get(['id', 'name', 'mikrotik_profile']);
    }

    public function getRatePackageProperty(): ?Package
    {
        return $this->ratePackageId ? Package::find($this->ratePackageId, ['id', 'name']) : null;
    }

    public function editPackageRate(int $packageId): void
    {
        $zone = $this->editableModalZone('rates');
        $rate = $zone->packageRates()->where('package_id', $packageId)->first();
        $package = Package::query()->when(! $rate?->is_enabled, fn (Builder $query) => $query->where('is_active', true))->findOrFail($packageId);

        $this->resetValidation();
        $this->ratePackageId = $package->id;
        $this->rateForm = [
            'custom_price' => $rate?->custom_price ?? $package->price,
            'vat_percent' => $rate?->vat_percent ?? '0',
            'one_time_charge' => $rate?->one_time_charge ?? '0',
        ];
    }

    public function savePackageRate(): void
    {
        $zone = $this->editableModalZone('rates');
        abort_if($this->ratePackageId === null, 404);

        $values = $this->validate([
            'rateForm.custom_price' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'rateForm.vat_percent' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'rateForm.one_time_charge' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
        ], attributes: [
            'rateForm.custom_price' => 'total monthly bill',
            'rateForm.vat_percent' => 'VAT percentage',
            'rateForm.one_time_charge' => 'one-time charge',
        ])['rateForm'];

        DB::transaction(function () use ($zone, $values): void {
            $zone = Zone::query()->lockForUpdate()->findOrFail($zone->id);
            $rate = $zone->packageRates()->where('package_id', $this->ratePackageId)->first();
            Package::query()->when(! $rate?->is_enabled, fn (Builder $query) => $query->where('is_active', true))->findOrFail($this->ratePackageId);

            $zone->packageRates()->updateOrCreate(['package_id' => $this->ratePackageId], $values + ['is_enabled' => true]);
        });

        $this->cancelPackageRate();
        Notification::make()->title('Package rate saved')->success()->send();
    }

    public function cancelPackageRate(): void
    {
        $this->reset('ratePackageId', 'rateForm');
        $this->resetValidation();
    }

    public function revokePackageRate(int $packageId): void
    {
        $zone = $this->editableModalZone('rates');

        DB::transaction(function () use ($zone, $packageId): void {
            $zone = Zone::query()->lockForUpdate()->findOrFail($zone->id);
            $zone->packageRates()->where('package_id', $packageId)->firstOrFail()->update(['is_enabled' => false]);
        });

        $this->cancelPackageRate();
        Notification::make()->title('Package access removed')->success()->send();
    }

    private function editableModalZone(string $type): Zone
    {
        abort_unless($this->activeModalType === $type && $this->activeModalZoneId, 404);

        if ($type === 'billCycle') {
            abort_unless(Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('allow_zone_billing_cycle'), 403);

            return ZoneResource::getEloquentQuery()->findOrFail($this->activeModalZoneId);
        }

        return $this->editableZone($this->activeModalZoneId);
    }

    public function toggleAllSelection(bool $checked): void
    {
        if ($checked) {
            $this->selectedZoneIds = $this->zones->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        } else {
            $this->selectedZoneIds = [];
        }
    }

    public function getSettlementAccountsProperty(): Collection
    {
        abort_unless(ZonePaymentResource::canCreate(), 403);

        return CashBankAccount::active()->availableTo(Auth::user(), 'can_deposit')
            ->orderBy('name')->get(['id', 'name', 'bank_name', 'account_number', 'branch_name']);
    }

    public function getSettlementOperatorsProperty(): Collection
    {
        abort_unless(ZonePaymentResource::canCreate(), 403);

        $actor = Auth::user();

        return User::mainPanel()
            ->when(! $actor->canManageMainBankMappings(), fn (Builder $users) => $users->whereKey($actor->id))
            ->orderBy('name')->get(['id', 'name', 'role']);
    }

    public function executeAddZonePayment(int $zoneId, array $data): void
    {
        abort_unless(ZonePaymentResource::canCreate(), 403);
        $zone = ZoneResource::getEloquentQuery()->findOrFail($zoneId);
        $entryBy = Auth::user()->name;
        $receivedBy = ($data['received_by'] ?? null) ?: $entryBy;
        $zone->addPayment($data, $entryBy);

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
        $zone = $this->editableZone($zoneId);
        $data = validator($data, [
            'overdraft_limit' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'od_reason' => ['nullable', 'string', 'max:160'],
            'withdraw_date' => ['nullable', 'date_format:Y-m-d'],
            'od_after_withdraw' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
        ])->validate();

        $zone->adjustOverdraft(
            (float) $data['overdraft_limit'],
            $data['od_reason'] ?? null,
            Auth::user()?->name ?? 'Admin',
            $data['withdraw_date'] ?? null,
            isset($data['od_after_withdraw']) ? (float) $data['od_after_withdraw'] : null,
            clearWithdrawDate: array_key_exists('withdraw_date', $data) && blank($data['withdraw_date']),
        );

        Notification::make()
            ->title('OD Limit Updated')
            ->body("{$zone->name} OD limit set to ৳".number_format((float) $data['overdraft_limit'], 2))
            ->success()
            ->send();

        $this->closeModal();
    }

    public function applyOdHistoryDates(): void
    {
        abort_unless($this->activeModalType === 'odrep' && $this->activeZone, 404);

        $this->validate([
            'odHistoryFrom' => ['nullable', 'date_format:Y-m-d'],
            'odHistoryThrough' => ['nullable', 'date_format:Y-m-d', Rule::when(filled($this->odHistoryFrom), 'after_or_equal:odHistoryFrom')],
        ]);

        $this->resetPage('odHistoryPage');
    }

    public function getOverdraftHistoryProperty(): LengthAwarePaginator
    {
        return $this->activeZone->overdraftHistories()
            ->when($this->odHistoryFrom, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($this->odHistoryThrough, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->orderByDesc('id')->paginate(25, ['*'], 'odHistoryPage');
    }

    public function executeSaveResellerSetting(int $zoneId, string $key, mixed $val): void
    {
        $zone = $this->editableZone($zoneId);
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
        $zone = $this->editableZone($zoneId);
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
        abort_unless(Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('reset_zone_password'), 403);
        $zone = ZoneResource::getEloquentQuery()->findOrFail($zoneId);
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
        $zone = $this->editableZone($zoneId);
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
        $zone = $this->editableZone($zoneId);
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
        $zone = $this->editableZone($zoneId);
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
        $target = $this->editableZone($targetZoneId);
        $source = Zone::findOrFail($sourceZoneId);
        $target->update([
            'menu_permissions' => $source->menu_permissions,
            'action_permissions' => $source->action_permissions,
            'account_heads' => $source->account_heads,
            'permissions' => $source->permissions,
            'reseller_settings' => $source->reseller_settings,
            'billing_cycle_change_allowed' => $source->billing_cycle_change_allowed,
        ]);

        Notification::make()
            ->title('Settings Copied')
            ->body("Policy settings & permissions copied from {$source->name} to {$target->name}.")
            ->success()
            ->send();

        $this->closeModal();
    }

    public function executeSaveMenuPermissions(int $zoneId, array $permissions): void
    {
        $zone = $this->editableZone($zoneId);
        $sanitized = User::normalizeMenuPermissions($permissions);

        $zone->update(['menu_permissions' => $sanitized]);

        Notification::make()
            ->title('Menu Links Updated')
            ->body("Allowed menu links for {$zone->name} updated (".count($sanitized).' granted).')
            ->success()
            ->send();

        $this->closeModal();
    }

    public function setMenuLinkPermission(int $zoneId, string $link, bool $allowed): void
    {
        $zone = $this->editableZone($zoneId);
        abort_unless(array_key_exists($link, array_merge(...array_values(ZonePermissionCatalog::MENU_GROUPS))), 404);

        DB::transaction(function () use ($zone, $link, $allowed): void {
            $zone = Zone::query()->lockForUpdate()->findOrFail($zone->id);
            $settings = $zone->reseller_settings ?? [];
            $settings['menu_link_permissions'][$link] = $allowed;
            $zone->update(['reseller_settings' => $settings]);
        });
    }

    public function setActionPermission(int $zoneId, string $action, bool $allowed): void
    {
        $zone = $this->editableZone($zoneId);
        abort_unless(array_key_exists($action, array_merge(...array_values(ZonePermissionCatalog::ACTION_GROUPS))), 404);

        DB::transaction(function () use ($zone, $action, $allowed): void {
            $zone = Zone::query()->lockForUpdate()->findOrFail($zone->id);
            $current = $zone->action_permissions ?? $zone->permissions ?? [];
            $permissions = array_values(array_diff($current, User::actionPermissionKeys($action)));
            if ($allowed) {
                $permissions[] = $action;
            }

            $zone->update(['action_permissions' => $permissions, 'permissions' => $permissions]);
        });
    }

    public function executeSaveActionPermissions(int $zoneId, array $permissions): void
    {
        $zone = $this->editableZone($zoneId);
        $sanitized = array_values(array_intersect(
            array_keys(User::ACTION_PERMISSIONS),
            array_filter($permissions, 'is_string'),
        ));

        $zone->update([
            'action_permissions' => $sanitized,
            'permissions' => $sanitized,
        ]);

        Notification::make()
            ->title('Action Permissions Updated')
            ->body("Operational permissions for {$zone->name} updated (".count($sanitized).' granted).')
            ->success()
            ->send();

        $this->closeModal();
    }

    public function getBillingCycleNamesProperty(): array
    {
        return BillingCycle::active()->whereBetween('cycle_day', [1, 31])->orderBy('name')->get(['cycle_day', 'name'])
            ->groupBy('cycle_day')
            ->map(fn (Collection $cycles): string => $cycles->pluck('name')->implode(', '))
            ->all();
    }

    public function saveBillCyclePolicy(): void
    {
        $zone = $this->editableModalZone('billCycle');
        $values = $this->validate([
            'billCycleForm.billing_date' => ['nullable', 'date_format:Y-m-d'],
            'billCycleForm.billing_cycle_change_allowed' => ['required', 'boolean'],
        ])['billCycleForm'];

        DB::transaction(function () use ($zone, $values): void {
            $zone = Zone::query()->lockForUpdate()->findOrFail($zone->id);
            $settings = $zone->reseller_settings ?? [];
            $settings['bcyallowed'] = $values['billing_cycle_change_allowed'] ? '1' : '0';
            $zone->update([
                'billing_date' => ($values['billing_date'] ?? null) ?: $zone->billing_date,
                'billing_cycle_change_allowed' => $values['billing_cycle_change_allowed'],
                'reseller_settings' => $settings,
            ]);
        });

        Notification::make()
            ->title('Bill Cycle Updated')
            ->body("Billing cycle policy for {$zone->name} updated.")
            ->success()
            ->send();

    }

    public function setBillingCycleAvailability(int $day, bool $allowed): void
    {
        $zone = $this->editableModalZone('billCycle');
        abort_unless($day >= 1 && $day <= 31, 404);

        DB::transaction(function () use ($zone, $day, $allowed): void {
            $zone = Zone::query()->lockForUpdate()->findOrFail($zone->id);
            $settings = $zone->reseller_settings ?? [];
            $days = $zone->allowedBillingCycleDays();
            $settings['allowed_bill_cycles'] = array_values(array_intersect(range(1, 31), $allowed ? [...$days, $day] : array_diff($days, [$day])));
            $zone->update(['reseller_settings' => $settings]);
        });
    }

    private function editableZone(int $zoneId): Zone
    {
        abort_unless(ZoneResource::canManageSettings(), 403);

        return ZoneResource::getEloquentQuery()->findOrFail($zoneId);
    }

    public function sendBulkSms(): void
    {
        abort_unless(ZoneResource::canManageSettings(), 403);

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
                ->authorize(fn (): bool => ZoneResource::canCreate())
                ->label('Broadcast SMS')
                ->visible(fn (): bool => ZoneResource::canCreate())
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
        ];
    }
}
