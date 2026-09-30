<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashBankAccount extends Model
{
    protected $fillable = [
        'name',
        'type',
        'user_id',
        'pop_id',
        'account_number',
        'bank_name',
        'branch_name',
        'current_balance',
        'cash_limit',
        'account_head_id',
        'is_active',
    ];

    protected $casts = [
        'current_balance' => 'decimal:2',
        'cash_limit' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function accountHead(): BelongsTo
    {
        return $this->belongsTo(AccountHead::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(BankMapping::class);
    }

    public function allowedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bank_mappings')
            ->withPivot(['can_deposit', 'can_withdraw'])
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function deposit(float $amount): void
    {
        $this->increment('current_balance', $amount);
    }

    public function withdraw(float $amount): void
    {
        $this->decrement('current_balance', $amount);
    }

    public function hasExceededLimit(): bool
    {
        return $this->cash_limit > 0 && $this->current_balance > $this->cash_limit;
    }
}
