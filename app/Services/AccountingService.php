<?php

namespace App\Services;

use App\Models\AccountHead;
use App\Models\CashBankAccount;
use App\Models\CorporateInvoice;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\User;
use App\Models\Voucher;
use App\Models\ZonePayment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingService
{
    public function getCashAccountLedger(
        CashBankAccount $account,
        Carbon $from,
        Carbon $to,
        string $voucherType = 'all',
        string $counterAccount = 'all',
    ): array {
        $ledger = $account->ledgerEntries()->getQuery();
        $net = 'COALESCE(SUM(debit - credit), 0) AS net';
        $opening = (float) $account->current_balance
            - (float) (clone $ledger)->selectRaw($net)->value('net')
            + (float) (clone $ledger)->where('date', '<', $from)->selectRaw($net)->value('net');

        $entries = $ledger->with('voucher')
            ->whereBetween('date', [$from, $to])
            ->when($voucherType !== 'all', fn (Builder $entries) => $entries->whereHas(
                'voucher', fn (Builder $vouchers) => $vouchers->where('voucher_type', $voucherType),
            ))
            ->when($counterAccount !== 'all', fn (Builder $entries) => $entries->whereHas(
                'voucher', fn (Builder $vouchers) => $counterAccount === 'cash'
                    ? $vouchers->whereNotNull('from_account_id')->whereNotNull('to_account_id')
                    : $vouchers->where('account_head_id', (int) substr($counterAccount, 5)),
            ))
            ->orderBy('date')->orderBy('id')->get();

        $balance = $opening;
        $totalDebit = $totalCredit = 0.0;
        $rows = [];
        foreach ($entries as $entry) {
            $debit = (float) $entry->debit;
            $credit = (float) $entry->credit;
            $totalDebit += $debit;
            $totalCredit += $credit;
            $balance += $debit - $credit;
            $rows[] = [
                'voucher_no' => $entry->voucher?->voucher_no ?? "TRX-{$entry->id}",
                'date' => $entry->date?->format('Y-m-d H:i') ?? '',
                'entry_by' => $entry->entry_by ?: 'System',
                'description' => $entry->description ?: $entry->voucher?->description,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => round($balance, 2),
            ];
        }

        return [
            'account_name' => $account->name,
            'opening_balance' => round($opening, 2),
            'entries' => $rows,
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
            'closing_balance' => round($balance, 2),
        ];
    }

    /**
     * Create a double-entry balanced voucher and corresponding ledger entries.
     */
    public function createVoucher(array $data, bool $updateCashBalances = true): Voucher
    {
        return DB::transaction(function () use ($data, $updateCashBalances) {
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

            $accounts = CashBankAccount::query()->whereKey(array_values(array_filter([$fromAccountId, $toAccountId])))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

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
                'corporate_invoice_id' => $data['corporate_invoice_id'] ?? null,
                'zone_id' => $zoneId,
            ]);

            $entryBy = User::find($createdById)?->name ?? 'System';

            // 1. If From Cash/Bank Account is specified: Credit that account (money leaves)
            if ($fromAccountId) {
                $fromAcc = $accounts->get($fromAccountId);
                if ($fromAcc) {
                    if ($updateCashBalances) {
                        $fromAcc->withdraw($amount);
                    }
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
                $toAcc = $accounts->get($toAccountId);
                if ($toAcc) {
                    if ($updateCashBalances) {
                        $toAcc->deposit($amount);
                    }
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
        ?User $by = null,
        ?string $date = null
    ): Voucher {
        return $this->createVoucher([
            'voucher_type' => 'expense',
            'category' => 'expense',
            'from_account_id' => $from->id,
            'account_head_id' => $expenseHead->id,
            'amount' => $amount,
            'date' => $date ?? now(),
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

        $actor = auth()->user();
        $isZoneCollection = $actor && ! $actor->isMainPop();
        $isMappedMainCollector = $actor?->isMainPop() && ! $actor->canManageMainBankMappings();
        $createdById = $payment->collector_id ?: $actor?->id;
        $entryByName = 'System';

        if ($isZoneCollection) {
            if ($payment->collector_id && $payment->collector_id !== $actor->id) {
                throw ValidationException::withMessages(['collector_id' => 'Use your POP cash account to receive payments.']);
            }

            $createdById = $actor->id;
            $entryByName = $actor->name;
        } elseif ($isMappedMainCollector) {
            if ($payment->collector_id && $payment->collector_id !== $actor->id) {
                throw ValidationException::withMessages(['collector_id' => 'Use your assigned Cash/Bank account to receive payments.']);
            }

            $createdById = $actor->id;
            $entryByName = $actor->name;
        } elseif ($payment->collector_id || $payment->received_by) {
            $collectors = $actor?->isMainPop() ? User::mainPanel() : User::query();
            if ($payment->collector_id || is_numeric($payment->received_by)) {
                $collector = $collectors->find($payment->collector_id ?: (int) $payment->received_by);
                if ($payment->collector_id && $actor?->isMainPop() && ! $collector) {
                    throw ValidationException::withMessages(['collector_id' => 'Select a main-panel collector.']);
                }
            } else {
                $collector = $collectors->where(fn (Builder $users) => $users->where('name', $payment->received_by)
                    ->orWhere('username', $payment->received_by))->first();
            }

            $createdById = $collector?->id ?? $createdById;
            $entryByName = $collector?->name ?? ($payment->received_by ?: 'System');
        }

        $subscriber = $payment->subscriber;
        $zone = $actor?->isMainPop() ? null : $subscriber?->billingZone();
        $accounts = CashBankAccount::active()->where('type', 'cash');
        if ($actor?->isMainPop()) {
            $accounts->mainPanel();
        } elseif ($zone) {
            $accounts->whereIn('pop_id', $zone->customerPops()->select('id'));
        } elseif ($subscriber?->pop_id && ! $subscriber->pop?->isMain()) {
            $accounts->where('pop_id', $subscriber->pop_id);
        } else {
            $accounts->mainPanel();
        }

        $collector = ! $isZoneCollection && $createdById ? User::find($createdById) : null;
        $mainCollector = $collector?->isMainPop() ? $collector : null;
        $operatorAccount = $isZoneCollection || $mainCollector ? null : ($collector
            ? (clone $accounts)->availableTo($collector, 'can_deposit')
                ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [$collector->id])->orderBy('id')->first()
            : $accounts->orderBy('id')->first());

        if (! $isZoneCollection && ! $mainCollector && ! $operatorAccount) {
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

        $subscriberName = $subscriber ? "{$subscriber->name} ({$subscriber->username})" : 'Customer';

        return DB::transaction(function () use ($payment, $operatorAccount, $incomeHead, $subscriberName, $subscriber, $zone, $actor, $isZoneCollection, $createdById, $entryByName, $mainCollector) {
            if ($payment->targetCashBankAccountId && $actor) {
                $operatorAccount = CashBankAccount::active()
                    ->availableTo($actor, 'can_deposit')
                    ->lockForUpdate()
                    ->find($payment->targetCashBankAccountId);
                if (! $operatorAccount) {
                    throw ValidationException::withMessages(['amount' => 'Selected Cash/Bank account is not available for your panel.']);
                }
            } elseif ($isZoneCollection) {
                $operatorAccount = null;
                if ($zone && $actor->operatorZone()?->id === $zone->id) {
                    $ledgerId = $zone->getSetting('bkash_ledger_id');
                    if ($payment->payment_method === 'bkash' && $zone->getSetting('bkash_type') === 'YES' && $ledgerId) {
                        $operatorAccount = CashBankAccount::active()->availableTo($actor, 'can_deposit')
                            ->where('type', 'mobile_banking')->lockForUpdate()->find($ledgerId);
                        if (! $operatorAccount) {
                            throw ValidationException::withMessages(['amount' => 'The configured bKash ledger is unavailable for this collector.']);
                        }
                    } else {
                        $operatorAccount = CashBankAccount::zoneCollectionAccount($actor, lock: true);
                    }
                }

                if (! $operatorAccount) {
                    throw ValidationException::withMessages(['amount' => 'No POP cash account is available for this collection.']);
                }
            } elseif ($mainCollector) {
                $operatorAccount = CashBankAccount::mainCollectionAccount($mainCollector, lock: true);
                if (! $operatorAccount) {
                    if ($mainCollector->canManageMainBankMappings()) {
                        return null;
                    }

                    throw ValidationException::withMessages(['amount' => 'No assigned Cash/Bank account can receive this payment.']);
                }
            } else {
                $operatorAccount = CashBankAccount::query()->lockForUpdate()->findOrFail($operatorAccount->id);
            }
            $existing = LedgerEntry::where('payment_id', $payment->id)->first();
            if ($existing) {
                return $existing->voucher;
            }

            if ($payment->payment_method === 'cash' && $operatorAccount->cash_limit > 0
                && round((float) $operatorAccount->current_balance + (float) $payment->amount, 2) > (float) $operatorAccount->cash_limit) {
                throw ValidationException::withMessages(['amount' => "{$operatorAccount->name} has reached its cash collection limit."]);
            }

            if ($isZoneCollection) {
                $payment->updateQuietly(['received_by' => $operatorAccount->name, 'collector_id' => $actor->id]);
            } elseif ($mainCollector && ! $mainCollector->canManageMainBankMappings()) {
                $payment->updateQuietly(['received_by' => $mainCollector->name, 'collector_id' => $mainCollector->id]);
            }

            $collectionPopId = $operatorAccount->pop_id ?? ($actor?->isMainPop() ? $actor->pop_id : $subscriber?->pop_id);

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
                'pop_id' => $collectionPopId,
                'zone_id' => $zone?->id,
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
                'pop_id' => $collectionPopId,
                'zone_id' => $zone?->id,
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
                'entry_by' => $entryByName,
                'pop_id' => $collectionPopId,
                'zone_id' => $zone?->id,
            ]);

            return $voucher;
        });
    }

    /**
     * Hook when a Zone payment is received.
     */
    public function syncZonePaymentCollection(ZonePayment $zonePayment, bool $updateCashBalance = true): ?Voucher
    {
        return DB::transaction(function () use ($zonePayment, $updateCashBalance): ?Voucher {
            $payment = ZonePayment::query()->lockForUpdate()->findOrFail($zonePayment->id);
            $existing = LedgerEntry::where('zone_payment_id', $payment->id)->first();
            if ($existing) {
                return $existing->voucher;
            }

            $actor = auth()->user();
            $accounts = CashBankAccount::active()->mainPanel();
            if ($actor?->isMainPop()) {
                $accounts->availableTo($actor, 'can_deposit');
            }

            if ($payment->cash_bank_account_id) {
                $account = $accounts->lockForUpdate()->find($payment->cash_bank_account_id);
                if (! $account) {
                    throw ValidationException::withMessages(['cash_bank_account_id' => 'Select an active main-panel receiving account.']);
                }
            } else {
                $preferredType = match ($payment->payment_method) {
                    'cash' => 'cash',
                    'cheque', 'bank_transfer' => 'bank',
                    default => 'mobile_banking',
                };
                $account = (clone $accounts)->where('type', $preferredType)->orderBy('id')->lockForUpdate()->first()
                    ?? (clone $accounts)->where('type', 'cash')->orderBy('id')->lockForUpdate()->first()
                    ?? $accounts->orderBy('id')->lockForUpdate()->first();
            }

            if (! $account) {
                if ($actor?->isMainPop() && ! $actor->canManageMainBankMappings()) {
                    throw ValidationException::withMessages(['cash_bank_account_id' => 'No assigned Cash/Bank account can receive this settlement.']);
                }

                $mainPopId = Pop::where('is_main', true)->lockForUpdate()->value('id');
                $account = CashBankAccount::firstOrCreate(
                    ['name' => 'Main Cash Drawer', 'type' => 'cash', 'pop_id' => $mainPopId, 'is_active' => true],
                    ['current_balance' => 0],
                );
            }

            $incomeHead = AccountHead::firstOrCreate(
                ['code' => '4200'],
                ['name' => 'Zone Revenue', 'type' => 'income', 'is_system' => true, 'is_active' => true],
            );

            $payment->updateQuietly(['cash_bank_account_id' => $account->id]);
            $voucher = $this->createVoucher([
                'voucher_type' => 'receipt',
                'category' => 'inflow',
                'to_account_id' => $account->id,
                'account_head_id' => $incomeHead->id,
                'amount' => $payment->amount,
                'date' => $payment->payment_date,
                'status' => 'approved',
                'description' => "Zone Payment from {$payment->zone->name}",
                'pop_id' => $account->pop_id ?? Pop::where('is_main', true)->value('id'),
                'zone_id' => $payment->zone_id,
            ], $updateCashBalance);

            $voucher->ledgerEntries()->update(['zone_payment_id' => $payment->id]);

            return $voucher;
        });
    }

    public function reverseZonePaymentCollection(ZonePayment $payment): void
    {
        $entries = LedgerEntry::query()->where('zone_payment_id', $payment->id)->get();

        foreach ($entries->whereNotNull('cash_bank_account_id') as $entry) {
            $account = CashBankAccount::query()->lockForUpdate()->find($entry->cash_bank_account_id);
            $account?->withdraw((float) $entry->debit - (float) $entry->credit);
        }

        Voucher::whereKey($entries->pluck('voucher_id')->filter()->unique()->all())->delete();
    }

    public function recordCorporatePayment(CorporateInvoice $invoice, int $accountId, float $amount, User $user): Voucher
    {
        abort_unless($user->isMainPop() || $user->hasActionPermission('corp_edit_payment'), 403);

        return DB::transaction(function () use ($invoice, $accountId, $amount, $user): Voucher {
            $locked = CorporateInvoice::query()
                ->whereHas('subscriber', fn ($subscriber) => $subscriber->visibleTo($user))
                ->lockForUpdate()->findOrFail($invoice->id);

            if ($amount < 0.01 || $amount > (float) $locked->due_amount || round($amount, 2) !== $amount) {
                throw ValidationException::withMessages(['payment_amount' => 'Enter a valid amount up to the remaining invoice balance.']);
            }

            $account = CashBankAccount::active()->availableTo($user, 'can_deposit')->find($accountId);
            if (! $account) {
                throw ValidationException::withMessages(['cash_bank_account_id' => 'Select a receiving account you can post to.']);
            }

            $incomeHead = AccountHead::firstOrCreate(
                ['code' => '4100'],
                ['name' => 'Corporate Internet Revenue', 'type' => 'income', 'is_system' => true, 'is_active' => true],
            );
            $voucher = $this->createVoucher([
                'voucher_type' => 'receipt',
                'category' => 'inflow',
                'to_account_id' => $account->id,
                'account_head_id' => $incomeHead->id,
                'amount' => $amount,
                'status' => 'approved',
                'description' => "Corporate payment for {$locked->invoice_number}",
                'created_by' => $user->id,
                'subscriber_id' => $locked->subscriber_id,
                'corporate_invoice_id' => $locked->id,
                'zone_id' => $locked->subscriber->billingZone()?->id,
                'pop_id' => $account->pop_id ?? $locked->subscriber->pop_id,
            ]);

            $paid = round((float) $locked->paid_amount + $amount, 2);
            $due = max(0.0, round((float) $locked->total_amount - $paid, 2));
            $locked->update(['paid_amount' => $paid, 'due_amount' => $due, 'status' => $due > 0 ? 'partial' : 'paid']);

            return $voucher;
        }, 3);
    }

    public function corporatePayments(): Builder
    {
        return Voucher::query()->where('voucher_type', 'receipt')->whereNotNull('corporate_invoice_id');
    }

    /**
     * Compute Cash Flow report matching maXim format.
     */
    public function getCashFlow(string $fromDate, string $toDate, ?int $popId = null, bool $mainPanelOnly = false, ?User $viewer = null): array
    {
        $from = Carbon::parse($fromDate)->startOfDay();
        $to = Carbon::parse($toDate)->endOfDay();

        $accounts = CashBankAccount::query()
            ->when($mainPanelOnly, fn ($query) => $query->mainPanel())
            ->when($viewer, fn ($query) => $query->availableTo($viewer))
            ->when($popId, fn ($q) => $q->where('pop_id', $popId))
            ->get();

        $movement = LedgerEntry::query()
            ->join('vouchers', 'vouchers.id', '=', 'ledger_entries.voucher_id')
            ->whereIn('ledger_entries.cash_bank_account_id', $accounts->modelKeys())
            ->select('ledger_entries.cash_bank_account_id')
            ->selectRaw('SUM(ledger_entries.debit - ledger_entries.credit) AS net')
            ->selectRaw('SUM(CASE WHEN ledger_entries.date < ? THEN ledger_entries.debit - ledger_entries.credit ELSE 0 END) AS prior_net', [$from])
            ->selectRaw("SUM(CASE WHEN ledger_entries.date BETWEEN ? AND ? AND vouchers.voucher_type = 'contra' THEN ledger_entries.debit ELSE 0 END) AS b2b_in", [$from, $to])
            ->selectRaw("SUM(CASE WHEN ledger_entries.date BETWEEN ? AND ? AND vouchers.voucher_type = 'contra' THEN ledger_entries.credit ELSE 0 END) AS b2b_out", [$from, $to])
            ->selectRaw("SUM(CASE WHEN ledger_entries.date BETWEEN ? AND ? AND vouchers.voucher_type <> 'contra' THEN ledger_entries.debit ELSE 0 END) AS inflow", [$from, $to])
            ->selectRaw("SUM(CASE WHEN ledger_entries.date BETWEEN ? AND ? AND vouchers.voucher_type <> 'contra' AND (vouchers.voucher_type = 'expense' OR vouchers.category = 'expense') THEN ledger_entries.credit ELSE 0 END) AS expense", [$from, $to])
            ->selectRaw("SUM(CASE WHEN ledger_entries.date BETWEEN ? AND ? AND vouchers.voucher_type NOT IN ('contra', 'expense') AND vouchers.category <> 'expense' THEN ledger_entries.credit ELSE 0 END) AS outflow", [$from, $to])
            ->groupBy('ledger_entries.cash_bank_account_id')
            ->toBase()->get()->keyBy('cash_bank_account_id');

        $rows = [];
        $totals = array_fill_keys(['ob', 'inflow', 'b2b_in', 'outflow', 'b2b_out', 'expense', 'cb'], 0);

        foreach ($accounts as $account) {
            $posted = $movement->get($account->id);
            $ob = round((float) $account->current_balance - (float) ($posted->net ?? 0) + (float) ($posted->prior_net ?? 0), 2);
            $inflow = (float) ($posted->inflow ?? 0);
            $b2bIn = (float) ($posted->b2b_in ?? 0);
            $outflow = (float) ($posted->outflow ?? 0);
            $b2bOut = (float) ($posted->b2b_out ?? 0);
            $expense = (float) ($posted->expense ?? 0);
            $cb = round($ob + $inflow + $b2bIn - $outflow - $b2bOut - $expense, 2);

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

        $customerPayments = Payment::whereBetween('payment_date', [$from, $to])
            ->where('is_credit', false)->where('amount', '>', 0)
            ->whereHas('subscriber', fn ($subscriber) => $subscriber
                ->when($popId !== null, fn ($query) => $query->where('pop_id', $popId)));

        $homePayments = (clone $customerPayments)->whereHas('subscriber', fn ($subscriber) => $subscriber
            ->where('is_corporate', false)->whereNull('zone_id')
            ->where(fn ($customer) => $customer->whereNull('pop_id')->orWhereHas('pop', fn ($pop) => $pop->where('is_main', true))));
        $resellerPayments = (clone $customerPayments)->whereHas('subscriber', fn ($subscriber) => $subscriber
            ->where('is_corporate', false)
            ->where(fn ($customer) => $customer->whereNotNull('zone_id')->orWhereHas('pop', fn ($pop) => $pop->where('is_main', false))));
        $corporatePayments = $this->corporatePayments()->whereBetween('date', [$from, $to])
            ->when($popId !== null, fn ($query) => $query->where('pop_id', $popId));
        $corporateSubscriptionPayments = (clone $customerPayments)
            ->whereHas('subscriber', fn ($subscriber) => $subscriber->where('is_corporate', true));

        // 3. SDT / Zone Direct Payments
        $zonePaymentsQuery = ZonePayment::whereBetween('payment_date', [$from, $to]);
        if ($popId) {
            $zonePaymentsQuery->whereHas('zone', fn ($q) => $q->where('pop_id', $popId));
        }

        // Summary totals
        $cf = $this->getCashFlow($fromDate, $toDate, $popId);

        return [
            'home_user' => [
                'action_type' => 'Cash Receive',
                'trnx_count' => $homePayments->count(),
                'user_count' => $homePayments->distinct()->count('subscriber_id'),
                'bill_amount' => 0.0,
                'received_amount' => (float) $homePayments->sum('amount'),
            ],
            'corporate_user' => [
                'action_type' => 'Cash Receive',
                'trnx_count' => $corporatePayments->count() + $corporateSubscriptionPayments->count(),
                'received_amount' => (float) $corporatePayments->sum('amount') + (float) $corporateSubscriptionPayments->sum('amount'),
            ],
            'zone' => [
                'action_type' => 'Cash Receive',
                'trnx_count' => $zonePaymentsQuery->count(),
                'bill_amount' => (float) $zonePaymentsQuery->sum('amount'),
                'customer_payment_count' => $resellerPayments->count(),
                'customer_payment_amount' => (float) $resellerPayments->sum('amount'),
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

        $balances = LedgerEntry::query()
            ->join('account_heads', 'account_heads.id', '=', 'ledger_entries.account_head_id')
            ->whereIn('account_heads.type', ['asset', 'liability', 'equity'])
            ->where('account_heads.is_active', true)
            ->whereNull('ledger_entries.cash_bank_account_id')
            ->when($popId !== null, fn (Builder $query) => $query->where('ledger_entries.pop_id', $popId))
            ->select('account_heads.type')
            ->selectRaw('SUM(CASE WHEN ledger_entries.date <= ? THEN ledger_entries.debit - ledger_entries.credit ELSE 0 END) AS first_balance', [$d1])
            ->selectRaw('SUM(CASE WHEN ledger_entries.date <= ? THEN ledger_entries.debit - ledger_entries.credit ELSE 0 END) AS second_balance', [$d2])
            ->groupBy('account_heads.type')->toBase()->get()->keyBy('type');

        $asset = $balances->get('asset');
        $liability = $balances->get('liability');
        $equity = $balances->get('equity');
        $firstDay = $d1->toDateString();
        $secondDay = $d2->toDateString();
        $currentAssetD1 = (float) ($asset->first_balance ?? 0) + $this->getCashFlow($firstDay, $firstDay, $popId)['totals']['cb'];
        $currentAssetD2 = (float) ($asset->second_balance ?? 0) + $this->getCashFlow($secondDay, $secondDay, $popId)['totals']['cb'];
        $liabilityD1 = -(float) ($liability->first_balance ?? 0);
        $liabilityD2 = -(float) ($liability->second_balance ?? 0);
        $equityD1 = -(float) ($equity->first_balance ?? 0);
        $equityD2 = -(float) ($equity->second_balance ?? 0);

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

        $ledger = LedgerEntry::whereBetween('date', [$from, $to])
            ->when($popId !== null, fn (Builder $query) => $query->where('pop_id', $popId));

        // 1. Revenue
        $revenue = (float) (clone $ledger)->whereHas('accountHead', fn ($q) => $q->where('type', 'income'))
            ->selectRaw('SUM(credit) - SUM(debit) as rev')
            ->value('rev') ?: 0;

        // Also add payments received directly if not yet in ledger
        $directPayments = (float) Payment::whereBetween('payment_date', [$from, $to])
            ->whereHas('subscriber', fn (Builder $query) => $query->whereNull('zone_id')
                ->when($popId !== null, fn (Builder $subscriber) => $subscriber->where('pop_id', $popId)))
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('ledger_entries')
                    ->whereColumn('ledger_entries.payment_id', 'payments.id');
            })
            ->sum('amount');

        $directZonePayments = (float) ZonePayment::whereBetween('payment_date', [$from, $to])
            ->when($popId !== null, fn (Builder $query) => $query->whereHas('zone', fn (Builder $zone) => $zone->where('pop_id', $popId)))
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('ledger_entries')
                    ->whereColumn('ledger_entries.zone_payment_id', 'zone_payments.id');
            })
            ->sum('amount');

        $totalRevenue = $revenue + $directPayments + $directZonePayments;

        // 2. COGS
        $cogs = (float) (clone $ledger)->whereHas('accountHead', fn ($q) => $q->where('type', 'cogs'))
            ->selectRaw('SUM(debit) - SUM(credit) as cogs_amt')
            ->value('cogs_amt') ?: 0;

        $grossProfit = $totalRevenue - $cogs;

        // 3. Expenses
        $operatingExpense = (float) (clone $ledger)->whereHas('accountHead', fn ($q) => $q->where('type', 'expense'))
            ->selectRaw('SUM(debit) - SUM(credit) as exp_amt')
            ->value('exp_amt') ?: 0;

        $directVoucherExpenses = (float) Voucher::where('voucher_type', 'expense')
            ->whereBetween('date', [$from, $to])
            ->when($popId !== null, fn (Builder $query) => $query->where('pop_id', $popId))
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
