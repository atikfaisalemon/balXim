<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Subscriber;
use App\Models\Zone;
use App\Models\ZonePayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ZoneDashboardService
{
    public function getActiveZone(): ?Zone
    {
        return Auth::user()?->operatorZone();
    }

    public function getSubscribersQuery(): Builder
    {
        $zone = $this->getActiveZone();

        return $zone ? Subscriber::forZone($zone) : Subscriber::query()->whereRaw('1 = 0');
    }

    /**
     * Calculate customer due metrics for a zone.
     *
     * @return array{
     *     total_due: float,
     *     due_customer_count: int,
     *     unpaid_invoices_amount: float,
     *     unpaid_invoices_count: int,
     *     expired_due_count: int,
     *     advance_amount: float,
     *     advance_customer_count: int
     * }
     */
    public function getCustomerDueStats(): array
    {
        $subscribers = $this->getSubscribersQuery();
        $balances = (clone $subscribers)->toBase()
            ->selectRaw('SUM(CASE WHEN balance < 0 THEN balance END) AS total_due')
            ->selectRaw('COUNT(CASE WHEN balance < 0 THEN 1 END) AS due_customer_count')
            ->selectRaw("COUNT(CASE WHEN balance < 0 AND status = 'expired' THEN 1 END) AS expired_due_count")
            ->selectRaw('SUM(CASE WHEN balance > 0 THEN balance END) AS advance_amount')
            ->selectRaw('COUNT(CASE WHEN balance > 0 THEN 1 END) AS advance_customer_count')
            ->first();

        $unpaidInvoices = Invoice::whereIn('subscriber_id', $subscribers->select('id'))
            ->where('status', 'unpaid')
            ->toBase()
            ->selectRaw('SUM(amount) AS unpaid_amount, COUNT(*) AS unpaid_count')
            ->first();

        return [
            'total_due' => abs((float) $balances->total_due),
            'due_customer_count' => (int) $balances->due_customer_count,
            'unpaid_invoices_amount' => (float) $unpaidInvoices->unpaid_amount,
            'unpaid_invoices_count' => (int) $unpaidInvoices->unpaid_count,
            'expired_due_count' => (int) $balances->expired_due_count,
            'advance_amount' => (float) $balances->advance_amount,
            'advance_customer_count' => (int) $balances->advance_customer_count,
        ];
    }

    /**
     * Calculate customer payment metrics for a zone.
     *
     * @return array{
     *     today_collection: float,
     *     today_payment_count: int,
     *     month_collection: float,
     *     month_payment_count: int,
     *     total_collection: float,
     *     expected_monthly_billing: float,
     *     collection_rate: float,
     *     zone_to_admin_month: float
     * }
     */
    public function getCustomerPaymentStats(): array
    {
        $subsQuery = $this->getSubscribersQuery();
        $now = now();
        $today = $now->toDateString();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $nextMonthStart = $now->copy()->startOfMonth()->addMonth()->toDateString();
        $tomorrow = $now->copy()->addDay()->toDateString();

        $payments = Payment::whereIn('subscriber_id', (clone $subsQuery)->select('id'))
            ->toBase()
            ->selectRaw('SUM(CASE WHEN payment_date >= ? AND payment_date < ? THEN amount END) AS today_amount', [$today, $tomorrow])
            ->selectRaw('COUNT(CASE WHEN payment_date >= ? AND payment_date < ? THEN 1 END) AS today_count', [$today, $tomorrow])
            ->selectRaw('SUM(CASE WHEN payment_date >= ? AND payment_date < ? THEN amount END) AS month_amount', [$monthStart, $nextMonthStart])
            ->selectRaw('COUNT(CASE WHEN payment_date >= ? AND payment_date < ? THEN 1 END) AS month_count', [$monthStart, $nextMonthStart])
            ->selectRaw('SUM(amount) AS total_amount')
            ->first();

        $monthCollection = (float) $payments->month_amount;

        // Expected recurring monthly billing
        $expectedMonthlyBilling = (float) (clone $subsQuery)
            ->where('status', 'active')
            ->with('package')
            ->get()
            ->sum(fn (Subscriber $sub) => $sub->net_monthly_bill);

        $collectionRate = $expectedMonthlyBilling > 0
            ? round(($monthCollection / $expectedMonthlyBilling) * 100, 1)
            : 0.0;

        $zoneToAdminMonth = 0.0;
        if ($zone = $this->getActiveZone()) {
            $zoneToAdminMonth = (float) ZonePayment::where('zone_id', $zone->id)
                ->where('payment_date', '>=', $monthStart)
                ->where('payment_date', '<', $nextMonthStart)
                ->sum('amount');
        }

        return [
            'today_collection' => (float) $payments->today_amount,
            'today_payment_count' => (int) $payments->today_count,
            'month_collection' => $monthCollection,
            'month_payment_count' => (int) $payments->month_count,
            'total_collection' => (float) $payments->total_amount,
            'expected_monthly_billing' => $expectedMonthlyBilling,
            'collection_rate' => $collectionRate,
            'zone_to_admin_month' => $zoneToAdminMonth,
        ];
    }

    /**
     * Subscriber status distribution for a zone.
     *
     * @return array{
     *     total: int,
     *     active: int,
     *     expiring_soon: int,
     *     expired: int,
     *     disabled: int
     * }
     */
    public function getCustomerStatusStats(): array
    {
        $now = now();
        $statuses = $this->getSubscribersQuery()->toBase()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("COUNT(CASE WHEN status = 'active' THEN 1 END) AS active")
            ->selectRaw("COUNT(CASE WHEN status = 'expired' THEN 1 END) AS expired")
            ->selectRaw("COUNT(CASE WHEN status = 'disabled' THEN 1 END) AS disabled")
            ->selectRaw("COUNT(CASE WHEN status = 'active' AND expiry_date BETWEEN ? AND ? THEN 1 END) AS expiring_soon", [$now, $now->copy()->addDays(3)])
            ->first();

        return [
            'total' => (int) $statuses->total,
            'active' => (int) $statuses->active,
            'expiring_soon' => (int) $statuses->expiring_soon,
            'expired' => (int) $statuses->expired,
            'disabled' => (int) $statuses->disabled,
        ];
    }

    /**
     * Query for customers with outstanding dues in a zone.
     */
    public function getDueCustomersQuery(): Builder
    {
        return $this->getSubscribersQuery()
            ->where('balance', '<', 0)
            ->orderBy('balance', 'asc');
    }

    /**
     * Query for recent customer payments in a zone.
     */
    public function getRecentPaymentsQuery(): Builder
    {
        $subscriberIds = $this->getSubscribersQuery()->select('id');

        return Payment::query()
            ->whereIn('subscriber_id', $subscriberIds)
            ->with(['subscriber', 'invoice'])
            ->latest('payment_date');
    }
}
