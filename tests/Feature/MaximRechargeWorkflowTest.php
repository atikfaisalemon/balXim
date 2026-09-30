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

class MaximRechargeWorkflowTest extends TestCase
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
            'name' => '20 Mbps',
            'price' => 500.00,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'mikrotik_profile' => '20M_Profile',
            'validity_days' => 30,
        ]);

        $this->subscriber = Subscriber::create([
            'name' => 'AB Barik',
            'phone' => '01711000000',
            'pppoe_username' => 'abbarik@signalicon',
            'pppoe_password' => 'secret123',
            'router_id' => $router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->subDay(),
            'billing_cycle_day' => 10,
            'balance' => 0.00,
            'status' => 'expired',
        ]);
    }

    public function test_cash_recharge_extends_expiry_creates_payment_with_receipt(): void
    {
        $this->actingAs($this->admin);

        $payment = $this->subscriber->recharge(
            days: 30,
            paidAmount: 500.00,
            paymentMethod: 'cash',
            discount: 0.00,
            remarks: 'Cash collected by staff',
            receivedBy: 'Signal Icon',
            receiptNo: 'MR-2026-001',
            collectorId: $this->admin->id,
            isCredit: false,
            months: 1
        );

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'subscriber_id' => $this->subscriber->id,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'receipt_no' => 'MR-2026-001',
            'collector_id' => $this->admin->id,
            'is_credit' => 0,
        ]);

        $this->subscriber->refresh();
        $this->assertEquals('active', $this->subscriber->status);
        $this->assertEquals(0.00, (float) $this->subscriber->balance);
        $this->assertTrue($this->subscriber->expiry_date->isFuture());
    }

    public function test_credit_due_recharge_extends_expiry_and_logs_due_balance(): void
    {
        $this->actingAs($this->admin);

        $payment = $this->subscriber->recharge(
            days: 30,
            paidAmount: 0.00,
            paymentMethod: 'credit',
            discount: 0.00,
            remarks: 'Promise to pay next week',
            receivedBy: $this->admin->name,
            receiptNo: null,
            collectorId: null,
            isCredit: true,
            months: 1
        );

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'subscriber_id' => $this->subscriber->id,
            'amount' => 0.00,
            'payment_method' => 'credit',
            'is_credit' => 1,
        ]);

        $this->subscriber->refresh();
        $this->assertEquals('active', $this->subscriber->status);
        $this->assertEquals(-500.00, (float) $this->subscriber->balance);
        $this->assertTrue($this->subscriber->expiry_date->isFuture());
    }

    public function test_multi_month_recharge_with_valid_discount(): void
    {
        $this->actingAs($this->admin);

        // 3 months @ 500 = 1500, discount 200 (< 50% limit) => net 1300
        $payment = $this->subscriber->recharge(
            days: 90,
            paidAmount: 1300.00,
            paymentMethod: 'cash',
            discount: 200.00,
            remarks: '3 months advance with ৳200 discount',
            receivedBy: $this->admin->name,
            receiptNo: 'MR-99002',
            collectorId: $this->admin->id,
            isCredit: false,
            months: 3
        );

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'amount' => 1300.00,
            'discount' => 200.00,
            'receipt_no' => 'MR-99002',
        ]);

        $this->subscriber->refresh();
        $this->assertEquals(0.00, (float) $this->subscriber->balance);
    }

    public function test_livewire_execute_recharge_prevents_duplicate_receipt_number(): void
    {
        $this->actingAs($this->admin);

        // Existing payment with receipt MR-EXISTING
        $invoice = Invoice::create([
            'invoice_number' => 'INV-PREV-001',
            'subscriber_id' => $this->subscriber->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'due_date' => now(),
            'status' => 'paid',
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'subscriber_id' => $this->subscriber->id,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'receipt_no' => 'MR-EXISTING',
            'payment_date' => now(),
        ]);

        $originalExpiry = $this->subscriber->expiry_date;

        Livewire::test(ListSubscribers::class)
            ->call('executeRecharge',
                $this->subscriber->id,
                1,
                500.00,
                'cash',
                500.00,
                0.00,
                $this->admin->id,
                'MR-EXISTING',
                'Duplicate receipt attempt'
            )
            ->assertNotified('Money Receipt Number Already Exists!');

        // Should not have renewed
        $this->subscriber->refresh();
        $this->assertEquals('expired', $this->subscriber->status);
    }

    public function test_livewire_execute_recharge_enforces_max_50_percent_discount(): void
    {
        $this->actingAs($this->admin);

        // 1 month @ 500 => max discount is 250. Attempting 300 discount.
        Livewire::test(ListSubscribers::class)
            ->call('executeRecharge',
                $this->subscriber->id,
                1,
                500.00,
                'cash',
                200.00,
                300.00,
                $this->admin->id,
                'MR-OVERDISC',
                'Discount violation attempt'
            )
            ->assertNotified('Discount Exceeds 50% Limit!');

        $this->subscriber->refresh();
        $this->assertEquals('expired', $this->subscriber->status);
    }

    public function test_livewire_execute_recharge_enforces_collector_cash_limit(): void
    {
        $this->actingAs($this->admin);

        // Setup CashBankAccount for admin with limit 1000 and current balance 800
        CashBankAccount::create([
            'name' => 'Admin Cash Drawer',
            'type' => 'cash',
            'user_id' => $this->admin->id,
            'current_balance' => 800.00,
            'cash_limit' => 1000.00,
            'is_active' => true,
        ]);

        // Attempting to collect 500 (800 + 500 = 1300 > 1000 limit)
        Livewire::test(ListSubscribers::class)
            ->call('executeRecharge',
                $this->subscriber->id,
                1,
                500.00,
                'cash',
                500.00,
                0.00,
                $this->admin->id,
                'MR-LIMIT-TEST',
                'Cash limit test'
            )
            ->assertNotified('Cash Collection Limit Exceeded!');

        $this->subscriber->refresh();
        $this->assertEquals('expired', $this->subscriber->status);
    }
}
