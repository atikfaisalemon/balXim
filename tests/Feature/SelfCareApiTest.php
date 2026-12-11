<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SelfCareApiTest extends TestCase
{
    use RefreshDatabase;

    private Subscriber $subscriber;

    private string $apiKey = 'test-self-care-secret-key';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.self_care.api_key' => $this->apiKey]);

        $router = Router::create([
            'name' => 'Core Router',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'routerpass',
        ]);

        $package = Package::create([
            'name' => '50 Mbps Home',
            'price' => 1000,
            'download_speed' => '50M',
            'upload_speed' => '50M',
            'mikrotik_profile' => '50M_Profile',
            'validity_days' => 30,
        ]);

        $this->subscriber = Subscriber::create([
            'name' => 'Rahim Uddin',
            'phone' => '01711223344',
            'pppoe_username' => 'rahim_net',
            'pppoe_password' => 'pass1234',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addDays(15),
            'balance' => 0,
            'status' => 'active',
        ]);

        Invoice::create([
            'invoice_number' => 'INV-SC-100',
            'subscriber_id' => $this->subscriber->id,
            'package_id' => $package->id,
            'amount' => 1000.00,
            'due_date' => now()->addDays(5),
            'status' => 'unpaid',
        ]);

        $mock = Mockery::mock(MikrotikService::class);
        $mock->shouldReceive('getSubscriberTraffic')
            ->andReturn([
                'success' => true,
                'online' => true,
                'download_mbps' => 12.5,
                'upload_mbps' => 3.2,
                'download_formatted' => '12.5 Mbps',
                'upload_formatted' => '3.2 Mbps',
                'download_percent' => 25.0,
                'upload_percent' => 6.4,
                'active_ip' => '10.10.10.25',
                'client_mac' => 'AA:BB:CC:DD:EE:FF',
                'uptime' => '4h12m',
                'total_download' => '4.2 GB',
                'total_upload' => '820 MB',
                'total_transfer' => '5.0 GB',
                'total_download_bytes' => 4509715660,
                'total_upload_bytes' => 859832320,
                'total_bytes' => 5369547980,
                'plan_ceiling_download' => '50M',
                'plan_ceiling_upload' => '50M',
                'timestamp' => '17:30:00',
            ]);
        $this->app->instance(MikrotikService::class, $mock);
    }

    public function test_login_requires_valid_api_key(): void
    {
        $this->postJson('/api/self-care/login', [
            'username' => 'rahim_net',
            'password' => 'pass1234',
        ])->assertUnauthorized();

        $this->withHeader('X-Self-Care-Key', 'wrong-key')
            ->postJson('/api/self-care/login', [
                'username' => 'rahim_net',
                'password' => 'pass1234',
            ])->assertUnauthorized();
    }

    public function test_login_rejects_wrong_password(): void
    {
        $this->withHeader('X-Self-Care-Key', $this->apiKey)
            ->postJson('/api/self-care/login', [
                'username' => 'rahim_net',
                'password' => 'wrongpass',
            ])->assertUnauthorized();
    }

    public function test_login_returns_account_package_invoices_and_traffic(): void
    {
        $response = $this->withHeader('X-Self-Care-Key', $this->apiKey)
            ->postJson('/api/self-care/login', [
                'username' => 'rahim_net',
                'password' => 'pass1234',
            ]);

        $response->assertOk()
            ->assertJsonPath('subscriber.name', 'Rahim Uddin')
            ->assertJsonPath('subscriber.pppoe_username', 'rahim_net')
            ->assertJsonPath('package.name', '50 Mbps Home')
            ->assertJsonPath('invoices.0.invoice_number', 'INV-SC-100')
            ->assertJsonPath('traffic.online', true)
            ->assertJsonPath('traffic.total_transfer', '5.0 GB');

        $this->assertArrayNotHasKey('pppoe_password', $response->json('subscriber'));
    }

    public function test_account_and_traffic_endpoints_return_data_with_valid_key(): void
    {
        $this->withHeader('X-Self-Care-Key', $this->apiKey)
            ->getJson("/api/self-care/account/{$this->subscriber->id}")
            ->assertOk()
            ->assertJsonPath('subscriber.pppoe_username', 'rahim_net');

        $this->withHeader('X-Self-Care-Key', $this->apiKey)
            ->getJson("/api/self-care/traffic/{$this->subscriber->id}")
            ->assertOk()
            ->assertJsonPath('traffic.download_formatted', '12.5 Mbps');
    }
}
