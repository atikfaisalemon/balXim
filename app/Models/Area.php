<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Area extends Model
{
    use HasFactory;

    protected $fillable = [
        'zone_id',
        'name',
        'code',
        'description',
    ];

    protected static function booted(): void
    {
        static::creating(function (Area $area): void {
            if ($area->zone_id === null && Auth::check() && ! Auth::user()->isMainPop()) {
                $area->zone_id = Auth::user()->operatorZone()?->id;
            }
        });
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function subscribers(): HasMany
    {
        return $this->hasMany(Subscriber::class);
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isMainPop()) {
            return $query->whereNull('zone_id');
        }

        $zoneId = $user->operatorZone()?->id;
        if ($zoneId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('zone_id', $zoneId);
    }
}
