<?php

namespace App\Http\Controllers;

use App\Filament\Resources\SubscriberResource;
use App\Models\Subscriber;
use App\Support\StaffMenuAccess;
use Filament\Facades\Filament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriberSearchSuggestionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $panelId = $user->assignedPanelId();
        abort_unless($user->canAccessPanel(Filament::getPanel($panelId))
            && SubscriberResource::canViewAny()
            && StaffMenuAccess::allows($user, SubscriberResource::getUrl(panel: $panelId)), 403);

        $validated = $request->validate(['search' => ['nullable', 'string', 'max:120']]);
        $search = trim($validated['search'] ?? '');

        if ($search === '') {
            return response()->json([]);
        }

        $suggestions = SubscriberResource::getEloquentQuery()
            ->matchingCustomerSearch($search)
            ->orderByRaw('CASE WHEN LOWER(pppoe_username) = ? OR customer_id = ? OR static_ip = ? THEN 0 ELSE 1 END', [mb_strtolower($search), $search, $search])
            ->orderBy('pppoe_username')
            ->orderBy('id')
            ->limit(8)
            ->get(['id', 'customer_id', 'pppoe_username'])
            ->map(fn (Subscriber $subscriber): array => [
                'username' => $subscriber->pppoe_username,
                'customerId' => $subscriber->customer_id ?? (string) $subscriber->id,
                'url' => SubscriberResource::getUrl('view', ['record' => $subscriber], isAbsolute: false, panel: $panelId),
            ]);

        return response()->json($suggestions)->header('Cache-Control', 'private, no-store');
    }
}
