<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Onu extends Model
{
    protected $fillable = [
        'olt_id',
        'subscriber_id',
        'pon_port',
        'onu_id',
        'mac_or_sn',
        'name',
        'last_rx_power',
        'last_tx_power',
        'status',
        'last_checked_at',
        'olt_last_seen_at',
        'olt_telemetry',
    ];

    protected $casts = [
        'onu_id' => 'integer',
        'last_rx_power' => 'decimal:2',
        'last_tx_power' => 'decimal:2',
        'last_checked_at' => 'datetime',
        'olt_last_seen_at' => 'datetime',
        'olt_reported' => 'boolean',
        'olt_telemetry' => 'array',
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function getLaserHealth(): string
    {
        if ($this->last_rx_power === null) {
            return 'unknown';
        }

        $rx = (float) $this->last_rx_power;

        if ($rx >= -23.0 && $rx <= -15.0) {
            return 'good'; // Green (optimal range)
        }

        if ($rx < -23.0 && $rx >= -26.0) {
            return 'warning'; // Yellow (borderline)
        }

        return 'critical'; // Red (loss / high attenuation)
    }
}
