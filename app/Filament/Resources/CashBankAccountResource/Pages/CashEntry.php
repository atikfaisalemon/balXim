<?php

namespace App\Filament\Resources\CashBankAccountResource\Pages;

use App\Filament\Resources\CashBankAccountResource;
use App\Filament\Resources\VoucherResource;
use App\Models\AccountHead;
use App\Models\CashBankAccount;
use App\Models\Voucher;
use App\Services\AccountingService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

class CashEntry extends Page
{
    protected static string $resource = CashBankAccountResource::class;

    protected static string $view = 'filament.pages.reseller-cash-entry';

    #[Locked]
    public string $operation = 'voucher';

    #[Locked]
    public ?int $accountId = null;

    #[Locked]
    public string $reference;

    #[Locked]
    public ?array $review = null;

    public array $data = [];

    public function mount(string $operation): void
    {
        $account = request()->query('account');
        abort_unless(in_array($operation, ['voucher', 'transfer', 'cash-in', 'expense'], true), 404);
        abort_if(($operation === 'voucher') !== ($account === null), 404);
        abort_if($account !== null && ! filter_var($account, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), 404);

        $this->operation = $operation;
        $this->accountId = $account === null ? null : (int) $account;
        $this->authorizeEntry();

        $this->reference = 'VCH-'.Str::ulid();
        $this->data = [
            'credit_type' => $operation === 'voucher' ? '' : 'cash',
            'debit_type' => in_array($operation, ['transfer', 'cash-in'], true) ? 'cash' : '',
            'date' => now()->format('Y-m-d\TH:i'),
        ];
    }

    public function hydrate(): void
    {
        $this->authorizeEntry();
    }

    private function authorizeEntry(): void
    {
        abort_unless(Auth::user() && (Auth::user()->isMainPop() || Auth::user()->operatorZone()), 403);
        abort_unless(match ($this->operation) {
            'voucher' => VoucherResource::canCreate(),
            'cash-in' => CashBankAccountResource::canAccessCashIn(),
            default => CashBankAccountResource::canAccessCashEntries(),
        }, 403);

        if ($this->accountId !== null) {
            CashBankAccountResource::getEloquentQuery()->active()->findOrFail($this->accountId);
            $entryPermission = $this->operation === 'cash-in' ? 'can_deposit' : 'can_withdraw';
            abort_unless(CashBankAccount::active()->availableTo(Auth::user(), $entryPermission)->whereKey($this->accountId)->exists(), 403);
        }
    }

    public function getTitle(): string
    {
        return match ($this->operation) {
            'transfer' => 'Cash Transfer',
            'cash-in' => 'Cash IN',
            'expense' => 'Expense Entry',
            default => 'Accounting Entry',
        };
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function reviewEntry(): void
    {
        $this->authorizeEntry();

        $data = $this->validate($this->entryRules($this->data))['data'];
        $this->review = $data;
    }

    public function backToEntry(): void
    {
        $this->review = null;
    }

    public function updatedData(mixed $value, ?string $key): void
    {
        if ($key === 'credit_type') {
            unset($this->data['from']);
            if ($value === 'source') {
                $this->data['debit_type'] = '';
                unset($this->data['to']);
            }
        }

        if ($key === 'debit_type') {
            unset($this->data['to']);
        }
    }

    public function postEntry(AccountingService $accounting): void
    {
        $this->authorizeEntry();
        $cashIn = $this->operation === 'cash-in';
        abort_if(! $cashIn && $this->review === null, 403);

        $this->resetValidation();
        $entry = $cashIn ? $this->data : $this->review;
        $data = validator(['data' => $entry], $this->entryRules($entry))->validate()['data'];
        $from = $cashIn ? (int) $data['from'] : ($this->accountId ?? ($data['credit_type'] === 'cash' ? (int) $data['from'] : null));
        $to = $cashIn ? $this->accountId : ($data['debit_type'] === 'cash' ? (int) $data['to'] : null);

        if (Auth::user()->isMainPop() && $from === null && $to !== null) {
            abort_unless(Auth::user()->hasActionPermission('cash_in'), 403);
        }

        [$type, $category, $head] = match (true) {
            $from !== null && $to !== null => ['contra', 'internal', null],
            $to !== null => ['receipt', 'inflow', $data['from']],
            $data['debit_type'] === 'asset' => ['payment', 'outflow', $data['to']],
            default => ['expense', 'expense', $data['to']],
        };

        try {
            $voucher = $accounting->createVoucher([
                'voucher_no' => $this->reference,
                'voucher_type' => $type,
                'category' => $category,
                'from_account_id' => $from,
                'to_account_id' => $to,
                'account_head_id' => $head,
                'amount' => $data['amount'],
                'date' => $data['date'],
                'description' => $data['description'] ?? null,
                'created_by' => Auth::id(),
                'pop_id' => Auth::user()->pop_id,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $voucher = Voucher::where('voucher_no', $this->reference)->where('created_by', Auth::id())->first();
            if (! $voucher) {
                throw $exception;
            }
        }

        Notification::make()->title('Voucher recorded')->body($voucher->voucher_no)->success()->send();

        $this->redirect(CashBankAccountResource::canViewAny()
            ? CashBankAccountResource::getUrl()
            : VoucherResource::getUrl());
    }

    private function entryRules(array $values): array
    {
        $creditType = $values['credit_type'] ?? '';
        $debitType = $values['debit_type'] ?? '';

        return [
            'data.credit_type' => ['required', Rule::in($this->accountId === null ? ['cash', 'source'] : ['cash'])],
            'data.debit_type' => ['required', Rule::in(match ($this->operation) {
                'transfer', 'cash-in' => ['cash'],
                'expense' => ['expense', 'cogs'],
                default => $creditType === 'source' ? ['cash'] : ['cash', 'expense', 'cogs', 'asset'],
            })],
            'data.from' => $this->accountId === null || $this->operation === 'cash-in'
                ? ['required', 'integer', Rule::in(array_keys($this->accountOptions($creditType, 'can_withdraw')))]
                : ['exclude'],
            'data.to' => $this->operation === 'cash-in' ? ['exclude'] : [
                'required', 'integer', Rule::in(array_keys($this->accountOptions($debitType, 'can_deposit'))),
                Rule::when($this->accountId === null && $creditType === 'cash' && $debitType === 'cash', ['different:data.from']),
            ],
            'data.amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'data.date' => ['required', 'date_format:Y-m-d\TH:i'],
            'data.description' => [$this->operation === 'voucher' ? 'nullable' : 'required', 'string', 'max:2000'],
        ];
    }

    private function accountOptions(mixed $type, string $permission): array
    {
        if ($type === 'cash') {
            return CashBankAccount::active()->availableTo(Auth::user(), $permission)
                ->when($this->accountId, fn ($accounts) => $accounts->whereKeyNot($this->accountId))
                ->orderBy('name')->pluck('name', 'id')->all();
        }

        $types = match ($type) {
            'source' => ['income', 'liability', 'equity'],
            'expense', 'cogs', 'asset' => [$type],
            default => [],
        };

        return AccountHead::active()->whereIn('type', $types)->orderBy('name')->pluck('name', 'id')->all();
    }

    protected function getViewData(): array
    {
        $data = $this->review ?? $this->data;

        return [
            'fromOptions' => $this->accountOptions($data['credit_type'] ?? '', 'can_withdraw'),
            'toOptions' => $this->accountOptions($data['debit_type'] ?? '', 'can_deposit'),
            'fixedAccount' => $this->accountId === null ? null : CashBankAccountResource::getEloquentQuery()->findOrFail($this->accountId),
        ];
    }
}
