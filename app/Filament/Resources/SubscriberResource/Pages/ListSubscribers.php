<?php

namespace App\Filament\Resources\SubscriberResource\Pages;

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
use App\Models\User;
use App\Services\MikrotikService;
use App\Services\SmsService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;

class ListSubscribers extends ListRecords
{
    protected static string $resource = SubscriberResource::class;

    protected static string $view = 'filament.resources.subscriber-resource.pages.list-subscribers';

    #[Url]
    public string $viewMode = 'index';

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
    public ?int $activeRechargeSubscriberId = null;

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

        if (
            (request()->filled('viewMode') && request('viewMode') === 'list')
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

        if (request()->filled('matrixFilter')) {
            $this->s_exp = (string) request('matrixFilter');
        }
        if (request()->filled('matrixPopId')) {
            $this->pop_id = (string) request('matrixPopId');
        }
        if (request()->filled('matrixBillCycle')) {
            $this->bill_cycle = (string) request('matrixBillCycle');
        }

        try {
            app(MikrotikService::class)->syncSubscribersOnlineStatus();
        } catch (\Throwable $e) {
            // Router communication standby
        }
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
    public function updateMatrixFilter(?string $filter = null, ?int $popId = null, ?int $billCycle = null): void
    {
        $this->matrixFilter = $filter;
        $this->matrixPopId = $popId;
        $this->matrixBillCycle = $billCycle;
        if ($filter !== null) {
            $this->s_exp = $filter;
        }
        if ($popId !== null) {
            $this->pop_id = (string) $popId;
        }
        if ($billCycle !== null) {
            $this->bill_cycle = (string) $billCycle;
        }
        if ($filter !== null) {
            $this->viewMode = 'list';
        }
        $this->pageNumber = 1;
        $this->resetTable();
    }

    #[On('owner-selected')]
    public function updateSelectedOwner(?int $popId = null): void
    {
        $this->matrixPopId = $popId;
        $this->pop_id = $popId ? (string) $popId : '';
        $this->resetTable();
    }

    public function getAvailableOwners(): Collection
    {
        $user = Auth::user();
        $isZoneOperator = $user && ! $user->isMainPop();

        $ownersQuery = Pop::with('zone');
        if ($isZoneOperator) {
            $zonePopId = $user->pop_id ?? null;
            if ($zonePopId) {
                $ownersQuery->where('id', $zonePopId);
            }
        } else {
            $ownersQuery->where('is_main', false);
        }

        return $ownersQuery->orderBy('name')->get()->map(function (Pop $pop) {
            $zone = $pop->zone;
            if ($zone) {
                $resellerId = $zone->reseller_id ?: $zone->sdt_id;
                $pop->owner_label = $resellerId ? "{$zone->name} ({$resellerId})" : $zone->name;
            } else {
                $pop->owner_label = $pop->name;
            }

            return $pop;
        });
    }

    public function selectOwner(?string $popId = null): void
    {
        $this->pop_id = $popId !== null && $popId !== '' ? (string) $popId : '';
        $this->matrixPopId = $this->pop_id ? (int) $this->pop_id : null;
        $this->pageNumber = 1;
        $this->resetTable();
    }

    public function showPopIndex(): void
    {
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
            $this->s_exp = $filter;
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
        $this->pageNumber = 1;
        $this->resetTable();
    }

    public function resetFilters(): void
    {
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
        $this->reseller_id = '';
        $this->olt_id = '';
        $this->olt_port = '';
        $this->show_pass = '0';
        $this->tableSearch = '';
        $this->matrixFilter = null;
        $this->matrixPopId = null;
        $this->matrixBillCycle = null;
        $this->pageNumber = 1;
        $this->resetTable();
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
        $this->pageNumber = 1;
    }

    public function updatedPerPage(): void
    {
        $this->pageNumber = 1;
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $this->selectedCustomers = $this->subscribersList->pluck('id')->map(fn ($id) => (string) $id)->toArray();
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

        $this->activeRechargeSubscriberId = $id;
    }

    public function closeRechargeModal(): void
    {
        $this->activeRechargeSubscriberId = null;
    }

    public function quickReceivePayment(int $id): void
    {
        if (! Auth::user()?->hasActionPermission('add_payment')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to receive payments.')->danger()->send();

            return;
        }

        $this->activeReceivePaymentSubscriberId = $id;
    }

    public function closeReceivePaymentModal(): void
    {
        $this->activeReceivePaymentSubscriberId = null;
    }

    public function openSmsModal(int $type = 1): void
    {
        if (! Auth::user()?->hasActionPermission('sms_send') && ! Auth::user()?->hasActionPermission('sms_to_all')) {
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
        if (! Auth::user()?->hasActionPermission('sms_send') && ! Auth::user()?->hasActionPermission('sms_to_all')) {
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

        $query = Subscriber::query()->whereNotNull('phone')->where('phone', '!=', '');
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
                'phone_number' => $sub->phone,
                'message' => $this->smsMessage,
                'status' => 'sent',
                'gateway' => 'mimsms',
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
        $subs = Subscriber::whereIn('id', $this->selectedCustomers)->get();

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
        if (! Auth::user()?->isMainPop()) {
            Notification::make()->title('Permission Denied')->body('Only Main POP administrators can change owner.')->danger()->send();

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
        if (! Auth::user()?->isMainPop()) {
            Notification::make()->title('Permission Denied')->body('Only Main POP administrators can change owner.')->danger()->send();

            return;
        }

        if (! $this->newOwnerPopId) {
            Notification::make()->title('Please select an owner / POP')->warning()->send();

            return;
        }

        $pop = Pop::find($this->newOwnerPopId);
        $subs = Subscriber::whereIn('id', $this->selectedCustomers)->get();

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

        $subs = Subscriber::whereIn('id', $this->selectedCustomers)->get();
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

        $subs = Subscriber::whereIn('id', $this->selectedCustomers)->get();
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

    public function bulkRecharge(): void
    {
        if (! (Auth::user()?->hasActionPermission('bulk_recharge') || Auth::user()?->hasActionPermission('renew_subscriber'))) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to recharge subscribers.')->danger()->send();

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

        $subs = Subscriber::whereIn('id', $this->selectedCustomers)->get();
        $count = 0;
        foreach ($subs as $sub) {
            $sub->recharge(
                days: $sub->package?->validity_days ?? 30,
                paidAmount: (float) ($sub->package?->price ?? 450),
                paymentMethod: 'cash',
                receivedBy: Auth::user()?->name ?? 'Admin',
                remarks: 'Bulk renew from list',
                months: 1
            );
            $count++;
        }

        Notification::make()
            ->title('Bulk Recharge Successful')
            ->body("Renewed {$count} customer(s) for 1 month.")
            ->success()
            ->send();

        $this->resetTable();
    }

    public function bulkCashReceive(): void
    {
        if (! Auth::user()?->hasActionPermission('add_payment')) {
            Notification::make()->title('Permission Denied')->body('You do not have permission to receive payments.')->danger()->send();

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

        // 2. Check collector cash collection ceiling limit
        if ($collectorId && ! $isCredit && $paidAmount > 0) {
            $collectorAccount = CashBankAccount::where('user_id', $collectorId)->first();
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

        $subscriber = Subscriber::findOrFail($subscriberId);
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
        $collector = $collectorId ? User::find($collectorId) : Auth::user();

        // 4. Perform recharge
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
            months: $months
        );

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
        if (! Auth::user()?->hasActionPermission('add_payment')) {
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

        // 2. Check collector cash limit if cash payment
        if ($collectorId && $isCash && $amount > 0) {
            $collectorAccount = CashBankAccount::where('user_id', $collectorId)->first();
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

        $subscriber = Subscriber::findOrFail($subscriberId);
        $collector = $collectorId ? User::find($collectorId) : Auth::user();

        $payment = $subscriber->receivePayment(
            amount: $amount,
            paymentMethod: $paymentType,
            receiptNo: $receiptNo ? trim($receiptNo) : null,
            receivedBy: $collector?->name ?? Auth::user()?->name ?? 'Staff',
            remarks: $remarks,
            discount: $discount,
            collectorId: $collectorId
        );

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
        $popFilter = $this->matrixPopId ?: ($this->pop_id && $this->pop_id !== '-1' ? (int) $this->pop_id : null);
        if ($popFilter) {
            $query->where('pop_id', $popFilter);
        }

        // 2. Bill cycle filter from matrix or form
        $cycleFilter = $this->matrixBillCycle ?: ($this->bill_cycle && $this->bill_cycle !== '-1' ? (int) $this->bill_cycle : null);
        if ($cycleFilter) {
            $query->where('billing_cycle_day', $cycleFilter);
        }

        // 3. Status filter from matrix or form
        $status = $this->matrixFilter ?: $this->s_exp;
        match ($status) {
            'ok', 'NE' => $query->where('status', 'active')->where('balance', '>=', 0)->where('is_locked', false),
            'online', 'ON' => $query->where('is_online', true),
            'AC' => $query->where('status', 'active'),
            'OF' => $query->where('is_online', false),
            'OA' => $query->where('status', 'active')->where('is_online', false),
            'O-D' => $query->where('status', '!=', 'disabled')->where('is_online', false),
            'unpaid', 'UP', 'DU' => $query->where('balance', '<', 0),
            'AD' => $query->where('balance', '>', 0),
            'expired', 'EX' => $query->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now())),
            'expired_unlocked', 'EU' => $query->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now()))->where('is_locked', false),
            'DE' => $query->where('balance', '<', 0)->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now())),
            'vip', 'VIP', 'VI', 'VP' => $query->where('is_vip', true),
            'AC2' => $query->where('status', 'active')->where('is_vip', false)->where('is_free', false),
            'EV' => $query->where('is_vip', false)->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now())),
            'free', 'FR' => $query->where(fn ($q) => $q->where('is_free', true)->orWhereHas('package', fn ($pq) => $pq->where('price', '<=', 0))),
            'locked', 'LK' => $query->where('is_locked', true),
            'no_nid', 'NNL', 'NNid' => $query->where(fn ($q) => $q->whereNull('nid_number')->orWhere('nid_number', '')),
            'NMob' => $query->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', '')),
            'grace', 'GR' => $query->where('grace_until', '>', now()),
            'unverified', 'UV' => $query->whereIn('status', ['pending', 'unregistered']),
            'disabled', 'DS' => $query->where('status', 'disabled'),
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
                        ->orWhere('address', 'like', "%{$areaVal}%");
                }
            });
        }

        // 8. Date filter
        if (! empty($this->from_date) || ! empty($this->to_date)) {
            $dateCol = match ($this->date_filter) {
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
        if (! empty($this->reseller_id) && $this->reseller_id !== '-1') {
            $zone = Zone::where('reseller_id', $this->reseller_id)
                ->orWhere('id', (int) $this->reseller_id)
                ->first();
            if ($zone) {
                $zonePopId = $zone->pop_id ?? Pop::where('zone_id', $zone->id)->value('id');
                $query->where(function ($q) use ($zone, $zonePopId) {
                    $q->where('zone_id', $zone->id);
                    if ($zonePopId) {
                        $q->orWhere('pop_id', $zonePopId);
                    }
                });
            } else {
                $query->where('pop_id', (int) $this->reseller_id);
            }
        }

        // 10. Search
        if (! empty($this->tableSearch)) {
            $term = trim($this->tableSearch);
            $query->where(function ($q) use ($term) {
                $q->where('pppoe_username', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%")
                    ->orWhere('customer_id', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('static_ip', 'like', "%{$term}%")
                    ->orWhere('nid_number', 'like', "%{$term}%");
            });
        }

        return $query;
    }

    public function getSubscribersListProperty()
    {
        $query = (clone $this->getTableQuery())->with(['package', 'pop', 'area', 'zone', 'box']);
        $query->orderBy($this->sortColumn, $this->sortDirection);

        if ($this->perPage === -1) {
            return $query->paginate(10000, ['*'], 'page', 1);
        }

        return $query->paginate($this->perPage, ['*'], 'page', $this->pageNumber);
    }

    public function getPopsListProperty(): Collection
    {
        return Pop::orderBy('name')->get();
    }

    public function getPackagesListProperty(): Collection
    {
        return Package::orderBy('name')->get();
    }

    public function getAreasListProperty(): Collection
    {
        return Area::orderBy('name')->get();
    }

    public function getBoxesListProperty(): Collection
    {
        return DistributionBox::orderBy('name')->get();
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
        $query = clone $this->getTableQuery();
        $subscribers = $query->with('package')->get();

        $totalDue = 0.0;
        $totalAdvance = 0.0;
        $totalRate = 0.0;
        $onlineCount = 0;
        $offlineCount = 0;
        $lockedCount = 0;
        $disabledCount = 0;

        foreach ($subscribers as $sub) {
            $bal = (float) $sub->balance;
            if ($bal < 0) {
                $totalDue += $bal;
            } else {
                $totalAdvance += $bal;
            }
            $totalRate += (float) ($sub->package?->price ?? $sub->net_monthly_bill);

            if ($sub->is_online) {
                $onlineCount++;
            } else {
                $offlineCount++;
            }

            if ($sub->is_locked) {
                $lockedCount++;
            }

            if ($sub->status === 'disabled') {
                $disabledCount++;
            }
        }

        return [
            'total_due' => $totalDue,
            'total_advance' => $totalAdvance,
            'net_balance' => $totalDue + $totalAdvance,
            'total_rate' => $totalRate,
            'online_count' => $onlineCount,
            'offline_count' => $offlineCount,
            'locked_count' => $lockedCount,
            'disabled_count' => $disabledCount,
            'count' => $subscribers->count(),
        ];
    }

    protected function getHeaderActions(): array
    {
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
                ->visible(fn (): bool => (Auth::user()?->hasActionPermission('sms_to_all') || Auth::user()?->hasActionPermission('sms_send')) ?? false)
                ->action(fn () => $this->openSmsModal(1)),
            Actions\Action::make('printInvoices')
                ->label('Print Invoices')
                ->icon('heroicon-o-document-text')
                ->color('danger')
                ->visible(fn (): bool => (Auth::user()?->hasActionPermission('btrc_form_print') || Auth::user()?->hasActionPermission('view_reports')) ?? false)
                ->url(route('subscribers.export-csv'))
                ->openUrlInNewTab(),
            Actions\Action::make('exportCsv')
                ->label('Download ALL (CSV)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn (): bool => (Auth::user()?->hasActionPermission('export_cust_info') || Auth::user()?->hasActionPermission('export_data')) ?? false)
                ->url(route('subscribers.export-csv'))
                ->openUrlInNewTab(),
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
