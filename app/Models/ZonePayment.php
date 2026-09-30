<?php

namespace App\Models;

use App\Services\AccountingService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class ZonePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'zone_id',
        'amount',
        'payment_date',
        'payment_method',
        'receipt_number',
        'cheque_number',
        'cheque_bank',
        'bank_name',
        'cash_bank_account_id',
        'cheque_date',
        'cheque_type',
        'received_by',
        'entry_by',
        'remarks',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'cheque_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::created(function (ZonePayment $zonePayment) {
            try {
                app(AccountingService::class)->syncZonePaymentCollection($zonePayment);

                // If cheque info is present, record in cheque register
                if (! empty($zonePayment->cheque_number)) {
                    ChequeRecord::create([
                        'customer_name' => $zonePayment->zone?->name ?? 'Zone',
                        'bank_name' => $zonePayment->bank_name ?? ($zonePayment->cheque_bank ?? 'N/A'),
                        'cheque_no' => $zonePayment->cheque_number,
                        'cheque_date' => $zonePayment->cheque_date ?? now()->toDateString(),
                        'received_date' => $zonePayment->payment_date ? $zonePayment->payment_date->toDateString() : now()->toDateString(),
                        'amount' => $zonePayment->amount,
                        'status' => 'received',
                        'remarks' => $zonePayment->remarks,
                        'pop_id' => $zonePayment->zone?->pop_id,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Accounting sync failed for zone payment: '.$e->getMessage());
            }
        });
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(CashBankAccount::class, 'cash_bank_account_id');
    }
}
