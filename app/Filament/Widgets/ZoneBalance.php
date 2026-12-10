<?php

namespace App\Filament\Widgets;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class ZoneBalance extends Component
{
    protected $listeners = ['zone-balance-updated' => '$refresh'];

    public function render(): View
    {
        $zone = auth()->user()?->operatorZone()?->fresh();
        $balance = $zone?->getSetting('hide_balance') === 'YES' ? null : (float) ($zone?->balance ?? 0);

        return view('filament.hooks.zone-balance', ['balance' => $balance]);
    }
}
