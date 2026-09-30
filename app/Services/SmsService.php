<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SmsLog;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Log;

class SmsService
{
    /**
     * Dispatch SMS and record into log.
     */
    public function send(string $phone, string $message, ?Subscriber $subscriber = null): SmsLog
    {
        // In production, invoke third-party SMS Gateway (e.g. Greenweb, SSL Wireless, Elitbuzz, Twilio)
        Log::info("SMS to {$phone}: {$message}");

        return SmsLog::create([
            'subscriber_id' => $subscriber?->id,
            'phone' => $phone,
            'message' => $message,
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Send billing due reminder SMS.
     */
    public function sendBillingReminder(Subscriber $subscriber, Invoice $invoice): SmsLog
    {
        $message = "Dear {$subscriber->name}, your internet bill of ৳{$invoice->amount} (Inv: {$invoice->invoice_number}) is due on {$invoice->due_date->format('d M Y')}. Please pay to avoid service interruption.";

        return $this->send($subscriber->phone, $message, $subscriber);
    }

    /**
     * Send payment confirmation receipt SMS.
     */
    public function sendPaymentReceipt(Payment $payment): SmsLog
    {
        $subscriber = $payment->subscriber;
        $expiry = $subscriber->expiry_date ? $subscriber->expiry_date->format('d M Y') : 'N/A';
        $method = strtoupper($payment->payment_method);
        $txn = $payment->transaction_id ? " (Txn: {$payment->transaction_id})" : '';

        $message = "Dear {$subscriber->name}, received payment of ৳{$payment->amount} via {$method}{$txn}. Your account is now ACTIVE until {$expiry}. Thank you!";

        return $this->send($subscriber->phone, $message, $subscriber);
    }

    /**
     * Send service disconnection notice SMS.
     */
    public function sendCutoffAlert(Subscriber $subscriber): SmsLog
    {
        $message = "Dear {$subscriber->name}, your internet connection ({$subscriber->pppoe_username}) has expired and is temporarily disconnected. Please recharge to restore service instantly.";

        return $this->send($subscriber->phone, $message, $subscriber);
    }
}
