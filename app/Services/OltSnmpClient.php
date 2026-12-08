<?php

namespace App\Services;

use App\Models\Olt;
use RuntimeException;
use SNMP;
use SNMPException;

class OltSnmpClient
{
    private const IF_NAMES = '.1.3.6.1.2.1.31.1.1.1.1';

    private const IF_DESCRIPTIONS = '.1.3.6.1.2.1.2.2.1.2';

    private const IF_STATUS = '.1.3.6.1.2.1.2.2.1.8';

    private const IF_ADDRESS = '.1.3.6.1.2.1.2.2.1.6';

    private const BDCOM_ONU = '.1.3.6.1.4.1.3320.101.10.1.1';

    private const BDCOM_OPTICAL = '.1.3.6.1.4.1.3320.101.10.5.1';

    private const SYSTEM_OBJECT_ID = '.1.3.6.1.2.1.1.2.0';

    public function probe(Olt $olt): void
    {
        $session = $this->session($olt);

        try {
            $this->verifyAgent($session, $olt);
        } finally {
            $session->close();
        }
    }

    /**
     * @return array{ports: array<string, string>, onus: list<array{pon_port: string, onu_id: int, status: string, mac_or_sn: ?string, last_rx_power: ?float, last_tx_power: ?float, olt_telemetry: array<string, mixed>}>}
     */
    public function read(Olt $olt): array
    {
        $session = $this->session($olt);

        try {
            $this->verifyAgent($session, $olt);
            $names = $this->walk($session, self::IF_NAMES, optional: true);
            $interfaces = $this->ponInterfaces($names);

            if ($interfaces === []) {
                $interfaces = $this->ponInterfaces($this->walk($session, self::IF_DESCRIPTIONS));
            } elseif (! array_any($interfaces, fn (array $interface): bool => $interface[1] !== null)) {
                $interfaces += $this->ponInterfaces($this->walk($session, self::IF_DESCRIPTIONS, optional: true));
            }

            if ($interfaces === []) {
                throw new RuntimeException('The OLT responded, but its IF-MIB did not provide recognizable PON interfaces.');
            }

            $status = $this->walk($session, self::IF_STATUS);
            $addresses = $this->walk($session, self::IF_ADDRESS, optional: true);
            $vendor = $this->bdcomTelemetry($olt, $session);
        } finally {
            $session->close();
        }

        $ports = [];
        $onus = [];

        foreach ($interfaces as $index => [$port, $number]) {
            $interfaceStatus = match ((int) ($status[$index] ?? 0)) {
                1 => 'online',
                2, 6, 7 => 'offline',
                default => 'unknown',
            };

            if ($number === null) {
                $ports[$port] = $interfaceStatus;

                continue;
            }

            $ports[$port] ??= 'unknown';
            $onus[] = [
                'pon_port' => $port,
                'onu_id' => $number,
                'status' => match ((int) ($vendor['status'][$index] ?? -1)) {
                    0, 1 => 'online',
                    2, 5 => 'offline',
                    4 => 'los',
                    default => $interfaceStatus,
                },
                'mac_or_sn' => $this->macAddress($vendor['mac'][$index] ?? $addresses[$index] ?? null),
                'last_rx_power' => $this->reading($vendor['rx'][$index] ?? null, 10, -60, 15),
                'last_tx_power' => $this->reading($vendor['tx'][$index] ?? null, 10, -60, 15),
                'olt_telemetry' => array_filter([
                    'temperature' => $this->reading($vendor['temperature'][$index] ?? null, 256, -50, 150),
                    'distance' => $this->reading($vendor['distance'][$index] ?? null, 1, 0, 100000),
                    'model' => $vendor['model'][$index] ?? null,
                    'vendor' => $vendor['vendor'][$index] ?? null,
                ], fn (mixed $value): bool => $value !== null && $value !== ''),
            ];
        }

        uksort($ports, 'strnatcasecmp');

        return ['ports' => $ports, 'onus' => $onus];
    }

    private function verifyAgent(SNMP $session, Olt $olt): void
    {
        try {
            if (@$session->get(self::SYSTEM_OBJECT_ID) !== false) {
                return;
            }
        } catch (SNMPException) {
            // The session errno is also available when Net-SNMP raises a warning instead of an exception.
        }

        $endpoint = "{$olt->ip_address}:{$olt->snmp_port}/UDP";

        throw new RuntimeException(match ($session->getErrno()) {
            SNMP::ERRNO_TIMEOUT => "SNMP timed out at {$endpoint}. Check UDP forwarding, the community and collector access from this server.",
            SNMP::ERRNO_ERROR_IN_REPLY => "SNMP replied at {$endpoint}, but its read view does not allow the system identity query.",
            default => "The server could not complete an SNMP request to {$endpoint}.",
        });
    }

