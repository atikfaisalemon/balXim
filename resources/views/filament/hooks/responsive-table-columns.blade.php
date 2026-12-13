@if (isset($table))
    <x-filament-tables::header
        :heading="$table->getHeading()"
        :actions="$table->getHeaderActions()"
        :actions-position="$table->getHeaderActionsPosition()"
    />
@endif

<label class="responsive-table-columns">
    <input type="checkbox" class="fi-checkbox-input">
    <span>{{ $label ?? 'Show all columns' }}</span>
</label>
