<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduledAction extends Model
{
    protected $fillable = [
        'subscriber_id',
        'action',
        'scheduled_date',
        'status',
        'remarks',
        'entry_by',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
    ];

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function entryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entry_by');
    }
}
