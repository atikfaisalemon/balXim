<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorTicket extends Model
{
    protected $fillable = [
        'ticket_number',
        'vendor_name',
        'topic',
        'assigned_to',
        'details',
        'status',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (VendorTicket $vt) {
            if (empty($vt->ticket_number)) {
                $last = static::latest('id')->first();
                $seq = $last ? ($last->id + 1) : 1;
                $vt->ticket_number = 'VTKT-'.date('Y').'-'.str_pad($seq, 4, '0', STR_PAD_LEFT);
            }
            if (empty($vt->opened_at)) {
                $vt->opened_at = now();
            }
        });
    }
}
