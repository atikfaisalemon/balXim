<?php

namespace App\Services;

use App\Models\Olt;
use App\Models\Onu;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OltOnuPoller
{
    public function __construct(private OltSnmpClient $client) {}

    /** @return array{success: bool, message: string} */
    public function poll(Olt $device): array
    {
        return Cache::lock('olt-onu-poll:'.$device->getKey(), 120)->get(function () use ($device): array {
            $olt = $device->fresh();

            if (! $olt?->is_active) {
                return ['success' => false, 'message' => 'This OLT is inactive.'];
            }

            try {
                if (Olt::whereKeyNot($olt->getKey())->where('is_active', true)
                    ->where('ip_address', $olt->ip_address)->where('snmp_port', $olt->snmp_port)->exists()) {
                    throw new RuntimeException('This management IP and SNMP port are shared by multiple active OLT records. Configure a distinct endpoint for each device.');
                }

                $snapshot = $this->client->read($olt);

                DB::transaction(function () use ($olt, $snapshot): void {
                    $current = Olt::lockForUpdate()->findOrFail($olt->getKey());
                    if (! $current->is_active || $current->snmpReadCommunity() !== $olt->snmpReadCommunity()
                        || $current->only(['ip_address', 'snmp_port', 'brand']) !== $olt->only(['ip_address', 'snmp_port', 'brand'])) {
                        throw new RuntimeException('The OLT settings changed during the poll. Run synchronization again.');
                    }

                    $seenAt = now()->startOfSecond();
                    $current->onus()->where('olt_reported', true)->update(['olt_reported' => false]);
                    $existing = $current->onus()->get()->keyBy(fn (Onu $onu): string => strtoupper($onu->pon_port).':'.$onu->onu_id);
                    foreach ($snapshot['onus'] as $interface) {
                        $key = $interface['pon_port'].':'.$interface['onu_id'];
                        $onu = $existing->get($key) ?? $current->onus()->make();
                        $onu->fill($interface)->forceFill(['last_checked_at' => $seenAt, 'olt_last_seen_at' => $seenAt, 'olt_reported' => true]);
                        $onu->save();
                        $existing->put($key, $onu);
                    }

                    $current->update([
                        'onu_synced_at' => $seenAt,
                        'onu_sync_error' => null,
                        'discovered_pon_ports' => $snapshot['ports'],
                    ]);
                }, attempts: 3);
            } catch (RuntimeException $exception) {
                if ($exception::class !== RuntimeException::class) {
                    throw $exception;
                }

                $olt->update(['onu_sync_error' => $exception->getMessage()]);

                return ['success' => false, 'message' => $exception->getMessage()];
            }

            return [
                'success' => true,
                'message' => sprintf('Read %d ONU interfaces across %d PON ports directly from the OLT.', count($snapshot['onus']), count($snapshot['ports'])),
            ];
        }) ?: ['success' => false, 'message' => 'This OLT is already synchronizing.'];
    }
}
