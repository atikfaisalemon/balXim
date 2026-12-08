@if ($this->canExportPops())
<div
    class="pop-export-tools flex flex-wrap items-center gap-2"
    role="group"
    aria-label="Export POP list"
    x-data="{
        busy: false,
        message: '',
        async exportRows(action) {
            this.busy = true;
            this.message = '';

            try {
                const rows = await $wire.getPopExportRows();

                if (action === 'copy') {
                    await navigator.clipboard.writeText(rows.map(row => row.map(value =>
                        value.replace(/[\t\r\n]+/g, ' ')).join('\t')).join('\n'));
                    this.message = 'POP list copied.';
                    return;
                }

                const frame = document.createElement('iframe');
                frame.title = 'Printable POP list';
                frame.style.cssText = 'position:fixed;width:0;height:0;border:0';
                document.body.append(frame);

                const page = frame.contentDocument;
                page.title = 'POP Management';
                const printStyles = page.createElement('style');
                printStyles.textContent = 'body{font:12px system-ui}table{width:100%;border-collapse:collapse}th,td{border:1px solid #a3a3a3;padding:5px;text-align:left}';
                page.head.append(printStyles);
                const table = page.createElement('table');
                const heading = table.createCaption();
                heading.textContent = 'POP Management';
                const head = table.createTHead().insertRow();
                const body = table.createTBody();
                const [headers, ...records] = rows;

                for (const label of headers) {
                    const header = page.createElement('th');
                    header.scope = 'col';
                    header.textContent = label;
                    head.append(header);
                }

                for (const record of records) {
                    const row = body.insertRow();
                    for (const value of record) {
                        row.insertCell().textContent = value;
                    }
                }

                page.body.append(table);
                frame.contentWindow.addEventListener('afterprint', () => frame.remove(), { once: true });
                frame.contentWindow.print();
            } catch {
                this.message = action === 'copy' ? 'Could not copy the POP list.' : 'Could not open the print dialog.';
            } finally {
                this.busy = false;
            }
        },
    }"
>
    <x-filament::button color="gray" size="sm" x-on:click="exportRows('copy')" x-bind:disabled="busy">Copy</x-filament::button>
    <x-filament::button color="gray" size="sm" wire:click="exportPops('xlsx')" wire:loading.attr="disabled">Excel</x-filament::button>
    <x-filament::button color="gray" size="sm" wire:click="exportPops('csv')" wire:loading.attr="disabled">CSV</x-filament::button>
    <x-filament::button color="gray" size="sm" x-on:click="exportRows('print')" x-bind:disabled="busy">PDF</x-filament::button>
    <span role="status" class="text-sm text-gray-600 dark:text-gray-300" x-text="message" x-show="message" x-cloak></span>
</div>
@endif
