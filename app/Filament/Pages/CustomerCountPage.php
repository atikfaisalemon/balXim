<?php

namespace App\Filament\Pages;

use App\Filament\Resources\SubscriberResource;
use App\Models\Subscriber;
use App\Models\Zone;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

class CustomerCountPage extends Page
{
    public const REPORTS = [
        'active' => ['Active Customer Count', 'active_customer_summary'],
        'inactive' => ['Inactive Customer Count', 'inactive_customer_summary'],
        'new' => ['New Customer Count', 'new_customer_summary'],
    ];

    protected static ?string $slug = 'customer-count/{report}';

    protected static string $view = 'filament.pages.customer-count-page';

    #[Locked]
    public string $report;

    public ?string $startDate = null;

    public ?string $endDate = null;

    public ?int $zoneId = null;

    public string $search = '';

    #[Locked]
    public array $filters = [];

    public static function getNavigationItems(): array
    {
        $items = [];

        foreach (self::REPORTS as $report => [$label, $permission]) {
            $items[] = NavigationItem::make($label)
                ->group('HOME / SOHO')
                ->icon('heroicon-o-chart-bar')
                ->sort(18 + count($items))
                ->url(static::getUrl(['report' => $report]))
                ->visible(fn (): bool => static::canViewReport($permission))
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteName()) && request()->route('report') === $report);
        }

        return $items;
    }

    public static function canAccess(): bool
    {
        return array_any(self::REPORTS, fn (array $report): bool => static::canViewReport($report[1]));
    }

    private static function canViewReport(string $permission): bool
    {
        $user = Auth::user();

        return $user?->hasZoneMenuLinkPermission($permission, $user->isMainPop() && $user->menu_permissions === null) ?? false;
    }

    public function mount(string $report): void
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        $this->report = $report;
        $this->authorizeReport();

        if ($report !== 'active') {
            $this->startDate = now()->startOfMonth()->toDateString();
            $this->endDate = now()->toDateString();
        }

        $this->applyFilters();
    }

    public function hydrate(): void
    {
        $this->authorizeReport();
    }

    private function authorizeReport(): void
    {
        abort_unless(static::canViewReport(self::REPORTS[$this->report][1]), 403);
    }

    public function getTitle(): string
    {
        return self::REPORTS[$this->report][0];
    }

    public function applyFilters(): void
    {
        $this->authorizeReport();
        $this->filters = $this->validate([
            'startDate' => ['nullable', Rule::requiredIf($this->report !== 'active'), 'date_format:Y-m-d'],
            'endDate' => ['nullable', Rule::requiredIf($this->report !== 'active'), 'date_format:Y-m-d', 'after_or_equal:startDate'],
            'zoneId' => ['nullable', Rule::in(array_keys(SubscriberResource::customerOwnerOptions()))],
            'search' => ['string', 'max:100'],
        ]);
    }

    private function customerQuery(): Builder
    {
        $query = Subscriber::visibleTo(Auth::user());

        if ($zoneId = $this->filters['zoneId'] ?? null) {
            $query->forZone(Zone::findOrFail($zoneId));
        }

        if ($this->report === 'active') {
            return $query->okForCustomerList();
        }

        $dateColumn = $this->report === 'new' ? 'created_at' : 'expiry_date';
        $query->whereDate($dateColumn, '>=', $this->filters['startDate'])
            ->whereDate($dateColumn, '<=', $this->filters['endDate']);

        return $this->report === 'inactive' ? $query->where(fn (Builder $customers) => $customers
            ->where('status', '!=', 'active')->orWhere('expiry_date', '<=', now())) : $query;
    }

    /** @return array<string, array{headings: list<string>, rows: list<array{labels: list<string>, total: int}>}> */
    private function summaries(): array
    {
        $query = $this->customerQuery();
        $summaries = [
            'By package' => ['package_id' => 'Package'],
        ];

        if ($this->report === 'active') {
            $summaries['By POP'] = ['pop_id' => 'POP'];
            $summaries['By POP and package'] = ['pop_id' => 'POP', 'package_id' => 'Package'];
        } else {
            $summaries['By zone and POP'] = ['zone_id' => 'Zone', 'pop_id' => 'POP'];
        }

        $relations = ['package_id' => 'package', 'pop_id' => 'pop', 'zone_id' => 'zone'];
        $missingLabels = ['package_id' => 'No package', 'pop_id' => 'No POP', 'zone_id' => '—'];
        $search = trim($this->filters['search']);
        $tables = [];

        foreach ($summaries as $title => $columns) {
            $keys = array_keys($columns);
            $rows = (clone $query)->select($keys)
                ->selectRaw('count(*) as customer_count')
                ->groupBy($keys)
                ->with(array_map(fn (string $key): string => $relations[$key].':id,name', $keys))
                ->orderByDesc('customer_count')
                ->orderBy($keys[0])
                ->orderBy(end($keys))
                ->get()
                ->map(fn (Subscriber $group): array => [
                    'labels' => array_map(fn (string $key): string => $group->{$relations[$key]}?->name ?? $missingLabels[$key], $keys),
                    'total' => (int) $group->customer_count,
                ]);

            if ($search !== '') {
                $rows = $rows->filter(fn (array $row): bool => str(implode(' ', $row['labels']))->contains($search, ignoreCase: true));
            }

            $tables[$title] = ['headings' => array_values($columns), 'rows' => $rows->values()->all()];
        }

        return $tables;
    }

    protected function getViewData(): array
    {
        return [
            'owners' => SubscriberResource::customerOwnerOptions(),
            'tables' => $this->summaries(),
        ];
    }

    public function exportCsv(): void
    {
        $this->authorizeReport();
        abort_unless(Auth::user()->hasActionPermission('export_cust_info'), 403);
        $file = fopen('php://memory', 'w+');

        foreach ($this->summaries() as $title => $table) {
            fputcsv($file, [$title], escape: '');
            fputcsv($file, [...$table['headings'], 'Customers'], escape: '');

            foreach ($table['rows'] as $row) {
                $labels = array_map(fn (string $label): string => preg_match('/^\s*[=+@-]|^[\t\r\n]/u', $label) ? "'".$label : $label, $row['labels']);
                fputcsv($file, [...$labels, $row['total']], escape: '');
            }

            fputcsv($file, [], escape: '');
        }

        rewind($file);
        $csv = stream_get_contents($file);
        fclose($file);

        $this->dispatch('customer-count-download', name: $this->report.'-customer-count.csv', csv: $csv);
    }
}
