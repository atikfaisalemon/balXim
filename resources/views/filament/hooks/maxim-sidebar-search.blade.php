@php($customerListUrl = \App\Filament\Resources\SubscriberResource::getUrl(panel: auth()->user()?->assignedPanelId() ?? 'admin'))

@if (\App\Filament\Resources\SubscriberResource::canViewAny() && \App\Support\StaffMenuAccess::allows(auth()->user(), $customerListUrl))
    <div class="maxim-sidebar-search-box">
        <form
            action="{{ $customerListUrl }}"
            method="GET"
            class="maxim-search-form"
            role="search"
            aria-label="Customers"
            x-data="{
                suggestionsUrl: @js(route('subscribers.search-suggestions', absolute: false)),
                open: false,
                suggestions: [],
                status: '',
                timer: null,
                requestId: 0,

                search(value) {
                    clearTimeout(this.timer);
                    const requestId = ++this.requestId;
                    const term = value.trim();
                    this.open = term !== '';
                    this.suggestions = [];
                    if (!this.open) return;

                    this.status = 'Loading suggestions…';
                    const url = new URL(this.suggestionsUrl, window.location.origin);
                    url.searchParams.set('search', term);

                    this.timer = setTimeout(async () => {
                        try {
                            const response = await fetch(url, { headers: { Accept: 'application/json' } });
                            if (!response.ok) throw new Error(`Customer search failed (${response.status})`);
                            const suggestions = await response.json();
                            if (requestId !== this.requestId) return;

                            this.suggestions = suggestions;
                            this.status = suggestions.length ? '' : 'No matching customers';
                        } catch (error) {
                            console.warn('Customer suggestions could not be loaded', error);
                            if (requestId === this.requestId) this.status = 'Suggestions unavailable';
                        }
                    }, 250);
                },
            }"
            x-on:click.outside="open = false"
            x-on:focusout="if (!$el.contains($event.relatedTarget)) open = false"
            x-on:keydown.escape.stop="if (open) { $refs.search.focus(); open = false }"
        >
            <input
                id="signal-customer-search"
                type="text"
                name="tableSearch"
                class="maxim-search-input"
                aria-label="Search customer by ID, username or IP"
                aria-controls="signal-customer-search-suggestions"
                placeholder="Enter ID / Username / IP..."
                value="{{ request()->string('tableSearch') }}"
                autocomplete="off"
                maxlength="120"
                x-ref="search"
                x-on:input="search($event.target.value)"
                x-on:focus="search($event.target.value)"
                x-on:keydown.down.prevent="if (open) $refs.suggestions.querySelector('a')?.focus(); else search($event.target.value)"
            />
            <button type="submit" class="maxim-search-btn" aria-label="Search customers">
                <i class="fas fa-search" aria-hidden="true"></i>
            </button>

            <div id="signal-customer-search-suggestions" class="maxim-search-suggestions" x-ref="suggestions" x-show="open" x-cloak>
                <div class="maxim-search-status" role="status" x-show="status" x-text="status"></div>
                <ul aria-label="Matching customers" x-show="suggestions.length">
                    <template x-for="suggestion in suggestions" :key="suggestion.url">
                        <li>
                            <a x-bind:href="suggestion.url">
                                <span class="block font-semibold" x-text="suggestion.username"></span>
                                <span x-text="suggestion.customerId"></span>
                            </a>
                        </li>
                    </template>
                </ul>
            </div>
        </form>
    </div>
@endif
