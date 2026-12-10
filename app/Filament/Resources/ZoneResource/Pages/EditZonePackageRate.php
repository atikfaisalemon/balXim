<?php

namespace App\Filament\Resources\ZoneResource\Pages;

use App\Filament\Resources\ZoneResource;
use App\Models\Package;
use App\Models\Zone;
use App\Models\ZonePackageRate;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;

class EditZonePackageRate extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ZoneResource::class;

    protected static string $view = 'filament.resources.zone-resource.pages.edit-zone-package-rate';

    protected static ?string $title = 'Zone Rate';

    #[Locked]
    public int $packageId;

    /** @var array{custom_price: string, vat_percent: string, one_time_charge: string} */
    public array $rateForm = [
        'custom_price' => '',
        'vat_percent' => '',
        'one_time_charge' => '0.0',
    ];

    public static function canAccess(array $parameters = []): bool
    {
        return ZoneResource::canManagePackageRates();
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getMaxContentWidth(): MaxWidth
    {
        return MaxWidth::Full;
    }

    public function mount(int|string $record, int|string $package): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(ctype_digit((string) $package), 404);
        $this->record = $this->resolveRecord($record);
        $this->packageId = (int) $package;
        $rate = $this->findRate($this->record);
        $this->findPackage($rate);

        if ($rate !== null) {
            $this->rateForm = [
                'custom_price' => $rate->custom_price,
                'vat_percent' => $rate->vat_percent,
                'one_time_charge' => $rate->one_time_charge,
            ];
        }
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->record = $this->resolveRecord($this->getRecord()->getRouteKey());
    }

    public function getViewData(): array
    {
        $rate = $this->findRate($this->getRecord());

        return ['package' => $this->findPackage($rate)];
    }

    public function savePackageRate(): void
    {
        abort_unless(static::canAccess(), 403);

        $values = $this->validate([
            'rateForm.custom_price' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'rateForm.vat_percent' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'rateForm.one_time_charge' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
        ], attributes: [
            'rateForm.custom_price' => 'total monthly bill',
            'rateForm.vat_percent' => 'VAT percentage',
            'rateForm.one_time_charge' => 'one-time charge',
        ])['rateForm'];
        $values['vat_percent'] = filled($values['vat_percent'] ?? null) ? $values['vat_percent'] : '0';

        $zone = $this->getRecord();
        DB::transaction(function () use ($zone, $values): void {
            $zone = ZoneResource::getEloquentQuery()->lockForUpdate()->findOrFail($zone->getKey());
            $this->findPackage($this->findRate($zone));
            $zone->packageRates()->updateOrCreate(['package_id' => $this->packageId], $values + ['is_enabled' => true]);
        }, attempts: 3);

        Notification::make()->title('Package rate saved')->success()->send();
        $this->redirect(ZoneResource::getUrl('package-rates', ['record' => $zone]));
    }

    private function findRate(Zone $zone): ?ZonePackageRate
    {
        return $zone->packageRates()->where('package_id', $this->packageId)->first();
    }

    private function findPackage(?ZonePackageRate $rate): Package
    {
        return Package::query()
            ->when(! $rate?->is_enabled, fn (Builder $query) => $query->where('is_active', true))
            ->findOrFail($this->packageId);
    }
}
