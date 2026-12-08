<?php

namespace App\Filament\Pages;

use App\Filament\Resources\OltResource;
use App\Filament\Resources\OpticalPowerRulesResource;
use App\Models\Olt;
use App\Models\OltTrap;
use App\Models\Onu;
use App\Models\OpticalPowerRule;
use App\Support\StaffMenuAccess;
use Filament\Pages\Page;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;

class OltDashboardPage extends Page
{
    private const POWER_BANDS = [
        ['−24 or stronger', '#0d9488', null, -24],
        ['−24 to −26', '#eab308', -24, -26],
        ['−26 to −28', '#f97316', -26, -28],
        ['−28 to −30', '#ef4444', -28, -30],
        ['−30 to −32', '#e11d48', -30, -32],
        ['Below −32', '#be123c', -32, null],
    ];

    protected static ?string $title = 'OLT Dashboard';

    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-bar';

    protected static ?string $navigationGroup = 'FTTH';

    protected static ?string $navigationLabel = 'OLT Dashboard';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.olt-dashboard-page';

    #[Url(as: 'olt')]
    public ?int $oltId = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user?->hasZoneMenuLinkPermission('olt_dashboard', $user->hasPopPermission('manage_olts')) ?? false;
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function getMaxContentWidth(): MaxWidth
    {
        return MaxWidth::Full;
    }

    public function getViewData(): array
    {
        $devices = Olt::orderBy('name')->get([
            'id', 'name', 'brand', 'ip_address', 'is_active', 'onu_synced_at', 'onu_sync_error',
            'discovered_pon_ports', 'inventory_snapshot',
        ]);
        $olts = $this->oltId === null ? $devices : $devices->where('id', $this->oltId)->values();

        $query = Onu::query()->join('olts', 'onus.olt_id', '=', 'olts.id')
            ->whereIn('onus.olt_id', $olts->modelKeys())
            ->where(fn (Builder $query): Builder => $query->whereNull('olts.onu_synced_at')->orWhere('onus.olt_reported', true))
            ->select('onus.olt_id')
            ->selectRaw('COUNT(*) AS total_onus, COUNT(DISTINCT onus.pon_port) AS observed_ports')
            ->selectRaw('SUM(CASE WHEN onus.status = ? THEN 1 ELSE 0 END) AS online_onus', ['online'])
            ->selectRaw('SUM(CASE WHEN onus.status IN (?, ?) THEN 1 ELSE 0 END) AS down_onus', ['offline', 'los'])
            ->groupBy('onus.olt_id');

        foreach (self::POWER_BANDS as $index => [, , $upper, $lower]) {
            $conditions = [];
            $bindings = ['online'];

            if ($upper !== null) {
                $conditions[] = 'onus.last_rx_power < ?';
                $bindings[] = $upper;
            }
            if ($lower !== null) {
                $conditions[] = 'onus.last_rx_power >= ?';
                $bindings[] = $lower;
            }

            $range = implode(' AND ', $conditions);
            $query->selectRaw("SUM(CASE WHEN onus.status = ? AND {$range} THEN 1 ELSE 0 END) AS power_band_{$index}", $bindings);
        }

        $totals = $query->toBase()->get()->keyBy('olt_id');
        $deviceRows = $olts->map(function (Olt $olt) use ($totals): array {
            $counts = $totals->get($olt->id);
            $observedPorts = (int) ($counts->observed_ports ?? 0);
            $ports = $olt->onu_synced_at
                ? max(count($olt->discovered_pon_ports ?? []), $observedPorts)
                : max((int) ($olt->inventory_snapshot['pon_ports'] ?? 0), $observedPorts);
            $split = (int) ($olt->inventory_snapshot['split_ratio'] ?? 0);
            $capacity = $ports * $split;
            $total = (int) ($counts->total_onus ?? 0);

            return [
                'olt' => $olt,
                'ports' => $ports,
                'capacity' => $capacity,
                'onus' => $total,
                'utilization' => $capacity ? min(100, $total / $capacity * 100) : 0,
            ];
        });

        $powerBands = [];
        foreach (self::POWER_BANDS as $index => [$label, $color]) {
            $powerBands[] = ['label' => $label, 'color' => $color, 'count' => $totals->sum('power_band_'.$index)];
        }

        $user = Auth::user();
        $availableLinks = [
            'ports' => OltPortsPage::getUrl(),
            'devices' => OltResource::getUrl(),
            'rules' => OpticalPowerRulesResource::getUrl(),
            'traps' => OltTrapsPage::getUrl(),
        ];

        return [
            'devices' => $devices,
            'deviceRows' => $deviceRows,
            'provisionedOlts' => $olts->count(),
            'syncedOlts' => $olts->whereNotNull('onu_synced_at')->whereNull('onu_sync_error')->count(),
            'lastSync' => $olts->max('onu_synced_at'),
            'ponPorts' => $deviceRows->sum('ports'),
            'totalOnus' => $totals->sum('total_onus'),
            'onlineOnus' => $totals->sum('online_onus'),
            'downOnus' => $totals->sum('down_onus'),
            'powerBands' => $powerBands,
            'links' => array_filter($availableLinks, fn (string $url): bool => StaffMenuAccess::allows($user, $url)),
            'canViewPorts' => OltPortsPage::canAccess(),
            'recentTraps' => OltTrap::with('olt:id,name')
                ->when($this->oltId !== null, fn (Builder $query): Builder => $query->where('olt_id', $this->oltId))
                ->orderByDesc('occurred_at')->orderByDesc('id')->limit(5)->get(),
            'colorRules' => OpticalPowerRule::where('is_active', true)->orderBy('id')->get(),
        ];
    }
}
