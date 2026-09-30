<?php

namespace App\Filament\Pages;

use App\Models\Olt;
use App\Models\OltTrap;
use App\Models\Onu;
use App\Models\OpticalPowerRule;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class OltDashboardPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-bar';

    protected static ?string $navigationGroup = 'FTTH';

    protected static ?string $navigationLabel = 'OLT Dashboard';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.olt-dashboard-page';

    public static function canAccess(): bool
    {
        return (Auth::user()?->hasPopPermission('manage_olts') || Auth::user()?->hasMenuPermission('olt_sw')) ?? false;
    }

    public function getViewData(): array
    {
        $olts = Olt::all();
        $totalOnus = Onu::count();
        $onlineOnus = Onu::where('status', 'online')->count();
        $losOnus = Onu::where('status', 'los')->orWhere('status', 'offline')->count();

        // Count power health based on standard maXim rules
        $optimalPower = Onu::where('last_rx_power', '<=', -8.0)->where('last_rx_power', '>=', -24.0)->count();
        $warningPower = Onu::where('last_rx_power', '<', -24.0)->where('last_rx_power', '>=', -26.0)->count();
        $criticalPower = Onu::where('last_rx_power', '<', -26.0)->count();

        $recentTraps = OltTrap::with('olt')->latest()->limit(5)->get();
        $colorRules = OpticalPowerRule::where('is_active', true)->get();

        return [
            'olts' => $olts,
            'totalOnus' => $totalOnus,
            'onlineOnus' => $onlineOnus,
            'losOnus' => $losOnus,
            'optimalPower' => $optimalPower,
            'warningPower' => $warningPower,
            'criticalPower' => $criticalPower,
            'recentTraps' => $recentTraps,
            'colorRules' => $colorRules,
        ];
    }
}
