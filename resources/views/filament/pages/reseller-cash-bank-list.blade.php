<x-filament-panels::page>
    <section class="reseller-cash-list" aria-labelledby="cash-balance-heading">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px;">
            <h1 id="cash-balance-heading" style="margin: 0;">Cash Balance List</h1>
            @if (\App\Filament\Resources\CashBankAccountResource::canCreate())
                <a href="{{ \App\Filament\Resources\CashBankAccountResource::getUrl('create') }}"
                   style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: #17a2b8; color: #ffffff; border-radius: 4px; font-size: 13px; font-weight: 700; text-decoration: none;">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Add Bank / Cash
                </a>
            @endif
        </div>
        <div class="reseller-cash-list-overflow">
            <table role="table" class="mobile-card-table">
                <colgroup>
                    <col style="width: {{ $showCashIn ? '28%' : '33.2%' }}">
                    <col style="width: {{ $showCashIn ? '18%' : '19.2%' }}">
                    <col style="width: {{ $showCashIn ? '12%' : '14.9%' }}">
                    @if ($showCashIn)
                        <col style="width: 12%">
                    @endif
                    <col style="width: {{ $showCashIn ? '12%' : '15%' }}">
                    <col style="width: {{ $showCashIn ? '18%' : '17.7%' }}">
                </colgroup>
                <thead role="rowgroup">
                    <tr role="row">
                        @foreach (['Name', 'Balance', 'Transfer', ...($showCashIn ? ['Cash IN'] : []), 'Expense', 'Cash Limit'] as $column)
                            <th role="columnheader" scope="col">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @forelse ($accounts as $account)
                        <tr role="row">
                            <td role="cell">
                                {{ $account->name }}
                                @if ($account->is_default)
                                    <span style="display: inline-block; margin-left: 4px; padding: 1px 6px; font-size: 10px; font-weight: 700; border-radius: 3px; background: #e2e8f0; color: #334155;">Default</span>
                                @endif
                                @if ($showLedger)
                                    <a href="{{ \App\Filament\Resources\CashBankAccountResource::getUrl('ledger', ['record' => $account]) }}">ledger</a>
                                @endif
                            </td>
                            <td role="cell" data-mobile-label="Balance" class="cash-amount">{{ number_format((float) $account->current_balance, 2) }}</td>
                            <td role="cell" data-mobile-label="Transfer" data-mobile-action>
                                @if ($withdrawable->has($account->id))
                                    <a class="cash-list-action" aria-label="Cash Transfer" title="Cash Transfer"
                                       href="{{ \App\Filament\Resources\CashBankAccountResource::getUrl('entry', ['operation' => 'transfer', 'account' => $account->id]) }}">
                                        <i class="fa-solid fa-shuffle" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </td>
                            @if ($showCashIn)
                                <td role="cell" data-mobile-label="Cash in" data-mobile-action>
                                    @if ($depositable->has($account->id))
                                        <a class="cash-list-action" aria-label="Cash IN" title="Cash IN"
                                           href="{{ \App\Filament\Resources\CashBankAccountResource::getUrl('entry', ['operation' => 'cash-in', 'account' => $account->id]) }}">
                                            <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                </td>
                            @endif
                            <td role="cell" data-mobile-label="Expense" data-mobile-action>
                                @if ($withdrawable->has($account->id))
                                    <a class="cash-list-action" aria-label="Expense Entry" title="Expense Entry"
                                       href="{{ \App\Filament\Resources\CashBankAccountResource::getUrl('entry', ['operation' => 'expense', 'account' => $account->id]) }}">
                                        <i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </td>
                            <td role="cell" data-mobile-label="Cash limit" class="cash-amount">
                                {{ number_format((float) $account->cash_limit, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr role="row"><td role="cell" colspan="{{ $showCashIn ? 6 : 5 }}">No cash or bank accounts.</td></tr>
                    @endforelse
                </tbody>
                <tfoot role="rowgroup">
                    <tr role="row">
                        <th scope="row">TOTAL:</th>
                        <td role="cell" data-mobile-label="Balance" class="cash-amount">{{ number_format((float) $accounts->sum('current_balance'), 2) }}</td>
                        <td role="cell" data-mobile-empty></td>
                        @if ($showCashIn)
                            <td role="cell" data-mobile-empty></td>
                        @endif
                        <td role="cell" data-mobile-empty></td>
                        <td role="cell" data-mobile-label="Cash limit" class="cash-amount">{{ number_format((float) $accounts->sum('cash_limit'), 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</x-filament-panels::page>
