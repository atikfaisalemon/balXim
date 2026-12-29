<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\DueReportPage;
use App\Filament\Pages\MisReportPage;
use App\Filament\Pages\SmsSettingPage;
use App\Filament\Pages\ZoneCustomerSummary;
use App\Filament\Resources\BillingCycleResource;
use App\Filament\Resources\PopResource;
use App\Filament\Resources\SubscriberResource;
use App\Filament\Resources\ZonePaymentResource;
use App\Filament\Resources\ZoneResource;
use App\Filament\Resources\ZoneResource\Pages\CreateZone;
use App\Filament\Widgets\ZoneBalance;
use App\Models\DistributionBox;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZoneOverdraftHistory;
use App\Models\ZonePackageRate;
use App\Models\ZonePayment;
use App\Services\BillingService;
use App\Services\MikrotikService;
use App\Support\ZonePermissionCatalog;
use Database\Seeders\MortuzapurLinkPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Mockery\MockInterface;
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

    public function test_package_rate_pages_set_an_activation_rate_and_revoke_package_access(): void
    {
        $this->mock(MikrotikService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('syncSecret')->andReturn(true);
        });
        $pop = Pop::create(['name' => 'Rate Reseller POP', 'code' => 'RATE-POP', 'is_main' => false]);
        $zone = Zone::create(['name' => 'Rate Reseller', 'pop_id' => $pop->id, 'login_username' => 'rate-reseller', 'status' => 'active', 'balance' => 3000]);
        $this->actingAs($this->adminUser);

        $listUrl = ZoneResource::getUrl('package-rates', ['record' => $zone]);
        $editUrl = ZoneResource::getUrl('package-rate', ['record' => $zone, 'package' => $this->package]);
        $this->get(ZoneResource::getUrl())->assertSee($listUrl);
        $this->get($listUrl)
            ->assertSee('Available Plans')
            ->assertSee($this->package->name)
            ->assertSee($editUrl);
        $this->get($editUrl)->assertOk()->assertSeeInOrder(['জোন/রিসেলার রেট:', 'রিসেলার ব্যালান্স', 'Zone Rate', 'Total Monthly Bill', 'VAT (%)', 'VAT Amount', 'Base Amount', 'OTC']);
        $this->assertFalse($zone->packageRates()->exists());

        Livewire::test(ZoneResource\Pages\EditZonePackageRate::class, ['record' => $zone->id, 'package' => $this->package->id])
            ->assertSet('rateForm.custom_price', '')
            ->set('rateForm.custom_price', '1050')
            ->set('rateForm.vat_percent', '5')
            ->set('rateForm.one_time_charge', '25')
            ->call('savePackageRate')
            ->assertHasNoErrors()
            ->assertRedirect($listUrl);

        $this->get($listUrl)
            ->assertSee('Rate List For Rate Reseller')
            ->assertSee('1,000.00')
            ->assertSee('50.00');

        $operator = $zone->getOperatorUser();
        $this->actingAs($operator);
        $subscriber = app(BillingService::class)->registerSubscriber([
            'name' => 'Rate Customer',
            'phone' => '01718000000',
            'pppoe_username' => 'rate-customer',
            'pppoe_password' => 'test-password',
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'zone_id' => $zone->id,
            'expiry_date' => now()->addMonth(),
            'status' => 'active',
        ], $zone);

        $this->assertSame('1925.00', $zone->fresh()->balance);
        $this->assertDatabaseHas(Invoice::class, ['subscriber_id' => $subscriber->id, 'billed_zone_id' => $zone->id, 'zone_wholesale_amount' => 1075]);
        $subscriber->recharge(days: 30, paidAmount: 500);
        $this->assertSame('875.00', $zone->fresh()->balance);

        $this->actingAs($this->adminUser);
        Livewire::test(ZoneResource\Pages\ListZonePackageRates::class, ['record' => $zone->id])
            ->call('revokePackageRate', $this->package->id)->assertHasNoErrors()->assertSee('No package rates assigned.');
        $this->assertDatabaseHas(ZonePackageRate::class, ['zone_id' => $zone->id, 'package_id' => $this->package->id, 'is_enabled' => false]);

        $this->actingAs($operator);
        $this->expectException(ValidationException::class);
        $subscriber->recharge(days: 30, paidAmount: 500);
    }

    public function test_package_rate_viewers_cannot_open_the_rate_form_or_remove_access(): void
    {
        $zone = Zone::create(['name' => 'Read Only Rates']);
        $rate = $zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 350]);
        $viewer = User::factory()->for($this->pop)->create([
            'status' => 'active',
            'menu_permissions' => ['sdt_zone'],
            'action_permissions' => ['view_zone_package_rates'],
        ]);

        $this->actingAs($viewer)->get(ZoneResource::getUrl('package-rates', ['record' => $zone]))
            ->assertOk()->assertSee($this->package->name)->assertDontSee('Edit Rate');
        $this->get(ZoneResource::getUrl('package-rate', ['record' => $zone, 'package' => $this->package]))->assertForbidden();
        Livewire::test(ZoneResource\Pages\ListZonePackageRates::class, ['record' => $zone->id])
            ->call('revokePackageRate', $this->package->id)->assertForbidden();

        $this->assertTrue($rate->refresh()->is_enabled);
    }

    public function test_zone_link_permission_editor_saves_a_single_scoped_link_without_changing_other_grants(): void
    {
        $zone = Zone::create([
            'name' => 'Permission Reseller',
            'login_username' => 'permission-reseller',
            'menu_permissions' => ['dashboard', 'reports', 'sdt_zone'],
            'action_permissions' => [],
        ]);

        $editor = Livewire::actingAs($this->adminUser)->test(ZoneResource\Pages\ListZones::class)
            ->call('openModal', $zone->id, 'menu')
            ->assertSee('Edit Link Permission for Permission Reseller')
            ->assertSeeHtmlInOrder(['Ledger Report', 'Cash/Bank List', 'Bill Entry', 'PAKAGE', 'Deashboard', 'Add Customer (Lessinfo)', 'Change Password', 'Logout', 'My Rates', 'Online Payment'])
            ->assertDontSeeHtml("'authenticator_app'");
        $this->assertSame(61, substr_count($editor->html(), 'wire:change="setMenuLinkPermission('));

        $editor->call('setMenuLinkPermission', $zone->id, 'due_report', false)->assertHasNoErrors();
        $this->assertFalse($zone->fresh()->getSetting('menu_link_permissions.due_report'));
        $this->assertSame(['dashboard', 'reports', 'sdt_zone'], $zone->fresh()->menu_permissions);

        $this->actingAs($zone->getOperatorUser());
        $this->assertFalse(DueReportPage::canAccess());
        $this->assertTrue(MisReportPage::canAccess());

        Livewire::test(ZoneResource\Pages\ListZones::class)
            ->call('setMenuLinkPermission', $zone->id, 'due_report', true)->assertForbidden();
    }

    public function test_reseller_settings_save_only_the_submitted_row_and_reopen_with_persisted_values(): void
    {
        $zone = Zone::create([
            'name' => 'Settings Reseller',
            'reseller_settings' => [
                'menu_link_permissions' => ['due_report' => true],
                'show_home_invoice' => 'YES',
            ],
            'action_permissions' => ['renew_subscriber'],
        ]);

        Livewire::actingAs($this->adminUser)->test(ZoneResource\Pages\ListZones::class)
            ->call('openModal', $zone->id, 'settings')
            ->assertSeeInOrder(['Whatsapp Policy', 'Customer ID Start From', 'Billing Cycle Change', 'bKash Number', 'Rocket Number', 'Free Vouchers (OTT)', 'Hide Balance', 'Hide Pool'])
            ->assertDontSee('Save All Settings')
            ->set('resellerSettingsForm.show_home_invoice', 'NO')
            ->set('resellerSettingsForm.bkash_type', 'PER')
            ->set('resellerSettingsForm.bkash_number', '01700000000')
            ->call('saveResellerSetting', 'bkash_type')
            ->assertHasNoErrors()
            ->set('resellerSettingsForm.hide_pool', 'YES')
            ->call('saveResellerSetting', 'hide_pool')
            ->assertHasNoErrors()
            ->call('closeModal')
            ->call('openModal', $zone->id, 'settings')
            ->assertSet('resellerSettingsForm.hide_pool', 'YES')
            ->assertSet('resellerSettingsForm.show_home_invoice', 'YES');

        $this->assertSame([
            'menu_link_permissions' => ['due_report' => true],
            'show_home_invoice' => 'YES',
            'bkash_type' => 'PER',
            'bkash_number' => '01700000000',
            'hide_pool' => 'YES',
        ], $zone->refresh()->reseller_settings);
        $this->assertSame(['renew_subscriber'], $zone->action_permissions);
    }

    public function test_invalid_reseller_setting_does_not_change_saved_values(): void
    {
        $zone = Zone::create(['name' => 'Settings Reseller', 'reseller_settings' => ['default_grace_hour' => 12]]);

        Livewire::actingAs($this->adminUser)->test(ZoneResource\Pages\ListZones::class)
            ->call('openModal', $zone->id, 'settings')
            ->set('resellerSettingsForm.default_grace_hour', 24)
            ->call('saveResellerSetting', 'default_grace_hour')
            ->assertHasErrors(['resellerSettingsForm.default_grace_hour' => 'max']);

        $this->assertSame(12, $zone->refresh()->getSetting('default_grace_hour'));
    }

    public function test_zone_policies_restrict_features_without_erasing_link_and_action_grants(): void
    {
        $zone = Zone::create([
            'name' => 'Restricted Reseller',
            'login_username' => 'settings-reseller',
            'menu_permissions' => ['subscribers', 'corporate', 'sms'],
            'action_permissions' => ['add_payment', 'sms_settings', 'permanent_discount', 'export_cust_info', 'dis_report'],
            'reseller_settings' => [
                'menu_link_permissions' => ['list_corporate' => true],
                'corporate_menu' => 'NO',
                'cash_receive_disabled' => 'YES',
                'download_customer' => 'NO',
                'edit_sms_settings' => 'NO',
                'permanent_discount' => 'NO',
                'hide_balance' => 'YES',
            ],
        ]);
        $operator = $zone->getOperatorUser();
        $this->actingAs($operator);

        $this->assertFalse($operator->hasZoneMenuLinkPermission('list_corporate'));
        $this->assertFalse($operator->canReceiveCustomerPayments());
        $this->assertFalse($operator->canSetPermanentDiscount());
        $this->assertFalse($operator->canDownloadCustomers());
        $this->assertTrue(SmsSettingPage::canAccess());
        $this->assertFalse(SmsSettingPage::canSave());
        Livewire::test(ZoneBalance::class)->assertDontSee('Balance with Main');
        $this->get(route('subscribers.export-csv'))->assertForbidden();
        $this->get(route('subscribers.export-dis'))->assertForbidden();

        Filament::setCurrentPanel(Filament::getPanel('zone'));
        Livewire::test(SubscriberResource\Pages\ListSubscribers::class)
            ->call('showCustomerList')
            ->assertActionHidden('exportCsv')
            ->assertActionHidden('disReport')
            ->assertDontSeeHtml('onclick="window.exportCustomerListCsv()"');

        $this->assertTrue($zone->getSetting('menu_link_permissions.list_corporate'));
        $this->assertTrue($operator->hasActionPermission('sms_settings'));
    }

    public function test_mortuzapur_link_permissions_seeder_does_not_fail_when_zone_is_missing(): void
    {
        $otherZone = Zone::create(['name' => 'Other Reseller', 'sdt_id' => '1002']);

        $this->seed(MortuzapurLinkPermissionsSeeder::class);

        $this->assertNull($otherZone->fresh()->getSetting('menu_link_permissions'));
    }

    public function test_mortuzapur_link_permissions_match_maxim_without_changing_other_reseller_settings(): void
    {
        $zone = Zone::create([
            'name' => 'MORTUZAPUR',
            'sdt_id' => '1001',
            'login_username' => 'mortuzapur-operator',
            'menu_permissions' => ['olt_sw', 'subscribers'],
            'reseller_settings' => ['show_home_invoice' => 'YES', 'menu_link_permissions' => ['authenticator_app' => true]],
        ]);
        $otherZone = Zone::create(['name' => 'Other Reseller', 'sdt_id' => '1002']);

        $this->seed(MortuzapurLinkPermissionsSeeder::class);

        $zone->refresh();
        $links = $zone->getSetting('menu_link_permissions');
        $catalog = array_merge(...array_values(ZonePermissionCatalog::MENU_GROUPS));
        $this->assertSame([], array_diff_key($catalog, $links));
        $this->assertSame([], array_diff_key($links, $catalog));
        $this->assertSame([
            'olt_dashboard' => false,
            'olt_ports' => false,
            'quick_add_customer' => false,
            'bkash_payment' => false,
        ], array_filter($links, fn (bool $allowed): bool => ! $allowed));
        $this->assertCount(57, array_filter($links));
        $this->assertSame('YES', $zone->getSetting('show_home_invoice'));
        $this->assertNull($otherZone->fresh()->getSetting('menu_link_permissions'));

        $operator = $zone->getOperatorUser();
        foreach ($links as $link => $allowed) {
            $this->assertSame($allowed, $operator->hasZoneMenuLinkPermission($link), $link);
        }
    }

    public function test_zone_action_permission_table_toggles_legacy_permissions_and_keeps_unlisted_grants(): void
    {
        $zone = Zone::create([
            'name' => 'Permission Reseller',
            'login_username' => 'permission-reseller',
            'action_permissions' => ['renew_subscribers', 'bank_manage_accounts'],
        ]);

        $editor = Livewire::actingAs($this->adminUser)->test(ZoneResource\Pages\ListZones::class)
            ->call('openModal', $zone->id, 'action')
            ->assertSeeInOrder(['Edit Action Permission.. for Permission Reseller', 'SL', 'Group', 'Action Name', 'Allowed', 'Corp Edit Payment', 'ONU_RESTART', 'BTRC FROM EDIT', 'SMS_TO_ALL', 'EDIT_ROLE', 'Reset User Pass', 'User Edit Links'])
            ->assertDontSeeHtml("'view_passwords'");
        $this->assertSame(46, substr_count($editor->html(), 'wire:change="setActionPermission('));

        $editor->call('setActionPermission', $zone->id, 'renew_subscriber', false)->assertHasNoErrors();
        $this->assertSame(['bank_manage_accounts'], $zone->fresh()->action_permissions);
        $this->assertFalse($zone->getOperatorUser()->hasActionPermission('renew_subscriber'));

        $editor->call('setActionPermission', $zone->id, 'renew_subscriber', true)->assertHasNoErrors();
        $this->assertTrue($zone->getOperatorUser()->hasActionPermission('renew_subscriber'));
        $editor->call('setActionPermission', $zone->id, 'adjust_od', true)->assertNotFound();
    }

    public function test_paid_reseller_registration_debits_the_activation_rate_only_once(): void
    {
        $this->mock(MikrotikService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('syncSecret')->andReturn(true);
        });
        $zone = Zone::create(['name' => 'Prepaid Reseller', 'status' => 'active', 'balance' => 500]);
        $zone->packageRates()->create(['package_id' => $this->package->id, 'custom_price' => 420, 'one_time_charge' => 20]);

        $subscriber = app(BillingService::class)->registerSubscriber([
            'name' => 'Prepaid Customer',
            'phone' => '01718000000',
            'pppoe_username' => 'prepaid-customer',
            'pppoe_password' => 'test-password',
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'zone_id' => $zone->id,
            'expiry_date' => now(),
            'status' => 'active',
        ], $zone, initialPayment: 500);

        $this->assertSame('60.00', $zone->fresh()->balance);
        $this->assertDatabaseHas(Invoice::class, ['subscriber_id' => $subscriber->id, 'billed_zone_id' => $zone->id, 'zone_wholesale_amount' => 440, 'status' => 'paid']);
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_zone_add_pop_creates_owned_pops_and_rejects_cross_zone_parents(): void
    {
        $zone = Zone::create(['name' => 'POP Reseller', 'status' => 'active', 'login_username' => 'pop-reseller']);
        $otherZone = Zone::create(['name' => 'Other Reseller', 'status' => 'active']);
        $outsidePop = $otherZone->ownedPops()->create(['name' => 'Other POP', 'code' => 'OTHER-POP']);

        $this->actingAs($this->adminUser)
            ->get(PopResource::getUrl('zone', ['zone' => $zone], panel: 'admin'))
            ->assertSee('Create POP');

        Livewire::test(PopResource\Pages\ListPops::class, ['zone' => $zone->id])
            ->assertSee('Create POP')
            ->assertSee('Reseller')
            ->assertCanNotSeeTableRecords([$outsidePop])
            ->fillForm([
                'name' => 'First Reseller POP',
                'pop_type' => 'area',
                'parent_id' => $outsidePop->id,
                'is_active' => '0',
                'core_color' => 'aqua',
                'is_store' => true,
            ], 'creationForm')
            ->call('createPop')
            ->assertHasErrors('data.parent_id')
            ->set('data.parent_id', null)
            ->call('createPop')
            ->assertHasNoErrors()
            ->assertSee('First Reseller POP')
            ->assertCanNotSeeTableRecords([$outsidePop]);

        $ownPop = $zone->fresh()->pop;
        $this->assertSame('First Reseller POP', $ownPop->name);
        $this->assertSame($zone->id, $ownPop->zone_id);
        $this->assertFalse($ownPop->is_active);
        $this->assertSame('aqua', $ownPop->core_color);
        $this->assertTrue($ownPop->is_store);
        $this->assertSame('First Reseller POP', $ownPop->store_name);
        $this->assertSame($ownPop->id, $zone->getOperatorUser()->fresh()->pop_id);
    }

    public function test_zone_operator_can_view_only_their_zone_pops_and_cannot_create_them(): void
    {
        $zone = Zone::create([
            'name' => 'Operator Zone',
            'login_username' => 'reader-zone',
            'status' => 'active',
            'menu_permissions' => ['sdt_zone'],
        ]);
        $ownPop = $zone->ownedPops()->create(['name' => 'Operator POP', 'code' => 'OPERATOR-POP']);
        $otherZone = Zone::create(['name' => 'Unrelated Zone', 'status' => 'active']);

        $this->actingAs($zone->getOperatorUser())
            ->get(PopResource::getUrl('zone', ['zone' => $otherZone], panel: 'zone'))
            ->assertNotFound();
        $this->get(PopResource::getUrl('zone', ['zone' => $zone], panel: 'zone'))
            ->assertSee($ownPop->name)
            ->assertDontSee('Attach router to Operator POP')
            ->assertDontSee('Create POP');

        Filament::setCurrentPanel(Filament::getPanel('zone'));
        Livewire::test(PopResource\Pages\ListPops::class, ['zone' => $zone->id])
            ->assertTableActionHidden('assign_router', $ownPop)
            ->call('createPop')
            ->assertForbidden();
    }

    public function test_reseller_billing_day_changes_follow_the_zone_policy(): void
    {
        $zone = Zone::create([
            'name' => 'Cycle Reseller',
            'status' => 'active',
            'login_username' => 'cycle-reseller',
            'action_permissions' => ['change_billing_cycle'],
            'reseller_settings' => ['allowed_bill_cycles' => [1]],
        ]);

        Livewire::actingAs($this->adminUser)->test(ZoneResource\Pages\ListZones::class)
            ->call('openModal', $zone->id, 'billCycle')
            ->assertSee('Available Bill Cycles')
            ->call('setBillingCycleAvailability', 5, true)
            ->call('setBillingCycleAvailability', 1, false)
            ->set('billCycleForm.billing_cycle_change_allowed', true)
            ->call('saveBillCyclePolicy')
            ->assertHasNoErrors();

        $this->actingAs($zone->getOperatorUser());
        $this->assertTrue(SubscriberResource::canChangeBillingCycle());
        $this->assertSame([5 => 'Day 5'], SubscriberResource::billingCycleDayOptions());

        // Global BillingCycleResource must never be accessible to resellers
        $this->assertFalse(BillingCycleResource::canViewAny());
        $this->assertFalse(BillingCycleResource::canCreate());
        $this->get('/zone/billing-cycles')->assertForbidden();

        // Disabling billing cycle change from SDT/Zone blocks reseller billing cycle changes
        Livewire::actingAs($this->adminUser)->test(ZoneResource\Pages\ListZones::class)
            ->call('openModal', $zone->id, 'billCycle')
            ->set('billCycleForm.billing_cycle_change_allowed', false)
            ->call('saveBillCyclePolicy')
            ->assertHasNoErrors();

        $this->actingAs($zone->fresh()->getOperatorUser());
        $this->assertFalse(SubscriberResource::canChangeBillingCycle());
        $this->assertFalse(BillingCycleResource::canViewAny());
        $this->get('/zone/billing-cycles')->assertForbidden();
    }

    public function test_zone_list_overdraft_history_filters_by_date(): void
    {
        $zone = Zone::create(['name' => 'OD Reseller', 'status' => 'active']);
        $this->travelTo(now()->subDays(2), fn () => $zone->adjustOverdraft(1000, 'Earlier approval'));
        $zone->adjustOverdraft(2000, 'Current approval');

        Livewire::actingAs($this->adminUser)->test(ZoneResource\Pages\ListZones::class)
            ->call('openModal', $zone->id, 'odrep')
            ->assertSee('Earlier approval')
            ->set('odHistoryFrom', today()->toDateString())
            ->set('odHistoryThrough', today()->toDateString())
            ->call('applyOdHistoryDates')
            ->assertSee('Current approval')
            ->assertDontSee('Earlier approval');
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
            ->assertSee('1000')
            ->assertSee('Online')
            ->assertSee('Locked')
            ->assertSee('Free');

        $this->get(route('filament.admin.resources.subscribers.index', [
            'zoneId' => $zone->id,
            'matrixFilter' => 'expired',
        ]))->assertSuccessful()->assertSee('sub_expired')->assertDontSee('sub_active');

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

    public function test_zone_list_exports_match_the_status_and_search_filters(): void
    {
        Zone::create(['name' => 'North Export Match', 'status' => 'active']);
        Zone::create(['name' => 'North Export Inactive', 'status' => 'inactive']);
        Zone::create(['name' => 'South Export Active', 'status' => 'active']);
        $filters = ['status' => 'active', 'search' => 'North Export'];
        $this->actingAs($this->adminUser);

        $csv = $this->get(route('zones.export-csv', $filters))->assertSuccessful()->streamedContent();
        $this->assertStringContainsString('North Export Match', $csv);
        $this->assertStringNotContainsString('North Export Inactive', $csv);
        $this->assertStringNotContainsString('South Export Active', $csv);

        $xlsx = $this->get(route('zones.export-xlsx', $filters))
            ->assertSuccessful()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->streamedContent();
        $file = tmpfile();
        fwrite($file, $xlsx);
        $workbook = new \ZipArchive;

        try {
            $this->assertTrue($workbook->open(stream_get_meta_data($file)['uri']) === true);
            $sheet = $workbook->getFromName('xl/worksheets/sheet1.xml');
            $workbook->close();
        } finally {
            fclose($file);
        }

        $this->assertIsString($sheet);
        $this->assertStringContainsString('North Export Match', $sheet);
        $this->assertStringNotContainsString('North Export Inactive', $sheet);
        $this->assertStringNotContainsString('South Export Active', $sheet);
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

    public function test_zone_collection_report_and_csv_use_the_same_filters(): void
    {
        $zone = Zone::create(['name' => 'North Zone', 'pop_id' => $this->pop->id]);
        $otherZone = Zone::create(['name' => 'South Zone', 'pop_id' => $this->pop->id]);
        $matched = ZonePayment::create([
            'zone_id' => $zone->id,
            'amount' => 500,
            'payment_date' => '2026-07-15 15:00:00',
            'payment_method' => 'Cash',
            'received_by' => 'Counter A',
            'entry_by' => 'Billing Desk',
            'receipt_number' => 'REPORT-MATCH',
        ]);
        $outsideDate = $matched->replicate()->fill([
            'payment_date' => '2026-07-16 00:00:00',
            'receipt_number' => 'REPORT-OUTSIDE',
        ]);
        $outsideDate->save();
        $outsideZone = $matched->replicate()->fill([
            'zone_id' => $otherZone->id,
            'receipt_number' => 'REPORT-OTHER-ZONE',
        ]);
        $outsideZone->save();
        $outsideSearch = $matched->replicate()->fill(['receipt_number' => 'REPORT-OTHER-RECEIPT']);
        $outsideSearch->save();

        $filters = [
            'from_date' => '2026-07-15',
            'to_date' => '2026-07-15',
            'zone_id' => $zone->id,
            'payment_method' => 'cash',
            'received_by' => 'Counter A',
            'entry_by' => 'Billing Desk',
        ];

        $this->actingAs($this->adminUser);

        Livewire::test(ZonePaymentResource\Pages\ListZonePayments::class)
            ->filterTable('report', $filters)
            ->searchTable('North REPORT-MATCH')
            ->assertCanSeeTableRecords([$matched])
            ->assertCanNotSeeTableRecords([$outsideDate, $outsideZone, $outsideSearch])
            ->assertSee(route('zone-payments.export-csv', [...$filters, 'search' => 'North REPORT-MATCH']));

        $response = $this->get(route('zone-payments.export-csv', $filters))->assertSuccessful();
        $content = $response->streamedContent();
        $this->assertStringContainsString('REPORT-MATCH', $content);
        $this->assertStringNotContainsString('REPORT-OUTSIDE', $content);
        $this->assertStringNotContainsString('REPORT-OTHER-ZONE', $content);

        $searched = $this->get(route('zone-payments.export-csv', [...$filters, 'search' => 'North REPORT-MATCH']))
            ->assertSuccessful()->streamedContent();
        $this->assertStringContainsString('REPORT-MATCH', $searched);
        $this->assertStringNotContainsString('REPORT-OTHER-RECEIPT', $searched);

        $this->get(route('zone-payments.export-csv', ['to_date' => '2026-07-15']))
            ->assertSuccessful();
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
        Filament::setCurrentPanel(Filament::getPanel('zone'));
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
                'password_confirmation' => 'SecretPass@2026',
                'contact_name' => 'Test Operator',
                'phone' => '01700000000',
                'address' => 'Akkelpur, Joypurhat',
                'thana' => 'Akkelpur',
                'status' => 'active',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('zones', [
            'name' => 'NEW_TEST_ZONE',
            'sdt_id' => '2050',
            'login_username' => 'newzone@signalicon',
            'plain_password_hint' => null,
        ]);

        $zone = Zone::where('sdt_id', '2050')->first();
        $this->assertNotNull($zone);
        $this->assertTrue(Hash::check('SecretPass@2026', $zone->password));

        // Verify User account was auto-created
        $this->assertDatabaseHas('users', [
            'username' => 'newzone@signalicon',
            'name' => 'Test Operator',
            'plain_password_hint' => null,
        ]);

        $createdUser = User::where('username', 'newzone@signalicon')->first();
        $this->assertNotNull($createdUser);
        $this->assertTrue(Hash::check('SecretPass@2026', $createdUser->password));

        // Verify that operator can now log in via Login page using the new username
        auth()->logout();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(Login::class)
            ->fillForm([
                'login' => 'newzone@signalicon',
                'password' => 'SecretPass@2026',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.zone.pages.dashboard'));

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
            ->assertHasFormErrors([
                'login_username' => 'required',
                'password' => 'required',
                'password_confirmation' => 'required',
            ]);
    }

    public function test_create_zone_rejects_a_mismatched_password_confirmation(): void
    {
        $this->actingAs($this->adminUser);

        Livewire::test(CreateZone::class)
            ->fillForm([
                'name' => 'Confirmation Zone',
                'login_username' => 'confirmation-zone',
                'password' => 'First-Password-2026',
                'password_confirmation' => 'Different-Password-2026',
                'phone' => '01700000000',
            ])
            ->call('create')
            ->assertHasFormErrors(['password_confirmation' => 'same']);

        $this->assertDatabaseMissing('users', ['username' => 'confirmation-zone']);
    }
}
