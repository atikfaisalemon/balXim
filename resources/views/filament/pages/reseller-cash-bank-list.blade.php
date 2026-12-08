<x-filament-panels::page>
    <section class="reseller-cash-list" aria-labelledby="cash-balance-heading">
        <h1 id="cash-balance-heading">Cash Balance List</h1>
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
