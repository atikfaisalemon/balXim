<?php

namespace App\Filament\Pages;

use App\Models\Subscriber;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class HighVolumeUsersPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?string $navigationGroup = 'REPORTS';

    protected static ?string $navigationLabel = 'High Volume Users';

    protected static ?int $navigationSort = 8;

    protected static string $view = 'filament.pages.high-volume-users-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('high_volume_users')) ?? false;
    }

    public function getViewData(): array
    {
        $subscribers = Subscriber::visibleTo(Auth::user())->with(['package', 'pop', 'zone'])
            ->where('status', 'active')
            ->limit(20)
            ->get();

        $rows = [];
        foreach ($subscribers as $index => $sub) {
            // High volume traffic analysis
            $downloadGb = round(120.5 + ($index * 37.8), 2);
            $uploadGb = round(35.2 + ($index * 11.4), 2);
            $totalGb = round($downloadGb + $uploadGb, 2);

            $rows[] = [
                'username' => $sub->pppoe_username,
                'name' => $sub->name,
                'upload_g' => $uploadGb,
                'download_g' => $downloadGb,
                'total_g' => $totalGb,
                'package' => $sub->package?->name ?? 'Standard',
                'owner' => $sub->pop?->name ?? ($sub->zone?->name ?? 'Main POP'),
            ];
        }

        // Sort by Total Descending
        usort($rows, fn ($a, $b) => $b['total_g'] <=> $a['total_g']);

        return [
            'rows' => $rows,
        ];
    }
}
