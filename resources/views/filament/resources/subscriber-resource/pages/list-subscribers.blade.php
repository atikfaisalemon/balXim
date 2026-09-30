<x-filament-panels::page
    @class([
        'fi-resource-list-records-page',
        'fi-resource-' . str_replace('/', '-', $this->getResource()::getSlug()),
    ])
>
    @if ($this->viewMode === 'index')
        {{-- Index Mode: Only the POP Index Matrix is displayed (rendered via getHeaderWidgets). The customer list table is completely hidden. --}}
    @else
        {{-- List Mode: Customer List Page (Exact replica of maXim listcust-2) --}}
        <div x-data="{
            exportCsv() {
                const el = document.getElementById('customer_table');
                if (!el) return;
                let csv = [];
                for (let row of el.rows) {
                    let rowData = [];
                    for (let cell of row.cells) {
                        let cellText = cell.innerText.trim().replace(/\n/g, ' ').replace(/\"/g, '\"\"');
                        rowData.push('\"' + cellText + '\"');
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
            },
            exportExcel() {
                this.exportCsv();
            },
            printPdf() {
                window.print();
            }
        }" class="flex flex-col gap-y-3 font-sans text-xs">

            {{-- 1. Navigation & Filter Breadcrumb Bar --}}
            <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded px-4 py-2.5 shadow-sm">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        wire:click="showPopIndex"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-sm transition"
                        title="Return to POP Index"
                    >
                        <i class="fa fa-arrow-left"></i>
                        POP Summary / Index
                    </button>

                    @php
                        $popName = $this->matrixPopId ? \App\Models\Pop::find($this->matrixPopId)?->name : ($this->pop_id && $this->pop_id !== '-1' ? \App\Models\Pop::find($this->pop_id)?->name : 'All POPs / Main_POP');
                    @endphp
                    <button
                        type="button"
                        wire:click="showPopIndex"
                        class="px-3 py-1.5 text-xs font-bold text-gray-800 dark:text-gray-200 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 rounded border border-gray-300 dark:border-gray-700 transition"
                    >
                        {{ $popName }}
                    </button>

                    @if($this->matrixBillCycle || ($this->bill_cycle && $this->bill_cycle !== '-1'))
                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-amber-800 bg-amber-100 dark:bg-amber-900/60 dark:text-amber-300 rounded border border-amber-300 dark:border-amber-700">
                            Cycle Day: {{ $this->matrixBillCycle ?: $this->bill_cycle }}
                        </span>
                    @endif

                    @if($this->matrixFilter || ($this->s_exp && $this->s_exp !== 'ND'))
                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-indigo-800 bg-indigo-100 dark:bg-indigo-900/60 dark:text-indigo-300 rounded border border-indigo-300 dark:border-indigo-700">
                            Filter: {{ strtoupper($this->matrixFilter ?: $this->s_exp) }}
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        wire:click="showPopIndex"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 border border-gray-300 dark:border-gray-700 rounded transition"
                    >
                        ✖ Reset / Back to POP Index
                    </button>
                </div>
            </div>

            @php
                $stats = $this->getCustomerListStats();
                $customers = $this->subscribersList;
            @endphp

            {{-- 2. Funnel Icon Button (Toggle Filter Area) --}}
            <div style="margin-top: 6px; margin-bottom: 6px;">
                <a
                    href="javascript:void(0)"
                    wire:click="toggleFilterArea"
                    id="filter_button"
                    style="cursor: pointer; color: {{ $showFilterArea ? '#17a2b8' : '#212529' }}; text-decoration: none; display: inline-block; transition: color 0.15s, transform 0.15s;"
                    title="{{ $showFilterArea ? 'Hide Filter Area' : 'Show Filter Area' }}"
                >
                    <i class="fa fa-filter fa-2x"></i>
                </a>
            </div>

            {{-- 4. Filter Panel (Exact maXim style & layout) --}}
            @if($showFilterArea)
                <div id="filter_field" style="margin-bottom: 12px;">
                    <div style="background-color: #f7f7f7; border: 1px solid #ced4da; border-radius: 4px; padding: 14px 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                        <form wire:submit.prevent="applyFilterSubmit" class="filter-form" style="margin: 0;">
                            {{-- Row 1: Main filters --}}
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 10px;">
                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">Expiry/Status</label>
                                    <select wire:model="s_exp" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="ND">All Except Disabled</option>
                                        <option value="-2">ALL</option>
                                        <option value="EX">Expired</option>
                                        <option value="NE">NOT Expired</option>
                                        <option value="LK">Locked</option>
                                        <option value="DU">DUE</option>
                                        <option value="DE">DUE+Expired</option>
                                        <option value="AD">Advanced</option>
                                        <option value="UP">Unpaid</option>
                                        <option value="ON">Online</option>
                                        <option value="AC">Active</option>
                                        <option value="OF">OFFLINE</option>
                                        <option value="OA">OFFLINE (Active line)</option>
                                        <option value="O-D">OFFLINE minus Disabled</option>
                                        <option value="AC2">Active minus VIP/Free</option>
                                        <option value="FR">FREE</option>
                                        <option value="PD">Discount</option>
                                        <option value="VI">VIP</option>
                                        <option value="GR">Grace</option>
                                        <option value="DS">Permanent DISABLED</option>
                                        <option value="IP">Static IP</option>
                                        <option value="UV">Unverified</option>
                                        <option value="EV">Expired except VIP</option>
                                        <option value="EU">Expired and UnLocked/Active</option>
                                        <option value="EL">Expired+Locked+Disabled</option>
                                        <option value="NNid">NO NID</option>
                                        <option value="NNL">No NID Blocked</option>
                                        <option value="NMob">NO Mobile</option>
                                        <option value="WAPP">Whatsapp</option>
                                    </select>
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">Package</label>
                                    <select wire:model="s_plan_id" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="">Select Package</option>
                                        @foreach($this->packagesList as $pkg)
                                            <option value="{{ $pkg->id }}">{{ $pkg->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">Billing Cycle</label>
                                    <select wire:model="bill_cycle" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="-1">ALL</option>
                                        @for($d = 1; $d <= 31; $d++)
                                            <option value="{{ $d }}">Day of {{ $d }}</option>
                                        @endfor
                                    </select>
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">POP</label>
                                    <select wire:model="pop_id" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="">Select POP</option>
                                        @foreach($this->popsList as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">VLAN/Box</label>
                                    <select wire:model="boxno" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="">Select VLAN/Box</option>
                                        @foreach($this->boxesList as $bx)
                                            <option value="{{ $bx->id }}">{{ $bx->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">Group</label>
                                    <select wire:model="group_id" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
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

                            {{-- Row 2: Date and Area filters --}}
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 10px;">
                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">Area</label>
                                    <select wire:model="area" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="">Select Area</option>
                                        @foreach($this->areasList as $ar)
                                            <option value="{{ $ar->name }}">{{ $ar->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">Date Filter</label>
                                    <select wire:model="date_filter" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="exp_date">Exp Date</option>
                                        <option value="birthday">Birthday</option>
                                        <option value="create_date">Create Date</option>
                                        <option value="last_logout">Last Logout</option>
                                    </select>
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">From</label>
                                    <input type="date" wire:model="from_date" class="form-control" style="width: 100%; height: 31px; padding: 2px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">To</label>
                                    <input type="date" wire:model="to_date" class="form-control" style="width: 100%; height: 31px; padding: 2px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">Owner</label>
                                    <select wire:model="reseller_id" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="">Signal Icon (Main)</option>
                                        @foreach($this->popsList as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Row 3: OLT, Show Pass and Search --}}
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; align-items: flex-end;">
                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">OLT</label>
                                    <select wire:model="olt_id" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="">Select OLT</option>
                                        @foreach($this->oltsList as $olt)
                                            <option value="{{ $olt->id }}">{{ $olt->name }} : {{ $olt->ip_address }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">OLT Port</label>
                                    <select wire:model="olt_port" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="">Select OLT Port</option>
                                        @for($prt = 1; $prt <= 8; $prt++)
                                            <option value="{{ $prt }}">EPON 0/{{ $prt }}</option>
                                        @endfor
                                    </select>
                                </div>

                                <div>
                                    <label style="font-weight: bold; font-size: 12px; display: block; margin-bottom: 4px; color: #212529;">Show Pass</label>
                                    <select wire:model="show_pass" class="form-control" style="width: 100%; height: 31px; padding: 3px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 4px; background: #fff; color: #333;">
                                        <option value="0">No</option>
                                        <option value="1">Yes</option>
                                    </select>
                                </div>

                                <div>
                                    <button type="submit" class="btn-sm btn-info" style="background-color: #17a2b8; color: #ffffff; border: none; height: 31px; border-radius: 4px; font-weight: bold; font-size: 13px; width: 100%; cursor: pointer;">
                                        Search
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            {{-- 5. Sub-actions Bar: [DIS Old] [DIS 2022] [Download ALL] [Customer Backup] SMS To ALL SMS To Selected Customer [Payment Slip] [Print Invoice] --}}
            <div style="background-color: #ffffff; border: 1px solid #dee2e6; border-radius: 4px; padding: 8px 14px; margin-bottom: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <div style="display: flex; justify-content: center; align-items: center; flex-wrap: wrap; gap: 14px; font-size: 13px;">
                    <a href="?viewMode=list&matrixFilter=disabled" style="color: #007bff; text-decoration: none; font-weight: 500;">[DIS Old]</a>
                    <a href="?viewMode=list&matrixFilter=disabled" style="color: #007bff; text-decoration: none; font-weight: 500;">[DIS 2022]</a>
                    <a href="{{ route('subscribers.export-csv') }}" target="_blank" style="color: #007bff; text-decoration: none; font-weight: 500;">[Download ALL]</a>
                    <a href="{{ route('subscribers.export-csv') }}" target="_blank" style="color: #007bff; text-decoration: none; font-weight: 500;">[Customer Backup]</a>

                    <a href="javascript:void(0)" wire:click="openSmsModal(1)" style="display: inline-flex; align-items: center; gap: 4px; color: #333; text-decoration: none;">
                        <i class="fa fa-envelope fa-2x" style="color: chocolate;"></i>
                        <small style="font-weight: 600;">SMS To ALL</small>
                    </a>

                    <a href="javascript:void(0)" wire:click="openSmsModal(2)" style="display: inline-flex; align-items: center; gap: 4px; color: #333; text-decoration: none;">
                        <i class="fa fa-envelope fa-2x" style="color: #F1C40F;"></i>
                        <small style="font-weight: 600;">SMS To Selected Customer</small>
                    </a>

                    <a href="{{ route('subscribers.export-csv') }}" target="_blank" class="btn btn-sm btn-warning" title="Payment Slip" style="background-color: #ffc107; border: 1px solid #d39e00; color: #000; padding: 4px 10px; border-radius: 3px; font-size: 12px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center;">
                        <i class="fa fa-print"></i>
                    </a>

                    <a href="{{ route('subscribers.export-csv') }}" target="_blank" class="btn btn-sm btn-danger" title="Print Invoice" style="background-color: #dc3545; border: 1px solid #bd2130; color: #fff; padding: 4px 10px; border-radius: 3px; font-size: 12px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center;">
                        <i class="fa fa-file-invoice"></i>
                    </a>
                </div>
            </div>

            {{-- 6. Checkbox Batch Actions Bar (Shows when rows are selected) --}}
            <div style="text-align: center; margin-bottom: 10px;">
                <div style="display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: center;">
                    <label style="display: inline-flex; align-items: center; gap: 5px; cursor: pointer; font-size: 12.5px; font-weight: 500; color: #333;">
                        <input type="checkbox" wire:model.live="selectAll" style="width: 16px; height: 16px;"> Select All
                    </label>

                    @if(count($selectedCustomers) > 0)
                        <span style="font-size: 12px; font-weight: bold; color: #007bff; margin-right: 4px;">
                            ({{ count($selectedCustomers) }} selected)
                        </span>
                        <button type="button" wire:click="bulkRecharge" class="btn btn-success" style="background-color: #28a745; border: 1px solid #218838; color: white; padding: 3px 12px; font-size: 12px; font-weight: bold; border-radius: 3px; cursor: pointer;">
                            Recharge Selected
                        </button>
                        <button type="button" wire:click="bulkCashReceive" class="btn btn-primary" style="background-color: #007bff; border: 1px solid #0069d9; color: white; padding: 3px 12px; font-size: 12px; font-weight: bold; border-radius: 3px; cursor: pointer;">
                            Cash Rcv Entry
                        </button>
                        <button type="button" wire:click="openSmsModal(2)" class="btn btn-primary" style="background-color: #007bff; border: 1px solid #0069d9; color: white; padding: 3px 12px; font-size: 12px; font-weight: bold; border-radius: 3px; cursor: pointer;">
                            Send SMS
                        </button>
                        <button type="button" wire:click="openGraceModal" class="btn btn-enabledisable" style="background-color: rgba(255, 171, 16, 0.84); border: 1px solid #e09600; color: white; padding: 3px 12px; font-size: 12px; font-weight: bold; border-radius: 3px; cursor: pointer;">
                            Update Grace Time
                        </button>
                        <button type="button" wire:click="bulkToggleLock" class="btn btn-secondary" style="background-color: #6c757d; border: 1px solid #5a6268; color: white; padding: 3px 12px; font-size: 12px; font-weight: bold; border-radius: 3px; cursor: pointer;">
                            Lock / Unlock
                        </button>
                        <button type="button" wire:click="bulkToggleStatus" class="btn btn-danger" style="background-color: #dc3545; border: 1px solid #c82333; color: white; padding: 3px 12px; font-size: 12px; font-weight: bold; border-radius: 3px; cursor: pointer;">
                            Disable / Enable
                        </button>
                        <button type="button" wire:click="openOwnerModal" class="btn btn-ownerchange" style="background-color: #990099; border: 1px solid #7a007a; color: white; padding: 3px 12px; font-size: 12px; font-weight: bold; border-radius: 3px; cursor: pointer;">
                            Change Owner
                        </button>
                    @endif
                </div>
            </div>

            {{-- 7. DataTables Toolbar: [Excel] [CSV] [PDF] & Show Entries & Search --}}
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
                <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                    <div class="dt-buttons" style="display: inline-flex; border: 1px solid #aaa; border-radius: 3px; overflow: hidden; background: #fff;">
                        <button type="button" @click="exportExcel()" style="background: #fdfdfd; border: none; border-right: 1px solid #ccc; padding: 3px 10px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">Excel</button>
                        <button type="button" @click="exportCsv()" style="background: #fdfdfd; border: none; border-right: 1px solid #ccc; padding: 3px 10px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">CSV</button>
                        <button type="button" @click="printPdf()" style="background: #fdfdfd; border: none; padding: 3px 10px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">PDF</button>
                    </div>

                    <div style="font-size: 12.5px; color: #333;">
                        <label>Show 
                            <select wire:model.live="perPage" style="height: 28px; padding: 2px 6px; font-size: 12px; border: 1px solid #ced4da; border-radius: 3px; background: #fff; color: #333;">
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

                <div style="display: flex; align-items: center; gap: 14px;">
                    <div style="font-size: 12.5px; color: #555;">
                        Showing {{ $customers->firstItem() ?? 0 }} to {{ $customers->lastItem() ?? 0 }} of {{ $customers->total() }} entries
                    </div>

                    <div style="display: flex; align-items: center;">
                        <span style="font-size: 12px; color: #333; margin-right: 4px; font-weight: 500;">Search:</span>
                        <input type="search" wire:model.live.debounce.300ms="tableSearch" placeholder="" style="border: 1px solid #aaa; border-radius: 3px; padding: 3px 8px; font-size: 12px; width: 170px; outline: none; background: #fff; color: #222;">
                    </div>
                </div>
            </div>

            {{-- 8. Customer List Table (Exact maXim Header & Columns) --}}
            <div style="overflow-x: auto; width: 100%; border: 1px solid #c8d1d9; border-radius: 2px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <table id="customer_table" class="table table-sm table-striped table-bordered table-hover display nowrap dataTable" style="width: 100%; min-width: 3200px; border-collapse: collapse; font-size: 12.5px; text-align: left;">
                    <thead>
                        <tr class="bg-info" style="background-color: #17a2b8; color: #ffffff;">
                            <th wire:click="sortBy('id')" style="padding: 7px 6px; border: 1px solid #138496; text-align: center; cursor: pointer; user-select: none;">
                                ↑ SN ↓
                            </th>
                            <th wire:click="sortBy('customer_id')" style="padding: 7px 6px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Cust ID ↓
                            </th>
                            <th wire:click="sortBy('pppoe_username')" style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Username ↓
                            </th>
                            <th wire:click="sortBy('name')" style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Name ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Package ↓
                            </th>
                            <th wire:click="sortBy('balance')" style="padding: 7px 8px; border: 1px solid #138496; text-align: right; cursor: pointer; user-select: none;">
                                ↑ Balance ↓
                            </th>
                            <th wire:click="sortBy('expiry_date')" style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Exp Date ↓
                            </th>
                            <th wire:click="sortBy('last_logout')" style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Last Logout ↓
                            </th>
                            <th wire:click="sortBy('phone')" style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Mobile ↓
                            </th>
                            <th wire:click="sortBy('created_at')" style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Created ↓
                            </th>
                            <th wire:click="sortBy('status')" style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Status ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Flat/Level ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ House ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Road ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Area ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ IP ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ POP ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Group ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; text-align: right; cursor: pointer; user-select: none;">
                                ↑ Net Bill ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ VLAN/Box ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ NID ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Email ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; text-align: right; cursor: pointer; user-select: none;">
                                ↑ Discount ↓
                            </th>
                            <th wire:click="sortBy('billing_cycle_day')" style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Bill Cycle ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Remarks ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ DoB ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; text-align: right; cursor: pointer; user-select: none;">
                                ↑ Used Months ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ District ↓
                            </th>
                            <th style="padding: 7px 8px; border: 1px solid #138496; cursor: pointer; user-select: none;">
                                ↑ Thana ↓
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers as $index => $sub)
                            <tr style="background-color: {{ $loop->even ? '#f9f9f9' : '#ffffff' }}; border-bottom: 1px solid #dee2e6;">
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6; text-align: center;">
                                    {{ $customers->firstItem() + $index }}
                                </td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">
                                    <input type="checkbox" value="{{ $sub->id }}" wire:model.live="selectedCustomers" style="margin-right: 4px;">
                                    <span>{{ $sub->customer_id ?? $sub->id }}</span>
                                </td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">
                                    {{-- Lightbulb online/offline --}}
                                    <i class="fa fa-lightbulb" style="font-size: 16px; color: {{ $sub->status === 'active' ? 'gold' : 'lightgray' }}; margin-right: 3px;" title="{{ $sub->status === 'active' ? 'Online' : 'Offline' }}"></i>
                                    {{-- Lock icon --}}
                                    <font color="{{ $sub->is_locked ? 'red' : 'green' }}">
                                        <i class="fa {{ $sub->is_locked ? 'fa-lock' : 'fa-lock-open' }}" style="font-size: 16px; margin-right: 4px;" title="{{ $sub->is_locked ? 'Locked' : 'Unlocked' }}"></i>
                                    </font>
                                    {{-- Username Link --}}
                                    <a href="{{ static::getResource()::getUrl('view', ['record' => $sub]) }}" class="a-black" style="color: #000; text-decoration: none; font-weight: 500;" onmouseover="this.style.color='blue'" onmouseout="this.style.color='#000'">
                                        {{ $sub->pppoe_username }}
                                    </a>
                                    @if($sub->is_vip)
                                        <span style="background-color: #ffd700; color: #000; font-size: 10px; font-weight: bold; padding: 1px 4px; border-radius: 3px; margin-left: 3px;" title="VIP Customer">VIP</span>
                                    @elseif($sub->is_free)
                                        <span style="background-color: #28a745; color: #fff; font-size: 10px; font-weight: bold; padding: 1px 4px; border-radius: 3px; margin-left: 3px;" title="Free Customer">FREE</span>
                                    @endif
                                </td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">
                                    <a href="{{ \App\Filament\Pages\CreateTicketPage::getUrl() }}?username={{ urlencode($sub->pppoe_username) }}" title="Create Ticket" style="color: #000; text-decoration: none; margin-right: 4px;">
                                        <i class="fa fa-ticket-alt" style="font-size: 13px; color: #000;"></i>
                                    </a>
                                    <span style="color: #000; font-weight: 500;">{{ $sub->name }}</span>
                                </td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">
                                    {{ $sub->package?->name ?? '15 Mbps' }}
                                </td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6; text-align: right; color: {{ (float)$sub->balance < 0 ? '#dc3545' : ((float)$sub->balance > 0 ? '#28a745' : '#000') }};">
                                    {{ number_format($sub->balance, 0) }}
                                </td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">
                                    @if($sub->is_free)
                                        <span style="color: #28a745; font-weight: bold;">Never</span>
                                    @else
                                        {{ $sub->expiry_date ? $sub->expiry_date->format('Y-m-d') : '2026-10-10' }}
                                        <font color="green"><a title="Grace Expiry Date" style="color: green; text-decoration: none; font-weight: 500;">{{ $sub->grace_until ? $sub->grace_until->format('Y-m-d') : ($sub->expiry_date ? $sub->expiry_date->format('Y-m-d') : '2026-10-10') }}</a></font>
                                    @endif
                                </td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">
                                    {{ $sub->last_logout ? $sub->last_logout->format('Y-m-d H:i:s') : ($sub->updated_at ? $sub->updated_at->format('Y-m-d H:i:s') : '') }}
                                </td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">
                                    {{ $sub->phone }}
                                </td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">
                                    {{ $sub->created_at ? $sub->created_at->format('Y-m-d') : '' }}
                                </td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">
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
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->flat_level }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->house_no }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->road_no }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->area?->name ?? $sub->address }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->static_ip }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->pop?->name ?? 'Main_POP' }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ \App\Models\Subscriber::CONNECTION_TYPES[$sub->connection_type] ?? ($sub->connection_type ?? 'Home (PPPoE)') }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6; text-align: right;">{{ number_format($sub->is_free ? 0 : ($sub->package?->price ?? $sub->net_monthly_bill ?? 450), 0) }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->box?->name }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->nid_number }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->email }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6; text-align: right;">{{ number_format($sub->monthly_discount ?? 0, 0) }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">Day of {{ $sub->billing_cycle_day ?? 10 }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->comment }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->date_of_birth ? $sub->date_of_birth->format('Y-m-d') : '' }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6; text-align: right;">{{ $sub->used_months ?? ($sub->created_at ? max(1, $sub->created_at->diffInMonths(now())) : 1) }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->district ?? 'Bogura' }}</td>
                                <td style="padding: 4px 6px; border: 1px solid #dee2e6;">{{ $sub->thana ?? 'Dupchanchia' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="29" style="text-align: center; padding: 20px; color: #777;">
                                    No customers found matching the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- 9. Bottom Pagination Bar --}}
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; flex-wrap: wrap; gap: 8px;">
                <div style="font-size: 12.5px; color: #555;">
                    Showing {{ $customers->firstItem() ?? 0 }} to {{ $customers->lastItem() ?? 0 }} of {{ $customers->total() }} entries
                </div>

                <div class="dataTables_paginate" style="display: inline-flex; align-items: center; gap: 2px;">
                    @if($customers->currentPage() > 1)
                        <button type="button" wire:click="setCustomPage({{ $customers->currentPage() - 1 }})" style="padding: 4px 10px; font-size: 12px; border: 1px solid #dee2e6; background: #fff; cursor: pointer; border-radius: 3px; color: #007bff;">
                            Previous
                        </button>
                    @else
                        <button type="button" disabled style="padding: 4px 10px; font-size: 12px; border: 1px solid #dee2e6; background: #f8f9fa; cursor: not-allowed; border-radius: 3px; color: #6c757d;">
                            Previous
                        </button>
                    @endif

                    @php
                        $startPage = max(1, $customers->currentPage() - 2);
                        $endPage = min($customers->lastPage(), $customers->currentPage() + 2);
                    @endphp

                    @for($i = $startPage; $i <= $endPage; $i++)
                        <button type="button" wire:click="setCustomPage({{ $i }})" style="padding: 4px 10px; font-size: 12px; border: 1px solid {{ $customers->currentPage() === $i ? '#17a2b8' : '#dee2e6' }}; background: {{ $customers->currentPage() === $i ? '#17a2b8' : '#fff' }}; color: {{ $customers->currentPage() === $i ? '#fff' : '#007bff' }}; cursor: pointer; border-radius: 3px; font-weight: {{ $customers->currentPage() === $i ? 'bold' : 'normal' }};">
                            {{ $i }}
                        </button>
                    @endfor

                    @if($customers->hasMorePages())
                        <button type="button" wire:click="setCustomPage({{ $customers->currentPage() + 1 }})" style="padding: 4px 10px; font-size: 12px; border: 1px solid #dee2e6; background: #fff; cursor: pointer; border-radius: 3px; color: #007bff;">
                            Next
                        </button>
                    @else
                        <button type="button" disabled style="padding: 4px 10px; font-size: 12px; border: 1px solid #dee2e6; background: #f8f9fa; cursor: not-allowed; border-radius: 3px; color: #6c757d;">
                            Next
                        </button>
                    @endif
                </div>
            </div>

            {{-- 10. Bottom Summary Statistics (maXim Authentic UI, Clean & Polished) --}}
            <div style="margin-top: 25px; margin-bottom: 25px; display: flex; justify-content: center; width: 100%;">
                <div style="background: #ffffff; border: 1px solid #d1d5db; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); padding: 18px 30px; display: inline-flex; flex-wrap: wrap; gap: 40px; align-items: center; justify-content: center;">
                    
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
                    <div style="width: 1px; height: 110px; background-color: #e2e8f0;"></div>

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
            @if($activeRechargeSubscriberId)
                @php
                    $rechargeSub = \App\Models\Subscriber::find($activeRechargeSubscriberId);
                @endphp
                @if($rechargeSub)
                    <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 99999; padding: 20px;">
                        <div style="background: #fff; border-radius: 6px; max-width: 520px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,0.25); overflow: hidden; position: relative;">
                            <button type="button" wire:click="closeRechargeModal" style="position: absolute; right: 12px; top: 10px; background: none; border: none; font-size: 18px; cursor: pointer; color: #666;">✖</button>
                            <div style="padding: 16px;">
                                @include('filament.resources.subscriber-resource.components.recharge-modal', ['subscriber' => $rechargeSub])
                            </div>
                        </div>
                    </div>
                @endif
            @endif

            @if($activeReceivePaymentSubscriberId)
                @php
                    $rcvSub = \App\Models\Subscriber::find($activeReceivePaymentSubscriberId);
                @endphp
                @if($rcvSub)
                    <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 99999; padding: 20px;">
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
            @if($showSmsModal)
                <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 99999; padding: 20px;">
                    <div style="background: #fff; border-radius: 6px; max-width: 480px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid #ccc;">
                        <div style="background-color: #17a2b8; color: #fff; font-weight: bold; font-size: 14px; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center;">
                            <span>{{ $smsModalType === 1 ? 'Send SMS To ALL Active Customers' : 'Send SMS To Selected Customers' }}</span>
                            <button type="button" wire:click="closeSmsModal" style="background: none; border: none; color: #fff; font-size: 16px; cursor: pointer;">✖</button>
                        </div>
                        <div style="padding: 16px;">
                            <label style="display: block; font-weight: bold; margin-bottom: 6px; font-size: 12px;">Message Content</label>
                            <textarea wire:model="smsMessage" rows="4" style="width: 100%; border: 1px solid #ced4da; border-radius: 4px; padding: 8px; font-size: 13px;" placeholder="Dear customer, ..."></textarea>
                            <div style="margin-top: 14px; display: flex; justify-content: flex-end; gap: 8px;">
                                <button type="button" wire:click="closeSmsModal" style="padding: 6px 14px; border: 1px solid #ccc; background: #f8f9fa; border-radius: 3px; font-size: 12px; cursor: pointer;">Cancel</button>
                                <button type="button" wire:click="sendSmsSubmit" style="padding: 6px 14px; border: 1px solid #138496; background: #17a2b8; color: #fff; font-weight: bold; border-radius: 3px; font-size: 12px; cursor: pointer;">Send SMS</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 12. Grace Modal --}}
            @if($showGraceModal)
                <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 99999; padding: 20px;">
                    <div style="background: #fff; border-radius: 6px; max-width: 400px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid #ccc;">
                        <div style="background-color: #ffc107; color: #000; font-weight: bold; font-size: 14px; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center;">
                            <span>Update Grace Time</span>
                            <button type="button" wire:click="closeGraceModal" style="background: none; border: none; color: #000; font-size: 16px; cursor: pointer;">✖</button>
                        </div>
                        <div style="padding: 16px;">
                            <label style="display: block; font-weight: bold; margin-bottom: 6px; font-size: 12px;">Extend Grace by Days</label>
                            <input type="number" min="1" max="30" wire:model="graceDays" style="width: 100%; height: 32px; border: 1px solid #ced4da; border-radius: 4px; padding: 4px 8px; font-size: 13px;">
                            <div style="margin-top: 14px; display: flex; justify-content: flex-end; gap: 8px;">
                                <button type="button" wire:click="closeGraceModal" style="padding: 6px 14px; border: 1px solid #ccc; background: #f8f9fa; border-radius: 3px; font-size: 12px; cursor: pointer;">Cancel</button>
                                <button type="button" wire:click="updateGraceSubmit" style="padding: 6px 14px; border: 1px solid #d39e00; background: #ffc107; color: #000; font-weight: bold; border-radius: 3px; font-size: 12px; cursor: pointer;">Update Grace</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 13. Change Owner Modal --}}
            @if($showOwnerModal)
                <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 99999; padding: 20px;">
                    <div style="background: #fff; border-radius: 6px; max-width: 420px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid #ccc;">
                        <div style="background-color: #990099; color: #fff; font-weight: bold; font-size: 14px; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center;">
                            <span>Change Owner / POP</span>
                            <button type="button" wire:click="closeOwnerModal" style="background: none; border: none; color: #fff; font-size: 16px; cursor: pointer;">✖</button>
                        </div>
                        <div style="padding: 16px;">
                            <label style="display: block; font-weight: bold; margin-bottom: 6px; font-size: 12px;">Select New POP / Owner</label>
                            <select wire:model="newOwnerPopId" style="width: 100%; height: 32px; border: 1px solid #ced4da; border-radius: 4px; padding: 4px 8px; font-size: 13px; background: #fff;">
                                @foreach($this->popsList as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                                @endforeach
                            </select>
                            <div style="margin-top: 14px; display: flex; justify-content: flex-end; gap: 8px;">
                                <button type="button" wire:click="closeOwnerModal" style="padding: 6px 14px; border: 1px solid #ccc; background: #f8f9fa; border-radius: 3px; font-size: 12px; cursor: pointer;">Cancel</button>
                                <button type="button" wire:click="changeOwnerSubmit" style="padding: 6px 14px; border: 1px solid #7a007a; background: #990099; color: #fff; font-weight: bold; border-radius: 3px; font-size: 12px; cursor: pointer;">Transfer Customers</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Keep Filament native table hidden in DOM to maintain any background Filament listeners if required --}}
            <div style="display: none;">
                {{ $this->table }}
            </div>
        </div>
    @endif
</x-filament-panels::page>
