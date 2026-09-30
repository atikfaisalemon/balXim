<script>
    (function () {
        function getSidebarGroups() {
            return Array.from(document.querySelectorAll('.fi-sidebar-group[data-group-label]'))
                .map(function (el) { return el.dataset.groupLabel; })
                .filter(Boolean);
        }

        function getActiveSidebarGroup() {
            var activeEl = document.querySelector('.fi-sidebar-group.fi-active[data-group-label]');
            return activeEl ? activeEl.dataset.groupLabel : null;
        }

        function syncSidebarAccordion(store) {
            if (!store) return;

            var allGroups = getSidebarGroups();
            if (!allGroups.length) return;

            var activeGroup = getActiveSidebarGroup();

            if (!Array.isArray(store.collapsedGroups)) {
                store.collapsedGroups = activeGroup
                    ? allGroups.filter(function (g) { return g !== activeGroup; })
                    : allGroups.slice();
            } else {
                // Determine which groups are currently open (not in collapsedGroups)
                var openGroups = allGroups.filter(function (g) {
                    return !store.collapsedGroups.includes(g);
                });

                // In accordion mode: at most ONE dropdown group can be open at a time.
                // If more than 1 group is open, keep only active group or the latest opened one.
                if (openGroups.length > 1) {
                    var targetOpen = activeGroup && openGroups.includes(activeGroup)
                        ? activeGroup
                        : openGroups[openGroups.length - 1];

                    store.collapsedGroups = allGroups.filter(function (g) {
                        return g !== targetOpen;
                    });
                }
            }

            try {
                localStorage.setItem('collapsedGroups', JSON.stringify(store.collapsedGroups));
            } catch (e) {}
        }

        function setupSidebarStore(store) {
            if (!store || store.__maximAccordionInstalled) return;
            store.__maximAccordionInstalled = true;

            // Ensure groupIsCollapsed defaults to true (closed) if uninitialized
            store.groupIsCollapsed = function (group) {
                if (!Array.isArray(this.collapsedGroups)) {
                    return true;
                }
                return this.collapsedGroups.includes(group);
            };

            store.collapseGroup = function (group) {
                var allGroups = getSidebarGroups();
                if (!Array.isArray(this.collapsedGroups)) {
                    this.collapsedGroups = allGroups.slice();
                    return;
                }
                if (!this.collapsedGroups.includes(group)) {
                    this.collapsedGroups = this.collapsedGroups.concat(group);
                }
                try {
                    localStorage.setItem('collapsedGroups', JSON.stringify(this.collapsedGroups));
                } catch (e) {}
            };

            // Accordion toggle:
            // - When opening a dropdown group, close any other open dropdown group.
            // - When clicking the currently open group, close it (all closed).
            store.toggleCollapsedGroup = function (group) {
                var allGroups = getSidebarGroups();
                if (!Array.isArray(this.collapsedGroups)) {
                    this.collapsedGroups = allGroups.slice();
                }

                var isCollapsed = this.collapsedGroups.includes(group);

                if (isCollapsed) {
                    // Open this group, and collapse all other groups
                    this.collapsedGroups = allGroups.filter(function (g) {
                        return g !== group;
                    });
                } else {
                    // Close this group -> all groups collapsed
                    if (!this.collapsedGroups.includes(group)) {
                        this.collapsedGroups = this.collapsedGroups.concat(group);
                    }
                }

                try {
                    localStorage.setItem('collapsedGroups', JSON.stringify(this.collapsedGroups));
                } catch (e) {}
            };

            syncSidebarAccordion(store);
        }

        function initAccordion() {
            if (window.Alpine && window.Alpine.store) {
                var store = window.Alpine.store('sidebar');
                if (store) {
                    setupSidebarStore(store);
                }
            }
        }

        initAccordion();

        document.addEventListener('alpine:init', function () {
            initAccordion();
        });

        document.addEventListener('DOMContentLoaded', function () {
            initAccordion();
        });

        document.addEventListener('livewire:navigated', function () {
            initAccordion();
        });
    })();
</script>
