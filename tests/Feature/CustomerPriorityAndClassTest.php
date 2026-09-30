<?php

namespace Tests\Feature;

use App\Filament\Resources\SubscriberResource\Pages\ViewSubscriber;
use App\Models\Area;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerPriorityAndClassTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Router $router;

    protected Package $package;

    protected Area $area;

    protected Subscriber $subscriber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->router = Router::create([
            'name' => 'Edge BRAS CCR',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => '25M Turbo Fiber',
            'price' => 1200,
            'download_speed' => '25M',
            'upload_speed' => '25M',
            'mikrotik_profile' => '25M_Profile',
            'validity_days' => 30,
            'is_active' => true,
        ]);

        $this->area = Area::create([
            'name' => 'Uttara Sector 3',
            'code' => 'UTT-03',
        ]);

        $this->subscriber = Subscriber::create([
            'customer_id' => '1192',
            'name' => 'Badhon_IHT',
            'phone' => '01746058553',
            'email' => 'badhon@signalicon.com',
            'address' => '1, GOPINATHPUR, IHT',
            'pppoe_username' => 'badhon@signalicon',
            'pppoe_password' => '5007',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'billing_cycle' => 'monthly',
            'billing_cycle_day' => 10,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
            'balance' => 0.00,
            'is_locked' => false,
            'is_free' => false,
            'is_vip' => false,
        ]);
    }

    public function test_subscriber_model_customer_class_helpers(): void
    {
        $this->assertTrue($this->subscriber->isRegular());
        $this->assertFalse($this->subscriber->isVip());
        $this->assertFalse($this->subscriber->isFree());
        $this->assertEquals('Regular', $this->subscriber->customer_class);

        // Set to VIP
        $this->subscriber->setCustomerClass('vip');
        $this->subscriber->refresh();
        $this->assertTrue($this->subscriber->isVip());
        $this->assertFalse($this->subscriber->isFree());
        $this->assertFalse($this->subscriber->isRegular());
        $this->assertEquals('VIP', $this->subscriber->customer_class);

        // Set to Free
        $this->subscriber->setCustomerClass('free');
        $this->subscriber->refresh();
        $this->assertFalse($this->subscriber->isVip());
        $this->assertTrue($this->subscriber->isFree());
        $this->assertFalse($this->subscriber->isRegular());
        $this->assertEquals('Free', $this->subscriber->customer_class);

        // Set back to Regular
        $this->subscriber->setCustomerClass('regular');
        $this->subscriber->refresh();
        $this->assertFalse($this->subscriber->isVip());
        $this->assertFalse($this->subscriber->isFree());
        $this->assertTrue($this->subscriber->isRegular());
        $this->assertEquals('Regular', $this->subscriber->customer_class);
    }

    public function test_free_subscriber_never_expires_and_has_zero_net_bill(): void
    {
        $this->subscriber->update([
            'is_free' => true,
            'expiry_date' => now()->subDays(10), // expired date
        ]);

        $this->assertFalse($this->subscriber->isExpired(), 'Free subscriber should never report as expired');
        $this->assertEquals(0.0, $this->subscriber->net_monthly_bill, 'Free subscriber should have 0.0 net monthly bill');
    }

    public function test_customer_class_scopes(): void
    {
        $vipSub = Subscriber::create([
            'customer_id' => '1193',
            'name' => 'VIP User',
            'phone' => '01711111111',
            'pppoe_username' => 'vip_user',
            'pppoe_password' => '1234',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
            'is_vip' => true,
            'is_free' => false,
        ]);

        $freeSub = Subscriber::create([
            'customer_id' => '1194',
            'name' => 'Free User',
            'phone' => '01722222222',
            'pppoe_username' => 'free_user',
            'pppoe_password' => '1234',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
            'is_vip' => false,
            'is_free' => true,
        ]);

        $this->assertEquals(1, Subscriber::vip()->count());
        $this->assertEquals(1, Subscriber::free()->count());
        $this->assertEquals(1, Subscriber::regular()->count());
    }

    public function test_change_customer_priority_action_on_view_subscriber(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('changeCustomerPriority', [
                'new_class' => 'vip',
            ])
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertTrue($this->subscriber->is_vip);
        $this->assertFalse($this->subscriber->is_free);
        $this->assertStringContainsString('Class updated from None to VIP', (string) $this->subscriber->comment);
    }

    public function test_change_customer_priority_action_can_set_free(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('changeCustomerPriority', [
                'new_class' => 'free',
            ])
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertFalse($this->subscriber->is_vip);
        $this->assertTrue($this->subscriber->is_free);
    }

    public function test_view_subscriber_page_renders_vip_and_free_badges(): void
    {
        $this->actingAs($this->admin);

        // Test VIP badge
        $this->subscriber->update([
            'is_vip' => true,
            'is_free' => false,
        ]);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->assertSee('VIP');

        // Test Free badge & Never expiry
        $this->subscriber->update([
            'is_vip' => false,
            'is_free' => true,
        ]);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->assertSee('FREE')
            ->assertSee('Never');
    }
}
