<?php

namespace App\Console\Commands;

use App\Models\CashBankAccount;
use App\Models\LedgerEntry;
use App\Models\Voucher;
use App\Models\ZonePayment;
use App\Services\AccountingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcileZoneSettlements extends Command
{
    protected $signature = 'isp:reconcile-zone-settlements
        {--payment= : Inspect a single settlement ID}
        {--account= : Confirm the receiving account for one settlement}
        {--balance= : Whether the account balance includes or excludes this settlement}
        {--apply : Reconcile the selected settlement against the confirmed receiving account}';

    protected $description = 'Audit zone settlement receipts and reconcile a verified missing ledger posting';

    public function handle(AccountingService $accounting): int
    {
        $paymentId = $this->option('payment');
        $accountId = $this->option('account');
        foreach ([$paymentId, $accountId] as $id) {
            if ($id !== null && (! ctype_digit((string) $id) || (int) $id < 1)) {
                $this->error('Settlement and receiving account IDs must be positive integers.');

                return self::INVALID;
            }
        }
        $apply = $this->option('apply');
        $balance = $this->option('balance');

        if (($accountId !== null && $paymentId === null)
            || ($apply && ($accountId === null || $paymentId === null || ! in_array($balance, ['includes', 'excludes'], true)))) {
            $this->error('Supply --payment, --account and --balance=includes or --balance=excludes to apply.');

            return self::INVALID;
        }

        if ($paymentId !== null && ! ZonePayment::whereKey($paymentId)->exists()) {
            $this->error('Settlement not found.');

            return self::FAILURE;
        }

        $account = $accountId !== null ? CashBankAccount::active()->mainPanel()->find($accountId) : null;
        if ($accountId !== null && ! $account) {
            $this->error('Select an active main-panel receiving account.');

            return self::INVALID;
        }

        $payments = ZonePayment::query()->when($paymentId !== null, fn ($query) => $query->whereKey($paymentId))
            ->lazyById();

        foreach ($payments as $payment) {
            [$status, $postedAccount] = $apply
                ? $this->reconcile($payment, $account, $accounting, $balance === 'excludes')
                : array_slice($this->inspect($payment), 0, 2);

            $this->line("Settlement #{$payment->id}, zone #{$payment->zone_id}, BDT {$payment->amount}: {$status}"
                .($postedAccount ? " (account #{$postedAccount})" : ''));

            if ($apply && ! in_array($status, ['Posted', 'Already posted', 'Receiving account restored'], true)) {
                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }

    /** @return array{string, int|null} */
    private function reconcile(ZonePayment $payment, CashBankAccount $receivingAccount, AccountingService $accounting, bool $updateBalance): array
    {
        return DB::transaction(function () use ($payment, $receivingAccount, $accounting, $updateBalance): array {
            $locked = ZonePayment::query()->lockForUpdate()->findOrFail($payment->id);
            [$status, $postedAccount, $orphanedDebit] = $this->inspect($locked);
            if ($postedAccount !== null && $postedAccount !== $receivingAccount->id) {
                return ['Receiving account conflicts with the saved record', $postedAccount];
            }

            if ($status === 'Missing posting') {
                $locked->updateQuietly(['cash_bank_account_id' => $receivingAccount->id]);
                $voucher = $accounting->syncZonePaymentCollection($locked, $updateBalance);

                return ['Posted', $voucher->to_account_id];
            }

            if ($orphanedDebit) {
                $account = CashBankAccount::active()->mainPanel()->lockForUpdate()->findOrFail($receivingAccount->id);
                if ($updateBalance) {
                    $account->deposit((float) $locked->amount);
                }

                $orphanedDebit->voucher->update(['to_account_id' => $account->id, 'pop_id' => $account->pop_id]);
                $orphanedDebit->voucher->ledgerEntries()->update(['pop_id' => $account->pop_id]);
                $orphanedDebit->update(['cash_bank_account_id' => $account->id, 'account_head_id' => $account->account_head_id]);
                $locked->updateQuietly(['cash_bank_account_id' => $account->id]);

                return ['Receiving account restored', $account->id];
            }

            return [$status, $postedAccount];
        }, 3);
    }

    /** @return array{string, int|null, LedgerEntry|null} */
    private function inspect(ZonePayment $payment): array
    {
        $entries = LedgerEntry::where('zone_payment_id', $payment->id)->with(['voucher', 'accountHead'])->get();

        if ($entries->isNotEmpty()) {
            $voucher = $entries->first()->voucher;
            $debit = $entries->first(fn (LedgerEntry $entry): bool => (float) $entry->debit === (float) $payment->amount && (float) $entry->credit === 0.0);
            $credit = $entries->first(fn (LedgerEntry $entry): bool => (float) $entry->credit === (float) $payment->amount && (float) $entry->debit === 0.0);
            if (! $voucher || $voucher->voucher_type !== 'receipt' || $voucher->zone_id !== $payment->zone_id
                || (float) $voucher->amount !== (float) $payment->amount
                || $entries->count() !== 2 || $entries->pluck('voucher_id')->unique()->count() !== 1
                || ! $debit || ! $credit || $credit->cash_bank_account_id
                || $debit->payment_id || $credit->payment_id || $credit->accountHead?->code !== '4200') {
                return ['Existing posting requires review', null, null];
            }

            if (! $voucher->to_account_id && ! $debit->cash_bank_account_id && $debit->accountHead?->type === 'asset') {
                return ['Existing posting is missing its receiving account', $payment->cash_bank_account_id, $debit];
            }

            if (! $voucher->to_account_id || $debit->cash_bank_account_id !== $voucher->to_account_id) {
                return ['Existing posting requires review', null, null];
            }

            return ['Already posted', $voucher->to_account_id, null];
        }

        if ($payment->amount <= 0 || $payment->cheque_number || ! $payment->payment_date
            || mb_strtolower($payment->payment_method) === 'cheque') {
            return ['Source settlement requires review', null, null];
        }

        $possiblePosting = Voucher::where('zone_id', $payment->zone_id)
            ->where('voucher_type', 'receipt')->where('amount', $payment->amount)
            ->whereDate('date', $payment->payment_date)->exists();

        if ($possiblePosting) {
            return ['Possible existing voucher requires review', null, null];
        }

        return ['Missing posting', $payment->cash_bank_account_id, null];
    }
}
