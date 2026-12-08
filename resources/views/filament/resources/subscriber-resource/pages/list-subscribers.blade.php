<x-filament-panels::page
    @class([
        'fi-resource-list-records-page',
        'fi-resource-' . str_replace('/', '-', $this->getResource()::getSlug()),
    ])
>
    @if ($this->viewMode === 'index')
        {{-- Index Mode: Only the POP Index Matrix is displayed (rendered via getHeaderWidgets). The customer list table is completely hidden. --}}
    @else
        {{-- Customer list for the selected POP and filters --}}
        <div class="customer-list flex flex-col font-sans text-xs">
        <script>
        window.exportCustomerListCsv = function() {
            const el = document.getElementById('customer_table');
            if (!el) return;
            let csv = [];
            for (let row of el.rows) {
                let rowData = [];
                for (let cell of row.cells) {
                    let text = cell.innerText;
                    const detailsToggle = cell.querySelector('[data-customer-details-toggle]');
                    if (detailsToggle && detailsToggle.getClientRects().length) {
                        text = text.replace(detailsToggle.innerText, '');
                    }
                    let cellText = text.trim().replace(/\n/g, ' ').replace(/"/g, '""');
                    rowData.push('"' + cellText + '"');
                }
                csv.push(rowData.join(','));
            }
            let csvContent = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv.join('\n'));
            let link = document.createElement('a');
            link.setAttribute('href', csvContent);
            link.setAttribute('download', 'maxim_customer_list.csv');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        };
        </script>

            @php
                ['stats' => $stats, 'customers' => $customers] = $this->getCustomerListData();
            @endphp

            <style>
                .customer-list {
                    gap: 0.75rem;
                }
                .customer-list-toolbar {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    justify-content: space-between;
                    gap: 0.5rem 1rem;
                }
                .customer-list-toolbar :is(.dt-buttons button, .customer-list-page-size, #customer-list-search) {
                    min-height: 1.875rem;
                }
                #customer_table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 0.875rem;
                    line-height: 1.375;
                    text-align: left;
                }
                #customer_table th {
                    padding: 0.4375rem 0.5rem !important;
                    white-space: nowrap;
                }
                #customer_table td {
                    padding: 0.3125rem 0.5rem;
                    border: 1px solid #dee2e6;
                    white-space: nowrap;
                    vertical-align: middle;
                }
                .customer-username {
                    display: inline-flex;
                    align-items: center;
                    flex-wrap: nowrap;
                    gap: 0.25rem;
                    vertical-align: middle;
                    white-space: nowrap;
                }
                .customer-username > * {
                    flex: none;
                }
                .customer-username > i {
                    inline-size: 1.125rem;
                    line-height: 1;
                    text-align: center;
                }
                .customer-name {
                    display: inline-flex;
                    align-items: baseline;
                    gap: 0.375rem;
                    max-inline-size: 100%;
                    white-space: normal;
                    overflow-wrap: anywhere;
                }
                .customer-name > a {
                    flex: none;
                }
                .customer-list-long-value {
                    overflow-wrap: anywhere;
                }
                @media screen and (min-width: 640px) {
                    #customer_table tbody > tr:has(> td[data-mobile-label]) {
                        height: 2rem;
                    }
                    #customer_table .customer-list-username-column {
                        min-width: 12rem;
                    }
                    #customer_table .customer-list-name-column {
                        min-width: 12rem;
                    }
                    #customer_table .customer-list-package-column {
                        min-width: 8.5rem;
                    }
                    .customer-name {
                        align-items: center;
                        max-inline-size: 15rem;
                        vertical-align: middle;
                    }
                    #customer_table td:has(> .customer-list-long-value) {
                        min-width: 10rem;
                    }
                    .customer-list-long-value {
                        display: block;
                        min-inline-size: 0;
                        max-inline-size: 16rem;
                        overflow: hidden;
                        text-overflow: ellipsis;
                        white-space: nowrap;
                    }
                    #customer_table [data-mobile-label="Remarks"] .customer-list-long-value {
                        inline-size: 9rem;
                    }
                }
                @media screen and (max-width: 639px) {
                    .customer-username {
                        max-inline-size: 100%;
                        overflow-x: auto;
                    }
                    #customer_table > tbody > tr {
                        padding: 0.75rem;
                    }
                }
                .customer-filter {
                    --filter-surface: #fff;
                    --filter-text: #1e293b;
                    --filter-muted: #475569;
                    --filter-border: #cbd5e1;
                    --filter-accent: #0f766e;
                    --filter-highlight: #ecfdf5;
                    border: 1px solid var(--filter-border);
                    border-radius: 0.625rem;
                    background: var(--filter-surface);
                    color: var(--filter-text);
                }
                .dark .customer-filter {
                    --filter-surface: #1e293b;
                    --filter-text: #f1f5f9;
                    --filter-muted: #cbd5e1;
                    --filter-border: #475569;
                    --filter-accent: #5eead4;
                    --filter-highlight: #134e4a;
                    color-scheme: dark;
                }
                .customer-filter-toolbar, .customer-filter-actions {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    gap: 0.625rem;
                    padding: 0.625rem 0.875rem;
                }
                .customer-filter-toolbar button, .customer-filter-actions button {
                    display: inline-flex;
                    align-items: center;
                    gap: 0.375rem;
                    border: 1px solid var(--filter-border);
                    border-radius: 0.375rem;
                    padding: 0.375rem 0.625rem;
                    font-weight: 600;
                }
                .customer-filter-toolbar button:hover, .customer-filter-actions button:hover {
                    border-color: var(--filter-accent);
                }
                .customer-filter-status {
                    border-radius: 0.25rem;
                    padding: 0.25rem 0.5rem;
                    background: var(--filter-highlight);
                    color: var(--filter-accent);
                    font-weight: 600;
                }
                .customer-filter-results {
                    margin-inline-start: auto;
                    color: var(--filter-muted);
                    font-variant-numeric: tabular-nums;
                }
                .customer-filter-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(min(100%, 9rem), 1fr));
                    gap: 0.625rem 0.75rem;
                }
                .customer-filter-form {
                    display: grid;
                    gap: 0.875rem;
                    border-top: 1px solid var(--filter-border);
                    padding: 0.875rem;
                }
                .customer-filter-form label {
                    display: block;
                    margin-bottom: 0.25rem;
                    color: var(--filter-muted);
                    font-weight: 600;
                }
                .customer-filter-form :is(select, input) {
                    width: 100%;
                    min-width: 0;
                    min-height: 2rem;
                    border: 1px solid var(--filter-border);
                    border-radius: 0.375rem;
                    background-color: var(--filter-surface);
                    color: var(--filter-text);
                    font-size: inherit;
                }
                .customer-filter :is(button, select, input):focus-visible {
                    outline: 2px solid var(--filter-accent);
                    outline-offset: 2px;
                }
                .customer-filter-actions {
                    justify-content: flex-end;
                    padding: 0;
                }
                .customer-filter-actions button[type="submit"] {
                    background: #0f766e;
                    border-color: #0f766e;
                    color: #fff;
                }
                .customer-filter-actions button:disabled {
                    opacity: 0.6;
                }
            </style>

            <div class="customer-filter">
                <div class="customer-filter-toolbar">
                    <button type="button" id="filter_button" wire:click="toggleFilterArea"
                        aria-expanded="{{ $showFilterArea ? 'true' : 'false' }}" aria-controls="filter_field">
                        <i class="fa fa-filter" aria-hidden="true"></i>
                        Filters
                    </button>

                    @if ($s_exp !== 'ND' && isset($this::CUSTOMER_STATUS_OPTIONS[$s_exp]))
                        <span class="customer-filter-status">{{ $this::CUSTOMER_STATUS_OPTIONS[$s_exp] }}</span>
                    @endif

                    <span class="customer-filter-results" role="status">
                        {{ number_format($customers->total()) }} {{ Str::plural('customer', $customers->total()) }}
                    </span>
                </div>

                <div id="filter_field" @if (! $showFilterArea) hidden @endif>
                    @if ($showFilterArea)
                        <form wire:submit="applyFilterSubmit" class="customer-filter-form">
                            <div class="customer-filter-grid">
                                <div>
                                    <label for="customer-filter-s_exp">Expiry/Status</label>
                                    <select id="customer-filter-s_exp" wire:model.change="s_exp">
                                        @foreach ($this::CUSTOMER_STATUS_OPTIONS as $value => $label)
                                            @continue(in_array($value, ['active_unlocked', 'recently_added'], true) && $s_exp !== $value)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="customer-filter-s_plan_id">Package</label>
                                    <select id="customer-filter-s_plan_id" wire:model="s_plan_id">
                                        <option value="">Select Package</option>
                                        @foreach($this->packagesList as $pkg)
                                            <option value="{{ $pkg->id }}">{{ $pkg->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="customer-filter-bill_cycle">Billing Cycle</label>
                                    <select id="customer-filter-bill_cycle" wire:model="bill_cycle">
                                        <option value="-1">ALL</option>
                                        @for($d = 1; $d <= 31; $d++)
                                            <option value="{{ $d }}">Day of {{ $d }}</option>
                                        @endfor
                                    </select>
                                </div>

                                <div>
                                    <label for="customer-filter-pop_id">POP</label>
                                    <select id="customer-filter-pop_id" wire:model="pop_id">
                                        <option value="">ALL POPs</option>
                                        @foreach($this->popsList as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="customer-filter-boxno">VLAN/Box</label>
                                    <select id="customer-filter-boxno" wire:model="boxno">
                                        <option value="">Select VLAN/Box</option>
                                        @foreach($this->boxesList as $bx)
                                            <option value="{{ $bx->id }}">{{ $bx->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="customer-filter-group_id">Group</label>
                                    <select id="customer-filter-group_id" wire:model="group_id">
                                        <option value="-1">ALL</option>
                                        <option value="-2">ALL PPPoE</option>
                                        <option value="-3">ALL Static</option>
                                        <option value="home_pppoe">Home (PPPoE)</option>
                                        <option value="office_pppoe">Office (PPPoE)</option>
                                        <option value="mess_pppoe">Mess (PPPoE)</option>
                                        <option value="static_ip">Home (Static IP)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="customer-filter-grid">
                                <div>
                                    <label for="customer-filter-area">Area</label>
                                    <select id="customer-filter-area" wire:model="area">
                                        <option value="">Select Area</option>
                                        @foreach($this->areasList as $ar)
                                            <option value="{{ $ar->name }}">{{ $ar->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                @unless ($this->newCustomers)
                                <div>
                                    <label for="customer-filter-date_filter">Date Filter</label>
                                    <select id="customer-filter-date_filter" wire:model="date_filter">
                                        <option value="exp_date">Exp Date</option>
                                        <option value="birthday">Birthday</option>
                                        <option value="create_date">Create Date</option>
                                        <option value="last_logout">Last Logout</option>
                                    </select>
                                </div>
                                @endunless

                                <div>
                                    <label for="customer-date-from">{{ $this->newCustomers ? 'Created from' : 'From' }}</label>
                                    <input id="customer-date-from" type="date" wire:model="from_date">
                                </div>

                                <div>
                                    <label for="customer-date-to">{{ $this->newCustomers ? 'Created to' : 'To' }}</label>
                                    <input id="customer-date-to" type="date" wire:model="to_date">
                                </div>

                                <div>
                                    <label for="customer-filter-reseller_id">Owner</label>
                                    <select id="customer-filter-reseller_id" wire:model="reseller_id">
                                        <option value="">Signal Icon (Main)</option>
                                        @foreach($this->popsList as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="customer-filter-grid">
                                <div>
                                    <label for="customer-filter-olt_id">OLT</label>
                                    <select id="customer-filter-olt_id" wire:model="olt_id">
                                        <option value="">Select OLT</option>
                                        @foreach($this->oltsList as $olt)
                                            <option value="{{ $olt->id }}">{{ $olt->name }} : {{ $olt->ip_address }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="customer-filter-olt_port">OLT Port</label>
                                    <select id="customer-filter-olt_port" wire:model="olt_port">
                                        <option value="">Select OLT Port</option>
                                        @for($prt = 1; $prt <= 8; $prt++)
                                            <option value="{{ $prt }}">EPON 0/{{ $prt }}</option>
                                        @endfor
                                    </select>
                                </div>

                                <div>
                                    <label for="customer-filter-show_pass">Show Pass</label>
                                    <select id="customer-filter-show_pass" wire:model="show_pass">
                                        <option value="0">No</option>
                                        <option value="1">Yes</option>
                                    </select>
                                </div>
                            </div>

                            <div class="customer-filter-actions">
                                <button type="button" wire:click="resetFilters" wire:loading.attr="disabled" wire:target="resetFilters,applyFilterSubmit,s_exp">Clear filters</button>
                                <button type="submit" wire:loading.attr="disabled" wire:target="resetFilters,applyFilterSubmit,s_exp">Search</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            {{-- 6. Checkbox Batch Actions Bar (Shows when rows are selected) --}}
            <div style="text-align: center;">
                <div style="display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: center;">
                    <label style="display: inline-flex; align-items: center; gap: 5px; cursor: pointer; font-size: var(--panel-text-body); font-weight: 500; color: #333;">
                        <input type="checkbox" wire:model.live="selectAll" style="width: 16px; height: 16px;"> Select All
                    </label>

                    @if(count($selectedCustomers) > 0)
                        <span style="font-size: var(--panel-text-caption); font-weight: bold; color: #007bff; margin-right: 4px;">
                            ({{ count($selectedCustomers) }} selected)
                        </span>
                        @if(auth()->user()?->hasActionPermission('bulk_recharge'))
                            <button type="button" wire:click="bulkRecharge" class="btn btn-success" style="background-color: #28a745; border: 1px solid #218838; color: white; padding: 3px 12px; font-size: var(--panel-text-caption); font-weight: bold; border-radius: 3px; cursor: pointer;">
                                Recharge Selected
                            </button>
                        @endif
                        @if(auth()->user()?->hasActionPermission('add_payment'))
                            <button type="button" wire:click="bulkCashReceive" class="btn btn-primary" style="background-color: #007bff; border: 1px solid #0069d9; color: white; padding: 3px 12px; font-size: var(--panel-text-caption); font-weight: bold; border-radius: 3px; cursor: pointer;">
                                Cash Rcv Entry
                            </button>
                        @endif
                        @if(auth()->user()?->hasActionPermission('sms_send') || auth()->user()?->hasActionPermission('sms_to_all'))
                            <button type="button" wire:click="openSmsModal(2)" class="btn btn-primary" style="background-color: #007bff; border: 1px solid #0069d9; color: white; padding: 3px 12px; font-size: var(--panel-text-caption); font-weight: bold; border-radius: 3px; cursor: pointer;">
                                Send SMS
                            </button>
                        @endif
                        @if(auth()->user()?->hasActionPermission('grant_grace_time'))
                            <button type="button" wire:click="openGraceModal" class="btn btn-enabledisable" style="background-color: rgba(255, 171, 16, 0.84); border: 1px solid #e09600; color: white; padding: 3px 12px; font-size: var(--panel-text-caption); font-weight: bold; border-radius: 3px; cursor: pointer;">
                                Update Grace Time
                            </button>
                        @endif
                        @if(auth()->user()?->hasActionPermission('lock_subscriber'))
                            <button type="button" wire:click="bulkToggleLock" class="btn btn-secondary" style="background-color: #6c757d; border: 1px solid #5a6268; color: white; padding: 3px 12px; font-size: var(--panel-text-caption); font-weight: bold; border-radius: 3px; cursor: pointer;">
                                Lock / Unlock
                            </button>
                        @endif
                        @if(auth()->user()?->hasActionPermission('permanent_disable'))
                            <button type="button" wire:click="bulkToggleStatus" class="btn btn-danger" style="background-color: #dc3545; border: 1px solid #c82333; color: white; padding: 3px 12px; font-size: var(--panel-text-caption); font-weight: bold; border-radius: 3px; cursor: pointer;">
                                Disable / Enable
                            </button>
                        @endif
                        @if(auth()->user()?->canAccessAllCustomerOwners() && auth()->user()->hasActionPermission('edit_user_pop'))
                            <button type="button" wire:click="openOwnerModal" class="btn btn-ownerchange" style="background-color: #990099; border: 1px solid #7a007a; color: white; padding: 3px 12px; font-size: var(--panel-text-caption); font-weight: bold; border-radius: 3px; cursor: pointer;">
                                Change Owner
                            </button>
                        @endif
                    @endif
                </div>
            </div>

            {{-- 7. DataTables Toolbar: [Excel] [CSV] [PDF] & Show Entries & Search --}}
            <div class="customer-list-toolbar">
                <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                    @if(auth()->user()?->hasActionPermission('export_cust_info') || auth()->user()?->hasActionPermission('export_data'))
                        <div class="dt-buttons" style="display: inline-flex; border: 1px solid #aaa; border-radius: 3px; overflow: hidden; background: #fff;">
                            <button type="button" onclick="window.exportCustomerListCsv()" style="background: #fdfdfd; border: none; border-right: 1px solid #ccc; padding: 3px 10px; font-size: var(--panel-text-caption); cursor: pointer; color: #333; font-weight: 500;">Excel</button>
                            <button type="button" onclick="window.exportCustomerListCsv()" style="background: #fdfdfd; border: none; border-right: 1px solid #ccc; padding: 3px 10px; font-size: var(--panel-text-caption); cursor: pointer; color: #333; font-weight: 500;">CSV</button>
                            <button type="button" onclick="window.print()" style="background: #fdfdfd; border: none; padding: 3px 10px; font-size: var(--panel-text-caption); cursor: pointer; color: #333; font-weight: 500;">PDF</button>
                        </div>
                    @endif

                    <div style="font-size: var(--panel-text-body); color: #333;">
                        <label>Show 
                            <select class="customer-list-page-size" wire:model.live="perPage" style="padding: 2px 6px; font-size: var(--panel-text-caption); border: 1px solid #ced4da; border-radius: 3px; background: #fff; color: #333;">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="250">250</option>
                                <option value="500">500</option>
                                <option value="-1">All</option>
                            </select> entries
                        </label>
                    </div>
                </div>

                <div class="customer-list-search" style="display: flex; align-items: center; gap: 14px;">
                    <div style="font-size: var(--panel-text-body); color: #555;">
                        Showing {{ $customers->firstItem() ?? 0 }} to {{ $customers->lastItem() ?? 0 }} of {{ $customers->total() }} entries
                    </div>

                    <div style="display: flex; align-items: center;">
                        <label for="customer-list-search" style="font-size: var(--panel-text-caption); color: #333; margin-right: 4px; font-weight: 500;">Search:</label>
                        <input id="customer-list-search" type="search" wire:model.live.debounce.300ms="tableSearch" placeholder="" style="border: 1px solid #aaa; border-radius: 3px; padding: 3px 8px; font-size: var(--panel-text-caption); width: 170px; outline: none; background: #fff; color: #222;">
                    </div>
                </div>
            </div>

            <details class="customer-list-sort mobile-only">
                <summary>Sort customers</summary>
                <div class="customer-list-sort-options">
                    @foreach ([
                        'id' => 'Serial number', 'customer_id' => 'Customer ID', 'pppoe_username' => 'Username',
                        'name' => 'Name', 'balance' => 'Balance', 'expiry_date' => 'Expiry date',
                        'last_logout' => 'Last logout', 'phone' => 'Mobile', 'created_at' => 'Created',
                        'status' => 'Status', 'pop_id' => 'POP', 'billing_cycle_day' => 'Bill cycle',
                    ] as $column => $label)
                        <button type="button" wire:click="sortBy('{{ $column }}')" aria-pressed="{{ $sortColumn === $column ? 'true' : 'false' }}">
                            {{ $label }}
                            @if ($sortColumn === $column)
                                <span aria-label="{{ $sortDirection === 'asc' ? 'Ascending' : 'Descending' }}">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </details>

            {{-- 8. Customer List Table (Exact maXim Header & Columns) --}}
            <div class="customer-list-table" style="overflow-x: auto; width: 100%; border: 1px solid #c8d1d9; border-radius: 2px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <table id="customer_table" role="table" class="mobile-card-table table table-striped table-bordered table-hover display nowrap dataTable">
                    <thead role="rowgroup">
                        <tr role="row" class="bg-info" style="background-color: #17a2b8; color: #ffffff;">
                            <th scope="col" role="columnheader" wire:click="sortBy('id')" style="border: 1px solid #138496; text-align: center; cursor: pointer; user-select: none;">
                                ↑ SN ↓
                            </th>
                            <th scope="col" role="columnheader" wire:click="sortBy('customer_id')" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Cust ID ↓
                            </th>
                            <th scope="col" role="columnheader" class="customer-list-username-column" wire:click="sortBy('pppoe_username')" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Username ↓
                            </th>
                            <th scope="col" role="columnheader" class="customer-list-name-column" wire:click="sortBy('name')" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Name ↓
                            </th>
                            <th scope="col" role="columnheader" class="customer-list-package-column" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Package ↓
                            </th>
                            <th scope="col" role="columnheader" wire:click="sortBy('balance')" style="border: 1px solid #138496; text-align: right; cursor: pointer; user-select: none;">
                                ↑ Balance ↓
                            </th>
                            <th scope="col" role="columnheader" wire:click="sortBy('expiry_date')" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Exp Date ↓
                            </th>
                            <th scope="col" role="columnheader" wire:click="sortBy('last_logout')" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Last Logout ↓
                            </th>
                            <th scope="col" role="columnheader" wire:click="sortBy('phone')" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Mobile ↓
                            </th>
                            <th scope="col" role="columnheader" wire:click="sortBy('created_at')" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Created ↓
                            </th>
                            <th scope="col" role="columnheader" wire:click="sortBy('status')" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Status ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Flat/Level ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ House ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Road ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Area ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ IP ↓
                            </th>
                            <th scope="col" role="columnheader" wire:click="sortBy('pop_id')" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ POP ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Group ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; text-align: right; cursor: pointer; user-select: none;">
                                ↑ Net Bill ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ VLAN/Box ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ NID ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Email ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; text-align: right; cursor: pointer; user-select: none;">
                                ↑ Discount ↓
                            </th>
                            <th scope="col" role="columnheader" wire:click="sortBy('billing_cycle_day')" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Bill Cycle ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Remarks ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ DoB ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; text-align: right; cursor: pointer; user-select: none;">
                                ↑ Used Months ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ District ↓
                            </th>
                            <th scope="col" role="columnheader" style="border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Thana ↓
                            </th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @forelse($customers as $index => $sub)
                            <tr role="row" wire:key="customer-list-{{ $sub->id }}" x-data="{ detailsOpen: false }"
                                x-bind:class="{ 'customer-details-open': detailsOpen }"
                                style="background-color: {{ $loop->even ? '#f9f9f9' : '#ffffff' }}; border-bottom: 1px solid #dee2e6;">
                                <td role="cell" data-mobile-label="Serial number" style="text-align: center;">
                                    {{ $customers->firstItem() + $index }}
                                    <button type="button" class="customer-details-toggle mobile-only" data-customer-details-toggle
                                        x-on:click="detailsOpen = !detailsOpen" aria-expanded="false" x-bind:aria-expanded="detailsOpen">
                                        <span x-text="detailsOpen ? 'Hide details' : 'Show details'">Show details</span>
                                        <i class="fa fa-chevron-down" aria-hidden="true"></i>
                                    </button>
                                </td>
                                <td role="cell" data-mobile-label="Customer ID">
                                    <input type="checkbox" aria-label="Select {{ $sub->name }}" value="{{ $sub->id }}" wire:model.live="selectedCustomers" style="margin-right: 4px;">
                                    <span>{{ $sub->customer_id ?? $sub->id }}</span>
                                </td>
                                <td role="cell" data-mobile-label="Username">
                                    <span class="customer-username">
                                        <i class="fa fa-lightbulb" style="font-size: 16px; color: {{ $sub->is_online ? 'gold' : '#a0aec0' }};" title="{{ $sub->is_online ? 'Online (MikroTik Active)' : 'Offline' }}"></i>
                                        <i class="fa {{ $sub->is_locked ? 'fa-lock' : 'fa-lock-open' }}" style="font-size: 16px; color: {{ $sub->is_locked ? 'red' : 'green' }};" title="{{ $sub->is_locked ? 'Locked' : 'Unlocked' }}"></i>
                                        <a href="{{ static::getResource()::getUrl('view', ['record' => $sub]) }}" class="a-black" style="color: #000; text-decoration: none; font-weight: 500;" onmouseover="this.style.color='blue'" onmouseout="this.style.color='#000'">
                                            {{ $sub->pppoe_username }}
                                        </a>
                                        @if($sub->is_vip)
                                            <span style="background-color: #ffd700; color: #000; font-size: 10px; font-weight: bold; padding: 1px 4px; border-radius: 3px;" title="VIP Customer">VIP</span>
                                        @elseif($sub->is_free)
                                            <span style="background-color: #28a745; color: #fff; font-size: 10px; font-weight: bold; padding: 1px 4px; border-radius: 3px;" title="Free Customer">FREE</span>
                                        @endif
                                    </span>
                                </td>
                                <td role="cell" data-mobile-label="Name">
                                    <span class="customer-name">
                                        <a href="{{ \App\Filament\Pages\CreateTicketPage::getUrl() }}?username={{ urlencode($sub->pppoe_username) }}" title="Create Ticket" style="color: #000; text-decoration: none;">
                                            <i class="fa fa-ticket-alt" style="font-size: 13px; color: #000;"></i>
                                        </a>
                                        <span class="customer-list-long-value" title="{{ $sub->name }}" style="color: #000; font-weight: 500;">{{ $sub->name }}</span>
                                    </span>
                                </td>
                                <td role="cell" data-mobile-label="Package" class="customer-detail-field">
                                    <span class="customer-list-long-value" title="{{ $sub->list_package_name ?? '15 Mbps' }}">{{ $sub->list_package_name ?? '15 Mbps' }}</span>
                                </td>
                                <td role="cell" data-mobile-label="Balance" style="text-align: right; color: {{ (float)$sub->balance < 0 ? '#dc3545' : ((float)$sub->balance > 0 ? '#28a745' : '#000') }};">
                                    {{ number_format($sub->balance, 0) }}
                                </td>
                                <td role="cell" data-mobile-label="Expiry date">
                                    @if($sub->is_free)
                                        <span style="color: #28a745; font-weight: bold;">Never</span>
                                    @else
                                        @php
                                            $isExpired = $sub->isExpired() || ($sub->expiry_date && $sub->expiry_date->isPast()) || $sub->status === 'expired';
                                            $hasActiveGrace = $sub->hasActiveGracePeriod();
                                            $formattedExpDate = $sub->expiry_date ? $sub->expiry_date->format('Y-m-d') : '2026-10-10';
                                            $graceDate = $sub->grace_until ?? ($isExpired
                                                ? ($sub->expiry_date?->copy()->addDays($sub->grace_period_days ?: 2) ?? now()->addDays(2))
                                                : $sub->expiry_date);
                                            $formattedGraceDate = $graceDate?->format('Y-m-d') ?? $formattedExpDate;
                                        @endphp
                                        @if($isExpired)
                                            <font color="red"><b>{{ $formattedExpDate }}</b></font>
                                            @if($hasActiveGrace && $sub->grace_until && $sub->grace_until->isFuture())
                                                <font color="green"> <a title="Grace Expiry Date" style="color: green; text-decoration: none; font-weight: 500;">Grace: {{ $formattedGraceDate }}</a></font>
                                            @else
                                                <font color="red"> <a title="Grace Expiry Date" style="color: red; text-decoration: none; font-weight: 500;">Grace: {{ $formattedGraceDate }}</a></font>
                                            @endif
                                        @else
                                            {{ $formattedExpDate }}
                                            <font color="green"><a title="Grace Expiry Date" style="color: green; text-decoration: none; font-weight: 500;">{{ $formattedGraceDate }}</a></font>
                                        @endif
                                    @endif
                                </td>
                                <td role="cell" data-mobile-label="Last logout" class="customer-detail-field">
                                    {{ $sub->last_logout ? $sub->last_logout->format('Y-m-d H:i:s') : ($sub->updated_at ? $sub->updated_at->format('Y-m-d H:i:s') : '') }}
                                </td>
                                <td role="cell" data-mobile-label="Mobile" class="customer-detail-field">
                                    {{ $sub->phone }}
                                </td>
                                <td role="cell" data-mobile-label="Created" class="customer-detail-field">
                                    {{ $sub->created_at ? $sub->created_at->format('Y-m-d') : '' }}
                                </td>
                                <td role="cell" data-mobile-label="Status">
                                    @if($sub->is_free)
                                        <span style="font-weight: bold; color: #28a745;">Free</span>
                                    @elseif($sub->is_vip)
                                        <span style="font-weight: bold; color: #d97706;">VIP ({{ ucfirst($sub->status ?? 'Active') }})</span>
                                    @else
                                        <span style="font-weight: 500; color: {{ $sub->status === 'active' ? '#28a745' : ($sub->status === 'expired' ? '#ffc107' : ($sub->status === 'disabled' ? '#dc3545' : '#6c757d')) }};">
                                            {{ ucfirst($sub->status ?? 'Active') }}
                                        </span>
                                    @endif
                                </td>
                                <td role="cell" data-mobile-label="Flat / level" class="customer-detail-field">{{ $sub->flat_level }}</td>
                                <td role="cell" data-mobile-label="House" class="customer-detail-field">{{ $sub->house_no }}</td>
                                <td role="cell" data-mobile-label="Road" class="customer-detail-field">{{ $sub->road_no }}</td>
                                <td role="cell" data-mobile-label="Area" class="customer-detail-field">
                                    <span class="customer-list-long-value" title="{{ $sub->list_area_name ?? $sub->address }}">{{ $sub->list_area_name ?? $sub->address }}</span>
                                </td>
                                <td role="cell" data-mobile-label="IP" class="customer-detail-field">{{ $sub->static_ip }}</td>
                                <td role="cell" data-mobile-label="POP" class="customer-detail-field" style="white-space: nowrap;">
                                    <a href="javascript:void(0)" wire:click="showCustomerList({{ $sub->list_pop_id ?? $sub->pop_id ?? 1 }}, 'all')" style="color: #0044cc; text-decoration: underline; font-weight: 500;" title="Filter customers for {{ $sub->list_pop_name ?? 'Main_POP' }}">
                                        {{ $sub->list_pop_name ?? 'Main_POP' }}
                                    </a>
                                </td>
                                <td role="cell" data-mobile-label="Group" class="customer-detail-field">{{ \App\Models\Subscriber::CONNECTION_TYPES[$sub->connection_type] ?? ($sub->connection_type ?? 'Home (PPPoE)') }}</td>
                                <td role="cell" data-mobile-label="Net bill" class="customer-detail-field" style="text-align: right;">{{ number_format($sub->is_free ? 0 : ($sub->list_package_price ?? max(0, -(float) $sub->monthly_discount)), 0) }}</td>
                                <td role="cell" data-mobile-label="VLAN / box" class="customer-detail-field">{{ $sub->list_box_name }}</td>
                                <td role="cell" data-mobile-label="NID" class="customer-detail-field">{{ $sub->nid_number }}</td>
                                <td role="cell" data-mobile-label="Email" class="customer-detail-field">
                                    <span class="customer-list-long-value" title="{{ $sub->email }}">{{ $sub->email }}</span>
                                </td>
                                <td role="cell" data-mobile-label="Discount" class="customer-detail-field" style="text-align: right;">{{ number_format($sub->monthly_discount ?? 0, 0) }}</td>
                                <td role="cell" data-mobile-label="Bill cycle" class="customer-detail-field">Day of {{ $sub->billing_cycle_day ?? 10 }}</td>
                                <td role="cell" data-mobile-label="Remarks" class="customer-detail-field">
                                    <span class="customer-list-long-value" title="{{ $sub->comment }}">{{ $sub->comment }}</span>
                                </td>
                                <td role="cell" data-mobile-label="Date of birth" class="customer-detail-field">{{ $sub->date_of_birth ? $sub->date_of_birth->format('Y-m-d') : '' }}</td>
                                <td role="cell" data-mobile-label="Used months" class="customer-detail-field" style="text-align: right;">{{ $sub->used_months ?? ($sub->created_at ? max(1, $sub->created_at->diffInMonths(now())) : 1) }}</td>
                                <td role="cell" data-mobile-label="District" class="customer-detail-field">{{ $sub->district ?? 'Bogura' }}</td>
                                <td role="cell" data-mobile-label="Thana" class="customer-detail-field">{{ $sub->thana ?? 'Dupchanchia' }}</td>
                            </tr>
                        @empty
                            <tr role="row">
                                <td role="cell" colspan="29" style="text-align: center; padding: 20px; color: #777;">
                                    No customers found matching the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- 9. Bottom Pagination Bar --}}
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; flex-wrap: wrap; gap: 8px;">
                <div style="font-size: var(--panel-text-body); color: #555;">
                    Showing {{ $customers->firstItem() ?? 0 }} to {{ $customers->lastItem() ?? 0 }} of {{ $customers->total() }} entries
                </div>

                <div class="dataTables_paginate" style="display: inline-flex; align-items: center; gap: 2px;">
                    @if($customers->currentPage() > 1)
                        <button type="button" wire:click="setCustomPage({{ $customers->currentPage() - 1 }})" style="padding: 4px 10px; font-size: var(--panel-text-caption); border: 1px solid #dee2e6; background: #fff; cursor: pointer; border-radius: 3px; color: #007bff;">
                            Previous
                        </button>
                    @else
                        <button type="button" disabled style="padding: 4px 10px; font-size: var(--panel-text-caption); border: 1px solid #dee2e6; background: #f8f9fa; cursor: not-allowed; border-radius: 3px; color: #6c757d;">
                            Previous
                        </button>
                    @endif

                    @php
                        $startPage = max(1, $customers->currentPage() - 2);
                        $endPage = min($customers->lastPage(), $customers->currentPage() + 2);
                    @endphp

                    @for($i = $startPage; $i <= $endPage; $i++)
                        <button type="button" wire:click="setCustomPage({{ $i }})" style="padding: 4px 10px; font-size: var(--panel-text-caption); border: 1px solid {{ $customers->currentPage() === $i ? '#17a2b8' : '#dee2e6' }}; background: {{ $customers->currentPage() === $i ? '#17a2b8' : '#fff' }}; color: {{ $customers->currentPage() === $i ? '#fff' : '#007bff' }}; cursor: pointer; border-radius: 3px; font-weight: {{ $customers->currentPage() === $i ? 'bold' : 'normal' }};">
                            {{ $i }}
                        </button>
                    @endfor

                    @if($customers->hasMorePages())
                        <button type="button" wire:click="setCustomPage({{ $customers->currentPage() + 1 }})" style="padding: 4px 10px; font-size: var(--panel-text-caption); border: 1px solid #dee2e6; background: #fff; cursor: pointer; border-radius: 3px; color: #007bff;">
                            Next
                        </button>
                    @else
                        <button type="button" disabled style="padding: 4px 10px; font-size: var(--panel-text-caption); border: 1px solid #dee2e6; background: #f8f9fa; cursor: not-allowed; border-radius: 3px; color: #6c757d;">
                            Next
                        </button>
                    @endif
                </div>
            </div>

            {{-- 10. Bottom Summary Statistics (maXim Authentic UI, Clean & Polished) --}}
            <div style="margin-top: 25px; margin-bottom: 25px; display: flex; justify-content: center; width: 100%;">
                <div class="customer-list-summary" style="background: #ffffff; border: 1px solid #d1d5db; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); padding: 18px 30px; display: inline-flex; flex-wrap: wrap; gap: 40px; align-items: center; justify-content: center;">
                    
                    {{-- Financial Summary Table --}}
                    <table border="0" style="border-collapse: collapse; font-size: 13px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
                        <tbody>
                            <tr>
                                <td style="text-align: right; padding: 4px 10px; color: #4b5563; font-weight: 600;">Total Due =</td>
                                <td id="mydue" style="text-align: right; padding: 4px 10px; font-weight: 700; color: #dc2626; min-width: 100px;">
                                    ৳{{ number_format($stats['total_due'], 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align: right; padding: 4px 10px; color: #4b5563; font-weight: 600;">Total Advance =</td>
                                <td id="myadvance" style="text-align: right; padding: 4px 10px; font-weight: 700; color: #16a34a;">
                                    ৳{{ number_format($stats['total_advance'], 2) }}
                                </td>
                            </tr>
                            <tr style="border-top: 1px dashed #cbd5e1;">
                                <td style="text-align: right; padding: 5px 10px; color: #4b5563; font-weight: 600;">Total Due+Advance =</td>
                                <td id="mytotal" style="text-align: right; padding: 5px 10px; font-weight: 700; color: {{ $stats['net_balance'] < 0 ? '#dc2626' : '#16a34a' }};">
                                    ৳{{ number_format($stats['net_balance'], 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align: right; padding: 5px 10px; padding-top: 8px; color: #4b5563; font-weight: 600;">Total Bill (Rate) =</td>
                                <td id="myrate" style="text-align: right; padding: 5px 10px; padding-top: 8px; font-weight: 700; color: #0284c7;">
                                    ৳{{ number_format($stats['total_rate'], 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    {{-- Vertical Divider --}}
                    <div class="customer-list-summary-divider" style="width: 1px; height: 110px; background-color: #e2e8f0;"></div>

                    {{-- Connection & Status Summary Table --}}
                    <table border="0" cellpadding="4" style="border-collapse: separate; border-spacing: 16px 8px; font-size: 13px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
                        <tbody>
                            <tr>
                                <td style="text-align: left; vertical-align: middle;">
                                    <i class="fa fa-lock" style="font-size: 16px; color: #dc2626; margin-right: 6px;"></i>
                                    <span style="color: #374151; font-weight: 500;">Locked =</span>
                                    <span id="lk_count" style="font-weight: 700; color: #dc2626; margin-left: 4px;">{{ $stats['locked_count'] }}</span>
                                </td>
                                <td style="text-align: left; vertical-align: middle;">
                                    <i class="fa fa-times-circle" style="font-size: 16px; color: #dc2626; margin-right: 6px;"></i>
                                    <span style="color: #374151; font-weight: 500;">Disabled =</span>
                                    <span id="dis_count" style="font-weight: 700; color: #dc2626; margin-left: 4px;">{{ $stats['disabled_count'] }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align: left; vertical-align: middle;" title="Online Users">
                                    <i class="fa fa-lightbulb" style="font-size: 16px; color: #eab308; margin-right: 6px;"></i>
                                    <span style="color: #374151; font-weight: 500;">Online Users =</span>
                                    <span id="onl_count" style="font-weight: 700; color: #16a34a; margin-left: 4px;">{{ $stats['online_count'] }}</span>
                                </td>
                                <td style="text-align: left; vertical-align: middle;" title="Offline Users">
                                    <i class="fa fa-lightbulb" style="font-size: 16px; color: #9ca3af; margin-right: 6px;"></i>
                                    <span style="color: #374151; font-weight: 500;">Off line =</span>
                                    <span id="off_count" style="font-weight: 700; color: #6b7280; margin-left: 4px;">{{ $stats['offline_count'] }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align: left; vertical-align: middle;">
                                    <i class="fa fa-lock-open" style="font-size: 16px; color: #16a34a; margin-right: 6px;"></i>
                                    <span style="color: #16a34a; font-weight: 600;">Unlocked</span>
                                </td>
                                <td style="text-align: left; vertical-align: middle;">
                                    <i class="fa fa-question-circle" style="font-size: 16px; color: #7c3aed; margin-right: 6px;"></i>
                                    <span style="color: #7c3aed; font-weight: 600;">Unverified</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                </div>
            </div>

            {{-- 11. Modals for Recharge & Payments --}}
            @if($activeRechargeSubscriberId && auth()->user()?->hasActionPermission('renew_subscriber'))
                @php
                    $rechargeSub = \App\Models\Subscriber::find($activeRechargeSubscriberId);
                @endphp
                @if($rechargeSub)
                    <div class="customer-list-modal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 99999; padding: 20px;">
                        <div style="background: #fff; border-radius: 6px; max-width: 520px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,0.25); overflow: hidden; position: relative;">
                            <button type="button" wire:click="closeRechargeModal" style="position: absolute; right: 12px; top: 10px; background: none; border: none; font-size: 18px; cursor: pointer; color: #666;">✖</button>
                            <div style="padding: 16px;">
                                @include('filament.resources.subscriber-resource.components.recharge-modal', ['subscriber' => $rechargeSub])
                            </div>
                        </div>
                    </div>
                @endif
            @endif

            @if($activeReceivePaymentSubscriberId && auth()->user()?->hasActionPermission('add_payment'))
                @php
                    $rcvSub = \App\Models\Subscriber::find($activeReceivePaymentSubscriberId);
                @endphp
                @if($rcvSub)
                    <div class="customer-list-modal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 99999; padding: 20px;">
                        <div style="background: #fff; border-radius: 6px; max-width: 520px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,0.25); overflow: hidden; position: relative;">
                            <button type="button" wire:click="closeReceivePaymentModal" style="position: absolute; right: 12px; top: 10px; background: none; border: none; font-size: 18px; cursor: pointer; color: #666;">✖</button>
                            <div style="padding: 16px;">
                                @include('filament.resources.subscriber-resource.components.receive-payment-modal', ['subscriber' => $rcvSub])
                            </div>
                        </div>
                    </div>
                @endif
            @endif

            {{-- 11. SMS Modal --}}
            @if($showSmsModal && (auth()->user()?->hasActionPermission('sms_send') || auth()->user()?->hasActionPermission('sms_to_all')))
                <div class="customer-list-modal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 99999; padding: 20px;">
                    <div style="background: #fff; border-radius: 6px; max-width: 480px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid #ccc;">
                        <div style="background-color: #17a2b8; color: #fff; font-weight: bold; font-size: 14px; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center;">
                            <span>{{ $smsModalType === 1 ? 'Send SMS To ALL Active Customers' : 'Send SMS To Selected Customers' }}</span>
                            <button type="button" wire:click="closeSmsModal" style="background: none; border: none; color: #fff; font-size: 16px; cursor: pointer;">✖</button>
                        </div>
                        <div style="padding: 16px;">
                            <label style="display: block; font-weight: bold; margin-bottom: 6px; font-size: var(--panel-text-caption);">Message Content</label>
                            <textarea wire:model="smsMessage" rows="4" style="width: 100%; border: 1px solid #ced4da; border-radius: 4px; padding: 8px; font-size: 13px;" placeholder="Dear customer, ..."></textarea>
                            <div style="margin-top: 14px; display: flex; justify-content: flex-end; gap: 8px;">
                                <button type="button" wire:click="closeSmsModal" style="padding: 6px 14px; border: 1px solid #ccc; background: #f8f9fa; border-radius: 3px; font-size: var(--panel-text-caption); cursor: pointer;">Cancel</button>
                                <button type="button" wire:click="sendSmsSubmit" style="padding: 6px 14px; border: 1px solid #138496; background: #17a2b8; color: #fff; font-weight: bold; border-radius: 3px; font-size: var(--panel-text-caption); cursor: pointer;">Send SMS</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 12. Grace Modal --}}
            @if($showGraceModal && auth()->user()?->hasActionPermission('grant_grace_time'))
                <div class="customer-list-modal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 99999; padding: 20px;">
                    <div style="background: #fff; border-radius: 6px; max-width: 400px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid #ccc;">
                        <div style="background-color: #ffc107; color: #000; font-weight: bold; font-size: 14px; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center;">
                            <span>Update Grace Time</span>
                            <button type="button" wire:click="closeGraceModal" style="background: none; border: none; color: #000; font-size: 16px; cursor: pointer;">✖</button>
                        </div>
                        <div style="padding: 16px;">
                            <label style="display: block; font-weight: bold; margin-bottom: 6px; font-size: var(--panel-text-caption);">Extend Grace by Days</label>
                            <input type="number" min="1" max="30" wire:model="graceDays" style="width: 100%; height: 32px; border: 1px solid #ced4da; border-radius: 4px; padding: 4px 8px; font-size: 13px;">
                            <div style="margin-top: 14px; display: flex; justify-content: flex-end; gap: 8px;">
                                <button type="button" wire:click="closeGraceModal" style="padding: 6px 14px; border: 1px solid #ccc; background: #f8f9fa; border-radius: 3px; font-size: var(--panel-text-caption); cursor: pointer;">Cancel</button>
                                <button type="button" wire:click="updateGraceSubmit" style="padding: 6px 14px; border: 1px solid #d39e00; background: #ffc107; color: #000; font-weight: bold; border-radius: 3px; font-size: var(--panel-text-caption); cursor: pointer;">Update Grace</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 13. Change Owner Modal --}}
            @if($showOwnerModal && auth()->user()?->isMainPop())
                <div class="customer-list-modal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 99999; padding: 20px;">
                    <div style="background: #fff; border-radius: 6px; max-width: 420px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid #ccc;">
                        <div style="background-color: #990099; color: #fff; font-weight: bold; font-size: 14px; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center;">
                            <span>Change Owner / POP</span>
                            <button type="button" wire:click="closeOwnerModal" style="background: none; border: none; color: #fff; font-size: 16px; cursor: pointer;">✖</button>
                        </div>
                        <div style="padding: 16px;">
                            <label style="display: block; font-weight: bold; margin-bottom: 6px; font-size: var(--panel-text-caption);">Select New POP / Owner</label>
                            <select wire:model="newOwnerPopId" style="width: 100%; height: 32px; border: 1px solid #ced4da; border-radius: 4px; padding: 4px 8px; font-size: 13px; background: #fff;">
                                @foreach($this->popsList as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                                @endforeach
                            </select>
                            <div style="margin-top: 14px; display: flex; justify-content: flex-end; gap: 8px;">
                                <button type="button" wire:click="closeOwnerModal" style="padding: 6px 14px; border: 1px solid #ccc; background: #f8f9fa; border-radius: 3px; font-size: var(--panel-text-caption); cursor: pointer;">Cancel</button>
                                <button type="button" wire:click="changeOwnerSubmit" style="padding: 6px 14px; border: 1px solid #7a007a; background: #990099; color: #fff; font-weight: bold; border-radius: 3px; font-size: var(--panel-text-caption); cursor: pointer;">Transfer Customers</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    @endif
</x-filament-panels::page>
