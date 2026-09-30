<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OltTrap extends Model
{
    protected $fillable = [
        'olt_id',
        'onu_id',
        'pon_port',
        'trap_type',
        'severity',
        'info',
        'mac_address',
        'serial_number',
        'is_online',
        'occurred_at',
        'resolved_at',
    ];

    protected $casts = [
        'is_online' => 'boolean',
        'occurred_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function olt(): BelongsTo
    {
        return $this->belongsTo(Olt::class);
    }

    public function onu(): BelongsTo
    {
        return $this->belongsTo(Onu::class);
    }
}
