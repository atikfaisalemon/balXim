<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\ZoneCustomerSummary;
use App\Filament\Resources\ZonePaymentResource;
use App\Filament\Resources\ZoneResource;
use App\Filament\Resources\ZoneResource\Pages\CreateZone;
use App\Models\DistributionBox;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZoneOverdraftHistory;
use App\Models\ZonePackageRate;
use App\Models\ZonePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ZoneManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected Pop $pop;

    protected Package $package;

    protected Router $router;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pop = Pop::create([
            'name' => 'HQ Main POP',
            'code' => 'HQ-01',
            'is_main' => true,
        ]);

        $this->adminUser = User::factory()->create([
            'pop_id' => $this->pop->id,
        ]);

        $this->package = Package::create([
            'name' => '10 Mbps Standard',
            'price' => 500,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'mikrotik_profile' => '10M_Profile',
            'validity_days' => 30,
        ]);

        $this->router = Router::create([
            'name' => 'Core BRAS',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);
    }

    public function test_can_create_zone_with_sdt_id_and_financials(): void
    {
        $zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'pop_id' => $this->pop->id,
            'login_username' => 'khalek@signalicon',
            'contact_name' => 'Khalek Mollah',
            'phone' => '01744949686',
            'district' => 'Joypurhat',
            'thana' => 'Akkelpur',
            'address' => 'Gopinathpur, Akkelpur, Joypurhat',
            'balance' => -1820.48,
            'overdraft_limit' => 2000.00,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('zones', [
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
        ]);

        // -1820.48 + 2000.00 = +179.52 (within limit, not exceeded)
        $this->assertFalse($zone->isOverdraftExceeded());

        // Now change balance to -2500 (exceeds 2000 OD limit)
        $zone->update(['balance' => -2500.00]);
        $this->assertTrue($zone->isOverdraftExceeded());
    }

    public function test_zone_resource_lists_zones(): void
    {
        Zone::create([
            'name' => 'AYMAPUR_POP',
            'sdt_id' => '1690',
            'pop_id' => $this->pop->id,
            'contact_name' => 'Md Johny',
            'phone' => '01888231878',
            'district' => 'Joypurhat',
            'thana' => 'Khetlal',
            'balance' => 67.65,
            'overdraft_limit' => 0.00,
            'status' => 'active',
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(ZoneResource\Pages\ListZones::class)
            ->assertSuccessful()
            ->assertSee('AYMAPUR_POP')
            ->assertSee('1690')
            ->assertSee('Md Johny');
    }

    public function test_adjust_zone_overdraft_action(): void
    {
        $zone = Zone::create([
            'name' => 'MORTUZAPUR',
            'sdt_id' => '1001',
            'pop_id' => $this->pop->id,
            'balance' => -6892.48,
            'overdraft_limit' => 10000.00,
            'status' => 'active',
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(ZoneResource\Pages\ListZones::class)
            ->callTableAction('adjustOd', $zone, data: [
                'overdraft_limit' => 30000.00,
                'od_reason' => 'Approved credit increase',
            ])
            ->assertHasNoTableActionErrors();

        $zone->refresh();
        $this->assertEquals(30000.00, (float) $zone->overdraft_limit);
    }

    public function test_add_zone_payment_action_and_balance_update(): void
    {
        $zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'pop_id' => $this->pop->id,
            'balance' => -1000.00,
            'overdraft_limit' => 2000.00,
            'status' => 'active',
        ]);

        $this->actingAs($this->adminUser);

        // Receive zone payment (+500 BDT)
        Livewire::test(ZoneResource\Pages\ListZones::class)
            ->callTableAction('addPayment', $zone, data: [
                'amount' => 500.00,
                'payment_date' => now()->toDateTimeString(),
                'payment_method' => 'cash',
                'receipt_number' => 'MR-2026-99',
                'received_by' => 'Accounts Manager',
                'remarks' => 'Cash received from zone operator',
            ])
            ->assertHasNoTableActionErrors();

        $zone->refresh();
        $this->assertEquals(-500.00, (float) $zone->balance);

        $this->assertDatabaseHas('zone_payments', [
            'zone_id' => $zone->id,
            'amount' => 500.00,
            'receipt_number' => 'MR-2026-99',
            'payment_method' => 'cash',
        ]);
    }

    public function test_distribution_box_management_and_port_counts(): void
    {
        $zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'pop_id' => $this->pop->id,
        ]);

        $box = DistributionBox::create([
            'name' => 'TJ-Box 01 (Aladipur)',
            'zone_id' => $zone->id,
            'pop_id' => $this->pop->id,
            'thana' => 'Akkelpur',
            'capacity_ports' => 8,
            'status' => 'active',
        ]);

        $this->assertEquals(8, $box->capacity_ports);
        $this->assertEquals(0, $box->used_ports_count);
        $this->assertEquals(8, $box->available_ports_count);

        // Assign subscriber to box
        Subscriber::create([
            'name' => 'Customer On Box',
            'phone' => '01700112233',
            'pppoe_username' => 'cust_box_1',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'zone_id' => $zone->id,
            'box_id' => $box->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $box->refresh();
        $this->assertEquals(1, $box->used_ports_count);
        $this->assertEquals(7, $box->available_ports_count);
    }

    public function test_zone_customer_summary_page_renders_counts_and_revenue(): void
    {
        $zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'pop_id' => $this->pop->id,
            'status' => 'active',
        ]);

        Subscriber::create([
            'name' => 'Active Sub',
            'phone' => '01700112231',
            'pppoe_username' => 'sub_active',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id, // 500 BDT
            'pop_id' => $this->pop->id,
            'zone_id' => $zone->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        Subscriber::create([
            'name' => 'Expired Sub',
            'phone' => '01700112232',
            'pppoe_username' => 'sub_expired',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id, // 500 BDT
            'pop_id' => $this->pop->id,
            'zone_id' => $zone->id,
            'expiry_date' => now()->subDays(2),
            'status' => 'expired',
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(ZoneCustomerSummary::class)
            ->assertSuccessful()
            ->assertSee('ALADIPUR_POP')
            ->assertSee('1000');

        $this->assertEquals(1000.0, $zone->approx_monthly_bill);
    }

    public function test_adjust_overdraft_creates_history_record(): void
    {
        $zone = Zone::create([
            'name' => 'MORTUZAPUR',
            'sdt_id' => '1001',
            'pop_id' => $this->pop->id,
            'overdraft_limit' => 5000.00,
        ]);

        $history = $zone->adjustOverdraft(15000.00, 'Festive season limit boost', 'Admin User');

        $this->assertInstanceOf(ZoneOverdraftHistory::class, $history);
        $this->assertEquals(5000.00, (float) $history->old_od);
        $this->assertEquals(15000.00, (float) $history->new_od);
        $this->assertEquals('Festive season limit boost', $history->remarks);
        $this->assertEquals('Admin User', $history->done_by);

        $zone->refresh();
        $this->assertEquals(15000.00, (float) $zone->overdraft_limit);

        $this->assertCount(1, $zone->overdraftHistories);
    }

    public function test_zone_payment_creation_and_deletion_updates_balance(): void
    {
        $zone = Zone::create([
            'name' => 'AYMAPUR_POP',
            'sdt_id' => '1690',
            'pop_id' => $this->pop->id,
            'balance' => 0.00,
        ]);

        $this->actingAs($this->adminUser);

        // Test creating payment via ZonePaymentResource
        Livewire::test(ZonePaymentResource\Pages\CreateZonePayment::class)
            ->fillForm([
                'zone_id' => $zone->id,
                'amount' => 1200.00,
                'payment_date' => now()->toDateTimeString(),
                'payment_method' => 'bank_transfer',
                'receipt_number' => 'BT-8871',
                'received_by' => 'Head Office Cashier',
                'remarks' => 'Direct deposit to bank',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $zone->refresh();
        $this->assertEquals(1200.00, (float) $zone->balance);

        $payment = ZonePayment::where('receipt_number', 'BT-8871')->first();
        $this->assertNotNull($payment);
        $this->assertEquals(1200.00, (float) $payment->amount);

        // Test deleting payment decrements zone balance
        Livewire::test(ZonePaymentResource\Pages\ListZonePayments::class)
            ->callTableAction('delete', $payment);

        $zone->refresh();
        $this->assertEquals(0.00, (float) $zone->balance);
    }

    public function test_zone_package_rate_custom_wholesale_pricing(): void
    {
        $zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'pop_id' => $this->pop->id,
        ]);

        $customRate = ZonePackageRate::create([
            'zone_id' => $zone->id,
            'package_id' => $this->package->id,
            'custom_price' => 380.00, // Retail price is 500, Wholesale reseller buy rate is 380
            'notes' => 'Bulk reseller tier 1 rate',
        ]);

        $this->assertDatabaseHas('zone_package_rates', [
            'zone_id' => $zone->id,
            'package_id' => $this->package->id,
            'custom_price' => 380.00,
        ]);

        $this->assertEquals(380.00, (float) $zone->packageRates()->first()->custom_price);
        $this->assertEquals('10 Mbps Standard', $zone->packageRates()->first()->package->name);
    }

    public function test_zone_permissions_and_security_controls(): void
    {
        $zone = Zone::create([
            'name' => 'AYMAPUR_POP',
            'sdt_id' => '1690',
            'pop_id' => $this->pop->id,
            'permissions' => ['add_user', 'view_user', 'renew_user'],
            'billing_cycle_change_allowed' => true,
            'billing_date' => '2026-09-01',
        ]);

        $this->assertTrue($zone->hasPermission('add_user'));
        $this->assertTrue($zone->hasPermission('renew_user'));
        $this->assertFalse($zone->hasPermission('delete_user'));
        $this->assertFalse($zone->hasPermission('change_zone'));

        $this->assertTrue($zone->billing_cycle_change_allowed);
        $this->assertEquals('2026-09-01', $zone->billing_date->format('Y-m-d'));
    }

    public function test_zone_list_csv_export_endpoint(): void
    {
        Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'pop_id' => $this->pop->id,
            'contact_name' => 'Khalek Mollah',
            'phone' => '01744949686',
            'status' => 'active',
        ]);

        $this->actingAs($this->adminUser);

        $response = $this->get(route('zones.export-csv'));
        $response->assertSuccessful();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_zone_payments_csv_export_endpoint(): void
    {
        $zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'pop_id' => $this->pop->id,
        ]);

        ZonePayment::create([
            'zone_id' => $zone->id,
            'amount' => 500.00,
            'payment_date' => now(),
            'payment_method' => 'cash',
            'receipt_number' => 'MR-2026-01',
        ]);

        $this->actingAs($this->adminUser);

        $response = $this->get(route('zone-payments.export-csv'));
        $response->assertSuccessful();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_zone_operator_user_is_synced_and_can_login(): void
    {
        $zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'pop_id' => $this->pop->id,
            'login_username' => 'khalek@signalicon',
            'contact_name' => 'Khalek Mollah',
            'password' => Hash::make('Admin@Emon@2026#'),
            'plain_password_hint' => 'Admin@Emon@2026#',
        ]);

        $this->assertDatabaseHas('users', [
            'username' => 'khalek@signalicon',
            'name' => 'Khalek Mollah',
        ]);

        $user = User::where('username', 'khalek@signalicon')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('Admin@Emon@2026#', $user->password));

        // Test login with zone username
        Livewire::test(Login::class)
            ->fillForm([
                'login' => 'khalek@signalicon',
                'password' => 'Admin@Emon@2026#',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);

        auth()->logout();

        // Test login with zone SDT ID (1000)
        Livewire::test(Login::class)
            ->fillForm([
                'login' => '1000',
                'password' => 'Admin@Emon@2026#',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_can_create_zone_via_filament_form_collecting_username_and_password(): void
    {
        $this->actingAs($this->adminUser);

        Livewire::test(CreateZone::class)
            ->fillForm([
                'name' => 'NEW_TEST_ZONE',
                'sdt_id' => '2050',
                'pop_id' => $this->pop->id,
                'login_username' => 'newzone@signalicon',
                'password' => 'SecretPass@2026',
                'contact_name' => 'Test Operator',
                'phone' => '01700000000',
                'status' => 'active',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('zones', [
            'name' => 'NEW_TEST_ZONE',
            'sdt_id' => '2050',
            'login_username' => 'newzone@signalicon',
            'plain_password_hint' => 'SecretPass@2026',
        ]);

        $zone = Zone::where('sdt_id', '2050')->first();
        $this->assertNotNull($zone);
        $this->assertTrue(Hash::check('SecretPass@2026', $zone->password));

        // Verify User account was auto-created
        $this->assertDatabaseHas('users', [
            'username' => 'newzone@signalicon',
            'name' => 'Test Operator',
        ]);

        $createdUser = User::where('username', 'newzone@signalicon')->first();
        $this->assertNotNull($createdUser);
        $this->assertTrue(Hash::check('SecretPass@2026', $createdUser->password));

        // Verify that operator can now log in via Login page using the new username
        auth()->logout();

        Livewire::test(Login::class)
            ->fillForm([
                'login' => 'newzone@signalicon',
                'password' => 'SecretPass@2026',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($createdUser);
    }

    public function test_create_zone_form_validates_required_username_and_password(): void
    {
        $this->actingAs($this->adminUser);

        Livewire::test(CreateZone::class)
            ->fillForm([
                'name' => 'INCOMPLETE_ZONE',
                'pop_id' => $this->pop->id,
                'login_username' => '',
                'password' => '',
            ])
            ->call('create')
            ->assertHasFormErrors(['login_username' => 'required', 'password' => 'required']);
    }
}
