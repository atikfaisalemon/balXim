<?php

namespace Database\Seeders;

use App\Models\Olt;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MaximOltInventorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $devices = [
            'BDCOM-8Port-OLT' => ['bdcom', 'BDCOM-EPON', 8, 4, null, 4, '2026-12-02 22:52:06', 18711, 18712],
            'VSOL-4 PORT' => ['vsol', 'VSOL-EPON', 4, 4, 4, null, '2026-12-02 23:25:11', 11161, 11123],
            'HSGQ' => ['hsgq', 'HSGQ-EPON', 4, 4, 4, null, '2026-12-02 23:08:01', 18688, 18687],
            'Hioso-8-Port' => ['hioso', 'PHOTON-EPON', 8, 8, null, 4, '2026-12-02 23:09:28', 19002, 19001],
        ];

        DB::transaction(function () use ($devices): void {
            foreach ($devices as $name => [$brand, $oltType, $ponPorts, $gePorts, $sfpPorts, $sfpPlusPorts, $lastSync, $snmpPort, $cliPort]) {
                $olt = Olt::firstOrNew(['name' => $name], ['ip_address' => '192.0.2.10', 'brand' => $brand]);
                if ($olt->ip_address === '192.0.2.10' && $olt->onu_synced_at === null) {
                    if (in_array($olt->snmp_port, [null, 161], true)) {
                        $olt->snmp_port = $snmpPort;
                        $olt->onu_sync_error = null;
                    }
                    if (in_array($olt->telnet_ssh_port, [null, 23], true)) {
                        $olt->telnet_ssh_port = $cliPort;
                    }
                }
                $olt->inventory_snapshot = [
                    'olt_type' => $oltType,
                    'pon_ports' => $ponPorts,
                    'split_ratio' => 64,
                    'ge_ports' => $gePorts,
                    'sfp_ports' => $sfpPorts,
                    'sfp_plus_ports' => $sfpPlusPorts,
                    'owner' => 'Signal Icon',
                    'maxim_last_sync' => $lastSync,
                ];
                $olt->save();
            }
        });
    }
}
