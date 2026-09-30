<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsProvider extends Model
{
    protected $fillable = [
        'name',
        'provider_type',
        'api_url',
        'api_key',
        'sender_id',
        'rate_per_sms',
        'balance',
        'is_active',
    ];

    protected $casts = [
        'rate_per_sms' => 'decimal:4',
        'balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function deductBalance(int $count = 1): void
    {
        $cost = (float) $this->rate_per_sms * $count;
        $this->decrement('balance', $cost);
    }

    public function topUp(float $amount): void
    {
        $this->increment('balance', $amount);
    }
}
