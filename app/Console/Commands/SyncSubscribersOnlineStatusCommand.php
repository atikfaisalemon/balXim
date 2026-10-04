<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Services\MikrotikService;
use Illuminate\Console\Command;

class SyncSubscribersOnlineStatusCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'isp:sync-online-status {--router= : Specific router ID to sync} {--force : Force bypass cache}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync subscribers online/offline status from MikroTik active PPP sessions';

    /**
     * Execute the console command.
     */
    public function handle(MikrotikService $mikrotik): int
    {
        $routerId = $this->option('router');
        $force = (bool) $this->option('force');

        $router = null;
        if ($routerId) {
            $router = Router::find($routerId);
            if (! $router) {
                $this->error("Router with ID {$routerId} not found.");

                return 1;
            }
        }

        $this->info('Connecting to MikroTik router(s) to fetch active sessions...');

        $res = $mikrotik->syncSubscribersOnlineStatus($router, forceRefresh: $force);

        $this->info("Routers Synced: {$res['routers_synced']}");
        $this->info("Online Subscribers: {$res['online_count']}");
        $this->info("Offline Subscribers: {$res['offline_count']}");

        if (! empty($res['errors'])) {
            foreach ($res['errors'] as $error) {
                $this->warn($error);
            }
        }

        return 0;
    }
}
