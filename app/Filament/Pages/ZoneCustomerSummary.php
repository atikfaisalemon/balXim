<?php

namespace App\Filament\Pages;

use App\Models\Zone;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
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

    protected static ?string $title = 'Zone Customer Summary (SDT Breakdown)';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.zone-customer-summary';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('sdt_zone')) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $query = Zone::query()
                    ->withCount([
                        'subscribers as total_count',
                        'subscribers as active_count' => fn (Builder $q) => $q->where('status', 'active'),
                        'subscribers as expired_count' => fn (Builder $q) => $q->where('status', 'expired'),
                        'subscribers as disabled_count' => fn (Builder $q) => $q->where('status', 'disabled'),
                        'subscribers as grace_count' => fn (Builder $q) => $q->whereNotNull('grace_until')->where('grace_until', '>', now()),
                    ]);

                $user = Auth::user();
                if ($user && ! $user->isMainPop()) {
                    $query->where('pop_id', $user->pop_id);
                }

                return $query;
            })
            ->columns([
                Tables\Columns\TextColumn::make('sdt_id')
                    ->label('SDT ID')
                    ->badge()
                    ->color('primary')
                    ->sortable()
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Zone / Reseller Name')
                    ->weight('bold')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('pop.name')
                    ->label('Parent POP')
                    ->badge()
                    ->color('warning')
                    ->placeholder('Main Core'),
                Tables\Columns\TextColumn::make('total_count')
                    ->label('Total Customers')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('Grand Total')),
                Tables\Columns\TextColumn::make('active_count')
                    ->label('Active (OK)')
                    ->badge()
                    ->color('success')
                    ->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('Total Active')),
                Tables\Columns\TextColumn::make('expired_count')
                    ->label('Expired')
                    ->badge()
                    ->color('warning')
                    ->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('Total Expired')),
                Tables\Columns\TextColumn::make('grace_count')
                    ->label('Grace Time')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('Total Grace')),
                Tables\Columns\TextColumn::make('disabled_count')
                    ->label('Disabled')
                    ->badge()
                    ->color('danger')
                    ->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('Total Disabled')),
                Tables\Columns\TextColumn::make('approx_monthly_bill')
                    ->label('Approx Bill (৳)')
                    ->money('BDT')
                    ->weight('bold')
                    ->color('primary')
                    ->getStateUsing(fn (Zone $record): float => $record->approx_monthly_bill),
            ])
            ->actions([
                Tables\Actions\Action::make('loginToZone')
                    ->label('Login')
                    ->icon('heroicon-s-arrow-right-on-rectangle')
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->tooltip('Login directly into this Zone')
                    ->url(fn (Zone $record): string => route('zone.login', $record))
                    ->visible(fn (): bool => (Auth::user()?->isMainPop() ?? false) || session()->has('impersonated_from_admin_id')),
            ])
            ->paginated(false);
    }
}
