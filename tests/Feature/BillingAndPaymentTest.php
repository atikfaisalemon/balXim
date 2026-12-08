<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected Router $router;

    protected Package $package;

    protected Subscriber $subscriber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->router = Router::create([
            'name' => 'Core Gateway',
            'ip_address' => '192.168.1.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $this->package = Package::create([
            'name' => '10M Plan',
            'price' => 600.00,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'mikrotik_profile' => '10M_Profile',
            'validity_days' => 30,
        ]);

        $this->subscriber = Subscriber::create([
            'name' => 'Nasir Uddin',
            'phone' => '01712000000',
            'pppoe_username' => 'nasir_10m',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->subDay(), // Expired
            'status' => 'expired',
        ]);
    }

    public function test_invoice_generation_for_subscriber(): void
    {
        $billingService = app(BillingService::class);
        $invoice = $billingService->generateInvoice($this->subscriber);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'subscriber_id' => $this->subscriber->id,
            'amount' => 600.00,
            'status' => 'unpaid',
        ]);

        $this->assertFalse($invoice->isPaid());
    }

    public function test_collect_payment_settles_invoice_and_reactivates_subscriber(): void
    {
        $billingService = app(BillingService::class);
        $invoice = $billingService->generateInvoice($this->subscriber);

        $payment = $billingService->collectPayment(
            invoice: $invoice,
            amount: 600.00,
            method: 'bkash',
            transactionId: 'BKASH_TRX_9921',
            receivedBy: 'Accountant'
        );

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'subscriber_id' => $this->subscriber->id,
            'amount' => 600.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKASH_TRX_9921',
        ]);

        // Invoice should be marked paid
        $this->assertTrue($invoice->fresh()->isPaid());

        // Subscriber should be reactivated with extended validity
        $this->subscriber->refresh();
        $this->assertEquals('active', $this->subscriber->status);
        $this->assertTrue($this->subscriber->expiry_date->isFuture());

        // SMS log should be created
        $this->assertDatabaseHas('sms_logs', [
            'subscriber_id' => $this->subscriber->id,
            'status' => 'sent',
        ]);
    }

    public function test_partial_payment_preserves_expiry_until_the_invoice_is_paid(): void
    {
        $billingService = app(BillingService::class);
        $invoice = $billingService->generateInvoice($this->subscriber);
        $expiry = $this->subscriber->expiry_date->toDateString();

        $billingService->collectPayment(invoice: $invoice, amount: 200);
        $this->assertSame('partial', $invoice->fresh()->status);
        $this->assertSame(400.0, $invoice->outstandingAmount());
        $this->assertSame($expiry, $this->subscriber->fresh()->expiry_date->toDateString());

        $billingService->collectPayment(invoice: $invoice, amount: 400);

        $this->assertTrue($invoice->fresh()->isPaid());
        $this->assertSame(0.0, $invoice->outstandingAmount());
        $this->assertTrue($this->subscriber->fresh()->expiry_date->isFuture());
    }

    public function test_generate_invoices_command_creates_invoices_for_subscribers(): void
    {
        $this->artisan('isp:generate-invoices')
            ->assertSuccessful();

        $this->assertDatabaseHas('invoices', [
            'subscriber_id' => $this->subscriber->id,
            'status' => 'unpaid',
        ]);
    }

    public function test_admin_can_access_invoice_and_payment_resources(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/invoices')->assertSuccessful();
        $this->actingAs($admin)->get('/admin/payments')->assertSuccessful();
    }
}
