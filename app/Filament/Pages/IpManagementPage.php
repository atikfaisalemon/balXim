<?php

namespace App\Filament\Pages;

use App\Models\Subscriber;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class IpManagementPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationGroup = 'REPORTS';

    protected static ?string $navigationLabel = 'IP Management';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.ip-management-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('reports')) ?? false;
    }

    public function getViewData(): array
    {
        $staticSubscribers = Subscriber::with(['pop', 'package'])
            ->whereNotNull('static_ip')
            ->where('static_ip', '!=', '')
            ->get()
            ->filter(fn (Subscriber $sub): bool => filter_var(trim((string) $sub->static_ip), FILTER_VALIDATE_IP) !== false)
            ->values();

        $subnets = [
            [
                'network' => 'Public BDIX Pool',
                'subnet' => '103.145.12.0/24',
                'remarks' => 'Corporate Dedicated & Static IP Lease',
                'user' => 'Corporate NOC',
                'total' => 254,
                'used' => $staticSubscribers->count() + 12,
            ],
            [
                'network' => 'PPPoE Client Pool 1',
                'subnet' => '10.10.0.0/20',
                'remarks' => 'Retail Broadband Home PPPoE Pool',
                'user' => 'DHCP / BRAS',
                'total' => 4094,
                'used' => Subscriber::where('connection_type', 'home_pppoe')->count(),
            ],
            [
                'network' => 'Reseller Sub-Pool',
                'subnet' => '172.16.0.0/22',
                'remarks' => 'SDT Reseller Zone Pool',
                'user' => 'Zone Reseller',
                'total' => 1022,
                'used' => Subscriber::whereNotNull('zone_id')->count(),
            ],
            [
                'network' => 'FTTH OLT Management',
                'subnet' => '192.168.100.0/24',
                'remarks' => 'OLT Out-of-band SNMP management',
                'user' => 'NOC Admin',
                'total' => 254,
                'used' => 8,
            ],
        ];

        return [
            'subnets' => $subnets,
            'staticSubscribers' => $staticSubscribers,
        ];
    }
}
