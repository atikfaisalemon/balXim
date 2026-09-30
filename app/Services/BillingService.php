<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Subscriber;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function __construct(
        protected MikrotikService $mikrotik,
        protected SmsService $sms
    ) {}

    /**
     * Generate an invoice for a subscriber.
     */
    public function generateInvoice(Subscriber $subscriber): Invoice
    {
        $package = $subscriber->package;
        $invNumber = 'INV-'.date('Ym').'-'.str_pad((string) $subscriber->id, 4, '0', STR_PAD_LEFT).'-'.mt_rand(100, 999);

        return Invoice::create([
            'invoice_number' => $invNumber,
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'amount' => $package->price,
            'due_date' => $subscriber->expiry_date ? $subscriber->expiry_date->copy()->startOfDay() : now()->addDays(3),
            'status' => 'unpaid',
            'notes' => "Monthly bill for {$package->name} ({$subscriber->pppoe_username})",
        ]);
    }

    /**
     * Settle an invoice by recording a payment, extending validity, and unblocking the router.
     */
    public function collectPayment(
        Invoice $invoice,
        float $amount,
        string $method = 'cash',
        ?string $transactionId = null,
        ?string $receivedBy = null,
        ?string $notes = null
    ): Payment {
        return DB::transaction(function () use ($invoice, $amount, $method, $transactionId, $receivedBy, $notes) {
            $subscriber = $invoice->subscriber;
            $package = $invoice->package;

            // 1. Record Payment
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'subscriber_id' => $subscriber->id,
                'amount' => $amount,
                'payment_method' => strtolower($method),
                'transaction_id' => $transactionId,
                'received_by' => $receivedBy,
                'payment_date' => now(),
                'notes' => $notes,
            ]);

            // 2. Mark Invoice as Paid
            $invoice->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            // 3. Extend Subscriber Validity and Reactivate
            $validityDays = $package?->validity_days ?? 30;
            $currentExpiry = $subscriber->expiry_date;
            $baseDate = ($currentExpiry && $currentExpiry->isFuture()) ? $currentExpiry : now();
            $newExpiry = $baseDate->copy()->addDays($validityDays);

            $subscriber->update([
                'expiry_date' => $newExpiry,
                'status' => 'active',
            ]);

            // 4. Dispatch SMS notification
            $this->sms->sendPaymentReceipt($payment);

            return $payment;
        });
    }
}
