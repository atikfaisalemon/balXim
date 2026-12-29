<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Zone extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sdt_id',
        'reseller_id',
        'cid',
        'pop_id',
        'parent_name',
        'account_manager_id',
        'account_manager_name',
        'login_username',
        'password',
        'plain_password_hint',
        'contact_name',
        'phone',
        'mobile_2',
        'email',
        'district',
        'thana',
        'address',
        'zip_code',
        'gps_coordinates',
        'balance',
        'overdraft_limit',
        'od_after_withdraw',
        'withdraw_date',
        'billing_date',
        'billing_cycle_change_allowed',
        'status',
        'lock_reason',
        'notes',
        'reseller_settings',
        'permissions',
        'menu_permissions',
        'action_permissions',
        'account_heads',
    ];

    protected $attributes = [
        'balance' => 0.00,
        'overdraft_limit' => 0.00,
        'od_after_withdraw' => 0.00,
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'overdraft_limit' => 'decimal:2',
        'od_after_withdraw' => 'decimal:2',
        'billing_cycle_change_allowed' => 'boolean',
        'permissions' => 'array',
        'menu_permissions' => 'array',
        'action_permissions' => 'array',
        'account_heads' => 'array',
        'reseller_settings' => 'array',
        'billing_date' => 'date',
        'withdraw_date' => 'date',
    ];

    /**
     * Catalog of action & menu permissions for Zone operators.
     */
    public const PERMISSIONS = [
        'create_subscribers' => 'Create New Subscribers',
        'edit_subscribers' => 'Edit Assigned Subscribers',
        'renew_subscribers' => 'Renew / Recharge Accounts',
        'change_passwords' => 'Change PPPoE Passwords',
        'grant_grace_time' => 'Grant Grace Periods',
        'check_laser' => 'Check Optical Laser Diagnostics',
        'manage_olts' => 'Access OLT & Optical FTTH Ports',
        'collect_payments' => 'Collect Payments & Issue Receipts',
        'view_reports' => 'View Zone Analytics & Reports',
    ];

    public function setPasswordAttribute(?string $value): void
    {
        if (! empty($value)) {
            $this->attributes['password'] = (str_starts_with($value, '$2y$') || str_starts_with($value, '$argon2'))
                ? $value
                : Hash::make($value);

            if (empty($this->attributes['plain_password_hint']) && ! str_starts_with($value, '$2y$') && ! str_starts_with($value, '$argon2')) {
                $this->attributes['plain_password_hint'] = $value;
            }
        }
    }

    protected static function booted(): void
    {
        static::creating(function (Zone $zone): void {
            if (filled($zone->login_username)) {
                $zone->menu_permissions ??= User::DEFAULT_RESELLER_MENUS;
                $zone->action_permissions ??= $zone->permissions ?? User::DEFAULT_RESELLER_ACTIONS;
            }
        });

        static::saving(function (Zone $zone): void {
            $settings = $zone->reseller_settings ?? [];
            $previousSettings = $zone->getOriginal('reseller_settings') ?? [];

            if ($zone->isDirty('billing_cycle_change_allowed')) {
                $settings['bcyallowed'] = $zone->billing_cycle_change_allowed ? '1' : '0';
                $zone->reseller_settings = $settings;
            } elseif (array_key_exists('bcyallowed', $settings) && ($previousSettings['bcyallowed'] ?? null) !== $settings['bcyallowed']) {
                $zone->billing_cycle_change_allowed = $zone->allowsBillingCycleChanges();
            }
        });

        static::saved(function (Zone $zone) {
            $user = null;
            if (! empty($zone->login_username)) {
                $oldUsername = $zone->getOriginal('login_username');
                if ($oldUsername && $oldUsername !== $zone->login_username) {
                    $user = User::where('username', $oldUsername)->first() ?? User::firstOrNew(['username' => $zone->login_username]);
                    $user->username = $zone->login_username;
                } else {
                    $user = User::firstOrNew(['username' => $zone->login_username]);
                }

                $user->name = $zone->contact_name ?: $zone->name;
                $targetEmail = $zone->email ?: ($zone->login_username.'@signal.com');
                $existingWithEmail = User::where('email', $targetEmail)
                    ->when($user->exists, fn ($q) => $q->where('id', '!=', $user->id))
                    ->first();
                if ($existingWithEmail) {
                    $targetEmail = $zone->login_username.'@signalicon.com';
                }
                $user->email = $targetEmail;
                $user->mobile = $zone->phone;
                $user->role = 'Operations';
                $user->status = $zone->status === 'inactive' ? 'deactivated' : 'active';
                $effectivePopId = $zone->pop_id;
                if (! $effectivePopId || $effectivePopId === Pop::where('is_main', true)->value('id')) {
                    $ownedPopId = Pop::where('zone_id', $zone->id)->value('id');
                    if ($ownedPopId) {
                        $effectivePopId = $ownedPopId;
                        $zone->updateQuietly(['pop_id' => $ownedPopId]);
                    }
                }
                $user->pop_id = $effectivePopId;
                $user->reseller_staff = true;
                $user->staff_zone_id = $zone->id;
                $user->district = $zone->district;
                $user->thana = $zone->thana;
                $user->address = $zone->address;

                $user->menu_permissions = $zone->menu_permissions;
                $user->action_permissions = $zone->action_permissions;
                $user->account_heads = $zone->account_heads;

                if (! empty($zone->password)) {
                    $user->password = $zone->password;
                    $user->plain_password_hint = $zone->plain_password_hint;
                } elseif (empty($user->password)) {
                    $user->password = Hash::make(Str::random(64));
                    $user->plain_password_hint = null;
                }

                $user->save();
            }

            if ($zone->pop && ! $zone->pop->isMain() && (! $zone->pop->zone_id || $zone->pop->zone_id === $zone->id)) {
                $targetPermissions = $zone->action_permissions ?? ($zone->permissions ?? []);
                $zone->pop->update(['permissions' => $targetPermissions]);
            }

            // Always auto-provision a non-deletable default bank/cash account in the Reseller's name
            $defaultAccount = CashBankAccount::where('zone_id', $zone->id)
                ->where('is_default', true)
                ->first()
                ?? CashBankAccount::where('zone_id', $zone->id)->orderBy('id')->first();

            $targetPopId = ($zone->pop && ! $zone->pop->isMain() && (! $zone->pop->zone_id || $zone->pop->zone_id === $zone->id))
                ? $zone->pop_id
                : null;

            if (! $defaultAccount) {
                CashBankAccount::create([
                    'zone_id' => $zone->id,
                    'name' => $zone->name,
                    'type' => 'cash',
                    'pop_id' => $targetPopId,
                    'user_id' => $user?->id,
                    'current_balance' => 0.00,
                    'cash_limit' => 0.00,
                    'is_active' => true,
                    'is_default' => true,
                ]);
            } else {
                $updates = ['is_default' => true];
                if ($targetPopId && ! $defaultAccount->pop_id) {
                    $updates['pop_id'] = $targetPopId;
                }
                if ($user && ! $defaultAccount->user_id) {
                    $updates['user_id'] = $user->id;
                }
                $defaultAccount->update($updates);
            }
        });
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isMainPop()
            ? $query
            : $query->whereKey($user->operatorZone()?->id ?? 0);
    }

    public function customerPops(): Builder
    {
        return Pop::query()->where('is_main', false)
            ->where(fn (Builder $query) => $query
                ->where('zone_id', $this->id)
                ->orWhere(fn (Builder $primary) => $primary->whereKey($this->pop_id)
                    ->whereNull('zone_id')
                    ->whereNotExists(Zone::query()->whereColumn('zones.pop_id', 'pops.id')
                        ->whereKeyNot($this->id)->toBase())));
    }

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function ownedPops(): HasMany
    {
        return $this->hasMany(Pop::class, 'zone_id');
    }

    public function getEffectivePopAttribute(): ?Pop
    {
        return $this->pop ?? $this->ownedPops()->first();
    }

    public function boxes(): HasMany
    {
        return $this->hasMany(DistributionBox::class);
    }

    public function subscribers(): HasMany
    {
        return $this->hasMany(Subscriber::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ZonePayment::class)->latest('payment_date');
    }

    public function overdraftHistories(): HasMany
    {
        return $this->hasMany(ZoneOverdraftHistory::class)->latest();
    }

    public function packageRates(): HasMany
    {
        return $this->hasMany(ZonePackageRate::class);
    }

    /** @return list<int> */
    public function allowedBillingCycleDays(): array
    {
        $storedDays = $this->reseller_settings['allowed_bill_cycles'] ?? null;

        return is_array($storedDays)
            ? array_values(array_intersect(range(1, 31), $storedDays))
            : range(1, 31);
    }

    public function allowsBillingCycleChanges(): bool
    {
        $setting = $this->reseller_settings['bcyallowed'] ?? $this->billing_cycle_change_allowed;

        return in_array($setting, [true, 1, '1'], true);
    }

    /**
     * Check whether this zone has a specific permission.
     */
    public function hasPermission(string $permission): bool
    {
        $actionPerms = $this->action_permissions ?? [];
        if (in_array($permission, $actionPerms, true)) {
            return true;
        }

        $menuPerms = $this->menu_permissions ?? [];
        if (in_array($permission, $menuPerms, true)) {
            return true;
        }

        $perms = $this->permissions ?? [];

        return in_array($permission, $perms, true);
    }

    /**
     * Determine whether the current balance has exceeded the Overdraft (OD) limit.
     */
    public function isOverdraftExceeded(): bool
    {
        // Negative balance represents money owed to the system
        return ($this->balance + $this->effectiveOverdraftLimit()) < 0;
    }

    public function effectiveOverdraftLimit(): float
    {
        return (float) ($this->withdraw_date && $this->withdraw_date->lte(today())
            ? $this->od_after_withdraw
            : $this->overdraft_limit);
    }

    public function availableRechargeBalance(): float
    {
        return max(0.0, round((float) $this->balance + $this->effectiveOverdraftLimit(), 2));
    }

    /**
     * Debit the configured wholesale rate inside the caller's billing transaction.
     *
     * @return array{billed_zone_id: int, zone_wholesale_amount: float}
     */
    public function debitRecharge(?int $packageId, float $periods, bool $initialActivation = false): array
    {
        $zone = static::query()->lockForUpdate()->findOrFail($this->id);
        $rate = $zone->packageRates()->where('package_id', $packageId)->first();
        if (! $rate?->is_enabled || $zone->status === 'inactive') {
            throw ValidationException::withMessages(['package_id' => 'An active zone package rate is required. Ask the main admin to check the reseller package rates.']);
        }

        $amount = round((float) $rate->custom_price * $periods + ($initialActivation ? (float) $rate->one_time_charge : 0), 2);
        $available = $zone->availableRechargeBalance();
        if ($periods <= 0 || $amount < 0 || $available <= 0 || $available < $amount) {
            throw ValidationException::withMessages(['amount' => 'Insufficient reseller balance and overdraft. Ask the main admin to deposit cash or increase the OD limit.']);
        }

        if ($amount > 0) {
            static::query()->whereKey($zone->id)->decrement('balance', $amount);
        }

        return ['billed_zone_id' => $zone->id, 'zone_wholesale_amount' => $amount];
    }

    /**
     * Calculate approximate monthly billed revenue for this zone.
     */
    public function getApproxMonthlyBillAttribute(): float
    {
        return (float) Subscriber::forZone($this)
            ->join('packages', 'subscribers.package_id', '=', 'packages.id')
            ->sum('packages.price');
    }

    /**
     * Record an OD adjustment in audit history and update limit.
     */
    public function adjustOverdraft(
        float $newLimit,
        ?string $reason = null,
        ?string $doneBy = null,
        ?string $withdrawDate = null,
        ?float $odAfterWithdraw = null,
        bool $clearWithdrawDate = false,
    ): ZoneOverdraftHistory {
        $history = DB::transaction(function () use ($newLimit, $reason, $doneBy, $withdrawDate, $odAfterWithdraw, $clearWithdrawDate): ZoneOverdraftHistory {
            $zone = static::query()->lockForUpdate()->findOrFail($this->id);
            $schedule = [
                'od_after_withdraw' => $odAfterWithdraw ?? $zone->od_after_withdraw ?? 0.00,
                'withdraw_date' => $clearWithdrawDate ? null : ($withdrawDate ?? $zone->withdraw_date),
            ];
            $history = $zone->overdraftHistories()->create([
                'old_od' => $zone->overdraft_limit,
                'new_od' => $newLimit,
                ...$schedule,
                'done_by' => $doneBy ?? 'Admin',
                'remarks' => $reason,
            ]);

            $zone->update([
                'overdraft_limit' => $newLimit,
                ...$schedule,
            ]);

            return $history;
        });

        $this->refresh();

        return $history;
    }

    /**
     * Get a specific reseller policy setting value.
     */
    public function getSetting(string $key, mixed $default = null): mixed
    {
        return data_get($this->reseller_settings, $key, $default);
    }

    /** @return array<string, mixed>|null */
    public function copyableResellerSettings(): ?array
    {
        return $this->reseller_settings === null
            ? null
            : array_diff_key($this->reseller_settings, ['bkash_ledger_id' => true]);
    }

    /**
     * Record a payment / deposit from this zone and update balance.
     */
    public function addPayment(array $data, ?string $entryBy = null): ZonePayment
    {
        $amount = $data['amount'] ?? null;
        $bank = $data['bank_name'] ?? ($data['bank'] ?? ($data['cheque_bank'] ?? null));
        $receivedBy = $data['received_by'] ?? ($entryBy ?? 'Admin');

        $payment = $this->payments()->create([
            'amount' => $amount,
            'payment_date' => $data['payment_date'] ?? now(),
            'payment_method' => $data['payment_method'] ?? 'cash',
            'receipt_number' => $data['receipt_number'] ?? null,
            'cheque_number' => $data['cheque_number'] ?? null,
            'cheque_bank' => $bank,
            'bank_name' => $bank,
            'cash_bank_account_id' => $data['cash_bank_account_id'] ?? null,
            'cheque_date' => $data['cheque_date'] ?? null,
            'cheque_type' => $data['cheque_type'] ?? null,
            'received_by' => $receivedBy,
            'entry_by' => $entryBy ?? 'Admin',
            'remarks' => $data['remarks'] ?? null,
        ]);

        $this->refresh();

        return $payment;
    }

    /**
     * Locate or create the operator User account associated with this Zone.
     */
    public function getOperatorUser(): User
    {
        if (! empty($this->login_username)) {
            $user = User::where('username', $this->login_username)->first();
            if ($user) {
                return $user;
            }
        }

        if (! empty($this->sdt_id)) {
            $user = User::where('username', $this->sdt_id)->first();
            if ($user) {
                return $user;
            }
        }

        if ($this->pop_id) {
            $user = User::where('pop_id', $this->pop_id)->where('role', 'Operations')->get()->first(fn (User $candidate): bool => $candidate->operatorZone()?->id === $this->id);
            if ($user) {
                return $user;
            }
        }

        // Auto-create operator user if one doesn't exist
        $username = $this->login_username ?: ($this->sdt_id ? $this->sdt_id.'@signalicon' : 'zone_'.$this->id.'@signalicon');
        $user = User::create([
            'name' => $this->contact_name ?: $this->name,
            'username' => $username,
            'email' => $this->email ?: ($username.'@signal.com'),
            'mobile' => $this->phone,
            'role' => 'Operations',
            'status' => $this->status === 'inactive' ? 'deactivated' : 'active',
            'pop_id' => $this->pop_id,
            'reseller_staff' => true,
            'staff_zone_id' => $this->id,
            'password' => $this->password ?: Hash::make(Str::random(64)),
            'plain_password_hint' => $this->plain_password_hint,
            'menu_permissions' => $this->menu_permissions ?? ['dashboard', 'subscribers', 'tickets', 'payments'],
            'action_permissions' => $this->action_permissions ?? ['add_subscriber', 'renew_subscriber', 'check_laser'],
            'account_heads' => $this->account_heads ?? [],
        ]);

        if (empty($this->login_username)) {
            $this->updateQuietly(['login_username' => $username]);
        }

        return $user;
    }
}
