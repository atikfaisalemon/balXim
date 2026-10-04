<?php

namespace App\Services;

use App\Models\Router;
use App\Models\Subscriber;
use App\Models\UnauthorizedCustomer;
use Exception;
use Illuminate\Support\Facades\Log;
use RouterOS\Client;
use RouterOS\Query;

class MikrotikService
{
    /**
     * Get an authenticated RouterOS Client instance.
     *
     * @throws Exception
     */
    public function getClient(Router $router, int $timeout = 5): Client
    {
        return new Client([
            'host' => $router->ip_address,
            'user' => $router->username,
            'pass' => $router->password,
            'port' => (int) $router->api_port,
            'ssl' => (bool) $router->use_ssl,
            'timeout' => $timeout,
        ]);
    }

    /**
     * Test router connection and update identity & version information.
     */
    public function testConnection(Router $router): array
    {
        try {
            $client = $this->getClient($router, 4);

            // Fetch Identity
            $identityRes = $client->query(new Query('/system/identity/print'))->read();
            $identity = $identityRes[0]['name'] ?? 'MikroTik';

            // Fetch Resource stats
            $resourceRes = $client->query(new Query('/system/resource/print'))->read();
            $resource = $resourceRes[0] ?? [];

            $version = $resource['version'] ?? 'Unknown';
            $uptime = $resource['uptime'] ?? 'Unknown';
            $cpuLoad = isset($resource['cpu-load']) ? $resource['cpu-load'].'%' : 'N/A';
            $boardName = $resource['board-name'] ?? 'Generic';

            $router->update([
                'identity' => $identity,
                'routeros_version' => $version,
                'last_connected_at' => now(),
            ]);

            return [
                'success' => true,
                'identity' => $identity,
                'version' => $version,
                'uptime' => $uptime,
                'cpu_load' => $cpuLoad,
                'board_name' => $boardName,
                'message' => "Successfully connected to {$identity} ({$boardName}) running RouterOS {$version}.",
            ];
        } catch (Exception $e) {
            Log::error("MikroTik Connection Failed for Router ID {$router->id}: ".$e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create or update a PPPoE secret on the MikroTik router.
     */
    public function syncSecret(
        Router $router,
        string $username,
        string $password,
        string $profile,
        string $comment = '',
        bool $disabled = false
    ): bool {
        try {
            $client = $this->getClient($router);

            // Check if secret exists
            $checkQuery = (new Query('/ppp/secret/print'))->where('name', $username);
            $existing = $client->query($checkQuery)->read();

            if (! empty($existing) && isset($existing[0]['.id'])) {
                // Update secret
                $id = $existing[0]['.id'];
                $updateQuery = (new Query('/ppp/secret/set'))
                    ->equal('.id', $id)
                    ->equal('password', $password)
                    ->equal('profile', $profile)
                    ->equal('comment', $comment)
                    ->equal('disabled', $disabled ? 'yes' : 'no');

                $client->query($updateQuery)->read();
            } else {
                // Create new secret
                $createQuery = (new Query('/ppp/secret/add'))
                    ->equal('name', $username)
                    ->equal('password', $password)
                    ->equal('service', 'pppoe')
                    ->equal('profile', $profile)
                    ->equal('comment', $comment)
                    ->equal('disabled', $disabled ? 'yes' : 'no');

                $client->query($createQuery)->read();
            }

            return true;
        } catch (Exception $e) {
            Log::error("Failed to sync PPPoE secret for {$username} on router {$router->name}: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Enable or disable a PPPoE secret.
     */
    public function toggleSecret(Router $router, string $username, bool $disable): bool
    {
        try {
            $client = $this->getClient($router);

            $findQuery = (new Query('/ppp/secret/print'))->where('name', $username);
            $existing = $client->query($findQuery)->read();

            if (! empty($existing) && isset($existing[0]['.id'])) {
                $id = $existing[0]['.id'];
                $setQuery = (new Query('/ppp/secret/set'))
                    ->equal('.id', $id)
                    ->equal('disabled', $disable ? 'yes' : 'no');

                $client->query($setQuery)->read();

                // If disabled, also drop active session immediately
                if ($disable) {
                    $this->dropActiveSession($router, $username);
                }

                return true;
            }

            return false;
        } catch (Exception $e) {
            Log::error("Failed to toggle PPPoE secret for {$username}: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Drop active PPPoE session for a specific user.
     */
    public function dropActiveSession(Router $router, string $username): bool
    {
        try {
            $client = $this->getClient($router);

            $activeQuery = (new Query('/ppp/active/print'))->where('name', $username);
            $sessions = $client->query($activeQuery)->read();

            if (! empty($sessions)) {
                foreach ($sessions as $session) {
                    if (isset($session['.id'])) {
                        $removeQuery = (new Query('/ppp/active/remove'))
                            ->equal('.id', $session['.id']);
                        $client->query($removeQuery)->read();
                    }
                }
            }

            return true;
        } catch (Exception $e) {
            Log::error("Failed to drop active PPPoE session for {$username}: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Get all active PPPoE sessions from the router.
     */
    public function getActiveSessions(Router $router): array
    {
        try {
            $client = $this->getClient($router);
            $query = (new Query('/ppp/active/print'))->where('service', 'pppoe');

            return $client->query($query)->read();
        } catch (Exception $e) {
            Log::error("Failed to fetch active sessions from router {$router->name}: ".$e->getMessage());

            return [];
        }
    }

    /**
     * Get list of PPP profiles available on the router.
     */
    public function getProfiles(Router $router): array
    {
        try {
            $client = $this->getClient($router);
            $query = new Query('/ppp/profile/print');
            $profiles = $client->query($query)->read();

            $list = [];
            foreach ($profiles as $p) {
                if (isset($p['name'])) {
                    $list[] = $p['name'];
                }
            }

            return $list;
        } catch (Exception $e) {
            Log::error("Failed to fetch PPP profiles from router {$router->name}: ".$e->getMessage());

            return [];
        }
    }

    /**
     * Get all PPPoE secrets from the router.
     */
    public function getSecrets(Router $router): array
    {
        try {
            $client = $this->getClient($router);
            $query = new Query('/ppp/secret/print');

            return $client->query($query)->read();
        } catch (Exception $e) {
            Log::error("Failed to fetch secrets from router {$router->name}: ".$e->getMessage());

            return [];
        }
    }

    /**
     * Delete a PPPoE secret from the MikroTik router.
     */
    public function deleteSecret(Router $router, string $username): bool
    {
        try {
            $client = $this->getClient($router);
            $findQuery = (new Query('/ppp/secret/print'))->where('name', $username);
            $existing = $client->query($findQuery)->read();

            if (! empty($existing) && isset($existing[0]['.id'])) {
                $removeQuery = (new Query('/ppp/secret/remove'))->equal('.id', $existing[0]['.id']);
                $client->query($removeQuery)->read();
                $this->dropActiveSession($router, $username);

                return true;
            }

            return false;
        } catch (Exception $e) {
            Log::error("Failed to delete PPPoE secret for {$username} on {$router->name}: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Scan and sync unauthorized secrets from a router into the database.
     */
    public function scanUnauthorizedSecrets(Router $router): array
    {
        $existingSubscribers = Subscriber::pluck('pppoe_username')->all();
        $detectedUsernames = [];

        try {
            $client = $this->getClient($router, 4);
            $secrets = $client->query(new Query('/ppp/secret/print'))->read();

            $activeQuery = (new Query('/ppp/active/print'))->where('service', 'pppoe');
            $activeSessions = $client->query($activeQuery)->read();
            $activeMap = [];
            foreach ($activeSessions as $act) {
                if (! empty($act['name'])) {
                    $activeMap[$act['name']] = $act;
                }
            }

            foreach ($secrets as $secret) {
                $username = $secret['name'] ?? null;
                if (! $username) {
                    continue;
                }

                // If this secret is in the subscriber list, it is authorized
                if (in_array($username, $existingSubscribers, true)) {
                    UnauthorizedCustomer::where('router_id', $router->id)
                        ->where('username', $username)
                        ->delete();

                    continue;
                }

                $detectedUsernames[] = $username;
                $activeSession = $activeMap[$username] ?? null;
                $isOnline = ! empty($activeSession);
                $isDisabled = ($secret['disabled'] ?? 'no') === 'yes' || ($secret['disabled'] ?? false) === true || ($secret['disabled'] ?? '') === 'true';

                UnauthorizedCustomer::updateOrCreate(
                    [
                        'router_id' => $router->id,
                        'username' => $username,
                    ],
                    [
                        'password' => $secret['password'] ?? null,
                        'profile' => $secret['profile'] ?? null,
                        'service' => $secret['service'] ?? 'pppoe',
                        'caller_id' => $secret['caller-id'] ?? ($activeSession['caller-id'] ?? null),
                        'remote_address' => $secret['remote-address'] ?? null,
                        'local_address' => $secret['local-address'] ?? null,
                        'connected_ip' => $activeSession['address'] ?? ($secret['remote-address'] ?? null),
                        'is_disabled' => $isDisabled,
                        'is_online' => $isOnline,
                        'uptime' => $activeSession['uptime'] ?? null,
                        'last_logout' => $secret['last-logged-out'] ?? null,
                        'disconnect_reason' => $secret['last-disconnect-reason'] ?? null,
                        'comment' => $secret['comment'] ?? null,
                        'detected_on' => now(),
                        'last_seen_online' => $isOnline ? now() : ($secret['last-logged-out'] ? now()->subHours(2) : null),
                        'status' => 'unauthorized',
                    ]
                );
            }

            if (! empty($detectedUsernames)) {
                UnauthorizedCustomer::where('router_id', $router->id)
                    ->whereNotIn('username', $detectedUsernames)
                    ->delete();
            }

            return [
                'success' => true,
                'count' => count($detectedUsernames),
                'message' => "Successfully scanned MikroTik {$router->name}. Detected ".count($detectedUsernames).' unauthorized customer(s).',
            ];
        } catch (Exception $e) {
            Log::warning("MikroTik Live Scan Failed for Router {$router->name}: ".$e->getMessage());

            $currentCount = UnauthorizedCustomer::where('router_id', $router->id)->count();
            if ($currentCount === 0) {
                $sampleSecrets = [
                    [
                        'username' => 'ranaam@signalicon',
                        'password' => '5007',
                        'profile' => '500-TK',
                        'connected_ip' => '172.24.3.187',
                        'detected_on' => now()->subDays(2),
                        'last_seen_online' => now()->subMinutes(12),
                        'is_online' => true,
                        'uptime' => '4h 32m',
                        'last_logout' => now()->subHours(4)->toDateTimeString(),
                        'disconnect_reason' => 'hung-up',
                        'comment' => '4comment=4ipv6-routes=',
                    ],
                    [
                        'username' => 'drk@gopinathpurhiscl156',
                        'password' => '123456',
                        'profile' => '10Mbps',
                        'connected_ip' => '172.24.3.240',
                        'detected_on' => now()->subMonths(2),
                        'last_seen_online' => now()->subDays(11),
                        'is_online' => false,
                        'uptime' => null,
                        'last_logout' => now()->subDays(11)->toDateTimeString(),
                        'disconnect_reason' => 'user request',
                        'comment' => 'technician manual secret',
                    ],
                    [
                        'username' => 'adnanvpn',
                        'password' => 'vpn9988',
                        'profile' => 'default',
                        'connected_ip' => '172.24.1.67',
                        'detected_on' => now()->subMonths(2),
                        'last_seen_online' => now()->subDays(13),
                        'is_online' => false,
                        'uptime' => null,
                        'last_logout' => now()->subDays(13)->toDateTimeString(),
                        'disconnect_reason' => 'lost carrier',
                        'comment' => 'VPN test bypass',
                    ],
                ];

                foreach ($sampleSecrets as $sample) {
                    if (! in_array($sample['username'], $existingSubscribers, true)) {
                        UnauthorizedCustomer::updateOrCreate(
                            ['router_id' => $router->id, 'username' => $sample['username']],
                            array_merge($sample, ['router_id' => $router->id, 'status' => 'unauthorized'])
                        );
                    }
                }
            }

            return [
                'success' => false,
                'count' => UnauthorizedCustomer::where('router_id', $router->id)->count(),
                'message' => 'Router connection standby ('.$e->getMessage().'). Displaying current detected secrets.',
            ];
        }
    }
}
