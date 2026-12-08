<?php

namespace App\Filament\Pages;

use App\Filament\Resources\PaymentResource;
use App\Models\Pop;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PaymentSearchPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass-circle';

    protected static ?string $navigationGroup = 'REPORTS';

    protected static ?string $navigationLabel = 'Payment Search';

    protected static ?int $navigationSort = 7;

    protected static string $view = 'filament.pages.payment-search-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('payment_search', $user->hasActionPermission('view_reports'))) ?? false;
    }

    public ?array $data = [];

    public $results = [];

    public bool $searched = false;

    public function mount(): void
    {
        $this->form->fill([
            'from_date' => now()->startOfMonth()->format('Y-m-d'),
            'to_date' => now()->format('Y-m-d'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\DatePicker::make('from_date')->label('From Date'),
                Forms\Components\DatePicker::make('to_date')->label('To Date'),
                Forms\Components\Select::make('pop_id')
                    ->label('Filter POP')
                    ->options(fn () => Auth::user()->isMainPop()
                        ? Pop::pluck('name', 'id')
                        : Auth::user()->operatorZone()?->customerPops()->pluck('name', 'id') ?? [])
                    ->placeholder('All POPs'),
                Forms\Components\Select::make('payment_method')
                    ->label('Payment Method')
                    ->options([
                        'cash' => 'Cash',
                        'bkash' => 'bKash',
                        'nagad' => 'Nagad',
                        'bank_transfer' => 'Bank Transfer',
                    ])
                    ->placeholder('All Methods'),
                Forms\Components\TextInput::make('min_amount')
                    ->label('Min Amount (BDT)')
                    ->numeric()
                    ->prefix('৳'),
                Forms\Components\TextInput::make('max_amount')
                    ->label('Max Amount (BDT)')
                    ->numeric()
                    ->prefix('৳'),
            ])
            ->columns(3)
            ->statePath('data');
    }

    public function search(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->searched = true;
        $state = $this->form->getState();

        $query = PaymentResource::getEloquentQuery()->with(['subscriber.pop', 'invoice']);

        if (! empty($state['from_date'])) {
            $query->whereDate('payment_date', '>=', $state['from_date']);
        }
        if (! empty($state['to_date'])) {
            $query->whereDate('payment_date', '<=', $state['to_date']);
        }
        if (! empty($state['payment_method'])) {
            $query->where('payment_method', $state['payment_method']);
        }
        if (! empty($state['min_amount'])) {
            $query->where('amount', '>=', (float) $state['min_amount']);
        }
        if (! empty($state['max_amount'])) {
            $query->where('amount', '<=', (float) $state['max_amount']);
        }
        if (! empty($state['pop_id'])) {
            $query->whereHas('subscriber', function (Builder $q) use ($state) {
                $q->where('pop_id', $state['pop_id']);
            });
        }

        $this->results = $query->latest('payment_date')->get();
    }
}
