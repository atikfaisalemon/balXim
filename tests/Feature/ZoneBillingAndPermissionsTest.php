<?php

namespace Tests\Feature;

use App\Filament\Pages\BulkSmsPage;
use App\Filament\Pages\CreateTicketPage;
use App\Filament\Pages\GeneralSettingsPage;
use App\Filament\Pages\MisReportPage;
use App\Filament\Pages\OltDashboardPage;
use App\Filament\Pages\OnlineUsersPage;
use App\Filament\Pages\QuickAddCustomerPage;
use App\Filament\Pages\TransactionSearchPage;
use App\Filament\Resources\CorporateCustomerResource;
use App\Filament\Resources\OltResource;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\RouterResource;
use App\Filament\Resources\SubscriberResource;
use App\Filament\Resources\UserResource;
use App\Filament\Widgets\MaximLiveStatusWidget;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZonePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ZoneBillingAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Pop $mainPop;

    protected Pop $zonePop;

    protected Zone $zone;

    protected User $zoneOperator;

    protected Package $package;

    protected Router $router;

    protected function setUp(): void
    {
        parent::setUp();

        $this->router = Router::create([
            'name' => 'Core BRAS',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'api_admin',
            'password' => 'secret123',
        ]);

        $this->mainPop = Pop::create([
            'name' => 'Main Headquarters POP',
            'code' => 'HQ-01',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->zonePop = Pop::create([
            'name' => 'ALADIPUR_POP',
            'code' => 'ALD-01',
            'is_main' => false,
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Super Admin',
            'username' => 'admin@signalicon',
            'email' => 'admin@signalicon.com',
            'role' => 'Operations',
            'pop_id' => $this->mainPop->id,
            'status' => 'active',
        ]);

        $this->package = Package::create([
            'name' => 'Basic 10M',
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'mikrotik_profile' => 'default_10m',
            'bandwidth' => '10 Mbps',
            'price' => 500.00,
            'validity_days' => 30,
            'is_active' => true,
        ]);

        $this->zone = Zone::create([
            'name' => 'ALADIPUR_ZONE',
            'sdt_id' => '1000',
            'pop_id' => $this->zonePop->id,
            'login_username' => 'khalek@signalicon',
            'password' => 'Admin@Emon@2026#',
            'plain_password_hint' => 'Admin@Emon@2026#',
            'contact_name' => 'Khalek Mollah',
            'phone' => '01744949686',
            'status' => 'active',
            'menu_permissions' => ['dashboard', 'subscribers', 'tickets', 'payments'],
            'action_permissions' => ['add_subscriber', 'renew_subscriber', 'check_laser'],
        ]);

        $this->zoneOperator = User::where('username', 'khalek@signalicon')->first();
    }

    public function test_super_admin_billing_only_counts_main_pop_for_home_collection(): void
    {
        $this->actingAs($this->admin);

        // Main POP subscriber with payment and due
        $mainSub = Subscriber::create([
            'customer_id' => 'MAIN-01',
            'name' => 'Main Customer',
            'phone' => '01711111111',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'mainsub@signalicon',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => -1000.00, // 1000 due
            'expiry_date' => now()->addDays(30),
        ]);

        $mainInv = Invoice::create([
            'invoice_number' => 'INV-MAIN-01',
            'subscriber_id' => $mainSub->id,
            'package_id' => $this->package->id,
            'amount' => 2000.00,
            'due_date' => now(),
            'status' => 'paid',
        ]);

        Payment::create([
            'subscriber_id' => $mainSub->id,
            'invoice_id' => $mainInv->id,
            'amount' => 2000.00,
            'payment_date' => now(),
            'payment_method' => 'cash',
        ]);

        // Zone POP subscriber with payment and due
        $zoneSub = Subscriber::create([
            'customer_id' => 'ZONE-01',
            'name' => 'Zone Customer',
            'phone' => '01722222222',
            'pop_id' => $this->zonePop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'zonesub@signalicon',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => -500.00, // 500 due
            'expiry_date' => now()->addDays(30),
        ]);

        $zoneInv = Invoice::create([
            'invoice_number' => 'INV-ZONE-01',
            'subscriber_id' => $zoneSub->id,
            'package_id' => $this->package->id,
            'amount' => 800.00,
            'due_date' => now(),
            'status' => 'paid',
        ]);

        Payment::create([
            'subscriber_id' => $zoneSub->id,
            'invoice_id' => $zoneInv->id,
            'amount' => 800.00,
            'payment_date' => now(),
            'payment_method' => 'cash',
        ]);

        // Zone payment from SDT to company
        ZonePayment::create([
            'zone_id' => $this->zone->id,
            'amount' => 5000.00,
            'payment_date' => now(),
            'payment_method' => 'cash',
        ]);

        $widget = new MaximLiveStatusWidget;
        $data = $widget->getViewData();

        $this->assertFalse($data['isZoneOperator']);
        // Home Collection should only be 2000 (Main POP), NOT 2800!
        $this->assertEquals(2000.00, $data['monthCollection']);
        // Home Due should only be 1000 (Main POP), NOT 1500!
        $this->assertEquals(1000.00, $data['homeDue']);
        // Zone collection should be 5000
        $this->assertEquals(5000.00, $data['zoneMonthCollection']);
    }

    public function test_zone_operator_billing_is_strictly_scoped_to_their_pop(): void
    {
        $this->actingAs($this->zoneOperator);

        // Main POP subscriber with payment and due
        $mainSub = Subscriber::create([
            'customer_id' => 'MAIN-02',
            'name' => 'Main Customer 2',
            'phone' => '01733333333',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'mainsub2@signalicon',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => -3000.00,
            'expiry_date' => now()->addDays(30),
        ]);

        $mainInv = Invoice::create([
            'invoice_number' => 'INV-MAIN-02',
            'subscriber_id' => $mainSub->id,
            'package_id' => $this->package->id,
            'amount' => 6000.00,
            'due_date' => now(),
            'status' => 'paid',
        ]);

        Payment::create([
            'subscriber_id' => $mainSub->id,
            'invoice_id' => $mainInv->id,
            'amount' => 6000.00,
            'payment_date' => now(),
            'payment_method' => 'cash',
        ]);

        // Zone POP subscriber with payment and due
        $zoneSub = Subscriber::create([
            'customer_id' => 'ZONE-02',
            'name' => 'Zone Customer 2',
            'phone' => '01744444444',
            'pop_id' => $this->zonePop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'zonesub2@signalicon',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => -750.00,
            'expiry_date' => now()->addDays(30),
        ]);

        $zoneInv = Invoice::create([
            'invoice_number' => 'INV-ZONE-02',
            'subscriber_id' => $zoneSub->id,
            'package_id' => $this->package->id,
            'amount' => 1250.00,
            'due_date' => now(),
            'status' => 'paid',
        ]);

        Payment::create([
            'subscriber_id' => $zoneSub->id,
            'invoice_id' => $zoneInv->id,
            'amount' => 1250.00,
            'payment_date' => now(),
            'payment_method' => 'cash',
        ]);

        $widget = new MaximLiveStatusWidget;
        $data = $widget->getViewData();

        $this->assertTrue($data['isZoneOperator']);
        // Zone Collection should strictly be 1250, NOT 7250!
        $this->assertEquals(1250.00, $data['monthCollection']);
        // Zone Due should strictly be 750, NOT 3750!
        $this->assertEquals(750.00, $data['homeDue']);
        // Zone active count should strictly be 1
        $this->assertEquals(1, $data['activeCount']);
    }

    public function test_zone_operator_dashboard_renders_authentic_sdt_layout_without_superadmin_cards(): void
    {
        $this->actingAs($this->zoneOperator);

        $sub3 = Subscriber::create([
            'customer_id' => 'ZONE-03',
            'name' => 'Zone Customer 3',
            'phone' => '01755555555',
            'pop_id' => $this->zonePop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'zonesub3@signalicon',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => -400.00,
            'expiry_date' => now()->addDays(30),
        ]);

        $sub3Inv = Invoice::create([
            'invoice_number' => 'INV-ZONE-03',
            'subscriber_id' => $sub3->id,
            'package_id' => $this->package->id,
            'amount' => 900.00,
            'due_date' => now(),
            'status' => 'paid',
        ]);

        Payment::create([
            'subscriber_id' => $sub3->id,
            'invoice_id' => $sub3Inv->id,
            'amount' => 900.00,
            'payment_date' => now(),
            'payment_method' => 'cash',
        ]);

        Livewire::test(MaximLiveStatusWidget::class)
            ->assertSuccessful()
            ->assertSee('Active Customers')
            ->assertSee('New Customers')
            ->assertSee('User Status')
            ->assertSee('New Users')
            ->assertSee('Collection [Home]')
            ->assertSee('Total Due')
            ->assertSee('Open Tickets')
            ->assertSee('SMS Sent')
            // Super admin cards MUST NOT be seen by Zone operator
            ->assertDontSee('Collection [Zone/SDT]')
            ->assertDontSee('UnAuthorized Customers')
            ->assertDontSee('FREE Users (online/total)');
    }

    public function test_zone_permissions_auto_sync_to_operator_user_and_pop(): void
    {
        $this->zone->update([
            'menu_permissions' => ['dashboard', 'subscribers', 'olt_sw'],
            'action_permissions' => ['add_subscriber', 'check_laser', 'manage_olts'],
        ]);

        $this->zoneOperator->refresh();
        $this->zonePop->refresh();

        // Check user has action permissions
        $this->assertTrue($this->zoneOperator->hasActionPermission('check_laser'));
        $this->assertTrue($this->zoneOperator->hasActionPermission('manage_olts'));
        $this->assertTrue($this->zoneOperator->hasMenuPermission('olt_sw'));

        // Check pop permission inheritance
        $this->assertTrue($this->zoneOperator->hasPopPermission('check_laser'));
        $this->assertTrue($this->zoneOperator->hasPopPermission('manage_olts'));
    }

    public function test_check_laser_and_ftth_permissions_gate_actions_and_pages(): void
    {
        // 1. Operator without check_laser or manage_olts
        $this->zone->update([
            'menu_permissions' => ['dashboard', 'subscribers'],
            'action_permissions' => ['add_subscriber'],
            'permissions' => ['add_subscriber'],
        ]);

        $this->zoneOperator->refresh();
        $this->actingAs($this->zoneOperator);

        $this->assertFalse($this->zoneOperator->hasPopPermission('check_laser'));
        $this->assertFalse($this->zoneOperator->hasPopPermission('manage_olts'));
        $this->assertFalse(OltResource::canViewAny());
        $this->assertFalse(OltDashboardPage::canAccess());

        // 2. Grant permissions
        $this->zone->update([
            'menu_permissions' => ['dashboard', 'subscribers', 'olt_sw'],
            'action_permissions' => ['add_subscriber', 'check_laser', 'manage_olts'],
        ]);

        $this->zoneOperator->refresh();

        $this->assertTrue($this->zoneOperator->hasPopPermission('check_laser'));
        $this->assertTrue($this->zoneOperator->hasPopPermission('manage_olts'));
        $this->assertTrue(OltResource::canViewAny());
        $this->assertTrue(OltDashboardPage::canAccess());
    }

    public function test_zone_operator_with_only_single_permission_has_no_other_rights(): void
    {
        // Grant ONLY check_laser to the zone
        $this->zone->update([
            'menu_permissions' => null,
            'action_permissions' => ['check_laser'],
            'permissions' => ['check_laser'],
        ]);

        $this->zoneOperator->refresh();
        $this->actingAs($this->zoneOperator);

        // 1. Action permissions: strictly only check_laser is true
        $this->assertTrue($this->zoneOperator->hasActionPermission('check_laser'));
        $this->assertFalse($this->zoneOperator->hasActionPermission('add_subscriber'));
        $this->assertFalse($this->zoneOperator->hasActionPermission('edit_subscriber'));
        $this->assertFalse($this->zoneOperator->hasActionPermission('delete_subscriber'));
        $this->assertFalse($this->zoneOperator->hasActionPermission('renew_subscriber'));
        $this->assertFalse($this->zoneOperator->hasActionPermission('add_payment'));
        $this->assertFalse($this->zoneOperator->hasActionPermission('lock_subscriber'));
        $this->assertFalse($this->zoneOperator->hasActionPermission('bulk_recharge'));
        $this->assertFalse($this->zoneOperator->hasActionPermission('disconnect_session'));
        $this->assertFalse($this->zoneOperator->hasActionPermission('sync_mikrotik'));
        $this->assertFalse($this->zoneOperator->hasActionPermission('edit_user_class'));

        // 2. Menu permissions: none are granted
        $this->assertFalse($this->zoneOperator->hasMenuPermission('dashboard'));
        $this->assertFalse($this->zoneOperator->hasMenuPermission('subscribers'));
        $this->assertFalse($this->zoneOperator->hasMenuPermission('reports'));
        $this->assertFalse($this->zoneOperator->hasMenuPermission('payments'));
        $this->assertFalse($this->zoneOperator->hasMenuPermission('settings'));
        $this->assertFalse($this->zoneOperator->hasMenuPermission('users'));

        // 3. Resource access control
        // SubscriberResource canViewAny is allowed because check_laser enables viewing subscribers to run diagnostics
        $this->assertTrue(SubscriberResource::canViewAny());
        $this->assertFalse(SubscriberResource::canCreate());
        $this->assertFalse(PaymentResource::canViewAny());
        $this->assertFalse(UserResource::canViewAny());
        $this->assertFalse(CorporateCustomerResource::canViewAny());
        $this->assertFalse(RouterResource::canViewAny());
        $this->assertFalse(OltResource::canViewAny());

        // 4. Page access control
        $this->assertFalse(QuickAddCustomerPage::canAccess());
        $this->assertFalse(CreateTicketPage::canAccess());
        $this->assertFalse(BulkSmsPage::canAccess());
        $this->assertFalse(GeneralSettingsPage::canAccess());
        $this->assertFalse(OnlineUsersPage::canAccess());
        $this->assertFalse(MisReportPage::canAccess());
        $this->assertFalse(TransactionSearchPage::canAccess());
    }
}
