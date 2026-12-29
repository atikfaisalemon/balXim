<?php

namespace App\Filament\Resources\SubscriberResource\Pages;

use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\SubscriberResource;
use App\Filament\Resources\SubscriberResource\Widgets\MaximCustomerListWidget;
use App\Models\Area;
use App\Models\CashBankAccount;
use App\Models\DistributionBox;
use App\Models\Olt;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\SmsLog;
use App\Models\Subscriber;
use App\Models\Zone;
use App\Services\MikrotikService;
use App\Services\SmsService;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;

class ListSubscribers extends ListRecords
{
    protected static string $resource = SubscriberResource::class;

    protected function authorizeAccess(): void
    {
        abort_unless(SubscriberResource::canViewAny(), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    protected static string $view = 'filament.resources.subscriber-resource.pages.list-subscribers';

    public const CUSTOMER_STATUS_OPTIONS = [
        '-2' => 'ALL',
        'EX' => 'Expired',
        'NE' => 'NOT Expired',
        'LK' => 'Locked',
        'DU' => 'DUE',
        'DE' => 'DUE+Expired',
        'AD' => 'Advanced',
        'UP' => 'Unpaid',
        'ON' => 'Online',
        'AC' => 'Active',
        'active_unlocked' => 'Active and Unlocked',
        'recently_added' => 'Added in the Last 7 Days',
        'OF' => 'OFFLINE',
        'OA' => 'OFFLINE (Active line)',
        'O-D' => 'OFFLINE minus Disabled',
        'AC2' => 'Active minus VIP/Free',
        'FR' => 'FREE',
        'PD' => 'Discount',
        'VI' => 'VIP',
        'GR' => 'Grace',
        'DS' => 'Permanent DISABLED',
        'IP' => 'Static IP',
        'UV' => 'Unverified',
        'EV' => 'Expired except VIP',
        'EU' => 'Expired and UnLocked/Active',
        'ND' => 'All Except Disabled',
        'EL' => 'Expired+Locked+Disabled',
        'NNid' => 'NO NID',
        'NNL' => 'No NID Blocked',
        'NMob' => 'NO Mobile',
        'WAPP' => 'Whatsapp',
    ];

    #[Url]
    public string $viewMode = 'index';

    #[Url]
    public mixed $subscriberId = null;

    #[Locked]
    public bool $newCustomers = false;

    #[Url]
    public ?string $matrixFilter = null;

    #[Url]
    public ?int $matrixPopId = null;

    #[Url]
    public ?int $matrixBillCycle = null;

    // maXim Filter Panel Form Fields
    public bool $showFilterArea = false;

    #[Url(as: 's_exp')]
    public string $s_exp = 'ND';

    #[Url(as: 's_plan_id')]
    public ?string $s_plan_id = '';

    #[Url(as: 'bill_cycle')]
    public ?string $bill_cycle = '-1';

    #[Url(as: 'pop_id')]
    public ?string $pop_id = '';

    #[Url]
    public ?int $zoneId = null;

    #[Url(as: 'boxno')]
    public ?string $boxno = '';

    #[Url(as: 'group_id')]
    public ?string $group_id = '-1';

    #[Url(as: 'area')]
    public ?string $area = '';

    public string $date_filter = 'exp_date';

    public ?string $from_date = '';

    public ?string $to_date = '';

    #[Url(as: 'reseller_id')]
    public ?string $reseller_id = '';

    public ?string $olt_id = '';

    public ?string $olt_port = '';

    public string $show_pass = '0';

    // DataTables Toolbar & Pagination
    public int $perPage = 100;

    public int $pageNumber = 1;

    public string $sortColumn = 'id';

    public string $sortDirection = 'asc';

    // Bulk actions & selection
    public array $selectedCustomers = [];

    public bool $selectAll = false;

    // Modals
    #[Locked]
    public ?int $activeRechargeSubscriberId = null;

    #[Locked]
    public ?int $activeReceivePaymentSubscriberId = null;

    public bool $showSmsModal = false;

    public int $smsModalType = 1; // 1: all, 2: selected

    public string $smsMessage = '';

    public bool $showGraceModal = false;

    public int $graceDays = 3;

    public bool $showOwnerModal = false;

    public ?int $newOwnerPopId = null;

    public function mount(): void
    {
        parent::mount();

        if (request()->boolean('newCustomers')) {
            $this->newCustomers = true;
            $this->viewMode = 'list';
            $this->showFilterArea = true;
            $this->setNewCustomerPeriod();

            return;
        }

        if (request()->boolean('searchCustomers')) {
            $this->showFilterArea = true;
            $this->viewMode = 'list';
        }

        if (
            request()->boolean('searchCustomers')
            || (request()->filled('viewMode') && request('viewMode') === 'list')
            || request()->filled('zoneId')
            || request()->filled('matrixFilter')
            || request()->filled('matrixPopId')
            || request()->filled('matrixBillCycle')
            || request()->filled('tableSearch')
            || request()->filled('s_exp')
        ) {
            $this->viewMode = 'list';
        } else {
            $this->viewMode = 'index';
        }

        $this->s_exp = $this->customerStatusValue((string) request()->query('s_exp', $this->matrixFilter ?? 'ND'));
        $this->pop_id = (string) request()->query('pop_id', $this->matrixPopId ?? '');
        $this->bill_cycle = (string) request()->query('bill_cycle', $this->matrixBillCycle ?? '-1');
        $this->clearOverriddenMatrixFilters();

        try {
            app(MikrotikService::class)->syncSubscribersOnlineStatus();
        } catch (\Throwable $e) {
            // Router communication standby
        }
    }

    public function getTitle(): string|Htmlable
    {
        return $this->newCustomers ? 'New Customer List' : parent::getTitle();
    }

    public function getHeading(): string|Htmlable
    {
        if ($this->viewMode === 'index') {
            return Filament::getCurrentPanel()?->getId() === 'admin' ? '' : parent::getHeading();
        }

        if ($this->newCustomers) {
            return 'New Customer List';
        }

        return 'Customer List';
    }

    private function setNewCustomerPeriod(): void
    {
        $this->s_exp = '-2';
        $this->from_date = now()->startOfMonth()->toDateString();
        $this->to_date = now()->toDateString();
    }

    protected function getHeaderWidgets(): array
    {
        if ($this->viewMode === 'index') {
            return [
                MaximCustomerListWidget::class,
            ];
        }

        return [];
    }

    #[On('matrix-filter-updated')]
    public function updateMatrixFilter(?string $filter = null, ?int $popId = null, ?int $billCycle = null, ?int $zoneId = null): void
    {
        $this->zoneId = $zoneId === null ? null : Zone::visibleTo(Auth::user())->findOrFail($zoneId)->id;
        $this->matrixFilter = $filter;
        $this->matrixPopId = $popId;
        $this->matrixBillCycle = $billCycle;
        $this->s_exp = $this->customerStatusValue($filter ?? 'ND');
        $this->pop_id = $popId === null ? '' : (string) $popId;
        $this->bill_cycle = $billCycle === null ? '-1' : (string) $billCycle;
        if ($filter !== null) {
            $this->viewMode = 'list';
        }
        $this->pageNumber = 1;
        $this->resetTable();
    }

    public function selectOwner(?int $zoneId = null): void
    {
        abort_unless(Auth::user()?->canAccessAllCustomerOwners(), 403);

        $this->zoneId = $zoneId === null ? null : Zone::findOrFail($zoneId)->id;
        $this->pop_id = '';
        $this->matrixPopId = null;
        $this->reseller_id = '';
        $this->pageNumber = 1;
        $this->resetTable();
    }

    public function showPopIndex(): void
    {
        $this->zoneId = null;
        $this->subscriberId = null;
        $this->viewMode = 'index';
        $this->matrixFilter = null;
        $this->matrixPopId = null;
        $this->matrixBillCycle = null;
        $this->dispatch('matrix-filter-updated', filter: null, popId: null, billCycle: null);
        $this->resetTable();
    }

    public function showCustomerList(?int $popId = null, ?string $filter = null, ?int $billCycle = null): void
    {
        $this->viewMode = 'list';
        $this->matrixPopId = $popId;
        $this->matrixFilter = $filter;
        $this->matrixBillCycle = $billCycle;
        if ($filter !== null) {
            $this->s_exp = $this->customerStatusValue($filter);
        }
        if ($popId !== null) {
            $this->pop_id = (string) $popId;
        }
        if ($billCycle !== null) {
            $this->bill_cycle = (string) $billCycle;
        }
        $this->pageNumber = 1;
        $this->resetTable();
    }

    public function toggleFilterArea(): void
    {
        $this->showFilterArea = ! $this->showFilterArea;
    }

    public function applyFilterSubmit(): void
    {
        $this->clearOverriddenMatrixFilters();
        $this->pageNumber = 1;
        $this->selectedCustomers = [];
        $this->selectAll = false;
        $this->resetTable();
    }

    public function updatedSExp(): void
    {
        $this->applyFilterSubmit();
    }

    private function clearOverriddenMatrixFilters(): void
    {
        if ($this->matrixFilter !== null && $this->customerStatusValue($this->matrixFilter) !== $this->s_exp) {
            $this->matrixFilter = null;
        }

        if ($this->matrixPopId !== null && (string) $this->matrixPopId !== $this->pop_id) {
            $this->matrixPopId = null;
        }

        if ($this->matrixBillCycle !== null && (string) $this->matrixBillCycle !== $this->bill_cycle) {
            $this->matrixBillCycle = null;
        }
    }

    private function customerStatusValue(string $status): string
    {
        return match ($status) {
            'all' => '-2',
            'ok' => 'NE',
            'online' => 'ON',
            'unpaid' => 'UP',
            'expired' => 'EX',
            'expired_unlocked' => 'EU',
            'vip', 'VIP', 'VP' => 'VI',
            'free' => 'FR',
            'locked' => 'LK',
            'no_nid' => 'NNid',
            'grace' => 'GR',
            'unverified' => 'UV',
            'disabled' => 'DS',
            default => $status,
        };
    }

    public function resetFilters(): void
    {
        $this->zoneId = null;
        $this->s_exp = 'ND';
        $this->s_plan_id = '';
        $this->bill_cycle = '-1';
        $this->pop_id = '';
        $this->boxno = '';
        $this->group_id = '-1';
        $this->area = '';
        $this->date_filter = 'exp_date';
        $this->from_date = '';
        $this->to_date = '';
        if ($this->newCustomers) {
            $this->setNewCustomerPeriod();
        }
        $this->reseller_id = '';
        $this->olt_id = '';
        $this->olt_port = '';
        $this->show_pass = '0';
        $this->tableSearch = '';
        $this->subscriberId = null;
        $this->matrixFilter = null;
        $this->matrixPopId = null;
        $this->matrixBillCycle = null;
        $this->applyFilterSubmit();
    }

    public function sortBy(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }
        $this->pageNumber = 1;
    }

    public function setCustomPage(int $page): void
    {
        $this->pageNumber = max(1, $page);
    }

    public function updatedTableSearch(): void
    {
        $this->subscriberId = null;
        $this->pageNumber = 1;
    }

    public function updatedPerPage(): void
    {
        $this->pageNumber = 1;
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $this->selectedCustomers = $this->getCustomerPageQuery($this->getTableQuery())->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        } else {
            $this->selectedCustomers = [];
        }
    }

