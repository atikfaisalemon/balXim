<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscriber;
use App\Models\Zone;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(
        protected MikrotikService $mikrotik,
        protected SmsService $sms
    ) {}

    /** @param array<string, mixed> $data */
    public function registerSubscriber(array $data, ?Zone $zone, float $initialPayment = 0): Subscriber
    {
        return DB::transaction(function () use ($data, $zone, $initialPayment): Subscriber {
            if (auth()->user()?->isMainPop()) {
                $zone = null;
            } else {
                $zone ??= isset($data['zone_id'])
                    ? Zone::query()->findOrFail($data['zone_id'])
                    : Subscriber::zoneForPop($data['pop_id'] ?? null);
            }
            $package = Package::query()->availableForZone($zone)->find($data['package_id']);
            if (! $package) {
                throw ValidationException::withMessages(['data.package_id' => 'This package is unavailable for the reseller.']);
            }

            if ($zone?->getSetting('new_conn_expired') === 'YES' && $initialPayment <= 0) {
                $data['status'] = 'expired';
            }

            $activating = ($data['status'] ?? 'active') === 'active' && empty($data['is_free']) && empty($data['is_locked']);
            $wholesale = $initialPayment <= 0 && $activating ? $zone?->debitRecharge($package->id, 1, initialActivation: true) : null;

            $subscriber = Subscriber::create($data);

            if ($initialPayment > 0) {
                $subscriber->recharge(
                    days: $package->validity_days ?: 30,
                    paidAmount: $initialPayment,
                    remarks: 'Initial Quick Registration Payment',
                    initialActivation: true,
                );
            } elseif ($wholesale) {
                $this->generateInvoice($subscriber)->update($wholesale);
            }

            return $subscriber;
        });
    }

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
            $invoice->refreshForUpdate();
            $outstanding = $invoice->outstandingAmount();
            if ($invoice->isPaid() || $invoice->status === 'cancelled' || $amount < 0.01
                || round($amount, 2) !== $amount || $amount > $outstanding) {
                throw ValidationException::withMessages(['amount' => 'Enter a payment up to the remaining amount on an open invoice.']);
            }

            $subscriber = Subscriber::query()->lockForUpdate()->findOrFail($invoice->subscriber_id);
            $package = $invoice->package;
            $settled = $amount === $outstanding;
            $extend = $settled && $invoice->billed_zone_id === null;
            $wholesale = $extend ? $subscriber->prepaidBillingZone()?->debitRecharge($package?->id, 1) : null;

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
                'status' => $settled ? 'paid' : 'partial',
                'paid_at' => $settled ? now() : null,
                ...($wholesale ?? []),
            ]);

            if ($extend) {
                $validityDays = $package?->validity_days ?? 30;
                $currentExpiry = $subscriber->expiry_date;
                $baseDate = ($currentExpiry && $currentExpiry->isFuture()) ? $currentExpiry : now();

                $subscriber->update([
                    'expiry_date' => $baseDate->copy()->addDays($validityDays),
                    'status' => 'active',
                ]);
            }

            // 4. Dispatch SMS notification
            $this->sms->sendPaymentReceipt($payment);

            return $payment;
        });
    }
}
