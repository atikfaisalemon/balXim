<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorInvoice extends Model
{
    protected $fillable = [
        'vendor_name',
        'invoice_for',
        'invoice_amount',
        'paid_amount',
        'due_amount',
        'status',
        'due_date',
        'remarks',
    ];

    protected $casts = [
        'invoice_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'due_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (VendorInvoice $inv) {
            $inv->due_amount = max(0.0, (float) $inv->invoice_amount - (float) ($inv->paid_amount ?? 0));
            if ($inv->due_amount <= 0) {
                $inv->status = 'Paid';
            } elseif ($inv->paid_amount > 0) {
                $inv->status = 'Partial';
            } else {
                $inv->status = 'Unpaid';
            }
        });
    }
}
