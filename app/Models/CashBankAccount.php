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

    public function scopeMainPanel(Builder $query): Builder
    {
        return $query->where(function (Builder $accounts): void {
            $accounts->whereHas('pop', fn (Builder $pop) => $pop->where('is_main', true))
                ->orWhere(fn (Builder $unassigned) => $unassigned->whereNull('pop_id')
                    ->where(fn (Builder $owner) => $owner->whereNull('user_id')
                        ->orWhereHas('user.pop', fn (Builder $pop) => $pop->where('is_main', true))
                        ->orWhereHas('user', fn (Builder $user) => $user->whereNull('pop_id'))));
        });
    }

    public function scopeAvailableTo(Builder $query, User $user, ?string $entryPermission = null): Builder
    {
        if ($user->isMainPop()) {
            $query->mainPanel();

            if ($user->canManageMainBankMappings()) {
                return $query;
            }

            $assignment = BankMapping::query()
                ->select('bank_mappings.id')
                ->where('user_id', $user->id)
                ->whereHas('cashBankAccount', fn (Builder $account) => $account->mainPanel())
                ->latest('bank_mappings.id')
                ->limit(1);

            return $query->active()->whereHas('mappings', fn (Builder $mapping) => $mapping->where('bank_mappings.id', $assignment)
                ->when($entryPermission, fn (Builder $mapping) => $mapping->where($entryPermission, true)));
        }

        $zone = $user->operatorZone();
        if (! $zone) {
            return $query->whereRaw('1 = 0');
        }

        $query->whereIn('pop_id', $zone->customerPops()->select('id'));

        if (! $user->managedZone) {
            return $query->active()->whereHas('mappings', fn (Builder $mapping) => $mapping->where('user_id', $user->id)
                ->when($entryPermission, fn (Builder $mapping) => $mapping->where($entryPermission, true)));
        }

        return $query->where(function (Builder $accounts) use ($user, $entryPermission): void {
            $accounts->whereHas('mappings', fn (Builder $mapping) => $mapping->where('user_id', $user->id)
                ->when($entryPermission, fn (Builder $mapping) => $mapping->where($entryPermission, true)))
                ->orWhere(fn (Builder $owned) => $owned->where('user_id', $user->id)
                    ->whereDoesntHave('mappings', fn (Builder $mapping) => $mapping->where('user_id', $user->id)))
                ->orWhere(fn (Builder $unassigned) => $unassigned->whereNull('user_id')->whereDoesntHave('mappings'));
        });
    }

    public function deposit(float $amount): void
    {
        $this->increment('current_balance', $amount);
    }

    public static function mainCollectionAccount(User $collector, bool $lock = false): ?self
    {
        if (! $collector->isMainPop()) {
            return null;
        }

        $accounts = static::active()->availableTo($collector, 'can_deposit');
        if ($collector->canManageMainBankMappings()) {
            $accounts->where('type', 'cash')
                ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [$collector->id]);
        }

        return $accounts->orderBy('id')->when($lock, fn (Builder $query) => $query->lockForUpdate())->first();
    }

    public static function zoneCollectionAccount(User $operator, bool $lock = false): ?self
    {
        $popId = $operator->operatorZone()?->effective_pop?->id;
        if (! $popId || $operator->isMainPop()) {
            return null;
        }

        $defaultAccount = static::query()->where('type', 'cash')->where('pop_id', $popId)->orderBy('id')->limit(1)->select('id');

        return static::active()->where('type', 'cash')->availableTo($operator, 'can_deposit')
            ->when($operator->managedZone, fn (Builder $accounts) => $accounts->where('id', $defaultAccount))
            ->orderBy('id')->when($lock, fn (Builder $accounts) => $accounts->lockForUpdate())->first();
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
