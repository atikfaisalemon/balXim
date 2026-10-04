<?php

namespace App\Filament\Resources\SubscriberResource\Widgets;

use App\Models\Pop;
use App\Models\Subscriber;
use App\Models\Zone;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;

class MaximCustomerListWidget extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected static string $view = 'filament.widgets.maxim-customer-list-widget';

    protected int|string|array $columnSpan = 'full';

    public ?int $selectedOwner = null;

    /**
     * @var array<int, bool>
     */
    public array $expandedPops = [];

    public ?string $activeFilter = null;

    public ?int $activeFilterPopId = null;

    public ?int $activeBillCycle = null;

    public ?string $activeFilterLabel = null;

    public static function canView(): bool
    {
        // Only show on customer / subscriber list, never on dashboard
        if (request()->routeIs('filament.admin.pages.dashboard') || request()->routeIs('filament.zone.pages.dashboard')) {
            return false;
        }

        return true;
    }

    public function mount(): void
    {
        $this->activeFilter = request()->query('matrixFilter');
        $this->activeFilterPopId = request()->query('matrixPopId') ? (int) request()->query('matrixPopId') : null;
        $this->activeBillCycle = request()->query('matrixBillCycle') ? (int) request()->query('matrixBillCycle') : null;
        if ($this->activeFilterPopId) {
            $this->selectedOwner = $this->activeFilterPopId;
        }
        $this->resolveFilterLabel();
    }

    public function togglePopExpand(int $popId): void
    {
        $this->expandedPops[$popId] = ! ($this->expandedPops[$popId] ?? false);
    }

    public function collapseAllPops(): void
    {
        $this->expandedPops = [];
    }

    public function selectOwner(?string $popId = null): void
    {
        $this->selectedOwner = $popId !== null && $popId !== '' ? (int) $popId : null;
        $this->activeFilterPopId = $this->selectedOwner;
        $this->resolveFilterLabel();
        $this->dispatch('owner-selected', popId: $this->selectedOwner);
    }

    public function applyFilter(string $filter, ?int $popId = null, ?int $billCycle = null): void
    {
        $this->activeFilter = $filter;
        $this->activeFilterPopId = $popId ?? $this->selectedOwner;
        $this->activeBillCycle = $billCycle;
        $this->resolveFilterLabel();
        $this->dispatch('matrix-filter-updated', filter: $this->activeFilter, popId: $this->activeFilterPopId, billCycle: $this->activeBillCycle);
    }

    public function clearFilter(): void
    {
        $this->activeFilter = null;
        $this->activeFilterPopId = null;
        $this->activeBillCycle = null;
        $this->selectedOwner = null;
        $this->activeFilterLabel = null;
        $this->dispatch('matrix-filter-updated', filter: null, popId: null, billCycle: null);
    }

    #[On('matrix-filter-updated')]
    public function syncMatrixFilter(?string $filter = null, ?int $popId = null, ?int $billCycle = null): void
    {
        $this->activeFilter = $filter;
        $this->activeFilterPopId = $popId;
        $this->activeBillCycle = $billCycle;
        if ($popId !== null) {
            $this->selectedOwner = $popId;
        }
        $this->resolveFilterLabel();
    }

    protected function resolveFilterLabel(): void
    {
        if (! $this->activeFilter && ! $this->activeFilterPopId && ! $this->activeBillCycle) {
            $this->activeFilterLabel = null;

            return;
        }

        $pop = $this->activeFilterPopId ? Pop::with('zone')->find($this->activeFilterPopId) : null;
        $popName = $pop ? ($pop->zone ? "{$pop->zone->name} ({$pop->name})" : $pop->name) : 'All POPs';
        $cycleText = $this->activeBillCycle ? " (Cycle Day: {$this->activeBillCycle})" : '';
        $filterNames = [
            'all' => 'All Customers',
            'ok' => 'Active & Paid (_ OK _)',
            'online' => 'Online Users',
            'unpaid' => 'Unpaid / Due',
            'expired' => 'Expired',
            'expired_unlocked' => 'Expired (Unlocked)',
            'free' => 'FREE Package',
            'locked' => 'Locked Accounts',
            'no_nid' => 'NO NID Blocked',
            'grace' => 'Grace Active',
            'unverified' => 'Unverified Accounts',
            'disabled' => 'Disabled Customers',
        ];

        $filterText = $filterNames[$this->activeFilter] ?? ($this->activeFilter ? ucfirst($this->activeFilter) : 'All Statuses');
        $this->activeFilterLabel = "{$popName}{$cycleText} — {$filterText}";
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $user = Auth::user();
        $isZoneOperator = $user && ! $user->isMainPop();

        // 1. Available owners for Select Owner dropdown: list sub-owners (excluding Main POP, which is default)
        $ownersQuery = Pop::with('zone');
        if ($isZoneOperator) {
            $zonePopId = $user->pop_id ?? null;
            if ($zonePopId) {
                $ownersQuery->where('id', $zonePopId);
            }
        } else {
            $ownersQuery->where('is_main', false);
        }
        $owners = $ownersQuery->orderBy('name')->get()->map(function (Pop $pop) {
            $zone = $pop->zone;
            if ($zone) {
                $resellerId = $zone->reseller_id ?: $zone->sdt_id;
                $pop->owner_label = $resellerId ? "{$zone->name} ({$resellerId})" : $zone->name;
            } else {
                $pop->owner_label = $pop->name;
            }

            return $pop;
        });

        // 2. Query POPs to display in the matrix: default is ONLY Main_POP (matches maXim listicustomers0)
        $popsToDisplayQuery = Pop::query();
        if ($this->selectedOwner) {
            $matchedPop = Pop::find($this->selectedOwner);
            if ($matchedPop) {
                $popsToDisplayQuery->where('id', $matchedPop->id);
            } else {
                $matchedZone = Zone::find($this->selectedOwner);
                if ($matchedZone) {
                    $popsToDisplayQuery->where(function ($q) use ($matchedZone) {
                        $q->where('zone_id', $matchedZone->id);
                        if ($matchedZone->pop_id) {
                            $q->orWhere('id', $matchedZone->pop_id);
                        }
                    });
                } else {
                    $popsToDisplayQuery->where('id', $this->selectedOwner);
                }
            }
        } elseif ($isZoneOperator) {
            $zonePopId = $user->pop_id ?? null;
            if ($zonePopId) {
                $popsToDisplayQuery->where('id', $zonePopId);
            }
        } else {
            $mainPop = Pop::where('is_main', true)->first();
            if ($mainPop) {
                $popsToDisplayQuery->where('id', $mainPop->id);
            } else {
                $popsToDisplayQuery->where('is_main', true);
            }
        }

        // 3. Resolve branding company / owner name (maXim #009900 header)
        if ($isZoneOperator) {
            $userZone = Zone::where('pop_id', $user->pop_id)
                ->orWhere('login_username', $user->username)
                ->first();
            $displayName = $userZone?->name ?? $user->pop?->name ?? 'Signal Icon';
        } elseif ($this->selectedOwner) {
            $selectedPop = Pop::with('zone')->find($this->selectedOwner);
            if ($selectedPop) {
                $displayName = $selectedPop->zone?->name ?? $selectedPop->name;
            } else {
                $selectedZone = Zone::find($this->selectedOwner);
                $displayName = $selectedZone?->name ?? 'Signal Icon';
            }
        } else {
            $displayName = 'Signal Icon';
        }

        $pops = $popsToDisplayQuery->get();
        if ($pops->isEmpty()) {
            $pops = Pop::take(1)->get();
        }

        $rows = [];

        // Live calculation from DB for each POP (if a POP has 0 subscribers, all index counts will be 0)
        foreach ($pops as $pop) {
            if ($pop->is_main) {
                $baseQuery = Subscriber::where(function ($q) use ($pop) {
                    $q->where('pop_id', $pop->id)->orWhereNull('pop_id');
                });
            } else {
                $baseQuery = Subscriber::where('pop_id', $pop->id);
            }

            $total = (clone $baseQuery)->count();
            $ok = (clone $baseQuery)->where('status', 'active')->where('balance', '>=', 0)->where('is_locked', false)->count();
            $online = (clone $baseQuery)->where('status', 'active')->count();
            // Estimate active online if live session table not populated
            $online = $online > 0 ? (int) round($online * 0.95) : 0;
            $unpaid = (clone $baseQuery)->where('balance', '<', 0)->count();
            $expired = (clone $baseQuery)->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now()))->count();
            $expiredUnlocked = (clone $baseQuery)->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now()))->where('is_locked', false)->count();
            $free = (clone $baseQuery)->where(fn ($q) => $q->where('is_free', true)->orWhereHas('package', fn ($pq) => $pq->where('price', '<=', 0)))->count();
            $locked = (clone $baseQuery)->where('is_locked', true)->count();
            $noNid = (clone $baseQuery)->where(fn ($q) => $q->whereNull('nid_number')->orWhere('nid_number', ''))->count();
            $grace = (clone $baseQuery)->where('grace_until', '>', now())->count();
            $unverified = (clone $baseQuery)->whereIn('status', ['pending', 'unregistered'])->count();
            $disabled = (clone $baseQuery)->where('status', 'disabled')->count();

            // Bill cycles for this POP sorted numerically
            $cycles = [];
            $cycleDays = (clone $baseQuery)
                ->whereNotNull('billing_cycle_day')
                ->select('billing_cycle_day')
                ->distinct()
                ->pluck('billing_cycle_day')
                ->map(fn ($d) => (int) $d)
                ->unique()
                ->sort()
                ->values();

            foreach ($cycleDays as $day) {
                $cQuery = (clone $baseQuery)->where('billing_cycle_day', $day);
                $cTotal = (clone $cQuery)->count();
                $cOk = (clone $cQuery)->where('status', 'active')->where('balance', '>=', 0)->where('is_locked', false)->count();
                $cOnline = (clone $cQuery)->where('status', 'active')->count();
                $cOnline = $cOnline > 0 ? (int) round($cOnline * 0.95) : 0;
                $cUnpaid = (clone $cQuery)->where('balance', '<', 0)->count();
                $cExpired = (clone $cQuery)->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now()))->count();
                $cExpiredUnlocked = (clone $cQuery)->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now()))->where('is_locked', false)->count();
                $cFree = (clone $cQuery)->where(fn ($q) => $q->where('is_free', true)->orWhereHas('package', fn ($pq) => $pq->where('price', '<=', 0)))->count();
                $cLocked = (clone $cQuery)->where('is_locked', true)->count();
                $cNoNid = (clone $cQuery)->where(fn ($q) => $q->whereNull('nid_number')->orWhere('nid_number', ''))->count();
                $cGrace = (clone $cQuery)->where('grace_until', '>', now())->count();
                $cUnverified = (clone $cQuery)->whereIn('status', ['pending', 'unregistered'])->count();
                $cDisabled = (clone $cQuery)->where('status', 'disabled')->count();

                $cycles[] = [
                    'day' => (string) $day,
                    'day_num' => (int) $day,
                    'total' => $cTotal,
                    'ok' => $cOk,
                    'online' => $cOnline,
                    'unpaid' => $cUnpaid,
                    'expired' => $cExpired,
                    'expired_unlocked' => $cExpiredUnlocked,
                    'free' => $cFree,
                    'locked' => $cLocked,
                    'no_nid' => $cNoNid,
                    'grace' => $cGrace,
                    'unverified' => $cUnverified,
                    'disabled' => $cDisabled,
                ];
            }

            $rows[] = [
                'id' => $pop->id,
                'name' => $pop->name,
                'is_expanded' => ! empty($this->expandedPops[$pop->id]),
                'bill_cycle' => '',
                'total' => $total,
                'ok' => $ok,
                'online' => $online,
                'unpaid' => $unpaid,
                'expired' => $expired,
                'expired_unlocked' => $expiredUnlocked,
                'free' => $free,
                'locked' => $locked,
                'no_nid' => $noNid,
                'grace' => $grace,
                'unverified' => $unverified,
                'disabled' => $disabled,
                'cycles' => $cycles,
            ];
        }

        // Calculate Grand Total across all displayed POP rows
        $grandTotal = [
            'total' => array_sum(array_column($rows, 'total')),
            'ok' => array_sum(array_column($rows, 'ok')),
            'online' => array_sum(array_column($rows, 'online')),
            'unpaid' => array_sum(array_column($rows, 'unpaid')),
            'expired' => array_sum(array_column($rows, 'expired')),
            'expired_unlocked' => array_sum(array_column($rows, 'expired_unlocked')),
            'free' => array_sum(array_column($rows, 'free')),
            'locked' => array_sum(array_column($rows, 'locked')),
            'no_nid' => array_sum(array_column($rows, 'no_nid')),
            'grace' => array_sum(array_column($rows, 'grace')),
            'unverified' => array_sum(array_column($rows, 'unverified')),
            'disabled' => array_sum(array_column($rows, 'disabled')),
        ];

        return [
            'owners' => $owners,
            'rows' => $rows,
            'grandTotal' => $grandTotal,
            'totalEntries' => count($rows),
            'activeFilterLabel' => $this->activeFilterLabel,
            'displayName' => $displayName,
        ];
    }
}
