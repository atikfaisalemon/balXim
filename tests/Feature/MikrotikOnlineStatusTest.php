<?php

namespace Tests\Feature;

use App\Filament\Pages\OnlineUsersPage;
use App\Filament\Resources\SubscriberResource\Pages\ListSubscribers;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class MikrotikOnlineStatusTest extends TestCase
{
    use RefreshDatabase;

    protected Router $router;

    protected Package $package;

    protected Pop $pop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pop = Pop::create([
            'name' => 'Main Core POP',
            'code' => 'MAIN',
            'is_main' => true,
        ]);

        $this->router = Router::create([
            'name' => 'Core-Mikrotik',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => 'Home Standard 20M',
            'price' => 800.00,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'mikrotik_profile' => '20M_Profile',
            'validity_days' => 30,
        ]);
    }

    public function test_subscribers_are_offline_by_default(): void
    {
        $subscriber = Subscriber::create([
            'name' => 'Test Customer',
            'phone' => '01700000001',
            'pppoe_username' => 'testuser1',
            'pppoe_password' => 'pass123',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $this->assertFalse($subscriber->is_online);
        $this->assertFalse($subscriber->isOnline());
    }

    public function test_sync_subscribers_online_status_updates_online_and_offline(): void
    {
        $onlineSub = Subscriber::create([
            'name' => 'Online Customer',
            'phone' => '01700000002',
            'pppoe_username' => 'online_user',
            'pppoe_password' => 'pass123',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $offlineSub = Subscriber::create([
            'name' => 'Offline Customer',
            'phone' => '01700000003',
            'pppoe_username' => 'offline_user',
            'pppoe_password' => 'pass123',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        // Mock MikrotikService getActiveSessions
        $mock = Mockery::mock(MikrotikService::class)->makePartial();
        $mock->shouldReceive('getActiveSessions')
            ->andReturn([
                [
                    'name' => 'online_user',
                    'service' => 'pppoe',
                    'caller-id' => '00:11:22:33:44:55',
                    'address' => '10.10.1.5',
                    'uptime' => '2h 15m',
                ],
            ]);

        $this->app->instance(MikrotikService::class, $mock);

        $result = $mock->syncSubscribersOnlineStatus($this->router, forceRefresh: true);

        $this->assertEquals(1, $result['online_count']);
        $this->assertEquals(1, $result['offline_count']);

        $onlineSub->refresh();
        $offlineSub->refresh();

        $this->assertTrue($onlineSub->is_online);
        $this->assertEquals('2h 15m', $onlineSub->uptime);
        $this->assertNotNull($onlineSub->last_seen_online);

        $this->assertFalse($offlineSub->is_online);
        $this->assertNull($offlineSub->uptime);
    }

    public function test_online_and_offline_scopes(): void
    {
        $sub1 = Subscriber::create([
            'name' => 'User 1',
            'phone' => '01700000004',
            'pppoe_username' => 'user1',
            'pppoe_password' => 'pass',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
            'is_online' => true,
        ]);

        $sub2 = Subscriber::create([
            'name' => 'User 2',
            'phone' => '01700000005',
            'pppoe_username' => 'user2',
            'pppoe_password' => 'pass',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
            'is_online' => false,
        ]);

        $this->assertEquals(1, Subscriber::online()->count());
        $this->assertEquals(1, Subscriber::offline()->count());
        $this->assertEquals($sub1->id, Subscriber::online()->first()->id);
        $this->assertEquals($sub2->id, Subscriber::offline()->first()->id);
    }

    public function test_check_online_status_method_on_model(): void
    {
        $sub = Subscriber::create([
            'name' => 'Model Check User',
            'phone' => '01700000006',
            'pppoe_username' => 'model_user',
            'pppoe_password' => 'pass',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
            'is_online' => false,
        ]);

        $mock = Mockery::mock(MikrotikService::class);
        $mock->shouldReceive('getSecretAndSession')
            ->with(Mockery::on(fn ($r) => $r->id === $this->router->id), 'model_user')
            ->andReturn([
                'success' => true,
                'secret' => ['name' => 'model_user'],
                'active' => ['name' => 'model_user', 'uptime' => '50m'],
                'is_online' => true,
            ]);

        $isOnline = $sub->checkOnlineStatus($mock);

        $this->assertTrue($isOnline);
        $sub->refresh();
        $this->assertTrue($sub->is_online);
        $this->assertEquals('50m', $sub->uptime);
    }

    public function test_list_subscribers_stats_count_online_and_offline(): void
    {
        $admin = User::factory()->create([
            'pop_id' => $this->pop->id,
            'role' => 'admin',
        ]);

        Subscriber::create([
            'name' => 'Online User',
            'phone' => '01711111111',
            'pppoe_username' => 'online1',
            'pppoe_password' => 'pass',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
            'is_online' => true,
        ]);

        Subscriber::create([
            'name' => 'Offline User',
            'phone' => '01722222222',
            'pppoe_username' => 'offline1',
            'pppoe_password' => 'pass',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
            'is_online' => false,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(ListSubscribers::class);

        $stats = $component->instance()->getCustomerListStats();

        $this->assertEquals(1, $stats['online_count']);
        $this->assertEquals(1, $stats['offline_count']);
    }

    public function test_online_users_page_renders_only_online_subscribers(): void
    {
        $admin = User::factory()->create([
            'pop_id' => $this->pop->id,
            'role' => 'admin',
        ]);

        Subscriber::create([
            'name' => 'Live Online User',
            'phone' => '01733333333',
            'pppoe_username' => 'live_user',
            'pppoe_password' => 'pass',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
            'is_online' => true,
        ]);

        Subscriber::create([
            'name' => 'Dead Offline User',
            'phone' => '01744444444',
            'pppoe_username' => 'dead_user',
            'pppoe_password' => 'pass',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
            'is_online' => false,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(OnlineUsersPage::class);

        $viewData = $component->instance()->getViewData();

        $this->assertEquals(1, $viewData['totalCount']);
        $this->assertEquals('live_user', $viewData['rows'][0]['username']);
    }
}
