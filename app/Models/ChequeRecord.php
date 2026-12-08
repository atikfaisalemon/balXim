<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChequeRecord extends Model
{
    protected $fillable = [
        'customer_name',
        'subscriber_id',
        'zone_payment_id',
        'bank_name',
        'cheque_no',
        'cheque_date',
        'received_date',
        'deposit_date',
        'amount',
        'status',
        'remarks',
        'image_path',
        'cash_bank_account_id',
        'pop_id',
        'created_by',
    ];

    protected $casts = [
        'cheque_date' => 'date',
        'received_date' => 'date',
        'deposit_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function zonePayment(): BelongsTo
    {
        return $this->belongsTo(ZonePayment::class);
    }

    public function cashBankAccount(): BelongsTo
    {
        return $this->belongsTo(CashBankAccount::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