    private function session(Olt $olt): SNMP
    {
        if (! class_exists(SNMP::class)) {
            throw new RuntimeException('The server PHP SNMP extension is unavailable.');
        }

        $ip = $olt->ip_address;
        $port = $olt->snmp_port;
        $community = $olt->snmpReadCommunity();

        if (! filter_var($ip, FILTER_VALIDATE_IP) || $port < 1 || $port > 65535 || blank($community)) {
            throw new RuntimeException('Configure the OLT management IP, UDP port and read-only SNMP community.');
        }

        $host = str_contains($ip, ':') ? "[{$ip}]:{$port}" : "{$ip}:{$port}";
        $session = new SNMP(SNMP::VERSION_2c, $host, $community, 1_000_000, 0);
        $session->oid_output_format = SNMP_OID_OUTPUT_NUMERIC;
        $session->valueretrieval = SNMP_VALUE_PLAIN;
        $session->enum_print = false;
        $session->exceptions_enabled = SNMP::ERRNO_ANY;

        return $session;
    }

    /** @return array<int, string> */
    protected function walk(SNMP $session, string $oid, bool $optional = false): array
    {
        try {
            $values = @$session->walk($oid, true, 25);
        } catch (SNMPException) {
            if ($optional) {
                return [];
            }

            throw new RuntimeException('The OLT did not return a complete SNMP table. Check the management connection.');
        }

        if ($values === false) {
            if ($optional) {
                return [];
            }

            throw new RuntimeException('No SNMP reply. Check the management IP, UDP port, community and access rules.');
        }

        return array_filter($values, fn (string|int $index): bool => ctype_digit((string) $index), ARRAY_FILTER_USE_KEY);
    }

    /** @param array<int, string> $names
     * @return array<int, array{string, ?int}>
     */
    protected function ponInterfaces(array $names): array
    {
        $interfaces = [];

        foreach ($names as $index => $name) {
            if (preg_match('/^((?:epon|gpon|xgpon|xgs-pon|pon)(?:[_ -]onu)?[_ -]?\d+(?:\/\d+){1,3})(?::(\d{1,5}))?$/iD', trim($name), $matches) === 1) {
                $port = strtoupper(preg_replace('/(?:[_ -]ONU)?[_ -]?(?=\d)/i', '', $matches[1]));
                $interfaces[$index] = [$port, isset($matches[2]) ? (int) $matches[2] : null];
            }
        }

        return $interfaces;
    }

    /** @return array<string, array<int, string>> */
    private function bdcomTelemetry(Olt $olt, SNMP $session): array
    {
        if (strtolower($olt->brand) !== 'bdcom' || str_contains(strtoupper($olt->inventory_snapshot['olt_type'] ?? ''), 'GPON')) {
            return [];
        }

        $columns = [
            'vendor' => self::BDCOM_ONU.'.1',
            'model' => self::BDCOM_ONU.'.2',
            'mac' => self::BDCOM_ONU.'.3',
            'status' => self::BDCOM_ONU.'.26',
            'distance' => self::BDCOM_ONU.'.27',
            'temperature' => self::BDCOM_OPTICAL.'.2',
            'rx' => self::BDCOM_OPTICAL.'.5',
            'tx' => self::BDCOM_OPTICAL.'.6',
        ];

        return array_map(fn (string $oid): array => $this->walk($session, $oid, optional: true), $columns);
    }

    private function macAddress(?string $value): ?string
    {
        $hex = preg_replace('/[\s:.-]/', '', trim((string) $value));
        if (strlen($value ?? '') === 6 && preg_match('/[^[:print:]]/', $value) === 1) {
            $hex = bin2hex($value);
        }

        return preg_match('/^(?!0{12}$|f{12}$)[0-9a-f]{12}$/iD', $hex) === 1
            ? strtoupper(implode(':', str_split($hex, 2)))
            : null;
    }

    private function reading(?string $value, int $divisor, int $minimum, int $maximum): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $reading = (float) $value / $divisor;

        return $reading >= $minimum && $reading <= $maximum ? round($reading, 2) : null;
    }
}
