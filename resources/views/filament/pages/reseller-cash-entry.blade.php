<x-filament-panels::page>
    @php
        $voucher = $operation === 'voucher';
        $transfer = $operation === 'transfer';
        $cashIn = $operation === 'cash-in';
        $debitTypes = $transfer ? ['cash' => 'Cash/Bank'] : [
            ...($voucher ? ['cash' => 'Cash/Bank', 'asset' => 'Asset'] : []),
            'expense' => 'Expense',
            'cogs' => 'Cost of Sales',
        ];
        if ($voucher && ($data['credit_type'] ?? '') === 'source') {
            $debitTypes = ['cash' => 'Cash/Bank'];
        }
    @endphp
    <form class="reseller-cash-entry" wire:submit="{{ $review || $cashIn ? 'postEntry' : 'reviewEntry' }}">
        <fieldset>
            <legend>{{ $this->getTitle() }}</legend>

            @if (! $review)
                <div class="cash-form-grid {{ $voucher ? 'cash-form-voucher' : '' }}">
                    @if ($voucher)
                        <label for="cash-credit-type">* From/Credit:</label>
                        <select id="cash-credit-type" wire:model.live="data.credit_type">
                            <option value="">Select</option>
                            <option value="cash">Cash/Bank</option>
                            <option value="source">Income / Source</option>
                        </select>
                        <label for="cash-debit-type">* To/Debit:</label>
                        <select id="cash-debit-type" wire:model.live="data.debit_type" wire:key="debit-type-{{ $data['credit_type'] }}">
                            <option value="">Select</option>
                            @foreach ($debitTypes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <label for="cash-from">* Account (from):</label>
                        <select id="cash-from" wire:model="data.from" wire:key="from-{{ $data['credit_type'] }}">
                            <option value="">Select</option>
                            @foreach ($fromOptions as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    @elseif ($cashIn)
                        <label for="cash-from">* From:</label>
                        <select id="cash-from" wire:model="data.from" required>
                            <option value="">Select</option>
                            @foreach ($fromOptions as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        <span>To:</span>
                        <span>{{ $fixedAccount->name }}</span>
                    @else
                        <span>From:</span>
                        <span>{{ $fixedAccount->name }}{{ $transfer ? '' : ' (Cash/Bank)' }}</span>
                        @unless ($transfer)
                            <label for="cash-debit-type">* To:</label>
                            <select id="cash-debit-type" wire:model.live="data.debit_type">
                                <option value="">Select</option>
                                @foreach ($debitTypes as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        @endunless
                    @endif

                    @unless ($cashIn)
                        <label for="cash-to">{{ $voucher ? '* Account (To):' : ($transfer ? '* To:' : '* Purpose:') }}</label>
                        <select id="cash-to" wire:model="data.to" wire:key="to-{{ $data['debit_type'] }}">
                            <option value="">Select</option>
                            @foreach ($toOptions as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    @endunless

                    <label for="cash-amount">* Amount:</label>
                    <input id="cash-amount" type="number" min="0.01" step="0.01" wire:model="data.amount" required>
                    <label for="cash-date">* Transaction Date:</label>
                    <input id="cash-date" type="datetime-local" wire:model="data.date" required>
                    <label for="cash-description">{{ $voucher ? 'Description:' : '* Description:' }}</label>
                    <textarea id="cash-description" wire:model="data.description" @if (! $voucher) placeholder="insert text here" required @endif></textarea>
                </div>
            @else
                <dl class="cash-form-grid">
                    <dt>From/Credit:</dt>
                    <dd>{{ ($cashIn ? null : $fixedAccount?->name) ?? ($fromOptions[$review['from'] ?? null] ?? '') }}</dd>
                    <dt>To/Debit:</dt>
                    <dd>{{ $cashIn ? $fixedAccount->name : ($toOptions[$review['to']] ?? '') }}</dd>
                    <dt>Amount:</dt>
                    <dd>{{ number_format((float) $review['amount'], 2) }}</dd>
                    <dt>Transaction Date:</dt>
                    <dd>{{ str_replace('T', ' ', $review['date']) }}</dd>
                    <dt>Description:</dt>
                    <dd>{{ $review['description'] ?? '' }}</dd>
                </dl>
            @endif

            @if ($errors->any())
                <ul class="cash-form-errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <div class="cash-form-buttons">
                @if ($review)
                    <button type="button" wire:click="backToEntry" wire:loading.attr="disabled">Back</button>
                @endif
                <button type="submit" wire:loading.attr="disabled">{{ $review || $cashIn ? 'Submit' : 'Next' }}</button>
            </div>
        </fieldset>
    </form>
</x-filament-panels::page>
