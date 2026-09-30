<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MobileBankingLog extends Model
{
    protected $fillable = [
        'gateway',
        'channel',
        'trx_id',
        'sender_number',
        'amount',
        'subscriber_id',
        'customer_username',
        'pop_id',
        'zone_id',
        'status',
        'remarks',
        'ref',
        'payload',
        'received_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payload' => 'array',
        'received_at' => 'datetime',
    ];

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
