<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SubscriberTrafficMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected Router $router;

    protected Package $package;

    protected Pop $pop;

    protected Subscriber $subscriber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pop = Pop::create([
            'name' => 'Main Test POP',
            'code' => 'TEST',
            'is_main' => true,
        ]);

        $this->router = Router::create([
            'name' => 'HS-Cloud-MTK',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => '10 Mbps Regular',
            'price' => 500.00,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'mikrotik_profile' => '500-TK',
            'validity_days' => 30,
        ]);

        $this->subscriber = Subscriber::create([
            'name' => '879859',
            'phone' => '01795559761',
            'pppoe_username' => '879859',
            'pppoe_password' => '123456',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->pop->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);
    }

    public function test_guest_cannot_access_live_traffic_endpoint(): void
    {
        $response = $this->getJson(route('subscribers.live-traffic', $this->subscriber));

        $response->assertUnauthorized();
    }

    public function test_user_without_permission_cannot_access_live_traffic_endpoint(): void
    {
        $branchPop = Pop::create([
            'name' => 'Branch POP',
            'code' => 'BRANCH',
            'is_main' => false,
        ]);

        $user = User::factory()->create([
            'pop_id' => $branchPop->id,
            'role' => 'operator',
            'action_permissions' => ['view_dashboard'],
        ]);

        $response = $this->actingAs($user)->getJson(route('subscribers.live-traffic', $this->subscriber));

        $response->assertForbidden();
    }

    public function test_authorized_user_receives_live_traffic_data(): void
    {
        $user = User::factory()->create([
            'pop_id' => $this->pop->id,
            'role' => 'admin',
            'action_permissions' => ['view_customer_traffic'],
        ]);

        $mock = Mockery::mock(MikrotikService::class)->makePartial();
        $mock->shouldReceive('getSubscriberTraffic')
            ->once()
            ->with(Mockery::on(fn ($s) => $s->id === $this->subscriber->id))
            ->andReturn([
                'success' => true,
                'online' => true,
                'error' => null,
                'router_name' => 'HS-Cloud-MTK',
                'interface' => '<pppoe-879859>',
                'download_bps' => 7800000,
                'upload_bps' => 3500000,
                'download_mbps' => 7.8,
                'upload_mbps' => 3.5,
                'download_formatted' => '7.80 Mbps',
                'upload_formatted' => '3.50 Mbps',
                'download_percent' => 78.0,
                'upload_percent' => 35.0,
                'active_ip' => '10.110.3.254',
                'client_mac' => '02:98:C1:E4:44:59',
                'uptime' => '15m 30s',
                'total_download_bytes' => 2500000,
                'total_upload_bytes' => 1500000,
                'total_bytes' => 4000000,
                'total_transfer' => '3.81 MB',
                'total_download' => '2.38 MB',
                'total_upload' => '1.43 MB',
                'plan_ceiling_download' => '10M',
                'plan_ceiling_upload' => '10M',
                'plan_ceiling_download_mbps' => 10.0,
                'plan_ceiling_upload_mbps' => 10.0,
                'timestamp' => '12:00:00',
            ]);

        $this->app->instance(MikrotikService::class, $mock);

        $response = $this->actingAs($user)->getJson(route('subscribers.live-traffic', $this->subscriber));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'online' => true,
                'download_mbps' => 7.8,
                'upload_mbps' => 3.5,
                'active_ip' => '10.110.3.254',
                'client_mac' => '02:98:C1:E4:44:59',
            ]);
    }

    public function test_get_subscriber_traffic_handles_missing_or_inactive_router(): void
    {
        $this->router->update(['is_active' => false]);
        $service = app(MikrotikService::class);

        $result = $service->getSubscriberTraffic($this->subscriber);

        $this->assertFalse($result['success']);
        $this->assertFalse($result['online']);
        $this->assertNotNull($result['error']);
    }

    public function test_format_speed_helper(): void
    {
        $service = app(MikrotikService::class);

        $this->assertEquals('500 bps', $service->formatSpeed(500));
        $this->assertEquals('1.5 Kbps', $service->formatSpeed(1500));
        $this->assertEquals('10.50 Mbps', $service->formatSpeed(10500000));
        $this->assertEquals('1.20 Gbps', $service->formatSpeed(1200000000));
    }

    public function test_format_bytes_helper(): void
    {
        $service = app(MikrotikService::class);

        $this->assertEquals('500 B', $service->formatBytes(500));
        $this->assertEquals('2.00 KB', $service->formatBytes(2048));
        $this->assertEquals('1.50 MB', $service->formatBytes(1572864));
        $this->assertEquals('3.84 GB', $service->formatBytes(4123168604));
    }
}
