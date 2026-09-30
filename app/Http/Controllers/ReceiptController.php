<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Contracts\View\View;

class ReceiptController extends Controller
{
    /**
     * Display printable invoice / money receipt.
     */
    public function printInvoice(Invoice $invoice): View
    {
        $invoice->load(['subscriber', 'package', 'payments']);

        return view('invoices.receipt', compact('invoice'));
    }

    /**
     * Display receipt from a specific payment.
     */
    public function printPayment(Payment $payment): View
    {
        $invoice = $payment->invoice;
        $invoice->load(['subscriber', 'package', 'payments']);

        return view('invoices.receipt', compact('invoice'));
    }
}
