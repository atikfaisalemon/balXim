<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnauthorizedCustomer extends Model
{
    use HasFactory;

    protected $fillable = [
        'router_id',
        'username',
        'password',
        'profile',
        'service',
        'caller_id',
        'remote_address',
        'local_address',
        'connected_ip',
        'is_disabled',
        'is_online',
        'uptime',
        'last_logout',
        'disconnect_reason',
        'comment',
        'detected_on',
        'last_seen_online',
        'status',
    ];

    protected $casts = [
        'is_disabled' => 'boolean',
        'is_online' => 'boolean',
        'detected_on' => 'datetime',
        'last_seen_online' => 'datetime',
    ];

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function scopeUnauthorized(Builder $query): Builder
    {
        return $query->where('status', 'unauthorized');
    }
}
