<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankMapping extends Model
{
    protected $fillable = [
        'cash_bank_account_id',
        'user_id',
        'can_deposit',
        'can_withdraw',
    ];

    protected $casts = [
        'can_deposit' => 'boolean',
        'can_withdraw' => 'boolean',
    ];

    public function cashBankAccount(): BelongsTo
    {
        return $this->belongsTo(CashBankAccount::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
