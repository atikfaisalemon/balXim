<?php

namespace Tests\Feature;

use App\Filament\Resources\SubscriberResource\Pages\ListSubscribers;
use App\Filament\Resources\SubscriberResource\Pages\ViewSubscriber;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaximBillingCycleAndExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Pop $pop;

    protected Router $router;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'action_permissions' => [
                'change_billing_cycle',
                'grant_grace_time',
                'view_subscriber',
                'edit_subscriber',
            ],
            'menu_permissions' => ['all'],
        ]);

        $this->router = Router::create([
            'name' => 'SIGNAL-ICON-Access',
            'ip_address' => '192.0.2.112',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->pop = Pop::create([
            'name' => 'Main_POP',
            'code' => 'MAIN',
            'router_id' => $this->router->id,
            'is_main' => true,
        ]);

        $this->package = Package::create([
            'name' => '20 Mbps',
            'price' => 500.00,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'mikrotik_profile' => 'profile-20m',
            'validity_days' => 30,
        ]);
    }

    public function test_subscriber_aligns_expiry_date_with_billing_cycle_day(): void
    {
        // 1. Create customer matching live link (Day 10)
        $subscriber = Subscriber::create([
            'customer_id' => '9107',
            'name' => 'Demo Subscriber',
            'pppoe_username' => 'demo-pppoe@example.test',
            'pppoe_password' => 'demo-pppoe-password',
            'phone' => '01700000000',
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'router_id' => $this->router->id,
            'connection_type' => 'home_pppoe',
            'billing_cycle_day' => 10,
            'expiry_date' => Carbon::parse('2026-10-10 00:00:00'),
            'grace_until' => Carbon::parse('2026-10-15 12:00:00'),
            'balance' => 0.00,
            'status' => 'active',
        ]);

        $this->assertEquals(10, $subscriber->billing_cycle_day);
        $this->assertEquals(10, $subscriber->expiry_date->day);
        $this->assertEquals('2026-10-10', $subscriber->expiry_date->format('Y-m-d'));

        // 2. Change billing cycle to Day 1: expiry date becomes Day 1 of this month
        $subscriber->update(['billing_cycle_day' => 1]);
        $subscriber->refresh();

        $this->assertEquals(1, $subscriber->billing_cycle_day);
        $this->assertEquals(1, $subscriber->expiry_date->day);
        $this->assertEquals('2026-10-01', $subscriber->expiry_date->format('Y-m-d'));

        // 3. Change billing cycle to Day 15: expiry date becomes Day 15 of this month
        $subscriber->update(['billing_cycle_day' => 15]);
        $subscriber->refresh();

        $this->assertEquals(15, $subscriber->billing_cycle_day);
        $this->assertEquals(15, $subscriber->expiry_date->day);
        $this->assertEquals('2026-10-15', $subscriber->expiry_date->format('Y-m-d'));
    }

    public function test_view_subscriber_page_renders_maxim_expiry_date_and_billing_cycle(): void
    {
        $subscriber = Subscriber::create([
            'customer_id' => '9107',
            'name' => 'Demo Subscriber',
            'pppoe_username' => 'demo-pppoe@example.test',
            'pppoe_password' => 'demo-pppoe-password',
            'phone' => '01700000000',
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'router_id' => $this->router->id,
            'connection_type' => 'home_pppoe',
            'billing_cycle_day' => 10,
            'expiry_date' => Carbon::parse('2026-10-10 00:00:00'),
            'grace_until' => Carbon::parse('2026-10-15 12:00:00'),
            'balance' => 0.00,
            'status' => 'active',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ViewSubscriber::class, [
            'record' => $subscriber->getKey(),
        ])
            ->assertSee('EXPIRY DATE:')
            ->assertSee('10/Oct/26')
            ->assertSee('15/Oct/26 12:00')
            ->assertSee('Update grace time.')
            ->assertSee('BILL CYCLE:')
            ->assertSee('Day of 10');
    }

    public function test_change_billing_cycle_action_updates_billing_cycle_and_aligns_expiry_date(): void
    {
        $subscriber = Subscriber::create([
            'customer_id' => '9107',
            'name' => 'Demo Subscriber',
            'pppoe_username' => 'demo-pppoe@example.test',
            'pppoe_password' => 'demo-pppoe-password',
            'phone' => '01700000000',
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'router_id' => $this->router->id,
            'connection_type' => 'home_pppoe',
            'billing_cycle_day' => 10,
            'expiry_date' => Carbon::parse('2026-10-10 00:00:00'),
            'grace_until' => Carbon::parse('2026-10-15 12:00:00'),
            'balance' => 0.00,
            'status' => 'active',
        ]);

        $this->actingAs($this->admin);

        // Change billing cycle to Day 1
        Livewire::test(ViewSubscriber::class, [
            'record' => $subscriber->getKey(),
        ])
            ->callAction('changeBillingCycle', [
                'billing_cycle' => 'monthly_rolling',
                'billing_cycle_day' => 1,
            ])
            ->assertHasNoActionErrors();

        $subscriber->refresh();

        // When billing cycle is 1, expiry date is Day 1 of this month
        $this->assertEquals(1, $subscriber->billing_cycle_day);
        $this->assertEquals('2026-10-01', $subscriber->expiry_date->format('Y-m-d'));
        $this->assertEquals('01/Oct/26', $subscriber->expiry_date->format('d/M/y'));

        // View now renders Day of 1 and 01/Oct/26
        Livewire::test(ViewSubscriber::class, [
            'record' => $subscriber->getKey(),
        ])
            ->assertSee('01/Oct/26')
            ->assertSee('Day of 1');
    }

    public function test_subscriber_list_renders_red_date_when_expired_and_green_when_active(): void
    {
        // 1. Expired subscriber with no active grace
        $expiredSub = Subscriber::create([
            'customer_id' => '1014',
            'name' => 'Tomal Bhai',
            'pppoe_username' => 'billing-demo@example.test',
            'pppoe_password' => 'secret',
            'phone' => '01700000000',
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'router_id' => $this->router->id,
            'connection_type' => 'home_pppoe',
            'billing_cycle_day' => 10,
            'expiry_date' => Carbon::now()->subDays(2),
            'grace_until' => Carbon::now()->subDay(),
            'balance' => 0.00,
            'status' => 'active',
        ]);

        // 2. Active subscriber with future expiry
        $activeSub = Subscriber::create([
            'customer_id' => '1015',
            'name' => 'Active User',
            'pppoe_username' => 'active-billing-demo@example.test',
            'pppoe_password' => 'secret',
            'phone' => '01700000001',
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'router_id' => $this->router->id,
            'connection_type' => 'home_pppoe',
            'billing_cycle_day' => 10,
            'expiry_date' => Carbon::now()->addDays(20),
            'grace_until' => Carbon::now()->addDays(22),
            'balance' => 0.00,
            'status' => 'active',
        ]);

        $this->actingAs($this->admin);

        Livewire::withQueryParams([
            'viewMode' => 'list',
            'matrixFilter' => 'all',
            'matrixPopId' => $this->pop->id,
            's_exp' => '-2',
            'pop_id' => $this->pop->id,
        ])
            ->test(ListSubscribers::class)
            ->assertSeeHtml('<font color="red"><b>'.$expiredSub->expiry_date->format('Y-m-d').'</b></font>')
            ->assertSeeHtml('<font color="red"> <a title="Grace Expiry Date" style="color: red;')
            ->assertSeeHtml('<font color="green"><a title="Grace Expiry Date" style="color: green;');
    }
}
