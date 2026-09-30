<?php

namespace Tests\Feature;

use App\Filament\Resources\SubscriberResource\Pages\ListSubscribers;
use App\Models\CashBankAccount;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaximReceivePaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Package $package;

    protected Subscriber $subscriber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Signal Icon Admin',
            'username' => 'signal@icon',
            'role' => 'Super Admin',
        ]);

        $router = Router::create([
            'name' => 'Core Gateway',
            'ip_address' => '192.168.1.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $this->package = Package::create([
            'name' => '15 Mbps',
            'price' => 450.00,
            'download_speed' => '15M',
            'upload_speed' => '15M',
            'mikrotik_profile' => '15M_Profile',
            'validity_days' => 30,
        ]);

        $this->subscriber = Subscriber::create([
            'name' => 'Tomal Bhai',
            'phone' => '01711223344',
            'pppoe_username' => 'tomal@signalicon',
            'pppoe_password' => 'secret123',
            'router_id' => $router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(15),
            'billing_cycle_day' => 10,
            'balance' => -450.00, // Due balance
            'status' => 'active',
        ]);
    }

    public function test_cash_receive_payment_credits_balance_and_creates_payment(): void
    {
        $this->actingAs($this->admin);

        $payment = $this->subscriber->receivePayment(
            amount: 450.00,
            paymentMethod: 'cash',
            receiptNo: 'MR-RCV-101',
            receivedBy: 'Signal Icon',
            remarks: 'Cash collected at office',
            discount: 0.00,
            collectorId: $this->admin->id
        );

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'subscriber_id' => $this->subscriber->id,
            'amount' => 450.00,
            'payment_method' => 'cash',
            'receipt_no' => 'MR-RCV-101',
            'collector_id' => $this->admin->id,
        ]);

        $this->subscriber->refresh();
        $this->assertEquals(0.00, (float) $this->subscriber->balance);
    }

    public function test_receive_payment_with_discount_credits_total(): void
    {
        $this->actingAs($this->admin);

        // Due is 450. Customer pays 400 cash + 50 discount
        $payment = $this->subscriber->receivePayment(
            amount: 400.00,
            paymentMethod: 'cash',
            receiptNo: 'MR-RCV-102',
            receivedBy: $this->admin->name,
            remarks: 'Discount applied',
            discount: 50.00,
            collectorId: $this->admin->id
        );

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'amount' => 400.00,
            'discount' => 50.00,
            'receipt_no' => 'MR-RCV-102',
        ]);

        $this->subscriber->refresh();
        // Balance was -450, credited 400 + 50 = 450 => new balance 0
        $this->assertEquals(0.00, (float) $this->subscriber->balance);
    }

    public function test_livewire_execute_receive_payment_prevents_duplicate_receipt(): void
    {
        $this->actingAs($this->admin);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-001',
            'subscriber_id' => $this->subscriber->id,
            'package_id' => $this->package->id,
            'amount' => 450.00,
            'due_date' => now(),
            'status' => 'paid',
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'subscriber_id' => $this->subscriber->id,
            'amount' => 450.00,
            'payment_method' => 'cash',
            'receipt_no' => 'MR-EXISTS',
            'payment_date' => now(),
        ]);

        Livewire::test(ListSubscribers::class)
            ->call('executeReceivePayment',
                $this->subscriber->id,
                450.00,
                'cash',
                0.00,
                $this->admin->id,
                'MR-EXISTS',
                'Duplicate attempt'
            )
            ->assertNotified('Money Receipt Number Already Exists!');

        // Balance should not have changed
        $this->subscriber->refresh();
        $this->assertEquals(-450.00, (float) $this->subscriber->balance);
    }

    public function test_livewire_execute_receive_payment_enforces_collector_cash_limit(): void
    {
        $this->actingAs($this->admin);

        CashBankAccount::create([
            'name' => 'Admin Cash Drawer',
            'type' => 'cash',
            'user_id' => $this->admin->id,
            'current_balance' => 900.00,
            'cash_limit' => 1000.00,
            'is_active' => true,
        ]);

        // Trying to collect 450 (900 + 450 = 1350 > 1000)
        Livewire::test(ListSubscribers::class)
            ->call('executeReceivePayment',
                $this->subscriber->id,
                450.00,
                'cash',
                0.00,
                $this->admin->id,
                'MR-LIMIT-RCV',
                'Limit exceeded attempt'
            )
            ->assertNotified('Cash Collection Limit Exceeded!');

        $this->subscriber->refresh();
        $this->assertEquals(-450.00, (float) $this->subscriber->balance);
    }
}