    public function quickRecharge(int $id): void
    {
        if (! Auth::user()?->hasActionPermission('renew_subscriber')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to recharge subscribers.')->danger()->send();

            return;
        }

        $this->activeRechargeSubscriberId = SubscriberResource::getEloquentQuery()->findOrFail($id)->getKey();
    }

    public function closeRechargeModal(): void
    {
        $this->activeRechargeSubscriberId = null;
    }

    public function quickReceivePayment(int $id): void
    {
        if (! Auth::user()?->canReceiveCustomerPayments()) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to receive payments.')->danger()->send();

            return;
        }

        $this->activeReceivePaymentSubscriberId = SubscriberResource::getEloquentQuery()->findOrFail($id)->getKey();
    }

    public function closeReceivePaymentModal(): void
    {
        $this->activeReceivePaymentSubscriberId = null;
    }

    public function openSmsModal(int $type = 1): void
    {
        if (! $this->canSendCustomerSms($type)) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to send SMS.')->danger()->send();

            return;
        }

        $this->smsModalType = $type;
        $this->smsMessage = '';
        $this->showSmsModal = true;
    }

    public function closeSmsModal(): void
    {
        $this->showSmsModal = false;
        $this->smsMessage = '';
    }

    public function sendSmsSubmit(): void
    {
        if (! $this->canSendCustomerSms($this->smsModalType)) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to send SMS.')->danger()->send();

            return;
        }

        if (empty(trim($this->smsMessage))) {
            Notification::make()->title('Message is required')->danger()->send();

            return;
        }

        if ($this->smsModalType === 2 && empty($this->selectedCustomers)) {
            Notification::make()->title('No customers selected')->warning()->send();

            return;
        }

        $query = Subscriber::query()->visibleTo(Auth::user())->whereNotNull('phone')->where('phone', '!=', '');
        if ($this->smsModalType === 2) {
            $query->whereIn('id', $this->selectedCustomers);
        } else {
            $query->where('status', 'active');
        }

        $targets = $query->get();
        $count = 0;
        foreach ($targets as $sub) {
            SmsLog::create([
                'subscriber_id' => $sub->id,
                'phone' => $sub->phone,
                'message' => $this->smsMessage,
                'status' => 'sent',
                'sent_at' => now(),
            ]);
            $count++;
        }

        Notification::make()
            ->title('SMS Dispatched')
            ->body("Queued SMS to {$count} customer(s).")
            ->success()
            ->send();

        $this->closeSmsModal();
    }

    private function canSendCustomerSms(int $type): bool
    {
        $user = Auth::user();

        return match ($type) {
            1 => $user?->hasActionPermission('sms_to_all') ?? false,
            2 => $user?->hasActionPermission('sms_send') ?? false,
            default => false,
        };
    }

    public function openGraceModal(): void
    {
        if (! Auth::user()?->hasActionPermission('grant_grace_time')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to grant grace time.')->danger()->send();

            return;
        }

        if (empty($this->selectedCustomers)) {
            Notification::make()->title('No customers selected')->warning()->send();

            return;
        }
        $this->graceDays = 3;
        $this->showGraceModal = true;
    }

    public function closeGraceModal(): void
    {
        $this->showGraceModal = false;
    }

    public function updateGraceSubmit(): void
    {
        if (! Auth::user()?->hasActionPermission('grant_grace_time')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to grant grace time.')->danger()->send();

            return;
        }

        $days = max(1, (int) $this->graceDays);
        $subs = SubscriberResource::getEloquentQuery()->whereIn('id', $this->selectedCustomers)->get();

        foreach ($subs as $sub) {
            $sub->update([
                'grace_until' => now()->addDays($days),
                'grace_period_days' => $days,
            ]);
        }

        Notification::make()
            ->title('Grace Period Updated')
            ->body("Extended grace time by {$days} day(s) for {$subs->count()} customer(s).")
            ->success()
            ->send();

        $this->showGraceModal = false;
        $this->resetTable();
    }

    public function openOwnerModal(): void
    {
        if (! Auth::user()?->canAccessAllCustomerOwners() || ! Auth::user()->hasActionPermission('edit_user_pop')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to change the owner.')->danger()->send();

            return;
        }

        if (empty($this->selectedCustomers)) {
            Notification::make()->title('No customers selected')->warning()->send();

            return;
        }
        $this->newOwnerPopId = Pop::first()?->id;
        $this->showOwnerModal = true;
    }

    public function closeOwnerModal(): void
    {
        $this->showOwnerModal = false;
    }

    public function changeOwnerSubmit(): void
    {
        if (! Auth::user()?->canAccessAllCustomerOwners() || ! Auth::user()->hasActionPermission('edit_user_pop')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to change the owner.')->danger()->send();

            return;
        }

        if (! $this->newOwnerPopId) {
            Notification::make()->title('Please select an owner / POP')->warning()->send();

            return;
        }

        $pop = Pop::find($this->newOwnerPopId);
        $subs = SubscriberResource::getEloquentQuery()->whereIn('id', $this->selectedCustomers)->get();

        foreach ($subs as $sub) {
            $sub->update(['pop_id' => $this->newOwnerPopId]);
        }

        Notification::make()
            ->title('Owner Changed')
            ->body("Transferred {$subs->count()} customer(s) to {$pop?->name}.")
            ->success()
            ->send();

        $this->showOwnerModal = false;
        $this->resetTable();
    }

    public function bulkToggleLock(): void
    {
        if (! Auth::user()?->hasActionPermission('lock_subscriber')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to lock/unlock accounts.')->danger()->send();

            return;
        }

        if (empty($this->selectedCustomers)) {
            Notification::make()->title('No customers selected')->warning()->send();

            return;
        }

        $subs = SubscriberResource::getEloquentQuery()->whereIn('id', $this->selectedCustomers)->get();
        foreach ($subs as $sub) {
            $sub->toggleLock();
        }

        Notification::make()
            ->title('Lock Status Toggled')
            ->body("Toggled access lock for {$subs->count()} customer(s).")
            ->success()
            ->send();

        $this->resetTable();
    }

    public function bulkToggleStatus(): void
    {
        if (! Auth::user()?->hasActionPermission('permanent_disable')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to enable/disable accounts.')->danger()->send();

            return;
        }

        if (empty($this->selectedCustomers)) {
            Notification::make()->title('No customers selected')->warning()->send();

            return;
        }

        $subs = SubscriberResource::getEloquentQuery()
            ->when(! Auth::user()->hasActionPermission('corp_status_change'), fn (Builder $query): Builder => $query->where('is_corporate', false))
            ->whereIn('id', $this->selectedCustomers)
            ->get();
        foreach ($subs as $sub) {
            $newStatus = $sub->status === 'disabled' ? 'active' : 'disabled';
            $sub->update(['status' => $newStatus]);
        }

        Notification::make()
            ->title('Status Toggled')
            ->body("Updated status for {$subs->count()} customer(s).")
            ->success()
            ->send();

        $this->resetTable();
    }

    public function isMainPanelViewingResellerList(): bool
    {
        $user = Auth::user();
        if (! $user || ! $user->isMainPop()) {
            return false;
        }

        if ($this->zoneId !== null || filled($this->reseller_id)) {
            return true;
        }

        $popId = $this->matrixPopId ?: (is_numeric($this->pop_id) ? (int) $this->pop_id : null);
        if ($popId !== null) {
            return Pop::whereKey($popId)->whereNotNull('zone_id')->exists();
        }

        return false;
    }

    public function bulkRecharge(): void
    {
        if (! Auth::user()?->hasActionPermission('bulk_recharge')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to recharge subscribers.')->danger()->send();

            return;
        }

        if ($this->isMainPanelViewingResellerList()) {
            Notification::make()->title('Action Restricted')->body('Reseller customers can only be recharged from their Reseller / Zone panel.')->danger()->send();

            return;
        }

        if (empty($this->selectedCustomers)) {
            Notification::make()->title('No customers selected')->warning()->send();

            return;
        }

        if (count($this->selectedCustomers) === 1) {
            $this->quickRecharge((int) $this->selectedCustomers[0]);

            return;
        }

        $subscribers = SubscriberResource::getEloquentQuery()->with('pop')->findOrFail($this->selectedCustomers)->sortBy('id');
        if (Auth::user()?->isMainPop() && $subscribers->contains(fn (Subscriber $s): bool => $s->zone_id !== null || $s->pop?->zone_id !== null)) {
            Notification::make()->title('Action Restricted')->body('Reseller customers cannot be recharged from the Main Panel.')->danger()->send();

            return;
        }
        try {
            DB::transaction(function () use ($subscribers): void {
                foreach ($subscribers as $subscriber) {
                    $subscriber->recharge(
                        days: $subscriber->package?->validity_days ?? 30,
                        paidAmount: (float) ($subscriber->package?->price ?? 450),
                        paymentMethod: 'cash',
                        receivedBy: Auth::user()?->name ?? 'Admin',
                        remarks: 'Bulk renew from list',
                        months: 1
                    );
                }
            }, attempts: 3);
        } catch (ValidationException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        $count = $subscribers->count();
        $this->dispatch('zone-balance-updated');
        Notification::make()
            ->title('Bulk Recharge Successful')
            ->body("Renewed {$count} customer(s) for 1 month.")
            ->success()
            ->send();

        $this->resetTable();
    }

    public function bulkCashReceive(): void
    {
        if (! Auth::user()?->canReceiveCustomerPayments()) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to receive payments.')->danger()->send();

            return;
        }

        if ($this->isMainPanelViewingResellerList()) {
            Notification::make()->title('Action Restricted')->body('Cash Receive for reseller customers can only be done from their Reseller / Zone panel.')->danger()->send();

            return;
        }

        if (empty($this->selectedCustomers)) {
            Notification::make()->title('No customers selected')->warning()->send();

            return;
        }

        $this->quickReceivePayment((int) $this->selectedCustomers[0]);
    }

    public function executeRecharge(
        int $subscriberId,
        int|float $months = 1,
        float|string $grandTotal = 0,
        string $paymentMethod = 'cash',
        float|string $rcvAmount = 0,
        float|string $discount = 0,
        ?int $collectorId = null,
        ?string $receiptNo = null,
        ?string $remarks = null
    ): void {
        if (! Auth::user()?->hasActionPermission('renew_subscriber')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to recharge subscribers.')->danger()->send();

            return;
        }

        // Handle legacy 5-param invocation if passed
        if ($rcvAmount !== '' && is_string($rcvAmount) && ! is_numeric($rcvAmount)) {
            $remarks = $rcvAmount;
            $rcvAmount = $grandTotal;
            $discount = 0;
        }

        $months = (int) max(1, $months);
        $grandTotal = (float) $grandTotal;
        $isCredit = strtolower($paymentMethod) === 'credit';
        $paidAmount = $isCredit ? 0.0 : (float) $rcvAmount;
        $discount = (float) $discount;

        // 1. Check duplicate money receipt number
        if ($receiptNo && Payment::where('receipt_no', trim($receiptNo))->exists()) {
            Notification::make()
                ->title('Money Receipt Number Already Exists!')
                ->body("Receipt number '{$receiptNo}' has already been registered in the system.")
                ->danger()
                ->send();

            return;
        }

        $collector = SubscriberResource::paymentCollector($collectorId);

        // 2. Check collector cash collection ceiling limit
        if ($collectorId && ! $isCredit && $paidAmount > 0) {
            $collectorAccount = CashBankAccount::mainCollectionAccount($collector);
            if ($collectorAccount && (float) $collectorAccount->cash_limit > 0) {
                if (((float) $collectorAccount->current_balance + $paidAmount) > (float) $collectorAccount->cash_limit) {
                    Notification::make()
                        ->title('Cash Collection Limit Exceeded!')
                        ->body("Collector {$collectorAccount->name} has reached the cash limit of ৳{$collectorAccount->cash_limit}.")
                        ->danger()
                        ->send();

                    return;
                }
            }
        }

        $subscriber = SubscriberResource::getEloquentQuery()->findOrFail($subscriberId);
        $packageRate = (float) ($subscriber->package?->price ?? 500);
        $totalBill = $months * $packageRate;

        // 3. Check 50% max discount rule
        if ($discount > ($totalBill / 2)) {
            Notification::make()
                ->title('Discount Exceeds 50% Limit!')
                ->body('Maximum allowed discount is ৳'.number_format($totalBill / 2, 2))
                ->danger()
                ->send();

            return;
        }

        $days = $months * ($subscriber->package?->validity_days ?? 30);

        // 4. Perform recharge
        try {
            $payment = $subscriber->recharge(
                days: $days,
                paidAmount: $paidAmount,
                paymentMethod: $paymentMethod,
                discount: $discount,
                remarks: $remarks,
                receivedBy: $collector?->name ?? Auth::user()?->name ?? 'Admin',
                receiptNo: $receiptNo ? trim($receiptNo) : null,
                collectorId: $collectorId,
                isCredit: $isCredit,
                months: $months,
            );
        } catch (ValidationException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        // 5. Dispatch Customer SMS Notification
        try {
            app(SmsService::class)->sendPaymentReceipt($payment);
        } catch (\Throwable $e) {
            // SMS failover
        }

        Notification::make()
            ->title('Recharge Successful!')
            ->body("Renewed {$subscriber->pppoe_username} for {$months} month(s). New Expiry: {$subscriber->expiry_date?->format('d/m/Y')}. ".($isCredit ? '[CREDIT/DUE]' : "Trx: {$payment->transaction_id}"))
            ->success()
            ->send();

        $this->activeRechargeSubscriberId = null;
        $this->dispatch('zone-balance-updated');
        $this->unmountTableAction();
        $this->resetTable();
    }

    public function executeReceivePayment(
        int $subscriberId,
        float|string $amount,
        string $paymentType = 'cash',
        float|string $discount = 0,
        ?int $collectorId = null,
        ?string $receiptNo = null,
        ?string $remarks = null
    ): void {
        if (! Auth::user()?->canReceiveCustomerPayments()) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to receive payments.')->danger()->send();

            return;
        }

        $amount = (float) $amount;
        $discount = (float) $discount;
        $isCash = strtolower($paymentType) === 'cash';

        // 1. Check duplicate receipt number if provided
        if ($receiptNo && Payment::where('receipt_no', trim($receiptNo))->exists()) {
            Notification::make()
                ->title('Money Receipt Number Already Exists!')
                ->body("Receipt number '{$receiptNo}' has already been registered in the system.")
                ->danger()
                ->send();

            return;
        }

        $collector = SubscriberResource::paymentCollector($collectorId);

        // 2. Check collector cash limit if cash payment
        if ($collectorId && $isCash && $amount > 0) {
            $collectorAccount = CashBankAccount::mainCollectionAccount($collector);
            if ($collectorAccount && (float) $collectorAccount->cash_limit > 0) {
                if (((float) $collectorAccount->current_balance + $amount) > (float) $collectorAccount->cash_limit) {
                    Notification::make()
                        ->title('Cash Collection Limit Exceeded!')
                        ->body("Collector {$collectorAccount->name} has reached the cash limit of ৳{$collectorAccount->cash_limit}.")
                        ->danger()
                        ->send();

                    return;
                }
            }
        }

        $subscriber = SubscriberResource::getEloquentQuery()->findOrFail($subscriberId);

        try {
            $payment = $subscriber->receivePayment(
                amount: $amount,
                paymentMethod: $paymentType,
                receiptNo: $receiptNo ? trim($receiptNo) : null,
                receivedBy: $collector?->name ?? Auth::user()?->name ?? 'Staff',
                remarks: $remarks,
                discount: $discount,
                collectorId: $collectorId
            );
        } catch (ValidationException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        // Send payment confirmation SMS if cash or digital
        if (in_array(strtolower($paymentType), ['cash', 'other', 'bkash', 'nagad', 'rocket', 'bank'])) {
            try {
                app(SmsService::class)->sendPaymentReceipt($payment);
            } catch (\Throwable $e) {
                // SMS failover
            }
        }

        Notification::make()
            ->title('Payment Received Successfully!')
            ->body('৳'.number_format($amount, 2)." credited to {$subscriber->name}. New balance: ৳".number_format((float) $subscriber->fresh()->balance, 2))
            ->success()
            ->send();

        $this->activeReceivePaymentSubscriberId = null;
        $this->unmountTableAction();
        $this->resetTable();
    }

    protected function getTableQuery(): ?Builder
    {
        $query = static::getResource()::getEloquentQuery();

        // 1. POP filter from matrix or form
        $popFilter = (int) $this->pop_id;
        if ($popFilter > 0) {
            $isMainSummary = $this->matrixPopId === $popFilter && ! $this->zoneId && Auth::user()->isMainPop()
                && Pop::whereKey($popFilter)->where('is_main', true)->exists();
            if ($isMainSummary) {
                $query->whereNull('zone_id')->where(fn (Builder $customers) => $customers->where('pop_id', $popFilter)->orWhereNull('pop_id'));
            } else {
                $query->where('pop_id', $popFilter);
            }
        }

        // 2. Bill cycle filter from matrix or form
        $cycleFilter = (int) $this->bill_cycle;
        if ($cycleFilter > 0) {
            $query->where('billing_cycle_day', $cycleFilter);
        }

        // 3. Status filter from matrix or form
        match ($this->customerStatusValue($this->s_exp)) {
            'NE' => $query->okForCustomerList(),
            'ON' => $query->where('is_online', true),
            'AC' => $query->where('status', 'active'),
            'active_unlocked' => $query->where('status', 'active')->where('is_locked', false),
            'recently_added' => $query->where('created_at', '>=', now()->subDays(7)),
            'OF' => $query->where('is_online', false),
            'OA' => $query->where('status', 'active')->where('is_online', false),
            'O-D' => $query->where('status', '!=', 'disabled')->where('is_online', false),
            'UP', 'DU' => $query->where('balance', '<', 0),
            'AD' => $query->where('balance', '>', 0),
            'EX' => $query->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now())),
            'EU' => $query->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now()))->where('is_locked', false),
            'DE' => $query->where(fn (Builder $customers): Builder => $customers
                ->where('balance', '<', 0)
                ->orWhere('status', 'expired')
                ->orWhere('expiry_date', '<', now())),
            'VI' => $query->where('is_vip', true),
            'AC2' => $query->where('status', 'active')->where('is_vip', false)->where('is_free', false),
            'EV' => $query->where('is_vip', false)->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now())),
            'FR' => $query->freeForCustomerList(),
            'LK' => $query->where('is_locked', true),
            'NNL', 'NNid' => $query->where(fn ($q) => $q->whereNull('nid_number')->orWhere('nid_number', '')),
            'NMob' => $query->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', '')),
            'GR' => $query->where('grace_until', '>', now()),
            'UV' => $query->whereIn('status', ['pending', 'unregistered']),
            'DS' => $query->where('status', 'disabled'),
            'ND' => $query->where('status', '!=', 'disabled'),
            'PD' => $query->where('monthly_discount', '>', 0),
            'IP' => $query->whereNotNull('static_ip')->where('static_ip', '!=', ''),
            default => null,
        };

        // 4. Package
        if (! empty($this->s_plan_id)) {
            $query->where('package_id', (int) $this->s_plan_id);
        }

        // 5. Box
        if (! empty($this->boxno)) {
            $query->where('box_id', (int) $this->boxno);
        }

        // 6. Group
        if (! empty($this->group_id) && $this->group_id !== '-1') {
            if ($this->group_id === '-2') {
                $query->where('connection_type', 'like', '%pppoe%');
            } elseif ($this->group_id === '-3') {
                $query->where('connection_type', 'like', '%static%');
            } else {
                $query->where('connection_type', $this->group_id);
            }
        }

        // 7. Area
        if (! empty($this->area)) {
            $areaVal = $this->area;
            $query->where(function ($q) use ($areaVal) {
                if (is_numeric($areaVal)) {
                    $q->where('area_id', (int) $areaVal);
                } else {
                    $q->whereHas('area', fn ($aq) => $aq->where('name', $areaVal))
                        ->orWhereLike('address', "%{$areaVal}%");
                }
            });
        }

        // 8. Date filter
        if (! empty($this->from_date) || ! empty($this->to_date)) {
            $dateCol = $this->newCustomers ? 'created_at' : match ($this->date_filter) {
                'birthday' => 'date_of_birth',
                'create_date' => 'created_at',
                'last_logout' => 'last_logout',
                default => 'expiry_date',
            };
            if (! empty($this->from_date)) {
                $query->whereDate($dateCol, '>=', $this->from_date);
            }
            if (! empty($this->to_date)) {
                $query->whereDate($dateCol, '<=', $this->to_date);
            }
        }

        // 9. Reseller / Owner (SDT / Zone)
        if ($this->zoneId) {
            $zone = Zone::visibleTo(Auth::user())->findOrFail($this->zoneId);
            $query->forZone($zone);
        } elseif (! empty($this->reseller_id) && $this->reseller_id !== '-1') {
            $matchedZone = Zone::query()
                ->where(fn (Builder $zones) => $zones->where('reseller_id', $this->reseller_id)
                    ->orWhere('id', (int) $this->reseller_id))
                ->orderByRaw('CASE WHEN reseller_id = ? THEN 0 ELSE 1 END', [$this->reseller_id])
                ->orderBy('id')->limit(1);
            $zoneId = (clone $matchedZone)->select('id');
            $zonePop = (clone $matchedZone)->select('pop_id');
            $pops = Pop::query()->select('pops.id')->where('is_main', false)
                ->where(fn (Builder $query) => $query->whereIn('pops.zone_id', $zoneId)
                    ->orWhere(fn (Builder $primary) => $primary->whereNull('pops.zone_id')->whereIn('pops.id', $zonePop)));

            $query->where(fn (Builder $customers) => $customers->whereIn('subscribers.zone_id', $zoneId)
                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('subscribers.zone_id')->whereIn('subscribers.pop_id', $pops))
                ->orWhere(fn (Builder $fallback) => $fallback->where('subscribers.pop_id', (int) $this->reseller_id)
                    ->whereNotExists($zoneId->toBase())));
        }

        // 10. Search
        $subscriberId = filter_var($this->subscriberId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $search = $this->getTableSearch();
        if ($subscriberId !== false) {
            $query->whereKey($subscriberId);
        } elseif ($search !== null && $search !== '') {
            $query->matchingCustomerSearch($search);
        }

        return $query;
    }

    private function getCustomerPageQuery(Builder $subscribers): Builder
    {
        return $subscribers
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->orderBy('id')
            ->forPage($this->perPage === -1 ? 1 : $this->pageNumber, $this->perPage === -1 ? 10000 : $this->perPage);
    }

    /**
     * @return array{customers: LengthAwarePaginator, stats: array<string, float|int>}
     */
    public function getCustomerListData(): array
    {
        $subscribers = $this->getTableQuery();
        $page = $this->getCustomerPageQuery(clone $subscribers)->toBase();
        $totals = $this->getCustomerStatsQuery($subscribers);
        $legacyPop = Pop::query()->select('id')->whereColumn('zone_id', 'customer_page.zone_id')->orderBy('id')->limit(1);
        $defaultPop = Pop::query()->select('id')->orderByRaw('CASE WHEN is_main THEN 0 ELSE 1 END')->orderBy('id')->limit(1);

        // Keep the totals row even when the requested page has no customers.
        $rows = $totals->newQuery()
            ->fromSub($totals, 'customer_totals')
            ->leftJoinSub($page, 'customer_page', fn ($join) => $join->whereRaw('1 = 1'))
            ->leftJoin('packages', 'packages.id', '=', 'customer_page.package_id')
            ->leftJoin('areas', 'areas.id', '=', 'customer_page.area_id')
            ->leftJoin('distribution_boxes', 'distribution_boxes.id', '=', 'customer_page.box_id')
            ->leftJoin('zones', 'zones.id', '=', 'customer_page.zone_id')
            ->leftJoin('pops as direct_pop', 'direct_pop.id', '=', 'customer_page.pop_id')
            ->leftJoin('pops as zone_pop', 'zone_pop.id', '=', 'zones.pop_id')
            ->leftJoin('pops as effective_pop', function ($join) use ($legacyPop, $defaultPop) {
                $join->whereRaw(
                    "effective_pop.id = COALESCE(direct_pop.id, zone_pop.id, ({$legacyPop->toSql()}), ({$defaultPop->toSql()}))",
                    [...$legacyPop->getBindings(), ...$defaultPop->getBindings()],
                );
            })
            ->select([
                'customer_totals.*',
                'customer_page.*',
                'packages.name as list_package_name',
                'packages.price as list_package_price',
                'areas.name as list_area_name',
                'distribution_boxes.name as list_box_name',
                'effective_pop.id as list_pop_id',
                'effective_pop.name as list_pop_name',
            ])
            ->orderBy('customer_page.'.$this->sortColumn, $this->sortDirection)
            ->orderBy('customer_page.id')
            ->get();

        $stats = $this->formatCustomerListStats($rows->first());
        $customers = Subscriber::hydrate($rows->whereNotNull('id')->values()->all());

        return [
            'customers' => new LengthAwarePaginator(
                $customers,
                $stats['count'],
                $this->perPage === -1 ? 10000 : $this->perPage,
                $this->perPage === -1 ? 1 : $this->pageNumber,
            ),
            'stats' => $stats,
        ];
    }

    public function getPopsListProperty(): Collection
    {
        $user = Auth::user();
        if ($user && ! $user->isMainPop()) {
            $zone = $user->operatorZone();

            return $zone
                ? $zone->customerPops()->orderBy('name')->get()
                : Pop::whereKey($user->pop_id)->orderBy('name')->get();
        }

        return Pop::orderBy('name')->get();
    }

    public function getPackagesListProperty(): Collection
    {
        $user = Auth::user();
        if ($user && ! $user->isMainPop()) {
            $zone = $user->operatorZone();

            return $zone
                ? Package::availableForZone($zone)->orderBy('name')->get()
                : collect();
        }

        return Package::orderBy('name')->get();
    }

    public function getAreasListProperty(): Collection
    {
        return Area::visibleTo(Auth::user())->orderBy('name')->get();
    }

    public function getBoxesListProperty(): Collection
    {
        return DistributionBox::visibleTo(Auth::user())->orderBy('name')->get();
    }

    public function getOltsListProperty(): Collection
    {
        return Olt::orderBy('name')->get();
    }

    /**
     * @return array{total_due: float, total_advance: float, net_balance: float, total_rate: float, online_count: int, offline_count: int, locked_count: int, disabled_count: int, count: int}
     */
    public function getCustomerListStats(): array
    {
        return $this->formatCustomerListStats($this->getCustomerStatsQuery($this->getTableQuery())->first());
    }

    private function getCustomerStatsQuery(Builder $subscribers): QueryBuilder
    {
        $packageRates = Package::query()->select('id as rate_package_id', 'price');

        return $subscribers->toBase()
            ->leftJoinSub($packageRates, 'package_rates', 'package_rates.rate_package_id', '=', 'subscribers.package_id')
            ->selectRaw('COUNT(*) AS subscriber_count')
            ->selectRaw('SUM(CASE WHEN subscribers.balance < 0 THEN subscribers.balance ELSE 0 END) AS total_due')
            ->selectRaw('SUM(CASE WHEN subscribers.balance > 0 THEN subscribers.balance ELSE 0 END) AS total_advance')
            ->selectRaw('SUM(package_rates.price) AS total_rate')
            ->selectRaw('COUNT(CASE WHEN subscribers.is_online THEN 1 END) AS online_count')
            ->selectRaw('COUNT(CASE WHEN subscribers.is_locked THEN 1 END) AS locked_count')
            ->selectRaw("COUNT(CASE WHEN subscribers.status = 'disabled' THEN 1 END) AS disabled_count");
    }

    /**
     * @return array{total_due: float, total_advance: float, net_balance: float, total_rate: float, online_count: int, offline_count: int, locked_count: int, disabled_count: int, count: int}
     */
    private function formatCustomerListStats(object $stats): array
    {
        $totalDue = (float) $stats->total_due;
        $totalAdvance = (float) $stats->total_advance;
        $count = (int) $stats->subscriber_count;
        $onlineCount = (int) $stats->online_count;

        return [
            'total_due' => $totalDue,
            'total_advance' => $totalAdvance,
            'net_balance' => $totalDue + $totalAdvance,
            'total_rate' => (float) $stats->total_rate,
            'online_count' => $onlineCount,
            'offline_count' => $count - $onlineCount,
            'locked_count' => (int) $stats->locked_count,
            'disabled_count' => (int) $stats->disabled_count,
            'count' => $count,
        ];
    }

    protected function getHeaderActions(): array
    {
        if (Filament::getCurrentPanel()?->getId() === 'admin') {
            return [];
        }

        $actions = [];

        if ($this->viewMode === 'index') {
            $actions[] = Actions\Action::make('goToCustomerList')
                ->label('View Customer List')
                ->icon('heroicon-o-table-cells')
                ->color('primary')
                ->action(fn () => $this->showCustomerList());
        } else {
            $actions[] = Actions\Action::make('backToPopIndex')
                ->label('POP Summary / Index')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->action(fn () => $this->showPopIndex());
        }

        return array_merge($actions, [
            Actions\Action::make('syncMikrotik')
                ->label('Sync MikroTik')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->visible(fn (): bool => Auth::user()?->hasActionPermission('sync_mikrotik') ?? false)
                ->action(function () {
                    $result = app(MikrotikService::class)->syncSubscribersOnlineStatus(forceRefresh: true);
                    Notification::make()
                        ->title('MikroTik Status Synced')
                        ->body("Online: {$result['online_count']}, Offline: {$result['offline_count']} across {$result['routers_synced']} router(s).")
                        ->success()
                        ->send();
                    $this->resetTable();
                }),
            Actions\Action::make('smsAll')
                ->label('SMS To ALL')
                ->icon('heroicon-o-envelope')
                ->color('warning')
                ->visible(fn (): bool => $this->canSendCustomerSms(1))
                ->action(fn () => $this->openSmsModal(1)),
            Actions\Action::make('printInvoices')
                ->label('Print Invoices')
                ->icon('heroicon-o-document-text')
                ->color('danger')
                ->visible(fn (): bool => (Auth::user()?->hasAnyActionPermission('btrc_form_print', 'view_reports') ?? false)
                    && Auth::user()->operatorZone()?->getSetting('show_home_invoice') !== 'NO'
                    && Auth::user()->canDownloadCustomers())
                ->url(fn (): string => InvoiceResource::getUrl(panel: Auth::user()?->assignedPanelId() ?? 'admin')),
            Actions\Action::make('exportCsv')
                ->label('Download ALL (CSV)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn (): bool => (Auth::user()?->hasAnyActionPermission('export_cust_info', 'export_data') ?? false)
                    && Auth::user()->canDownloadCustomers())
                ->url(route('subscribers.export-csv'))
                ->openUrlInNewTab(),
            Actions\Action::make('disReport')
                ->label('DIS Report')
                ->icon('heroicon-o-document-arrow-down')
                ->authorize(fn (): bool => (Auth::user()?->hasActionPermission('dis_report') ?? false)
                    && Auth::user()->canDownloadCustomers())
                ->url(route('subscribers.export-dis')),
            Actions\Action::make('runCutoff')
                ->label('Run Expiration Cut-off')
                ->icon('heroicon-o-bolt')
                ->color('gray')
                ->visible(fn (): bool => Auth::user()?->isMainPop() ?? false)
                ->requiresConfirmation()
                ->modalHeading('Run Automated Expiration Sweep')
                ->modalDescription('This will scan all subscribers whose validity has ended, mark them expired, change their MikroTik profile to Expired, and terminate their active sessions immediately.')
                ->action(function () {
                    Artisan::call('isp:check-expirations');

                    Notification::make()
                        ->title('Expiration Sweep Completed')
                        ->body('All expired subscribers have had their profile changed to Expired on MikroTik and active sessions terminated.')
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make()
                ->label('Add Customer')
                ->visible(fn (): bool => Auth::user()?->hasActionPermission('add_subscriber') ?? false),
        ]);
    }
}
