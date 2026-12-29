<?php

namespace Tests\Feature;

use App\Filament\Pages\BulkSmsPage;
use App\Filament\Pages\CreateTicketPage;
use App\Filament\Pages\GeneralSettingsPage;
use App\Filament\Pages\MisReportPage;
use App\Filament\Pages\OltDashboardPage;
use App\Filament\Pages\OnlineUsersPage;
use App\Filament\Pages\QuickAddCustomerPage;
use App\Filament\Pages\SmsSyncPage;
use App\Filament\Pages\TransactionSearchPage;
use App\Filament\Resources\CorporateCustomerResource;
use App\Filament\Resources\OltResource;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\RouterResource;
use App\Filament\Resources\SubscriberResource;
use App\Filament\Resources\SubscriberResource\Pages\ListSubscribers;
use App\Filament\Resources\SubscriberResource\Pages\ViewSubscriber;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Filament\Resources\ZoneResource\Pages\ListZones;
use App\Filament\Widgets\MaximLiveStatusWidget;
use App\Filament\Widgets\ZoneBalance;
use App\Models\BankMapping;
use App\Models\CashBankAccount;
use App\Models\Invoice;
use App\Models\LedgerEntry;
use App\Models\MobileBankingLog;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Router;
use App\Models\SmsLog;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZonePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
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
        $this->actingAs($this->admin);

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
        $this->actingAs($this->zoneOperator);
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

        // Zone Collection should strictly be 1250, NOT 7250!
        $this->assertEquals(1250.00, $data['monthCollection']);
        // Zone Due should strictly be 750, NOT 3750!
        $this->assertEquals(750.00, $data['homeDue']);
        // Zone active count should strictly be 1
        $this->assertEquals(1, $data['activeCount']);
    }

    public function test_zone_operator_dashboard_renders_reseller_cards_with_own_zone_totals(): void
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
            ->assertSee('User Status')
            ->assertSee('New Users')
            ->assertSee('Collection [Home]')
            ->assertSee('Total Due')
            ->assertSee('Open Tickets')
            ->assertSee('SMS Sent')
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
        // The reseller owner can view their customer and staff lists.
        $this->assertTrue(SubscriberResource::canViewAny());
        $this->assertFalse(SubscriberResource::canCreate());
        $this->assertFalse(PaymentResource::canViewAny());
        $this->assertTrue(UserResource::canViewAny());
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

    public function test_zone_operator_cannot_change_zone_permissions_or_record_own_settlement(): void
    {
        $this->zone->update([
            'menu_permissions' => ['dashboard', 'sdt_zone'],
            'action_permissions' => ['user_edit_action', 'add_payment'],
        ]);
        $this->actingAs($this->zoneOperator->refresh());

        Livewire::test(ListZones::class)
            ->call('executeSaveActionPermissions', $this->zone->id, ['adjust_od'])
            ->assertForbidden();

        Livewire::test(ListZones::class)
            ->call('executeAddZonePayment', $this->zone->id, ['amount' => 500])
            ->assertForbidden();

        $this->assertSame(['user_edit_action', 'add_payment'], $this->zone->fresh()->action_permissions);
        $this->assertDatabaseCount('zone_payments', 0);
    }

    public function test_explicit_customer_zone_takes_precedence_over_legacy_pop(): void
    {
        $otherZone = Zone::create(['name' => 'Another Zone', 'sdt_id' => '9021']);
        $customer = Subscriber::create([
            'name' => 'Other Zone Subscriber',
            'phone' => '01700000001',
            'pppoe_username' => 'other-zone-subscriber',
            'pppoe_password' => 'secret',
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'zone_id' => $otherZone->id,
            'expiry_date' => now()->addMonth(),
        ]);
        Subscriber::whereKey($customer->id)->update(['pop_id' => $this->zonePop->id]);

        $this->actingAs($this->zoneOperator);
        $this->assertFalse(SubscriberResource::getEloquentQuery()->whereKey($customer->id)->exists());
        $this->get(route('filament.zone.resources.subscribers.view', $customer))->assertNotFound();

        $this->actingAs($this->admin);
        $this->assertTrue(SubscriberResource::getEloquentQuery()->whereKey($customer->id)->exists());
    }

    public function test_zone_owner_creates_staff_with_permissions_bounded_by_the_zone(): void
    {
        $this->zone->update([
            'menu_permissions' => ['dashboard', 'users', 'payments'],
            'action_permissions' => ['user_create_staff', 'user_edit_links', 'user_edit_action', 'add_payment'],
        ]);
        $this->actingAs($this->zoneOperator->refresh());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Zone counter staff',
                'username' => 'counter.zone',
                'email' => 'counter.zone@example.test',
                'password' => 'test-password',
                'password_confirmation' => 'test-password',
                'mobile' => '01700000000',
                'address' => 'Akkelpur',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
                'role' => 'Operations',
                'menu_permissions' => ['dashboard', 'payments'],
                'action_permissions' => ['add_payment'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $staff = User::where('username', 'counter.zone')->sole();
        $this->assertSame($this->zonePop->id, $staff->pop_id);
        $this->assertNull($staff->plain_password_hint);
        $this->assertTrue($staff->hasMenuPermission('payments'));
        $this->assertTrue($staff->hasActionPermission('add_payment'));
        $this->assertFalse($staff->hasActionPermission('user_edit_action'));
        $this->assertFalse($staff->hasMenuPermission('users'));

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$staff])
            ->assertCanNotSeeTableRecords([$this->admin])
            ->callTableAction('actionPermissions', $staff, data: ['action_permissions' => []])
            ->assertHasNoTableActionErrors();

        $this->assertFalse($staff->fresh()->hasActionPermission('add_payment'));
        $this->actingAs($staff->fresh());
        $this->get(route('filament.zone.resources.users.create'))->assertForbidden();
    }

    public function test_reseller_cannot_create_staff_with_a_main_panel_role(): void
    {
        $this->zone->update([
            'menu_permissions' => ['dashboard', 'users'],
            'action_permissions' => ['user_create_staff'],
        ]);
        $this->actingAs($this->zoneOperator->refresh());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Invalid Reseller Staff',
                'username' => 'invalid.zone.staff',
                'role' => 'NOC',
            ])
            ->call('create')
            ->assertHasFormErrors(['role' => 'in']);

        $this->assertDatabaseMissing('users', ['username' => 'invalid.zone.staff']);
    }

    public function test_revoking_zone_permissions_also_revokes_delegated_staff_rights(): void
    {
        $this->zone->update([
            'menu_permissions' => ['dashboard', 'payments'],
            'action_permissions' => ['add_payment'],
        ]);
        $staff = User::factory()->create([
            'pop_id' => $this->zonePop->id,
            'menu_permissions' => ['payments', 'users'],
            'action_permissions' => ['add_payment', 'user_edit_action'],
        ]);

        $this->assertTrue($staff->hasActionPermission('add_payment'));
        $this->assertFalse($staff->hasActionPermission('user_edit_action'));
        $this->assertFalse($staff->hasMenuPermission('users'));

        $this->zone->update(['menu_permissions' => ['dashboard'], 'action_permissions' => []]);
        $staff->refresh();

        $this->assertFalse($staff->hasMenuPermission('payments'));
        $this->assertFalse($staff->hasActionPermission('add_payment'));
    }

    public function test_reseller_owner_has_scoped_default_panel_lists_with_no_granted_permissions(): void
    {
        $this->zone->update(['menu_permissions' => [], 'action_permissions' => []]);
        $customer = $this->createZoneBillingCustomer();
        $mainCustomer = $this->createZoneBillingCustomer([
            'name' => 'Main-only customer',
            'pppoe_username' => 'main-only-customer',
            'pop_id' => $this->mainPop->id,
        ]);
        $accountsUrl = route('filament.zone.resources.cash-bank-accounts.index');
        $usersUrl = route('filament.zone.resources.users.index');
        $customersUrl = route('filament.zone.resources.subscribers.index');

        $this->actingAs($this->zoneOperator->fresh())->get(route('filament.zone.pages.dashboard'))
            ->assertSee($accountsUrl)
            ->assertSee($usersUrl)
            ->assertSee($customersUrl);
        $this->get($accountsUrl)->assertSee('Cash Balance List')->assertSee($this->zone->name);
        $this->get($usersUrl)->assertSee($this->zoneOperator->name)->assertDontSee($this->admin->name);
        $this->get($customersUrl.'?viewMode=list')
            ->assertSee($customer->name)
            ->assertDontSee($mainCustomer->name);
        $this->get(route('filament.zone.resources.subscribers.view', ['record' => $mainCustomer]))->assertNotFound();
        $this->get(route('filament.zone.resources.subscribers.create'))->assertForbidden();
        $this->get(route('filament.zone.resources.users.create'))->assertForbidden();

        $staff = User::factory()->create(['pop_id' => $this->zonePop->id]);
        $this->flushSession()->actingAs($staff)->get($customersUrl)->assertForbidden();
        $this->get($usersUrl)->assertForbidden();
        $this->get($accountsUrl)->assertForbidden();
    }

    public function test_granting_payment_gateway_report_shows_only_the_resellers_transactions(): void
    {
        $this->zone->update(['menu_permissions' => [], 'action_permissions' => []]);
        MobileBankingLog::create(['gateway' => 'BKASH', 'channel' => 'PGW', 'amount' => 500, 'trx_id' => 'RESELLER-PGW-123', 'zone_id' => $this->zone->id]);
        MobileBankingLog::create(['gateway' => 'BKASH', 'channel' => 'PGW', 'amount' => 750, 'trx_id' => 'MAIN-PGW-987', 'pop_id' => $this->mainPop->id]);
        $report = route('filament.zone.pages.payment-gateway-report-page');

        $this->actingAs($this->zoneOperator->fresh())->get($report)->assertForbidden();
        Livewire::actingAs($this->admin)->test(ListZones::class)
            ->call('openModal', $this->zone->id, 'menu')
            ->call('setMenuLinkPermission', $this->zone->id, 'payment_gateway_report', true)->assertHasNoErrors();

        $this->actingAs($this->zoneOperator->fresh())->get($report)
            ->assertSee('RESELLER-PGW-123')
            ->assertDontSee('MAIN-PGW-987');
    }

    public function test_reseller_sms_sync_link_shows_only_logs_for_its_own_customers(): void
    {
        $this->zone->update(['reseller_settings' => ['menu_link_permissions' => ['sms_synced_data' => true]]]);
        $ownCustomer = $this->createZoneBillingCustomer();
        $mainCustomer = $this->createZoneBillingCustomer(['pppoe_username' => 'hq-customer', 'pop_id' => $this->mainPop->id]);
        $ownLog = SmsLog::create(['subscriber_id' => $ownCustomer->id, 'phone' => $ownCustomer->phone, 'message' => 'Zone alert', 'status' => 'sent', 'sent_at' => now()]);
        $mainLog = SmsLog::create(['subscriber_id' => $mainCustomer->id, 'phone' => $mainCustomer->phone, 'message' => 'Main panel alert', 'status' => 'sent', 'sent_at' => now()]);

        Livewire::actingAs($this->zoneOperator->fresh())->test(SmsSyncPage::class)
            ->assertCanSeeTableRecords([$ownLog])
            ->assertCanNotSeeTableRecords([$mainLog]);
    }

    public function test_zone_recharge_spends_admin_cash_deposits_and_stops_at_zero(): void
    {
        $this->zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 380, 'is_enabled' => true]);
        $customer = $this->createZoneBillingCustomer();

        $this->actingAs($this->admin);
        Livewire::test(ListZones::class)->call('executeAddZonePayment', $this->zone->id, ['amount' => 760, 'payment_method' => 'cash'])
            ->assertNotified('Payment Credited');

        $this->actingAs($this->zoneOperator)->get('/zone')->assertSuccessful()
            ->assertSee('title="Balance with Main"', false)
            ->assertSeeText('[ 760.00 ]');

        $recharge = Livewire::test(ListSubscribers::class);
        $recharge->call('executeRecharge', $customer->id, 2, 1000, 'credit')->assertNotified('Recharge Successful!');
        $this->assertSame('0.00', $this->zone->fresh()->balance);
        $invoice = $customer->invoices()->sole();
        $this->assertSame($this->zone->id, $invoice->billed_zone_id);
        $this->assertSame('760.00', $invoice->zone_wholesale_amount);
        $expiry = $customer->fresh()->expiry_date->toDateString();

        $recharge->call('executeRecharge', $customer->id, 1, 500, 'credit')
            ->assertNotified('Insufficient reseller balance and overdraft. Ask the main admin to deposit cash or increase the OD limit.');
        $this->assertSame($expiry, $customer->fresh()->expiry_date->toDateString());
        $this->assertSame(1, $customer->invoices()->count());
        $this->assertSame(1, $customer->payments()->count());

        $this->actingAs($this->admin);
        Livewire::test(ListZones::class)->call('executeAddZonePayment', $this->zone->id, ['amount' => 380, 'payment_method' => 'cash'])
            ->assertNotified('Payment Credited');
        Livewire::actingAs($this->zoneOperator)->test(ListSubscribers::class)
            ->call('executeRecharge', $customer->id, 1, 500, 'credit')->assertNotified('Recharge Successful!');
        $this->assertSame('0.00', $this->zone->fresh()->balance);
        $this->assertSame(2, $customer->invoices()->count());
    }

    public function test_reseller_can_recharge_at_zero_cash_until_the_admin_overdraft_limit_is_reached(): void
    {
        $this->zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 380.15]);
        $customer = $this->createZoneBillingCustomer();

        Livewire::actingAs($this->admin)->test(ListZones::class)
            ->call('executeAdjustOd', $this->zone->id, ['overdraft_limit' => '760.30', 'withdraw_date' => ''])
            ->assertNotified('OD Limit Updated');
        $this->assertSame('0.00', $this->zone->fresh()->balance);

        $recharge = Livewire::actingAs($this->zoneOperator)->test(ListSubscribers::class);
        $recharge->call('executeRecharge', $customer->id, 1, 500, 'credit')->assertNotified('Recharge Successful!');
        $this->assertSame('-380.15', $this->zone->fresh()->balance);
        $this->actingAs($this->zoneOperator->fresh())->get('/zone')->assertSuccessful()
            ->assertSee('title="Balance with Main"', false)
            ->assertSeeText('[ -380.15 ]')
            ->assertDontSeeText('Available to Recharge')
            ->assertDontSeeText('Due Balance');

        $recharge->call('executeRecharge', $customer->id, 1, 500, 'credit')->assertNotified('Recharge Successful!');
        $expiry = $customer->fresh()->expiry_date->toDateString();
        $recharge->call('executeRecharge', $customer->id, 1, 500, 'credit')
            ->assertNotified('Insufficient reseller balance and overdraft. Ask the main admin to deposit cash or increase the OD limit.');

        $this->assertSame('-760.30', $this->zone->fresh()->balance);
        $this->assertSame($expiry, $customer->fresh()->expiry_date->toDateString());
        $this->assertSame(2, $customer->invoices()->count());
    }

    public function test_admin_cash_deposits_reduce_negative_due_before_creating_a_positive_reseller_balance(): void
    {
        $this->zone->update(['balance' => -760.30, 'overdraft_limit' => 1000]);

        Livewire::actingAs($this->admin)->test(ListZones::class)
            ->call('executeAddZonePayment', $this->zone->id, ['amount' => 300, 'payment_method' => 'cash'])
            ->assertNotified('Payment Credited');
        $this->assertSame('-460.30', $this->zone->fresh()->balance);
        $this->actingAs($this->zoneOperator->fresh())->get('/zone')
            ->assertSee('title="Balance with Main"', false)
            ->assertSeeText('[ -460.30 ]');

        Livewire::actingAs($this->admin)->test(ListZones::class)
            ->call('executeAddZonePayment', $this->zone->id, ['amount' => 500, 'payment_method' => 'cash'])
            ->assertNotified('Payment Credited');
        $this->assertSame('39.70', $this->zone->fresh()->balance);
        $this->actingAs($this->zoneOperator->fresh())->get('/zone')
            ->assertSee('title="Balance with Main"', false)
            ->assertSeeText('[ 39.70 ]');
    }

    public function test_overdraft_withdrawal_applies_the_scheduled_limit_until_admin_clears_it(): void
    {
        $this->freezeTime();
        $this->zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 380]);
        $customer = $this->createZoneBillingCustomer();
        Livewire::actingAs($this->admin)->test(ListZones::class)->call('executeAdjustOd', $this->zone->id, [
            'overdraft_limit' => '760',
            'withdraw_date' => today()->addDay()->toDateString(),
            'od_after_withdraw' => '500',
        ])->assertNotified('OD Limit Updated');

        $recharge = Livewire::actingAs($this->zoneOperator)->test(ListSubscribers::class);
        $recharge->call('executeRecharge', $customer->id, 1, 500, 'credit')->assertNotified('Recharge Successful!');
        $this->travel(1)->day();
        $recharge->call('executeRecharge', $customer->id, 1, 500, 'credit')
            ->assertNotified('Insufficient reseller balance and overdraft. Ask the main admin to deposit cash or increase the OD limit.');
        $this->assertSame('-380.00', $this->zone->fresh()->balance);

        Livewire::actingAs($this->admin)->test(ListZones::class)
            ->call('executeAdjustOd', $this->zone->id, ['overdraft_limit' => '800', 'withdraw_date' => ''])
            ->assertNotified('OD Limit Updated');
        $this->assertNull($this->zone->fresh()->withdraw_date);

        Livewire::actingAs($this->zoneOperator)->test(ListSubscribers::class)
            ->call('executeRecharge', $customer->id, 1, 500, 'credit')->assertNotified('Recharge Successful!');
        $this->assertSame('-760.00', $this->zone->fresh()->balance);
    }

    public function test_zone_billing_cycle_charges_only_extra_days_and_rolls_back_when_cash_is_short(): void
    {
        $this->travelTo(now()->setDate(2026, 1, 1));
        $this->zone->update([
            'balance' => 60.00,
            'billing_cycle_change_allowed' => true,
            'action_permissions' => ['change_billing_cycle'],
        ]);
        $this->zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 380, 'is_enabled' => true]);
        $customer = $this->createZoneBillingCustomer(['expiry_date' => '2026-01-10 12:00:00']);
        $page = Livewire::actingAs($this->zoneOperator->refresh())->test(ViewSubscriber::class, ['record' => $customer->id]);

        $page->call('executeChangeBillingCycle', 15, 'credit')
            ->assertNotified('Insufficient reseller balance and overdraft. Ask the main admin to deposit cash or increase the OD limit.');
        $this->assertSame(10, $customer->fresh()->billing_cycle_day);
        $this->assertSame('60.00', $this->zone->fresh()->balance);
        $this->assertSame(0, $customer->invoices()->count());

        $this->zone->addPayment(['amount' => 1.00]);
        $page->call('executeChangeBillingCycle', 15, 'credit')->assertNotified('Billing Cycle Updated');
        $this->assertSame('2026-01-15', $customer->fresh()->expiry_date->toDateString());
        $this->assertSame('0.00', $this->zone->fresh()->balance);
        $this->assertSame('61.00', $customer->invoices()->sole()->zone_wholesale_amount);
        $this->assertSame(0, $customer->payments()->count());

        $page->call('executeChangeBillingCycle', 12, 'credit')->assertNotified('Billing Cycle Updated');
        $this->assertSame('2026-01-12', $customer->fresh()->expiry_date->toDateString());
        $this->assertSame('37.00', $this->zone->fresh()->balance);
    }

    public function test_main_panel_can_recharge_and_change_cycle_without_a_reseller_rate_or_cash(): void
    {
        $this->travelTo(now()->setDate(2026, 1, 1));
        $resellerCustomer = $this->createZoneBillingCustomer(['expiry_date' => '2026-01-10 12:00:00']);
        $mainCustomer = $this->createZoneBillingCustomer([
            'pppoe_username' => 'main-panel-customer',
            'pop_id' => $this->mainPop->id,
            'zone_id' => null,
            'expiry_date' => '2026-01-10 12:00:00',
        ]);

        Livewire::actingAs($this->zoneOperator)->test(ListSubscribers::class)
            ->call('executeRecharge', $resellerCustomer->id, 1, 500, 'credit')
            ->assertNotified('An active zone package rate is required. Ask the main admin to check the reseller package rates.');
        $this->assertSame(0, $resellerCustomer->invoices()->count());

        Livewire::actingAs($this->admin)->test(ViewSubscriber::class, ['record' => $resellerCustomer->id])
            ->call('executeRecharge', $resellerCustomer->id, 1, 500, 'credit')
            ->assertNotified('Action Restricted');

        $page = Livewire::actingAs($this->admin)->test(ViewSubscriber::class, ['record' => $mainCustomer->id]);
        $page->call('executeRecharge', $mainCustomer->id, 1, 500, 'credit')->assertNotified('Recharge Successful!');
        $page->call('executeChangeBillingCycle', 15, 'credit')
            ->assertNotified('Billing Cycle Updated');

        $this->assertSame('2026-02-15', $mainCustomer->fresh()->expiry_date->toDateString());
        $this->assertSame('0.00', $this->zone->fresh()->balance);
        $this->assertNull($mainCustomer->invoices()->first()->billed_zone_id);
    }

    public function test_zone_bulk_recharge_rolls_back_when_cash_covers_only_one_customer(): void
    {
        $this->zone->update(['balance' => 380, 'action_permissions' => [...$this->zone->action_permissions, 'bulk_recharge']]);
        $this->zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 380, 'is_enabled' => true]);
        $first = $this->createZoneBillingCustomer();
        $second = $this->createZoneBillingCustomer(['pppoe_username' => 'second-wholesale-customer']);

        Livewire::actingAs($this->zoneOperator->fresh())->test(ListSubscribers::class)
            ->set('selectedCustomers', [(string) $first->id, (string) $second->id])
            ->call('bulkRecharge')
            ->assertNotified('Insufficient reseller balance and overdraft. Ask the main admin to deposit cash or increase the OD limit.');

        $this->assertSame('380.00', $this->zone->fresh()->balance);
        $this->assertTrue($first->expiry_date->equalTo($first->fresh()->expiry_date));
        $this->assertTrue($second->expiry_date->equalTo($second->fresh()->expiry_date));
        $this->assertDatabaseEmpty('invoices');
        $this->assertDatabaseEmpty('payments');
    }

    public function test_zone_recharge_shows_only_its_pop_account_and_credits_that_account(): void
    {
        $this->zone->update(['balance' => 380]);
        $this->zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 380]);
        $customer = $this->createZoneBillingCustomer();
        $drawer = CashBankAccount::where('pop_id', $this->zonePop->id)->sole();
        $mainDrawer = CashBankAccount::create([
            'name' => 'Main Panel Cash Drawer', 'type' => 'cash', 'user_id' => $this->admin->id,
            'pop_id' => $this->mainPop->id, 'current_balance' => 100, 'is_active' => true,
        ]);
        $otherDrawer = CashBankAccount::create([
            'name' => 'Secondary Zone Drawer', 'type' => 'cash', 'pop_id' => $this->zonePop->id,
            'current_balance' => 0, 'is_active' => true,
        ]);

        Livewire::actingAs($this->zoneOperator)->test(ViewSubscriber::class, ['record' => $customer->id])
            ->mountAction('recharge')
            ->assertSeeHtml('<span>ALADIPUR_ZONE</span>')
            ->assertDontSee($this->admin->username)
            ->assertDontSee($mainDrawer->name)
            ->assertDontSee($otherDrawer->name)
            ->call('executeRecharge', $customer->id, 1, 500, 'cash', 500)
            ->assertNotified('Recharge Successful!');

        $payment = $customer->payments()->sole();
        $this->assertSame($drawer->name, $payment->received_by);
        $this->assertSame($this->zoneOperator->id, $payment->collector_id);
        $this->assertSame($drawer->id, LedgerEntry::where('payment_id', $payment->id)->where('debit', '>', 0)->sole()->cash_bank_account_id);
        $this->assertSame('500.00', $drawer->fresh()->current_balance);
        $this->assertSame('100.00', $mainDrawer->fresh()->current_balance);
        $this->assertSame('0.00', $otherDrawer->fresh()->current_balance);
    }

    public function test_reseller_bkash_payment_posts_to_the_configured_merchant_ledger(): void
    {
        $ledger = CashBankAccount::create([
            'name' => 'Reseller bKash Ledger',
            'type' => 'mobile_banking',
            'zone_id' => $this->zone->id,
            'pop_id' => $this->zonePop->id,
            'is_active' => true,
        ]);
        $this->zone->update(['reseller_settings' => ['bkash_type' => 'YES', 'bkash_ledger_id' => $ledger->id]]);
        $customer = $this->createZoneBillingCustomer();
        $this->actingAs($this->zoneOperator->fresh());

        $payment = $customer->receivePayment(amount: 300, paymentMethod: 'bkash', collectorId: $this->zoneOperator->id);

        $this->assertSame($ledger->name, $payment->received_by);
        $this->assertSame($ledger->id, LedgerEntry::where('payment_id', $payment->id)->where('debit', '>', 0)->sole()->cash_bank_account_id);
        $this->assertSame('300.00', $ledger->fresh()->current_balance);
    }

    public function test_reseller_header_refreshes_after_customer_recharge_without_reloading_the_page(): void
    {
        $this->zone->update(['balance' => -320.48, 'overdraft_limit' => 2000]);
        $this->zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 100]);
        $customer = $this->createZoneBillingCustomer();

        $this->actingAs($this->zoneOperator)->get('/zone')
            ->assertSeeLivewire(ZoneBalance::class);
        $header = Livewire::test(ZoneBalance::class)->assertSee('[ -320.48 ]');

        Livewire::test(ViewSubscriber::class, ['record' => $customer->id])
            ->call('executeRecharge', $customer->id, 1, 500, 'cash', 500)
            ->assertNotified('Recharge Successful!')
            ->assertDispatched('zone-balance-updated');

        $header->dispatch('zone-balance-updated')->assertSee('[ -420.48 ]')->assertDontSee('[ -320.48 ]');
    }

    public function test_reseller_recharge_rejects_a_main_panel_collector(): void
    {
        $this->zone->update(['balance' => 380]);
        $this->zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 380]);
        $customer = $this->createZoneBillingCustomer();

        Livewire::actingAs($this->zoneOperator)->test(ListSubscribers::class)
            ->call('executeRecharge', $customer->id, 1, 500, 'cash', 500, 0, $this->admin->id)
            ->assertNotFound();

        $this->assertSame('380.00', $this->zone->fresh()->balance);
        $this->assertDatabaseEmpty('invoices');
        $this->assertDatabaseEmpty('payments');
        $this->assertDatabaseEmpty('ledger_entries');
    }

    public function test_reseller_cash_recharge_rolls_back_when_its_pop_account_is_inactive(): void
    {
        $this->zone->update(['balance' => 380]);
        $this->zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 380]);
        $customer = $this->createZoneBillingCustomer();
        CashBankAccount::where('pop_id', $this->zonePop->id)->update(['is_active' => false]);

        Livewire::actingAs($this->zoneOperator)->test(ViewSubscriber::class, ['record' => $customer->id])
            ->call('executeRecharge', $customer->id, 1, 500, 'cash', 500)
            ->assertNotified('No POP cash account is available for this collection.');

        $this->assertSame('380.00', $this->zone->fresh()->balance);
        $this->assertDatabaseEmpty('payments');
        $this->assertDatabaseEmpty('invoices');
    }

    public function test_main_panel_recharge_credits_its_own_account_for_a_reseller_customer(): void
    {
        $resellerCustomer = $this->createZoneBillingCustomer();
        $mainCustomer = $this->createZoneBillingCustomer([
            'pppoe_username' => 'main-cash-customer',
            'pop_id' => $this->mainPop->id,
            'zone_id' => null,
        ]);
        $drawer = CashBankAccount::where('pop_id', $this->zonePop->id)->sole();
        $mainDrawer = CashBankAccount::create([
            'name' => 'Main Panel Cash Drawer', 'type' => 'cash', 'user_id' => $this->admin->id,
            'pop_id' => $this->mainPop->id, 'current_balance' => 100, 'is_active' => true,
        ]);

        Livewire::actingAs($this->admin)->test(ViewSubscriber::class, ['record' => $resellerCustomer->id])
            ->call('executeRecharge', $resellerCustomer->id, 1, 500, 'cash', 500, 0, $this->admin->id)
            ->assertNotified('Action Restricted');

        Livewire::actingAs($this->admin)->test(ViewSubscriber::class, ['record' => $mainCustomer->id])
            ->mountAction('recharge')
            ->assertSee($this->admin->username)
            ->assertDontSee($this->zoneOperator->username)
            ->call('executeRecharge', $mainCustomer->id, 1, 500, 'cash', 500, 0, $this->admin->id)
            ->assertNotified('Recharge Successful!');

        $this->assertSame('600.00', $mainDrawer->fresh()->current_balance);
        $this->assertSame('0.00', $drawer->fresh()->current_balance);
        $payment = $mainCustomer->payments()->sole();
        $entry = LedgerEntry::where('payment_id', $payment->id)->where('debit', '>', 0)->sole();
        $this->assertSame($this->mainPop->id, $entry->pop_id);
        $this->assertNull($entry->zone_id);
    }

    public function test_collection_posts_to_the_employee_mapping_and_view_only_rejects_the_next_receipt(): void
    {
        $subscriber = $this->createZoneBillingCustomer();
        $employee = User::factory()->for($this->mainPop)->create(['action_permissions' => ['add_payment']]);
        $headOffice = CashBankAccount::create(['name' => 'Central Bank', 'type' => 'cash', 'pop_id' => $this->mainPop->id]);
        $drawer = CashBankAccount::create(['name' => 'Employee Drawer', 'type' => 'cash', 'pop_id' => $this->mainPop->id]);
        $mapping = BankMapping::create(['user_id' => $employee->id, 'cash_bank_account_id' => $drawer->id,
            'can_deposit' => true, 'can_withdraw' => true]);
        $invoice = Invoice::create(['subscriber_id' => $subscriber->id, 'package_id' => $this->package->id,
            'invoice_number' => 'MAPPED-COLLECTION-01', 'amount' => 650, 'due_date' => now(), 'status' => 'paid']);
        $receipt = ['subscriber_id' => $subscriber->id, 'invoice_id' => $invoice->id, 'amount' => 650,
            'payment_method' => 'cash', 'payment_date' => now()];

        $this->actingAs($employee);
        $payment = Payment::create($receipt);
        $this->assertSame('650.00', $drawer->fresh()->current_balance);
        $this->assertSame('0.00', $headOffice->fresh()->current_balance);
        $this->assertDatabaseHas('ledger_entries', ['payment_id' => $payment->id, 'cash_bank_account_id' => $drawer->id]);

        $mapping->update(['can_deposit' => false, 'can_withdraw' => false]);

        try {
            Payment::create($receipt);
            $this->fail('A view-only bank assignment must reject payment entry.');
        } catch (ValidationException $exception) {
            $this->assertSame(['No assigned Cash/Bank account can receive this payment.'], $exception->errors()['amount']);
        }

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('650.00', $drawer->fresh()->current_balance);
    }

    /** @param array<string, mixed> $attributes */
    private function createZoneBillingCustomer(array $attributes = []): Subscriber
    {
        return Subscriber::create([
            'name' => 'Wholesale customer',
            'phone' => '01700000135',
            'pppoe_username' => 'wholesale-customer',
            'pppoe_password' => 'example',
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'pop_id' => $this->zonePop->id,
            'expiry_date' => now()->addMonth(),
            'billing_cycle_day' => 10,
            ...$attributes,
        ]);
    }
}
