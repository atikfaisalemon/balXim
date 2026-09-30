<?php

namespace Tests\Feature;

use App\Filament\Resources\SubscriberResource\Pages\ListSubscribers;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SubscriberListPopIndexModeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Pop $mainPop;

    protected Router $router;

    protected Package $package;

    protected Subscriber $activeSub;

    protected Subscriber $expiredSub;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mainPop = Pop::create([
            'name' => 'Main_POP',
            'code' => 'MPOP-01',
            'is_main' => true,
        ]);

        $this->admin = User::factory()->create([
            'pop_id' => $this->mainPop->id,
            'role' => 'admin',
        ]);

        $this->router = Router::create([
            'name' => 'Core Router',
            'ip_address' => '192.168.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'pop_id' => $this->mainPop->id,
        ]);

        $this->package = Package::create([
            'name' => '15 Mbps',
            'price' => 450.00,
            'download_speed' => '15M',
            'upload_speed' => '15M',
            'mikrotik_profile' => 'profile-15m',
            'validity_days' => 30,
        ]);

        $this->activeSub = Subscriber::create([
            'name' => 'Tomal Bhai',
            'phone' => '01700000000',
            'customer_id' => '1014',
            'pppoe_username' => 'tomal@signalicon',
            'pppoe_password' => 'pass123',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'balance' => 0.00,
            'is_locked' => false,
            'expiry_date' => now()->addDays(15),
            'billing_cycle_day' => 10,
        ]);

        $this->expiredSub = Subscriber::create([
            'name' => 'Expired Customer',
            'phone' => '01711111111',
            'customer_id' => '1015',
            'pppoe_username' => 'expired@signalicon',
            'pppoe_password' => 'pass123',
            'pop_id' => $this->mainPop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'expired',
            'balance' => -450.00,
            'is_locked' => false,
            'expiry_date' => now()->subDays(5),
            'billing_cycle_day' => 10,
        ]);
    }

    public function test_default_list_subscribers_page_shows_only_pop_index(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->assertSuccessful()
            ->assertSet('viewMode', 'index')
            // POP Matrix table is rendered
            ->assertSee('Select Owner')
            ->assertSee('Signal Icon')
            ->assertSee('POP/AREA')
            ->assertSee('Main_POP')
            // The customer list table rows are NOT shown in index mode
            ->assertDontSee('tomal@signalicon')
            ->assertDontSee('expired@signalicon');
    }

    public function test_switching_to_customer_list_mode_shows_customer_table_and_stats(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('showCustomerList')
            ->assertSet('viewMode', 'list')
            // Customer list header, back button, and stats are displayed
            ->assertSee('POP Summary / Index')
            ->assertSee('Total Due')
            ->assertSee('Total Advance')
            ->assertSee('Total Bill (Rate)')
            ->assertSee('Online Users')
            // Customer rows are now visible
            ->assertSee('tomal@signalicon')
            ->assertSee('expired@signalicon');
    }

    public function test_filtering_from_pop_matrix_switches_to_list_mode_with_filters(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('updateMatrixFilter', 'ok', $this->mainPop->id, 10)
            ->assertSet('viewMode', 'list')
            ->assertSet('matrixFilter', 'ok')
            ->assertSet('matrixPopId', $this->mainPop->id)
            ->assertSet('matrixBillCycle', 10)
            // Filter pills visible
            ->assertSee('Cycle Day: 10')
            ->assertSee('Filter: OK')
            // Only active/ok subscriber appears, expired is filtered out
            ->assertSee('tomal@signalicon')
            ->assertDontSee('expired@signalicon');
    }

    public function test_returning_to_pop_index_hides_customer_list(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('showCustomerList')
            ->assertSet('viewMode', 'list')
            ->assertSee('tomal@signalicon')
            // Click return to index
            ->call('showPopIndex')
            ->assertSet('viewMode', 'index')
            ->assertSee('Main_POP')
            ->assertDontSee('tomal@signalicon');
    }

    public function test_legacy_mainpage_listcust2_redirects_with_viewmode_list(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get('/mainPage.jsp?linkname=listcust-2&pops=1&s_exp=UP');
        $response->assertRedirect(route('filament.admin.resources.subscribers.index', [
            'viewMode' => 'list',
            'matrixPopId' => 1,
            'matrixFilter' => 'UP',
        ]));
    }

    public function test_maxim_customer_list_renders_table_columns_and_data(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('showCustomerList')
            ->assertSet('viewMode', 'list')
            ->assertSee('Cust ID')
            ->assertSee('Username')
            ->assertSee('Package')
            ->assertSee('Exp Date')
            ->assertSee('Tomal Bhai')
            ->assertSee('1014')
            ->assertSee('15 Mbps');
    }

    public function test_maxim_customer_list_search_and_sorting(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('showCustomerList')
            ->set('tableSearch', 'Tomal')
            ->assertSee('tomal@signalicon')
            ->assertDontSee('expired@signalicon')
            ->call('sortBy', 'name')
            ->assertSet('sortColumn', 'name')
            ->assertSet('sortDirection', 'asc')
            ->call('setCustomPage', 1)
            ->assertSet('pageNumber', 1);
    }

    public function test_maxim_customer_list_bulk_selection_and_actions(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('showCustomerList')
            ->set('selectedCustomers', [$this->activeSub->id])
            ->call('bulkToggleLock');

        $this->activeSub->refresh();
        $this->assertTrue((bool) $this->activeSub->is_locked);
    }

    public function test_customer_list_filter_is_closed_by_default_and_toggles_open_and_close(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('showCustomerList')
            // Default: filter area is closed
            ->assertSet('showFilterArea', false)
            ->assertDontSee('Expiry/Status')
            ->assertDontSee('Select Package')
            // Click filter button (funnel icon) to open
            ->call('toggleFilterArea')
            ->assertSet('showFilterArea', true)
            ->assertSee('Expiry/Status')
            ->assertSee('Select Package')
            ->assertSee('Billing Cycle')
            // Click filter button again to close
            ->call('toggleFilterArea')
            ->assertSet('showFilterArea', false)
            ->assertDontSee('Expiry/Status')
            ->assertDontSee('Select Package');
    }
}
