<?php

namespace Tests\Feature;

use App\Filament\Pages\CustomerAnalyticsPage;
use App\Filament\Pages\DueReportPage;
use App\Filament\Pages\QuickAddCustomerPage;
use App\Filament\Pages\SessionLogPage;
use App\Filament\Resources\BillingCycleResource;
use App\Filament\Resources\DistributionBoxResource;
use App\Filament\Resources\PackageResource;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\PopResource;
use App\Filament\Resources\SubscriberResource;
use App\Models\BillingCycle;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomeSohoModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected Pop $mainPop;

    protected Zone $zone;

    protected Router $router;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mainPop = Pop::create([
            'name' => 'Main_POP',
            'code' => 'MAIN',
            'is_main' => true,
            'pop_type' => 'pop',
            'customer_prefix' => 'MAIN',
            'is_active' => true,
        ]);

        $this->adminUser = User::factory()->create([
            'pop_id' => $this->mainPop->id,
        ]);

        $this->zone = Zone::create([
            'name' => 'ALADIPUR_POP',
            'sdt_id' => '1000',
            'pop_id' => $this->mainPop->id,
            'status' => 'active',
        ]);

        $this->router = Router::create([
            'name' => 'SIGNAL-ICON-Access',
            'ip_address' => '10.248.0.112',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => 'Standard 20M Plan',
            'price' => 800,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'validity_days' => 30,
            'mikrotik_profile' => '20M_Profile',
            'is_active' => true,
        ]);
    }

    public function test_home_soho_navigation_group_is_applied_consistently(): void
    {
        $this->assertEquals('HOME / SOHO', SubscriberResource::getNavigationGroup());
        $this->assertEquals('List Customers', SubscriberResource::getNavigationLabel());

        $this->assertEquals('HOME / SOHO', PopResource::getNavigationGroup());
        $this->assertEquals('POP', PopResource::getNavigationLabel());

        $this->assertEquals('HOME / SOHO', PackageResource::getNavigationGroup());
        $this->assertEquals('Packages', PackageResource::getNavigationLabel());

        $this->assertEquals('HOME / SOHO', PaymentResource::getNavigationGroup());
        $this->assertEquals('Customer Payments', PaymentResource::getNavigationLabel());

        $this->assertEquals('HOME / SOHO', DistributionBoxResource::getNavigationGroup());
        $this->assertEquals('Box', DistributionBoxResource::getNavigationLabel());

        $this->assertEquals('HOME / SOHO', BillingCycleResource::getNavigationGroup());
        $this->assertEquals('Billing Cycle', BillingCycleResource::getNavigationLabel());
    }

    public function test_pop_creation_with_authentic_maxim_fields(): void
    {
        $this->actingAs($this->adminUser);

        $branchPop = Pop::create([
            'name' => 'ALADIPUR_POP',
            'code' => 'ALAD-01',
            'zone_id' => $this->zone->id,
            'parent_id' => $this->mainPop->id,
            'pop_type' => 'pop',
            'customer_prefix' => 'ALAD',
            'router_id' => $this->router->id,
            'manager_id' => $this->adminUser->id,
            'mac_require' => true,
            'mac_auth' => false,
            'uplink_type' => 'opticfiber',
            'core_color' => 'blue',
            'uplink_length' => 150.50,
            'latitude' => '25.0123',
            'longitude' => '89.1234',
            'enable_expiry' => true,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('pops', [
            'name' => 'ALADIPUR_POP',
            'customer_prefix' => 'ALAD',
            'core_color' => 'blue',
            'pop_type' => 'pop',
        ]);

        $this->assertEquals('ALADIPUR_POP', $branchPop->owner_label);
        $this->assertStringContainsString('SIGNAL-ICON-Access', $branchPop->router_label);
        $this->assertEquals('Off', $branchPop->mac_auth_label);
    }

    public function test_quick_add_customer_creates_subscriber_and_initial_recharge(): void
    {
        $this->actingAs($this->adminUser);

        Livewire::test(QuickAddCustomerPage::class)
            ->assertSet('data.customer_id', '1000')
            ->set('data.name', 'Quick Customer Rahim')
            ->set('data.phone', '01719999999')
            ->set('data.pppoe_username', 'rahim_quick')
            ->set('data.pppoe_password', 'secret123')
            ->set('data.package_id', $this->package->id)
            ->set('data.pop_id', $this->mainPop->id)
            ->set('data.zone_id', $this->zone->id)
            ->set('data.paid_amount', 800)
            ->set('data.connection_type', 'home_pppoe')
            ->call('create')
            ->assertHasNoErrors()
            ->assertSet('data.customer_id', '1001');

        $subscriber = Subscriber::where('pppoe_username', 'rahim_quick')->first();
        $this->assertNotNull($subscriber);
        $this->assertSame('1000', $subscriber->customer_id);
        $this->assertEquals('Quick Customer Rahim', $subscriber->name);

        // Verify initial payment was recorded
        $this->assertDatabaseHas('payments', [
            'subscriber_id' => $subscriber->id,
            'amount' => 800,
        ]);
    }

    public function test_billing_cycles_management(): void
    {
        $this->actingAs($this->adminUser);

        $cycle = BillingCycle::create([
            'name' => 'Day of 10 Cycle',
            'cycle_day' => 10,
            'type' => 'calendar_day',
            'is_active' => true,
            'description' => 'Invoices generated on the 10th of each month',
        ]);

        $this->assertDatabaseHas('billing_cycles', [
            'name' => 'Day of 10 Cycle',
            'cycle_day' => 10,
        ]);

        Livewire::test(BillingCycleResource\Pages\ListBillingCycles::class)
            ->assertSuccessful()
            ->assertSee('Day of 10 Cycle')
            ->assertSee('Day 10');
    }

    public function test_due_report_lists_debtors_and_sends_sms_reminder(): void
    {
        $this->actingAs($this->adminUser);

        $debtor = Subscriber::create([
            'name' => 'Overdue Customer Karim',
            'phone' => '01811223344',
            'pppoe_username' => 'karim_due',
            'pppoe_password' => 'pass123',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'balance' => -800.00,
            'expiry_date' => now()->subDays(5),
            'status' => 'expired',
        ]);

        Livewire::test(DueReportPage::class)
            ->assertSuccessful()
            ->assertSee('Overdue Customer Karim')
            ->assertSee('৳800.00')
            ->callTableAction('send_sms', $debtor, [
                'message' => 'Dear Karim, please pay your 800 BDT due to avoid disconnection.',
            ]);

        $this->assertDatabaseHas('sms_logs', [
            'subscriber_id' => $debtor->id,
            'phone' => '01811223344',
            'status' => 'sent',
        ]);
    }

    public function test_customer_analytics_page_renders_correctly(): void
    {
        $this->actingAs($this->adminUser);

        Subscriber::create([
            'name' => 'Active Customer',
            'phone' => '01700000010',
            'pppoe_username' => 'active_user_1',
            'pppoe_password' => 'pass123',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(30),
            'balance' => 0.00,
            'status' => 'active',
            'is_locked' => false,
        ]);

        Subscriber::create([
            'name' => 'Locked Customer',
            'phone' => '01700000020',
            'pppoe_username' => 'locked_user_1',
            'pppoe_password' => 'pass123',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->subDays(5),
            'balance' => -500.00,
            'status' => 'expired',
            'is_locked' => true,
        ]);

        Livewire::test(CustomerAnalyticsPage::class)
            ->assertSuccessful()
            ->assertSee('Active Customers (activeuser)')
            ->assertSee('Inactive / Expired (popinactive)')
            ->assertSee('Locked / Blocked (unauthuser)')
            ->assertSee('Main_POP');
    }

    public function test_session_log_page_loads_with_active_router(): void
    {
        $this->actingAs($this->adminUser);

        Livewire::test(SessionLogPage::class)
            ->assertSuccessful()
            ->assertSee('SIGNAL-ICON-Access')
            ->call('kickSession', 'test_user')
            ->assertSuccessful();
    }
}
