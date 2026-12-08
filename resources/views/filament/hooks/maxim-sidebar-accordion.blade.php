<script>
    (() => {
        const sidebarGroups = () => [...document.querySelectorAll('.fi-main-sidebar .fi-sidebar-group[data-group-label]')];
        const phoneLayout = window.matchMedia('(max-width: 639px)');
        const sidebarPreference = 'signal.sidebar.openBeforePhoneLayout';

        const syncSidebarLayout = (store) => {
            const previous = sessionStorage.getItem(sidebarPreference);

            if (phoneLayout.matches) {
                if (previous === null) {
                    sessionStorage.setItem(sidebarPreference, String(store.isOpen));
                }

                store.close();
            } else if (previous !== null) {
                store.isOpen = previous === 'true';
                sessionStorage.removeItem(sidebarPreference);
            }
        };

        const syncSidebar = () => {
            const store = window.Alpine?.store('sidebar');
            if (!store) return;

            const groups = sidebarGroups();
            if (!groups.length) return;

            syncSidebarLayout(store);

            const labels = groups.map(group => group.dataset.groupLabel);
            const selected = groups.find(group => group.classList.contains('fi-active'))?.dataset.groupLabel;
            const collapsed = store.collapsedGroups ?? [];
            const open = selected ?? labels.find(label => !collapsed.includes(label));

            store.collapsedGroups = [
                ...collapsed.filter(label => !labels.includes(label)),
                ...labels.filter(label => label !== open),
            ];

            if (store.signalAccordionInstalled) return;
            store.signalAccordionInstalled = true;

            phoneLayout.addEventListener('change', () => syncSidebarLayout(store));

            const toggle = store.toggleCollapsedGroup.bind(store);
            store.toggleCollapsedGroup = (label) => {
                const labels = sidebarGroups().map(group => group.dataset.groupLabel);
                if (labels.includes(label) && store.groupIsCollapsed(label)) {
                    store.collapsedGroups = [...new Set([...store.collapsedGroups, ...labels])];
                }
                toggle(label);
            };

            document.addEventListener('click', (event) => {
                if (!window.matchMedia('(min-width: 1024px)').matches &&
                    event.target.closest('.fi-main-sidebar .fi-sidebar-group-items a')) {
                    store.close();
                }
            });
        };

        document.addEventListener('alpine:initialized', syncSidebar, { once: true });
        document.addEventListener('livewire:navigated', syncSidebar);
        syncSidebar();
    })();
</script>
