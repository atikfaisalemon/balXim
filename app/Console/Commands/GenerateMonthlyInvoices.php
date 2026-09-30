<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Subscriber;
use App\Services\BillingService;
use App\Services\SmsService;
use Illuminate\Console\Command;

class GenerateMonthlyInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'isp:generate-invoices {--notify : Send billing reminder SMS to subscribers}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate monthly billing invoices for subscribers who do not have an open unpaid invoice.';

    /**
     * Execute the console command.
     */
    public function handle(BillingService $billingService, SmsService $smsService): int
    {
        $shouldNotify = (bool) $this->option('notify');

        $this->info('Generating monthly billing invoices...');

        $subscribers = Subscriber::where('status', '!=', 'disabled')
            ->where('is_free', false)
            ->with(['package'])
            ->get();

        $generatedCount = 0;

        foreach ($subscribers as $subscriber) {
            // Check if user already has an unpaid invoice
            $hasUnpaid = Invoice::where('subscriber_id', $subscriber->id)
                ->where('status', 'unpaid')
                ->exists();

            if (! $hasUnpaid && $subscriber->package) {
                $invoice = $billingService->generateInvoice($subscriber);
                $generatedCount++;

                if ($shouldNotify) {
                    $smsService->sendBillingReminder($subscriber, $invoice);
                }

                $this->line("Invoice #{$invoice->invoice_number} created for {$subscriber->name} (৳{$invoice->amount})");
            }
        }

        $this->info("Successfully generated {$generatedCount} new invoice(s).");

        return Command::SUCCESS;
    }
}
