<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Models\UserActivityLog;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class SecurityCheckPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'SETTINGS';

    protected static ?string $navigationLabel = 'Security Check';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.security-check-page';

    public string $filterStatus = 'all';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('settings')) ?? false;
    }

    public function getTitle(): string
    {
        return 'Security Check';
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $staff = User::with(['pop', 'managedZone'])
            ->orderBy('name')
            ->get();

        $totalStaff = $staff->count();
        $twoFactorEnabled = $staff->filter(fn (User $u): bool => $u->usesTwoFactorAuthentication())->count();
        $twoFactorPending = $totalStaff - $twoFactorEnabled;
        $ipRestricted = $staff->filter(fn (User $u): bool => filled($u->allowed_ip ?? null))->count();

        $filteredStaff = $staff->filter(function (User $u): bool {
            if ($this->filterStatus === '2fa_enabled') {
                return $u->usesTwoFactorAuthentication();
            }

            if ($this->filterStatus === '2fa_pending') {
                return ! $u->usesTwoFactorAuthentication();
            }

            if ($this->filterStatus === 'ip_restricted') {
                return filled($u->allowed_ip ?? null);
            }

            return true;
        })->values();

        $recentLogs = UserActivityLog::with(['user', 'pop'])
            ->where('created_at', '>=', now()->subDays(3))
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return [
            'staff' => $filteredStaff,
            'totalStaff' => $totalStaff,
            'twoFactorEnabled' => $twoFactorEnabled,
            'twoFactorPending' => $twoFactorPending,
            'ipRestricted' => $ipRestricted,
            'recentLogs' => $recentLogs,
        ];
    }
}
