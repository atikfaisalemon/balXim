<x-filament-panels::page>
    <div class="zone-customer-summary flex flex-col gap-2">
        <p class="mobile-only mobile-scroll-hint">Swipe to see more columns.</p>
        {{ $this->table }}

        <p class="text-xs text-gray-500 dark:text-gray-400" role="status">
            {{ trans_choice('{0} No zones shown|{1} 1 zone shown|[2,*] :count zones shown', $this->getTableRecords()->count()) }}
        </p>
    </div>

    <style>
        .zone-customer-summary .fi-ta-ctn {
            border-radius: .75rem !important;
            box-shadow: none !important;
        }

        .zone-customer-summary .fi-ta-header-ctn {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .5rem 1rem;
            padding: .75rem 1rem;
        }

        .zone-customer-summary .fi-ta-header-toolbar {
            border: 0;
            padding: 0;
        }

        .zone-customer-summary .fi-ta-content {
            max-height: 65vh;
            overflow: auto;
        }

        .zone-customer-summary .fi-ta-table thead {
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .zone-customer-summary .fi-ta-table thead th {
            background: #26374d !important;
            border-color: #36495f !important;
            text-transform: none !important;
            letter-spacing: normal !important;
            padding: .5rem .625rem !important;
        }

        .zone-customer-summary .fi-ta-table thead th:nth-child(2) {
            min-width: 11rem;
        }

        .zone-customer-summary .fi-ta-cell {
            padding: 0 !important;
            font-variant-numeric: tabular-nums;
        }

        .zone-customer-summary .fi-ta-text {
            padding: .375rem .625rem;
        }

        .zone-customer-summary .fi-ta-actions-cell > div {
            padding: .375rem .625rem;
        }

        .zone-customer-summary .fi-ta-summary-row > td {
            background: #eaf1f8 !important;
            font-weight: 700;
        }

        .dark .zone-customer-summary .fi-ta-summary-row > td {
            background: #20324a !important;
        }

        @media (max-width: 639px) {
            .zone-customer-summary .fi-ta-header-toolbar,
            .zone-customer-summary .fi-ta-search-field {
                width: 100%;
            }

            .zone-customer-summary .fi-ta-header-toolbar > :last-child {
                flex: 1;
            }
        }
    </style>
</x-filament-panels::page>
