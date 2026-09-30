<?php

namespace App\Filament\Pages;

use App\Models\Olt;
use App\Models\Pop;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class SwitchTreePage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-queue-list';

    protected static ?string $navigationGroup = 'FTTH';

    protected static ?string $navigationLabel = 'Switch Tree';

    protected static ?int $navigationSort = 7;

    protected static string $view = 'filament.pages.switch-tree-page';

    public static function canAccess(): bool
    {
        return (Auth::user()?->hasPopPermission('manage_olts') || Auth::user()?->hasMenuPermission('olt_sw')) ?? false;
    }

    public function getViewData(): array
    {
        $olts = Olt::with(['onus.subscriber'])->get();
        $pops = Pop::with(['boxes.subscribers'])->get();

        return [
            'olts' => $olts,
            'pops' => $pops,
        ];
    }
}
