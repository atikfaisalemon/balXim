<?php

namespace App\Observers;

use App\Models\Subscriber;
use App\Models\UnauthorizedCustomer;
use App\Services\MikrotikService;
use Illuminate\Support\Facades\Log;

class SubscriberObserver
{
    public function __construct(protected MikrotikService $mikrotik) {}

    /**
     * Handle the Subscriber "created" event.
     */
    public function created(Subscriber $subscriber): void
    {
        $this->syncWithRouter($subscriber);
        UnauthorizedCustomer::where('username', $subscriber->pppoe_username)->delete();
    }

    /**
     * Handle the Subscriber "updated" event.
     */
    public function updated(Subscriber $subscriber): void
    {
        // Re-sync if credentials, router, package, or status changed
        $relevantChanges = [
            'pppoe_username',
            'pppoe_password',
            'router_id',
            'package_id',
            'status',
            'is_locked',
            'expiry_date',
        ];

        if ($subscriber->wasChanged($relevantChanges)) {
            $this->syncWithRouter($subscriber);

            // If user became expired, disabled, or locked/unlocked, kick active session immediately
            if (in_array($subscriber->status, ['disabled', 'expired'], true) || $subscriber->isExpired() || $subscriber->wasChanged('is_locked')) {
                if ($subscriber->router) {
                    $this->mikrotik->dropActiveSession($subscriber->router, $subscriber->pppoe_username);
                }
            }
        }
    }

    /**
     * Handle the Subscriber "deleted" event.
     */
    public function deleted(Subscriber $subscriber): void
    {
        if ($subscriber->router) {
            // Disable secret and drop session on deletion
            $this->mikrotik->toggleSecret($subscriber->router, $subscriber->pppoe_username, true);
            $this->mikrotik->dropActiveSession($subscriber->router, $subscriber->pppoe_username);
        }
    }

    /**
     * Push secret configuration to the assigned MikroTik router.
     */
    protected function syncWithRouter(Subscriber $subscriber): void
    {
        $router = $subscriber->router;
        $package = $subscriber->package;

        if (! $router || ! $package) {
            return;
        }

        $profile = $subscriber->getMikrotikProfile();
        $isDisabled = $subscriber->status === 'disabled';
        $comment = "Exp: {$subscriber->expiry_date?->format('Y-m-d')} | Status: {$subscriber->status}".($subscriber->is_locked ? ' [LOCKED]' : ($subscriber->isExpired() ? ' [EXPIRED]' : ''));

        $synced = $this->mikrotik->syncSecret(
            router: $router,
            username: $subscriber->pppoe_username,
            password: $subscriber->pppoe_password,
            profile: $profile,
            comment: $comment,
            disabled: $isDisabled
        );

        if (! $synced) {
            Log::warning("Could not sync subscriber {$subscriber->pppoe_username} to router {$router->name} (Router may be unreachable).");
        }
    }
}
