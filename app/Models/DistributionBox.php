<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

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

    protected static function booted(): void
    {
        static::creating(function (DistributionBox $box): void {
            if ($box->zone_id === null && Auth::check() && ! Auth::user()->isMainPop()) {
                $box->zone_id = Auth::user()->operatorZone()?->id;
            }
        });
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isMainPop()) {
            return $query->whereNull('zone_id');
        }

        $zone = $user->operatorZone();
        if (! $zone) {
            return $query->whereRaw('1 = 0');
        }

        $popIds = $zone->customerPops()->pluck('id');

        return $query->where(function (Builder $q) use ($zone, $popIds): void {
            $q->where('zone_id', $zone->id)
                ->orWhere(function (Builder $popQ) use ($popIds): void {
                    $popQ->whereNull('zone_id')->whereIn('pop_id', $popIds);
                });
        });
    }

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
