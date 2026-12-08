<?php

namespace Tests\Feature;

use App\Filament\Pages\OltPortsPage;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\User;
use App\Services\OltOnuPoller;
use App\Services\OltSnmpClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class OltPortsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_port_counts_and_filters_show_only_current_onus_from_the_selected_olt(): void
    {
        $this->actingAs(User::factory()->create());
        $olt = $this->device('East OLT', '192.0.2.10');
        $olt->update(['onu_synced_at' => now(), 'discovered_pon_ports' => ['EPON0/1' => 'online', 'EPON0/2' => 'offline']]);
        $otherOlt = $this->device('West OLT', '192.0.2.11');
        $first = $olt->onus()->forceCreate(['pon_port' => 'EPON0/1', 'onu_id' => 1, 'status' => 'online', 'olt_reported' => true]);
        $second = $olt->onus()->forceCreate(['pon_port' => 'EPON0/2', 'onu_id' => 2, 'status' => 'los', 'olt_reported' => true]);
        $stale = $olt->onus()->forceCreate(['pon_port' => 'EPON0/1', 'onu_id' => 3, 'status' => 'online']);
        $other = $otherOlt->onus()->forceCreate(['pon_port' => 'EPON0/1', 'onu_id' => 4, 'status' => 'online', 'olt_reported' => true]);

        Livewire::test(OltPortsPage::class)
            ->set('oltId', $olt->id)
            ->assertSee('2 PON ports · 2 ONUs')
            ->assertCanSeeTableRecords([$first, $second])
            ->assertCanNotSeeTableRecords([$stale, $other])
            ->call('selectPort', 'EPON0/2')
            ->set('status', 'down')
            ->assertCanSeeTableRecords([$second])
            ->assertCanNotSeeTableRecords([$first])
            ->set('oltId', $otherOlt->id)
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$first, $second]);
    }

    public function test_successful_sync_updates_onus_and_retains_previous_data_when_a_poll_fails(): void
    {
        $olt = $this->device('Direct OLT', '192.0.2.20');
        $previous = $olt->onus()->forceCreate(['pon_port' => 'EPON0/1', 'onu_id' => 4, 'status' => 'online', 'olt_reported' => true]);
        $this->mock(OltSnmpClient::class)
            ->shouldReceive('read')->once()->withArgs(fn (Olt $device): bool => $device->is($olt))
            ->andReturn([
                'ports' => ['EPON0/1' => 'online'],
                'onus' => [[
                    'pon_port' => 'EPON0/1',
                    'onu_id' => 9,
                    'status' => 'online',
                    'mac_or_sn' => '02:00:00:00:00:09',
                    'last_rx_power' => -21.5,
                    'last_tx_power' => null,
                    'olt_telemetry' => ['temperature' => 34],
                ]],
            ])
            ->shouldReceive('read')->once()->andThrow(new RuntimeException('No SNMP reply.'));

        $poller = app(OltOnuPoller::class);
        $this->assertTrue($poller->poll($olt)['success']);
        $lastSync = $olt->refresh()->onu_synced_at->toDateTimeString();

        $this->assertFalse($poller->poll($olt)['success']);
        $this->assertFalse($previous->refresh()->olt_reported);
        $this->assertSame($lastSync, $olt->refresh()->onu_synced_at->toDateTimeString());
        $this->assertSame('No SNMP reply.', $olt->onu_sync_error);
        $this->assertSame('-21.50', Onu::whereBelongsTo($olt)->where('olt_reported', true)->sole()->last_rx_power);
    }

    public function test_shared_endpoint_is_rejected_before_requesting_device_data(): void
    {
        $olt = $this->device('First OLT', '192.0.2.25');
        $this->device('Second OLT', '192.0.2.25');
        $this->mock(OltSnmpClient::class)->shouldNotReceive('read');

        $result = app(OltOnuPoller::class)->poll($olt);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('shared by multiple active OLT records', $result['message']);
    }

    public function test_schedule_polls_only_enabled_active_devices(): void
    {
        $enabled = $this->device('Enabled', '192.0.2.30');
        $enabled->update(['snmp_monitoring_enabled' => true]);
        $this->device('Disabled', '192.0.2.31');
        $this->mock(OltOnuPoller::class)->shouldReceive('poll')->once()
            ->withArgs(fn (Olt $olt): bool => $olt->is($enabled))
            ->andReturn(['success' => true, 'message' => 'Synchronized.']);

        $this->artisan('olt:poll-onus')->assertSuccessful();
    }

    public function test_view_only_staff_cannot_poll_an_olt(): void
    {
        $olt = $this->device('Office OLT', '192.0.2.40');
        $this->actingAs(User::factory()->create(['menu_permissions' => ['olt_ports'], 'action_permissions' => []]));
        $this->mock(OltOnuPoller::class)->shouldNotReceive('poll');

        Livewire::test(OltPortsPage::class, ['oltId' => $olt->id])
            ->call('syncNow')
            ->assertForbidden();
    }

    private function device(string $name, string $ip): Olt
    {
        return Olt::create(['name' => $name, 'brand' => 'bdcom', 'ip_address' => $ip, 'is_active' => true]);
    }
}
