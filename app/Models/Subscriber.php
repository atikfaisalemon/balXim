<?php

namespace App\Models;

use App\Services\MikrotikService;
use Illuminate\Database\Eloquent\Model;

class Subscriber extends Model
{
    public const CONNECTION_TYPES = [
        'home_pppoe' => 'Home (PPPoE)',
        'office_pppoe' => 'Office (PPPoE)',
        'mess_pppoe' => 'Mess (PPPoE)',
        'static_ip' => 'Static IP',
    ];

    protected $fillable = [
        'customer_id',
        'name',
        'phone',
        'nid_number',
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
        'balance' => 'decimal:2',
        'monthly_discount' => 'decimal:2',
        'billing_cycle_day' => 'integer',
        'grace_period_days' => 'integer',
        'is_locked' => 'boolean',
        'is_free' => 'boolean',
        'is_vip' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Subscriber $subscriber) {
            // Auto-sync POP and Zone / SDT relationship (maXim billing model)
            if (! empty($subscriber->zone_id) && empty($subscriber->pop_id)) {
                $popId = Zone::where('id', $subscriber->zone_id)->value('pop_id')
                    ?? Pop::where('zone_id', $subscriber->zone_id)->value('id');
                if ($popId) {
                    $subscriber->pop_id = $popId;
                }
            } elseif (! empty($subscriber->pop_id) && empty($subscriber->zone_id)) {
                $zoneId = Pop::where('id', $subscriber->pop_id)->value('zone_id');
                if ($zoneId) {
                    $subscriber->zone_id = $zoneId;
                }
            }

            // Ensure every subscriber always belongs to a POP (defaults to Main POP)
            if (empty($subscriber->pop_id)) {
                $mainPopId = Pop::where('is_main', true)->value('id') ?? Pop::first()?->id;
                if ($mainPopId) {
                    $subscriber->pop_id = $mainPopId;
                }
            }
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

    public function scopeVip($query)
    {
        return $query->where('is_vip', true);
    }

    public function scopeFree($query)
    {
        return $query->where('is_free', true);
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
        ?int $months = null
    ): Payment {
        $package = $this->package;
        $months = $months ?: (int) max(1, round($days / ($package?->validity_days ?: 30)));
        $monthlyRate = (float) ($package?->price ?? 500);
        $totalCharge = max(0.0, ($months * $monthlyRate) - $discount);

        if ($isCredit || strtolower($paymentMethod) === 'credit') {
            $paidAmount = 0.0;
            $isCredit = true;
            $paymentMethod = 'credit';
        }

        // 1. Generate Invoice for this renewal cycle
        $invNumber = 'INV-'.date('Ym').'-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT).'-'.mt_rand(100, 999);
        $invoice = Invoice::create([
            'invoice_number' => $invNumber,
            'subscriber_id' => $this->id,
            'package_id' => $package?->id,
            'amount' => $totalCharge,
            'due_date' => now()->addDays(3),
            'status' => ($paidAmount >= $totalCharge && $totalCharge > 0) ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid'),
            'paid_at' => ($paidAmount >= $totalCharge && $totalCharge > 0) ? now() : null,
            'notes' => "Recharge for {$months} month(s) ({$days} days)".($isCredit ? ' [CREDIT/DUE]' : '').($remarks ? " | {$remarks}" : ''),
        ]);

        // 2. Create Payment record
        $trxId = 'REC-'.strtoupper(bin2hex(random_bytes(4)));
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'subscriber_id' => $this->id,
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
        $baseDate = ($this->expiry_date && $this->expiry_date->isFuture()) ? $this->expiry_date->copy() : now();
        $targetDay = $this->billing_cycle_day ?: (int) $baseDate->format('j');

        // Advance months matching maXim calcTotal logic
        $newExpiry = $baseDate->copy()->addMonthsNoOverflow($months);
        $daysInMonth = (int) $newExpiry->format('t');
        $newExpiry->day(min($targetDay, $daysInMonth));

        // 4. Update balance: + paidAmount - totalCharge
        $newBalance = (float) $this->balance + $paidAmount - $totalCharge;

        $this->update([
            'expiry_date' => $newExpiry,
            'status' => 'active',
            'is_locked' => false,
            'grace_until' => null,
            'balance' => $newBalance,
        ]);

        return $payment;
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
    }

    /**
     * Change subscriber internet package and push profile to MikroTik.
     */
    public function changePackage(Package $newPackage, ?MikrotikService $mikrotik = null): void
    {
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
