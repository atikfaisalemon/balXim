<?php

namespace App\Filament\Resources\ZoneResource\Pages;

use App\Filament\Resources\ZoneResource;
use App\Models\Package;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\Facades\DB;

class ListZonePackageRates extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ZoneResource::class;

    protected static string $view = 'filament.resources.zone-resource.pages.list-zone-package-rates';

    protected static ?string $title = 'Package & Rates';

    public static function canAccess(array $parameters = []): bool
    {
        return ZoneResource::canViewPackageRates();
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getMaxContentWidth(): MaxWidth
    {
        return MaxWidth::Full;
    }

    public function mount(int|string $record): void
    {
        abort_unless(static::canAccess(), 403);
        $this->record = $this->resolveRecord($record);
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->record = $this->resolveRecord($this->getRecord()->getRouteKey());
    }

    public function getViewData(): array
    {
        $zone = $this->getRecord();
        $canManage = ZoneResource::canManagePackageRates();

        return [
            'zone' => $zone,
            'canManage' => $canManage,
            'assignedRates' => $zone->packageRates()->with('package:id,name,mikrotik_profile')
                ->where('is_enabled', true)->orderBy('package_id')->get(),
            'availablePackages' => $canManage
                ? Package::query()->where('is_active', true)->whereNotIn(
                    'id',
                    $zone->packageRates()->where('is_enabled', true)->select('package_id'),
                )->orderBy('name')->get(['id', 'name', 'mikrotik_profile'])
                : collect(),
        ];
    }

    public function revokePackageRate(int $packageId): void
    {
        abort_unless(ZoneResource::canManagePackageRates(), 403);

        DB::transaction(function () use ($packageId): void {
            $zone = ZoneResource::getEloquentQuery()->lockForUpdate()->findOrFail($this->getRecord()->getKey());
            $zone->packageRates()->where('package_id', $packageId)->firstOrFail()->update(['is_enabled' => false]);
        }, attempts: 3);

        Notification::make()->title('Package access removed')->success()->send();
    }
}
