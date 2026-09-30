<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CorporatePackage extends Model
{
    protected $fillable = [
        'name',
        'bandwidth_cir',
        'rate_type',
        'price',
        'unit',
        'frequency',
        'remarks',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
