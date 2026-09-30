<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsSetting extends Model
{
    protected $fillable = [
        'pop_id',
        'billing_alert_enabled',
        'billing_alert_days_before',
        'billing_alert_template',
        'payment_alert_enabled',
        'payment_alert_template',
        'welcome_alert_enabled',
        'welcome_alert_template',
        'ticket_open_alert_enabled',
        'ticket_open_alert_template',
        'ticket_close_alert_enabled',
        'ticket_close_alert_template',
    ];

    protected $casts = [
        'billing_alert_enabled' => 'boolean',
        'payment_alert_enabled' => 'boolean',
        'welcome_alert_enabled' => 'boolean',
        'ticket_open_alert_enabled' => 'boolean',
        'ticket_close_alert_enabled' => 'boolean',
        'billing_alert_days_before' => 'integer',
    ];

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }
}
