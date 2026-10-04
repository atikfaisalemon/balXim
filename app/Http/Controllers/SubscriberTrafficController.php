<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Services\MikrotikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class SubscriberTrafficController extends Controller
{
    /**
     * Get live real-time bandwidth traffic and session counters for a subscriber.
     */
    public function getLiveTraffic(Subscriber $subscriber, MikrotikService $mikrotik): JsonResponse
    {
        $user = Auth::user();

        if (! $user || (! $user->hasActionPermission('sync_mikrotik') && ! $user->hasActionPermission('view_reports'))) {
            return response()->json([
                'success' => false,
                'error' => 'Unauthorized action.',
            ], 403);
        }

        $traffic = $mikrotik->getSubscriberTraffic($subscriber);

        return response()->json($traffic);
    }
}
