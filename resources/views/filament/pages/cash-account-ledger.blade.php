<x-filament-panels::page>
    <section class="cash-account-ledger" aria-labelledby="account-ledger-heading">
        <h1 id="account-ledger-heading">Ledger Report</h1>
        <form class="ledger-filters" wire:submit="applyFilters">
            <label>Voucher Type:
                <select wire:model="draft.voucher_type">
                    @foreach ($voucherTypes as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Account:
                <select wire:model="draft.counter_account">
                    @foreach ($this->counterAccounts as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="ledger-date-range">
                <label>From: <input type="date" wire:model="draft.from" required></label>
                <label>to <input type="date" wire:model="draft.to" required></label>
                <button type="submit" wire:loading.attr="disabled">Go</button>
            </div>
        </form>
        @if ($errors->any())
            <ul class="ledger-errors" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <div class="ledger-context">
            <div>Date Range : {{ $filters['from'] }} To {{ $filters['to'] }}</div>
            <div>Account : {{ $account->name }}</div>
            @if ($account->user)
                <div>User : {{ $account->user->name }}@if ($account->user->username) ({{ $account->user->username }})@endif</div>
            @endif
        </div>

        <div class="ledger-grid" wire:key="ledger-{{ md5(serialize([$filters, $report])) }}"
             x-data="{
                rows: @js($report['entries']),
                columns: @js(array_values($columns)),
                keys: @js(array_keys($columns)),
                search: '',
                size: 100,
                page: 1,
                sortKey: '',
                direction: 1,
                printing: false,
                copyStatus: '',
                get filtered() {
                    let term = this.search.trim().toLowerCase();
                    let rows = this.rows.filter(row => !term || Object.values(row).join(' ').toLowerCase().includes(term));
                    if (!this.sortKey) return rows;
                    return rows.sort((a, b) => {
                        let first = a[this.sortKey] ?? '';
                        let second = b[this.sortKey] ?? '';
                        return this.direction * (typeof first === 'number' ? first - second : String(first).localeCompare(String(second)));
                    });
                },
                get pageCount() { return this.size ? Math.max(1, Math.ceil(this.filtered.length / this.size)) : 1; },
                get start() { return this.size ? (this.page - 1) * this.size : 0; },
                get end() { return this.size ? Math.min(this.start + this.size, this.filtered.length) : this.filtered.length; },
                get visible() { return this.printing ? this.filtered : this.filtered.slice(this.start, this.end); },
                sort(key) {
                    this.direction = this.sortKey === key ? -this.direction : 1;
                    this.sortKey = key;
                    this.page = 1;
                },
                money(value) { return Number(value).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); },
                async copy() {
                    const rows = [this.columns, ...this.filtered.map(row => this.keys.map(key => {
                        let value = row[key] ?? '';
                        return /^[\s]*[=+@-]/.test(String(value)) ? (&quot;'&quot; + value) : String(value);
                    }))];
                    try {
                        await navigator.clipboard.writeText(rows.map(row => row.map(value => value.replace(/[\t\r\n]/g, ' ')).join('\t')).join('\n'));
                        this.copyStatus = 'Copied';
                    } catch {
                        this.copyStatus = 'Could not copy the report';
                    }
                },
                printReport() {
                    this.printing = true;
                    this.$nextTick(() => window.print());
                }
             }"
             @afterprint.window="printing = false">
            <div class="ledger-controls">
                <div class="ledger-export">
                    <button type="button" @click="copy()">Copy</button>
                    <a :href="@js(route('cash-accounts.ledger.export', ['account' => $account->id, 'format' => 'csv', ...$filters])) + '&amp;search=' + encodeURIComponent(search.trim().slice(0, 120))">CSV</a>
                    <a :href="@js(route('cash-accounts.ledger.export', ['account' => $account->id, 'format' => 'xlsx', ...$filters])) + '&amp;search=' + encodeURIComponent(search.trim().slice(0, 120))">Excel</a>
                    <button type="button" @click="printReport()">PDF</button>
                    <span x-text="copyStatus" role="status"></span>
                </div>

                <div class="ledger-search">
                    <label>Show
                        <select x-model.number="size" @change="page = 1">
                            <option value="100">100</option>
                            <option value="200">200</option>
                            <option value="1000">1,000</option>
                            <option value="0">All</option>
                        </select> entries
                    </label>
                    <label>Search: <input type="search" x-model="search" @input="page = 1" maxlength="120"></label>
                </div>
            </div>

            <div class="ledger-table-overflow">
                <table>
                    <thead>
                        <tr class="ledger-balance-header">
                            <td colspan="2"></td>
                            <td>Account:</td>
                            <td>{{ $account->name }} Balance[BDT] = {{ number_format((float) $account->current_balance, 2) }}</td>
                            <td colspan="3"></td>
                        </tr>
                        <tr>
                            @foreach ($columns as $key => $label)
                                <th scope="col" :aria-sort="sortKey === @js($key) ? (direction === 1 ? 'ascending' : 'descending') : 'none'">
                                    <button type="button" @click="sort(@js($key))">{{ $label }}
                                        <span aria-hidden="true" x-text="sortKey === @js($key) ? (direction === 1 ? '↑' : '↓') : '↕'"></span>
                                    </button>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, index) in visible" :key="index">
                            <tr>
                                @foreach (array_keys($columns) as $key)
                                    @if (in_array($key, ['debit', 'credit', 'balance'], true))
                                        <td class="ledger-amount" x-text="money(row[@js($key)])"></td>
                                    @else
                                        <td x-text="row[@js($key)]"></td>
                                    @endif
                                @endforeach
                            </tr>
                        </template>
                        <tr x-show="filtered.length === 0"><td colspan="7">No entries found.</td></tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2"></td>
                            <th colspan="4" scope="row">Opening Balance</th>
                            <td class="ledger-amount">{{ number_format($report['opening_balance'], 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="2"></td>
                            <th colspan="2" scope="row">TOTAL</th>
                            <td class="ledger-amount">{{ number_format($report['total_debit'], 2) }}</td>
                            <td class="ledger-amount">{{ number_format($report['total_credit'], 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="ledger-pagination">
                <span role="status" x-text="`Showing ${filtered.length ? start + 1 : 0} to ${end} of ${filtered.length} entries`"></span>
                <div>
                    <button type="button" :disabled="page <= 1" @click="page--">Previous</button>
                    <button type="button" :disabled="page >= pageCount" @click="page++">Next</button>
                </div>
            </div>
        </div>
    </section>
</x-filament-panels::page>
