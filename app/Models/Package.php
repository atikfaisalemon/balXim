<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = [
        'name',
        'price',
        'download_speed',
        'upload_speed',
        'mikrotik_profile',
        'validity_days',
        'is_active',
        'description',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'validity_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeAvailableForZone(Builder $query, ?Zone $zone): Builder
    {
        return $query->when($zone, fn (Builder $query, Zone $zone): Builder => $query->whereIn('id',
            $zone->packageRates()->where('is_enabled', true)->select('package_id')
        ));
    }

    public function subscribers()
    {
        return $this->hasMany(Subscriber::class);
    }
}
