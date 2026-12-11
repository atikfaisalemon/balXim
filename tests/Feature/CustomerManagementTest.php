<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Pop $mainPop;

    protected Pop $branchPop;

    protected Zone $mainZone;

    protected Router $router;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mainPop = Pop::create([
            'name' => 'Main Headquarter POP',
            'code' => 'MAIN-POP',
            'is_main' => true,
        ]);

        $this->branchPop = Pop::create([
            'name' => 'Mirpur Branch POP',
            'code' => 'MIRPUR-01',
            'is_main' => false,
        ]);

        $this->mainZone = Zone::create([
            'name' => 'Zone 1 - Main Town',
            'sdt_id' => 'SDT-101',
            'pop_id' => $this->mainPop->id,
        ]);

        $this->router = Router::create([
            'name' => 'Core-CCR-1036',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret123',
        ]);

        $this->package = Package::create([
            'name' => '25 Mbps Premium',
            'price' => 1200.00,
            'download_speed' => '25M',
            'upload_speed' => '25M',
            'mikrotik_profile' => '25M_Profile',
            'validity_days' => 30,
        ]);
    }

    public function test_customer_can_be_created_with_full_maxim_fields(): void
    {
        $subscriber = Subscriber::create([
            'customer_id' => '1014',
            'name' => 'Sarder Atiqur Rahman',
            'phone' => '01712345678',
            'email' => 'atiq@example.com',
            'nid_number' => '19902692512345678',
            'father_name' => 'Abdul Jabbar',
            'mother_name' => 'Fatema Begum',
            'occupation' => 'Business',
            'date_of_birth' => '1990-05-15',
            'house_no' => '42/A',
            'road_no' => 'Road 7',
            'flat_level' => '4B',
            'district' => 'Dhaka',
            'thana' => 'Dhanmondi',
            'address' => 'House 42/A, Road 7, Flat 4B, Dhanmondi, Dhaka',
            'pop_id' => $this->mainPop->id,
            'zone_id' => $this->mainZone->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'atiq_1014',
            'pppoe_password' => 'Pass@1234',
            'static_ip' => '103.145.10.25',
            'mac_address' => '48:8F:5A:11:22:33',
            'connection_type' => 'home_pppoe',
            'billing_cycle_day' => 10,
            'balance' => 0.00,
            'monthly_discount' => 100.00,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('subscribers', [
            'customer_id' => '1014',
            'pppoe_username' => 'atiq_1014',
            'nid_number' => '19902692512345678',
            'connection_type' => 'home_pppoe',
            'billing_cycle_day' => 10,
        ]);

        $this->assertEquals(1100.00, $subscriber->net_monthly_bill);
        $this->assertFalse($subscriber->isDue());
        $this->assertEquals(0.00, $subscriber->due_amount);
    }

    public function test_recharge_method_extends_expiry_creates_invoice_and_payment_and_updates_balance(): void
    {
        $subscriber = Subscriber::create([
            'customer_id' => '1020',
            'name' => 'Tanvir Ahmed',
            'phone' => '01812345678',
            'pppoe_username' => 'tanvir_1020',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->subDay(),
            'balance' => 0.00,
            'monthly_discount' => 200.00,
            'status' => 'expired',
        ]);

        $this->assertTrue($subscriber->isExpired());

        // Recharge 30 days with ৳1000 paid (package 1200 - 200 discount = 1000)
        $payment = $subscriber->recharge(
            days: 30,
            paidAmount: 1000.00,
            paymentMethod: 'bkash',
            discount: 200.00,
            remarks: 'Recharged via bKash',
            receivedBy: 'System Admin'
        );

        $subscriber->refresh();

        $this->assertEquals('active', $subscriber->status);
        $this->assertFalse($subscriber->isExpired());
        $this->assertEquals(0.00, (float) $subscriber->balance);
        $this->assertDatabaseHas('invoices', [
            'subscriber_id' => $subscriber->id,
            'amount' => 1000.00,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('payments', [
            'subscriber_id' => $subscriber->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
        ]);
    }

    public function test_receive_payment_credits_balance_and_creates_payment_record(): void
    {
        $subscriber = Subscriber::create([
            'customer_id' => '1030',
            'name' => 'Faisal Emon',
            'phone' => '01912345678',
            'pppoe_username' => 'faisal_1030',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(20),
            'balance' => -500.00, // Due 500
            'status' => 'active',
        ]);

        $this->assertTrue($subscriber->isDue());
        $this->assertEquals(500.00, $subscriber->due_amount);

        // Receive ৳500 cash
        $subscriber->receivePayment(
            amount: 500.00,
            paymentMethod: 'cash',
            receiptNo: 'REC-TEST-001',
            receivedBy: 'Billing Officer',
            remarks: 'Cash collected at office'
        );

        $subscriber->refresh();

        $this->assertEquals(0.00, (float) $subscriber->balance);
        $this->assertFalse($subscriber->isDue());
        $this->assertDatabaseHas('payments', [
            'subscriber_id' => $subscriber->id,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'transaction_id' => 'REC-TEST-001',
        ]);
    }

    public function test_change_package_updates_package_and_syncs_to_router(): void
    {
        $newPackage = Package::create([
            'name' => '50 Mbps Ultra Gamer',
            'price' => 2000.00,
            'download_speed' => '50M',
            'upload_speed' => '50M',
            'mikrotik_profile' => '50M_Ultra_Profile',
            'validity_days' => 30,
        ]);

        $mockMikrotik = Mockery::mock(MikrotikService::class);
        $mockMikrotik->shouldReceive('syncSecret')
            ->once()
            ->with(
                Mockery::any(),
                'package_test_user',
                'secret',
                '50M_Ultra_Profile',
                Mockery::any(),
                false
            )
            ->andReturn(true);

        $subscriber = Subscriber::create([
            'name' => 'Package Test User',
            'phone' => '01700000000',
            'pppoe_username' => 'package_test_user',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        $subscriber->changePackage($newPackage, $mockMikrotik);

        $this->assertEquals($newPackage->id, $subscriber->fresh()->package_id);
    }

    public function test_toggle_lock_blocks_pppoe_and_drops_active_session(): void
    {
        $mockMikrotik = Mockery::mock(MikrotikService::class);
        $mockMikrotik->shouldReceive('setSecretProfile')
            ->once()
            ->with(Mockery::any(), 'lock_test_user', 'Expired', false)
            ->andReturn(true);
        $mockMikrotik->shouldReceive('dropActiveSession')
            ->atLeast()->once()
            ->with(Mockery::any(), 'lock_test_user')
            ->andReturn(true);

        $subscriber = Subscriber::create([
            'name' => 'Lock Test User',
            'phone' => '01711112222',
            'pppoe_username' => 'lock_test_user',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(15),
            'status' => 'active',
            'is_locked' => false,
        ]);

        $isLocked = $subscriber->toggleLock($mockMikrotik);

        $this->assertTrue($isLocked);
        $this->assertTrue($subscriber->fresh()->is_locked);
    }

    public function test_add_discount_updates_monthly_discount(): void
    {
        $subscriber = Subscriber::create([
            'name' => 'Discount Test User',
            'phone' => '01722223333',
            'pppoe_username' => 'discount_test_user',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id, // 1200
            'expiry_date' => now()->addDays(15),
            'status' => 'active',
            'monthly_discount' => 0.00,
        ]);

        $subscriber->addDiscount(300.00);

        $this->assertEquals(300.00, (float) $subscriber->fresh()->monthly_discount);
        $this->assertEquals(900.00, $subscriber->fresh()->net_monthly_bill);
    }

    public function test_csv_export_endpoint_generates_streamed_csv(): void
    {
        $admin = User::factory()->create([
            'pop_id' => $this->mainPop->id,
            'role' => 'admin',
        ]);

        Subscriber::create([
            'customer_id' => '9999',
            'name' => 'CSV Export Subscriber',
            'phone' => '01799999999',
            'pppoe_username' => 'csv_user_9999',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->mainPop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get('/subscribers/export/csv');

        $response->assertSuccessful();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('csv_user_9999', $response->streamedContent());
        $this->assertStringContainsString('CSV Export Subscriber', $response->streamedContent());
    }

    public function test_branch_pop_admin_only_exports_own_pop_subscribers(): void
    {
        $branchUser = User::factory()->create([
            'pop_id' => $this->branchPop->id,
            'role' => 'admin',
            'menu_permissions' => ['subscribers'],
            'action_permissions' => ['export_cust_info'],
        ]);

        $mainSubscriber = Subscriber::create([
            'customer_id' => '8881',
            'name' => 'Main POP Customer',
            'phone' => '01788888881',
            'pppoe_username' => 'main_pop_sub_8881',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->mainPop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $branchSubscriber = Subscriber::create([
            'customer_id' => '8882',
            'name' => 'Branch POP Customer',
            'phone' => '01788888882',
            'pppoe_username' => 'branch_pop_sub_8882',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->branchPop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $response = $this->actingAs($branchUser)->get('/subscribers/export/csv');

        $response->assertSuccessful();
        $content = $response->streamedContent();

        $this->assertStringContainsString('branch_pop_sub_8882', $content);
        $this->assertStringNotContainsString('main_pop_sub_8881', $content);
    }

    public function test_subscribers_resource_index_and_view_page_loads_successfully(): void
    {
        $admin = User::factory()->create([
            'pop_id' => $this->mainPop->id,
            'role' => 'admin',
        ]);

        $subscriber = Subscriber::create([
            'customer_id' => '7777',
            'name' => 'View Page Customer',
            'phone' => '01777777777',
            'pppoe_username' => 'view_customer_7777',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->mainPop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $indexResponse = $this->actingAs($admin)->get('/admin/subscribers');
        $indexResponse->assertSuccessful();

        $viewResponse = $this->actingAs($admin)->get("/admin/subscribers/{$subscriber->id}");
        $viewResponse->assertSuccessful();
    }
}
