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
            'pppoe_username' => 'active-subscriber@example.test',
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
            'pppoe_username' => 'expired-subscriber@example.test',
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
            ->assertDontSeeHtml('class="fi-header-heading')
            ->assertDontSee('View Customer List')
            // POP Matrix table is rendered
            ->assertSee('Select Owner')
            ->assertSee('Signal Icon')
            ->assertSee('POP/AREA')
            ->assertSee('Main_POP')
            // The customer list table rows are NOT shown in index mode
            ->assertDontSee('active-subscriber@example.test')
            ->assertDontSee('expired-subscriber@example.test');
    }

    public function test_switching_to_customer_list_mode_shows_customer_table_and_stats(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('showCustomerList')
            ->assertSet('viewMode', 'list')
            // Customer list stats are displayed
            ->assertSee('Total Due')
            ->assertSee('Total Advance')
            ->assertSee('Total Bill (Rate)')
            ->assertSee('Online Users')
            // Customer rows are now visible
            ->assertSee('active-subscriber@example.test')
            ->assertSee('expired-subscriber@example.test');
    }

    public function test_filtered_customer_page_fetches_totals_in_one_query_even_when_the_page_is_empty(): void
    {
        $this->actingAs($this->admin->load('pop'));
        $page = new ListSubscribers;
        $page->pageNumber = 2;
        $page->reseller_id = (string) $this->mainPop->id;

        $this->expectsDatabaseQueryCount(1);

        ['customers' => $customers, 'stats' => $stats] = $page->getCustomerListData();

        $this->assertCount(0, $customers);
        $this->assertSame(2, $customers->total());
        $this->assertSame(900.0, $stats['total_rate']);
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
            ->assertDontSee('Select Owner')
            // Only active/ok subscriber appears, expired is filtered out
            ->assertSee('active-subscriber@example.test')
            ->assertDontSee('expired-subscriber@example.test');
    }

    public function test_selecting_due_overrides_the_pop_matrix_status_and_refreshes_the_totals(): void
    {
        $this->actingAs($this->admin);

        Livewire::withQueryParams([
            'viewMode' => 'list',
            'matrixFilter' => 'all',
            'matrixPopId' => $this->mainPop->id,
            's_exp' => 'all',
            'pop_id' => $this->mainPop->id,
        ])->test(ListSubscribers::class)
            ->assertSee('active-subscriber@example.test')
            ->call('setCustomPage', 2)
            ->call('toggleFilterArea')
            ->set('s_exp', 'DU')
            ->assertSet('pageNumber', 1)
            ->assertSet('pop_id', (string) $this->mainPop->id)
            ->assertSee('expired-subscriber@example.test')
            ->assertDontSee('active-subscriber@example.test')
            ->assertSee('450.00');
    }

    public function test_due_status_in_a_shared_url_takes_precedence_over_the_matrix_status(): void
    {
        $this->actingAs($this->admin);

        Livewire::withQueryParams([
            'matrixFilter' => 'all',
            'matrixPopId' => $this->mainPop->id,
            's_exp' => 'DU',
        ])->test(ListSubscribers::class)
            ->assertSee('expired-subscriber@example.test')
            ->assertDontSee('active-subscriber@example.test');
    }

    public function test_due_plus_expired_includes_active_debt_and_expired_customers_with_zero_balance(): void
    {
        $this->actingAs($this->admin);
        $this->activeSub->updateQuietly(['balance' => -120]);
        $this->expiredSub->updateQuietly(['balance' => 0]);

        Livewire::withQueryParams(['s_exp' => 'DE'])
            ->test(ListSubscribers::class)
            ->assertSee('active-subscriber@example.test')
            ->assertSee('expired-subscriber@example.test');
    }

    public function test_search_can_clear_the_matrix_pop_and_billing_cycle_filters(): void
    {
        $this->actingAs($this->admin);
        $otherPop = Pop::create(['name' => 'Other POP', 'code' => 'OTHER-POP']);
        $this->expiredSub->updateQuietly(['pop_id' => $otherPop->id, 'billing_cycle_day' => 20]);

        Livewire::test(ListSubscribers::class)
            ->call('updateMatrixFilter', 'all', $this->mainPop->id, 10)
            ->assertDontSee('expired-subscriber@example.test')
            ->set(['pop_id' => '', 'bill_cycle' => '-1'])
            ->call('applyFilterSubmit')
            ->assertSee('expired-subscriber@example.test');
    }

    public function test_returning_to_pop_index_hides_customer_list(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListSubscribers::class)
            ->call('showCustomerList')
            ->assertSet('viewMode', 'list')
            ->assertSee('active-subscriber@example.test')
            // Click return to index
            ->call('showPopIndex')
            ->assertSet('viewMode', 'index')
            ->assertSee('Main_POP')
            ->assertDontSee('active-subscriber@example.test');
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
            ->set('tableSearch', 'tOMAL')
            ->assertSee('active-subscriber@example.test')
            ->assertDontSee('expired-subscriber@example.test')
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

    public function test_legacy_payments_and_zone_summary_continue_in_the_reseller_panel(): void
    {
        $operator = User::factory()->create(['pop_id' => Pop::create([
            'name' => 'Test Branch',
            'code' => 'LEGACY-BRANCH',
        ])->id]);
        $this->actingAs($operator);

        $this->get('/mainPage.jsp?linkname=icustomerpayments-2')
            ->assertRedirect(route('filament.zone.resources.payments.index'));
        $this->get('/mainPage.jsp?linkname=reselleruc')
            ->assertRedirect(route('filament.zone.pages.zone-customer-summary'));
    }
}
