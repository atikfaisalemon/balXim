<?php

namespace Tests\Feature;

use App\Filament\Widgets\IspOverviewWidget;
use App\Filament\Widgets\MaximLiveStatusWidget;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Subscriber $subscriber;

    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();

        $router = Router::create([
            'name' => 'Edge BRAS',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $package = Package::create([
            'name' => '15M Gamer',
            'price' => 800,
            'download_speed' => '15M',
            'upload_speed' => '15M',
            'mikrotik_profile' => '15M_Profile',
            'validity_days' => 30,
        ]);

        $this->subscriber = Subscriber::create([
            'name' => 'Tareq Aziz',
            'phone' => '01711999888',
            'pppoe_username' => 'tareq_fiber',
            'pppoe_password' => 'secret',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        $this->invoice = Invoice::create([
            'invoice_number' => 'INV-WIDGET-001',
            'subscriber_id' => $this->subscriber->id,
            'package_id' => $package->id,
            'amount' => 800.00,
            'due_date' => now()->addDays(5),
            'status' => 'unpaid',
        ]);
    }

    public function test_dashboard_overview_widget_renders_successfully(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(IspOverviewWidget::class)
            ->assertSuccessful()
            ->assertSee('Active Subscribers')
            ->assertSee('This Month Collection')
            ->assertSee('Pending Unpaid Dues');
    }

    public function test_maxim_live_status_widget_renders_successfully(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(MaximLiveStatusWidget::class)
            ->assertSuccessful()
            ->assertSee('Active Customers')
            ->assertSee('Online User')
            ->assertSee('Collection [Home]')
            ->assertSee('Collection [Corp.]')
            ->assertSee('Total Due')
            ->assertSee('Collection [Zone/SDT]')
            ->assertSee('UnAuthorized Customers')
            ->assertSee('FREE Users (online/total)');
    }
}
