<?php

namespace App\Filament\Pages;

use App\Filament\Resources\SubscriberResource;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Services\MikrotikService;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class OnlineUsersPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationGroup = 'DASHBOARD';

    protected static ?string $navigationLabel = 'Online Users (All)';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.online-users-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return $user->hasZoneMenuLinkPermission('online_users_all');
    }

    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();

        if (SubscriberResource::canViewAny()) {
            $items[] = NavigationItem::make('Online Users')
                ->group(static::getNavigationGroup())
                ->icon('heroicon-o-signal')
                ->sort(6)
                ->visible(fn (): bool => Auth::user()?->hasZoneMenuLinkPermission('online_customers', SubscriberResource::canViewAny()) ?? false)
                ->url(SubscriberResource::getUrl(parameters: ['matrixFilter' => 'ON']));
        }

        return $items;
    }

    public ?int $selectedOwner = null;

    public ?int $selectedRouter = null;

    public bool $filterExpired = false;

    public bool $filterLocked = false;

    public bool $filterDisabled = false;

    public string $search = '';

    public function kickUser(string $username, ?int $routerId = null): void
    {
        if (! Auth::user()?->hasActionPermission('disconnect_session')) {
            Notification::make()
                ->title('Permission Denied')
                ->body('You do not have permission to disconnect subscriber sessions.')
                ->danger()
                ->send();

            return;
        }

        $user = Auth::user();
        $subscriber = Subscriber::visibleTo($user)->where('pppoe_username', $username)->first();
        if (! $user->isMainPop()) {
            abort_unless($subscriber && (! $routerId || $routerId === $subscriber->router_id), 404);
        }

        $router = $routerId ? Router::find($routerId) : ($subscriber?->router ?? Router::first());

        if ($router) {
            $mikrotik = app(MikrotikService::class);
            $mikrotik->dropActiveSession($router, $username);

            Notification::make()
                ->title('Active Session Dropped')
                ->body("Disconnected {$username} from {$router->name}.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Router Not Available')
                ->warning()
                ->send();
        }
    }

    public function syncFromMikrotik(): void
    {
        if (! Auth::user()?->hasActionPermission('sync_mikrotik')) {
            Notification::make()
                ->title('Permission Denied')
                ->body('You do not have permission to sync from MikroTik.')
                ->danger()
                ->send();

            return;
        }

        $mikrotik = app(MikrotikService::class);
        $router = $this->selectedRouter ? Router::find($this->selectedRouter) : null;
        $res = $mikrotik->syncSubscribersOnlineStatus($router, forceRefresh: true);

        Notification::make()
            ->title('MikroTik Status Synced')
            ->body("Online: {$res['online_count']}, Offline: {$res['offline_count']}.")
            ->success()
            ->send();
    }

    public function getViewData(): array
    {
        $user = Auth::user();
        $isZoneOperator = $user && ! $user->isMainPop();

        // 1. Owners
        $ownersQuery = Pop::query();
        if ($isZoneOperator) {
            $ownersQuery->whereIn('id', $user->operatorZone()?->customerPops()->select('id') ?? []);
        }
        $owners = $ownersQuery->orderBy('name')->get();

        // 2. Routers
        $routers = Router::where('is_active', true)
            ->when($isZoneOperator, fn ($query) => $query->whereIn('id', Subscriber::visibleTo($user)->select('router_id')))
            ->get();

        // Use the status stored by the scheduled or manual MikroTik sync.
        $subscribersQuery = Subscriber::with(['router', 'package', 'pop', 'onu'])
            ->visibleTo($user)
            ->where('is_online', true);

        if ($this->selectedOwner) {
            $subscribersQuery->where('pop_id', $this->selectedOwner);
        }

        if ($this->selectedRouter) {
            $subscribersQuery->where('router_id', $this->selectedRouter);
        }

        if ($this->filterExpired) {
            $subscribersQuery->where(fn ($q) => $q->where('status', 'expired')->orWhere('expiry_date', '<', now()));
        } elseif ($this->filterLocked) {
            $subscribersQuery->where('is_locked', true);
        } elseif ($this->filterDisabled) {
            $subscribersQuery->where('status', 'disabled');
        }

        if (! empty($this->search)) {
            $term = '%'.$this->search.'%';
            $subscribersQuery->where(function ($q) use ($term) {
                $q->whereLike('pppoe_username', $term)
                    ->orWhereLike('name', $term)
                    ->orWhereLike('static_ip', $term)
                    ->orWhereLike('mac_address', $term)
                    ->orWhereLike('address', $term);
            });
        }

        $subscribers = $subscribersQuery->limit(500)->get();

        $rows = [];
        foreach ($subscribers as $index => $sub) {
            $rows[] = [
                'sl' => $index + 1,
                'id' => $sub->id,
                'username' => $sub->pppoe_username,
                'name' => $sub->name,
                'is_locked' => $sub->is_locked,
                'is_expired' => $sub->isExpired(),
                'status' => $sub->status,
                'login_time' => $sub->last_seen_online ? $sub->last_seen_online->format('Y-m-d H:i:s') : ($sub->updated_at ? $sub->updated_at->format('Y-m-d H:i:s') : 'N/A'),
                'uptime' => $sub->uptime ?: 'Active',
                'rate' => ($sub->package?->upload_speed ?? '5M').' / '.($sub->package?->download_speed ?? '15M'),
                'ip' => $sub->static_ip ?: 'Dynamic / Pool',
                'pool' => 'PPPoE-Pool-'.($sub->pop?->code ?? 'Main'),
                'port' => '<pppoe-'.$sub->pppoe_username.'>',
                'address' => $sub->address ?: 'N/A',
                'mac' => $sub->mac_address ?: 'Dynamic MAC',
                'device' => $sub->onu ? "{$sub->onu->pon_port}:{$sub->onu->onu_id}" : 'ONU-Client',
                'router_id' => $sub->router_id,
                'router_name' => $sub->router?->name ?? 'SIGNAL-ICON-Access',
            ];
        }

        return [
            'hidePool' => $user?->operatorZone()?->getSetting('hide_pool') === 'YES',
            'owners' => $owners,
            'routers' => $routers,
            'rows' => $rows,
            'currentTime' => now()->format('d-m-Y H:i:s'),
            'totalCount' => count($rows),
        ];
    }
}
