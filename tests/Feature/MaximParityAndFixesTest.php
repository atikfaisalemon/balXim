<?php

namespace Tests\Feature;

use App\Filament\Resources\BankMappingResource;
use App\Filament\Resources\BillingCycleResource;
use App\Filament\Resources\CashBankAccountResource;
use App\Filament\Resources\PackageResource;
use App\Filament\Resources\SubscriberResource;
use App\Filament\Resources\SubscriberResource\Pages\ViewSubscriber;
use App\Filament\Resources\SubscriberResource\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\UserResource;
use App\Models\Area;
use App\Models\BillingCycle;
use App\Models\CashBankAccount;
use App\Models\DistributionBox;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZonePackageRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MaximParityAndFixesTest extends TestCase
{
    use RefreshDatabase;

    private function createMainAdmin(): User
    {
        $pop = Pop::create([
            'name' => 'Main_POP',
            'code' => 'MAIN',
            'is_main' => true,
            'is_active' => true,
        ]);

        return User::factory()->create([
            'name' => 'Signal Admin',
            'username' => 'admin@signal',
            'email' => 'admin@signal.test',
            'role' => 'Operations',
            'status' => 'active',
            'pop_id' => $pop->id,
        ]);
    }

    public function test_ftth_network_diagram_renders_without_relation_error(): void
    {
        $admin = $this->createMainAdmin();

        Router::create([
            'name' => 'Core-MTK',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/ftth-diagram-page')
            ->assertOk()
            ->assertSee('Core-MTK');
    }

    public function test_ip_management_filters_out_non_ip_addresses(): void
    {
        $admin = $this->createMainAdmin();

        $router = Router::create([
            'name' => 'Core-MTK',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $package = Package::create([
            'name' => '10 Mbps',
            'mikrotik_profile' => '10M',
            'price' => 500,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'is_active' => true,
        ]);

        Subscriber::create([
            'customer_id' => '1001',
            'name' => 'Valid IP User',
            'pppoe_username' => 'valid_ip_user',
            'pppoe_password' => '123456',
            'phone' => '01700000001',
            'pop_id' => $admin->pop_id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'static_ip' => '103.145.12.55',
            'expiry_date' => now()->addMonth(),
            'status' => 'active',
        ]);

        Subscriber::create([
            'customer_id' => '1002',
            'name' => 'Address In IP Field',
            'pppoe_username' => 'invalid_ip_user',
            'pppoe_password' => '123456',
            'phone' => '01700000002',
            'pop_id' => $admin->pop_id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'static_ip' => 'Gopinathpur, Akkelpur, Joypurhat',
            'expiry_date' => now()->addMonth(),
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get('/admin/ip-management-page')
            ->assertOk()
            ->assertSee('103.145.12.55')
            ->assertDontSee('Gopinathpur, Akkelpur, Joypurhat');
    }

    public function test_new_maxim_parity_pages_render_for_main_admin(): void
    {
        $admin = $this->createMainAdmin();

        $this->actingAs($admin)
            ->get('/admin/security-check-page')
            ->assertOk()
            ->assertSee('System Security Check');

        $this->actingAs($admin)
            ->get('/admin/import-customer-page')
            ->assertOk()
            ->assertSee('IMPORT USER INFORMATION WITH DUE');

        $this->actingAs($admin)
            ->get('/admin/vas-user-report-page')
            ->assertOk()
            ->assertSee('VAS USER REPORT');
    }

    public function test_legacy_maxim_routes_redirect_to_new_parity_pages(): void
    {
        $admin = $this->createMainAdmin();

        $this->actingAs($admin)
            ->get('/mainPage.jsp?linkname=schk')
            ->assertRedirect('/admin/security-check-page');

        $this->actingAs($admin)
            ->get('/mainPage.jsp?linkname=file_upload')
            ->assertRedirect('/admin/import-customer-page');

        $this->actingAs($admin)
            ->get('/mainPage.jsp?linkname=vas_user_report')
            ->assertRedirect('/admin/vas-user-report-page');
    }

    public function test_main_panel_hides_recharge_and_cash_receive_for_reseller_subscribers(): void
    {
        $admin = $this->createMainAdmin();

        $zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'status' => 'active',
        ]);

        $zonePop = Pop::create([
            'name' => 'ALADIPUR_POP',
            'code' => 'ALA',
            'is_main' => false,
            'zone_id' => $zone->id,
            'is_active' => true,
        ]);

        $router = Router::create([
            'name' => 'Core-MTK',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $package = Package::create([
            'name' => '10 Mbps',
            'mikrotik_profile' => '10M',
            'price' => 500,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'is_active' => true,
        ]);

        $resellerSubscriber = Subscriber::create([
            'customer_id' => '2001',
            'name' => 'Zone Customer',
            'pppoe_username' => 'zone_cust',
            'pppoe_password' => '123456',
            'phone' => '01700000010',
            'pop_id' => $zonePop->id,
            'zone_id' => $zone->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addMonth(),
            'status' => 'active',
        ]);

        $mainSubscriber = Subscriber::create([
            'customer_id' => '2002',
            'name' => 'Main Customer',
            'pppoe_username' => 'main_cust',
            'pppoe_password' => '123456',
            'phone' => '01700000011',
            'pop_id' => $admin->pop_id,
            'zone_id' => null,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addMonth(),
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get("/admin/subscribers/{$resellerSubscriber->id}")
            ->assertOk()
            ->assertDontSee('Renew / Recharge Subscription')
            ->assertDontSee('Cash Receive / Quick Payment');

        $this->actingAs($admin)
            ->get("/admin/subscribers/{$mainSubscriber->id}")
            ->assertOk()
            ->assertSee('Renew / Recharge Subscription')
            ->assertSee('Cash Receive / Quick Payment');
    }

    public function test_areas_and_boxes_are_strictly_isolated_between_main_and_resellers(): void
    {
        $admin = $this->createMainAdmin();

        $zoneA = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'status' => 'active',
            'menu_permissions' => ['subscribers', 'list_customers'],
            'action_permissions' => ['edit_subscriber'],
        ]);
        $popA = Pop::create([
            'name' => 'ALADIPUR_POP',
            'code' => 'ALA',
            'is_main' => false,
            'zone_id' => $zoneA->id,
            'is_active' => true,
        ]);
        $resellerA = User::factory()->create([
            'name' => 'Reseller A',
            'username' => 'reseller_a',
            'email' => 'resellera@signal.test',
            'role' => 'Operations',
            'status' => 'active',
            'pop_id' => $popA->id,
            'reseller_staff' => true,
            'staff_zone_id' => $zoneA->id,
        ]);

        $zoneB = Zone::create([
            'name' => 'AYMAPUR_POP',
            'sdt_id' => '1001',
            'status' => 'active',
        ]);
        $popB = Pop::create([
            'name' => 'AYMAPUR_POP',
            'code' => 'AYM',
            'is_main' => false,
            'zone_id' => $zoneB->id,
            'is_active' => true,
        ]);
        $resellerB = User::factory()->create([
            'name' => 'Reseller B',
            'username' => 'reseller_b',
            'email' => 'resellerb@signal.test',
            'role' => 'Operations',
            'status' => 'active',
            'pop_id' => $popB->id,
            'reseller_staff' => true,
            'staff_zone_id' => $zoneB->id,
        ]);

        $mainArea = Area::create(['zone_id' => null, 'name' => 'Main Market']);
        $areaA = Area::create(['zone_id' => $zoneA->id, 'name' => 'Aladipur Bazar']);
        $areaB = Area::create(['zone_id' => $zoneB->id, 'name' => 'Aymapur Mor']);

        $mainBox = DistributionBox::create(['zone_id' => null, 'pop_id' => $admin->pop_id, 'name' => 'Main-Box-01']);
        $boxA = DistributionBox::create(['zone_id' => $zoneA->id, 'pop_id' => $popA->id, 'name' => 'Ala-Box-01']);
        $boxB = DistributionBox::create(['zone_id' => $zoneB->id, 'pop_id' => $popB->id, 'name' => 'Aym-Box-01']);

        // Main Panel sees ONLY Main Area & Main Box
        $this->assertEquals([$mainArea->id], Area::visibleTo($admin)->pluck('id')->all());
        $this->assertEquals([$mainBox->id], DistributionBox::visibleTo($admin)->pluck('id')->all());

        // Reseller A sees ONLY Reseller A Area & Box (neither Main nor Reseller B)
        $this->assertEquals([$areaA->id], Area::visibleTo($resellerA)->pluck('id')->all());
        $this->assertEquals([$boxA->id], DistributionBox::visibleTo($resellerA)->pluck('id')->all());

        // Reseller B sees ONLY Reseller B Area & Box (neither Main nor Reseller A)
        $this->assertEquals([$areaB->id], Area::visibleTo($resellerB)->pluck('id')->all());
        $this->assertEquals([$boxB->id], DistributionBox::visibleTo($resellerB)->pluck('id')->all());

        // Zone EditSubscriber page renders cleanly with scoped areas
        $router = Router::create([
            'name' => 'Zone-MTK',
            'ip_address' => '192.168.88.2',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);
        $package = Package::create([
            'name' => '10 Mbps',
            'mikrotik_profile' => '10M',
            'price' => 500,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'is_active' => true,
        ]);
        $zoneSub = Subscriber::create([
            'customer_id' => '3001',
            'name' => 'Zone Edit Test',
            'pppoe_username' => 'zone_edit_user',
            'pppoe_password' => '123456',
            'phone' => '01700000099',
            'pop_id' => $popA->id,
            'zone_id' => $zoneA->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addMonth(),
            'status' => 'active',
        ]);

        $this->actingAs($resellerA)
            ->get("/zone/subscribers/{$zoneSub->id}/edit")
            ->assertOk()
            ->assertSee('Aladipur Bazar')
            ->assertDontSee('Main Market')
            ->assertDontSee('Aymapur Mor');
    }

    public function test_reseller_bank_accounts_are_isolated_default_auto_created_and_non_deletable(): void
    {
        $admin = $this->createMainAdmin();

        $mainBank = CashBankAccount::create([
            'name' => 'Main Office Cash',
            'type' => 'cash',
            'pop_id' => $admin->pop_id,
            'is_active' => true,
        ]);

        // Creating Zone A should automatically create a non-deletable default bank in Zone A's name
        $zoneA = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'login_username' => 'khalek_test',
            'status' => 'active',
            'menu_permissions' => ['cash_bank_list'],
            'action_permissions' => ['bank_manage_accounts'],
        ]);
        $resellerA = User::where('username', 'khalek_test')->firstOrFail();

        $defaultBankA = CashBankAccount::where('zone_id', $zoneA->id)->where('is_default', true)->first();
        $this->assertNotNull($defaultBankA);
        $this->assertSame('ALADIPUR_POP', $defaultBankA->name);

        // Creating Zone B auto-creates Zone B's own default bank
        $zoneB = Zone::create([
            'name' => 'AYMAPUR_POP',
            'sdt_id' => '1001',
            'login_username' => 'aymapur_test',
            'status' => 'active',
            'menu_permissions' => ['cash_bank_list'],
            'action_permissions' => ['bank_manage_accounts'],
        ]);
        $resellerB = User::where('username', 'aymapur_test')->firstOrFail();
        $defaultBankB = CashBankAccount::where('zone_id', $zoneB->id)->where('is_default', true)->first();
        $this->assertNotNull($defaultBankB);

        // Reseller A adds an additional bank account
        $this->actingAs($resellerA);
        $this->assertTrue(CashBankAccountResource::canCreate());
        $extraBankA = CashBankAccount::create([
            'name' => 'ALADIPUR Islami Bank',
            'type' => 'bank',
            'bank_name' => 'Islami Bank',
            'account_number' => '2050123456',
            'is_active' => true,
        ]);
        $this->assertSame($zoneA->id, $extraBankA->zone_id);
        $this->assertFalse($extraBankA->is_default);

        // Strict isolation: Main Panel sees ONLY Main bank (never Reseller A or B banks)
        $mainVisibleIds = CashBankAccount::availableTo($admin)->pluck('id')->all();
        $this->assertContains($mainBank->id, $mainVisibleIds);
        $this->assertNotContains($defaultBankA->id, $mainVisibleIds);
        $this->assertNotContains($extraBankA->id, $mainVisibleIds);
        $this->assertNotContains($defaultBankB->id, $mainVisibleIds);

        // Reseller A sees ONLY Reseller A's default + extra bank (never Main or Reseller B)
        $resellerAVisibleIds = CashBankAccount::availableTo($resellerA)->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$defaultBankA->id, $extraBankA->id], $resellerAVisibleIds);

        // Reseller B sees ONLY Reseller B's default bank (never Main or Reseller A)
        $resellerBVisibleIds = CashBankAccount::availableTo($resellerB)->pluck('id')->all();
        $this->assertEquals([$defaultBankB->id], $resellerBVisibleIds);

        // Default bank CANNOT be deleted (neither via Resource nor Model)
        $this->actingAs($resellerA);
        $this->assertFalse(CashBankAccountResource::canDelete($defaultBankA));
        $this->assertFalse($defaultBankA->delete());
        $this->assertDatabaseHas('cash_bank_accounts', ['id' => $defaultBankA->id]);

        // Extra bank CAN be deleted by Reseller A
        $this->assertTrue(CashBankAccountResource::canDelete($extraBankA));
        $this->assertTrue($extraBankA->delete());
        $this->assertDatabaseMissing('cash_bank_accounts', ['id' => $extraBankA->id]);
    }

    public function test_reseller_bank_mapping_is_strictly_isolated(): void
    {
        $admin = $this->createMainAdmin();

        $zoneA = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'login_username' => 'khalek_map',
            'status' => 'active',
            'menu_permissions' => ['cash_bank_list', 'bank_mapping'],
        ]);
        $resellerA = User::where('username', 'khalek_map')->firstOrFail();
        $staffA = User::factory()->create([
            'name' => 'Aladipur Cashier',
            'username' => 'ala_cashier',
            'email' => 'alacashier@signal.test',
            'role' => 'ACCOUNTS',
            'status' => 'active',
            'reseller_staff' => true,
            'staff_zone_id' => $zoneA->id,
        ]);
        $bankA = CashBankAccount::where('zone_id', $zoneA->id)->firstOrFail();

        $zoneB = Zone::create([
            'name' => 'AYMAPUR_POP',
            'sdt_id' => '1001',
            'login_username' => 'aymapur_map',
            'status' => 'active',
            'menu_permissions' => ['cash_bank_list', 'bank_mapping'],
        ]);
        $resellerB = User::where('username', 'aymapur_map')->firstOrFail();

        // Reseller A can create a bank mapping for their own staff & bank
        $this->actingAs($resellerA);
        $this->assertTrue(BankMappingResource::canCreate());

        $mappingA = BankMappingResource::saveMapping([
            'cash_bank_account_id' => $bankA->id,
            'user_id' => $staffA->id,
            'permission' => 'entry',
        ]);

        $this->assertDatabaseHas('bank_mappings', [
            'id' => $mappingA->id,
            'cash_bank_account_id' => $bankA->id,
            'user_id' => $staffA->id,
            'can_deposit' => true,
            'can_withdraw' => true,
        ]);

        // Reseller A sees their mapping
        $this->assertEquals([$mappingA->id], BankMappingResource::getEloquentQuery()->pluck('id')->all());

        // Main Panel CANNOT see Reseller A's bank mapping
        $this->actingAs($admin);
        $this->assertNotContains($mappingA->id, BankMappingResource::getEloquentQuery()->pluck('id')->all());

        // Reseller B CANNOT see Reseller A's bank mapping
        $this->actingAs($resellerB);
        $this->assertEmpty(BankMappingResource::getEloquentQuery()->pluck('id')->all());
    }

    public function test_reseller_can_add_isolated_staff_users(): void
    {
        $admin = $this->createMainAdmin();

        $zoneA = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'login_username' => 'khalek_staff',
            'status' => 'active',
            'menu_permissions' => ['list_staff', 'add_staff'],
        ]);
        $resellerA = User::where('username', 'khalek_staff')->firstOrFail();

        $zoneB = Zone::create([
            'name' => 'AYMAPUR_POP',
            'sdt_id' => '1001',
            'login_username' => 'aymapur_staff',
            'status' => 'active',
            'menu_permissions' => ['list_staff', 'add_staff'],
        ]);
        $resellerB = User::where('username', 'aymapur_staff')->firstOrFail();

        // Reseller A can access Add User page and create staff
        $this->actingAs($resellerA);
        $this->assertTrue(UserResource::canCreate());
        $this->get('/zone/users/create')->assertOk();

        $staffA = User::factory()->create([
            'name' => 'Aladipur Tech',
            'username' => 'ala_tech',
            'email' => 'alatech@signal.test',
            'role' => 'SUPPORT',
            'status' => 'active',
            'reseller_staff' => true,
            'staff_zone_id' => $zoneA->id,
            'created_by' => $resellerA->id,
        ]);

        // Reseller A sees their own staff
        $this->assertContains($staffA->id, User::visibleTo($resellerA)->pluck('id')->all());

        // Main Panel CANNOT see Reseller A's staff
        $this->assertNotContains($staffA->id, User::visibleTo($admin)->pluck('id')->all());

        // Reseller B CANNOT see Reseller A's staff
        $this->assertNotContains($staffA->id, User::visibleTo($resellerB)->pluck('id')->all());
    }

    public function test_reseller_only_sees_allowed_packages_and_billing_cycles_and_cannot_manage_cycles(): void
    {
        $allowedPkg = Package::create([
            'name' => 'Allowed 20 Mbps',
            'mikrotik_profile' => '20M',
            'price' => 600,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'is_active' => true,
        ]);
        $disabledPkg = Package::create([
            'name' => 'Disabled 30 Mbps',
            'mikrotik_profile' => '30M',
            'price' => 800,
            'download_speed' => '30M',
            'upload_speed' => '30M',
            'is_active' => true,
        ]);
        $unassignedPkg = Package::create([
            'name' => 'Main Only 100 Mbps',
            'mikrotik_profile' => '100M',
            'price' => 2000,
            'download_speed' => '100M',
            'upload_speed' => '100M',
            'is_active' => true,
        ]);

        $zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'login_username' => 'khalek_pkg',
            'status' => 'active',
            'billing_cycle_change_allowed' => false,
            'menu_permissions' => ['customer_packages', 'my_rates'],
            'action_permissions' => ['change_billing_cycle', 'change_package'],
            'reseller_settings' => [
                'bcyallowed' => '0',
                'allowed_bill_cycles' => [1, 5, 10],
            ],
        ]);
        $reseller = User::where('username', 'khalek_pkg')->firstOrFail();

        ZonePackageRate::create([
            'zone_id' => $zone->id,
            'package_id' => $allowedPkg->id,
            'custom_price' => 450,
            'is_enabled' => true,
        ]);
        ZonePackageRate::create([
            'zone_id' => $zone->id,
            'package_id' => $disabledPkg->id,
            'custom_price' => 650,
            'is_enabled' => false,
        ]);

        $cycle = BillingCycle::create([
            'name' => 'Day of 1',
            'cycle_day' => 1,
            'type' => 'calendar_day',
            'is_active' => true,
        ]);

        $this->actingAs($reseller);

        // 1. Only allowed & enabled packages are visible
        $this->assertEquals([$allowedPkg->id], PackageResource::getEloquentQuery()->pluck('id')->all());
        $this->get('/zone/my-rates-page')
            ->assertOk()
            ->assertSee('Allowed 20 Mbps')
            ->assertDontSee('Disabled 30 Mbps')
            ->assertDontSee('Main Only 100 Mbps');

        // 2. Only allowed billing cycle days [1, 5, 10] are visible
        $this->assertSame([1, 5, 10], array_keys(SubscriberResource::billingCycleDayOptions()));

        // 3. Billing cycle change toggle OFF -> blocked; ON -> allowed
        $this->assertFalse(SubscriberResource::canChangeBillingCycle());

        $zone->update(['billing_cycle_change_allowed' => true]);
        $reseller->refresh();
        $this->assertTrue(SubscriberResource::canChangeBillingCycle());

        // 4. Reseller CANNOT create, edit, or delete billing cycles
        $this->assertFalse(BillingCycleResource::canCreate());
        $this->assertFalse(BillingCycleResource::canEdit($cycle));
        $this->assertFalse(BillingCycleResource::canDelete($cycle));
    }

    public function test_billing_cycle_change_matches_maxim_proration_and_keeps_reseller_banks_isolated(): void
    {
        // Verify exact maXim calendar-month proration numbers for 450 TK from 10/01/2027
        $jan10 = Carbon::parse('2027-01-10');
        $this->assertSame(73.0, Subscriber::calculateProratedAmount($jan10, Carbon::parse('2027-01-15'), 450.0));
        $this->assertSame(384.0, Subscriber::calculateProratedAmount($jan10, Carbon::parse('2027-02-05'), 450.0));
        $this->assertSame(448.0, Subscriber::calculateProratedAmount($jan10, Carbon::parse('2027-02-09'), 450.0));

        $admin = $this->createMainAdmin();
        $mainBank = CashBankAccount::create([
            'name' => 'Main Office Cash',
            'type' => 'cash',
            'pop_id' => $admin->pop_id,
            'current_balance' => 1000.00,
            'is_active' => true,
        ]);

        $router = Router::create([
            'name' => 'Core-MTK',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);
        $package = Package::create([
            'name' => '15 Mbps',
            'mikrotik_profile' => '15M',
            'price' => 450,
            'download_speed' => '15M',
            'upload_speed' => '15M',
            'is_active' => true,
        ]);

        $zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'login_username' => 'khalek_bc',
            'status' => 'active',
            'balance' => 1000.00,
            'billing_cycle_change_allowed' => true,
            'reseller_settings' => [
                'bcyallowed' => '1',
                'allowed_bill_cycles' => [1, 5, 10, 15],
            ],
        ]);
        $zonePop = Pop::create([
            'name' => 'ALADIPUR_POP',
            'code' => 'ALA',
            'is_main' => false,
            'zone_id' => $zone->id,
            'is_active' => true,
        ]);
        $zone->update(['pop_id' => $zonePop->id]);
        $reseller = User::where('username', 'khalek_bc')->firstOrFail();
        $resellerBank = CashBankAccount::where('zone_id', $zone->id)->firstOrFail();

        ZonePackageRate::create([
            'zone_id' => $zone->id,
            'package_id' => $package->id,
            'custom_price' => 310,
            'is_enabled' => true,
        ]);

        $sub = Subscriber::create([
            'customer_id' => '4001',
            'name' => 'Zone Cycle Test',
            'pppoe_username' => 'zone_cycle_user',
            'pppoe_password' => '123456',
            'phone' => '01700000088',
            'pop_id' => $zonePop->id,
            'zone_id' => $zone->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'monthly_bill' => 450,
            'balance' => 0,
            'billing_cycle' => 'monthly_calendar',
            'billing_cycle_day' => 10,
            'expiry_date' => $jan10,
            'status' => 'active',
        ]);

        // Reseller performs CASH bill cycle change 10 -> 15 into their own extra bank account
        // (5 days in Jan: retail 73 -> extra bank, wholesale 5 * 310/31 = 50 -> deducted from zone balance)
        $this->actingAs($reseller);
        $resellerExtraBank = CashBankAccount::create([
            'name' => 'ALADIPUR Islami Bank',
            'type' => 'bank',
            'bank_name' => 'Islami Bank',
            'current_balance' => 0.00,
            'is_active' => true,
        ]);
        $newExpiry = $sub->changeBillingCycle('monthly_calendar', 15, 'cash', $resellerExtraBank->id, 'Test shift');

        $this->assertSame('2027-01-15', $newExpiry->toDateString());
        $this->assertSame(73.0, (float) $resellerExtraBank->fresh()->current_balance);
        $this->assertSame(0.0, (float) $resellerBank->fresh()->current_balance);
        $this->assertSame(950.0, (float) $zone->fresh()->balance);
        $this->assertSame(1000.0, (float) $mainBank->fresh()->current_balance);

        // Now test shortened cycle refund/credit: today = 14 Dec 2026 (Asia/Dhaka), expiry = 15 Dec 2026 -> change to Day 14
        $this->travelTo(Carbon::create(2026, 12, 14, 10, 0, 0, 'Asia/Dhaka'));

        $subShort = Subscriber::create([
            'customer_id' => '4002',
            'name' => 'Refund Cycle Test',
            'pppoe_username' => 'refund_cycle_user',
            'pppoe_password' => '123456',
            'phone' => '01700000089',
            'pop_id' => $zonePop->id,
            'zone_id' => $zone->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'monthly_bill' => 450,
            'balance' => 0,
            'billing_cycle' => 'monthly_calendar',
            'billing_cycle_day' => 15,
            'expiry_date' => Carbon::parse('2026-12-15'),
            'status' => 'active',
        ]);

        // 15 Dec -> 14 Dec: 1 day refunded (+15 TK to customer balance, +10 TK back to reseller wallet)
        $zoneBalanceBefore = (float) $zone->fresh()->balance;
        $shortExpiry = $subShort->changeBillingCycle('monthly_calendar', 14);
        $this->assertSame('2026-12-14', $shortExpiry->toDateString());
        $this->assertSame(15.0, (float) $subShort->fresh()->balance);
        $this->assertSame($zoneBalanceBefore + 10.0, (float) $zone->fresh()->balance);

        // Past day test: from 14 Dec -> set Day 10 (past) -> rolls to 10 Jan 2027 (27 days)
        $pastPreview = $subShort->fresh()->previewBillingCycleChange(10);
        $this->assertSame('2027-01-10', $pastPreview['new_expiry']->toDateString());
        $this->assertSame(27, $pastPreview['extra_days']);
        $this->assertFalse($pastPreview['is_credit']);

        $this->travelBack();
    }

    public function test_customer_payment_report_matches_maxim_layout_and_isolates_reseller_data(): void
    {
        $admin = $this->createMainAdmin();

        $router = Router::create([
            'name' => 'Pay-MTK',
            'ip_address' => '192.168.88.55',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $package = Package::create([
            'name' => '15 Mbps',
            'mikrotik_profile' => '15M',
            'price' => 600,
            'download_speed' => '15M',
            'upload_speed' => '15M',
            'is_active' => true,
        ]);

        $mainSub = Subscriber::create([
            'customer_id' => '9001',
            'name' => 'Main Report Customer',
            'pppoe_username' => 'main_rep_user',
            'pppoe_password' => '123456',
            'phone' => '01700000101',
            'pop_id' => $admin->pop_id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'monthly_bill' => 600,
            'balance' => 150.50,
            'expiry_date' => now()->addMonth(),
            'status' => 'active',
        ]);

        $zonePop = Pop::create(['name' => 'REPORT_POP', 'code' => 'RPT']);
        $zone = Zone::create([
            'name' => 'REPORT_POP',
            'sdt_id' => '1099',
            'login_username' => 'report_reseller',
            'status' => 'active',
            'balance' => 5000,
            'pop_id' => $zonePop->id,
            'menu_permissions' => ['customer_payments'],
            'menu_link_permissions' => ['customer_payments'],
            'action_permissions' => ['add_payment'],
        ]);
        $zonePop->update(['zone_id' => $zone->id]);
        $reseller = User::where('username', 'report_reseller')->firstOrFail();

        $zoneSub = Subscriber::create([
            'customer_id' => '9002',
            'name' => 'Zone Report Customer',
            'pppoe_username' => 'zone_rep_user',
            'pppoe_password' => '123456',
            'phone' => '01700000102',
            'pop_id' => $zonePop->id,
            'zone_id' => $zone->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'monthly_bill' => 500,
            'balance' => -200.00,
            'expiry_date' => now()->addMonth(),
            'status' => 'active',
        ]);

        $mainInvoice = Invoice::create([
            'invoice_number' => 'INV-MAIN-9001',
            'subscriber_id' => $mainSub->id,
            'package_id' => $package->id,
            'amount' => 600,
            'due_date' => now()->addDays(5),
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $zoneInvoice = Invoice::create([
            'invoice_number' => 'INV-ZONE-9002',
            'subscriber_id' => $zoneSub->id,
            'package_id' => $package->id,
            'billed_zone_id' => $zone->id,
            'amount' => 500,
            'due_date' => now()->addDays(5),
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        Payment::create([
            'invoice_id' => $mainInvoice->id,
            'subscriber_id' => $mainSub->id,
            'amount' => 600,
            'discount' => 0,
            'payment_method' => 'cash',
            'received_by' => 'Main Office Cash',
            'collector_id' => $admin->id,
            'payment_date' => now(),
            'notes' => 'Main Recharge',
        ]);

        Payment::create([
            'invoice_id' => $zoneInvoice->id,
            'subscriber_id' => $zoneSub->id,
            'amount' => 500,
            'discount' => 0,
            'payment_method' => 'cash',
            'received_by' => 'REPORT_POP',
            'collector_id' => $reseller->id,
            'payment_date' => now(),
            'notes' => 'Zone Recharge',
        ]);

        // Main panel renders Customer Payment Report with ONLY Main Panel payments & Main POPs (no Reseller POPs/payments)
        // Main Admin sees Undo recharge on Recharge rows
        $this->assertTrue($admin->canUndoCustomerRecharge());
        $this->actingAs($admin)
            ->get('/admin/payments')
            ->assertOk()
            ->assertSee('Customer Payment Report')
            ->assertSee('main_rep_user')
            ->assertSee('Undo recharge')
            ->assertDontSee('zone_rep_user')
            ->assertDontSee('REPORT_POP')
            ->assertSee('Total Transactions')
            ->assertSee('Total Bill Amount')
            ->assertSee('Total Received')
            ->assertSee('Total Discount')
            ->assertSee('Total Return');

        // Main Panel Staff User (restricted permissions) CANNOT undo recharge even if return_payment is granted
        $mainStaff = User::factory()->create([
            'name' => 'Ops Staff',
            'username' => 'ops_staff_test',
            'email' => 'ops@signal.test',
            'role' => 'Operations',
            'pop_id' => $admin->pop_id,
            'status' => 'active',
            'menu_permissions' => ['customer_payments'],
            'action_permissions' => ['return_payment', 'renew_subscriber'],
        ]);
        $this->assertFalse($mainStaff->canUndoCustomerRecharge());
        $this->flushSession();
        $this->actingAs($mainStaff)
            ->get('/admin/payments')
            ->assertOk()
            ->assertSee('main_rep_user')
            ->assertDontSee('Undo recharge');

        // Main panel scoped by cust_id displays customer Balance pill and only that customer's payments
        $this->flushSession();
        $this->actingAs($admin)
            ->get('/admin/payments?cust_id='.$mainSub->id)
            ->assertOk()
            ->assertSee('Balance: <b>150.50</b>', false)
            ->assertSee('main_rep_user')
            ->assertDontSee('zone_rep_user');

        // Reseller panel strictly isolates payments to that Reseller's zone AND never shows Undo recharge or Edit Payment
        $this->assertFalse($reseller->canUndoCustomerRecharge());
        $this->flushSession();
        $this->actingAs($reseller)
            ->get('/zone/payments')
            ->assertOk()
            ->assertSee('Customer Payment Report')
            ->assertSee('zone_rep_user')
            ->assertDontSee('main_rep_user')
            ->assertDontSee('Undo recharge')
            ->assertDontSee('Edit Payment');

        // Reseller scoped by own cust_id shows negative Balance pill
        $this->actingAs($reseller)
            ->get('/zone/payments?cust_id='.$zoneSub->id)
            ->assertOk()
            ->assertSee('Balance: <b>-200.00</b>', false)
            ->assertSee('zone_rep_user');

        // Reseller viewing own subscriber sees Payment Report link & can view PaymentsRelationManager
        $this->actingAs($reseller)
            ->get('/zone/subscribers/'.$zoneSub->id)
            ->assertOk()
            ->assertSee('/zone/payments?cust_id='.$zoneSub->id)
            ->assertSee('Payment Report &amp; History', false);

        $this->assertTrue(PaymentsRelationManager::canViewForRecord($zoneSub, ViewSubscriber::class));
    }
}
