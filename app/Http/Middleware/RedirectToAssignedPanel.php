<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToAssignedPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== 'deactivated') {
            $assignedPanel = $user->assignedPanelId();

            if (Filament::getCurrentPanel()?->getId() !== $assignedPanel) {
                return redirect()->route("filament.{$assignedPanel}.pages.dashboard");
            }
        }

        return $next($request);
    }
}
