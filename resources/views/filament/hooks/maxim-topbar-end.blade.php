@php
    use App\Filament\Pages\CreateTicketPage;
    use App\Filament\Pages\Dashboard;
    use App\Filament\Pages\OnlineUsersPage;
    use App\Filament\Pages\OltPortsPage;
    use App\Filament\Resources\CorporateCustomerResource;
    use App\Filament\Resources\PaymentResource;
    use App\Filament\Resources\RouterResource;
    use App\Filament\Resources\SmsLogResource;
    use App\Filament\Resources\SubscriberResource;
    use App\Filament\Resources\TicketResource;
    use App\Filament\Resources\UserActivityLogResource;
    use App\Support\StaffMenuAccess;

    $shortcuts = [
        ['Dashboard', 'fas fa-tachometer-alt', Dashboard::shouldRegisterNavigation(), fn () => Dashboard::getUrl(), true],
        ['OLT Ports', 'fas fa-network-wired', OltPortsPage::canAccess(), fn () => OltPortsPage::getUrl(), false],
        ['List Customers', 'fas fa-th-list', SubscriberResource::canViewAny(), fn () => SubscriberResource::getUrl(), true],
        ['Open Tickets', 'fas fa-list-ul', TicketResource::canViewAny(), fn () => TicketResource::getUrl(parameters: ['tableFilters' => ['status' => ['value' => 'open']]]), false],
        ['SMS Logs & Messaging', 'fas fa-comment-dots', SmsLogResource::canViewAny(), fn () => SmsLogResource::getUrl(), false],
        ['Routers / NAS', 'fas fa-server', RouterResource::canViewAny(), fn () => RouterResource::getUrl(), false],
        ['Create Ticket', 'far fa-plus-square', CreateTicketPage::canAccess(), fn () => CreateTicketPage::getUrl(), false],
        ['Add Customer', 'fas fa-user-plus', SubscriberResource::canCreate(), fn () => SubscriberResource::getUrl('create'), false],
        ['Search Customer', 'fas fa-search', SubscriberResource::canViewAny(), null, false],
        ['User Activity Log', 'fas fa-info-circle', UserActivityLogResource::canViewAny(), fn () => UserActivityLogResource::getUrl(), false],
        ['Online Customers', 'far fa-lightbulb', OnlineUsersPage::canAccess(), fn () => OnlineUsersPage::getUrl(), false],
        ['Customer Payments', 'fas fa-money-check-alt', PaymentResource::canViewAny(), fn () => PaymentResource::getUrl(), false],
        ['List Corporate Customers', 'fas fa-user-tie', CorporateCustomerResource::canViewAny(), fn () => CorporateCustomerResource::getUrl(), false],
    ];
@endphp

<div role="group" aria-label="Quick actions" class="maxim-top-actions">
    @foreach ($shortcuts as [$label, $icon, $canAccess, $url, $highlight])
        @continue(! $canAccess)
        @php($href = $url ? $url() : null)
        @continue(auth()->user() && ! StaffMenuAccess::allows(auth()->user(), $href ?? SubscriberResource::getUrl()))
        @if ($href)
            <a href="{{ $href }}" @class(['maxim-top-action-link', 'highlight' => $highlight]) aria-label="{{ $label }}" title="{{ $label }}">
                <i class="{{ $icon }}" aria-hidden="true"></i>
            </a>
        @else
            <button type="button" class="maxim-top-action-link" aria-label="{{ $label }}" title="{{ $label }}"
                x-data
                x-on:click="$store.sidebar.open(); $nextTick(() => document.getElementById('signal-customer-search')?.focus())">
                <i class="{{ $icon }}" aria-hidden="true"></i>
            </button>
        @endif
    @endforeach

    @if (auth()->user()?->hasZoneMenuLinkPermission('logout'))
        <form action="{{ filament()->getLogoutUrl() }}" method="POST">
            @csrf
            <button type="submit" class="maxim-top-action-link" aria-label="Logout" title="Logout">
                <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
            </button>
        </form>
    @endif
</div>
