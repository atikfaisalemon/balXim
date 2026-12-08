<?php

namespace App\Filament\Resources\CashBankAccountResource\Pages;

use App\Filament\Pages\LedgerReportPage;
use App\Filament\Resources\CashBankAccountResource;
use App\Models\AccountHead;
use App\Services\AccountingService;
use Carbon\Carbon;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

class AccountLedger extends Page
{
    use InteractsWithRecord;

    public const VOUCHER_TYPES = [
        'all' => 'Any Types',
        'receipt' => 'RECEIPT',
        'payment' => 'PAYMENT',
        'journal' => 'JOURNAL',
        'contra' => 'CONTRA',
        'expense' => 'EXPENSE',
    ];

    public const COLUMNS = [
        'voucher_no' => 'Voucher No',
        'date' => 'Date',
        'entry_by' => 'Entry By',
        'description' => 'Description',
        'debit' => 'Debit[BDT]',
        'credit' => 'Credit[BDT]',
        'balance' => 'Balance[BDT]',
    ];

    protected static string $resource = CashBankAccountResource::class;

    protected static string $view = 'filament.pages.cash-account-ledger';

    protected static ?string $title = 'Ledger Report';

    public array $draft = [];

    #[Locked]
    public array $filters = [];

    public function mount(int|string $record): void
    {
        $this->authorizeLedger();
        $this->record = $this->resolveRecord($record);
        $this->filters = $this->draft = [
            'voucher_type' => 'all',
            'counter_account' => 'all',
            'from' => now()->subDays(7)->toDateString(),
            'to' => now()->toDateString(),
        ];
    }

    public function hydrate(): void
    {
        $this->authorizeLedger();
        $this->record = $this->resolveRecord($this->getRecord()->getKey());
    }

    private function authorizeLedger(): void
    {
        abort_unless(CashBankAccountResource::canViewAny() && LedgerReportPage::canAccess(), 403);
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function applyFilters(): void
    {
        $this->filters = $this->validate([
            'draft.voucher_type' => ['required', Rule::in(array_keys(self::VOUCHER_TYPES))],
            'draft.counter_account' => ['required', Rule::in(array_keys($this->counterAccounts))],
            'draft.from' => ['required', 'date_format:Y-m-d'],
            'draft.to' => ['required', 'date_format:Y-m-d', 'after_or_equal:draft.from'],
        ])['draft'];

        unset($this->report);
    }

    #[Computed]
    public function counterAccounts(): array
    {
        $linkedHeads = $this->getRecord()->ledgerEntries()
            ->join('vouchers', 'vouchers.id', '=', 'ledger_entries.voucher_id')
            ->select('vouchers.account_head_id');

        $accounts = ['all' => 'All Accounts', 'cash' => 'Cash/Bank'];

        foreach (AccountHead::whereIn('id', $linkedHeads)->orderBy('name')->pluck('name', 'id') as $id => $name) {
            $accounts['head:'.$id] = $name;
        }

        return $accounts;
    }

    #[Computed]
    public function report(): array
    {
        return app(AccountingService::class)->getCashAccountLedger(
            $this->getRecord(),
            Carbon::parse($this->filters['from'])->startOfDay(),
            Carbon::parse($this->filters['to'])->endOfDay(),
            $this->filters['voucher_type'],
            $this->filters['counter_account'],
        );
    }

    protected function getViewData(): array
    {
        return [
            'account' => $this->getRecord()->loadMissing('user'),
            'voucherTypes' => self::VOUCHER_TYPES,
            'columns' => self::COLUMNS,
            'report' => $this->report,
        ];
    }
}
