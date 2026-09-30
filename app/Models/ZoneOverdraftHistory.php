<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZoneOverdraftHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'zone_id',
        'old_od',
        'new_od',
        'od_after_withdraw',
        'withdraw_date',
        'done_by',
        'remarks',
    ];

    protected $casts = [
        'old_od' => 'decimal:2',
        'new_od' => 'decimal:2',
        'od_after_withdraw' => 'decimal:2',
        'withdraw_date' => 'date',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
