<?php

namespace App\Models;

use App\Services\MikrotikService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Subscriber extends Model
{
    public const CUSTOMER_ID_PATTERN = '/\A[0-9]+\z/';

    public const CONNECTION_TYPES = [
        'mess_pppoe' => 'Mess (PPPoE)',
        'home_pppoe' => 'Home (PPPoE)',
        'office_pppoe' => 'Office (PPPoE)',
        'home_static' => 'Home (Static IP)',
        'office_static' => 'Office (Static IP)',
        'cable_tv' => 'CableTV',
        'static_ip' => 'Static IP',
    ];

    protected $fillable = [
        'customer_id',
        'name',
        'phone',
        'mobile2',
        'nid_number',
        'identity_document_type',
        'device_link_details',
        'gender',
        'father_name',
        'mother_name',
        'occupation',
        'date_of_birth',
        'email',
        'address',
        'house_no',
        'road_no',
        'flat_level',
        'district',
        'thana',
        'area_id',
        'town',
        'postcode',
        'internal_reference',
        'otp_count',
        'pop_id',
        'zone_id',
        'box_id',
        'pppoe_username',
        'pppoe_password',
        'static_ip',
        'mac_address',
        'router_id',
        'package_id',
        'expiry_date',
        'balance',
        'monthly_discount',
        'connection_type',
        'other_service',
        'facebook_id',
        'billing_cycle',
        'billing_cycle_day',
        'grace_period_days',
        'grace_until',
        'status',
        'is_online',
        'last_seen_online',
        'uptime',
        'is_locked',
        'is_free',
        'is_vip',
        'is_corporate',
        'company_name',
        'contact_person',
        'contact_number',
        'payment_terms',
        'corporate_package_rate',
        'sla_details',
        'last_logout',
        'comment',
    ];

    protected $attributes = [
        'is_online' => false,
    ];

    protected $casts = [
        'is_corporate' => 'boolean',
        'is_online' => 'boolean',
        'expiry_date' => 'datetime',
        'grace_until' => 'datetime',
        'last_logout' => 'datetime',
        'last_seen_online' => 'datetime',
        'date_of_birth' => 'date',
        'device_link_details' => 'array',
        'balance' => 'decimal:2',
        'monthly_discount' => 'decimal:2',
        'billing_cycle_day' => 'integer',
        'grace_period_days' => 'integer',
        'is_locked' => 'boolean',
        'is_free' => 'boolean',
        'is_vip' => 'boolean',
        'otp_count' => 'integer',
    ];

    public static function suggestCustomerId(?Zone $zone = null): string
    {
        $model = new static;
        $start = filter_var($zone?->getSetting('customer_id_start_from'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 999_999_999_999_999_999],
        ]) ?: 1000;

        [$digits, $cast] = match ($model->getConnection()->getDriverName()) {
            'sqlite' => ["customer_id <> '' AND customer_id NOT GLOB '*[^0-9]*' AND length(customer_id) <= 18", 'INTEGER'],
            'pgsql' => ["customer_id ~ '^[0-9]{1,18}$'", 'BIGINT'],
            'sqlsrv' => ["customer_id <> '' AND customer_id NOT LIKE '%[^0-9]%' AND LEN(customer_id) <= 18", 'BIGINT'],
            default => ["customer_id REGEXP '^[0-9]{1,18}$'", 'UNSIGNED'],
        };

        $highest = $model->newQuery()->whereRaw($digits)->max(DB::raw("CAST(customer_id AS {$cast})"));
        $candidate = max($start, (int) $highest + 1);
        while ($model->newQuery()->where('customer_id', (string) $candidate)->exists()) {
            $candidate++;
        }

        return (string) $candidate;
    }

    protected static function booted(): void
    {
        static::saving(function (Subscriber $subscriber) {
            if ($subscriber->isDirty('pop_id') && ! $subscriber->isDirty('zone_id')) {
                $subscriber->zone_id = self::zoneForPop($subscriber->pop_id)?->id;
            } elseif ($subscriber->zone_id && ($subscriber->isDirty('zone_id') || ! $subscriber->pop_id)) {
                $zone = Zone::find($subscriber->zone_id);
                if ($zone && ! $zone->customerPops()->whereKey($subscriber->pop_id)->exists()) {
                    $subscriber->pop_id = $zone->customerPops()->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$zone->pop_id])->value('id');
                }
            } elseif (! $subscriber->zone_id && $subscriber->pop_id && ! $subscriber->exists) {
                $subscriber->zone_id = self::zoneForPop($subscriber->pop_id)?->id;
            }

            // Ensure every subscriber always belongs to a POP (defaults to Main POP)
            if (empty($subscriber->pop_id)) {
                $mainPopId = Pop::where('is_main', true)->value('id') ?? Pop::first()?->id;
                if ($mainPopId) {
                    $subscriber->pop_id = $mainPopId;
                }
            }

            // Auto-align expiry date day with billing_cycle_day if billing_cycle_day is set
            if ($subscriber->isDirty('billing_cycle_day') && ! $subscriber->isDirty('expiry_date') && $subscriber->expiry_date && $subscriber->billing_cycle_day) {
                $daysInMonth = (int) $subscriber->expiry_date->format('t');
                $subscriber->expiry_date = $subscriber->expiry_date->copy()->day(min((int) $subscriber->billing_cycle_day, $daysInMonth));
            }
        });
    }

    /**
     * Align subscriber expiry date day with the given or current billing cycle day.
     */
    public function alignExpiryWithBillingCycle(?int $cycleDay = null): CarbonInterface
    {
        $day = $cycleDay ?? $this->billing_cycle_day ?? 1;
        $base = $this->expiry_date ? $this->expiry_date->copy() : now();
        $daysInMonth = (int) $base->format('t');
        $newExpiry = $base->copy()->day(min($day, $daysInMonth));
        $this->expiry_date = $newExpiry;

        return $newExpiry;
    }

    /**
     * Exact maXim calendar-month daily proration over [startDate, endDate).
     */
    public static function calculateProratedAmount(CarbonInterface $startDate, CarbonInterface $endDate, float $monthlyRate): float
    {
        $cursor = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->startOfDay();

        if ($monthlyRate <= 0 || ! $cursor->lt($end)) {
            return 0.0;
        }

        $total = 0.0;
        while ($cursor->lt($end)) {
            $total += $monthlyRate / $cursor->daysInMonth;
            $cursor->addDay();
        }

        return (float) round($total);
    }

    /**
     * Preview exact maXim Bill Cycle Change dates, days, retail charge/credit, and wholesale zone charge/credit.
     *
     * @return array{
     *     old_expiry: CarbonInterface,
     *     new_expiry: CarbonInterface,
     *     extra_days: int,
     *     is_credit: bool,
     *     rate: float,
     *     charge_amount: float,
     *     zone_rate: ?float,
     *     zone_charge: ?float
     * }
     */
    public function previewBillingCycleChange(int $cycleDay): array
    {
        $tz = (string) config('app.dashboard_timezone', 'Asia/Dhaka');
        $localToday = today($tz)->startOfDay();
        $oldExpiry = ($this->expiry_date?->copy()->startOfDay() ?? $localToday)->max($localToday);

        $sameMonthCandidate = $oldExpiry->copy()->day(min($cycleDay, $oldExpiry->daysInMonth));
        if ($cycleDay > $oldExpiry->day) {
            $newExpiry = $sameMonthCandidate;
        } elseif ($oldExpiry->isSameMonth($localToday) && $sameMonthCandidate->gte($localToday)) {
            $newExpiry = $sameMonthCandidate;
        } else {
            $nextMonth = $oldExpiry->copy()->addMonthNoOverflow();
            $newExpiry = $nextMonth->copy()->day(min($cycleDay, $nextMonth->daysInMonth));
        }

        $isCredit = $newExpiry->lt($oldExpiry);
        $extraDays = $isCredit
            ? -(int) $newExpiry->diffInDays($oldExpiry)
            : (int) $oldExpiry->diffInDays($newExpiry);

        $rate = (float) ($this->net_monthly_bill ?: ($this->package?->price ?? 0));
        $chargeAmount = $isCredit
            ? -static::calculateProratedAmount($newExpiry, $oldExpiry, $rate)
            : static::calculateProratedAmount($oldExpiry, $newExpiry, $rate);

        $zone = $this->prepaidBillingZone();
        $zoneRate = null;
        $zoneCharge = null;
        if ($zone) {
            $configuredRate = $zone->packageRates()->where('package_id', $this->package_id)->where('is_enabled', true)->value('custom_price');
            $zoneRate = $configuredRate !== null ? (float) $configuredRate : $rate;
            $zoneCharge = $isCredit
                ? -static::calculateProratedAmount($newExpiry, $oldExpiry, $zoneRate)
                : static::calculateProratedAmount($oldExpiry, $newExpiry, $zoneRate);
        }

        return [
            'old_expiry' => $oldExpiry,
            'new_expiry' => $newExpiry,
            'extra_days' => $extraDays,
            'is_credit' => $isCredit,
            'rate' => $rate,
            'charge_amount' => $chargeAmount,
            'zone_rate' => $zoneRate,
            'zone_charge' => $zoneCharge,
        ];
    }

    public function changeBillingCycle(
        string $cycle,
        int $cycleDay,
        string $paymentMethod = 'cash',
        ?int $cashBankAccountId = null,
        ?string $remarks = null,
    ): CarbonInterface {
        return DB::transaction(function () use ($cycle, $cycleDay, $paymentMethod, $cashBankAccountId, $remarks): CarbonInterface {
            $subscriber = static::query()->lockForUpdate()->findOrFail($this->id);
            $oldCycleDay = (int) ($subscriber->billing_cycle_day ?? 1);
            $preview = $subscriber->previewBillingCycleChange($cycleDay);
            $newExpiry = $preview['new_expiry'];
            $extraDays = $preview['extra_days'];
            $isCredit = $preview['is_credit'];
            $chargeAmount = $preview['charge_amount'];
            $zoneCharge = (float) ($preview['zone_charge'] ?? 0);
            $zoneRate = (float) ($preview['zone_rate'] ?? 0);

            $subscriber->billing_cycle = $cycle;
            $subscriber->billing_cycle_day = $cycleDay;
            $subscriber->expiry_date = $newExpiry;

            $zone = $extraDays !== 0 ? $subscriber->prepaidBillingZone() : null;
            $wholesale = [];
            $actor = Auth::user();
            $method = $isCredit ? 'balance_credit' : (strtolower($paymentMethod) === 'credit' ? 'credit' : 'cash');
            $daysLabel = $isCredit ? abs($extraDays).' day(s) credit' : "{$extraDays} days";
            $note = trim("Bill Cycle Change (Day {$oldCycleDay} -> Day {$cycleDay}, {$daysLabel})".($remarks ? " — {$remarks}" : ''));

            if ($isCredit) {
                $refundAmount = abs($chargeAmount);
                if ($refundAmount > 0) {
                    $subscriber->balance = round((float) $subscriber->balance + $refundAmount, 2);
                }

                if ($zone && $zoneCharge < 0) {
                    $zoneRefund = abs($zoneCharge);
                    Zone::query()->whereKey($zone->id)->increment('balance', $zoneRefund);
                }
            } else {
                if ($zone && $zoneCharge > 0 && $zoneRate > 0) {
                    $wholesale = $zone->debitRecharge($subscriber->package_id, $zoneCharge / $zoneRate);
                }

                if ($chargeAmount > 0 || ! empty($wholesale)) {
                    $invoice = $subscriber->invoices()->create([
                        'invoice_number' => 'BC-'.Str::ulid(),
                        'package_id' => $subscriber->package_id,
                        'amount' => $chargeAmount,
                        'due_date' => today(),
                        'status' => $method === 'cash' ? 'paid' : 'unpaid',
                        'paid_at' => $method === 'cash' ? now() : null,
                        ...$wholesale,
                        'notes' => $note,
                    ]);

                    if ($chargeAmount > 0) {
                        if ($method === 'cash') {
                            $account = null;
                            if ($actor) {
                                $availableAccounts = CashBankAccount::active()->availableTo($actor, 'can_deposit');
                                $account = $cashBankAccountId
                                    ? (clone $availableAccounts)->lockForUpdate()->findOrFail($cashBankAccountId)
                                    : (clone $availableAccounts)->orderByDesc('is_default')->orderBy('id')->lockForUpdate()->first();
                            }

                            $payment = new Payment([
                                'subscriber_id' => $subscriber->id,
                                'invoice_id' => $invoice->id,
                                'amount' => $chargeAmount,
                                'payment_method' => 'cash',
                                'payment_date' => now(),
                                'received_by' => $account?->name ?? $actor?->name ?? 'Admin',
                                'notes' => $note,
                            ]);
                            $payment->targetCashBankAccountId = $account?->id;
                            $payment->save();
                        } else {
                            $subscriber->balance = round((float) $subscriber->balance - $chargeAmount, 2);
                        }
                    }
                }
            }

            $subscriber->save();

            UserActivityLog::create([
                'user_id' => $actor?->id,
                'subscriber_id' => $subscriber->id,
                'action' => 'Bill Cycle Change',
                'module' => 'HOME / SOHO',
                'remarks' => $note." ({$method}, ৳".abs($chargeAmount).')',
                'amount' => $chargeAmount,
                'balance' => $subscriber->balance,
                'old_value' => "Day of {$oldCycleDay}",
                'new_value' => "Day of {$cycleDay}",
                'pop_id' => $subscriber->pop_id,
                'ip_address' => request()?->ip(),
                'created_at' => now(),
            ]);

            $this->refresh();

            return $newExpiry;
        });
    }

    /**
     * Resolve the effective Owner / SDT for this subscriber.
     */
    public function getOwnerNameAttribute(): string
    {
        if ($this->zone) {
            return $this->zone->name;
        }

        if ($this->pop?->owner) {
            return $this->pop->owner->name;
        }

        return 'Signal Icon';
    }

    public function getOwnerContactAttribute(): ?string
    {
        return $this->zone?->contact_name ?? $this->pop?->owner?->contact_name;
    }

    public function getEffectivePopAttribute(): ?Pop
    {
        return $this->pop ?? $this->zone?->pop ?? ($this->zone_id ? Pop::where('zone_id', $this->zone_id)->first() : null) ?? Pop::where('is_main', true)->first() ?? Pop::first();
    }

    public function getPopNameAttribute(): string
    {
        return $this->effective_pop?->name ?? 'Main_POP';
    }

    public function router()
    {
        return $this->belongsTo(Router::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function pop()
    {
        return $this->belongsTo(Pop::class);
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function box()
    {
        return $this->belongsTo(DistributionBox::class, 'box_id');
    }

    public function billingCycle()
    {
        return $this->belongsTo(BillingCycle::class, 'billing_cycle_day', 'cycle_day');
    }

    public function onu()
    {
        return $this->hasOne(Onu::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function corporateInvoices()
    {
        return $this->hasMany(CorporateInvoice::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(UserActivityLog::class);
    }

    public function scheduledActions()
    {
        return $this->hasMany(ScheduledAction::class);
    }

    public function hasActiveGracePeriod(): bool
    {
        return $this->grace_until && $this->grace_until->isFuture();
    }

    public function isExpired(): bool
    {
        if ($this->is_free) {
            return false;
        }

        if ($this->hasActiveGracePeriod()) {
            return false;
        }

        return $this->expiry_date ? $this->expiry_date->isPast() : false;
    }

    /**
     * Get the effective MikroTik PPP profile for this subscriber based on lock and expiration status.
     */
    public function getMikrotikProfile(): string
    {
        if ($this->is_locked || $this->status === 'expired' || $this->isExpired()) {
            return 'Expired';
        }

        return $this->package?->mikrotik_profile ?? 'default';
    }

    public function isVip(): bool
    {
        return (bool) $this->is_vip;
    }

    public function isFree(): bool
    {
        return (bool) $this->is_free;
    }

    public function isRegular(): bool
    {
        return ! $this->is_vip && ! $this->is_free;
    }

    public function getCustomerClassAttribute(): string
    {
        if ($this->is_vip) {
            return 'VIP';
        }

        if ($this->is_free) {
            return 'Free';
        }

        return 'Regular';
    }

    public function setCustomerClass(string $class): bool
    {
        $class = strtolower(trim($class));
        if ($class === 'vip') {
            return $this->update([
                'is_vip' => true,
                'is_free' => false,
            ]);
        }

        if ($class === 'free') {
            return $this->update([
                'is_vip' => false,
                'is_free' => true,
            ]);
        }

        return $this->update([
            'is_vip' => false,
            'is_free' => false,
        ]);
    }

    public static function zoneForPop(?int $popId): ?Zone
    {
        $pop = Pop::find($popId);
        if (! $pop || $pop->isMain()) {
            return null;
        }

        if ($pop->zone) {
            return $pop->zone;
        }

        $zones = Zone::where('pop_id', $popId)->limit(2)->get();

        return $zones->count() === 1 ? $zones->first() : null;
    }

    public function billingZone(): ?Zone
    {
        return $this->zone_id ? $this->zone : self::zoneForPop($this->pop_id);
    }

    public function prepaidBillingZone(): ?Zone
    {
        return auth()->user()?->isMainPop() ? null : $this->billingZone();
    }

    public function scopeForZone(Builder $query, Zone $zone): Builder
    {
        $zoneColumn = $query->qualifyColumn('zone_id');
        $popColumn = $query->qualifyColumn('pop_id');

        return $query->where(fn (Builder $customers) => $customers
            ->where($zoneColumn, $zone->id)
            ->orWhere(fn (Builder $legacy) => $legacy->whereNull($zoneColumn)
                ->whereIn($popColumn, $zone->customerPops()->select('id'))));
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->canAccessAllCustomerOwners()) {
            return $query;
        }

        if ($user->isMainPop()) {
            return $query->whereNull($query->qualifyColumn('zone_id'))
                ->where(fn (Builder $customers) => $customers->whereNull($query->qualifyColumn('pop_id'))
                    ->orWhereHas('pop', fn (Builder $pop) => $pop->where('is_main', true)));
        }

        $zone = $user->operatorZone();

        return $zone
            ? $query->forZone($zone)
            : $query->whereNull($query->qualifyColumn('zone_id'))
                ->whereNotNull($query->qualifyColumn('pop_id'))
                ->where($query->qualifyColumn('pop_id'), $user->pop_id);
    }

    public function scopeMatchingCustomerSearch(Builder $query, string $term): Builder
    {
        $pattern = "%{$term}%";

        return $query->where(function (Builder $customers) use ($pattern, $term): void {
            $customers->whereLike('pppoe_username', $pattern)
                ->orWhereLike('name', $pattern)
                ->orWhereLike('customer_id', $pattern)
                ->orWhereLike('phone', $pattern)
                ->orWhereLike('mobile2', $pattern)
                ->orWhereLike('email', $pattern)
                ->orWhereLike('address', $pattern)
                ->orWhereLike('static_ip', $pattern)
                ->orWhereLike('mac_address', $pattern)
                ->orWhereLike('nid_number', $pattern);

            if (ctype_digit($term)) {
                $customers->orWhereRaw('CAST(subscribers.id AS CHAR(20)) LIKE ?', [$pattern]);
            }
        });
    }

    public function scopeOkForCustomerList(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->where('is_locked', false)
            ->where('expiry_date', '>', now());
    }

    public function scopeVip($query)
    {
        return $query->where('is_vip', true);
    }

    public function scopeFree($query)
    {
        return $query->where('is_free', true);
    }

    public function scopeFreeForCustomerList(Builder $query): Builder
    {
        return $query->where(fn (Builder $customers) => $customers->where('is_free', true)
            ->orWhereHas('package', fn (Builder $package) => $package->where('price', '<=', 0)));
    }

    public function scopeRegular($query)
    {
        return $query->where('is_vip', false)->where('is_free', false);
    }

    public function scopeOnline($query)
    {
        return $query->where('is_online', true);
    }

    public function scopeOffline($query)
    {
        return $query->where('is_online', false);
    }

    public function isOnline(): bool
    {
        return (bool) $this->is_online;
    }

    /**
     * Check and update live online status directly from assigned MikroTik router.
     */
    public function checkOnlineStatus(?MikrotikService $service = null): bool
    {
        if (! $this->router) {
            $this->update(['is_online' => false]);

            return false;
        }

        $service = $service ?? app(MikrotikService::class);
        $data = $service->getSecretAndSession($this->router, $this->pppoe_username);
        $isOnline = ! empty($data['active']);

        $this->update([
            'is_online' => $isOnline,
            'last_seen_online' => $isOnline ? now() : $this->last_seen_online,
            'uptime' => $data['active']['uptime'] ?? ($isOnline ? $this->uptime : null),
        ]);

        return $isOnline;
    }

    public function getNetMonthlyBillAttribute(): float
    {
        if ($this->is_free) {
            return 0.0;
        }

        $basePrice = (float) ($this->package?->price ?? 0);
        $discount = (float) ($this->monthly_discount ?? 0);

        return max(0.0, $basePrice - $discount);
    }

    public function isDue(): bool
    {
        return (float) $this->balance < 0;
    }

    public function getDueAmountAttribute(): float
    {
        return (float) $this->balance < 0 ? abs((float) $this->balance) : 0.0;
    }

    public function getAdvanceAmountAttribute(): float
    {
        return (float) $this->balance > 0 ? (float) $this->balance : 0.0;
    }

    public function getUsedMonthsAttribute(): int
    {
        return $this->created_at ? (int) $this->created_at->diffInMonths(now()) : 0;
    }

    /**
     * Perform full recharge / renewal with payment record and validity extension.
     */
    public function recharge(
        int $days,
        float $paidAmount,
        string $paymentMethod = 'cash',
        float $discount = 0.0,
        ?string $remarks = null,
        ?string $receivedBy = null,
        ?string $receiptNo = null,
        ?int $collectorId = null,
        bool $isCredit = false,
        ?int $months = null,
        bool $initialActivation = false,
    ): Payment {
        return DB::transaction(function () use ($days, $paidAmount, $paymentMethod, $discount, $remarks, $receivedBy, $receiptNo, $collectorId, $isCredit, $months, $initialActivation): Payment {
            $subscriber = static::query()->lockForUpdate()->findOrFail($this->id);
            $package = $subscriber->package;
            $months = $months ?: (int) max(1, round($days / ($package?->validity_days ?: 30)));
            $monthlyRate = (float) ($package?->price ?? 500);
            $totalCharge = max(0.0, ($months * $monthlyRate) - $discount);

            if ($isCredit || strtolower($paymentMethod) === 'credit') {
                $paidAmount = 0.0;
                $isCredit = true;
                $paymentMethod = 'credit';
            }

            $wholesale = $subscriber->prepaidBillingZone()?->debitRecharge($package?->id, $months, $initialActivation);

            // 1. Generate Invoice for this renewal cycle
            $invNumber = 'INV-'.date('Ym').'-'.str_pad((string) $subscriber->id, 4, '0', STR_PAD_LEFT).'-'.mt_rand(100, 999);
            $invoice = Invoice::create([
                'invoice_number' => $invNumber,
                'subscriber_id' => $subscriber->id,
                'package_id' => $package?->id,
                'amount' => $totalCharge,
                'due_date' => now()->addDays(3),
                'status' => ($paidAmount >= $totalCharge && $totalCharge > 0) ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid'),
                'paid_at' => ($paidAmount >= $totalCharge && $totalCharge > 0) ? now() : null,
                ...($wholesale ?? []),
                'notes' => "Recharge for {$months} month(s) ({$days} days)".($isCredit ? ' [CREDIT/DUE]' : '').($remarks ? " | {$remarks}" : ''),
            ]);

            // 2. Create Payment record
            $trxId = 'REC-'.strtoupper(bin2hex(random_bytes(4)));
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'subscriber_id' => $subscriber->id,
                'amount' => $paidAmount,
                'discount' => $discount,
                'payment_method' => strtolower($paymentMethod),
                'is_credit' => $isCredit,
                'transaction_id' => $trxId,
                'receipt_no' => $receiptNo,
                'received_by' => $receivedBy ?? auth()->user()?->name ?? 'Admin',
                'collector_id' => $collectorId,
                'payment_date' => now(),
                'notes' => $remarks ?? ($isCredit ? "Credit renewal for {$months} month(s)" : "Recharge payment for {$months} month(s)"),
            ]);

            // 3. Calculate new expiry preserving billing cycle day
            $baseDate = ($subscriber->expiry_date && $subscriber->expiry_date->isFuture()) ? $subscriber->expiry_date->copy() : now();
            $targetDay = $subscriber->billing_cycle_day ?: (int) $baseDate->format('j');

            // Advance months matching maXim calcTotal logic
            $newExpiry = $baseDate->copy()->addMonthsNoOverflow($months);
            $daysInMonth = (int) $newExpiry->format('t');
            $newExpiry->day(min($targetDay, $daysInMonth));

            // 4. Update balance: + paidAmount - totalCharge
            $newBalance = (float) $subscriber->balance + $paidAmount - $totalCharge;

            $subscriber->update([
                'expiry_date' => $newExpiry,
                'status' => 'active',
                'is_locked' => false,
                'grace_until' => null,
                'balance' => $newBalance,
            ]);

            $this->refresh();

            return $payment;
        });
    }

    /**
     * Receive subscription payment and credit customer account.
     */
    public function receivePayment(
        float $amount,
        string $paymentMethod = 'cash',
        ?string $receiptNo = null,
        ?string $receivedBy = null,
        ?string $remarks = null,
        ?int $invoiceId = null,
        float $discount = 0.0,
        ?int $collectorId = null
    ): Payment {
        return DB::transaction(function () use ($amount, $paymentMethod, $receiptNo, $receivedBy, $remarks, $invoiceId, $discount, $collectorId): Payment {
            $effectiveCredit = $amount + $discount;

            if (! $invoiceId) {
                $openInvoice = $this->invoices()->where('status', 'unpaid')->latest()->first();
                if ($openInvoice) {
                    $invoiceId = $openInvoice->id;
                } else {
                    $invNumber = 'INV-'.date('Ym').'-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT).'-'.mt_rand(100, 999);
                    $openInvoice = Invoice::create([
                        'invoice_number' => $invNumber,
                        'subscriber_id' => $this->id,
                        'package_id' => $this->package_id,
                        'amount' => $effectiveCredit,
                        'due_date' => now(),
                        'status' => 'paid',
                        'paid_at' => now(),
                        'notes' => 'Direct payment collection invoice',
                    ]);
                    $invoiceId = $openInvoice->id;
                }
            }

            $trxId = $receiptNo ?: ('RCV-'.strtoupper(bin2hex(random_bytes(4))));
            $payment = Payment::create([
                'invoice_id' => $invoiceId,
                'subscriber_id' => $this->id,
                'amount' => $amount,
                'discount' => $discount,
                'payment_method' => strtolower($paymentMethod),
                'transaction_id' => $trxId,
                'receipt_no' => $receiptNo,
                'received_by' => $receivedBy ?? 'Staff',
                'collector_id' => $collectorId,
                'payment_date' => now(),
                'notes' => $remarks ?? 'Subscription payment received',
            ]);

            // Credit to customer balance
            $this->increment('balance', $effectiveCredit);

            // Settle open unpaid invoice if one exists
            if ($invoiceId) {
                $inv = Invoice::find($invoiceId);
                if ($inv && $inv->status === 'unpaid') {
                    $totalPaid = Payment::where('invoice_id', $invoiceId)->sum('amount');
                    $totalDiscount = Payment::where('invoice_id', $invoiceId)->sum('discount');
                    if (($totalPaid + $totalDiscount) >= $inv->amount) {
                        $inv->update(['status' => 'paid', 'paid_at' => now()]);
                    }
                }
            }

            return $payment;
        });
    }

    /**
     * Change subscriber internet package and push profile to MikroTik.
     */
    public function changePackage(Package $newPackage, ?MikrotikService $mikrotik = null): void
    {
        $zone = $this->prepaidBillingZone();
        if ($zone && ! Package::availableForZone($zone)->whereKey($newPackage->id)->exists()) {
            throw ValidationException::withMessages(['package_id' => 'This package is unavailable for the reseller.']);
        }

        $this->update([
            'package_id' => $newPackage->id,
        ]);

        if ($mikrotik && $this->router) {
            $profile = ($this->is_locked || $this->status === 'expired' || $this->isExpired())
                ? 'Expired'
                : $newPackage->mikrotik_profile;

            $mikrotik->syncSecret(
                router: $this->router,
                username: $this->pppoe_username,
                password: $this->pppoe_password,
                profile: $profile,
                comment: "Exp: {$this->expiry_date?->format('Y-m-d')} | Pkg: {$newPackage->name}",
                disabled: $this->status === 'disabled'
            );
        }
    }

    /**
     * Toggle lock status on customer account.
     */
    public function toggleLock(?MikrotikService $mikrotik = null): bool
    {
        $mikrotik = $mikrotik ?? app(MikrotikService::class);
        $newLockState = ! $this->is_locked;

        if ($this->router) {
            if ($newLockState) {
                // When locked: change profile to Expired on MikroTik and remove active session
                $mikrotik->setSecretProfile($this->router, $this->pppoe_username, 'Expired', false);
                $mikrotik->dropActiveSession($this->router, $this->pppoe_username);
            } else {
                // When unlocked: restore package profile on MikroTik and drop active session so customer reconnects
                $packageProfile = $this->package?->mikrotik_profile ?? 'default';
                $isDisabled = ($this->status === 'disabled');
                $mikrotik->setSecretProfile($this->router, $this->pppoe_username, $packageProfile, $isDisabled);
                $mikrotik->dropActiveSession($this->router, $this->pppoe_username);
            }
        }

        $this->update([
            'is_locked' => $newLockState,
        ]);

        return $newLockState;
    }

    /**
     * Apply monthly discount.
     */
    public function addDiscount(float $discount): void
    {
        $this->update([
            'monthly_discount' => $discount,
        ]);
    }
}
