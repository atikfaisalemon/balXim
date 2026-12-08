<?php

namespace Tests\Feature;

use App\Filament\Pages\CustomerCountPage;
use App\Filament\Resources\SubscriberResource;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerCountPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_report_counts_only_visible_customers_with_usable_service(): void
    {
        $this->actingAs(User::factory()->create(['action_permissions' => ['export_cust_info']]));
        $this->customer('Visible active', 'Gold Tier');
        $this->customer('Expired account', 'Expired Tier', ['expiry_date' => now()->subDay()]);
        $zone = Zone::create(['name' => 'Restricted Owner', 'sdt_id' => '9001', 'status' => 'active']);
        $this->customer('Other owner customer', 'Hidden Tier', ['zone_id' => $zone->id]);

        $this->get(CustomerCountPage::getUrl(['report' => 'active'], panel: 'admin'))
            ->assertSee('Gold Tier')
            ->assertSee('By POP and package')
            ->assertDontSee('Expired Tier')
            ->assertDontSee('Hidden Tier');
    }

    public function test_inactive_report_filters_by_expiry_date_and_rejects_an_inverted_range(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 20)->startOfDay());
        $this->actingAs(User::factory()->create());
        $this->customer('Recently expired account', 'Within period', ['status' => 'expired', 'expiry_date' => now()->subDays(4)]);
        $this->customer('Earlier expired account', 'Earlier period', ['status' => 'expired', 'expiry_date' => now()->subDays(10)]);

        Livewire::test(CustomerCountPage::class, ['report' => 'inactive'])
            ->set('startDate', '2026-11-15')
            ->set('endDate', '2026-11-16')
            ->call('applyFilters')
            ->assertSee('Within period')
            ->assertDontSee('Earlier period')
            ->set('endDate', '2026-11-14')
            ->call('applyFilters')
            ->assertHasErrors(['endDate' => 'after_or_equal']);
    }

    public function test_new_customer_list_and_count_use_the_creation_date_including_disabled_accounts(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 20)->startOfDay());
        $this->actingAs(User::factory()->create());
        $this->customer('New disabled account', 'Current month package', ['status' => 'disabled']);
        $this->customer('Previously added account', 'Last month package', ['created_at' => now()->subMonth()]);

        $this->get(SubscriberResource::getUrl('index', ['newCustomers' => 1], panel: 'admin'))
            ->assertSee('New Customer List')
            ->assertSee('New disabled account')
            ->assertDontSee('Previously added account');

        $this->get(CustomerCountPage::getUrl(['report' => 'new'], panel: 'admin'))
            ->assertSee('Current month package')
            ->assertDontSee('Last month package');
    }

    public function test_staff_can_only_open_a_customer_count_report_with_its_menu_permission(): void
    {
        $this->actingAs(User::factory()->create(['menu_permissions' => ['active_customer_summary']]));

        $this->get(CustomerCountPage::getUrl(['report' => 'active'], panel: 'admin'))
            ->assertSee('Active Customer Count');

        $this->get(CustomerCountPage::getUrl(['report' => 'inactive'], panel: 'admin'))
            ->assertForbidden();
    }

    public function test_customer_count_csv_uses_the_applied_search_and_export_permission(): void
    {
        $this->actingAs(User::factory()->create(['action_permissions' => ['export_cust_info']]));
        $this->customer('Gold customer', 'Gold Tier');
        $this->customer('Silver customer', 'Silver Tier');

        Livewire::test(CustomerCountPage::class, ['report' => 'active'])
            ->set('search', 'gold')
            ->call('applyFilters')
            ->assertSee('Gold Tier')
            ->assertDontSee('Silver Tier')
            ->call('exportCsv')
            ->assertDispatched('customer-count-download', fn (string $event, array $data): bool => $data['name'] === 'active-customer-count.csv'
                && str_contains($data['csv'], '"Gold Tier",1')
                && ! str_contains($data['csv'], 'Silver Tier'));
    }

    private function customer(string $name, string $packageName, array $attributes = []): Subscriber
    {
        $package = Package::create([
            'name' => $packageName,
            'price' => 500,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'validity_days' => 30,
            'mikrotik_profile' => str($packageName)->slug()->toString(),
        ]);
        $router = Router::firstOrCreate(['ip_address' => '192.0.2.1'], [
            'name' => 'Report test router',
            'username' => 'test',
            'password' => 'test',
            'is_active' => false,
        ]);

        $subscriber = new Subscriber($attributes + [
            'name' => $name,
            'phone' => '01700000010',
            'pppoe_username' => str($name)->slug()->toString(),
            'pppoe_password' => 'test',
            'package_id' => $package->id,
            'router_id' => $router->id,
            'expiry_date' => now()->addWeek(),
            'status' => 'active',
            'is_locked' => false,
        ]);
        $subscriber->created_at = $attributes['created_at'] ?? now();
        $subscriber->save();

        return $subscriber;
    }
}
