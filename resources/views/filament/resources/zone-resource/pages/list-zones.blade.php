<x-filament-panels::page
    @class([
        'fi-resource-list-records-page',
        'fi-resource-' . str_replace('/', '-', $this->getResource()::getSlug()),
    ])
>
    <!-- Include Font Awesome & Bootstrap-compatible Table Styles -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        .maxim-table {
            width: 100%;
            border-collapse: collapse;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: var(--panel-text-body);
            color: #212529;
        }
        .maxim-table th, .maxim-table td {
            border: 1px solid #dee2e6;
            padding: 6px 8px;
            vertical-align: middle;
        }
        .maxim-table tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 0, 0, .02);
        }
        .maxim-table tbody tr:hover {
            background-color: rgba(0, 123, 255, .04);
        }
        .maxim-thead-info {
            background-color: #17a2b8 !important;
            color: #ffffff !important;
            font-weight: 700;
            text-align: center;
        }
        .maxim-thead-info th {
            color: #ffffff !important;
            border-color: #138496;
            padding: 8px 6px;
            white-space: nowrap;
        }
        .maxim-table.reseller-rate-table thead th {
            background-color: #f6d47e !important;
            color: #383021 !important;
        }
        .maxim-table.reseller-available-table thead th {
            background-color: #dedede !important;
            color: #333 !important;
        }
        .dark .maxim-table:is(.reseller-rate-table, .reseller-available-table) tbody {
            color: #f4f4f5;
        }
        .btn-maxim-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: none;
            border: none;
            cursor: pointer;
            padding: 2px;
            transition: transform 0.1s ease-in-out, opacity 0.1s;
        }
        .btn-maxim-action:hover {
            transform: scale(1.15);
            opacity: 0.85;
        }
        .fa-2x-cpm {
            font-size: 1.5em !important;
        }
        .btn-maxim-info {
            background-color: #17a2b8 !important;
            color: #ffffff !important;
            border: 1px solid #138496 !important;
            border-radius: 4px;
            padding: 5px 10px;
            font-size: var(--panel-text-caption);
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }
        .btn-maxim-info:hover {
            background-color: #138496 !important;
            color: #ffffff !important;
        }
        .btn-maxim-success {
            background-color: #28a745 !important;
            color: #ffffff !important;
            border: 1px solid #218838 !important;
            border-radius: 4px;
            padding: 5px 10px;
            font-size: var(--panel-text-caption);
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }
        .btn-maxim-success:hover {
            background-color: #218838 !important;
            color: #ffffff !important;
        }
        .text-cpm-info { color: #17a2b8 !important; }
        .text-cpm-primary { color: #007bff !important; }
        .text-cpm-success { color: #28a745 !important; }
        .text-cpm-danger { color: #dc3545 !important; }
        .bg-cpm-header { background-color: #17a2b8 !important; color: #ffffff !important; }
        .zone-permission-editor {
            color: #212529;
            font: 16px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
        }
        .zone-permission-heading {
            margin: 0 0 16px;
            font-size: 20px;
            font-weight: 600;
        }
        .zone-permission-groups {
            max-width: 800px;
            margin-inline: auto;
            overflow: hidden;
            border: 1px solid #ddd;
        }
        .zone-permission-group {
            display: flex;
            width: 100%;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            border-bottom: 1px solid #495057;
            background: #343a40;
            color: white;
            font-size: 15px;
            font-weight: 700;
            text-align: left;
            cursor: pointer;
        }
        .zone-permission-group:hover, .zone-permission-group[aria-expanded="true"] {
            background-color: #23272b;
        }
        .zone-permission-group-label {
            flex: 1;
        }
        .zone-permission-group[aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }
        .zone-permission-links {
            background: #f8f9fa;
        }
        .zone-permission-links label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px 10px 40px;
            border-bottom: 1px solid #e9ecef;
            color: #333;
            font-size: 14px;
            cursor: pointer;
        }
        .zone-permission-table {
            width: 100%;
            min-width: 30rem;
            border-collapse: collapse;
            text-align: left;
        }
        .zone-permission-table th, .zone-permission-table td {
            padding: 12px;
            border: 1px solid #dee2e6;
            font-weight: 400;
        }
        .zone-permission-table tbody tr:nth-child(odd) {
            background: rgb(0 0 0 / 5%);
        }
        .zone-permission-table tbody tr:hover {
            background: rgb(0 0 0 / 7.5%);
        }
        .dark .zone-permission-editor, .dark .zone-permission-links label {
            color: #e5e7eb;
        }
        .dark .zone-permission-links {
            background: #1f2937;
        }
        .dark .zone-permission-table th, .dark .zone-permission-table td,
        .dark .zone-permission-groups, .dark .zone-permission-links label {
            border-color: #4b5563;
        }
        .dark .zone-permission-table tbody tr:nth-child(odd) {
            background: rgb(255 255 255 / 5%);
        }
    </style>

    @if(in_array($activeModalType, ['menu', 'action'], true) && $this->activeZone)
        <div class="zone-permission-editor">
            <div class="mb-3 flex justify-end">
                <x-filament::button type="button" color="gray" wire:click="closeModal">List ZONE</x-filament::button>
            </div>

            @if($activeModalType === 'menu')
                @include('filament.resources.zone-resource.components.menu-permissions-modal', ['zone' => $this->activeZone])
            @else
                @include('filament.resources.zone-resource.components.action-permissions-modal', ['zone' => $this->activeZone])
            @endif
        </div>
    @else

    @php
        $zones = $this->zones;
        $exportFilters = ['status' => $statusFilter, 'search' => trim($search)];
        $canManageZones = \App\Filament\Resources\ZoneResource::canCreate();
    @endphp

    <div class="flex flex-col gap-y-3 font-sans text-xs">
        <h1 class="text-lg font-semibold">List ZONE</h1>

        <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-3">

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($canManageZones)
                        <button
                            type="button"
                            wire:click="$toggle('showSendSms')"
                            class="btn-maxim-info cursor-pointer"
                            aria-controls="zone-sms-tools"
                            aria-expanded="{{ $showSendSms ? 'true' : 'false' }}"
                        >
                            <i class="fa fa-sms"></i> Send SMS
                            @if(count($selectedZoneIds) > 0)
                                <span class="bg-white text-cyan-800 text-[10px] font-extrabold px-1.5 py-0.2 rounded-full">
                                    {{ count($selectedZoneIds) }}
                                </span>
                            @endif
                        </button>

                        <button
                            type="button"
                            wire:click="openModal(0, 'chequeReport')"
                            class="btn-maxim-action p-1"
                            style="color: #17a2b8;"
                            title="Cheque Report"
                            aria-label="Cheque Report"
                        >
                            <i class="fas fa-money-check-alt fa-2x"></i>
                        </button>

                        <button
                            type="button"
                            wire:click="openModal(0, 'settingsReport')"
                            class="btn-maxim-action p-1"
                            style="color: #495057;"
                            title="Settings Report"
                            aria-label="Settings Report"
                        >
                            <i class="fas fa-cog fa-2x"></i>
                        </button>
                    @endif

                    <a
                        href="{{ route('zones.export-csv') }}"
                        target="_blank"
                        class="btn-maxim-action p-1"
                        style="color: #17a2b8;"
                        title="Download List (CSV)"
                        aria-label="Download complete Zone list (CSV)"
                    >
                        <i class="fas fa-download fa-2x"></i>
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label for="zone-status-filter" class="text-xs font-semibold text-gray-700 dark:text-gray-300">Status</label>
                    <select
                        id="zone-status-filter"
                        wire:model.live="statusFilter"
                        class="text-xs rounded border border-gray-300 dark:border-gray-700 dark:bg-gray-800 py-1 px-2.5 font-bold text-gray-800 dark:text-gray-200"
                    >
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="all">All</option>
                    </select>
                </div>

            </div>

            @if($canManageZones && $showSendSms)
                <div id="zone-sms-tools" class="mt-3 space-y-2.5 rounded border-t border-gray-200 bg-gray-50 p-3 dark:border-gray-800 dark:bg-gray-800/60">
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 font-bold text-gray-800 dark:text-gray-200 cursor-pointer">
                            <input
                                type="checkbox"
                                wire:click="toggleAllSelection($event.target.checked)"
                                @checked(count($selectedZoneIds) > 0 && count($selectedZoneIds) === $zones->count())
                                class="rounded text-cyan-600"
                            />
                            <span>Select ALL Visible Zones ({{ count($selectedZoneIds) }} Selected)</span>
                        </label>

                        <div class="flex items-center gap-3">
                            {{ $this->getAction('sendSms') }}
                            <button type="button" wire:click="$set('showSendSms', false)" aria-label="Close SMS tools" class="text-sm text-gray-400 hover:text-gray-600">
                                <i class="fa fa-times" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-12 gap-2 items-center">
                        <label class="col-span-12 sm:col-span-2 font-bold text-gray-700 dark:text-gray-300">Message :</label>
                        <div class="col-span-12 sm:col-span-7">
                            <textarea
                                wire:model="smsMessage"
                                rows="2"
                                maxlength="1000"
                                placeholder="Write message to zone operators..."
                                class="w-full text-xs rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-900 p-2 font-sans"
                            ></textarea>
                        </div>
                        <div class="col-span-12 sm:col-span-3 text-[11px] text-gray-600 dark:text-gray-400 space-y-1">
                            <div class="font-bold">Keywords:</div>
                            <div class="flex flex-wrap gap-1">
                                <span class="bg-gray-200 dark:bg-gray-700 px-1 py-0.5 rounded cursor-pointer hover:bg-cyan-200" title="Click to insert" onclick="navigator.clipboard.writeText('#USERNAME#')">#USERNAME#</span>
                                <span class="bg-gray-200 dark:bg-gray-700 px-1 py-0.5 rounded cursor-pointer hover:bg-cyan-200" title="Click to insert" onclick="navigator.clipboard.writeText('#DUE_DATE#')">#DUE_DATE#</span>
                                <span class="bg-gray-200 dark:bg-gray-700 px-1 py-0.5 rounded cursor-pointer hover:bg-cyan-200" title="Click to insert" onclick="navigator.clipboard.writeText('#DUE#')">#DUE#</span>
                                <span class="bg-gray-200 dark:bg-gray-700 px-1 py-0.5 rounded cursor-pointer hover:bg-cyan-200" title="Click to insert" onclick="navigator.clipboard.writeText('#BALANCE#')">#BALANCE#</span>
                                <span class="bg-gray-200 dark:bg-gray-700 px-1 py-0.5 rounded cursor-pointer hover:bg-cyan-200" title="Click to insert" onclick="navigator.clipboard.writeText('#CUSTOMER_ID#')">#CUSTOMER_ID#</span>
                            </div>
                            <button
                                type="button"
                                wire:click="sendBulkSms"
                                class="mt-1 px-4 py-1 text-xs font-bold text-white bg-green-600 hover:bg-green-700 rounded shadow-xs transition"
                            >
                                Submit SMS
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-1">
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('zones.export-xlsx', $exportFilters) }}"
                    class="px-2.5 py-1 text-[11px] font-semibold text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded hover:bg-gray-50 shadow-2xs"
                >
                    Excel
                </a>
                <a
                    href="{{ route('zones.export-csv', $exportFilters) }}"
                    class="px-2.5 py-1 text-[11px] font-semibold text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded hover:bg-gray-50 shadow-2xs"
                >
                    CSV
                </a>
                <label class="flex items-center gap-1 text-gray-600 dark:text-gray-400">
                    Show
                    <select wire:model.live="perPage" class="rounded border border-gray-300 px-2 py-0.5 text-xs dark:border-gray-700 dark:bg-gray-800">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>
            </div>

            <label class="flex items-center gap-2 text-gray-700 dark:text-gray-300">
                Search
                <input type="search" wire:model.live.debounce.300ms="search" maxlength="255"
                    class="w-44 rounded border border-gray-300 px-2.5 py-1 text-xs dark:border-gray-700 dark:bg-gray-800 md:w-56" />
            </label>
        </div>

        <!-- The 14-Column maXim SDT / Zone Table (CPM Replica) -->
        <div class="overflow-x-auto bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded shadow-xs">
            <table class="maxim-table">
                <thead class="maxim-thead-info">
                    <tr>
                        <th wire:click="sortBy('name')" class="cursor-pointer">
                            Name @if($sortColumn === 'name') <i class="fa fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i> @endif
                        </th>
                        <th>Contact Info</th>
                        <th wire:click="sortBy('balance')" class="cursor-pointer">
                            Balance @if($sortColumn === 'balance') <i class="fa fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i> @endif
                        </th>
                        <th>OD</th>
                        <th wire:click="sortBy('created_at')" class="cursor-pointer">
                            Creation Date @if($sortColumn === 'created_at') <i class="fa fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i> @endif
                        </th>
                        <th style="width: 45px;"></th>
                        <th>Acc Manager/Parent</th>
                        <th>Address</th>
                        <th>Billing_Date</th>
                        <th>Status</th>
                        <th>Bill Cy Change</th>
                        <th>Links</th>
                        <th>Permission</th>
                        <th>Copy From</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($zones as $zone)
                        <tr>
                            <!-- 1. Name Column -->
                            <td class="whitespace-nowrap">
                                <i class="fa fa-users text-gray-600 mr-1"></i>
                                <strong>{{ $zone->name }}</strong>
                                <br>
                                <span class="text-gray-600 dark:text-gray-400 font-mono text-[11px]">{{ $zone->login_username }}</span>
                                <br>
                                <span class="font-mono">{{ $zone->sdt_id ?: $zone->id }}</span>
                                <input
                                    type="checkbox"
                                    wire:model.live="selectedZoneIds"
                                    value="{{ (string) $zone->id }}"
                                    class="ml-1 rounded text-cyan-600 cursor-pointer"
                                />
                            </td>

                            <!-- 2. Contact Info Column -->
                            <td>
                                <div class="font-medium">
                                    {{ $zone->contact_name ?: $zone->name }}
                                    <button
                                        type="button"
                                        wire:click="openModal({{ $zone->id }}, 'details')"
                                        class="btn-maxim-action text-blue-600 inline ml-1"
                                        title="Details Profile"
                                    >
                                        <i class="fa fa-search-plus text-blue-600 text-xs"></i>
                                    </button>
                                </div>
                                <div class="text-[11px] text-gray-600 dark:text-gray-400 leading-tight">
                                    Cell: {{ $zone->phone ?: '' }}<br>
                                    Email: {{ $zone->email ?: '' }}<br>
                                    Ph: {{ $zone->mobile_2 ?: $zone->phone }}<br>
                                    Ref/Keyword:
                                </div>
                            </td>

                            <!-- 3. Balance Column -->
                            <td class="text-center whitespace-nowrap">
                                <b class="text-sm {{ (float)$zone->balance < 0 ? 'text-red-600' : ((float)$zone->balance > 0 ? 'text-green-600' : 'text-gray-800 dark:text-gray-200') }}">
                                    {{ number_format((float)$zone->balance, 2) }}
                                </b>
                                <br>
                                <div class="inline-flex items-center gap-1.5 mt-1">
                                    @if(Auth::user()->hasActionPermission('view_zone_payment_report'))
                                        <button
                                            type="button"
                                            wire:click="openModal({{ $zone->id }}, 'payrep')"
                                            class="btn-maxim-action text-blue-700 dark:text-blue-400"
                                            title="Payment Report"
                                        >
                                            <i class="fa fa-list-alt fa-2x-cpm"></i>
                                        </button>
                                    @endif
                                    @if(\App\Filament\Resources\ZonePaymentResource::canCreate())
                                        <button
                                            type="button"
                                            wire:click="openModal({{ $zone->id }}, 'payment')"
                                            class="btn-maxim-action text-green-600 dark:text-green-400"
                                            title="Add Payment"
                                        >
                                            <i class="fa fa-money-bill-alt fa-2x-cpm"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>

                            <!-- 4. OD Column -->
                            <td class="text-center whitespace-nowrap">
                                <div class="text-[11px] font-bold text-gray-700 dark:text-gray-300">
                                    {{ number_format((float)$zone->overdraft_limit, 2) }}
                                </div>
                                <div class="inline-flex items-center gap-1.5 mt-1">
                                    <button
                                        type="button"
                                        wire:click="openModal({{ $zone->id }}, 'od')"
                                        class="btn-maxim-action text-amber-600 dark:text-amber-400"
                                        title="ADD OD"
                                    >
                                        <i class="fas fa-hand-holding-usd fa-2x-cpm"></i>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="openModal({{ $zone->id }}, 'odrep')"
                                        class="btn-maxim-action text-blue-600 dark:text-blue-400"
                                        title="OD Report"
                                    >
                                        <i class="fa fa-list-alt fa-2x-cpm"></i>
                                    </button>
                                </div>
                            </td>

                            <!-- 5. Creation Date Column -->
                            <td class="text-center whitespace-nowrap">
                                <div class="text-[11px] font-medium text-gray-700 dark:text-gray-300">
                                    {{ $zone->created_at ? $zone->created_at->format('Y-m-d') : 'N/A' }}
                                </div>
                                <div class="inline-flex items-center gap-1.5 mt-1">
                                    @if(Auth::user()->hasActionPermission('view_zone_package_rates'))
                                        <button
                                            type="button"
                                            wire:click="openModal({{ $zone->id }}, 'rates')"
                                            class="btn-maxim-action text-cyan-600 dark:text-cyan-400"
                                            title="Package & Rates"
                                        >
                                            <i class="fa fa-th-large fa-2x-cpm"></i>
                                        </button>
                                    @endif
                                    @if(Auth::user()->hasActionPermission('allow_zone_billing_cycle'))
                                        <button
                                            type="button"
                                            wire:click="openModal({{ $zone->id }}, 'billCycle')"
                                            class="btn-maxim-action {{ $zone->allowsBillingCycleChanges() ? 'text-red-600' : 'text-gray-400' }}"
                                            title="Add Bill Cycle, Billing Cycle Change {{ $zone->allowsBillingCycleChanges() ? 'Allowed' : 'Disallowed' }}"
                                        >
                                            <i class="fa fa-calendar-alt fa-2x-cpm"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>

                            <!-- 6. Blank / Action 1 (Login, Settings, GPS) -->
                            <td class="text-center whitespace-nowrap">
                                @if(\App\Filament\Resources\ZoneResource::canManageSettings())
                                    <a
                                        href="{{ route('zone.login', $zone) }}"
                                        class="inline-block px-2 py-0.5 text-[11px] font-bold text-gray-800 bg-gray-100 hover:bg-gray-200 border border-gray-400 rounded shadow-2xs transition"
                                        title="Login to Zone Portal"
                                    >
                                        Login
                                    </a>
                                @endif
                                <br>
                                <button
                                    type="button"
                                    wire:click="openModal({{ $zone->id }}, 'settings')"
                                    class="btn-maxim-action text-gray-700 dark:text-gray-300 my-0.5"
                                    title="Reseller Settings"
                                >
                                    <i class="fa fa-cog fa-2x-cpm"></i>
                                </button>
                                <br>
                                <button
                                    type="button"
                                    wire:click="openModal({{ $zone->id }}, 'gps')"
                                    class="btn-maxim-action text-gray-500 hover:text-gray-800"
                                    title="Location (GPS)"
                                >
                                    <i class="fa fa-map-marker-alt"></i>
                                </button>
                            </td>

                            <!-- 7. Acc Manager/Parent Column -->
                            <td class="whitespace-nowrap">
                                <span class="font-semibold text-gray-900 dark:text-gray-100">
                                    {{ $zone->account_manager_name }}
                                </span>
                                <button
                                    type="button"
                                    wire:click="openModal({{ $zone->id }}, 'manager')"
                                    class="btn-maxim-info px-1.5 py-0.5 text-[10px] inline ml-1 cursor-pointer"
                                    title="Add Account Manager"
                                >
                                    <i class="fa fa-plus"></i>
                                </button>
                                <br>
                                <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                    {{ $zone->parent_name ?: 'Signal Icon' }}
                                </span>
                            </td>

                            <!-- 8. Address Column -->
                            <td class="text-xs">
                                <div>
                                    {{ $zone->address ?: 'N/A' }}
                                    @if($zone->thana), {{ $zone->thana }} @endif
                                    @if($zone->district), {{ $zone->district }} @endif
                                </div>
                                <div class="inline-flex items-center gap-2 mt-1">
                                    @if(\App\Filament\Resources\PopResource::canCreateForZone())
                                        <a
                                            href="{{ \App\Filament\Resources\PopResource::getUrl('zone', ['zone' => $zone]) }}"
                                            class="btn-maxim-action text-cyan-700 dark:text-cyan-400"
                                            title="Add POP"
                                        >
                                            <i class="fa fa-map-marker-alt" aria-hidden="true"></i>
                                            Add POP
                                        </a>
                                    @endif
                                    &nbsp;
                                    <button
                                        type="button"
                                        wire:click="openModal({{ $zone->id }}, 'createTicket')"
                                        class="btn-maxim-action text-blue-600"
                                        title="Create Ticket"
                                    >
                                        <i class="fa fa-ticket-alt"></i>
                                    </button>
                                    <span class="text-gray-300">|</span>
                                    <button
                                        type="button"
                                        wire:click="openModal({{ $zone->id }}, 'listTicket')"
                                        class="btn-maxim-action text-blue-600"
                                        title="List Ticket"
                                    >
                                        <i class="fa fa-indent"></i>
                                    </button>
                                </div>
                            </td>

                            <!-- 9. Billing_Date Column -->
                            <td class="text-center whitespace-nowrap font-mono text-[11px]">
                                {{ $zone->billing_date ? $zone->billing_date->format('Y-m-d') : 'N/A' }}
                            </td>

                            <!-- 10. Status Column -->
                            <td class="text-center whitespace-nowrap">
                                <b class="{{ $zone->status === 'active' ? 'text-green-600' : 'text-red-600' }}">
                                    {{ ucfirst($zone->status) }}
                                </b>
                                <br>
                                <button
                                    type="button"
                                    wire:click="openModal({{ $zone->id }}, 'lock')"
                                    class="px-2 py-0.5 text-[11px] font-medium rounded border mt-1 shadow-2xs transition cursor-pointer {{ $zone->status === 'active' ? 'border-red-300 text-red-600 hover:bg-red-50' : 'border-green-300 text-green-600 hover:bg-green-50' }}"
                                >
                                    {{ $zone->status === 'active' ? 'Make Inactive' : 'Make Active' }}
                                </button>
                            </td>

                            <!-- 11. Bill Cy Change Column -->
                            <td class="text-center whitespace-nowrap">
                                <span class="{{ $zone->billing_cycle_change_allowed ? 'text-green-700 font-semibold' : 'text-gray-500' }}">
                                    {{ $zone->billing_cycle_change_allowed ? 'Allowed' : 'Disallowed' }}
                                </span>
                            </td>

                            <!-- 12. Links Column (Menu Permissions, View Pass, Change Pass) -->
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if(Auth::user()?->isMainPop() || Auth::user()?->hasActionPermission('user_edit_links'))
                                        <button
                                            type="button"
                                            wire:click="openModal({{ $zone->id }}, 'menu')"
                                            class="btn-maxim-action text-gray-900 dark:text-gray-100"
                                            title="Allow/Remove Menu Links"
                                        >
                                            <i class="fa fa-plus-square fa-2x-cpm"></i>
                                        </button>
                                    @endif
                                    @if(Auth::user()->hasActionPermission('view_passwords'))
                                        <button
                                            type="button"
                                            wire:click="openModal({{ $zone->id }}, 'viewPass')"
                                            class="btn-maxim-action text-blue-600"
                                            title="View Password"
                                        >
                                            <i class="fa fa-eye fa-2x-cpm"></i>
                                        </button>
                                    @endif
                                    @if(Auth::user()->hasActionPermission('reset_zone_password'))
                                        <button
                                            type="button"
                                            wire:click="openModal({{ $zone->id }}, 'changePass')"
                                            class="btn-maxim-action text-gray-900 dark:text-gray-100"
                                            title="Password Change"
                                        >
                                            <i class="fa fa-key fa-2x-cpm"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>

                            <!-- 13. Permission Column (Action Permissions, Edit Info) -->
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if(Auth::user()?->isMainPop() || Auth::user()?->hasActionPermission('user_edit_action'))
                                        <button
                                            type="button"
                                            wire:click="openModal({{ $zone->id }}, 'action')"
                                            class="btn-maxim-action text-gray-900 dark:text-gray-100"
                                            title="Allow/Remove Action Permission"
                                        >
                                            <i class="fa fa-plus fa-2x-cpm"></i>
                                        </button>
                                    @endif
                                    @if(Auth::user()?->isMainPop())
                                        <a
                                            href="{{ \App\Filament\Resources\ZoneResource::getUrl('edit', ['record' => $zone]) }}"
                                            class="btn-maxim-action text-blue-600"
                                            title="Edit Info"
                                        >
                                            <i class="fa fa-edit fa-2x-cpm"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>

                            <!-- 14. Copy From Column -->
                            <td class="text-center whitespace-nowrap">
                                <button
                                    type="button"
                                    wire:click="openModal({{ $zone->id }}, 'copy')"
                                    class="btn-maxim-info px-2.5 py-1 text-xs transition cursor-pointer"
                                    title="Copy Settings From"
                                >
                                    <i class="fa fa-copy"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="p-6 text-center text-gray-500">
                                No SDT / Zone records found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-2" role="status">
            @if ($zones->hasPages())
                {{ $zones->links() }}
            @else
                Showing {{ $zones->firstItem() ?? 0 }} to {{ $zones->lastItem() ?? 0 }} of {{ $zones->total() }} entries
            @endif
        </div>

    </div>

    <!-- Active CPM Modal Overlay Layer -->
    @if($activeModalType && ($activeModalType === 'chequeReport' || $activeModalType === 'settingsReport' || $this->activeZone))
        @php
            $modalMaxWidthClass = match($activeModalType) {
                'changePass', 'viewPass', 'lock', 'manager', 'copy' => 'max-w-md',
                'billCycle', 'od', 'details', 'gps', 'createTicket', 'payment' => 'max-w-lg',
                'payrep', 'odrep', 'rates', 'listTicket' => 'max-w-4xl',
                'settings', 'chequeReport', 'settingsReport' => 'max-w-5xl',
                default => 'max-w-4xl',
            };
            $isLightHeaderModal = in_array($activeModalType, ['settings'], true);
        @endphp
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-2xs p-3 sm:p-6"
            wire:keydown.escape="closeModal"
        >
            <div class="flex min-h-full items-start sm:items-center justify-center">
                <div class="relative w-full {{ $modalMaxWidthClass }} bg-white dark:bg-gray-900 rounded-lg shadow-2xl border border-gray-300 dark:border-gray-700 overflow-hidden my-4 sm:my-6">
                    <!-- Modal Close Button -->
                    <button
                        type="button"
                        wire:click="closeModal"
                        class="modal-close-btn {{ $isLightHeaderModal ? 'is-dark' : '' }}"
                        style="position: absolute; top: 6px; right: 10px; z-index: 50;"
                        title="Close Modal (Esc)"
                    >
                        &times;
                    </button>

                    <!-- Modal Content Switcher -->
                    <div class="w-full">
                    @if($activeModalType === 'payment' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.add-payment-modal', [
                            'zone' => $this->activeZone,
                            'users' => $this->settlementOperators,
                            'systemBanks' => $this->settlementAccounts,
                        ])

                    @elseif($activeModalType === 'settings' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.reseller-settings-modal', ['zone' => $this->activeZone])

                    @elseif($activeModalType === 'od' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.change-od-modal', ['zone' => $this->activeZone])

                    @elseif($activeModalType === 'viewPass' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.view-password-modal', ['zone' => $this->activeZone])

                    @elseif($activeModalType === 'changePass' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.change-password-modal', ['zone' => $this->activeZone])

                    @elseif($activeModalType === 'lock' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.lock-modal', ['zone' => $this->activeZone])

                    @elseif($activeModalType === 'gps' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.gps-modal', ['zone' => $this->activeZone])

                    @elseif($activeModalType === 'manager' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.account-manager-modal', ['zone' => $this->activeZone])

                    @elseif($activeModalType === 'copy' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.copy-from-modal', ['zone' => $this->activeZone])

                    @elseif($activeModalType === 'billCycle' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.bill-cycle-modal', ['zone' => $this->activeZone])

                    @elseif($activeModalType === 'details' && $this->activeZone)
                        <!-- Zone Profile Details Modal (corpDetails) -->
                        <div class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden">
                            <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm flex justify-between items-center">
                                <span><i class="fa fa-info-circle mr-1.5"></i> Zone Profile Details</span>
                                <span class="text-xs opacity-85 mr-6">{{ $this->activeZone->name }}</span>
                            </div>
                            <table class="w-full border-collapse text-xs">
                                <tbody>
                                    <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                                        <td class="w-1/3 p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">CUSTOMER ID:</td>
                                        <td class="p-2.5 font-bold text-gray-900 dark:text-gray-100">{{ $this->activeZone->sdt_id ?: $this->activeZone->id }}</td>
                                    </tr>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">LOGIN ID:</td>
                                        <td class="p-2.5 font-bold text-blue-700 dark:text-blue-400">{{ $this->activeZone->login_username }}</td>
                                    </tr>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">CUSTOMER NAME:</td>
                                        <td class="p-2.5 font-semibold text-gray-900 dark:text-gray-100">{{ $this->activeZone->name }}</td>
                                    </tr>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">CONTACT NO:</td>
                                        <td class="p-2.5 text-gray-900 dark:text-gray-100">{{ $this->activeZone->phone }}</td>
                                    </tr>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">Creation Date:</td>
                                        <td class="p-2.5 text-gray-900 dark:text-gray-100">{{ $this->activeZone->created_at ? $this->activeZone->created_at->format('d/m/Y') : 'N/A' }}</td>
                                    </tr>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">Parent:</td>
                                        <td class="p-2.5 text-gray-900 dark:text-gray-100">{{ $this->activeZone->parent_name ?: 'Signal Icon' }}</td>
                                    </tr>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">Account Manager:</td>
                                        <td class="p-2.5 font-semibold text-cyan-700 dark:text-cyan-400">{{ $this->activeZone->account_manager_name ?: 'None' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">Site Address:</td>
                                        <td class="p-2.5 text-gray-900 dark:text-gray-100">{{ $this->activeZone->address }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <div class="p-3 text-right border-t border-gray-200 dark:border-gray-700">
                                <a
                                    href="{{ \App\Filament\Resources\ZoneResource::getUrl('view', ['record' => $this->activeZone]) }}"
                                    class="px-3 py-1 font-bold text-white bg-blue-600 hover:bg-blue-700 rounded text-xs inline-flex items-center gap-1"
                                >
                                    <i class="fa fa-external-link-alt"></i> Full Profile
                                </a>
                            </div>
                        </div>

                    @elseif($activeModalType === 'payrep' && $this->activeZone)
                        <!-- Payment History Report Modal (resellerpayrep) -->
                        <div class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden">
                            <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm flex justify-between items-center">
                                <span><i class="fa fa-list-alt mr-1.5"></i> SDT Payments &mdash; {{ $this->activeZone->name }}</span>
                                <span class="text-xs opacity-85 mr-6">Balance: ৳{{ number_format((float)$this->activeZone->balance, 2) }}</span>
                            </div>
                            <div class="p-3 max-h-[60vh] overflow-y-auto">
                                @if (\App\Filament\Resources\ZonePaymentResource::canViewAny())
                                    <div class="mb-3 text-right">
                                        <x-filament::button tag="a" color="gray" size="xs" :href="\App\Filament\Resources\ZonePaymentResource::getUrl(parameters: ['tableFilters' => ['report' => ['zone_id' => $this->activeZone->id]]])">
                                            Open Payment Report
                                        </x-filament::button>
                                    </div>
                                @endif
                                <table class="maxim-table">
                                    <thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold">
                                        <tr>
                                            <th>Pay Date</th>
                                            <th>Paid Amount</th>
                                            <th>Pay Type</th>
                                            <th>Bank</th>
                                            <th>Receipt #</th>
                                            <th>Received By</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($this->activeZone->payments()->latest('payment_date')->take(20)->get() as $p)
                                            <tr>
                                                <td class="whitespace-nowrap">{{ $p->payment_date ? $p->payment_date->format('d M Y, h:i A') : 'N/A' }}</td>
                                                <td class="font-bold text-green-600 whitespace-nowrap">৳{{ number_format((float)$p->amount, 2) }}</td>
                                                <td><span class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 font-medium">{{ $p->payment_method }}</span></td>
                                                <td>{{ $p->bank_name ?: ($p->cheque_bank ?: '-') }}</td>
                                                <td>{{ $p->receipt_number ?: '-' }}</td>
                                                <td><span class="font-semibold text-cyan-700 dark:text-cyan-400">{{ $p->received_by ?: $p->entry_by }}</span></td>
                                                <td>{{ $p->remarks ?: '-' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="p-4 text-center text-gray-500">No payment records found for this zone.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    @elseif($activeModalType === 'odrep' && $this->activeZone)
                        <!-- OD History Report Modal (list_histry) -->
                        <div class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden">
                            <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm flex justify-between items-center">
                                <span><i class="fa fa-history mr-1.5"></i> OD History &mdash; {{ $this->activeZone->name }}</span>
                                <span class="text-xs opacity-85 mr-6">Current OD: ৳{{ number_format((float)$this->activeZone->overdraft_limit, 2) }}</span>
                            </div>
                            <div class="p-3 max-h-[60vh] overflow-y-auto">
                                <form wire:submit="applyOdHistoryDates" class="mb-3 flex flex-wrap items-end justify-center gap-2 bg-gray-100 p-2 dark:bg-gray-800">
                                    <label class="grid gap-1">From <input type="date" wire:model="odHistoryFrom" class="rounded border-gray-300 text-xs dark:bg-gray-900"></label>
                                    <label class="grid gap-1">Through <input type="date" wire:model="odHistoryThrough" class="rounded border-gray-300 text-xs dark:bg-gray-900"></label>
                                    <x-filament::button type="submit" color="gray" size="xs">Go</x-filament::button>
                                    @error('odHistoryFrom') <span class="w-full text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
                                    @error('odHistoryThrough') <span class="w-full text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
                                </form>
                                @php
                                    $history = $this->overdraftHistory;
                                @endphp
                                <table class="maxim-table">
                                    <thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold">
                                        <tr>
                                            <th>OD Date</th>
                                            <th>Old OD</th>
                                            <th>New OD</th>
                                            <th>Done By</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($history as $h)
                                            <tr>
                                                <td class="whitespace-nowrap">{{ $h->created_at->format('d M Y, h:i A') }}</td>
                                                <td class="whitespace-nowrap font-medium text-gray-600">৳{{ number_format((float)$h->old_od, 2) }}</td>
                                                <td class="whitespace-nowrap font-bold text-amber-600">৳{{ number_format((float)$h->new_od, 2) }}</td>
                                                <td>{{ $h->done_by }}</td>
                                                <td>{{ $h->remarks ?: '-' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="p-4 text-center text-gray-500">No OD history records found for this zone.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                                <div class="mt-3">{{ $history->links() }}</div>
                            </div>
                        </div>

                    @elseif($activeModalType === 'rates' && $this->activeZone)
                        @include('filament.resources.zone-resource.components.package-rates-modal', [
                            'zone' => $this->activeZone,
                            'canManage' => \App\Filament\Resources\ZoneResource::canCreate(),
                        ])

                    @elseif($activeModalType === 'createTicket' && $this->activeZone)
                        <!-- Create Ticket Modal (create_ticket) -->
                        <div class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden">
                            <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm flex justify-between items-center">
                                <span><i class="fa fa-ticket-alt mr-1.5"></i> Create Trouble Ticket</span>
                                <span class="text-xs opacity-85 mr-6">{{ $this->activeZone->name }}</span>
                            </div>
                            <div class="p-4 space-y-3">
                                <div>
                                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Assigned Zone:</label>
                                    <div class="p-2 bg-gray-50 dark:bg-gray-800 rounded font-semibold text-gray-800 dark:text-gray-200">
                                        {{ $this->activeZone->name }} ({{ $this->activeZone->login_username }})
                                    </div>
                                </div>
                                <div class="text-center py-3">
                                    <a
                                        href="{{ route('filament.zone.resources.tickets.create') }}"
                                        class="px-4 py-2 font-bold text-white bg-blue-600 hover:bg-blue-700 rounded text-xs inline-flex items-center gap-1.5 shadow"
                                    >
                                        <i class="fa fa-plus"></i> Open Ticket Creation Form
                                    </a>
                                </div>
                            </div>
                        </div>

                    @elseif($activeModalType === 'listTicket' && $this->activeZone)
                        <!-- List Tickets Modal (listTicketUser) -->
                        <div class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden">
                            <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm flex justify-between items-center">
                                <span><i class="fa fa-indent mr-1.5"></i> Tickets for {{ $this->activeZone->name }}</span>
                                <span class="text-xs opacity-85 mr-6">{{ $this->activeZone->login_username }}</span>
                            </div>
                            <div class="p-4 text-center space-y-3">
                                <p class="text-gray-600 dark:text-gray-400">View and manage support tickets logged by or assigned to this zone operator.</p>
                                <a
                                    href="{{ route('filament.zone.resources.tickets.index') }}"
                                    class="px-4 py-2 font-bold text-white bg-blue-600 hover:bg-blue-700 rounded text-xs inline-flex items-center gap-1.5 shadow"
                                >
                                    <i class="fa fa-external-link-alt"></i> Go to Tickets Dashboard
                                </a>
                            </div>
                        </div>

                    @elseif($activeModalType === 'chequeReport')
                        <!-- Top Action: Cheque Report Modal (corpCheqReport) -->
                        <div class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden">
                            <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm flex justify-between items-center">
                                <span><i class="fas fa-money-check-alt mr-1.5"></i> Reseller Cheque Records</span>
                                <a href="{{ route('filament.zone.resources.cheque-records.index') }}" class="text-xs underline text-white mr-6">Full Page</a>
                            </div>
                            <div class="p-3 max-h-[65vh] overflow-y-auto">
                                <table class="maxim-table">
                                    <thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold">
                                        <tr>
                                            <th>Zone / Customer</th>
                                            <th>Amount</th>
                                            <th>Cheque No</th>
                                            <th>Bank Name</th>
                                            <th>Cheque Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse(\App\Models\ZonePayment::where('payment_method', 'Cheque')->latest('payment_date')->take(25)->get() as $cp)
                                            <tr>
                                                <td class="font-semibold">{{ $cp->zone?->name ?? 'Zone #' . $cp->zone_id }}</td>
                                                <td class="font-bold text-green-600">৳{{ number_format((float)$cp->amount, 2) }}</td>
                                                <td>{{ $cp->cheque_number ?: '-' }}</td>
                                                <td>{{ $cp->cheque_bank ?: '-' }}</td>
                                                <td>{{ $cp->cheque_date ? $cp->cheque_date->format('d/m/Y') : '-' }}</td>
                                                <td><span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">Pending Cleared</span></td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="p-4 text-center text-gray-500">No cheque records found in SDT / Zone payments.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    @elseif($activeModalType === 'settingsReport')
                        <!-- Top Action: Settings Report Modal (ressetrep) -->
                        <div class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden">
                            <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm flex justify-between items-center">
                                <span><i class="fas fa-cog mr-1.5"></i> Reseller Policy Settings Summary (ressetrep)</span>
                                <span class="text-xs opacity-85 mr-6">All Active & Inactive Zones</span>
                            </div>
                            <div class="p-3 max-h-[70vh] overflow-x-auto overflow-y-auto">
                                <table class="maxim-table whitespace-nowrap text-[11px]">
                                    <thead class="bg-gray-200 dark:bg-gray-800 font-bold text-gray-800 dark:text-gray-200">
                                        <tr>
                                            <th>FIRST NAME</th>
                                            <th>DEFAULT GRACE DAYS</th>
                                            <th>CID START</th>
                                            <th>MAX PAK CHANGE</th>
                                            <th>PAK DOWNGRADE</th>
                                            <th>CUST/MobileNo</th>
                                            <th>NO CASH</th>
                                            <th>BKASH</th>
                                            <th>BKASH NO</th>
                                            <th>ROCKET</th>
                                            <th>ROCKET NO</th>
                                            <th>PORICHOY API</th>
                                            <th>CORP MENU</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach(\App\Models\Zone::orderBy('name')->take(50)->get() as $z)
                                            @php $s = $z->reseller_settings ?? []; @endphp
                                            <tr>
                                                <td class="font-bold text-cyan-700 dark:text-cyan-400">{{ $z->name }}</td>
                                                <td>{{ $s['default_grace_days'] ?? 0 }}</td>
                                                <td>{{ $s['customer_id_start_from'] ?? '-' }}</td>
                                                <td>{{ $s['max_package_change'] ?? 'Unlimited' }}</td>
                                                <td>{{ $s['package_downgrade'] ?? 'YES' }}</td>
                                                <td>{{ $s['max_cust_per_mobile'] ?? 'Unlimited' }}</td>
                                                <td>{{ $s['cash_receive_disabled'] ?? 'NO' }}</td>
                                                <td>{{ $s['bkash_type'] ?? 'NO' }}</td>
                                                <td>{{ $s['bkash_number'] ?? '-' }}</td>
                                                <td>{{ $s['rocket_type'] ?? 'NO' }}</td>
                                                <td>{{ $s['rocket_number'] ?? '-' }}</td>
                                                <td>{{ $s['porichoy_api'] ?? 'NO' }}</td>
                                                <td>{{ $s['corporate_menu'] ?? 'YES' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif
    @endif

    <x-filament-actions::modals />

    <!-- The custom list renders the rows while Filament provides resource table actions. -->
    <div class="hidden" style="display: none;">
        {{ $this->table }}
    </div>

</x-filament-panels::page>
