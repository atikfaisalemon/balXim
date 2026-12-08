@php
    $pickerOptions = [['id' => null, 'label' => '']];
    foreach ($ownerOptions as $id => $name) {
        $pickerOptions[] = ['id' => $id, 'label' => $name];
    }
@endphp

@once
    <style>
        .maxim-owner-picker {
            --owner-surface: #fff;
            --owner-ink: #212529;
            --owner-panel: #f0f0f0;
            --owner-border: #e2e2e2;
            width: min(100%, 591px);
            margin-inline: auto;
            border: 1px solid var(--owner-border);
            background: var(--owner-panel);
            color: var(--owner-ink);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            font-size: 16px;
        }
        .dark .maxim-owner-picker {
            --owner-surface: #202733;
            --owner-ink: #f3f4f6;
            --owner-panel: #292f37;
            --owner-border: #525a64;
        }
        .maxim-owner-picker-title {
            display: block;
            height: 31px;
            padding: 4px;
            border-bottom: 1px solid var(--owner-border);
            font-weight: 700;
            text-align: center;
        }
        .maxim-owner-picker-control { position: relative; margin: 3px; }
        .maxim-owner-picker-trigger {
            display: block;
            position: relative;
            width: 100%;
            height: 28px;
            padding: 0 20px 0 8px;
            border: 1px solid #aaa;
            border-radius: 4px;
            background: var(--owner-surface);
            color: inherit;
            text-align: center;
        }
        .maxim-owner-picker-trigger::after {
            position: absolute;
            right: 6px;
            top: 11px;
            border: 4px solid transparent;
            border-top-color: #888;
            content: '';
        }
        .maxim-owner-picker-trigger[aria-expanded='true'] { border-radius: 4px 4px 0 0; }
        .maxim-owner-picker-trigger[aria-expanded='true']::after {
            top: 7px;
            border-top-color: transparent;
            border-bottom-color: #888;
        }
        .maxim-owner-picker-dropdown {
            position: absolute;
            z-index: 30;
            inset: 100% 0 auto;
            border: 1px solid #aaa;
            border-top: 0;
            border-radius: 0 0 4px 4px;
            background: var(--owner-surface);
        }
        .maxim-owner-picker-search { padding: 4px; }
        .maxim-owner-picker-search input {
            width: 100%;
            height: 28px;
            padding: 3px 5px;
            border: 1px solid #aaa;
            border-radius: 2px;
            background: var(--owner-surface);
            color: inherit;
            outline: 2px solid #2b5a9d;
            outline-offset: -2px;
        }
        .maxim-owner-picker-options { max-height: 230px; overflow: auto; }
        .maxim-owner-picker-options li { min-height: 12px; padding: 6px; cursor: pointer; line-height: 1.5; }
        .maxim-owner-picker-options li[aria-selected='true'] { background: #5897fb; color: #fff; }
        .maxim-owner-picker-options li:empty { padding: 0; }
    </style>
@endonce

<div class="maxim-owner-picker" x-id="['owner-label', 'owner-list']"
    x-data="{
        options: @js($pickerOptions),
        open: false,
        query: '',
        active: 0,
        get matches() {
            const term = this.query.trim().toLowerCase();
            return this.options.filter(option => option.label.toLowerCase().includes(term));
        },
        show() {
            this.query = '';
            this.active = 0;
            this.open = true;
            this.$nextTick(() => this.$refs.search.focus());
        },
        close(restore = false) {
            this.open = false;
            if (restore) this.$refs.trigger.focus();
        },
        move(step) {
            if (!this.matches.length) return;
            this.active = (this.active + step + this.matches.length) % this.matches.length;
            this.$nextTick(() => this.$refs.results.querySelector('[aria-selected=true]')?.scrollIntoView({ block: 'nearest' }));
        },
        choose(option) {
            if (!option) return;
            this.close(true);
            this.$wire.selectOwner(option.id);
        },
    }" x-on:click.outside="close()" x-on:focusout="if (!$el.contains($event.relatedTarget)) close()">
    <span class="maxim-owner-picker-title" x-bind:id="$id('owner-label')">Select Owner</span>
    <div class="maxim-owner-picker-control">
        <button type="button" class="maxim-owner-picker-trigger" x-ref="trigger" role="combobox" aria-haspopup="listbox"
            x-bind:aria-labelledby="$id('owner-label')" x-bind:aria-controls="$id('owner-list')" x-bind:aria-expanded="open"
            x-on:click="open ? close() : show()" x-on:keydown.down.prevent="show()">
            {{ $ownerOptions[$selectedOwnerId] ?? '' }}
        </button>

        <div class="maxim-owner-picker-dropdown" x-cloak x-show="open">
            <div class="maxim-owner-picker-search">
                <input type="search" aria-label="Search owners" x-ref="search" x-model="query" x-on:input="active = 0"
                    x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)"
                    x-on:keydown.enter.prevent="choose(matches[active])" x-on:keydown.escape.stop.prevent="close(true)">
            </div>
            <ul class="maxim-owner-picker-options" role="listbox" x-ref="results" x-bind:id="$id('owner-list')" x-bind:aria-labelledby="$id('owner-label')">
                <template x-for="(option, index) in matches" x-bind:key="option.id ?? 'main'">
                    <li role="option" x-bind:aria-selected="index === active" x-bind:aria-label="option.label || 'Signal Icon'"
                        x-on:mouseenter="active = index" x-on:mousedown.prevent x-on:click="choose(option)" x-text="option.label"></li>
                </template>
                <li x-show="matches.length === 0" role="presentation">No results found</li>
            </ul>
        </div>
    </div>
</div>
