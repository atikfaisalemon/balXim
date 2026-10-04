<?php

namespace App\Filament\Pages;

use App\Models\AccountHead;
use App\Models\CashBankAccount;
use App\Models\LedgerEntry;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class LedgerReportPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Ledgers';

    protected static ?string $title = 'General Ledger Report';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.ledger-report-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('ledgers') || $user?->hasActionPermission('view_reports')) ?? false;
    }

    public ?string $selectedType = 'cash_account'; // 'cash_account' or 'account_head'

    public ?int $selectedId = null;

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public string $voucherType = 'all';

    public string $alphabetFilter = '';

    public function mount(): void
    {
        $this->fromDate = request('from_date', now()->startOfMonth()->toDateString());
        $this->toDate = request('to_date', now()->endOfDay()->toDateString());

        if (request()->has('account_id')) {
            $this->selectedId = (int) request('account_id');
            $this->selectedType = request('type', 'cash_account');
        } else {
            $firstCash = CashBankAccount::first();
            $this->selectedId = $firstCash?->id;
            $this->selectedType = 'cash_account';
        }
    }

    public function selectAccount(string $type, int $id): void
    {
        $this->selectedType = $type;
        $this->selectedId = $id;
    }

    public function setAlphabet(string $char): void
    {
        $this->alphabetFilter = $char === '_' ? '' : $char;
    }

    public function getAccountsListProperty(): array
    {
        $cashAccounts = CashBankAccount::query()
            ->when($this->alphabetFilter, fn ($q) => $q->where('name', 'like', "{$this->alphabetFilter}%"))
            ->orderBy('name')
            ->get();

        $heads = AccountHead::query()
            ->when($this->alphabetFilter, fn ($q) => $q->where('name', 'like', "{$this->alphabetFilter}%"))
            ->orderBy('name')
            ->get();

        return [
            'cash_accounts' => $cashAccounts,
            'heads' => $heads,
        ];
    }

    public function getReportDataProperty(): array
    {
        if (! $this->selectedId) {
            return [
                'account_name' => 'Select an Account',
                'opening_balance' => 0.0,
                'entries' => [],
                'total_debit' => 0.0,
                'total_credit' => 0.0,
                'closing_balance' => 0.0,
            ];
        }

        $from = Carbon::parse($this->fromDate)->startOfDay();
        $to = Carbon::parse($this->toDate)->endOfDay();

        $isCash = $this->selectedType === 'cash_account';
        $account = $isCash ? CashBankAccount::find($this->selectedId) : AccountHead::find($this->selectedId);
        $accountName = $account?->name ?? 'Account';

        // 1. Calculate Opening Balance before $from
        $priorQuery = LedgerEntry::query();
        if ($isCash) {
            $priorQuery->where('cash_bank_account_id', $this->selectedId);
        } else {
            $priorQuery->where('account_head_id', $this->selectedId);
        }

        $priorDebits = (float) (clone $priorQuery)->where('date', '<', $from)->sum('debit');
        $priorCredits = (float) (clone $priorQuery)->where('date', '<', $from)->sum('credit');

        // Normal balance:
        // Cash / Asset: Debit - Credit
        // Liability / Equity / Income: Credit - Debit
        $isCreditNormal = (! $isCash && $account instanceof AccountHead && in_array($account->type, ['liability', 'equity', 'income']));
        $openingBalance = $isCreditNormal ? ($priorCredits - $priorDebits) : ($priorDebits - $priorCredits);

        if ($isCash && $priorDebits == 0 && $openingBalance == 0 && $account) {
            $openingBalance = (float) $account->current_balance;
        }

        // 2. Fetch Ledger Entries in range
        $entriesQuery = LedgerEntry::query()->with('voucher');
        if ($isCash) {
            $entriesQuery->where('cash_bank_account_id', $this->selectedId);
        } else {
            $entriesQuery->where('account_head_id', $this->selectedId);
        }

        $entriesQuery->whereBetween('date', [$from, $to]);

        if ($this->voucherType !== 'all') {
            $entriesQuery->whereHas('voucher', fn ($q) => $q->where('voucher_type', $this->voucherType));
        }

        $rawEntries = $entriesQuery->orderBy('date')->get();

        $runningBalance = $openingBalance;
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        $entries = [];

        foreach ($rawEntries as $e) {
            $debit = (float) $e->debit;
            $credit = (float) $e->credit;
            $totalDebit += $debit;
            $totalCredit += $credit;

            if ($isCreditNormal) {
                $runningBalance += ($credit - $debit);
            } else {
                $runningBalance += ($debit - $credit);
            }

            $entries[] = [
                'voucher_no' => $e->voucher?->voucher_no ?? "TRX-{$e->id}",
                'date' => $e->date ? $e->date->format('Y-m-d H:i') : '',
                'entry_by' => $e->entry_by ?: 'System',
                'description' => $e->description ?: $e->voucher?->description,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $runningBalance,
            ];
        }

        return [
            'account_name' => $accountName,
            'opening_balance' => $openingBalance,
            'entries' => $entries,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'closing_balance' => $runningBalance,
        ];
    }
}
