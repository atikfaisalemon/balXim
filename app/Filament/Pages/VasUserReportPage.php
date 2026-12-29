<?php

namespace App\Filament\Pages;

use App\Models\Pop;
use App\Models\Subscriber;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class VasUserReportPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'VAS User Report';

    protected static ?int $navigationSort = 13;

    protected static string $view = 'filament.pages.vas-user-report-page';

    public ?int $selectedPopId = null;

    public string $selectedStatus = 'all';

    public string $search = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('reports')) ?? false;
    }

    public function getTitle(): string
    {
        return 'VAS User Report';
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $user = Auth::user();

        $query = Subscriber::with(['pop', 'package', 'zone'])
            ->visibleTo($user)
            ->where(function ($q): void {
                $q->where(function ($ipQ): void {
                    $ipQ->whereNotNull('static_ip')->where('static_ip', '!=', '');
                })
                    ->orWhere('is_vip', true)
                    ->orWhere('connection_type', 'like', '%static%')
                    ->orWhere('connection_type', 'like', '%cable%');
            });

        if ($this->selectedPopId) {
            $query->where('pop_id', $this->selectedPopId);
        }

        if ($this->selectedStatus !== 'all') {
            $query->where('status', $this->selectedStatus);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term): void {
                $q->whereLike('name', $term)
                    ->orWhereLike('pppoe_username', $term)
                    ->orWhereLike('customer_id', $term)
                    ->orWhereLike('phone', $term)
                    ->orWhereLike('static_ip', $term);
            });
        }

        $rows = $query->orderBy('name')->limit(500)->get();

        return [
            'pops' => Pop::orderBy('name')->get(),
            'rows' => $rows,
            'totalBill' => (float) $rows->sum(fn (Subscriber $s): float => (float) ($s->monthly_bill ?? $s->package?->price ?? 0)),
        ];
    }
}
