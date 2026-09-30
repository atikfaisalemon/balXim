<?php

namespace App\Services;

use App\Models\AccountHead;
use App\Models\CashBankAccount;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\User;
use App\Models\Voucher;
use App\Models\ZonePayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AccountingService
{
    /**
     * Create a double-entry balanced voucher and corresponding ledger entries.
     */
    public function createVoucher(array $data): Voucher
    {
        return DB::transaction(function () use ($data) {
            $amount = (float) $data['amount'];
            $date = $data['date'] ?? now();
            $voucherType = $data['voucher_type'] ?? 'journal';
            $category = $data['category'] ?? 'internal';
            $fromAccountId = $data['from_account_id'] ?? null;
            $toAccountId = $data['to_account_id'] ?? null;
            $accountHeadId = $data['account_head_id'] ?? null;
            $createdById = $data['created_by'] ?? auth()->id();
            $description = $data['description'] ?? null;
            $popId = $data['pop_id'] ?? null;
            $subscriberId = $data['subscriber_id'] ?? null;
            $zoneId = $data['zone_id'] ?? null;

            $voucher = Voucher::create([
                'voucher_no' => $data['voucher_no'] ?? null,
                'voucher_type' => $voucherType,
                'date' => $date,
                'amount' => $amount,
                'from_account_id' => $fromAccountId,
                'to_account_id' => $toAccountId,
                'account_head_id' => $accountHeadId,
                'created_by' => $createdById,
                'status' => $data['status'] ?? 'raw',
                'category' => $category,
                'description' => $description,
                'pop_id' => $popId,
                'subscriber_id' => $subscriberId,
                'zone_id' => $zoneId,
            ]);

            $entryBy = User::find($createdById)?->name ?? 'System';

            // 1. If From Cash/Bank Account is specified: Credit that account (money leaves)
            if ($fromAccountId) {
                $fromAcc = CashBankAccount::find($fromAccountId);
                if ($fromAcc) {
                    $fromAcc->withdraw($amount);
                    LedgerEntry::create([
                        'voucher_id' => $voucher->id,
                        'account_head_id' => $fromAcc->account_head_id,
                        'cash_bank_account_id' => $fromAcc->id,
                        'user_id' => $fromAcc->user_id,
                        'subscriber_id' => $subscriberId,
                        'zone_id' => $zoneId,
                        'date' => $date,
                        'debit' => 0,
                        'credit' => $amount,
                        'balance' => $fromAcc->current_balance,
                        'description' => $description ?: "Voucher {$voucher->voucher_no} (Credit)",
                        'entry_by' => $entryBy,
                        'pop_id' => $popId ?: $fromAcc->pop_id,
                    ]);
                }
            }

            // 2. If To Cash/Bank Account is specified: Debit that account (money enters)
            if ($toAccountId) {
                $toAcc = CashBankAccount::find($toAccountId);
                if ($toAcc) {
                    $toAcc->deposit($amount);
                    LedgerEntry::create([
                        'voucher_id' => $voucher->id,
                        'account_head_id' => $toAcc->account_head_id,
                        'cash_bank_account_id' => $toAcc->id,
                        'user_id' => $toAcc->user_id,
                        'subscriber_id' => $subscriberId,
                        'zone_id' => $zoneId,
                        'date' => $date,
                        'debit' => $amount,
                        'credit' => 0,
                        'balance' => $toAcc->current_balance,
                        'description' => $description ?: "Voucher {$voucher->voucher_no} (Debit)",
                        'entry_by' => $entryBy,
                        'pop_id' => $popId ?: $toAcc->pop_id,
                    ]);
                }
            }

            // 3. If an Account Head is specified without opposing cash account, create the corresponding balancing entry
            if ($accountHeadId) {
                $head = AccountHead::find($accountHeadId);
                if ($head) {
                    // If money went OUT from a cash account, this head is DEBITED (e.g. Expense)
                    // If money came IN to a cash account, this head is CREDITED (e.g. Income)
                    $isDebit = ! empty($fromAccountId);
                    $headDebit = $isDebit ? $amount : 0;
                    $headCredit = $isDebit ? 0 : $amount;

                    LedgerEntry::create([
                        'voucher_id' => $voucher->id,
                        'account_head_id' => $head->id,
                        'cash_bank_account_id' => null,
                        'user_id' => null,
                        'subscriber_id' => $subscriberId,
                        'zone_id' => $zoneId,
                        'date' => $date,
                        'debit' => $headDebit,
                        'credit' => $headCredit,
                        'balance' => $head->calculateBalance(),
                        'description' => $description ?: "Voucher {$voucher->voucher_no} ({$head->name})",
                        'entry_by' => $entryBy,
                        'pop_id' => $popId,
                    ]);
                }
            }

            return $voucher;
        });
    }

    /**
     * Inter-account cash transfer (Cash Out / Transfer).
     */
    public function transferCash(
        CashBankAccount $from,
        CashBankAccount $to,
        float $amount,
        ?string $notes = null,
        ?User $by = null
    ): Voucher {
        return $this->createVoucher([
            'voucher_type' => 'contra',
            'category' => 'internal',
            'from_account_id' => $from->id,
            'to_account_id' => $to->id,
            'amount' => $amount,
            'date' => now(),
            'description' => $notes ?: "Transfer from {$from->name} to {$to->name}",
            'created_by' => $by?->id ?? auth()->id(),
            'pop_id' => $from->pop_id ?? $to->pop_id,
        ]);
    }

    /**
     * Direct cash received into a drawer (Cash IN).
     */
    public function recordCashIn(
        CashBankAccount $to,
        float $amount,
        ?AccountHead $sourceHead = null,
        ?string $notes = null,
        ?User $by = null
    ): Voucher {
        $headId = $sourceHead?->id ?? AccountHead::where('code', '4100')->value('id');

        return $this->createVoucher([
            'voucher_type' => 'receipt',
            'category' => 'inflow',
            'to_account_id' => $to->id,
            'account_head_id' => $headId,
            'amount' => $amount,
            'date' => now(),
            'description' => $notes ?: "Cash IN to {$to->name}",
            'created_by' => $by?->id ?? auth()->id(),
            'pop_id' => $to->pop_id,
        ]);
    }

    /**
     * Direct expense payout from a drawer (Expense Entry).
     */
    public function recordExpense(
        CashBankAccount $from,
        AccountHead $expenseHead,
        float $amount,
        ?string $notes = null,
        ?User $by = null
    ): Voucher {
        return $this->createVoucher([
            'voucher_type' => 'expense',
            'category' => 'expense',
            'from_account_id' => $from->id,
            'account_head_id' => $expenseHead->id,
            'amount' => $amount,
            'date' => now(),
            'description' => $notes ?: "Expense: {$expenseHead->name}",
            'created_by' => $by?->id ?? auth()->id(),
            'pop_id' => $from->pop_id,
        ]);
    }

    /**
     * Hook when a customer payment is received: deposits into operator's cash account and writes ledger entries.
     */
    public function syncPaymentCollection(Payment $payment): ?Voucher
    {
        // Don't create cash vouchers for credit / non-cash transactions or zero amount
        if ($payment->amount <= 0 || $payment->is_credit) {
            return null;
        }

        // Avoid duplicate sync if already exists
        $existing = LedgerEntry::where('payment_id', $payment->id)->first();
        if ($existing) {
            return $existing->voucher;
        }

        $createdById = $payment->collector_id ?: auth()->id();
        $entryByName = 'System';

        if ($payment->received_by) {
            if (is_numeric($payment->received_by)) {
                $createdById = (int) $payment->received_by;
                $entryByName = User::find($createdById)?->name ?? 'System';
            } else {
                $user = User::where('name', $payment->received_by)->orWhere('username', $payment->received_by)->first();
                if ($user) {
                    $createdById = $user->id;
                    $entryByName = $user->name;
                } else {
                    $entryByName = (string) $payment->received_by;
                }
            }
        }

        $operatorAccount = null;
        if ($createdById) {
            $operatorAccount = CashBankAccount::where('user_id', $createdById)->first();
        }

        if (! $operatorAccount) {
            // Fallback to primary cash account or first active cash account
            $operatorAccount = CashBankAccount::where('type', 'cash')->first();
        }

        if (! $operatorAccount) {
            return null;
        }

        $incomeHead = AccountHead::firstOrCreate(
            ['code' => '4000'],
            [
                'name' => 'Subscription Revenue',
                'type' => 'income',
                'is_system' => true,
                'is_active' => true,
            ]
        );

        $subscriber = $payment->subscriber;
        $subscriberName = $subscriber ? "{$subscriber->name} ({$subscriber->username})" : 'Customer';

        return DB::transaction(function () use ($payment, $operatorAccount, $incomeHead, $subscriberName, $subscriber, $createdById, $entryByName) {
            $voucher = Voucher::create([
                'voucher_type' => 'receipt',
                'category' => 'inflow',
                'to_account_id' => $operatorAccount->id,
                'account_head_id' => $incomeHead->id,
                'amount' => $payment->amount,
                'date' => $payment->payment_date ?: now(),
                'created_by' => $createdById,
                'status' => 'approved',
                'description' => "Customer Payment received from {$subscriberName}",
                'pop_id' => $subscriber?->pop_id,
                'subscriber_id' => $payment->subscriber_id,
            ]);

            $operatorAccount->deposit((float) $payment->amount);

            // 1. Debit Cash/Bank Account (Asset increases)
            LedgerEntry::create([
                'voucher_id' => $voucher->id,
                'account_head_id' => $operatorAccount->account_head_id,
                'cash_bank_account_id' => $operatorAccount->id,
                'user_id' => $operatorAccount->user_id,
                'subscriber_id' => $payment->subscriber_id,
                'payment_id' => $payment->id,
                'date' => $payment->payment_date ?: now(),
                'debit' => $payment->amount,
                'credit' => 0,
                'balance' => $operatorAccount->current_balance,
                'description' => "Payment from {$subscriberName}",
                'entry_by' => $entryByName,
                'pop_id' => $subscriber?->pop_id,
            ]);

            // 2. Credit Income Head (Revenue increases)
            LedgerEntry::create([
                'voucher_id' => $voucher->id,
                'account_head_id' => $incomeHead->id,
                'cash_bank_account_id' => null,
                'user_id' => null,
                'subscriber_id' => $payment->subscriber_id,
                'payment_id' => $payment->id,
                'date' => $payment->payment_date ?: now(),
                'debit' => 0,
                'credit' => $payment->amount,
                'balance' => $incomeHead->calculateBalance(),
                'description' => "Revenue: Payment from {$subscriberName}",
                'entry_by' => User::find($payment->received_by)?->name ?? 'System',
                'pop_id' => $subscriber?->pop_id,
            ]);

            return $voucher;
        });
    }

    /**
     * Hook when a Zone payment is received.
     */
    public function syncZonePaymentCollection(ZonePayment $zonePayment): ?Voucher
    {
        $existing = LedgerEntry::where('zone_payment_id', $zonePayment->id)->first();
        if ($existing) {
            return $existing->voucher;
        }

        $operatorAccount = CashBankAccount::where('type', 'cash')->first();
        if (! $operatorAccount) {
            return null;
        }

        $zoneIncomeHead = AccountHead::firstOrCreate(
            ['code' => '4200'],
            [
                'name' => 'Zone Revenue',
                'type' => 'income',
                'is_system' => true,
                'is_active' => true,
            ]
        );

        $zone = $zonePayment->zone;
        $zoneName = $zone ? "{$zone->name} (SDT: {$zone->sdt_id})" : 'Zone';

        return DB::transaction(function () use ($zonePayment, $operatorAccount, $zoneIncomeHead, $zoneName, $zone) {
            $voucher = Voucher::create([
                'voucher_type' => 'receipt',
                'category' => 'inflow',
                'to_account_id' => $operatorAccount->id,
                'account_head_id' => $zoneIncomeHead->id,
                'amount' => $zonePayment->amount,
                'date' => $zonePayment->payment_date ?: now(),
                'created_by' => auth()->id(),
                'status' => 'approved',
                'description' => "Zone Payment received from {$zoneName}",
                'pop_id' => $zone?->pop_id,
                'zone_id' => $zonePayment->zone_id,
            ]);

            $operatorAccount->deposit((float) $zonePayment->amount);

            // 1. Debit Cash/Bank
            LedgerEntry::create([
                'voucher_id' => $voucher->id,
                'account_head_id' => $operatorAccount->account_head_id,
                'cash_bank_account_id' => $operatorAccount->id,
                'user_id' => $operatorAccount->user_id,
                'zone_id' => $zonePayment->zone_id,
                'zone_payment_id' => $zonePayment->id,
                'date' => $zonePayment->payment_date ?: now(),
                'debit' => $zonePayment->amount,
                'credit' => 0,
                'balance' => $operatorAccount->current_balance,
                'description' => "Zone Payment from {$zoneName}",
                'entry_by' => 'System',
                'pop_id' => $zone?->pop_id,
            ]);

            // 2. Credit Zone Revenue
            LedgerEntry::create([
                'voucher_id' => $voucher->id,
                'account_head_id' => $zoneIncomeHead->id,
                'cash_bank_account_id' => null,
                'zone_id' => $zonePayment->zone_id,
                'zone_payment_id' => $zonePayment->id,
                'date' => $zonePayment->payment_date ?: now(),
                'debit' => 0,
                'credit' => $zonePayment->amount,
                'balance' => $zoneIncomeHead->calculateBalance(),
                'description' => "Zone Revenue from {$zoneName}",
                'entry_by' => 'System',
                'pop_id' => $zone?->pop_id,
            ]);

            return $voucher;
        });
    }

    /**
     * Compute Cash Flow report matching maXim format.
     */
    public function getCashFlow(string $fromDate, string $toDate, ?int $popId = null): array
    {
        $from = Carbon::parse($fromDate)->startOfDay();
        $to = Carbon::parse($toDate)->endOfDay();

        $accounts = CashBankAccount::query()
            ->when($popId, fn ($q) => $q->where('pop_id', $popId))
            ->get();

        $rows = [];
        $totals = [
            'ob' => 0,
            'inflow' => 0,
            'b2b_in' => 0,
            'outflow' => 0,
            'b2b_out' => 0,
            'expense' => 0,
            'cb' => 0,
        ];

        foreach ($accounts as $account) {
            // Historical transactions before $from determine Opening Balance
            $priorDebits = (float) LedgerEntry::where('cash_bank_account_id', $account->id)
                ->where('date', '<', $from)
                ->sum('debit');

            $priorCredits = (float) LedgerEntry::where('cash_bank_account_id', $account->id)
                ->where('date', '<', $from)
                ->sum('credit');

            // If account has an initial balance baseline
            $ob = $priorDebits - $priorCredits;
            if ($ob < 0 && $account->current_balance > 0 && $priorDebits == 0) {
                $ob = (float) $account->current_balance;
            }

            // Inflow: vouchers in range with category inflow
            $inflow = (float) Voucher::where('to_account_id', $account->id)
                ->where('category', 'inflow')
                ->whereBetween('date', [$from, $to])
                ->sum('amount');

            // bank2bank in: contra transfers received
            $b2bIn = (float) Voucher::where('to_account_id', $account->id)
                ->where('voucher_type', 'contra')
                ->whereBetween('date', [$from, $to])
                ->sum('amount');

            // Outflow: general payments out (excluding contra and expense)
            $outflow = (float) Voucher::where('from_account_id', $account->id)
                ->where('voucher_type', 'payment')
                ->where('category', 'outflow')
                ->whereBetween('date', [$from, $to])
                ->sum('amount');

            // bank2bank out: contra transfers sent
            $b2bOut = (float) Voucher::where('from_account_id', $account->id)
                ->where('voucher_type', 'contra')
                ->whereBetween('date', [$from, $to])
                ->sum('amount');

            // Expense: direct expenses paid
            $expense = (float) Voucher::where('from_account_id', $account->id)
                ->where(function ($q) {
                    $q->where('voucher_type', 'expense')
                        ->orWhere('category', 'expense');
                })
                ->whereBetween('date', [$from, $to])
                ->sum('amount');

            $cb = $ob + $inflow + $b2bIn - $outflow - $b2bOut - $expense;

            $rows[] = [
                'id' => $account->id,
                'name' => $account->name,
                'ob' => $ob,
                'inflow' => $inflow,
                'b2b_in' => $b2bIn,
                'outflow' => $outflow,
                'b2b_out' => $b2bOut,
                'expense' => $expense,
                'cb' => $cb,
            ];

            $totals['ob'] += $ob;
            $totals['inflow'] += $inflow;
            $totals['b2b_in'] += $b2bIn;
            $totals['outflow'] += $outflow;
            $totals['b2b_out'] += $b2bOut;
            $totals['expense'] += $expense;
            $totals['cb'] += $cb;
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
        ];
    }

    /**
     * Compute Cash Flow Detail broken down by Home Retail, Corporate, SDT/Zone.
     */
    public function getCashFlowDetail(string $fromDate, string $toDate, ?int $popId = null): array
    {
        $from = Carbon::parse($fromDate)->startOfDay();
        $to = Carbon::parse($toDate)->endOfDay();

        // 1. Home Users (subscribers without zone)
        $retailPayments = Payment::whereBetween('payment_date', [$from, $to])
            ->whereHas('subscriber', function ($q) use ($popId) {
                $q->whereNull('zone_id');
                if ($popId) {
                    $q->where('pop_id', $popId);
                }
            })->get();

        $retailCount = $retailPayments->count();
        $retailUserCount = $retailPayments->unique('subscriber_id')->count();
        $retailTotal = (float) $retailPayments->sum('amount');

        // 2. Corporate Users (subscribers marked as corporate if field exists or zone-based)
        $corporatePayments = Payment::whereBetween('payment_date', [$from, $to])
            ->whereHas('subscriber', function ($q) use ($popId) {
                $q->whereNotNull('zone_id');
                if ($popId) {
                    $q->where('pop_id', $popId);
                }
            })->get();

        $corporateCount = $corporatePayments->count();
        $corporateTotal = (float) $corporatePayments->sum('amount');

        // 3. SDT / Zone Direct Payments
        $zonePaymentsQuery = ZonePayment::whereBetween('payment_date', [$from, $to]);
        if ($popId) {
            $zonePaymentsQuery->whereHas('zone', fn ($q) => $q->where('pop_id', $popId));
        }
        $zonePayments = $zonePaymentsQuery->get();
        $zoneCount = $zonePayments->count();
        $zoneTotal = (float) $zonePayments->sum('amount');

        // Summary totals
        $cf = $this->getCashFlow($fromDate, $toDate, $popId);

        return [
            'home_user' => [
                'action_type' => 'Cash Receive',
                'trnx_count' => $retailCount,
                'user_count' => $retailUserCount,
                'bill_amount' => 0.0,
                'received_amount' => $retailTotal,
            ],
            'corporate_user' => [
                'action_type' => 'Cash Receive',
                'trnx_count' => $corporateCount,
                'received_amount' => $corporateTotal,
            ],
            'zone' => [
                'action_type' => 'Cash Receive',
                'trnx_count' => $zoneCount,
                'bill_amount' => $zoneTotal,
            ],
            'summary' => [
                'ob' => $cf['totals']['ob'],
                'inflow' => $cf['totals']['inflow'],
                'outflow' => $cf['totals']['outflow'],
                'internal' => $cf['totals']['b2b_in'],
                'expense' => $cf['totals']['expense'],
                'cb' => $cf['totals']['cb'],
            ],
        ];
    }

    /**
     * Compute Balance Sheet (Assets, Liabilities, Equity, Profit/Loss).
     */
    public function getBalanceSheet(string $startDate, string $endDate, ?int $popId = null): array
    {
        $d1 = Carbon::parse($startDate)->endOfDay();
        $d2 = Carbon::parse($endDate)->endOfDay();

        // Assets
        $assetHeads = AccountHead::where('type', 'asset')->where('is_active', true)->get();
        $currentAssetD1 = 0;
        $currentAssetD2 = 0;

        foreach ($assetHeads as $head) {
            $b1 = (float) $head->calculateBalance(null, $d1->toDateTimeString());
            $b2 = (float) $head->calculateBalance(null, $d2->toDateTimeString());
            $currentAssetD1 += $b1;
            $currentAssetD2 += $b2;
        }

        // Add cash and bank accounts balances
        $cashAccounts = CashBankAccount::where('is_active', true)->get();
        foreach ($cashAccounts as $acc) {
            $cb1 = (float) LedgerEntry::where('cash_bank_account_id', $acc->id)
                ->where('date', '<=', $d1)
                ->selectRaw('SUM(debit) - SUM(credit) as bal')
                ->value('bal') ?: (float) $acc->current_balance;

            $cb2 = (float) LedgerEntry::where('cash_bank_account_id', $acc->id)
                ->where('date', '<=', $d2)
                ->selectRaw('SUM(debit) - SUM(credit) as bal')
                ->value('bal') ?: (float) $acc->current_balance;

            $currentAssetD1 += $cb1;
            $currentAssetD2 += $cb2;
        }

        // Liabilities
        $liabilityHeads = AccountHead::where('type', 'liability')->where('is_active', true)->get();
        $liabilityD1 = 0;
        $liabilityD2 = 0;
        foreach ($liabilityHeads as $head) {
            $liabilityD1 += (float) $head->calculateBalance(null, $d1->toDateTimeString());
            $liabilityD2 += (float) $head->calculateBalance(null, $d2->toDateTimeString());
        }

        // Equity
        $equityHeads = AccountHead::where('type', 'equity')->where('is_active', true)->get();
        $equityD1 = 0;
        $equityD2 = 0;
        foreach ($equityHeads as $head) {
            $equityD1 += (float) $head->calculateBalance(null, $d1->toDateTimeString());
            $equityD2 += (float) $head->calculateBalance(null, $d2->toDateTimeString());
        }

        // Profit / Loss up to dates
        $pnl1 = $this->getIncomeStatement('2000-01-01', $d1->toDateString(), $popId)['net_profit'];
        $pnl2 = $this->getIncomeStatement('2000-01-01', $d2->toDateString(), $popId)['net_profit'];

        return [
            'date1' => $d1->format('M d, y'),
            'date2' => $d2->format('M d, y'),
            'assets' => [
                'name' => 'Current Asset',
                'd1' => $currentAssetD1,
                'd2' => $currentAssetD2,
                'change' => $currentAssetD2 - $currentAssetD1,
            ],
            'liabilities' => [
                'name' => 'Current Liability',
                'd1' => $liabilityD1,
                'd2' => $liabilityD2,
                'change' => $liabilityD2 - $liabilityD1,
            ],
            'equity' => [
                'name' => 'Equity',
                'd1' => $equityD1,
                'd2' => $equityD2,
                'change' => $equityD2 - $equityD1,
            ],
            'pnl' => [
                'name' => 'Profit/ Loss',
                'd1' => $pnl1,
                'd2' => $pnl2,
                'change' => $pnl2 - $pnl1,
            ],
        ];
    }

    /**
     * Compute Income Statement (Revenue - COGS = Gross Profit - Expenses = Net Profit).
     */
    public function getIncomeStatement(string $fromDate, string $toDate, ?int $popId = null): array
    {
        $from = Carbon::parse($fromDate)->startOfDay();
        $to = Carbon::parse($toDate)->endOfDay();

        // 1. Revenue
        $revenue = (float) LedgerEntry::whereHas('accountHead', fn ($q) => $q->where('type', 'income'))
            ->whereBetween('date', [$from, $to])
            ->selectRaw('SUM(credit) - SUM(debit) as rev')
            ->value('rev') ?: 0;

        // Also add payments received directly if not yet in ledger
        $directPayments = (float) Payment::whereBetween('payment_date', [$from, $to])
            ->whereDoesntHave('subscriber', fn ($q) => $q->whereNotNull('zone_id'))
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('ledger_entries')
                    ->whereColumn('ledger_entries.payment_id', 'payments.id');
            })
            ->sum('amount');

        $directZonePayments = (float) ZonePayment::whereBetween('payment_date', [$from, $to])
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('ledger_entries')
                    ->whereColumn('ledger_entries.zone_payment_id', 'zone_payments.id');
            })
            ->sum('amount');

        $totalRevenue = $revenue + $directPayments + $directZonePayments;

        // 2. COGS
        $cogs = (float) LedgerEntry::whereHas('accountHead', fn ($q) => $q->where('type', 'cogs'))
            ->whereBetween('date', [$from, $to])
            ->selectRaw('SUM(debit) - SUM(credit) as cogs_amt')
            ->value('cogs_amt') ?: 0;

        $grossProfit = $totalRevenue - $cogs;

        // 3. Expenses
        $operatingExpense = (float) LedgerEntry::whereHas('accountHead', fn ($q) => $q->where('type', 'expense'))
            ->whereBetween('date', [$from, $to])
            ->selectRaw('SUM(debit) - SUM(credit) as exp_amt')
            ->value('exp_amt') ?: 0;

        $directVoucherExpenses = (float) Voucher::where('voucher_type', 'expense')
            ->whereBetween('date', [$from, $to])
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('ledger_entries')
                    ->whereColumn('ledger_entries.voucher_id', 'vouchers.id')
                    ->whereNotNull('account_head_id');
            })
            ->sum('amount');

        $totalOperatingExpense = $operatingExpense + $directVoucherExpenses;

        $overhead = 0.0;
        $interestExpense = 0.0;
        $nonOperatingExpense = 0.0;
        $totalExpense = $totalOperatingExpense + $overhead + $interestExpense + $nonOperatingExpense;

        $netProfit = $grossProfit - $totalExpense;

        return [
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'revenue' => $totalRevenue,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'operating_expense' => $totalOperatingExpense,
            'overhead' => $overhead,
            'interest_expense' => $interestExpense,
            'non_operating_expense' => $nonOperatingExpense,
            'total_expense' => $totalExpense,
            'net_profit' => $netProfit,
        ];
    }
}
