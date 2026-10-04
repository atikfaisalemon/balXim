<script>
    (function () {
        function getSidebarGroups() {
            return Array.from(document.querySelectorAll('.fi-sidebar-group[data-group-label]'))
                .map(function (el) { return el.dataset.groupLabel; })
                .filter(Boolean);
        }

        function syncSidebarAccordion(store) {
            if (!store) return;

            var allGroups = getSidebarGroups();
            if (!allGroups.length) return;

            // Default all groups to collapsed/closed so navigation drawer stays closed on load
            if (!Array.isArray(store.collapsedGroups)) {
                store.collapsedGroups = allGroups.slice();
            } else {
                // Ensure only at most one group can be open at a time
                var openGroups = allGroups.filter(function (g) {
                    return !store.collapsedGroups.includes(g);
                });

                if (openGroups.length > 1) {
                    var targetOpen = openGroups[openGroups.length - 1];
                    store.collapsedGroups = allGroups.filter(function (g) {
                        return g !== targetOpen;
                    });
                }
            }

            try {
                localStorage.setItem('collapsedGroups', JSON.stringify(store.collapsedGroups));
            } catch (e) {}
        }

        function attachOptionClickListeners(store) {
            var options = document.querySelectorAll(
                '.fi-sidebar-group-items a, .fi-sidebar-group-items .fi-sidebar-item-button, .fi-sidebar-item a'
            );

            options.forEach(function (el) {
                if (el.__maximAutoCloseBound) return;
                el.__maximAutoCloseBound = true;

                el.addEventListener('click', function () {
                    // When clicking under any option, automatically close the drawer (collapse all groups)
                    if (store && typeof store.collapseAllGroups === 'function') {
                        store.collapseAllGroups();
                    }

                    // Also close the sidebar drawer if on mobile/tablet or drawer mode
                    if (store && typeof store.close === 'function') {
                        store.close();
                    }
                });
            });
        }

        function setupSidebarStore(store) {
            if (!store || store.__maximAccordionInstalled) {
                if (store) {
                    attachOptionClickListeners(store);
                }
                return;
            }
            store.__maximAccordionInstalled = true;

            // Method to collapse all groups immediately
            store.collapseAllGroups = function () {
                var allGroups = getSidebarGroups();
                this.collapsedGroups = allGroups.slice();
                try {
                    localStorage.setItem('collapsedGroups', JSON.stringify(this.collapsedGroups));
                } catch (e) {}
            };

            // Ensure groupIsCollapsed defaults to true (closed)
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
            // - When clicking a sidebar group, open it and collapse all other groups.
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
            attachOptionClickListeners(store);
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
