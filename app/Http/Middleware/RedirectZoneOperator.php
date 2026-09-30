<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectZoneOperator
{
    /**
     * Redirect Zone operators away from the Admin panel to the Zone panel.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Only apply when accessing the admin panel, not zone panel
        if ($user && ! $user->isMainPop() && ! $request->session()->has('impersonated_from_admin_id')) {
            $panelId = Filament::getCurrentPanel()?->getId();

            if ($panelId === 'admin') {
                return redirect('/zone');
            }
        }

        return $next($request);
    }
}
