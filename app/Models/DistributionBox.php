<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DistributionBox extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'zone_id',
        'pop_id',
        'thana',
        'location_details',
        'capacity_ports',
        'status',
        'notes',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function subscribers(): HasMany
    {
        return $this->hasMany(Subscriber::class, 'box_id');
    }

    public function getUsedPortsCountAttribute(): int
    {
        return $this->subscribers()->count();
    }

    public function getAvailablePortsCountAttribute(): int
    {
        return max(0, $this->capacity_ports - $this->used_ports_count);
    }
}
