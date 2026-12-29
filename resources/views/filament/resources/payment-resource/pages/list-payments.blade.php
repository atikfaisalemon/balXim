<x-filament-panels::page
    @class([
        'fi-resource-list-records-page',
        'fi-resource-' . str_replace('/', '-', $this->getResource()::getSlug()),
    ])
>
    @php
        $report = $this->getReportData();
        $scopedSubscriber = $report['scopedSubscriber'];
        $payments = $report['payments'];
        $panelId = auth()->user()?->assignedPanelId() ?? 'admin';
    @endphp

    <style>
        .vr-wrapper {
            max-width: 100%;
            margin: 6px auto;
            padding: 0 4px;
            font-family: 'Source Sans Pro', 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }

        .vr-card {
            background: #ffffff;
            border: 1px solid #d2d6de;
            border-radius: 3px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .vr-card-header {
            background: #3c8dbc;
            color: #ffffff;
            padding: 11px 18px;
            font-size: 15px;
            font-weight: 600;
            border-radius: 3px 3px 0 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .vr-header-title {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .vr-header-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 13px;
            font-weight: 600;
        }

        .vr-bal-badge {
            font-size: 14px;
            font-weight: 700;
            padding: 4px 14px;
            border-radius: 4px;
            border: 1px solid transparent;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
            color: #ffffff;
        }

        .vr-bal-pos {
            background: #00a65a;
            border-color: #008d4c;
        }

        .vr-bal-neg {
            background: #dd4b39;
            border-color: #d73925;
        }

        .vr-bal-badge b {
            color: #ffffff;
            font-size: 15px;
            letter-spacing: 0.3px;
        }

        .vr-date-badge {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.28);
            padding: 3px 10px;
            border-radius: 3px;
            color: #ffffff;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .vr-card-body {
            padding: 14px 16px;
        }

        .vr-filter-panel {
            background: #f8fafc;
            border: 1px solid #e4e7ed;
            border-radius: 4px;
            padding: 12px 14px;
            margin-bottom: 14px;
        }

        .vr-filter-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 10px 12px;
            align-items: end;
        }

        .vr-col-date-range { grid-column: span 5; }
        .vr-col-pop        { grid-column: span 3; }
        .vr-col-bill       { grid-column: span 2; }
        .vr-col-due-vat    { grid-column: span 2; }
        .vr-col-rcv        { grid-column: span 3; }
        .vr-col-done       { grid-column: span 3; }
        .vr-col-paytype    { grid-column: span 3; }
        .vr-col-acttype    { grid-column: span 3; }

        .vr-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }

        .vr-field > label {
            font-weight: 600;
            font-size: 11px;
            color: #555555;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            white-space: nowrap;
            margin: 0;
            line-height: 1.2;
        }

        .vr-input,
        .vr-select {
            width: 100%;
            height: 32px !important;
            padding: 4px 10px;
            border: 1px solid #d2d6de;
            border-radius: 3px;
            font-size: 13px;
            color: #444444;
            background-color: #ffffff;
        }

        .vr-input:focus,
        .vr-select:focus {
            outline: none;
            border-color: #3c8dbc;
        }

        .vr-date-group {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }

        .vr-date-sep {
            display: inline-flex;
            align-items: center;
            height: 32px;
            font-size: 11px;
            font-weight: 600;
            color: #777777;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        .vr-btn-go {
            background: #3c8dbc;
            color: #ffffff;
            border: 1px solid #367fa9;
            padding: 0 16px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 3px;
            height: 32px;
            cursor: pointer;
            flex-shrink: 0;
        }

        .vr-btn-go:hover {
            background: #367fa9;
        }

        .vr-due-vat-group {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }

        .vr-vat-toggle {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 32px;
            padding: 0 10px;
            background: #ffffff;
            border: 1px solid #d2d6de;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 600;
            color: #d97706;
            white-space: nowrap;
            cursor: pointer;
            flex-shrink: 0;
        }

        .vr-dt-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .vr-dt-left {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        .vr-dt-buttons {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding-right: 12px;
            border-right: 1px solid #e4e7ed;
            height: 32px;
        }

        .vr-dt-btn {
            padding: 4px 11px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 600;
            color: #555555;
            background: #ffffff;
            border: 1px solid #d2d6de;
            height: 30px;
            cursor: pointer;
        }

        .vr-dt-btn:hover {
            background: #eef5fb;
            color: #3c8dbc;
            border-color: #3c8dbc;
        }

        .vr-dt-length,
        .vr-dt-search {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #555555;
            font-weight: 600;
        }

        .vr-dt-length select {
            padding: 3px 8px;
            border: 1px solid #d2d6de;
            border-radius: 3px;
            font-size: 13px;
            height: 30px;
            background: #ffffff;
            font-weight: 400;
            color: #333333;
        }

        .vr-dt-search input {
            padding: 4px 10px;
            border: 1px solid #d2d6de;
            border-radius: 3px;
            font-size: 13px;
            min-width: 200px;
            height: 30px;
            background: #ffffff;
            font-weight: 400;
            color: #333333;
        }

        .vr-dt-search input:focus {
            outline: none;
            border-color: #3c8dbc;
        }

        .vr-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .vr-table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
            font-size: 13px;
            font-variant-numeric: tabular-nums;
        }

        .vr-table thead th {
            background: #f4f6f9;
            color: #555555;
            border: 1px solid #e4e7ed;
            padding: 7px 6px;
            font-weight: 600;
            font-size: 11px;
            line-height: 1.25;
            text-transform: uppercase;
            white-space: normal;
            text-align: left;
            user-select: none;
        }

        .vr-table thead th.vr-right,
        .vr-table tbody td.vr-right,
        .vr-table tfoot td.vr-right {
            text-align: right;
        }

        .vr-table tbody td {
            border: 1px solid #e4e7ed;
            padding: 5px 6px;
            font-size: 12px;
            color: #333333;
            vertical-align: middle;
            word-break: break-word;
        }

        .vr-table tbody tr:nth-child(odd) {
            background: #ffffff;
        }

        .vr-table tbody tr:nth-child(even) {
            background: #fcfcfc;
        }

        .vr-table tbody tr:hover {
            background: #eef5fb;
        }

        .vr-table tfoot td {
            background: #f4f6f9;
            color: #222222;
            border: 1px solid #e4e7ed;
            padding: 6px 6px;
            font-size: 11.5px;
            font-weight: 600;
        }

        .vr-link {
            color: #007bff;
            text-decoration: none;
            font-weight: 500;
        }

        .vr-link:hover {
            text-decoration: underline;
        }

        .vr-action-icon {
            color: #007bff;
            background: transparent;
            border: none;
            padding: 0 3px;
            cursor: pointer;
            font-size: 13px;
        }

        .vr-action-icon:hover {
            color: #0056b3;
        }

        .vr-footer-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 10px;
        }

        .vr-dt-info {
            font-size: 12px;
            color: #888888;
        }

        .vr-dt-paginate {
            display: inline-flex;
            align-items: center;
            gap: 2px;
        }

        .vr-page-btn {
            padding: 5px 11px;
            margin: 0 2px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            color: #555555;
            background: #ffffff;
            border: 1px solid #d2d6de;
            cursor: pointer;
        }

        .vr-page-btn:hover:not(:disabled):not(.current) {
            background: #eef5fb;
            color: #3c8dbc;
            border-color: #3c8dbc;
        }

        .vr-page-btn.current {
            background: #3c8dbc;
            color: #ffffff;
            border-color: #3c8dbc;
            font-weight: 600;
        }

        .vr-page-btn:disabled {
            color: #aaaaaa;
            background: #f9f9f9;
            border-color: #e4e7ed;
            cursor: default;
        }

        .vr-summary-box {
            margin-top: 14px;
            max-width: 480px;
            background: #ffffff;
            border: 1px solid #e4e7ed;
            border-radius: 3px;
            overflow: hidden;
        }

        .vr-summary-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            font-variant-numeric: tabular-nums;
        }

        .vr-summary-table tr {
            border-bottom: 1px solid #f0f2f5;
        }

        .vr-summary-table tr:last-child {
            border-bottom: none;
        }

        .vr-summary-table td {
            padding: 6px 12px;
        }

        .vr-sum-label {
            text-align: right;
            font-weight: 600;
            color: #003333;
            width: 55%;
            background: #f8fafc;
        }

        .vr-sum-val {
            text-align: left;
            font-weight: 700;
            color: #222222;
        }

        @media (max-width: 992px) {
            .vr-col-date-range { grid-column: span 12; }
            .vr-col-pop        { grid-column: span 4; }
            .vr-col-bill       { grid-column: span 4; }
            .vr-col-due-vat    { grid-column: span 4; }
            .vr-col-rcv        { grid-column: span 6; }
            .vr-col-done       { grid-column: span 6; }
            .vr-col-paytype    { grid-column: span 6; }
            .vr-col-acttype    { grid-column: span 6; }
        }

        @media (max-width: 640px) {
            .vr-card-body { padding: 8px; }
            .vr-col-date-range,
            .vr-col-pop,
            .vr-col-bill,
            .vr-col-due-vat,
            .vr-col-rcv,
            .vr-col-done,
            .vr-col-paytype,
            .vr-col-acttype { grid-column: span 12; }
            .vr-dt-search input { min-width: 140px; }
        }
    </style>

    <div class="vr-wrapper">
        <div class="vr-card">
            {{-- maXim #3c8dbc Card Header --}}
            <div class="vr-card-header">
                <div class="vr-header-title">
                    <i class="far fa-list-alt" aria-hidden="true"></i>
                    <span>Customer Payment Report</span>
                </div>

                <div class="vr-header-meta">
                    @if ($scopedSubscriber)
                        @php
                            $subBal = (float) $scopedSubscriber->balance;
                        @endphp
                        <span @class(['vr-bal-badge', 'vr-bal-pos' => $subBal >= 0, 'vr-bal-neg' => $subBal < 0])>
                            Balance: <b>{{ number_format($subBal, 2) }}</b>
                        </span>
                    @endif

                    <span class="vr-date-badge">
                        <i class="far fa-calendar-alt" aria-hidden="true"></i>
                        From <span style="color: #d4edda;">{{ $fromDate }}</span>
                        To <span style="color: #d4edda;">{{ $toDate }}</span>
                    </span>
                </div>
            </div>

            <div class="vr-card-body">
                {{-- maXim 12-Column Filter Panel --}}
                <div class="vr-filter-panel">
                    <div class="vr-filter-grid">
                        {{-- Row 1: Date Range (span 5) --}}
                        <div class="vr-col-date-range">
                            <div class="vr-date-group">
                                <div class="vr-field" style="flex: 1;">
                                    <label for="vr_from_date">From Date</label>
                                    <input id="vr_from_date" type="date" wire:model="fromDate" class="vr-input" />
                                </div>
                                <span class="vr-date-sep">to</span>
                                <div class="vr-field" style="flex: 1;">
                                    <label for="vr_to_date">To Date</label>
                                    <input id="vr_to_date" type="date" wire:model="toDate" class="vr-input" />
                                </div>
                                <button type="button" wire:click="applyFilters" class="vr-btn-go">Go</button>
                            </div>
                        </div>

                        {{-- POP (span 3) --}}
                        <div class="vr-col-pop vr-field">
                            <label for="vr_pop">POP</label>
                            <select id="vr_pop" wire:model.live="selectedPopId" class="vr-select">
                                <option value="">None selected</option>
                                @foreach ($report['pops'] as $pop)
                                    <option value="{{ $pop->id }}">{{ $pop->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Billing Cycle (span 2) --}}
                        <div class="vr-col-bill vr-field">
                            <label for="vr_bill_cycle">Billing Cycle</label>
                            <select id="vr_bill_cycle" wire:model.live="billCycle" class="vr-select">
                                <option value="">All Cycles</option>
                                @foreach ($report['billCycleDays'] as $day => $label)
                                    <option value="{{ $day }}">Day of {{ $day }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Show Due + Show VAT (span 2) --}}
                        <div class="vr-col-due-vat">
                            <div class="vr-due-vat-group">
                                <div class="vr-field" style="flex: 1;">
                                    <label for="vr_show_due">Show Due</label>
                                    <select id="vr_show_due" wire:model.live="showDue" class="vr-select">
                                        <option value="-1">NO</option>
                                        <option value="1">YES</option>
                                    </select>
                                </div>
                                <label class="vr-vat-toggle" for="vr_show_vat" title="Toggle VAT Amount column">
                                    <input id="vr_show_vat" type="checkbox" wire:model.live="showVat" />
                                    <span>Show VAT</span>
                                </label>
                            </div>
                        </div>

                        {{-- Row 2: Received By (span 3) --}}
                        <div class="vr-col-rcv vr-field">
                            <label for="vr_rcv_by">Received By</label>
                            <select id="vr_rcv_by" wire:model.live="receivedBy" class="vr-select">
                                <option value="">None selected</option>
                                @foreach ($report['cashAccounts'] as $account)
                                    <option value="{{ $account->name }}">{{ $account->name }} (Cash/Bank)</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Done By (span 3) --}}
                        <div class="vr-col-done vr-field">
                            <label for="vr_done_by">Done By</label>
                            <select id="vr_done_by" wire:model.live="doneBy" class="vr-select">
                                <option value="">All Users</option>
                                @foreach ($report['staffUsers'] as $staff)
                                    <option value="{{ $staff->name }}">{{ $staff->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Pay Type (span 3) --}}
                        <div class="vr-col-paytype vr-field">
                            <label for="vr_pay_type">Pay Type</label>
                            <select id="vr_pay_type" wire:model.live="payType" class="vr-select">
                                <option value="">All Pay Types</option>
                                <option value="credit">Credit</option>
                                <option value="cash">Cash</option>
                                <option value="return">Return</option>
                                <option value="discount">Discount</option>
                                <option value="adjustment">Adjustmnt</option>
                                <option value="deposit">Deposit</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        {{-- Action Type (span 3) --}}
                        <div class="vr-col-acttype vr-field">
                            <label for="vr_act_type">Action Type</label>
                            <select id="vr_act_type" wire:model.live="actionType" class="vr-select">
                                <option value="">All Action Types</option>
                                <option value="new_connection">New Connection</option>
                                <option value="recharge">Recharge</option>
                                <option value="payment_rcv">Payment RCV</option>
                                <option value="package_change">Package Change</option>
                                <option value="bill_cycle_change">Bill Cycle Change</option>
                                <option value="online_payment">Online Payment</option>
                                <option value="adjustment">Adjustment</option>
                                <option value="reconnect">Reconnect</option>
                                <option value="undo_recharge">Undo Recharge</option>
                                <option value="discount">Discount</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- DataTables Toolbar: Copy/Excel/CSV/PDF | Show N entries | Search --}}
                <div class="vr-dt-bar">
                    <div class="vr-dt-left">
                        <div class="vr-dt-buttons">
                            <button type="button" onclick="vrCopyTable()" class="vr-dt-btn">Copy</button>
                            <button type="button" onclick="vrExportCsv('customer_payments.xls')" class="vr-dt-btn">Excel</button>
                            <button type="button" onclick="vrExportCsv('customer_payments.csv')" class="vr-dt-btn">CSV</button>
                            <button type="button" onclick="window.print()" class="vr-dt-btn">PDF</button>
                        </div>

                        <label class="vr-dt-length">
                            Show
                            <select wire:model.live="perPage">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="-1">All</option>
                            </select>
                            entries
                        </label>
                    </div>

                    <label class="vr-dt-search">
                        Search:
                        <input type="search" wire:model.live.debounce.300ms="search" />
                    </label>
                </div>

                {{-- maXim Customer Payment Table --}}
                <div class="vr-table-wrap">
                    <table id="vr_payments_table" class="vr-table">
                        <thead>
                            <tr>
                                <th>Customer Name.</th>
                                <th>Customer Id</th>
                                <th wire:click="sortBy('payment_date')" style="cursor: pointer;">
                                    Pay Date {{ $sortColumn === 'payment_date' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}
                                </th>
                                <th class="vr-right" wire:click="sortBy('amount')" style="cursor: pointer;">
                                    Rcv. Amount {{ $sortColumn === 'amount' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}
                                </th>
                                <th class="vr-right">Total Bill</th>
                                @if ($showVat)
                                    <th class="vr-right">VAT Amount</th>
                                @endif
                                <th wire:click="sortBy('payment_method')" style="cursor: pointer;">Pay Type</th>
                                <th>Money Receipt</th>
                                <th>Remarks</th>
                                <th wire:click="sortBy('received_by')" style="cursor: pointer;">Recieved By</th>
                                <th>Pop Name</th>
                                <th>Entry By</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($payments as $payment)
                                @php
                                    $sub = $payment->subscriber;
                                    $isCreditRow = (bool) $payment->is_credit || strtolower((string) $payment->payment_method) === 'credit';
                                    $billAmt = (float) ($payment->invoice?->amount ?? $payment->amount);
                                    $rcvAmt = $isCreditRow ? null : (float) $payment->amount;
                                    $vatAmt = round($billAmt * 0.05, 2);
                                    $actionLabel = \App\Filament\Resources\PaymentResource\Pages\ListPayments::resolveActionLabel($payment);
                                @endphp
                                <tr>
                                    <td>
                                        @if ($sub)
                                            <a href="{{ \App\Filament\Resources\SubscriberResource::getUrl('view', ['record' => $sub], panel: $panelId) }}"
                                               target="_blank"
                                               class="vr-link">
                                                {{ $sub->pppoe_username ?: $sub->name }}
                                            </a>
                                        @else
                                            &nbsp;
                                        @endif
                                    </td>
                                    <td>{{ $sub?->customer_id ?? $sub?->id ?? '' }}</td>
                                    <td style="white-space: nowrap;">{{ $payment->payment_date?->format('Y-m-d H:i') }}</td>
                                    <td class="vr-right">{{ $rcvAmt !== null ? number_format($rcvAmt, 2) : '' }}</td>
                                    <td class="vr-right">{{ $billAmt > 0 ? number_format($billAmt, 2) : '' }}</td>
                                    @if ($showVat)
                                        <td class="vr-right">{{ number_format($vatAmt, 2) }}</td>
                                    @endif
                                    <td>{{ $isCreditRow ? 'Credit' : ucfirst(strtolower((string) $payment->payment_method)) }}</td>
                                    <td>
                                        @if ($payment->receipt_no)
                                            <a href="{{ route('payments.print', $payment) }}" target="_blank" class="vr-link">{{ $payment->receipt_no }}</a>
                                        @elseif ($payment->transaction_id)
                                            {{ $payment->transaction_id }}
                                        @endif
                                    </td>
                                    <td>{{ $payment->notes }}</td>
                                    <td>{{ $isCreditRow ? 'N/A' : ($payment->received_by ?: 'N/A') }}</td>
                                    <td>{{ $sub?->pop?->name ?? '' }}</td>
                                    <td>{{ $payment->received_by ?: 'Signal Icon' }}</td>
                                    <td style="white-space: nowrap;">
                                        <span>{{ $actionLabel }}</span>
                                        @if (\App\Filament\Resources\PaymentResource::canEdit($payment))
                                            <a href="{{ \App\Filament\Resources\PaymentResource::getUrl('edit', ['record' => $payment], panel: $panelId) }}"
                                               title="Edit Payment"
                                               class="vr-action-icon">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        @if (auth()->user()?->canUndoCustomerRecharge() && $actionLabel === 'Recharge')
                                            <button type="button"
                                                    wire:click="undoRecharge({{ $payment->id }})"
                                                    wire:confirm="Are you sure you want to undo this payment/recharge?"
                                                    title="Undo recharge"
                                                    class="vr-action-icon">
                                                <i class="fas fa-undo" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $showVat ? 13 : 12 }}" style="text-align: center; padding: 16px; color: #777777;">
                                        No data available in table
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td></td>
                                <td></td>
                                <td class="vr-right"><b>TOTAL</b></td>
                                <td class="vr-right"><b>{{ number_format($report['totalReceived'], 2) }}</b></td>
                                <td class="vr-right"><b>{{ number_format($report['totalBill'], 2) }}</b></td>
                                @if ($showVat)
                                    <td class="vr-right"><b>{{ number_format(round($report['totalBill'] * 0.05, 2), 2) }}</b></td>
                                @endif
                                <td></td>
                                <td></td>
                                <td><b>Discount:{{ number_format($report['totalDiscount'], 2) }}</b></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Footer Info + Pagination --}}
                <div class="vr-footer-bar">
                    <div class="vr-dt-info">
                        Showing {{ $payments->firstItem() ?? 0 }} to {{ $payments->lastItem() ?? 0 }} of {{ $payments->total() }} entries
                    </div>

                    <div class="vr-dt-paginate">
                        <button type="button"
                                class="vr-page-btn"
                                wire:click="goToReportPage({{ max(1, $payments->currentPage() - 1) }})"
                                @disabled($payments->onFirstPage())>
                            Previous
                        </button>

                        @for ($p = 1; $p <= max(1, $payments->lastPage()); $p++)
                            <button type="button"
                                    wire:click="goToReportPage({{ $p }})"
                                    @class(['vr-page-btn', 'current' => $p === $payments->currentPage()])>
                                {{ $p }}
                            </button>
                        @endfor

                        <button type="button"
                                class="vr-page-btn"
                                wire:click="goToReportPage({{ min($payments->lastPage(), $payments->currentPage() + 1) }})"
                                @disabled(! $payments->hasMorePages())>
                            Next
                        </button>
                    </div>
                </div>

                {{-- maXim 5-Row Summary Box --}}
                <div class="vr-summary-box">
                    <table class="vr-summary-table">
                        <tr>
                            <td class="vr-sum-label">Total Transactions :</td>
                            <td class="vr-sum-val">{{ number_format($report['totalTransactions']) }}</td>
                        </tr>
                        <tr>
                            <td class="vr-sum-label">Total Bill Amount :</td>
                            <td class="vr-sum-val">{{ number_format($report['totalBill'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="vr-sum-label">Total Received :</td>
                            <td class="vr-sum-val">{{ number_format($report['totalReceived'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="vr-sum-label">Total Discount :</td>
                            <td class="vr-sum-val">{{ number_format($report['totalDiscount'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="vr-sum-label">Total Return :</td>
                            <td class="vr-sum-val">{{ number_format($report['totalReturn'], 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function vrCopyTable() {
            const el = document.getElementById('vr_payments_table');
            if (!el) return;
            const lines = [];
            for (const row of el.rows) {
                const cells = [];
                for (const cell of row.cells) {
                    cells.push(cell.innerText.trim().replace(/\n/g, ' '));
                }
                lines.push(cells.join('\t'));
            }
            navigator.clipboard.writeText(lines.join('\n')).then(() => {
                alert('Customer Payment Report copied to clipboard!');
            });
        }

        function vrExportCsv(filename) {
            const el = document.getElementById('vr_payments_table');
            if (!el) return;
            const rows = [];
            for (const row of el.rows) {
                const cells = [];
                for (const cell of row.cells) {
                    const text = cell.innerText.trim().replace(/\n/g, ' ').replace(/"/g, '""');
                    cells.push('"' + text + '"');
                }
                rows.push(cells.join(','));
            }
            const link = document.createElement('a');
            link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(rows.join('\n'));
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</x-filament-panels::page>
