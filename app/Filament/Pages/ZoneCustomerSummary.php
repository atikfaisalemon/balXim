<?php

namespace App\Filament\Pages;

use App\Filament\Resources\SubscriberResource;
use App\Models\Subscriber;
use App\Models\Zone;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ZoneCustomerSummary extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'SDT / ZONE';

    protected static ?string $navigationLabel = 'ZONE Cust Summ';

    protected static ?string $title = 'Zone Customer Summary';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.zone-customer-summary';

    private const METRICS = [
        'total' => ['Total', 'all', 'gray'],
        'active' => ['OK', 'ok', 'success'],
        'online' => ['Online', 'online', 'success'],
        'offline' => ['Offline', 'OF', 'gray'],
        'free' => ['Free', 'free', 'info'],
        'vip' => ['VIP', 'vip', 'info'],
        'expired' => ['Expired', 'expired', 'warning'],
        'locked' => ['Locked', 'locked', 'warning'],
        'grace' => ['Grace', 'grace', 'info'],
        'disabled' => ['Disabled', 'disabled', 'danger'],
    ];

    private const CONTACT_METRICS = [
        'nid' => ['NID', null, 'gray'],
        'mobile' => ['Mobile', null, 'gray'],
    ];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user?->isMainPop()
            ? $user->hasActionPermission('view_zone_customer_summary')
            : ($user?->hasMenuPermission('zone_customer_summary') || $user?->hasMenuPermission('sdt_zone'));
    }

    public function getMaxContentWidth(): MaxWidth
    {
        return MaxWidth::Full;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $query = Zone::visibleTo(Auth::user())->select('zones.*');

                $customers = Subscriber::query()->where(fn (Builder $query) => $query
                    ->whereColumn('subscribers.zone_id', 'zones.id')
                    ->orWhere(fn (Builder $legacy) => $legacy->whereNull('subscribers.zone_id')
                        ->whereHas('pop', fn (Builder $pop) => $pop->where('is_main', false)
                            ->where(fn (Builder $owned) => $owned->whereColumn('pops.zone_id', 'zones.id')
                                ->orWhere(fn (Builder $primary) => $primary->whereNull('pops.zone_id')
                                    ->whereColumn('pops.id', 'zones.pop_id')
                                    ->whereNotExists(Zone::query()->from('zones as other_zones')
                                        ->whereColumn('other_zones.pop_id', 'pops.id')
                                        ->whereColumn('other_zones.id', '!=', 'zones.id')->toBase()))))));

                foreach (array_keys(self::METRICS + self::CONTACT_METRICS) as $metric) {
                    $count = clone $customers;
                    match ($metric) {
                        'active' => $count->where('status', 'active')->where('balance', '>=', 0)->where('is_locked', false),
                        'online' => $count->where('is_online', true),
                        'offline' => $count->where('is_online', false),
                        'expired' => $count->where(fn (Builder $query) => $query->where('status', 'expired')->orWhere('expiry_date', '<', now())),
                        'locked' => $count->where('is_locked', true),
                        'free' => $count->where(fn (Builder $query) => $query->where('is_free', true)
                            ->orWhereHas('package', fn (Builder $package) => $package->where('price', '<=', 0))),
                        'vip' => $count->where('is_vip', true),
                        'disabled' => $count->where('status', 'disabled'),
                        'grace' => $count->where('grace_until', '>', now()),
                        'nid' => $count->whereNotNull('nid_number')->where('nid_number', '!=', ''),
                        'mobile' => $count->whereNotNull('phone')->where('phone', '!=', ''),
                        default => null,
                    };

                    $query->addSelect([$metric.'_count' => $count->selectRaw('COUNT(*)')]);
                }

                return $query->addSelect([
                    'approx_bill' => (clone $customers)->join('packages', 'subscribers.package_id', '=', 'packages.id')
                        ->selectRaw('COALESCE(SUM(packages.price), 0)'),
                ]);
            })
            ->header(view('filament.pages.zone-customer-summary-export'))
            ->columns([
                Tables\Columns\TextColumn::make('sdt_id')
                    ->label('ID')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Reseller Name')
                    ->weight('bold')
                    ->sortable()
                    ->searchable(),
                ...$this->metricColumns(self::METRICS),
                Tables\Columns\TextColumn::make('no_nid_blocked')->label('NO-NID Blocked')->alignEnd()->placeholder('—'),
                Tables\Columns\TextColumn::make('approx_bill')
                    ->label('Approx Bill')
                    ->alignEnd()
                    ->money('BDT')
                    ->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('BDT')),
                ...$this->metricColumns(self::CONTACT_METRICS),
                Tables\Columns\TextColumn::make('photo_count')->label('Photo')->alignEnd()->placeholder('—'),
                Tables\Columns\TextColumn::make('location_count')->label('Location')->alignEnd()->placeholder('—'),
            ])
            ->actions([
                Tables\Actions\Action::make('loginToZone')
                    ->label('Login')
                    ->icon('heroicon-s-arrow-right-on-rectangle')
                    ->color('success')
                    ->iconButton()
                    ->tooltip('Login directly into this Zone')
                    ->url(fn (Zone $record): string => route('zone.login', $record))
                    ->visible(fn (): bool => Auth::user()?->isMainPop() ?? false),
            ])
            ->paginated(false)
            ->defaultSort('name')
            ->emptyStateHeading('No matching zones');
    }

    /**
     * @param  array<string, array{string, ?string, string}>  $metrics
     * @return list<Tables\Columns\TextColumn>
     */
    private function metricColumns(array $metrics): array
    {
        $columns = [];
        foreach ($metrics as $metric => [$label, $filter, $color]) {
            $columns[] = Tables\Columns\TextColumn::make($metric.'_count')
                ->label($label)
                ->alignEnd()
                ->numeric()
                ->color(fn (int|string|null $state): string => (int) $state > 0 ? $color : 'gray')
                ->sortable()
                ->url(fn (Zone $record): ?string => $filter !== null && SubscriberResource::canViewAny()
                    ? SubscriberResource::getUrl('index', ['zoneId' => $record->id, 'matrixFilter' => $filter])
                    : null)
                ->summarize(Tables\Columns\Summarizers\Sum::make()->numeric());
        }

        return $columns;
    }
}
