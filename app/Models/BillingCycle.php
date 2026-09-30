<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingCycle extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'cycle_day',
        'type',
        'is_active',
        'description',
    ];

    protected $casts = [
        'cycle_day' => 'integer',
        'is_active' => 'boolean',
    ];

    public function subscribers(): HasMany
    {
        return $this->hasMany(Subscriber::class, 'billing_cycle_day', 'cycle_day');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
