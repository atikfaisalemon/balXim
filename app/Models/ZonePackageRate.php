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
        'is_enabled',
    ];

    protected $casts = [
        'custom_price' => 'decimal:2',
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
}
