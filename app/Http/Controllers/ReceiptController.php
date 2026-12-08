<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Subscriber;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class ReceiptController extends Controller
{
    /**
     * Display printable invoice / money receipt.
     */
    public function printInvoice(Invoice $invoice): View
    {
        $this->authorizeReceipt($invoice->subscriber_id, 'view_customer_invoice');

        return $this->renderReceipt($invoice);
    }

    /**
     * Display receipt from a specific payment.
     */
    public function printPayment(Payment $payment): View
    {
        $this->authorizeReceipt($payment->subscriber_id, 'print_customer_receipt');
        abort_unless($payment->invoice, 404);

        return $this->renderReceipt($payment->invoice);
    }

    private function renderReceipt(Invoice $invoice): View
    {
        $invoice->load(['subscriber', 'package', 'payments']);

        return view('invoices.receipt', compact('invoice'));
    }

    private function authorizeReceipt(int $subscriberId, string $permission): void
    {
        $user = Auth::user();
        abort_unless($user
            ? $user->hasAnyActionPermission($permission, 'view_reports')
                && Subscriber::visibleTo($user)->whereKey($subscriberId)->exists()
            : request()->hasValidSignature(), 404);
    }
}
