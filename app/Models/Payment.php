<?php

namespace App\Models;

use App\Services\AccountingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class Payment extends Model
{
    protected $fillable = [
        'invoice_id',
        'subscriber_id',
        'amount',
        'discount',
        'payment_method',
        'is_credit',
        'transaction_id',
        'receipt_no',
        'received_by',
        'collector_id',
        'payment_date',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'is_credit' => 'boolean',
        'payment_date' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (Payment $payment) {
            try {
                app(AccountingService::class)->syncPaymentCollection($payment);
            } catch (\Throwable $e) {
                Log::warning('Accounting sync failed for payment: '.$e->getMessage());
            }
        });
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function collector()
    {
        return $this->belongsTo(User::class, 'collector_id');
    }
}
