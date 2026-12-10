<?php

namespace App\Services;

use App\Models\CorporateInvoice;
use App\Models\Payment;
use App\Models\SmsLog;
use App\Models\Subscriber;
use App\Models\Ticket;
use App\Models\UnauthorizedCustomer;
use App\Models\User;
use App\Models\ZonePayment;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PanelDashboardService
{
    public function reportingNow(): Carbon
    {
        return now(config('app.dashboard_timezone'));
    }

    /** @return array{Carbon, Carbon} */
    public function databaseRange(Carbon $start, Carbon $end): array
    {
        return [$start->copy()->setTimezone(config('app.timezone')), $end->copy()->setTimezone(config('app.timezone'))];
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user && $user->canAccessPanel(Filament::getPanel($user->assignedPanelId()));
    }

    public function subscribers(User $user): Builder
    {
        if ($user->isMainPop()) {
            return Subscriber::query()->whereNull('zone_id')
                ->where(fn (Builder $subscribers) => $subscribers->whereNull('pop_id')
                    ->orWhereHas('pop', fn (Builder $pop) => $pop->where('is_main', true)));
        }

        $zone = $user->operatorZone();

        return $zone ? Subscriber::forZone($zone) : Subscriber::query()->whereRaw('1 = 0');
    }

    public function homeSubscribers(User $user): Builder
    {
        return $this->subscribers($user)->where('is_corporate', false);
    }

    public function homePayments(User $user): Builder
    {
        return Payment::query()->whereIn('subscriber_id', $this->homeSubscribers($user)->select('id'))
            ->where('is_credit', false);
    }

    public function corporateInvoices(User $user): Builder
    {
        return CorporateInvoice::query()->whereIn('subscriber_id', $this->subscribers($user)->select('id'));
    }

    public function corporatePayments(User $user): Builder
    {
        return app(AccountingService::class)->corporatePayments()->approved()
            ->whereIn('corporate_invoice_id', $this->corporateInvoices($user)->select('id'));
    }

    public function corporatePaidWithoutDatedReceipts(User $user): float
    {
        $paidInvoices = $this->corporateInvoices($user)->where('paid_amount', '>', 0)
            ->select('paid_amount')
            ->withSum(['receipts as receipted_amount' => fn (Builder $receipts) => $receipts->approved()->whereNotNull('date')], 'amount');

        return (float) DB::query()->fromSub($paidInvoices, 'paid_invoices')
            ->selectRaw('SUM(CASE WHEN paid_amount > COALESCE(receipted_amount, 0) THEN paid_amount - COALESCE(receipted_amount, 0) ELSE 0 END) AS amount')
            ->value('amount');
    }

    public function tickets(User $user): Builder
    {
        $staff = User::visibleTo($user)->select('id');

        return Ticket::query()->where(fn (Builder $tickets) => $tickets
            ->whereIn('subscriber_id', $this->subscribers($user)->select('id'))
            ->orWhere(fn (Builder $unlinked) => $unlinked->whereNull('subscriber_id')
                ->where(fn (Builder $users) => $users->whereIn('opened_by', clone $staff)
                    ->orWhere(fn (Builder $assigned) => $assigned->whereNull('opened_by')
                        ->whereIn('assigned_to', $staff)))));
    }

    public function smsLogs(User $user): Builder
    {
        return SmsLog::query()->when(! $user->isMainPop(), fn (Builder $logs) => $logs
            ->whereIn('subscriber_id', $this->subscribers($user)->select('id')));
    }

    public function settlements(User $user): Builder
    {
        return $user->isMainPop()
            ? ZonePayment::where(fn (Builder $payments) => $payments->whereNull('cash_bank_account_id')
                ->orWhereHas('bankAccount', fn (Builder $account) => $account->mainPanel()))
            : ZonePayment::where('zone_id', $user->operatorZone()?->id);
    }

    public function unauthorizedCustomers(User $user): Builder
    {
        return UnauthorizedCustomer::unauthorized()
            ->whereHas('router', fn (Builder $router) => $router->where('is_active', true))
            ->when(! $user->isMainPop(), fn (Builder $customers) => $customers->whereRaw('1 = 0'));
    }
}
