<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class CashBankAccount extends Model
{
    protected $fillable = [
        'zone_id',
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
        'is_default',
    ];

    protected $attributes = [
        'is_default' => false,
    ];

    protected $casts = [
        'current_balance' => 'decimal:2',
        'cash_limit' => 'decimal:2',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (CashBankAccount $account): void {
            if ($account->zone_id === null && Auth::check() && ! Auth::user()->isMainPop()) {
                $account->zone_id = Auth::user()->operatorZone()?->id;
            }
        });

        static::deleting(function (CashBankAccount $account): bool {
            return ! $account->is_default;
        });
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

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
        return $query->whereNull('zone_id')->where(function (Builder $accounts): void {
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

        $query->where('zone_id', $zone->id);

        if (! $user->managedZone) {
            return $query->active()->whereHas('mappings', fn (Builder $mapping) => $mapping->where('user_id', $user->id)
                ->when($entryPermission, fn (Builder $mapping) => $mapping->where($entryPermission, true)));
        }

        return $query;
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
        $zone = $operator->operatorZone();
        if (! $zone || $operator->isMainPop()) {
            return null;
        }

        return static::active()
            ->where('type', 'cash')
            ->availableTo($operator, 'can_deposit')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->when($lock, fn (Builder $accounts) => $accounts->lockForUpdate())
            ->first();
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
