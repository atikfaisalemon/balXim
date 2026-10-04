<x-filament-widgets::widget>
<div x-data="{ search: '' }" class="w-full bg-white dark:bg-gray-900 rounded-lg p-3 shadow-sm border border-gray-200 dark:border-gray-800 font-sans text-xs">
<script>
window.copyMaximMatrixTable = function() {
    const el = document.getElementById('maxim_matrix_table');
    if (!el) return;
    let text = '';
    for (let row of el.rows) {
        let rowText = [];
        for (let cell of row.cells) {
            rowText.push(cell.innerText.trim().replace(/\n/g, ' '));
        }
        text += rowText.join('\t') + '\n';
    }
    navigator.clipboard.writeText(text).then(() => {
        alert('Table copied to clipboard!');
    });
};
window.exportMaximMatrixCsv = function() {
    const el = document.getElementById('maxim_matrix_table');
    if (!el) return;
    let csv = [];
    for (let row of el.rows) {
        let rowData = [];
        for (let cell of row.cells) {
            let cellText = cell.innerText.trim().replace(/\n/g, ' ').replace(/"/g, '""');
            rowData.push('"' + cellText + '"');
        }
        csv.push(rowData.join(','));
    }
    let csvContent = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv.join('\n'));
    let link = document.createElement('a');
    link.setAttribute('href', csvContent);
    link.setAttribute('download', 'listicustomers_summary.csv');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};
