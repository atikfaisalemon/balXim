<?php

namespace Tests\Feature;

use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IspFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_router_model_and_packages_can_be_created(): void
    {
        $router = Router::create([
            'name' => 'Main Mikrotik',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $package = Package::create([
            'name' => '15 Mbps Pro',
            'price' => 700.00,
            'download_speed' => '15M',
            'upload_speed' => '15M',
            'mikrotik_profile' => '15M_Profile',
            'validity_days' => 30,
        ]);

        $this->assertDatabaseHas('routers', ['name' => 'Main Mikrotik']);
        $this->assertDatabaseHas('packages', ['name' => '15 Mbps Pro']);

        $subscriber = Subscriber::create([
            'name' => 'John Doe',
            'phone' => '01700000000',
            'pppoe_username' => 'john_doe',
            'pppoe_password' => 'pass123',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('subscribers', ['pppoe_username' => 'john_doe']);
        $this->assertEquals($router->id, $subscriber->router->id);
        $this->assertEquals($package->id, $subscriber->package->id);
    }

    public function test_olt_and_onu_relation(): void
    {
        $olt = Olt::create([
            'name' => 'Central OLT',
            'brand' => 'bdcom',
            'ip_address' => '10.10.10.2',
            'snmp_community' => 'public',
        ]);

        $onu = Onu::create([
            'olt_id' => $olt->id,
            'pon_port' => 'EPON0/1',
            'onu_id' => 1,
            'mac_or_sn' => 'E067.B3A1.2290',
            'last_rx_power' => -18.50,
            'last_tx_power' => 2.10,
            'status' => 'online',
        ]);

        $this->assertEquals('good', $onu->getLaserHealth());
        $this->assertEquals($olt->id, $onu->olt->id);
    }

    public function test_mikrotik_service_handles_unreachable_router_gracefully(): void
    {
        $router = Router::create([
            'name' => 'Unreachable Router',
            'ip_address' => '127.0.0.99', // dummy IP that won't connect
            'api_port' => 8728,
            'username' => 'test',
            'password' => 'test',
        ]);

        $service = app(MikrotikService::class);
        $result = $service->testConnection($router);

        $this->assertFalse($result['success']);
        $this->assertNotEmpty($result['message']);
    }

    public function test_admin_can_access_filament_login(): void
    {
        $response = $this->get('/admin/login');
        $response->assertSuccessful();
    }
}
