<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\SubscriberResource;
use App\Models\CashBankAccount;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\UserActivityLog;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected static string $view = 'filament.resources.payment-resource.pages.list-payments';

    #[Url(as: 'cust_id')]
    public ?string $custId = null;

    #[Url(as: 'from_date')]
    public string $fromDate = '';

    #[Url(as: 'to_date')]
    public string $toDate = '';

    #[Url(as: 'pop_id')]
    public string $selectedPopId = '';

    #[Url(as: 'bill_cycle')]
    public string $billCycle = '';

    #[Url(as: 'showdue')]
    public string $showDue = '-1';

    public bool $showVat = false;

    #[Url(as: 'received_by')]
    public string $receivedBy = '';

    #[Url(as: 'done_by')]
    public string $doneBy = '';

    #[Url(as: 'pay_type')]
    public string $payType = '';

    #[Url(as: 'action_type')]
    public string $actionType = '';

    public string $search = '';

    public int $perPage = 25;

    public int $pageNumber = 1;

    public string $sortColumn = 'payment_date';

    public string $sortDirection = 'desc';

    public function mount(): void
    {
        parent::mount();

        $tz = (string) config('app.dashboard_timezone', 'Asia/Dhaka');
        $today = Carbon::now($tz);

        if ($this->fromDate === '') {
            $this->fromDate = $today->copy()->subMonths(6)->format('Y-m-d');
        }

        if ($this->toDate === '') {
            $this->toDate = $today->format('Y-m-d');
        }
    }

    protected function authorizeAccess(): void
    {
        abort_unless(PaymentResource::canViewAny(), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function applyFilters(): void
    {
        $this->pageNumber = 1;
    }

    public function updated($property): void
    {
        if (in_array($property, [
            'selectedPopId',
            'billCycle',
            'showDue',
            'receivedBy',
            'doneBy',
            'payType',
            'actionType',
            'search',
            'perPage',
        ], true)) {
            $this->pageNumber = 1;
        }
    }

    public function sortBy(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = $column === 'payment_date' ? 'desc' : 'asc';
        }

        $this->pageNumber = 1;
    }

    public function goToReportPage(int $page): void
    {
        $this->pageNumber = max(1, $page);
    }

    public function undoRecharge(int $paymentId): void
    {
        $payment = PaymentResource::getEloquentQuery()->with('subscriber')->find($paymentId);
        if (! $payment) {
            Notification::make()->title('Payment record not found.')->danger()->send();

            return;
        }

        $user = Auth::user();
        if (! $user || ! $user->canUndoCustomerRecharge()) {
            Notification::make()->title('Only Main Admin can undo a recharge.')->danger()->send();

            return;
        }

        if (static::resolveActionLabel($payment) !== 'Recharge') {
            Notification::make()->title('Only Recharge transactions can be undone.')->warning()->send();

            return;
        }

        DB::transaction(function () use ($payment, $user): void {
            $subscriber = $payment->subscriber;
            $amount = (float) $payment->amount;

            if ($subscriber) {
                $subscriber->decrement('balance', $amount);
            }

            UserActivityLog::create([
                'user_id' => $user->id,
                'subscriber_id' => $subscriber?->id,
                'action' => 'Undo Recharge',
                'module' => 'HOME / SOHO',
                'remarks' => sprintf(
                    'Undid receipt %s (৳%s)',
                    $payment->receipt_no ?: ('RCP-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT)),
                    number_format($amount, 2)
                ),
                'amount' => -$amount,
                'balance' => $subscriber?->fresh()?->balance,
                'pop_id' => $subscriber?->pop_id ?? $user->pop_id,
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            $payment->delete();
        });

        Notification::make()
            ->title('Recharge Undone')
            ->body('Payment reversed and recorded in User Activity Log.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportData(): array
    {
        $user = Auth::user();
        $scopedSubscriber = null;

        if (filled($this->custId)) {
            $scopedSubscriber = Subscriber::visibleTo($user)
                ->where(function (Builder $q): void {
                    $q->where('id', $this->custId)
                        ->orWhere('customer_id', $this->custId);
                })
                ->first();
        }

        $query = PaymentResource::getEloquentQuery()
            ->with(['subscriber.pop', 'invoice']);

        if ($scopedSubscriber) {
            $query->where('subscriber_id', $scopedSubscriber->id);
        } elseif (filled($this->custId)) {
            $query->whereRaw('1 = 0');
        } elseif ($user?->isMainPop()) {
            $query->whereHas('subscriber', fn (Builder $q) => $q->whereNull('zone_id'));
        }

        if ($this->fromDate !== '') {
            $query->whereDate('payment_date', '>=', $this->fromDate);
        }

        if ($this->toDate !== '') {
            $query->whereDate('payment_date', '<=', $this->toDate);
        }

        if ($this->selectedPopId !== '' && is_numeric($this->selectedPopId)) {
            $popId = (int) $this->selectedPopId;
            $query->whereHas('subscriber', fn (Builder $q) => $q->where('pop_id', $popId));
        }

        if ($this->billCycle !== '' && is_numeric($this->billCycle)) {
            $cycleDay = (int) $this->billCycle;
            $query->whereHas('subscriber', fn (Builder $q) => $q->where('billing_cycle_day', $cycleDay));
        }

        if ($this->showDue === '1') {
            $query->whereHas('subscriber', fn (Builder $q) => $q->where('balance', '<', 0));
        }

        if ($this->receivedBy !== '') {
            $query->where('received_by', $this->receivedBy);
        }

        if ($this->doneBy !== '') {
            $query->where('received_by', $this->doneBy);
        }

        if ($this->payType !== '') {
            $query->where(function (Builder $q): void {
                match ($this->payType) {
                    'credit' => $q->where('is_credit', true)->orWhere('payment_method', 'credit'),
                    'cash' => $q->where('is_credit', false)->where('payment_method', 'cash'),
                    'return' => $q->where('amount', '<', 0)->orWhere('payment_method', 'return'),
                    'discount' => $q->where('discount', '>', 0)->orWhere('payment_method', 'discount'),
                    'adjustment' => $q->where('payment_method', 'adjustment'),
                    'deposit' => $q->where('payment_method', 'deposit'),
                    default => $q->whereNotIn('payment_method', ['cash', 'credit', 'return', 'discount', 'adjustment', 'deposit']),
                };
            });
        }

        if ($this->actionType !== '') {
            $term = match ($this->actionType) {
                'new_connection' => '%New Connection%',
                'recharge' => '%Recharge%',
                'payment_rcv' => '%Cash Receive%',
                'package_change' => '%Package Change%',
                'bill_cycle_change' => '%Bill Cycle Change%',
                'online_payment' => '%Online%',
                'adjustment' => '%Adjustment%',
                'reconnect' => '%Reconnect%',
                'undo_recharge' => '%Undo%',
                'discount' => '%Discount%',
                default => '%'.$this->actionType.'%',
            };
            $query->where('notes', 'like', $term);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('receipt_no', 'like', $term)
                    ->orWhere('transaction_id', 'like', $term)
                    ->orWhere('received_by', 'like', $term)
                    ->orWhere('notes', 'like', $term)
                    ->orWhere('payment_method', 'like', $term)
                    ->orWhereHas('subscriber', function (Builder $sq) use ($term): void {
                        $sq->where('name', 'like', $term)
                            ->orWhere('pppoe_username', 'like', $term)
                            ->orWhere('customer_id', 'like', $term)
                            ->orWhere('phone', 'like', $term);
                    });
            });
        }

        $allMatching = (clone $query)->get();
        $totalTransactions = $allMatching->count();
        $totalReceived = (float) $allMatching->sum(fn (Payment $p): float => $p->is_credit ? 0.0 : (float) $p->amount);
        $totalBill = (float) $allMatching->sum(fn (Payment $p): float => (float) ($p->invoice?->amount ?? $p->amount));
        $totalDiscount = (float) $allMatching->sum(fn (Payment $p): float => (float) ($p->discount ?? 0));
        $totalReturn = (float) $allMatching->filter(fn (Payment $p): bool => (float) $p->amount < 0)->sum(fn (Payment $p): float => abs((float) $p->amount));

        $allowedSorts = ['payment_date', 'amount', 'payment_method', 'received_by', 'id'];
        $sortCol = in_array($this->sortColumn, $allowedSorts, true) ? $this->sortColumn : 'payment_date';
        $sortDir = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $orderedQuery = $query->orderBy($sortCol, $sortDir)->orderByDesc('id');
        $effectivePerPage = $this->perPage === -1 ? max(1, $totalTransactions) : $this->perPage;
        $items = $orderedQuery
            ->forPage($this->pageNumber, $effectivePerPage)
            ->get();

        $paginator = new LengthAwarePaginator(
            $items,
            $totalTransactions,
            $effectivePerPage,
            $this->pageNumber,
        );

        // Strictly scoped filter dropdowns (Main vs Zone isolation — matches maXim)
        $pops = $user && ! $user->isMainPop()
            ? ($user->operatorZone()?->customerPops()->orderBy('name')->get() ?? collect())
            : Pop::whereNull('zone_id')->orderBy('name')->get();

        $cashAccounts = $user
            ? CashBankAccount::active()->availableTo($user)->orderBy('name')->get(['id', 'name'])
            : collect();

        $staffUsers = $user
            ? User::visibleTo($user)->where('status', 'active')->orderBy('name')->get(['id', 'name'])
            : collect();

        $billCycleDays = SubscriberResource::billingCycleDayOptions();

        return [
            'scopedSubscriber' => $scopedSubscriber,
            'payments' => $paginator,
            'totalTransactions' => $totalTransactions,
            'totalBill' => $totalBill,
            'totalReceived' => $totalReceived,
            'totalDiscount' => $totalDiscount,
            'totalReturn' => $totalReturn,
            'pops' => $pops,
            'cashAccounts' => $cashAccounts,
            'staffUsers' => $staffUsers,
            'billCycleDays' => $billCycleDays,
        ];
    }

    public static function resolveActionLabel(Payment $payment): string
    {
        $notes = strtolower((string) $payment->notes);
        if (str_contains($notes, 'bill cycle')) {
            return 'Bill Cycle Change';
        }
        if (str_contains($notes, 'package')) {
            return 'Package Change';
        }
        if (str_contains($notes, 'new connection')) {
            return 'New Connection';
        }
        if (str_contains($notes, 'undo')) {
            return 'Undo Recharge';
        }
        if (str_contains($notes, 'recharge') || str_contains($notes, 'renew')) {
            return 'Recharge';
        }

        return 'Cash Receive';
    }
}
