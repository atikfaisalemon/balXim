<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesQuery extends Model
{
    protected $fillable = [
        'sq_number',
        'customer_name',
        'mobile',
        'address',
        'connection_type',
        'expected_date',
        'cost',
        'status',
        'details',
        'comments',
        'pop_id',
        'zone_id',
        'assigned_to',
        'entry_by',
    ];

    protected $casts = [
        'expected_date' => 'date',
        'cost' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (SalesQuery $sq) {
            if (empty($sq->sq_number)) {
                $last = static::latest('id')->first();
                $seq = $last ? ($last->id + 1) : 1;
                $sq->sq_number = 'SQ-'.date('Y').'-'.str_pad($seq, 5, '0', STR_PAD_LEFT);
            }
        });
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function entryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entry_by');
    }
}
