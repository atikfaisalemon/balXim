<?php

namespace Tests\Feature;

use App\Filament\Resources\OltResource\Pages\EditOlt;
use App\Filament\Resources\OltResource\Pages\ListOlts;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\OltService;
use Database\Seeders\MaximOltInventorySeeder;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Livewire\Livewire;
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

    public function test_ma_xim_inventory_enriches_existing_devices_without_resetting_cli_settings(): void
    {
        $existingOlt = Olt::create([
            'name' => 'Hioso-8-Port',
            'ip_address' => '103.124.226.101',
            'telnet_ssh_port' => 2222,
        ]);
        $this->actingAs(User::factory()->create());

        $this->seed(MaximOltInventorySeeder::class);
        $this->seed(MaximOltInventorySeeder::class);

        $this->assertSame(4, Olt::where('ip_address', '103.124.226.101')->count());
        $this->assertSame(2222, $existingOlt->refresh()->telnet_ssh_port);
        $this->assertSame(9002, $existingOlt->snmp_port);
        $this->assertDatabaseHas('olts', ['name' => 'BDCOM-8Port-OLT', 'snmp_port' => 8711, 'telnet_ssh_port' => 8712]);
        $this->assertDatabaseHas('olts', ['name' => 'HSGQ', 'snmp_port' => 8688, 'telnet_ssh_port' => 8687]);
        $this->assertDatabaseHas('olts', ['name' => 'VSOL-4 PORT', 'snmp_port' => 1161, 'telnet_ssh_port' => 1123]);
        $this->get('/admin/olts')
            ->assertSee('PHOTON-EPON')
            ->assertSee('Split ratio: 64')
            ->assertSee('VSOL-EPON');
    }

    public function test_olt_edit_saves_the_monitoring_community_encrypted_and_keeps_it_on_blank_edits(): void
    {
        $this->actingAs(User::factory()->create());
        $credential = 'fixture-read-community';

        Livewire::test(EditOlt::class, ['record' => $this->olt->id])
            ->fillForm(['snmp_read_community' => $credential])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNotSame($credential, $this->olt->refresh()->getRawOriginal('snmp_read_community'));
        Livewire::test(EditOlt::class, ['record' => $this->olt->id])
            ->assertFormSet(['snmp_read_community' => null])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($credential, $this->olt->refresh()->snmpReadCommunity());
    }

    public function test_olt_list_shows_community_configuration_without_rendering_credentials(): void
    {
        $this->actingAs(User::factory()->create());
        $configuredOlt = Olt::create([
            'name' => 'Configured OLT',
            'ip_address' => '192.0.2.10',
            'snmp_read_community' => 'fixture-configured-community',
        ]);
        $legacyOlt = Olt::create([
            'name' => 'Legacy OLT',
            'ip_address' => '192.0.2.11',
            'snmp_community' => 'fixture-legacy-community',
        ]);

        Livewire::test(ListOlts::class)
            ->assertTableColumnStateSet('snmp_community_status', 'Default community', $this->olt)
            ->assertTableColumnStateSet('snmp_community_status', 'Configured', $configuredOlt)
            ->assertTableColumnStateSet('snmp_community_status', 'Legacy community', $legacyOlt)
            ->assertDontSee('fixture-configured-community')
            ->assertDontSee('fixture-legacy-community');
    }

    public function test_olt_editor_can_view_the_selected_device_community_without_putting_it_in_the_edit_form(): void
    {
        $this->actingAs(User::factory()->create());
        $this->olt->update(['snmp_read_community' => 'fixture-selected-community']);

        Livewire::test(EditOlt::class, ['record' => $this->olt->id])
            ->assertDontSee('fixture-selected-community')
            ->mountFormComponentAction('snmp_read_community', 'viewSnmpCommunity')
            ->assertFormComponentActionDataSet(['current_community' => 'fixture-selected-community'])
            ->unmountFormComponentAction()
            ->assertFormSet(['snmp_read_community' => null])
            ->assertDontSee('fixture-selected-community');
    }

    public function test_ping_action_displays_icmp_round_trip_and_preserves_last_poll_time(): void
    {
        $this->actingAs(User::factory()->create());
        Process::fake([
            '*ping*' => Process::result(output: '64 bytes from 10.20.30.40: icmp_seq=0 ttl=64 time=2.5 ms'),
        ])->preventStrayProcesses();

        Livewire::test(ListOlts::class)
            ->callTableAction('testOlt', $this->olt)
            ->assertNotified(Notification::make()->title('ICMP Ping')->body('ICMP reply from 10.20.30.40 (2.5 ms).')->success()->persistent());

        Process::assertRan(fn (PendingProcess $process): bool => is_array($process->command)
            && array_slice($process->command, -3) === ['-c', '1', '10.20.30.40']
            && $process->timeout === 4);
        $this->assertNull($this->olt->refresh()->last_polled_at);
    }

    public function test_ping_distinguishes_no_reply_from_an_unavailable_command(): void
    {
        Process::fake([
            '*ping*' => Process::sequence()
                ->push(Process::result(output: '1 packets transmitted, 0 packets received', exitCode: 2))
                ->push(Process::result(errorOutput: 'ping: Operation not permitted', exitCode: 2)),
        ])->preventStrayProcesses();

        $service = app(OltService::class);

        $this->assertSame(['success' => false, 'message' => 'No ICMP reply from 10.20.30.40.'], $service->ping($this->olt));
        $this->assertSame(['success' => false, 'message' => 'ICMP Ping is unavailable on this server.'], $service->ping($this->olt));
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
