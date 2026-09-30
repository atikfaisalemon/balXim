<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LedgerEntry extends Model
{
    protected $fillable = [
        'voucher_id',
        'account_head_id',
        'cash_bank_account_id',
        'user_id',
        'subscriber_id',
        'zone_id',
        'payment_id',
        'zone_payment_id',
        'date',
        'debit',
        'credit',
        'balance',
        'description',
        'entry_by',
        'pop_id',
    ];

    protected $casts = [
        'date' => 'datetime',
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function accountHead(): BelongsTo
    {
        return $this->belongsTo(AccountHead::class);
    }

    public function cashBankAccount(): BelongsTo
    {
        return $this->belongsTo(CashBankAccount::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function zonePayment(): BelongsTo
    {
        return $this->belongsTo(ZonePayment::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }
}
