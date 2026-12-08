<?php

namespace App\Providers;

use App\Filament\Resources\PopResource\Pages\ListPops;
use App\Models\CashBankAccount;
use App\Models\Subscriber;
use App\Models\User;
use App\Observers\SubscriberObserver;
use App\Support\StaffNavigationManager;
use Filament\Navigation\NavigationManager;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\View\TablesRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->scoped(NavigationManager::class, StaffNavigationManager::class);

        Subscriber::observe(SubscriberObserver::class);

        FilamentView::registerRenderHook(
            TablesRenderHook::TOOLBAR_START,
            fn (): BladeView => view('filament.resources.pop-resource.components.export-tools'),
            scopes: ListPops::class,
        );

        View::composer([
            'filament.resources.subscriber-resource.components.recharge-modal',
            'filament.resources.subscriber-resource.components.receive-payment-modal',
        ], function (BladeView $view): void {
            $user = auth()->user();
            $usesZoneCollectionAccount = $user && ! $user->isMainPop();

            $view->with([
                'usesZoneCollectionAccount' => $usesZoneCollectionAccount,
                'zoneCollectionAccount' => $usesZoneCollectionAccount ? CashBankAccount::zoneCollectionAccount($user) : null,
                'collectors' => $user?->isMainPop() ? User::mainPanel()
                    ->where(fn (Builder $users) => $users->where('status', 'active')->orWhereNull('status'))
                    ->when(! $user->canManageMainBankMappings(), fn (Builder $users) => $users->whereKey($user->id))
                    ->orderBy('name')->get(['id', 'name', 'username']) : collect(),
                'currentUserId' => $usesZoneCollectionAccount ? null : $user?->id,
            ]);
        });
    }
}
