<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Voucher extends Model
{
    protected $fillable = [
        'voucher_no',
        'voucher_type',
        'date',
        'amount',
        'from_account_id',
        'to_account_id',
        'account_head_id',
        'created_by',
        'approved_by',
        'checked_by',
        'status',
        'category',
        'description',
        'pop_id',
        'subscriber_id',
        'corporate_invoice_id',
        'zone_id',
    ];

    protected $casts = [
        'date' => 'datetime',
        'amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Voucher $voucher) {
            if (empty($voucher->voucher_no)) {
                $datePrefix = date('Ymd');
                $random = strtoupper(Str::random(4));
                $voucher->voucher_no = "VCH-{$datePrefix}-{$random}";
            }
        });
    }

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(CashBankAccount::class, 'from_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(CashBankAccount::class, 'to_account_id');
    }

    public function accountHead(): BelongsTo
    {
        return $this->belongsTo(AccountHead::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function scopeRaw(Builder $query): Builder
    {
        return $query->where('status', 'raw');
    }

    public function scopeChecked(Builder $query): Builder
    {
        return $query->where('status', 'checked');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function check(?User $by = null): void
    {
        $this->update([
            'status' => 'checked',
            'checked_by' => $by?->id,
        ]);
    }

    public function approve(?User $by = null): void
    {
        $this->update([
            'status' => 'approved',
            'approved_by' => $by?->id,
        ]);
    }
}
