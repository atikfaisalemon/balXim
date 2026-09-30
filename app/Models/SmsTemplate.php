<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsTemplate extends Model
{
    protected $fillable = [
        'name',
        'type',
        'message',
        'is_unicode',
        'is_active',
    ];

    protected $casts = [
        'is_unicode' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Render template placeholders for a customer and billing amount.
     */
    public function render(Subscriber $subscriber, float $amount = 0.0): string
    {
        $replacements = [
            '#CUSTOMER_ID#' => $subscriber->customer_id ?? $subscriber->pppoe_username ?? '',
            '#USERNAME#' => $subscriber->pppoe_username ?? '',
            '#NAME#' => $subscriber->name ?? '',
            '#EXPIRY_DATE#' => $subscriber->expiry_date?->format('d-M-Y') ?? '',
            '#EXPIRY_DATE-1#' => $subscriber->expiry_date?->copy()->subDay()->format('d-M-Y') ?? '',
            '#AMOUNT#' => number_format($amount, 2),
            '#BALANCE#' => number_format((float) $subscriber->balance, 2),
            '#DUE+RATE#' => number_format($subscriber->due_amount + $subscriber->net_monthly_bill, 2),
            '#PACKAGE#' => $subscriber->package?->name ?? '',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $this->message);
    }
}
