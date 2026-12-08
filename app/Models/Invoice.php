<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'subscriber_id',
        'package_id',
        'billed_zone_id',
        'zone_wholesale_amount',
        'amount',
        'due_date',
        'status',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'zone_wholesale_amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_at' => 'datetime',
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function billedZone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'billed_zone_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function outstandingAmount(): float
    {
        $received = $this->payments()->selectRaw('COALESCE(SUM(amount + COALESCE(discount, 0)), 0) AS received')->value('received');

        return max(0.0, round((float) $this->amount - (float) $received, 2));
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOverdue(): bool
    {
        return $this->status === 'unpaid' && $this->due_date->isPast();
    }
}
