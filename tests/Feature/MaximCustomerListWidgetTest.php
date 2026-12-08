<?php

namespace Tests\Feature;

use App\Filament\Resources\SubscriberResource\Pages\ListSubscribers;
use App\Filament\Resources\SubscriberResource\Widgets\MaximCustomerListWidget;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaximCustomerListWidgetTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Pop $mainPop;

    protected Pop $zonePop;

    protected Router $router;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mainPop = Pop::create([
            'name' => 'Main_POP',
            'code' => 'MAIN',
            'is_main' => true,
        ]);

        $this->zonePop = Pop::create([
            'name' => 'ALADIPUR_POP',
            'code' => 'ALA',
            'is_main' => false,
        ]);

        $this->admin = User::create([
            'name' => 'Super Admin',
            'username' => 'admin',
            'email' => 'admin@signalicon.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'pop_id' => $this->mainPop->id,
        ]);

        $this->router = Router::create([
            'name' => 'Core Router',
            'ip_address' => '192.168.1.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $this->package = Package::create([
            'name' => 'Standard 10M',
            'price' => 500,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'mikrotik_profile' => 'default',
            'validity_days' => 30,
        ]);
    }

    public function test_ok_list_and_counts_exclude_elapsed_expiry_even_when_status_is_active(): void
    {
        $this->freezeTime();
        $this->actingAs($this->admin);
        $base = [
            'name' => 'Expiry Test', 'phone' => '01711111111', 'pppoe_password' => 'pass',
            'pop_id' => $this->mainPop->id, 'router_id' => $this->router->id,
            'package_id' => $this->package->id, 'status' => 'active',
            'balance' => 0, 'is_locked' => false, 'billing_cycle_day' => 10,
        ];
        foreach ([
            'elapsed_active' => ['expiry_date' => now()->subSecond()],
            'expires_now' => ['expiry_date' => now()],
            'valid_due' => ['expiry_date' => now()->addDay(), 'balance' => -500],
            'valid_paid' => ['expiry_date' => now()->addDay()],
            'locked_valid' => ['expiry_date' => now()->addDay(), 'is_locked' => true],
            'disabled_valid' => ['expiry_date' => now()->addDay(), 'status' => 'disabled'],
        ] as $username => $overrides) {
            Subscriber::create([...$base, 'pppoe_username' => $username, ...$overrides]);
        }

        foreach (['ok', 'NE'] as $filter) {
            Livewire::test(ListSubscribers::class)
                ->call('updateMatrixFilter', $filter, $this->mainPop->id)
                ->assertSee('valid_due')->assertSee('valid_paid')
                ->assertDontSee('elapsed_active')->assertDontSee('expires_now')
                ->assertDontSee('locked_valid')
                ->assertDontSee('disabled_valid');
        }

        $data = Livewire::test(MaximCustomerListWidget::class)->instance()->getViewData();
        $row = collect($data['rows'])->firstWhere('id', $this->mainPop->id);
        $this->assertSame(2, $row['ok']);
        $this->assertSame(2, $row['cycles'][0]['ok']);
        $this->assertSame(2, $data['grandTotal']['ok']);
    }

    public function test_subscribers_page_loads_with_maxim_matrix_widget(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get('/admin/subscribers');
        $response->assertSuccessful();
        $response->assertSee('Select Owner');
        $response->assertSee('Signal Icon');
        $response->assertSee('POP/AREA');
        $response->assertSee('_ OK _');
        $response->assertSee('Grand');
        $response->assertSee('Total:');
    }

    public function test_matrix_widget_does_not_render_on_dashboard(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get('/admin');
        $response->assertSuccessful();
        $response->assertDontSee('Select Owner');
        $response->assertDontSee('POP/AREA');
    }

    public function test_widget_calculates_correct_subscriber_metrics(): void
    {
        // 1. Active & Paid subscriber
        Subscriber::create([
            'name' => 'Active Customer',
            'phone' => '01711111111',
            'pppoe_username' => 'user_ok',
            'pppoe_password' => 'pass',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'balance' => 0,
            'is_locked' => false,
            'expiry_date' => now()->addDays(20),
            'billing_cycle_day' => 10,
        ]);

        // 2. Unpaid subscriber
        Subscriber::create([
            'name' => 'Unpaid Customer',
            'phone' => '01722222222',
            'pppoe_username' => 'user_unpaid',
            'pppoe_password' => 'pass',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'balance' => -500,
            'is_locked' => false,
            'expiry_date' => now()->addDays(15),
            'billing_cycle_day' => 10,
        ]);

        // 3. Expired subscriber
        Subscriber::create([
            'name' => 'Expired Customer',
            'phone' => '01733333333',
            'pppoe_username' => 'user_expired',
            'pppoe_password' => 'pass',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'expired',
            'balance' => 0,
            'is_locked' => false,
            'expiry_date' => now()->subDay(),
            'billing_cycle_day' => 5,
        ]);

        // 4. Locked subscriber
        Subscriber::create([
            'name' => 'Locked Customer',
            'phone' => '01744444444',
            'pppoe_username' => 'user_locked',
            'pppoe_password' => 'pass',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'balance' => 0,
            'is_locked' => true,
            'expiry_date' => now()->addDays(5),
            'billing_cycle_day' => 1,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(MaximCustomerListWidget::class)
            ->assertSee('Main_POP')
            ->assertSeeHtml('_ OK _')
            ->call('applyFilter', 'expired', $this->mainPop->id)
            ->assertDispatched('matrix-filter-updated', filter: 'expired', popId: $this->mainPop->id)
            ->call('clearFilter')
            ->assertDispatched('matrix-filter-updated', filter: null, popId: null);
    }

    public function test_pop_bill_cycle_expand_toggle(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(MaximCustomerListWidget::class)
            ->assertSet('expandedPops', [])
            ->call('togglePopExpand', $this->mainPop->id)
            ->assertSet('expandedPops', [$this->mainPop->id => true])
            ->call('togglePopExpand', $this->mainPop->id)
            ->assertSet('expandedPops', [$this->mainPop->id => false]);
    }

    public function test_list_subscribers_page_filters_by_matrix(): void
    {
        $subOk = Subscriber::create([
            'name' => 'User Active',
            'phone' => '01711111111',
            'pppoe_username' => 'filter_ok',
            'pppoe_password' => 'pass',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'balance' => 0,
            'is_locked' => false,
            'expiry_date' => now()->addDays(20),
        ]);

        $subExp = Subscriber::create([
            'name' => 'User Expired',
            'phone' => '01722222222',
            'pppoe_username' => 'filter_expired',
            'pppoe_password' => 'pass',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'expired',
            'balance' => 0,
            'is_locked' => false,
            'expiry_date' => now()->subDay(),
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('updateMatrixFilter', 'expired', $this->mainPop->id)
            ->assertSee('filter_expired')
            ->assertDontSee('filter_ok');
    }

    public function test_list_subscribers_can_execute_recharge_from_recharge_modal(): void
    {
        $this->actingAs($this->admin);

        $subscriber = Subscriber::create([
            'name' => 'Recharge User',
            'phone' => '01733333333',
            'pppoe_username' => 'recharge_user',
            'pppoe_password' => 'secret',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'expired',
            'balance' => 0,
            'expiry_date' => now()->subDay(),
        ]);

        Livewire::test(ListSubscribers::class)
            ->call('executeRecharge', $subscriber->id, 2, 1000.0, 'bkash', 'Bulk or table recharge')
            ->assertHasNoErrors();

        $subscriber->refresh();
        $this->assertEquals('active', $subscriber->status);
        $this->assertTrue($subscriber->expiry_date->isFuture());
        $this->assertDatabaseHas('payments', [
            'subscriber_id' => $subscriber->id,
            'amount' => 1000.0,
            'payment_method' => 'bkash',
        ]);
    }

    public function test_expired_subscriber_displays_grace_time_in_table(): void
    {
        $this->actingAs($this->admin);

        $expiredSub = Subscriber::create([
            'name' => 'Grace Sub',
            'phone' => '01744444444',
            'pppoe_username' => 'grace_sub',
            'pppoe_password' => 'pass',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'expired',
            'balance' => 0,
            'expiry_date' => now()->subDay(),
            'grace_period_days' => 3,
        ]);

        Livewire::test(ListSubscribers::class)
            ->call('showCustomerList')
            ->assertSee('grace_sub')
            ->assertSee('Grace:');
    }

    public function test_list_subscribers_page_filters_by_matrix_with_billing_cycle(): void
    {
        $subCycle5 = Subscriber::create([
            'name' => 'Cycle 5 User',
            'phone' => '01755555555',
            'pppoe_username' => 'user_cycle_5',
            'pppoe_password' => 'pass',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'balance' => 0,
            'is_locked' => false,
            'expiry_date' => now()->addDays(20),
            'billing_cycle_day' => 5,
        ]);

        $subCycle10 = Subscriber::create([
            'name' => 'Cycle 10 User',
            'phone' => '01766666666',
            'pppoe_username' => 'user_cycle_10',
            'pppoe_password' => 'pass',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'balance' => 0,
            'is_locked' => false,
            'expiry_date' => now()->addDays(20),
            'billing_cycle_day' => 10,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('updateMatrixFilter', 'ok', $this->mainPop->id, 5)
            ->assertSee('user_cycle_5')
            ->assertDontSee('user_cycle_10');
    }

    public function test_legacy_main_page_redirects_to_subscribers_with_filters(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get('/mainPage.jsp?linkname=listicustomers0&pops=1052&bill_cycle=5&s_exp=NE');
        $response->assertRedirect(route('filament.admin.resources.subscribers.index', [
            'matrixPopId' => 1052,
            'matrixBillCycle' => 5,
            'matrixFilter' => 'NE',
        ]));
    }

    public function test_maxim_widget_displays_zone_owner_branding_and_pops(): void
    {
        $zone = Zone::create([
            'name' => 'AYMAPUR_POP',
            'sdt_id' => '1690',
            'reseller_id' => '159153',
            'contact_name' => 'Md Johny',
            'login_username' => 'aymapur@signalicon',
            'password' => 'secret123',
            'status' => 'active',
        ]);

        $aymapurPop = Pop::create([
            'name' => 'Aymapur__pop',
            'code' => 'AYM-POP',
            'is_main' => false,
            'zone_id' => $zone->id,
        ]);
        $secondPop = Pop::create([
            'name' => 'Aymapur East POP',
            'code' => 'AYM-EAST',
            'zone_id' => $zone->id,
        ]);

        $zone->update(['pop_id' => $aymapurPop->id]);

        Subscriber::create([
            'name' => 'Johny Customer',
            'phone' => '01888231878',
            'pppoe_username' => 'aymapur_cust_1',
            'pppoe_password' => 'secret123',
            'pop_id' => $aymapurPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'balance' => 0,
            'expiry_date' => now()->addDays(20),
        ]);

        $operatorUser = User::where('username', 'aymapur@signalicon')->first();
        $this->assertNotNull($operatorUser);
        $this->assertEquals($aymapurPop->id, $operatorUser->pop_id);

        // 1. Admin selecting AYMAPUR_POP owner shows AYMAPUR_POP green branding and Aymapur__pop row
        $this->actingAs($this->admin);
        Livewire::test(MaximCustomerListWidget::class)
            ->assertSee('Main_POP')
            ->assertDontSee('Aymapur East POP')
            ->call('selectOwner', $zone->id)
            ->assertSee('AYMAPUR_POP')
            ->assertSee('Aymapur__pop')
            ->assertSee('Aymapur East POP')
            ->assertDontSee('Main_POP')
            ->call('applyFilter', 'all', $secondPop->id)
            ->assertDispatched('matrix-filter-updated', filter: 'all', popId: $secondPop->id, zoneId: $zone->id)
            ->call('selectOwner', null)
            ->assertSee('Main_POP')
            ->assertDontSee('Aymapur East POP');

        Livewire::test(ListSubscribers::class)
            ->call('showCustomerList', $this->mainPop->id)
            ->call('selectOwner', $zone->id)
            ->assertSet('matrixPopId', null)
            ->assertSet('zoneId', $zone->id)
            ->assertSee('aymapur_cust_1');

        // 2. Zone Operator logged in automatically sees their AYMAPUR_POP branding and Aymapur__pop row
        $this->actingAs($operatorUser);
        Livewire::test(MaximCustomerListWidget::class)
            ->assertSee('AYMAPUR_POP')
            ->assertSee('Aymapur__pop')
            ->assertSee('Aymapur East POP')
            ->assertDontSee('Main_POP')
            ->assertDontSee('Select Owner')
            ->call('selectOwner', $zone->id)
            ->assertForbidden();
    }
}
