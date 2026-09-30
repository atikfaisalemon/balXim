<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountHead extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'parent_id',
        'is_system',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(AccountHead::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(AccountHead::class, 'parent_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function cashBankAccounts(): HasMany
    {
        return $this->hasMany(CashBankAccount::class);
    }

    public function vendorBills(): HasMany
    {
        return $this->hasMany(VendorBill::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeAsset(Builder $query): Builder
    {
        return $query->where('type', 'asset');
    }

    public function scopeLiability(Builder $query): Builder
    {
        return $query->where('type', 'liability');
    }

    public function scopeEquity(Builder $query): Builder
    {
        return $query->where('type', 'equity');
    }

    public function scopeIncome(Builder $query): Builder
    {
        return $query->where('type', 'income');
    }

    public function scopeCogs(Builder $query): Builder
    {
        return $query->where('type', 'cogs');
    }

    public function scopeExpense(Builder $query): Builder
    {
        return $query->where('type', 'expense');
    }

    /**
     * Calculate current balance based on standard accounting rules:
     * Assets, Expenses, COGS: Debit - Credit
     * Liabilities, Equity, Income: Credit - Debit
     */
    public function calculateBalance(?string $fromDate = null, ?string $toDate = null): float
    {
        $query = $this->ledgerEntries();

        if ($fromDate) {
            $query->where('date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->where('date', '<=', $toDate);
        }

        $debit = (float) $query->sum('debit');
        $credit = (float) $query->sum('credit');

        if (in_array($this->type, ['asset', 'expense', 'cogs'])) {
            return $debit - $credit;
        }

        return $credit - $debit;
    }
}
