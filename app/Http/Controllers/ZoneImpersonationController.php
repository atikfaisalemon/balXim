<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Zone;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ZoneImpersonationController extends Controller
{
    /**
     * Authenticate Super Admin directly into a Zone as its operator.
     */
    public function login(Request $request, Zone $zone): RedirectResponse
    {
        $currentUser = Auth::user();

        // Only Super Admin (Main POP) or an already impersonating admin can login to a zone
        $isAuthorized = $currentUser && (
            $currentUser->isMainPop() ||
            $request->session()->has('impersonated_from_admin_id')
        );

        if (! $isAuthorized) {
            abort(403, 'Unauthorized. Only Super Admin can login into zones.');
        }

        // Store original Super Admin ID if not already impersonating
        if (! $request->session()->has('impersonated_from_admin_id')) {
            $request->session()->put('impersonated_from_admin_id', $currentUser->id);
        }

        $request->session()->put('impersonated_zone_id', $zone->id);
        $request->session()->put('impersonated_zone_name', $zone->name);

        $operatorUser = $zone->getOperatorUser();

        Auth::login($operatorUser);
        $request->session()->regenerate();

        Notification::make()
            ->title("Logged into Zone: {$zone->name}")
            ->body("Now operating as {$operatorUser->name} ({$operatorUser->username}).")
            ->success()
            ->send();

        return redirect('/zone');
    }

    /**
     * Authenticate Super Admin directly as a specific user account.
     */
    public function impersonateUser(Request $request, User $user): RedirectResponse
    {
        $currentUser = Auth::user();

        $isAuthorized = $currentUser && (
            $currentUser->isMainPop() ||
            $request->session()->has('impersonated_from_admin_id')
        );

        if (! $isAuthorized) {
            abort(403, 'Unauthorized.');
        }

        if (! $request->session()->has('impersonated_from_admin_id')) {
            $request->session()->put('impersonated_from_admin_id', $currentUser->id);
        }

        $request->session()->put('impersonated_zone_name', $user->name);

        Auth::login($user);
        $request->session()->regenerate();

        Notification::make()
            ->title("Logged in as {$user->name}")
            ->body("Now operating as {$user->username}.")
            ->success()
            ->send();

        $redirectTo = $user->isMainPop() ? '/admin' : '/zone';

        return redirect($redirectTo);
    }

    /**
     * Return back to Super Admin account from an active impersonation session.
     */
    public function leave(Request $request): RedirectResponse
    {
        $adminId = $request->session()->pull('impersonated_from_admin_id');
        $request->session()->forget(['impersonated_zone_id', 'impersonated_zone_name']);

        if ($adminId && $admin = User::find($adminId)) {
            Auth::login($admin);
            $request->session()->regenerate();

            Notification::make()
                ->title('Returned to Super Admin')
                ->body('You are now back in the Main POP administrator account.')
                ->success()
                ->send();
        }

        return redirect('/admin/zones');
    }
}
