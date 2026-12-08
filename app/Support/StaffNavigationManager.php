<?php

namespace App\Support;

use Filament\Navigation\NavigationItem;
use Filament\Navigation\NavigationManager;
use Illuminate\Support\Facades\Auth;

class StaffNavigationManager extends NavigationManager
{
    /** @return array<NavigationItem> */
    public function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();
        $user = Auth::user();

        if (! $user) {
            return $items;
        }

        return array_filter($items, fn (NavigationItem $item): bool => $item->isVisible()
            && StaffMenuAccess::allows($user, $item->getUrl() ?? ''));
    }
}
