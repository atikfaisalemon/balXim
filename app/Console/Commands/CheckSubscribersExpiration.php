<?php

namespace App\Console\Commands;

use App\Models\Subscriber;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckSubscribersExpiration extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'isp:check-expirations {--dry-run : Only simulate and list accounts without modifying them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan all active subscribers, change profile to Expired on MikroTik when expiry date has passed, and terminate active sessions.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        $this->info($isDryRun ? '🔍 Running Expiration Check in SIMULATION (DRY-RUN) Mode...' : '⚡ Running Expiration Cut-off Check...');

        // Find active subscribers whose expiry date has passed and have no active grace period (exempting free subscribers)
        $expiredSubscribers = Subscriber::where('status', 'active')
            ->where('is_free', false)
            ->where('expiry_date', '<=', now())
            ->where(function ($query) {
                $query->whereNull('grace_until')
                    ->orWhere('grace_until', '<=', now());
            })
            ->with(['router', 'package'])
            ->get();

        if ($expiredSubscribers->isEmpty()) {
            $this->info('✅ No expired active subscribers found. All active accounts are up to date.');

            return Command::SUCCESS;
        }

        $this->warn("Found {$expiredSubscribers->count()} subscriber(s) past their monthly limit.");

        $tableData = [];
        $cutoffCount = 0;

        foreach ($expiredSubscribers as $subscriber) {
            $username = $subscriber->pppoe_username;
            $router = $subscriber->router;
            $expiry = $subscriber->expiry_date->format('Y-m-d H:i:s');

            if ($isDryRun) {
                $tableData[] = [
                    'username' => $username,
                    'name' => $subscriber->name,
                    'router' => $router?->name ?? 'None',
                    'expiry' => $expiry,
                    'action' => 'Would change profile to Expired & Drop Session',
                ];
            } else {
                // Updating status to expired triggers SubscriberObserver,
                // which changes secret profile to Expired on MikroTik and immediately drops the active session.
                $subscriber->update(['status' => 'expired']);

                Log::info("ISP Cutoff: Subscriber {$username} has expired. Profile changed to Expired and active session removed on router {$router?->name}.");

                $tableData[] = [
                    'username' => $username,
                    'name' => $subscriber->name,
                    'router' => $router?->name ?? 'None',
                    'expiry' => $expiry,
                    'action' => 'Profile -> Expired & Session Removed',
                ];

                $cutoffCount++;
            }
        }

        $this->table(['PPPoE Username', 'Customer Name', 'Router', 'Expiry Date', 'Action Taken'], $tableData);

        if (! $isDryRun) {
            $this->info(" Successfully disconnected and set profile to Expired for {$cutoffCount} subscriber(s).");
        }

        return Command::SUCCESS;
    }
}
