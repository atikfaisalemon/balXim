<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MobileBankingLog extends Model
{
    protected $fillable = [
        'gateway',
        'channel',
        'trx_id',
        'sender_number',
        'amount',
        'subscriber_id',
        'customer_username',
        'pop_id',
        'zone_id',
        'status',
        'remarks',
        'ref',
        'payload',
        'received_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payload' => 'array',
        'received_at' => 'datetime',
    ];

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isMainPop()) {
            return $query;
        }

        $zone = $user->operatorZone();
        if (! $zone) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn (Builder $logs): Builder => $logs
            ->whereHas('subscriber', fn (Builder $subscriber): Builder => $subscriber->forZone($zone))
            ->orWhere(fn (Builder $unlinked): Builder => $unlinked->whereNull('subscriber_id')
                ->where(fn (Builder $owner): Builder => $owner->where('zone_id', $zone->id)
                    ->orWhere(fn (Builder $legacy): Builder => $legacy->whereNull('zone_id')
                        ->whereIn('pop_id', $zone->customerPops()->select('id'))))));
    }
}
