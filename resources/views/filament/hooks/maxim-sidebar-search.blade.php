<div class="maxim-sidebar-search-box">
    <form action="{{ route('filament.admin.resources.subscribers.index') }}" method="GET" class="maxim-search-form">
        <input 
            type="text" 
            name="tableSearch" 
            class="maxim-search-input" 
            placeholder="Enter ID / Username / IP..." 
            value="{{ request('tableSearch') }}"
            autocomplete="off"
        />
        <button type="submit" class="maxim-search-btn" title="Quick Search">
            <i class="fas fa-search"></i>
        </button>
    </form>
</div>
