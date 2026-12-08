<?php

namespace App\Http\Controllers;

use App\Filament\Resources\UserResource;
use App\Models\User;
use App\Models\UserActivityLog;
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

        abort_unless($currentUser?->isMainPop() && $currentUser->status === 'active'
            && $currentUser->hasMenuPermission('sdt_zone') && $currentUser->hasActionPermission('manage_zone_settings')
            && ! UserResource::isStaffPreview(), 403);
        abort_if($zone->status === 'inactive', 403);
        $operatorUser = $zone->getOperatorUser();
        abort_unless($operatorUser->operatorZone()?->is($zone) && $operatorUser->status !== 'deactivated', 403);

        $request->session()->put('impersonated_from_admin_id', $currentUser->id);
        $request->session()->put('impersonated_zone_id', $zone->id);
        $request->session()->put('impersonated_zone_name', $zone->name);

        $this->switchUser($request, $operatorUser);

        Notification::make()
            ->title("Logged into Zone: {$zone->name}")
            ->body("Now operating as {$operatorUser->name} ({$operatorUser->username}).")
            ->success()
            ->send();

        return redirect()->route('filament.zone.pages.dashboard');
    }

    public function impersonateUser(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor?->sharesStaffWorkspace($user), 404);
        abort_unless(UserResource::canLoginAsStaff($user), 403);

        UserActivityLog::create([
            'user_id' => $actor->id,
            'action' => 'Login as User',
            'module' => 'Users',
            'remarks' => "Staff user #{$user->id}",
            'pop_id' => $actor->pop_id,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        $request->session()->put('impersonated_from_staff_id', $actor->id);
        $this->switchUser($request, $user);

        return redirect()->route("filament.{$user->assignedPanelId()}.pages.dashboard");
    }

    public function leaveStaff(Request $request): RedirectResponse
    {
        $actor = User::find($request->session()->get('impersonated_from_staff_id'));
        abort_unless($actor?->status === 'active' && $actor->sharesStaffWorkspace($request->user()), 403);

        $request->session()->forget('impersonated_from_staff_id');
        $this->switchUser($request, $actor);

        return redirect()->route("filament.{$actor->assignedPanelId()}.resources.users.index");
    }

    /**
     * Return back to Super Admin account from an active impersonation session.
     */
    public function leave(Request $request): RedirectResponse
    {
        $adminId = $request->session()->pull('impersonated_from_admin_id');
        $request->session()->forget(['impersonated_zone_id', 'impersonated_zone_name']);

        $admin = $adminId ? User::find($adminId) : null;
        if ($admin?->isMainPop() && $admin->status !== 'deactivated') {
            $this->switchUser($request, $admin);

            Notification::make()
                ->title('Returned to Super Admin')
                ->body('You are now back in the Main POP administrator account.')
                ->success()
                ->send();
        }

        return redirect()->route('filament.admin.resources.zones.index');
    }

    private function switchUser(Request $request, User $user): void
    {
        $guard = Auth::getDefaultDriver();
        Auth::guard($guard)->login($user);
        $request->session()->forget("password_hash_{$guard}");
        $request->session()->forget('url.intended');
        $request->session()->regenerate();
    }
}
