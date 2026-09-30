<?php

namespace Tests\Feature;

use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\OltService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OltManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Olt $olt;

    protected Subscriber $subscriber;

    protected function setUp(): void
    {
        parent::setUp();

        $router = Router::create([
            'name' => 'Edge Router',
            'ip_address' => '192.168.1.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $package = Package::create([
            'name' => 'Basic Fiber',
            'price' => 500,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'mikrotik_profile' => '10M_Profile',
            'validity_days' => 30,
        ]);

        $this->subscriber = Subscriber::create([
            'name' => 'Kabir Hossain',
            'phone' => '01712345678',
            'pppoe_username' => 'kabir_onu_test',
            'pppoe_password' => 'secret',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addDays(25),
            'status' => 'active',
        ]);

        $this->olt = Olt::create([
            'name' => 'Uttara BDCOM OLT',
            'brand' => 'bdcom',
            'ip_address' => '10.20.30.40',
            'snmp_community' => 'public',
            'snmp_port' => 161,
            'telnet_ssh_port' => 23,
            'is_active' => true,
        ]);
    }

    public function test_olt_and_onus_can_be_created(): void
    {
        $onu = Onu::create([
            'olt_id' => $this->olt->id,
            'subscriber_id' => $this->subscriber->id,
            'pon_port' => 'EPON0/1',
            'onu_id' => 5,
            'mac_or_sn' => 'E067.B3A1.9999',
            'last_rx_power' => -19.20,
            'last_tx_power' => 2.10,
            'status' => 'online',
        ]);

        $this->assertDatabaseHas('onus', [
            'pon_port' => 'EPON0/1',
            'onu_id' => 5,
            'mac_or_sn' => 'E067.B3A1.9999',
        ]);

        $this->assertEquals($this->subscriber->id, $onu->subscriber->id);
        $this->assertEquals($this->olt->id, $onu->olt->id);
    }

    public function test_olt_service_classifies_laser_health_correctly(): void
    {
        $service = app(OltService::class);

        $good = $service->classifyLaserHealth(-19.50);
        $this->assertEquals('optimal', $good['status']);
        $this->assertEquals('success', $good['color']);

        $warning = $service->classifyLaserHealth(-24.50);
        $this->assertEquals('warning', $warning['status']);
        $this->assertEquals('warning', $warning['color']);

        $critical = $service->classifyLaserHealth(-28.50);
        $this->assertEquals('critical', $critical['status']);
        $this->assertEquals('danger', $critical['color']);

        $nullHealth = $service->classifyLaserHealth(null);
        $this->assertEquals('unknown', $nullHealth['status']);
    }

    public function test_check_laser_power_updates_onu_model(): void
    {
        $onu = Onu::create([
            'olt_id' => $this->olt->id,
            'subscriber_id' => $this->subscriber->id,
            'pon_port' => 'EPON0/1',
            'onu_id' => 8,
            'last_rx_power' => -19.00,
        ]);

        $service = app(OltService::class);
        $result = $service->checkLaserPower($onu);

        $this->assertTrue($result['success']);
        $this->assertNotNull($result['rx_power']);
        $this->assertNotNull($result['tx_power']);

        $onu->refresh();
        $this->assertNotNull($onu->last_checked_at);
        $this->assertNotNull($onu->last_rx_power);
    }

    public function test_admin_can_access_olt_and_onu_resources(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/olts')->assertSuccessful();
        $this->actingAs($admin)->get('/admin/onus')->assertSuccessful();
    }
}
