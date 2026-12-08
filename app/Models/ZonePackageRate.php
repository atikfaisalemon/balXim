<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZonePackageRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'zone_id',
        'package_id',
        'custom_price',
        'vat_percent',
        'one_time_charge',
        'is_enabled',
    ];

    protected $casts = [
        'custom_price' => 'decimal:2',
        'vat_percent' => 'decimal:2',
        'one_time_charge' => 'decimal:2',
        'is_enabled' => 'boolean',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function baseAmount(): float
    {
        return round((float) $this->custom_price / (1 + (float) $this->vat_percent / 100), 2);
    }

    public function vatAmount(): float
    {
        return round((float) $this->custom_price - $this->baseAmount(), 2);
    }
}
