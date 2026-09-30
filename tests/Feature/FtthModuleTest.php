<?php

namespace Tests\Feature;

use App\Models\Olt;
use App\Models\OltTrap;
use App\Models\OpticalPowerRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
