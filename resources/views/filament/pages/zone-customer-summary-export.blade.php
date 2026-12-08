<div
    class="flex flex-wrap items-center gap-2"
    x-data="{
        message: '',
        reportRows() {
            const table = $el.closest('.fi-ta-ctn').querySelector('.fi-ta-table');
            if (!table) return [];

            const records = Array.from(table.querySelectorAll('tbody tr:not(.fi-ta-summary-row)'))
                .filter(row => row.querySelector('.fi-ta-cell'));
            if (!records.length) return [];

            return [table.tHead.rows[0], ...records].map(row => Array.from(row.cells)
                .filter(cell => !cell.matches('.fi-ta-actions-header-cell, .fi-ta-actions-cell'))
                .map(cell => cell.innerText.trim()));
        },
        async copyReport() {
            const rows = this.reportRows();
            if (!rows.length) {
                this.message = 'No rows to copy.';
                return;
            }

            try {
                await navigator.clipboard.writeText(rows.map(row => row.map(value =>
                    value.replace(/[\t\r\n]+/g, ' ')).join('\t')).join('\n'));
                this.message = 'Summary copied.';
            } catch {
                this.message = 'Could not copy the summary.';
            }
        },
        downloadReport() {
            const rows = this.reportRows();
            if (!rows.length) {
                this.message = 'No rows to export.';
                return;
            }

            const quote = String.fromCharCode(34);
            const csv = rows.map(row => row.map(value => {
                const safeValue = /^\s*[=+@-]/.test(value) ? String.fromCharCode(39) + value : value;
                return quote + safeValue.replaceAll(quote, quote + quote) + quote;
            }).join(',')).join('\r\n');
            const url = URL.createObjectURL(new Blob(['\ufeff', csv], { type: 'text/csv;charset=utf-8' }));
            const link = document.createElement('a');
            link.href = url;
            link.download = 'zone-customer-summary.csv';
            link.click();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            this.message = '';
        },
    }"
>
    <x-filament::button color="gray" size="sm" icon="heroicon-m-clipboard-document" x-on:click="copyReport()">Copy</x-filament::button>
    <x-filament::button color="gray" size="sm" icon="heroicon-m-arrow-down-tray" x-on:click="downloadReport()">CSV</x-filament::button>
    <span role="status" class="text-sm" x-text="message"></span>
</div>
