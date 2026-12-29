<?php

namespace App\Filament\Pages;

use App\Models\Package;
use App\Models\ZonePackageRate;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class MyRatesPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-currency-bangladeshi';

    protected static ?string $navigationGroup = 'VENDOR';

    protected static ?string $navigationLabel = 'My Rates';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.my-rates-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user || $user->isMainPop()) {
            return false;
        }

        return $user->hasZoneMenuLinkPermission('my_rates');
    }

    public function getTitle(): string
    {
        return 'My Rates';
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $zone = Auth::user()?->operatorZone();
        $zoneRates = $zone
            ? ZonePackageRate::with('package')
                ->where('zone_id', $zone->id)
                ->get()
                ->keyBy('package_id')
            : collect();

        $packages = $zone
            ? Package::availableForZone($zone)->where('is_active', true)->orderBy('price')->get()
            : collect();

        $ownRates = $packages->map(function (Package $pkg) use ($zoneRates): array {
            $zoneRate = $zoneRates->get($pkg->id);
            $wholesale = $zoneRate ? (float) $zoneRate->custom_price : (float) $pkg->price;
            $retail = (float) $pkg->price;

            return [
                'name' => $pkg->name,
                'profile' => $pkg->mikrotik_profile,
                'speed' => "{$pkg->download_speed} / {$pkg->upload_speed}",
                'wholesale' => $wholesale,
                'retail' => $retail,
                'margin' => max(0, $retail - $wholesale),
                'assigned' => $zoneRate !== null,
            ];
        });

        return [
            'zone' => $zone,
            'ownRates' => $ownRates,
        ];
    }
}
