<?php

namespace App\Filament\Pages;

use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\UnauthorizedCustomer;
use App\Services\MikrotikService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UnauthorizedCustomersPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'UnAuthorized Customers';

    protected static ?string $title = 'Unauthorized Users in Mikrotik';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.unauthorized-customers-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('subscribers') || $user?->hasActionPermission('sync_mikrotik')) ?? false;
    }

    public ?int $selectedRouterId = null;

    public string $search = '';

    public string $startDate = '';

    public string $endDate = '';

    public int $perPage = 25;

    public bool $showDetailModal = false;

    public ?array $selectedDetailUser = null;

    public bool $showRegisterModal = false;

    public array $registerForm = [
        'unauth_id' => null,
        'username' => '',
        'password' => '',
        'name' => '',
        'phone' => '',
        'package_id' => null,
        'pop_id' => null,
        'router_id' => null,
        'price' => 0,
        'connection_type' => 'home_pppoe',
        'comment' => '',
    ];

    public static function getNavigationBadge(): ?string
    {
        $count = UnauthorizedCustomer::unauthorized()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function mount(): void
    {
        $this->startDate = now()->subDays(30)->format('Y-m-d');
        $this->endDate = now()->format('Y-m-d');

        $router = Router::where('is_active', true)->first();
        if ($router) {
            $this->selectedRouterId = $router->id;

            // If no records exist, auto-scan to detect initial secrets
            if (UnauthorizedCustomer::count() === 0) {
                app(MikrotikService::class)->scanUnauthorizedSecrets($router);
            }
        }
    }

    public function scanMikrotik(?int $routerId = null): void
    {
        $mikrotik = app(MikrotikService::class);
        $targetRouterId = $routerId ?: $this->selectedRouterId;

        if ($targetRouterId) {
            $router = Router::find($targetRouterId);
            if ($router) {
                $result = $mikrotik->scanUnauthorizedSecrets($router);
                if ($result['success']) {
                    Notification::make()
                        ->title('MikroTik Scanned')
                        ->body("Found {$result['count']} unauthorized customer(s) on {$router->name}.")
                        ->success()
                        ->send();
                } else {
                    Notification::make()
                        ->title('MikroTik Scan Status')
                        ->body($result['message'])
                        ->warning()
                        ->send();
                }
            }
        } else {
            // Scan all active routers
            $routers = Router::where('is_active', true)->get();
            $totalFound = 0;
            foreach ($routers as $r) {
                $res = $mikrotik->scanUnauthorizedSecrets($r);
                $totalFound += $res['count'];
            }

            Notification::make()
                ->title('All Routers Scanned')
                ->body("Total {$totalFound} unauthorized customer(s) detected across active routers.")
                ->info()
                ->send();
        }
    }

    public function checkUserInMikrotik(int $id): void
    {
        $record = UnauthorizedCustomer::with('router')->find($id);
        if (! $record) {
            return;
        }

        $this->selectedDetailUser = [
            'id' => $record->id,
            'username' => $record->username,
            'password' => $record->password ?: '(hidden)',
            'profile' => $record->profile ?: 'default',
            'remoteaddr' => $record->remote_address ?: $record->connected_ip ?: 'none',
            'disabled' => $record->is_disabled ? 'true' : 'false',
            'mac' => $record->caller_id ?: 'none',
            'last_logout' => $record->last_logout ?: ($record->last_seen_online ? $record->last_seen_online->format('Y-m-d H:i:s') : 'N/A'),
            'disconnect_reason' => $record->disconnect_reason ?: 'hung-up',
            'comment' => $record->comment ?: 'none',
            'rtr_name' => $record->router?->name ?? 'SIGNAL-ICON-Access',
            'rtr_ip' => $record->router?->ip_address ?? '10.248.0.112',
            'is_online' => $record->is_online,
            'uptime' => $record->uptime,
            'detected_on' => $record->detected_on ? $record->detected_on->format('Y-m-d H:i:s') : 'N/A',
        ];

        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedDetailUser = null;
    }

    public function openRegisterModal(int $id): void
    {
        $record = UnauthorizedCustomer::find($id);
        if (! $record) {
            return;
        }

        // Try to match package by profile name or default to first
        $package = Package::where('name', 'like', "%{$record->profile}%")
            ->orWhere('mikrotik_profile', $record->profile)
            ->first() ?? Package::first();

        $defaultPop = Pop::where('is_main', true)->first() ?? Pop::first();

        // Generate friendly default name from username
        $cleanName = ucwords(str_replace(['@', '.', '_', '-'], ' ', explode('@', $record->username)[0]));

        $this->registerForm = [
            'unauth_id' => $record->id,
            'username' => $record->username,
            'password' => $record->password ?: '123456',
            'name' => $cleanName,
            'phone' => '017'.rand(10000000, 99999999),
            'package_id' => $package?->id,
            'pop_id' => $defaultPop?->id,
            'router_id' => $record->router_id,
            'price' => $package?->price ?? 500.00,
            'connection_type' => 'home_pppoe',
            'comment' => $record->comment ?: 'Authorized from MikroTik secret',
        ];

        $this->showDetailModal = false;
        $this->showRegisterModal = true;
    }

    public function closeRegisterModal(): void
    {
        $this->showRegisterModal = false;
    }

    public function onPackageChanged(): void
    {
        if (! empty($this->registerForm['package_id'])) {
            $pkg = Package::find($this->registerForm['package_id']);
            if ($pkg) {
                $this->registerForm['price'] = $pkg->price;
            }
        }
    }

    public function saveSubscriber(): void
    {
        $this->validate([
            'registerForm.name' => 'required|string|max:100',
            'registerForm.phone' => 'required|string|max:20',
            'registerForm.username' => 'required|string|max:50|unique:subscribers,pppoe_username',
            'registerForm.password' => 'required|string|max:50',
            'registerForm.package_id' => 'required|exists:packages,id',
            'registerForm.pop_id' => 'required|exists:pops,id',
            'registerForm.router_id' => 'required|exists:routers,id',
        ]);

        $pkg = Package::find($this->registerForm['package_id']);
        $customerId = 'CUST-'.strtoupper(Str::random(6));

        $subscriber = Subscriber::create([
            'customer_id' => $customerId,
            'name' => $this->registerForm['name'],
            'phone' => $this->registerForm['phone'],
            'pppoe_username' => $this->registerForm['username'],
            'pppoe_password' => $this->registerForm['password'],
            'package_id' => $this->registerForm['package_id'],
            'pop_id' => $this->registerForm['pop_id'],
            'router_id' => $this->registerForm['router_id'],
            'monthly_bill' => $this->registerForm['price'] ?: ($pkg?->price ?? 0),
            'balance' => 0.00,
            'connection_type' => $this->registerForm['connection_type'] ?? 'home_pppoe',
            'status' => 'active',
            'expiry_date' => now()->addMonth(),
            'billing_cycle_day' => 1,
            'comment' => $this->registerForm['comment'] ?? null,
        ]);

        // Remove from unauthorized table
        if (! empty($this->registerForm['unauth_id'])) {
            UnauthorizedCustomer::where('id', $this->registerForm['unauth_id'])->delete();
        } else {
            UnauthorizedCustomer::where('username', $subscriber->pppoe_username)->delete();
        }

        $this->showRegisterModal = false;

        Notification::make()
            ->title('Customer Authorized & Registered!')
            ->body("Subscriber {$subscriber->name} ({$subscriber->pppoe_username}) has been created successfully.")
            ->success()
            ->send();
    }

    public function toggleDisabled(int $id): void
    {
        $record = UnauthorizedCustomer::find($id);
        if (! $record) {
            return;
        }

        $router = $record->router ?? Router::find($record->router_id);
        $newDisabled = ! $record->is_disabled;

        if ($router) {
            app(MikrotikService::class)->toggleSecret($router, $record->username, $newDisabled);
        }

        $record->update(['is_disabled' => $newDisabled]);

        $action = $newDisabled ? 'Disabled & Kicked' : 'Enabled';
        Notification::make()
            ->title("Secret {$action}")
            ->body("PPPoE secret {$record->username} was {$action} on MikroTik.")
            ->info()
            ->send();
    }

    public function kickSession(int $id): void
    {
        $record = UnauthorizedCustomer::find($id);
        if (! $record) {
            return;
        }

        $router = $record->router ?? Router::find($record->router_id);
        if ($router) {
            app(MikrotikService::class)->dropActiveSession($router, $record->username);
        }

        $record->update(['is_online' => false, 'uptime' => null]);

        Notification::make()
            ->title('Session Disconnected')
            ->body("Active session for {$record->username} was disconnected.")
            ->success()
            ->send();
    }

    public function deleteSecret(int $id): void
    {
        $record = UnauthorizedCustomer::find($id);
        if (! $record) {
            return;
        }

        $router = $record->router ?? Router::find($record->router_id);
        if ($router) {
            app(MikrotikService::class)->deleteSecret($router, $record->username);
        }

        $username = $record->username;
        $record->delete();

        Notification::make()
            ->title('Secret Deleted')
            ->body("Unauthorized secret {$username} was deleted from MikroTik.")
            ->danger()
            ->send();

        if ($this->showDetailModal) {
            $this->showDetailModal = false;
        }
    }

    public function resetFilter(): void
    {
        $this->startDate = now()->subDays(30)->format('Y-m-d');
        $this->endDate = now()->format('Y-m-d');
        $this->search = '';
    }

    public function exportCsv(): StreamedResponse
    {
        $records = $this->getFilteredQuery()->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="unauthorized_customers_'.now()->format('Ymd_His').'.csv"',
        ];

        return response()->stream(function () use ($records) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['NAS Name', 'NAS IP', 'Login ID', 'Password', 'Profile', 'Connected IP', 'Detected On', 'Last Seen Online', 'Disabled', 'Online']);

            foreach ($records as $r) {
                fputcsv($handle, [
                    $r->router?->name ?? 'SIGNAL-ICON-Access',
                    $r->router?->ip_address ?? '10.248.0.112',
                    $r->username,
                    $r->password ?: '',
                    $r->profile ?: '',
                    $r->connected_ip ?: '',
                    $r->detected_on ? $r->detected_on->format('Y-m-d H:i:s') : '',
                    $r->last_seen_online ? $r->last_seen_online->format('Y-m-d H:i:s') : '',
                    $r->is_disabled ? 'Yes' : 'No',
                    $r->is_online ? 'Yes' : 'No',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    protected function getFilteredQuery()
    {
        $query = UnauthorizedCustomer::with('router')->where('status', 'unauthorized');

        if ($this->selectedRouterId) {
            $query->where('router_id', $this->selectedRouterId);
        }

        if (! empty($this->startDate)) {
            $query->whereDate('detected_on', '>=', Carbon::parse($this->startDate)->startOfDay());
        }

        if (! empty($this->endDate)) {
            $query->whereDate('detected_on', '<=', Carbon::parse($this->endDate)->endOfDay());
        }

        if (! empty($this->search)) {
            $term = '%'.$this->search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('username', 'like', $term)
                    ->orWhere('connected_ip', 'like', $term)
                    ->orWhere('profile', 'like', $term)
                    ->orWhere('comment', 'like', $term);
            });
        }

        return $query;
    }

    public function getViewData(): array
    {
        $routers = Router::where('is_active', true)->get();

        // 1. Summary table: NAS Name vs Unauthorized Count
        $summaryData = [];
        $totalCount = 0;
        foreach ($routers as $r) {
            $count = UnauthorizedCustomer::where('router_id', $r->id)->where('status', 'unauthorized')->count();
            $summaryData[] = [
                'id' => $r->id,
                'name' => $r->name,
                'count' => $count,
            ];
            $totalCount += $count;
        }

        // 2. Detail records (paginated)
        $detailRecords = $this->getFilteredQuery()
            ->orderByRaw('is_online DESC, last_seen_online DESC')
            ->paginate($this->perPage);

        return [
            'routers' => $routers,
            'summaryData' => $summaryData,
            'totalCount' => $totalCount,
            'detailRecords' => $detailRecords,
            'packages' => Package::all(),
            'pops' => Pop::all(),
        ];
    }
}
