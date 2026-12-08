<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CorporateInvoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'subscriber_id',
        'invoice_for_month',
        'amount',
        'vat_amount',
        'total_amount',
        'paid_amount',
        'due_amount',
        'payment_terms',
        'status',
        'due_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'due_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (CorporateInvoice $inv) {
            if (empty($inv->invoice_number)) {
                $last = static::latest('id')->first();
                $seq = $last ? ($last->id + 1) : 1;
                $inv->invoice_number = 'C-INV-'.date('Ym').'-'.str_pad($seq, 4, '0', STR_PAD_LEFT);
            }
            if (empty($inv->total_amount)) {
                $inv->total_amount = (float) $inv->amount + (float) $inv->vat_amount;
            }
            if (! isset($inv->due_amount)) {
                $inv->due_amount = (float) $inv->total_amount - (float) ($inv->paid_amount ?? 0);
            }
        });
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Voucher::class)->where('voucher_type', 'receipt');
    }
}
