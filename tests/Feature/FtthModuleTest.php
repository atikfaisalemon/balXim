<?php

namespace Tests\Feature;

use App\Filament\Pages\OltDashboardPage;
use App\Models\Olt;
use App\Models\OltTrap;
use App\Models\OpticalPowerRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FtthModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_optical_power_rule_color_mapping(): void
    {
        // Rule 1: High -24.0, Low -8.0 -> green
        $color = OpticalPowerRule::getColorForPower(-18.5);
        $this->assertEquals('green', $color);

        // Warning
        $warningColor = OpticalPowerRule::getColorForPower(-24.5);
        $this->assertEquals('orange', $warningColor);

        // Critical / LOS
        $redColor = OpticalPowerRule::getColorForPower(-28.0);
        $this->assertEquals('red', $redColor);
    }

    public function test_can_log_snmp_trap(): void
    {
        $olt = Olt::first();
        $trap = OltTrap::create([
            'olt_id' => $olt?->id,
            'pon_port' => 'EPON0/1',
            'trap_type' => 'LOS_ALARM',
            'severity' => 'critical',
            'info' => 'Loss of Optical Signal detected on port EPON0/1:2',
            'is_online' => false,
            'occurred_at' => now(),
        ]);

        $this->assertDatabaseHas('olt_traps', [
            'id' => $trap->id,
            'trap_type' => 'LOS_ALARM',
            'severity' => 'critical',
        ]);
    }

    public function test_dashboard_selection_uses_the_current_onu_report_for_the_selected_olt(): void
    {
        $this->actingAs(User::factory()->create());
        $selected = Olt::create([
            'name' => 'East dashboard OLT',
            'ip_address' => '192.0.2.20',
            'onu_synced_at' => now(),
            'inventory_snapshot' => ['pon_ports' => 8, 'split_ratio' => 64],
            'discovered_pon_ports' => ['EPON0/1' => 'online', 'EPON0/2' => 'online'],
        ]);
        $other = Olt::create(['name' => 'West dashboard OLT', 'ip_address' => '192.0.2.21']);
        $selected->onus()->forceCreate(['pon_port' => 'EPON0/1', 'onu_id' => 1, 'status' => 'online', 'olt_reported' => true, 'last_rx_power' => -24]);
        $selected->onus()->forceCreate(['pon_port' => 'EPON0/1', 'onu_id' => 2, 'status' => 'online', 'last_rx_power' => -29]);
        $other->onus()->forceCreate(['pon_port' => 'EPON0/1', 'onu_id' => 1, 'status' => 'online', 'last_rx_power' => -31]);
        OltTrap::create(['olt_id' => $selected->id, 'trap_type' => 'EAST_TRAP', 'severity' => 'warning', 'occurred_at' => now()]);
        OltTrap::create(['olt_id' => $other->id, 'trap_type' => 'WEST_TRAP', 'severity' => 'warning', 'occurred_at' => now()]);

        Livewire::test(OltDashboardPage::class)
            ->set('oltId', $selected->id)
            ->assertViewHas('ponPorts', 2)
            ->assertViewHas('onlineOnus', 1)
            ->assertSee('1 online ONU RX readings in dBm')
            ->assertSee('1 / 128 ONUs')
            ->assertSee('EAST_TRAP')
            ->assertDontSee('WEST_TRAP');
    }
}