</script>

    <!-- Top: Select Owner Box (Matches maXim #FFCC66 Card) -->
    <div style="width: 100%; max-width: 440px; margin: 0 auto 16px auto; border: 1px solid #e0c068; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.06); background-color: #ffffff;">
        <div style="background: linear-gradient(180deg, #ffd573 0%, #fcbe42 100%); border-bottom: 1px solid #dfa832; padding: 8px 16px; text-align: center; font-weight: 700; color: #1e293b; font-size: 13.5px; letter-spacing: 0.3px;">
            Select Owner
        </div>
        <div style="background-color: #f8f9fa; padding: 12px 16px; text-align: center;">
            <div style="position: relative; width: 100%;">
                <select wire:change="selectOwner($event.target.value)" style="width: 100%; height: 38px; padding: 6px 36px 6px 14px; border: 1px solid #ced4da; border-radius: 5px; font-size: 13px; color: #1e293b; background-color: #ffffff; font-weight: 500; cursor: pointer; outline: none; box-shadow: 0 1px 2px rgba(0,0,0,0.04); appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: url(&quot;data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e&quot;); background-position: right 12px center; background-repeat: no-repeat; background-size: 16px 16px;">
                    <option value="">-- Select Owner --</option>
                    @foreach($owners as $owner)
                        <option value="{{ $owner->id }}" @selected($selectedOwner == $owner->id)>{{ $owner->owner_label ?? $owner->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- Green Company Branding (#009900) -->
    <div style="text-align: center; margin-bottom: 10px;">
        <span style="color: #009900; font-size: 22px; font-weight: bold; letter-spacing: 0.5px;">{{ $displayName ?? 'Signal Icon' }}</span>
    </div>

    <!-- Active Filter Indicator Banner -->
    @if($activeFilterLabel)
        <div style="margin-bottom: 10px; padding: 7px 14px; background-color: #e0f2fe; border: 1px solid #7dd3fc; border-radius: 4px; display: flex; align-items: center; justify-content: space-between;">
            <div style="font-size: 12px; color: #0369a1; font-weight: 600;">
                Filtering Customer List: <span>{{ $activeFilterLabel }}</span>
            </div>
            <button type="button" wire:click="clearFilter" style="background-color: #0284c7; color: #ffffff; border: none; padding: 4px 12px; border-radius: 3px; font-size: 11px; font-weight: bold; cursor: pointer;">
                ✖ Show All Customers
            </button>
        </div>
    @endif

    <!-- DataTables Action Row: [⬅] [Copy] [Excel] [CSV] [PDF] & Search -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
        <div style="display: inline-flex; align-items: center; gap: 6px;">
            @if(!empty(array_filter($expandedPops)))
                <button type="button" wire:click="collapseAllPops" title="Back to Summary" style="padding: 4px 10px; border: 1px solid #aaa; background: #fff; border-radius: 3px; cursor: pointer; color: #333; font-weight: bold; display: inline-flex; align-items: center; gap: 4px;">
                    <i class="fa fa-arrow-left"></i>
                </button>
            @endif
            <div style="display: inline-flex; border: 1px solid #aaa; border-radius: 3px; overflow: hidden; background: #fff;">
                <button type="button" onclick="window.copyMaximMatrixTable()" style="background: #fdfdfd; border: none; border-right: 1px solid #ccc; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">Copy</button>
                <button type="button" onclick="window.exportMaximMatrixCsv()" style="background: #fdfdfd; border: none; border-right: 1px solid #ccc; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">Excel</button>
                <button type="button" onclick="window.exportMaximMatrixCsv()" style="background: #fdfdfd; border: none; border-right: 1px solid #ccc; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">CSV</button>
                <button type="button" onclick="window.print()" style="background: #fdfdfd; border: none; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">PDF</button>
            </div>
        </div>
        <div style="display: flex; align-items: center;">
            <span style="font-size: 12px; color: #333; margin-right: 4px; font-weight: 500;">Search:</span>
            <input type="text" x-model="search" placeholder="" style="border: 1px solid #aaa; border-radius: 3px; padding: 3px 8px; font-size: 12px; width: 170px; outline: none; background: #fff; color: #222;">
        </div>
    </div>

    <!-- Matrix Summary Table (Exact maXim style) -->
    <div style="width: 100%; overflow-x: auto; border: 1px solid #c8d1d9; border-radius: 2px;">
        <table id="maxim_matrix_table" style="width: 100%; border-collapse: collapse; min-width: 1100px; text-align: left; font-size: 12px;">
            <thead>
                <tr style="background-color: #17a2b8; color: #ffffff; font-weight: bold; border-bottom: 1px solid #138496;">
                    <th style="padding: 7px 8px; text-align: left; border: 1px solid #117a8b; white-space: nowrap;">
                        POP/AREA <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 4px; text-align: center; border: 1px solid #117a8b; width: 32px;">
                        <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 6px; text-align: center; border: 1px solid #117a8b; white-space: nowrap;">
                        Bill <br> Cycle
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        Total <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: center; border: 1px solid #117a8b; white-space: nowrap;">
                        _ OK _ <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        Online <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        Unpaid <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        Expired <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        Expired <br>(unlocked) <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        FREE <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        Locked <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        NO NID <br>Blocked <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        Grace <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        Unverifed <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                    <th style="padding: 7px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;">
                        Disabled <span style="font-size: 10px; opacity: 0.85;">↑ ↓</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr x-show="!search || '{{ strtolower($row['name']) }}'.includes(search.toLowerCase())"
                        style="background-color: #ffffff; border-bottom: 1px solid #dee2e6;">
                        
                        <!-- POP/AREA Link -->
                        <td style="padding: 6px 8px; border: 1px solid #dee2e6; white-space: nowrap;">
                            <a href="javascript:void(0)" wire:click="applyFilter('all', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['name'] }}
                            </a>
                        </td>

                        <!-- [+] Expand Button (fa-plus-square / fa-minus-square) -->
                        <td style="padding: 6px 4px; text-align: center; border: 1px solid #dee2e6; width: 32px;">
                            <button type="button" wire:click="togglePopExpand({{ $row['id'] }})" title="Click here to show Billing Dates" style="background: none; border: none; cursor: pointer; padding: 0; color: #007bff; display: inline-flex; align-items: center; justify-content: center;">
                                @if(!empty($row['is_expanded']))
                                    <!-- fa-minus-square SVG -->
                                    <svg style="width: 15px; height: 15px; fill: currentColor;" viewBox="0 0 448 512">
                                        <path d="M400 32H48C21.5 32 0 53.5 0 80v352c0 26.5 21.5 48 48 48h352c26.5 0 48-21.5 48-48V80c0-26.5-21.5-48-48-48zM316 284H132c-6.6 0-12-5.4-12-12v-32c0-6.6 5.4-12 12-12h184c6.6 0 12 5.4 12 12v32c0 6.6-5.4 12-12 12z"/>
                                    </svg>
                                @else
                                    <!-- fa-plus-square SVG -->
                                    <svg style="width: 15px; height: 15px; fill: currentColor;" viewBox="0 0 448 512">
                                        <path d="M400 32H48C21.5 32 0 53.5 0 80v352c0 26.5 21.5 48 48 48h352c26.5 0 48-21.5 48-48V80c0-26.5-21.5-48-48-48zm-32 252c0 6.6-5.4 12-12 12h-92v92c0 6.6-5.4 12-12 12h-56c-6.6 0-12-5.4-12-12v-92H92c-6.6 0-12-5.4-12-12v-56c0-6.6 5.4-12 12-12h92v-92c0-6.6 5.4-12 12-12h56c6.6 0 12 5.4 12 12v92h92c6.6 0 12 5.4 12 12v56z"/>
                                    </svg>
                                @endif
                            </button>
                        </td>

                        <!-- Bill Cycle -->
                        <td style="padding: 6px 6px; text-align: center; border: 1px solid #dee2e6; color: #333;">
                            {{ $row['bill_cycle'] }}
                        </td>

                        <!-- Total -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6; color: #111;">
                            {{ $row['total'] }}
                        </td>

                        <!-- _ OK _ -->
                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6;">
                            <a href="javascript:void(0)" wire:click="applyFilter('ok', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['ok'] }}
                            </a>
                        </td>

                        <!-- Online -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6; color: #111;">
                            {{ $row['online'] }}
                        </td>

                        <!-- Unpaid -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6;">
                            <a href="javascript:void(0)" wire:click="applyFilter('unpaid', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['unpaid'] }}
                            </a>
                        </td>

                        <!-- Expired -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6;">
                            <a href="javascript:void(0)" wire:click="applyFilter('expired', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['expired'] }}
                            </a>
                        </td>

                        <!-- Expired (unlocked) -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6;">
                            <a href="javascript:void(0)" wire:click="applyFilter('expired_unlocked', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['expired_unlocked'] }}
                            </a>
                        </td>

                        <!-- FREE -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6;">
                            <a href="javascript:void(0)" wire:click="applyFilter('free', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['free'] }}
                            </a>
                        </td>

                        <!-- Locked -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6;">
                            <a href="javascript:void(0)" wire:click="applyFilter('locked', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['locked'] }}
                            </a>
                        </td>

                        <!-- NO NID Blocked -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6;">
                            <a href="javascript:void(0)" wire:click="applyFilter('no_nid', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['no_nid'] }}
                            </a>
                        </td>

                        <!-- Grace -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6;">
                            <a href="javascript:void(0)" wire:click="applyFilter('grace', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['grace'] }}
                            </a>
                        </td>

                        <!-- Unverifed -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6;">
                            <a href="javascript:void(0)" wire:click="applyFilter('unverified', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['unverified'] }}
                            </a>
                        </td>

                        <!-- Disabled -->
                        <td style="padding: 6px 8px; text-align: right; border: 1px solid #dee2e6;">
                            <a href="javascript:void(0)" wire:click="applyFilter('disabled', {{ $row['id'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                {{ $row['disabled'] }}
                            </a>
                        </td>
                    </tr>

                    <!-- Expanded Bill Cycle Breakdown Rows (Matches maXim listicustomers0) -->
                    @if(!empty($row['is_expanded']) && !empty($row['cycles']))
                        @foreach($row['cycles'] as $cycle)
                            <tr style="background-color: #fafafa; border-bottom: 1px solid #e0e0e0;">
                                <!-- Column 0: POP/AREA Name Link -->
                                <td style="padding: 5px 8px 5px 18px; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('all', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $row['name'] }}
                                    </a>
                                </td>

                                <!-- Column 1: [ ] Button (Open in new tab like maXim) -->
                                <td style="padding: 5px 4px; text-align: center; border: 1px solid #dee2e6;">
                                    <a href="{{ route('filament.admin.resources.subscribers.index', ['matrixPopId' => $row['id'], 'matrixBillCycle' => $cycle['day_num']]) }}" target="_blank" title="Open customer list in new tab" style="color: #0044cc; text-decoration: underline; font-weight: bold; font-family: monospace; font-size: 11px;">
                                        [.]
                                    </a>
                                </td>

                                <!-- Column 2: Bill Cycle Day (e.g. 1, 5, 10) -->
                                <td style="padding: 5px 6px; text-align: center; border: 1px solid #dee2e6; font-weight: bold; color: #111;">
                                    {{ $cycle['day'] }}
                                </td>

                                <!-- Column 3: Total -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6; color: #111;">
                                    {{ $cycle['total'] }}
                                </td>

                                <!-- Column 4: _ OK _ -->
                                <td style="padding: 5px 8px; text-align: center; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('ok', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $cycle['ok'] }}
                                    </a>
                                </td>

                                <!-- Column 5: Online -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6; color: #111;">
                                    {{ $cycle['online'] }}
                                </td>

                                <!-- Column 6: Unpaid -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('unpaid', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $cycle['unpaid'] }}
                                    </a>
                                </td>

                                <!-- Column 7: Expired -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('expired', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $cycle['expired'] }}
                                    </a>
                                </td>

                                <!-- Column 8: Expired (unlocked) -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('expired_unlocked', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $cycle['expired_unlocked'] }}
                                    </a>
                                </td>

                                <!-- Column 9: FREE -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('free', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $cycle['free'] }}
                                    </a>
                                </td>

                                <!-- Column 10: Locked -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('locked', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $cycle['locked'] }}
                                    </a>
                                </td>

                                <!-- Column 11: NO NID Blocked -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('no_nid', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $cycle['no_nid'] }}
                                    </a>
                                </td>

                                <!-- Column 12: Grace -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('grace', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $cycle['grace'] }}
                                    </a>
                                </td>

                                <!-- Column 13: Unverifed -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('unverified', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $cycle['unverified'] }}
                                    </a>
                                </td>

                                <!-- Column 14: Disabled -->
                                <td style="padding: 5px 8px; text-align: right; border: 1px solid #dee2e6;">
                                    <a href="javascript:void(0)" wire:click="applyFilter('disabled', {{ $row['id'] }}, {{ $cycle['day_num'] }})" style="color: #0044cc; text-decoration: underline; font-weight: 500;">
                                        {{ $cycle['disabled'] }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                @empty
                    <tr>
                        <td colspan="15" style="padding: 12px; text-align: center; color: #64748b;">
                            No POP / area records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>

            <!-- Grand Total Row (#B0E0E6 PowderBlue) -->
            <tfoot>
                <tr style="background-color: #B0E0E6; color: #000000; font-weight: bold; border-top: 2px solid #8fc9d3; border-bottom: 1px solid #8fc9d3;">
                    <td style="padding: 6px 8px; border: 1px solid #99c2cb;"></td>
                    <td style="padding: 6px 4px; border: 1px solid #99c2cb;"></td>
                    <td style="padding: 6px 6px; text-align: center; border: 1px solid #99c2cb; white-space: nowrap; line-height: 1.2;">
                        <b>Grand<br>Total:</b>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('all')" style="color: #000; text-decoration: none; font-weight: bold;">
                            {{ $grandTotal['total'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: center; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('ok')" style="color: #0044cc; text-decoration: underline; font-weight: bold;">
                            {{ $grandTotal['ok'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('online')" style="color: #000; text-decoration: none; font-weight: bold;">
                            {{ $grandTotal['online'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('unpaid')" style="color: #0044cc; text-decoration: underline; font-weight: bold;">
                            {{ $grandTotal['unpaid'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('expired')" style="color: #0044cc; text-decoration: underline; font-weight: bold;">
                            {{ $grandTotal['expired'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('expired_unlocked')" style="color: #0044cc; text-decoration: underline; font-weight: bold;">
                            {{ $grandTotal['expired_unlocked'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('free')" style="color: #0044cc; text-decoration: underline; font-weight: bold;">
                            {{ $grandTotal['free'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('locked')" style="color: #0044cc; text-decoration: underline; font-weight: bold;">
                            {{ $grandTotal['locked'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('no_nid')" style="color: #0044cc; text-decoration: underline; font-weight: bold;">
                            {{ $grandTotal['no_nid'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('grace')" style="color: #0044cc; text-decoration: underline; font-weight: bold;">
                            {{ $grandTotal['grace'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('unverified')" style="color: #0044cc; text-decoration: underline; font-weight: bold;">
                            {{ $grandTotal['unverified'] }}
                        </a>
                    </td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #99c2cb;">
                        <a href="javascript:void(0)" wire:click="applyFilter('disabled')" style="color: #0044cc; text-decoration: underline; font-weight: bold;">
                            {{ $grandTotal['disabled'] }}
                        </a>
                    </td>
                </tr>

                <!-- Repeating Header Footer Row (bg-info #17a2b8) -->
                <tr style="background-color: #17a2b8; color: #ffffff; font-weight: bold; border-top: 1px solid #138496;">
                    <td style="padding: 6px 8px; text-align: left; border: 1px solid #117a8b;"><b>POP/AREA</b></td>
                    <td style="padding: 6px 4px; text-align: center; border: 1px solid #117a8b;"></td>
                    <td style="padding: 6px 6px; text-align: center; border: 1px solid #117a8b; white-space: nowrap;"><b>Bill<br>Cycle</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b;"><b>Total</b></td>
                    <td style="padding: 6px 8px; text-align: center; border: 1px solid #117a8b;"><b>_ OK _</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b;"><b>Online</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b;"><b>Unpaid</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b;"><b>Expired</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;"><b>Expired<br>(unlocked)</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b;"><b>FREE</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b;"><b>Locked</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b; white-space: nowrap;"><b>NO NID<br>Blocked</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b;"><b>Grace</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b;"><b>Unverifed</b></td>
                    <td style="padding: 6px 8px; text-align: right; border: 1px solid #117a8b;"><b>Disabled</b></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Bottom: Showing 1 to X of X entries -->
    <div style="margin-top: 8px; font-size: 12px; color: #555;">
        Showing 1 to {{ $totalEntries }} of {{ $totalEntries }} entries
    </div>
</div>
</x-filament-widgets::widget>
