<script>
    (() => {
        const sidebarGroups = () => [...document.querySelectorAll('.fi-main-sidebar .fi-sidebar-group[data-group-label]')];
        const phoneLayout = window.matchMedia('(max-width: 639px)');
        const sidebarPreference = 'signal.sidebar.openBeforePhoneLayout';
        const sidebarDestination = 'signal.sidebar.destination';
        let previousSidebar;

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

            const sidebar = document.querySelector('.fi-main-sidebar');
            const groups = sidebarGroups();
            if (!groups.length || sidebar === previousSidebar) return;
            previousSidebar = sidebar;

            syncSidebarLayout(store);

            const labels = groups.map(group => group.dataset.groupLabel);
            const destination = sessionStorage.getItem(sidebarDestination);
            const open = labels.find(label => destination === `${label}\n${window.location.href}`);
            sessionStorage.removeItem(sidebarDestination);
            const collapsed = store.collapsedGroups ?? [];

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
                const link = event.target.closest('.fi-main-sidebar .fi-sidebar-group-items a[href]');
                if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ||
                    (link.target && link.target !== '_self')) return;

                const group = link.closest('.fi-sidebar-group[data-group-label]');
                if (group && link.origin === window.location.origin) {
                    sessionStorage.setItem(sidebarDestination, `${group.dataset.groupLabel}\n${link.href}`);
                }

                if (!window.matchMedia('(min-width: 1024px)').matches) {
                    store.close();
                }
            }, true);
        };

        document.addEventListener('alpine:initialized', syncSidebar, { once: true });
        document.addEventListener('livewire:navigated', syncSidebar);
        window.addEventListener('pageshow', (event) => {
            if (!event.persisted) return;

            previousSidebar = undefined;
            syncSidebar();
        });
        syncSidebar();
    })();
</script>
