<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\IspOverviewWidget;
use App\Filament\Widgets\MaximLiveStatusWidget;
use App\Http\Middleware\AuthorizeStaffMenu;
use App\Http\Middleware\RedirectToAssignedPanel;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('balXim')
            ->brandLogo(asset('images/balxim_logo_horizontal.png'))
            ->brandLogoHeight('40px')
            ->darkMode(false)
            ->colors([
                'primary' => [
                    50 => '238, 250, 252',
                    100 => '207, 241, 246',
                    200 => '160, 224, 235',
                    300 => '98, 201, 219',
                    400 => '44, 172, 195',
                    500 => '23, 162, 184',
                    600 => '19, 132, 150',
                    700 => '17, 107, 122',
                    800 => '15, 87, 99',
                    900 => '13, 72, 82',
                    950 => '8, 48, 55',
                ],
                'gray' => Color::Slate,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.hooks.maxim-styles'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn () => view('filament.hooks.maxim-topbar-start'),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.hooks.maxim-topbar-end'),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn () => view('filament.hooks.maxim-sidebar-search'),
            )
            ->renderHook(
                PanelsRenderHook::PAGE_START,
                fn () => view('filament.hooks.impersonation-banner'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('filament.hooks.maxim-sidebar-accordion'),
            )
            ->userMenuItems([
                'leave_zone' => MenuItem::make()
                    ->label('Return to Super Admin')
                    ->url(fn (): string => route('zone.leave'))
                    ->icon('heroicon-o-arrow-left-on-rectangle')
                    ->visible(fn (): bool => session()->has('impersonated_from_admin_id')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                NavigationGroup::make('DASHBOARD')->collapsed(),
                NavigationGroup::make('SDT / ZONE')->collapsed(),
                NavigationGroup::make('HOME / SOHO')->collapsed(),
                NavigationGroup::make('CORPORATE')->collapsed(),
                NavigationGroup::make('HOTSPOT')->collapsed(),
                NavigationGroup::make('TICKETS')->collapsed(),
                NavigationGroup::make('SMS')->collapsed(),
                NavigationGroup::make('ACCOUNTS')->collapsed(),
                NavigationGroup::make('USERS')->collapsed(),
                NavigationGroup::make('REPORTS')->collapsed(),
                NavigationGroup::make('VENDOR')->collapsed(),
                NavigationGroup::make('FTTH')->collapsed(),
                NavigationGroup::make('SETTINGS')->collapsed(),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                MaximLiveStatusWidget::class,
                IspOverviewWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                RedirectToAssignedPanel::class,
                Authenticate::class,
                AuthorizeStaffMenu::class,
            ], isPersistent: true);
    }
}
