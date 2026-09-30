<?php

namespace Tests\Feature;

use App\Models\CorporateInvoice;
use App\Models\CorporatePackage;
use App\Models\Pop;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorporateModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_can_create_corporate_package(): void
    {
        $pkg = CorporatePackage::create([
            'name' => '50 Mbps Dedicated B2B',
            'bandwidth_cir' => '50 Mbps',
            'rate_type' => 'Monthly',
            'price' => 22000.00,
            'unit' => 'Mbps',
            'frequency' => 'Monthly',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('corporate_packages', [
            'name' => '50 Mbps Dedicated B2B',
            'price' => 22000.00,
        ]);
    }

    public function test_can_create_corporate_customer_and_invoice(): void
    {
        $mainPop = Pop::where('is_main', true)->first();
        $sub = Subscriber::first();

        $sub->update([
            'is_corporate' => true,
            'company_name' => 'Grameenphone Center Akkelpur',
            'contact_person' => 'Shafiqul Islam',
            'contact_number' => '01711122334',
            'payment_terms' => '30/15',
            'corporate_package_rate' => 10000.00,
        ]);

        $invoice = CorporateInvoice::create([
            'subscriber_id' => $sub->id,
            'invoice_for_month' => '2026-09',
            'amount' => 10000.00,
            'vat_amount' => 500.00,
            'paid_amount' => 0.00,
            'payment_terms' => '30/15',
            'status' => 'unpaid',
            'due_date' => now()->addDays(15),
        ]);

        $this->assertStringStartsWith('C-INV-', $invoice->invoice_number);
        $this->assertEquals(10500.00, $invoice->total_amount);
        $this->assertEquals(10500.00, $invoice->due_amount);
        $this->assertEquals('unpaid', $invoice->status);
    }
}
