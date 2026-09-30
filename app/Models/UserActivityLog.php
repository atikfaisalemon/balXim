<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'subscriber_id',
        'action',
        'module',
        'remarks',
        'balance',
        'rate',
        'amount',
        'old_value',
        'new_value',
        'pop_id',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'rate' => 'decimal:2',
        'amount' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }
}
