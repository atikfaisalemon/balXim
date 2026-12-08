@if (\App\Filament\Resources\SubscriberResource::canViewAny())
    <div class="maxim-sidebar-search-box">
        <form action="{{ \App\Filament\Resources\SubscriberResource::getUrl() }}" method="GET" class="maxim-search-form" role="search" aria-label="Customers">
            <input
                id="signal-customer-search"
                type="text"
                name="tableSearch"
                class="maxim-search-input"
                aria-label="Search customer by ID, username or IP"
                placeholder="Enter ID / Username / IP..."
                value="{{ request('tableSearch') }}"
                autocomplete="off"
            />
            <button type="submit" class="maxim-search-btn" aria-label="Search customers">
                <i class="fas fa-search" aria-hidden="true"></i>
            </button>
        </form>
    </div>
@endif
