<?php

namespace App\Filament\Pages;

use App\Models\DistributionBox;
use App\Models\Olt;
use App\Models\Pop;
use App\Models\Router;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class FtthDiagramPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-share';

    protected static ?string $navigationGroup = 'FTTH';

    protected static ?string $navigationLabel = 'Network Diagram';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.ftth-diagram-page';

    public static function canAccess(): bool
    {
        return (Auth::user()?->hasPopPermission('manage_olts') || Auth::user()?->hasMenuPermission('olt_sw')) ?? false;
    }

    public function getViewData(): array
    {
        $routers = Router::with('olts')->get();
        $olts = Olt::with(['onus.subscriber'])->get();
        $boxes = DistributionBox::with('subscribers')->get();
        $pops = Pop::with(['boxes', 'subscribers'])->get();

        return [
            'routers' => $routers,
            'olts' => $olts,
            'boxes' => $boxes,
            'pops' => $pops,
        ];
    }
}
