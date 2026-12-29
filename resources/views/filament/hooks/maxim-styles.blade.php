<script>
    (function () {
        try {
            var destination = sessionStorage.getItem('signal.sidebar.destination');
            if (!destination?.endsWith(`\n${window.location.href}`)) {
                localStorage.removeItem('collapsedGroups');
            }
        } catch (e) {}
    })();
</script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<style>
    /* =========================================================
       Signal Icon panel theme
       ========================================================= */

    :root {
        --maxim-dark: #212529;
        --maxim-dark-sidebar: #212529;
        --maxim-sidebar-drawer: #343a40;
        --maxim-cyan: #17a2b8;
        --maxim-cyan-dark: #138496;
        --maxim-blue: #007bff;
        --maxim-green: #28a745;
        --maxim-yellow: #ffc107;
        --maxim-red: #dc3545;
        --maxim-bg-gray: #f4f6f9;
        --maxim-border: #dee2e6;
        --panel-font: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans Bengali", "Nirmala UI", "Kohinoor Bangla", Vrinda, sans-serif;
        --panel-text-caption: 0.8125rem;
        --panel-text-body: 0.9375rem;
        --panel-text-title: clamp(1.5rem, 1.25rem + 0.75vw, 2rem);
        --panel-table-header: #0e6877;
    }

    body {
        font-family: var(--panel-font) !important;
        background-color: var(--maxim-bg-gray) !important;
        color: #212529;
    }

    /* Top Navigation Bar */
    header.fi-topbar,
    .fi-topbar {
        background-color: var(--maxim-dark) !important;
        border-bottom: 1px solid #343a40 !important;
        box-shadow: 0 2px 4px rgba(0,0,0,0.12) !important;
        height: 64px !important;
    }

    .fi-topbar nav {
        background-color: var(--maxim-dark) !important;
    }

    .fi-topbar nav > div,
    .fi-topbar nav > button,
    .fi-topbar nav > a,
    .fi-topbar .fi-topbar-item-btn {
        color: #ced4da !important;
    }

    .fi-topbar nav > button:hover,
    .fi-topbar nav > a:hover {
        color: #ffffff !important;
    }

    .fi-topbar .fi-user-avatar {
        background-color: #343a40 !important;
        color: #ffffff !important;
        border: 1px solid #495057 !important;
    }

    /* ==========================================
       Dropdown Panels & Sign Out Menu Fix
       ========================================== */
    .fi-dropdown-panel,
    .fi-topbar .fi-dropdown-panel {
        background-color: #ffffff !important;
        opacity: 1 !important;
        border: 1px solid #dee2e6 !important;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.18) !important;
        border-radius: 6px !important;
        z-index: 9999 !important;
        color: #111827 !important;
    }

    .fi-dropdown-panel *,
    .fi-topbar .fi-dropdown-panel *,
    .fi-topbar .fi-dropdown-panel span,
    .fi-topbar .fi-dropdown-panel button,
    .fi-topbar .fi-dropdown-panel a {
        color: #111827 !important;
        opacity: 1 !important;
    }

    .fi-dropdown-header {
        border-bottom: 1px solid #edf2f7 !important;
        padding: 10px 14px !important;
        background-color: #f8f9fa !important;
        border-radius: 6px 6px 0 0 !important;
    }

    .fi-dropdown-header-label {
        color: #111827 !important;
        font-weight: 700 !important;
        font-size: var(--panel-text-body) !important;
    }

    .fi-dropdown-header-icon {
        color: #6b7280 !important;
    }

    .fi-dropdown-list {
        padding: 4px !important;
        background-color: #ffffff !important;
    }

    .fi-dropdown-list-item,
    .fi-dropdown-list button,
    .fi-dropdown-list a {
        color: #374151 !important;
        font-size: var(--panel-text-body) !important;
        font-weight: 600 !important;
        padding: 8px 12px !important;
        border-radius: 4px !important;
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
        width: 100% !important;
        background: transparent !important;
        border: none !important;
        cursor: pointer !important;
        text-decoration: none !important;
        transition: background-color 0.15s, color 0.15s !important;
    }

    .fi-dropdown-list-item:hover,
    .fi-dropdown-list button:hover,
    .fi-dropdown-list a:hover {
        background-color: #fee2e2 !important;
        color: #dc2626 !important;
    }

    .fi-dropdown-list-item-label,
    .fi-dropdown-list button span,
    .fi-dropdown-list a span {
        color: inherit !important;
        font-weight: 600 !important;
    }

    .fi-dropdown-list-item-icon,
    .fi-dropdown-list button svg,
    .fi-dropdown-list a svg {
        color: #6b7280 !important;
        stroke: currentColor !important;
    }

    .fi-dropdown-list-item:hover .fi-dropdown-list-item-icon,
    .fi-dropdown-list button:hover svg,
    .fi-dropdown-list a:hover svg {
        color: #dc2626 !important;
        stroke: #dc2626 !important;
    }

    /* Logo container in topbar & sidebar header */
    .fi-sidebar-header {
        background-color: var(--maxim-dark-sidebar) !important;
        border-bottom: 1px solid #343a40 !important;
        padding: 8px 12px !important;
        height: 60px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    .fi-sidebar-header a.fi-logo,
    .fi-sidebar-header .fi-logo {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        background-color: #ffffff !important;
        border-radius: 4px !important;
        padding: 3px 10px !important;
        border: 1px solid #495057 !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.25) !important;
        height: 46px !important;
        width: 100% !important;
    }

    .fi-logo img {
        height: 40px !important;
        width: auto !important;
        max-width: 195px !important;
        object-fit: contain !important;
        display: block !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }

    /* Login Page Logo Clean Presentation */
    .fi-simple-page .fi-logo,
    .fi-simple-header .fi-logo {
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        height: 68px !important;
        width: auto !important;
        max-width: 280px !important;
        object-fit: contain !important;
        margin-bottom: 8px !important;
    }

    /* Left Sidebar */
    .fi-layout {
        --sidebar-width: min(250px, 100vw);
    }

    aside.fi-sidebar,
    .fi-sidebar {
        background-color: var(--maxim-dark-sidebar) !important;
        border-right: 1px solid #343a40 !important;
        box-shadow: 2px 0 6px rgba(0,0,0,0.15) !important;
    }

    .fi-sidebar-nav {
        padding-top: 4px !important;
        padding-bottom: 16px !important;
        gap: 3px !important;
        row-gap: 3px !important;
    }

    .fi-sidebar-nav-groups {
        gap: 2px !important;
        row-gap: 2px !important;
    }

    .fi-sidebar-group {
        gap: 1px !important;
        row-gap: 1px !important;
    }

    .fi-sidebar-group-items {
        gap: 1px !important;
        row-gap: 1px !important;
        margin-inline: -1rem;
        padding-inline: 1rem;
        background-color: var(--maxim-sidebar-drawer);
    }

    /* Group Labels & Dropdown Headers (e.g. DASHBOARD, SDT / ZONE, HOME / SOHO) */
    .fi-sidebar-group-button {
        cursor: pointer !important;
        border-radius: 4px !important;
        padding: 8px 0 !important;
        margin: 1px 4px !important;
        margin-inline-start: -8px !important;
        display: flex !important;
        align-items: center !important;
        transition: background-color 0.15s, color 0.15s !important;
    }

    /* Sidebar Group Leading Icons (maXim replica) */
    .fi-sidebar-group .fi-sidebar-group-button::before {
        font-family: "Font Awesome 6 Free", "FontAwesome" !important;
        font-weight: 900 !important;
        font-style: normal !important;
        font-variant: normal !important;
        text-rendering: auto !important;
        -webkit-font-smoothing: antialiased !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 22px !important;
        min-width: 22px !important;
        font-size: 15px !important;
        color: #9aa0a6 !important;
        margin-right: 10px !important;
        transition: color 0.15s !important;
    }

    /* Individual Group Icons */
    .fi-sidebar-group[data-group-label="DASHBOARD"] .fi-sidebar-group-button::before {
        content: "\f625" !important; /* fa-gauge-high */
    }

    .fi-sidebar-group[data-group-label="SDT / ZONE"] .fi-sidebar-group-button::before {
        content: "\f0c0" !important; /* fa-users */
    }

    .fi-sidebar-group[data-group-label="HOME / SOHO"] .fi-sidebar-group-button::before {
        content: "\f015" !important; /* fa-house */
    }

    .fi-sidebar-group[data-group-label="CORPORATE"] .fi-sidebar-group-button::before {
        content: "\f508" !important; /* fa-user-tie */
    }

    .fi-sidebar-group[data-group-label="HOTSPOT"] .fi-sidebar-group-button::before {
        content: "\f1eb" !important; /* fa-wifi */
    }

    .fi-sidebar-group[data-group-label="TICKETS"] .fi-sidebar-group-button::before {
        content: "\f3ff" !important; /* fa-ticket */
    }

    .fi-sidebar-group[data-group-label="SMS"] .fi-sidebar-group-button::before {
        content: "\f0e0" !important; /* fa-envelope */
    }

    .fi-sidebar-group[data-group-label="ACCOUNTS"] .fi-sidebar-group-button::before {
        content: "\f1ec" !important; /* fa-calculator */
    }

    .fi-sidebar-group[data-group-label="USERS"] .fi-sidebar-group-button::before {
        content: "\f2bd" !important; /* fa-circle-user */
    }

    .fi-sidebar-group[data-group-label="REPORTS"] .fi-sidebar-group-button::before {
        content: "\f080" !important; /* fa-chart-column / chart-bar */
    }

    .fi-sidebar-group[data-group-label="VENDOR"] .fi-sidebar-group-button::before {
        content: "\f151" !important; /* fa-square-caret-up */
    }

    .fi-sidebar-group[data-group-label="FTTH"] .fi-sidebar-group-button::before {
        content: "\f0e8" !important; /* fa-sitemap */
    }

    .fi-sidebar-group[data-group-label="SETTINGS"] .fi-sidebar-group-button::before {
        content: "\f085" !important; /* fa-gears */
    }

    .fi-sidebar-group-label,
    .fi-sidebar-group-button span {
        color: #9aa0a6 !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        letter-spacing: 0.4px !important;
        text-transform: uppercase !important;
        transition: color 0.15s !important;
        flex: 1 !important;
    }

    /* Sidebar Group Right-Side Toggle Box (Square outline from maXim) */
    .fi-sidebar-group-collapse-button {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        color: #9aa0a6 !important;
        transition: color 0.15s !important;
        background: transparent !important;
        border: none !important;
        padding: 0 !important;
        width: 18px !important;
        height: 18px !important;
        min-width: 18px !important;
        margin-inline-start: auto;
    }

    .fi-sidebar-group-collapse-button svg {
        display: none !important;
    }

    .fi-sidebar-group-collapse-button::after {
        font-family: "Font Awesome 6 Free", "FontAwesome" !important;
        font-weight: 400 !important; /* fa-regular */
        content: "\f0c8" !important; /* fa-square */
        font-size: 13px !important;
        color: #9aa0a6 !important;
        line-height: 1 !important;
        transition: color 0.15s !important;
    }

    /* Navigation Items (Sub-items under groups: Remove all icons across sidebar) */
    .fi-sidebar-group-items .fi-sidebar-item-icon,
    .fi-sidebar-group-items .fi-sidebar-item-button svg {
        display: none !important;
    }

    .fi-sidebar-item-button {
        color: #d1d5db !important;
        font-size: 12.5px !important;
        font-weight: 500 !important;
        border-radius: 3px !important;
        padding: 6px 12px 6px 36px !important;
        margin: 1px 4px !important;
        justify-content: flex-start;
        transition: color 0.15s !important;
    }

    .fi-sidebar-item-button span,
    .fi-sidebar-item-label {
        color: #c2c7d0 !important;
        font-size: 12.5px !important;
    }

    .fi-sidebar-group-button > .fi-sidebar-group-label,
    .fi-sidebar-item-button > .fi-sidebar-item-label {
        flex: 0 1 auto !important;
    }

    .fi-sidebar-item-button > .fi-sidebar-item-label + span {
        margin-inline-start: auto;
    }

    .fi-sidebar-item-button:hover {
        background-color: transparent !important;
    }

    .fi-sidebar-group-button:is(:hover, :focus-within) > .fi-sidebar-group-label,
    .fi-sidebar-item-button:is(:hover, :focus-visible) > .fi-sidebar-item-label,
    .fi-sidebar-group .fi-sidebar-group-button:is(:hover, :focus-within)::before,
    .fi-sidebar-group-button:is(:hover, :focus-within) .fi-sidebar-group-collapse-button::after {
        color: #ffffff !important;
        text-shadow: 0 0 6px rgb(255 255 255 / 65%);
    }

    .fi-sidebar-group-button:is(:hover, :focus-within) > .fi-sidebar-group-icon,
    .fi-sidebar-item-button:is(:hover, :focus-visible) > .fi-sidebar-item-icon {
        color: #ffffff !important;
        filter: drop-shadow(0 0 3px rgb(255 255 255 / 65%));
    }

    /* Active Item — clean soft white text glow, no solid blue/cyan bar */
    .fi-sidebar-item.fi-active .fi-sidebar-item-button,
    .fi-sidebar-item-button[aria-current="page"] {
        background-color: transparent !important;
        color: #ffffff !important;
        font-weight: 600 !important;
    }

    .fi-sidebar-item.fi-active span,
    .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    .fi-sidebar-item-button[aria-current="page"] span,
    .fi-sidebar-item-button[aria-current="page"] .fi-sidebar-item-label {
        color: #ffffff !important;
        font-weight: 600 !important;
        text-shadow: 0 0 6px rgb(255 255 255 / 65%) !important;
    }

    .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
    .fi-sidebar-item.fi-active svg,
    .fi-sidebar-item-button[aria-current="page"] .fi-sidebar-item-icon,
    .fi-sidebar-item-button[aria-current="page"] svg {
        color: #ffffff !important;
        stroke: #ffffff !important;
    }

    /* Sidebar Navigation Badges (e.g. UnAuthorized Customers count badge) */
    .fi-sidebar-item .fi-badge,
    .fi-sidebar .fi-badge {
        font-weight: 700 !important;
        font-size: 11px !important;
        border-radius: 4px !important;
        padding: 2px 7px !important;
        line-height: 1.2 !important;
        border: none !important;
        --tw-ring-color: transparent !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.25) !important;
    }

    .fi-sidebar-item .fi-badge,
    .fi-sidebar-item .fi-badge.fi-color-danger,
    .fi-sidebar .fi-badge.fi-color-danger {
        background-color: #dc3545 !important;
        color: #ffffff !important;
    }

    .fi-sidebar-item .fi-badge span,
    .fi-sidebar-item .fi-badge *,
    .fi-sidebar .fi-badge.fi-color-danger span,
    .fi-sidebar .fi-badge.fi-color-danger * {
        color: #ffffff !important;
    }

    .fi-sidebar-item .fi-badge.fi-color-success,
    .fi-sidebar .fi-badge.fi-color-success {
        background-color: #28a745 !important;
        color: #ffffff !important;
    }
    .fi-sidebar-item .fi-badge.fi-color-success * {
        color: #ffffff !important;
    }

    .fi-sidebar-item .fi-badge.fi-color-warning,
    .fi-sidebar .fi-badge.fi-color-warning {
        background-color: #ffc107 !important;
        color: #212529 !important;
    }
    .fi-sidebar-item .fi-badge.fi-color-warning * {
        color: #212529 !important;
    }

    .fi-sidebar-item .fi-badge.fi-color-info,
    .fi-sidebar-item .fi-badge.fi-color-primary,
    .fi-sidebar .fi-badge.fi-color-info,
    .fi-sidebar .fi-badge.fi-color-primary {
        background-color: #17a2b8 !important;
        color: #ffffff !important;
    }
    .fi-sidebar-item .fi-badge.fi-color-info *,
    .fi-sidebar-item .fi-badge.fi-color-primary * {
        color: #ffffff !important;
    }

    /* Main Content Background */
    main.fi-main,
    .fi-main {
        background-color: var(--maxim-bg-gray) !important;
        min-height: calc(100vh - 64px) !important;
        padding-top: 16px !important;
        padding-inline: clamp(16px, 2.25vw, 32px) !important;
    }

    /* ==========================================
       Table Styles - The Iconic maXim Teal Headers
       ========================================== */
    .fi-ta-ctn {
        border: 1px solid var(--maxim-border) !important;
        border-radius: 4px !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.06) !important;
        overflow: hidden !important;
        background-color: #ffffff !important;
    }

    /* Keep table labels readable at caption size. */
    .fi-ta-header-cell,
    table thead th,
    .fi-ta-table thead tr th {
        background-color: var(--panel-table-header) !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        text-transform: none !important;
        font-size: var(--panel-text-caption) !important;
        letter-spacing: normal !important;
        border: 1px solid var(--maxim-cyan-dark) !important;
        padding: 9px 8px !important;
    }

    .fi-ta-header-cell span,
    .fi-ta-header-cell button,
    .fi-ta-header-cell svg {
        color: #ffffff !important;
        stroke: #ffffff !important;
        font-weight: 700 !important;
    }

    .fi-ta-header-cell .fi-ta-header-cell-label {
        font-size: inherit;
    }

    .fi-ta-header-cell button:hover {
        background-color: rgba(255,255,255,0.1) !important;
    }

    /* Striped alternating rows */
    .fi-ta-table tbody tr:nth-child(even),
    .fi-ta-row:nth-child(even) {
        background-color: #fbfcfd !important;
    }

    .fi-ta-table tbody tr:hover,
    .fi-ta-row:hover {
        background-color: #eaf4f7 !important;
    }

    .fi-ta-cell {
        border-bottom: 1px solid #edf2f7 !important;
        border-right: 1px solid #f1f5f9 !important;
        font-size: var(--panel-text-body) !important;
        padding: 8px 10px !important;
        color: #2d3748 !important;
    }

    .responsive-table-columns {
        display: none;
    }

    .fi-ta:has(.responsive-table-columns) :is(.fi-ta-cell, .fi-ta-actions-header-cell) {
        padding: 0 8px !important;
    }

    .fi-ta:has(.responsive-table-columns) .fi-ta-cell :is(.fi-ta-text, .fi-ta-icon) {
        padding: 8px 0;
    }

    .fi-ta:has(.responsive-table-columns) .fi-ta-actions-cell > div {
        padding: 4px 0;
    }

    .fi-ta:has(.responsive-table-columns) .fi-ta-actions-cell .fi-dropdown-trigger > button {
        min-width: 36px;
        min-height: 36px;
        margin: 0;
    }

    .fi-ta-cell.responsive-table-primary {
        font-variant-numeric: tabular-nums;
    }

    .fi-ta-cell.responsive-table-identity .fi-ta-text {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .fi-ta-cell.responsive-table-identity .fi-ta-text-item-label {
        min-width: 0;
    }

    .fi-ta:has(.responsive-table-columns) .responsive-table-identity {
        min-width: 9rem;
    }

    @media (min-width: 768px) {
        .fi-ta:has(.responsive-table-columns) .fi-ta-table tbody tr {
            background-color: #fff;
        }

        .fi-ta:has(.responsive-table-columns) :is(.responsive-table-identity, .fi-ta-actions-cell, .fi-ta-actions-header-cell) {
            position: sticky;
            z-index: 1;
        }

        .fi-ta:has(.responsive-table-columns) .responsive-table-identity {
            inset-inline-start: 0;
        }

        .fi-ta:has(.responsive-table-columns) :is(.fi-ta-actions-cell, .fi-ta-actions-header-cell) {
            inset-inline-end: 0;
        }

        .fi-ta:has(.responsive-table-columns) :is(.fi-ta-cell.responsive-table-identity, .fi-ta-actions-cell) {
            background-color: inherit;
        }
    }

    @media (max-width: 767px) {
        .responsive-table-columns {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            padding: 8px 16px;
            font-size: var(--panel-text-caption);
            font-weight: 600;
            cursor: pointer;
        }

        .fi-ta:has(.responsive-table-columns):not(:has(.responsive-table-columns input:checked)) .fi-ta-table :is(
            .fi-ta-header-cell:not(.responsive-table-identity, .responsive-table-primary),
            .fi-ta-cell:not(.responsive-table-identity, .responsive-table-primary, .fi-ta-selection-cell, .fi-ta-actions-cell, [colspan]),
            .fi-ta-summary-header-row,
            .fi-ta-summary-row
        ) {
            display: none;
        }

        .fi-ta:has(.responsive-table-columns):not(:has(.responsive-table-columns input:checked)) .fi-ta-table {
            table-layout: fixed;
        }

        .fi-ta:has(.responsive-table-columns):not(:has(.responsive-table-columns input:checked)) th.responsive-table-identity {
            width: auto !important;
            min-width: 0;
        }

        .fi-ta:has(.responsive-table-columns) .fi-ta-table .fi-ta-selection-cell {
            width: 36px;
            padding-inline: 4px !important;
        }

        .fi-ta:has(.responsive-table-columns) .fi-ta-selection-cell > div {
            padding: 0;
        }

        .fi-ta:has(.responsive-table-columns) .fi-ta-actions-header-cell {
            width: 48px;
        }

        .fi-ta:has(.responsive-table-columns) .fi-ta-actions-cell {
            padding-inline: 2px !important;
        }

        .fi-ta:has(.responsive-table-columns) th.responsive-table-primary {
            width: 5rem;
        }

        .fi-ta:has(.responsive-table-columns) th.responsive-table-amount {
            width: 6rem;
        }

        .fi-ta-cell.responsive-table-primary :is(.fi-ta-text, .fi-ta-text-item-label) {
            min-width: 0;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .fi-ta:has(.responsive-table-columns) .fi-ta-actions-cell .fi-dropdown-trigger > button {
            min-width: 44px;
            min-height: 44px;
        }
    }

    /* Buttons - maXim style */
    .fi-btn {
        border-radius: 3px !important;
    }

    .fi-btn-primary,
    .fi-btn[type="submit"] {
        background-color: var(--panel-table-header) !important;
        border-color: var(--panel-table-header) !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        border-radius: 3px !important;
        box-shadow: 0 1px 2px rgba(0,0,0,0.1) !important;
    }

    .fi-btn-primary:hover,
    .fi-btn[type="submit"]:hover {
        background-color: #095462 !important;
    }

    .fi-btn-success {
        background-color: var(--maxim-green) !important;
        border-color: #218838 !important;
        color: #ffffff !important;
    }

    .fi-btn-danger {
        background-color: var(--maxim-red) !important;
        border-color: #bd2130 !important;
        color: #ffffff !important;
    }

    .fi-btn-warning {
        background-color: var(--maxim-yellow) !important;
        border-color: #d39e00 !important;
        color: #212529 !important;
    }

    /* =========================================================
       Modal & Card Box Action Buttons - maXim Global Utility Styles
       ========================================================= */
    .btn-box-action {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        padding: 6px 14px !important;
        border-radius: 4px !important;
        cursor: pointer !important;
        transition: all 0.15s ease-in-out !important;
        line-height: 1.4 !important;
        text-decoration: none !important;
        box-shadow: 0 1px 2px rgba(0,0,0,0.12) !important;
    }

    .btn-box-success {
        background-color: #28a745 !important;
        border: 1px solid #28a745 !important;
        color: #ffffff !important;
    }
    .btn-box-success:hover {
        background-color: #218838 !important;
        border-color: #1e7e34 !important;
        color: #ffffff !important;
    }

    .btn-box-danger {
        background-color: #dc3545 !important;
        border: 1px solid #dc3545 !important;
        color: #ffffff !important;
    }
    .btn-box-danger:hover {
        background-color: #c82333 !important;
        border-color: #bd2130 !important;
        color: #ffffff !important;
    }

    .btn-box-warning {
        background-color: #ffc107 !important;
        border: 1px solid #e0a800 !important;
        color: #212529 !important;
    }
    .btn-box-warning:hover {
        background-color: #e0a800 !important;
        border-color: #d39e00 !important;
        color: #212529 !important;
    }

    .btn-box-secondary {
        background-color: #6c757d !important;
        border: 1px solid #6c757d !important;
        color: #ffffff !important;
    }
    .btn-box-secondary:hover {
        background-color: #5a6268 !important;
        border-color: #545b62 !important;
        color: #ffffff !important;
    }

    .btn-box-primary {
        background-color: #007bff !important;
        border: 1px solid #007bff !important;
        color: #ffffff !important;
    }
    .btn-box-primary:hover {
        background-color: #0069d9 !important;
        border-color: #0062cc !important;
        color: #ffffff !important;
    }

    .btn-box-cyan {
        background-color: #17a2b8 !important;
        border: 1px solid #17a2b8 !important;
        color: #ffffff !important;
    }
    .btn-box-cyan:hover {
        background-color: #138496 !important;
        border-color: #117a8b !important;
        color: #ffffff !important;
    }

    /* Tailwind missing color utilities across modals and panels */
    .bg-emerald-600, .bg-emerald-700 { background-color: #28a745 !important; color: #ffffff !important; }
    .hover\:bg-emerald-700:hover, .hover\:bg-emerald-800:hover { background-color: #218838 !important; }
    .bg-emerald-500 { background-color: #28a745 !important; }
    .text-emerald-400, .text-emerald-500 { color: #28a745 !important; }

    .bg-green-600, .bg-green-700 { background-color: #28a745 !important; color: #ffffff !important; }
    .hover\:bg-green-700:hover { background-color: #218838 !important; }

    .bg-red-600, .bg-red-700 { background-color: #dc3545 !important; color: #ffffff !important; }
    .hover\:bg-red-700:hover { background-color: #c82333 !important; }

    .bg-blue-600, .bg-blue-700 { background-color: #007bff !important; color: #ffffff !important; }
    .hover\:bg-blue-700:hover { background-color: #0069d9 !important; }

    .bg-cyan-600, .bg-cyan-700 { background-color: #17a2b8 !important; color: #ffffff !important; }
    .hover\:bg-cyan-700:hover { background-color: #138496 !important; }

    .bg-amber-500, .bg-amber-600 { background-color: #ffc107 !important; color: #212529 !important; }
    .hover\:bg-amber-600:hover { background-color: #e0a800 !important; color: #212529 !important; }

    .bg-gray-400 { background-color: #6c757d !important; color: #ffffff !important; }
    .hover\:bg-gray-500:hover { background-color: #5a6268 !important; }

    .bg-black { background-color: #000000 !important; }

    /* Modal Close Button & Global Utility Styles */
    .modal-close-btn {
        position: absolute !important;
        top: 6px !important;
        right: 10px !important;
        z-index: 50 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 28px !important;
        height: 28px !important;
        padding: 0 !important;
        border-radius: 4px !important;
        border: none !important;
        background: transparent !important;
        color: #ffffff !important;
        font-size: 24px !important;
        font-weight: 700 !important;
        line-height: 1 !important;
        cursor: pointer !important;
        transition: background-color 0.15s, color 0.15s !important;
    }
    .modal-close-btn:hover {
        background-color: rgba(255, 255, 255, 0.2) !important;
        color: #ffffff !important;
    }
    .modal-close-btn.is-dark {
        color: #6c757d !important;
    }
    .modal-close-btn.is-dark:hover {
        background-color: rgba(0, 0, 0, 0.08) !important;
        color: #212529 !important;
    }

    .bg-navy,
    .bg-navy-800,
    .bg-navy-700 {
        background-color: #000080 !important;
        color: #ffffff !important;
    }

    .maxim-console-box {
        background-color: #0d1117 !important;
        color: #f0f6fc !important;
        border: 1px solid #30363d !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace !important;
        font-size: 12.5px !important;
        line-height: 1.75 !important;
        padding: 14px 16px !important;
        border-radius: 6px !important;
        box-shadow: inset 0 2px 5px rgba(0,0,0,0.5) !important;
        overflow-x: auto !important;
        user-select: text !important;
    }
    .maxim-console-box .console-lbl {
        color: #8b949e !important;
        font-weight: 600 !important;
    }
    .maxim-console-box .console-val-green {
        color: #3fb950 !important;
        font-weight: 700 !important;
    }
    .maxim-console-box .console-val-yellow {
        color: #f1e05a !important;
        font-weight: 600 !important;
    }
    .maxim-console-box .console-val-red {
        color: #ff7b72 !important;
        font-weight: 700 !important;
    }
    .maxim-console-box .console-val-cyan {
        color: #79c0ff !important;
        font-weight: 600 !important;
    }
    .maxim-console-box .console-val-blue {
        color: #58a6ff !important;
        font-weight: 600 !important;
    }
    .maxim-console-box .console-val-white {
        color: #f0f6fc !important;
    }
    .maxim-console-box .console-val-orange {
        color: #ffa657 !important;
    }

    /* Action Toolbar & Search inputs */
    .fi-ta-search-field input,
    .fi-ta-filter-indicators,
    .fi-input {
        border-radius: 3px !important;
        border: 1px solid #ced4da !important;
        font-size: var(--panel-text-body) !important;
    }

    .fi-input:focus,
    .fi-ta-search-field input:focus {
        border-color: #80bdff !important;
        outline: 0 !important;
        box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25) !important;
    }

    /* =========================================================
       Page Header, Breadcrumbs & Header Actions - Compact maXim
       ========================================================= */

    /* Compact Page Section Spacing */
    .fi-page > section {
        padding-top: 4px !important;
        padding-bottom: 16px !important;
        gap: 16px !important;
    }

    /* Compact Header Container */
    .fi-header {
        gap: 8px 16px !important;
        margin-bottom: 0 !important;
        padding: 0 !important;
    }

    /* Breadcrumbs */
    .fi-breadcrumbs {
        font-size: var(--panel-text-caption) !important;
        margin-bottom: 2px !important;
        line-height: 1.2 !important;
    }

    .fi-breadcrumbs ol,
    .fi-breadcrumbs li {
        font-size: var(--panel-text-caption) !important;
        line-height: 1.2 !important;
        gap: 4px !important;
    }

    .fi-breadcrumbs a,
    .fi-breadcrumbs span {
        font-size: var(--panel-text-caption) !important;
        color: #6c757d !important;
        font-weight: 500 !important;
    }

    .fi-breadcrumbs a:hover {
        color: var(--maxim-cyan) !important;
    }

    .fi-breadcrumbs svg,
    .fi-breadcrumbs .fi-breadcrumbs-item-separator {
        width: 10px !important;
        height: 10px !important;
        color: #adb5bd !important;
    }

    .fi-header-heading,
    .fi-simple-header-heading,
    .fi-section-header-title,
    .fi-modal-heading,
    .font-serif {
        font-family: inherit;
    }

    .fi-simple-header-heading {
        font-size: var(--panel-text-title);
        line-height: 1.2;
    }

    .fi-simple-header-subheading,
    .fi-fo-field-wrp-label > span,
    .fi-ta-text-item-label.text-sm {
        font-size: var(--panel-text-body);
        line-height: 1.45;
    }

    .fi-modal-heading {
        font-size: 1.25rem;
    }

    /* Page Heading (Title) */
    .fi-header-heading {
        font-size: var(--panel-text-title) !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
        letter-spacing: -0.025em;
        color: #212529 !important;
        margin: 0 !important;
    }

    /* Page Subheading */
    .fi-header-subheading {
        font-size: var(--panel-text-body) !important;
        margin-top: 2px !important;
        color: #6c757d !important;
        line-height: 1.5;
    }

    /* Header Actions Container - Reset Tailwind sm:mt-7 offset */
    .fi-header > div:last-child {
        margin-top: 0 !important;
        align-self: center !important;
    }

    .dark .fi-header-heading {
        color: #f3f4f6 !important;
    }

    .fi-header .fi-ac,
    .fi-header-actions {
        gap: 8px !important;
        align-items: center !important;
        flex-wrap: wrap !important;
    }

    /* Fix global double-chevron on select controls (remove duplicate Tailwind SVG chevron, keep crisp native maXim arrow) */
    select:not([multiple]) {
        -webkit-appearance: menulist !important;
        -moz-appearance: menulist !important;
        appearance: auto !important;
        background-image: none !important;
        padding-right: 0.75rem !important;
    }

    /* Ensure wide Filament tables scroll horizontally cleanly */
    .fi-ta-content {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }

    /* Fix Filament toggle switch visual state */
    button.fi-fo-toggle[role="switch"][aria-checked="true"] {
        background-color: var(--maxim-cyan) !important;
    }

    button.fi-fo-toggle[role="switch"][aria-checked="true"] > span {
        transform: translateX(1.25rem) !important;
    }

    button.fi-fo-toggle[role="switch"][aria-checked="false"] > span {
        transform: translateX(0) !important;
    }

    /* Header Action Buttons - Small, Sleek & Compact */
    .fi-header .fi-btn {
        padding: 6px 12px !important;
        min-height: 2.25rem !important;
        height: auto !important;
        font-size: var(--panel-text-caption) !important;
        font-weight: 600 !important;
        line-height: 1.35 !important;
        border-radius: 3px !important;
        gap: 6px !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08) !important;
        white-space: nowrap !important;
        letter-spacing: 0.1px !important;
    }

    .fi-header .fi-btn .fi-btn-label {
        font-size: inherit !important;
        font-weight: 600 !important;
        line-height: inherit !important;
    }

    .fi-header .fi-btn .fi-btn-icon,
    .fi-header .fi-btn svg {
        width: 13px !important;
        height: 13px !important;
        min-width: 13px !important;
        max-width: 13px !important;
    }

    .fi-header .fi-btn .fi-btn-loading-indicator {
        width: 13px !important;
        height: 13px !important;
    }

    .fi-header .fi-btn .fi-badge {
        font-size: 10px !important;
        padding: 1px 4px !important;
    }

    /* Header Icon-only Buttons */
    .fi-header .fi-icon-btn {
        width: 28px !important;
        height: 28px !important;
        min-height: 28px !important;
        padding: 4px !important;
        border-radius: 3px !important;
    }

    .fi-header .fi-icon-btn svg {
        width: 13px !important;
        height: 13px !important;
    }

    /* Cards / Sections */
    .fi-section,
    .fi-card {
        border: 1px solid var(--maxim-border) !important;
        border-radius: 4px !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05) !important;
        background-color: #ffffff !important;
    }

    .fi-section-header-title {
        color: #343a40 !important;
        font-weight: 600 !important;
        font-size: 1.125rem !important;
    }

    /* Topbar Quick Action Icons Bar */
    .maxim-top-actions {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    @media (max-width: 1023px) {
        .maxim-top-actions {
            display: none !important;
        }
    }

    .maxim-top-action-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #adb5bd;
        font-size: 15px;
        text-decoration: none;
        padding: 5px 6px;
        min-width: 32px;
        min-height: 36px;
        border-radius: 3px;
        transition: color 0.15s, background-color 0.15s;
    }

    .maxim-top-action-link:hover,
    .maxim-top-action-link:focus-visible {
        color: #ffffff;
        background-color: rgba(255,255,255,0.08);
    }

    .maxim-top-action-link.highlight {
        color: #28a745;
    }

    .maxim-top-action-link.highlight:hover {
        color: #2ee257;
    }

    /* Brand Header Indicator */
    .maxim-brand-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-left: 8px;
    }

    .maxim-brand-arrow {
        color: #fd7e14;
        font-weight: bold;
        font-size: 16px;
    }

    .maxim-brand-name {
        color: #ffffff;
        font-weight: 700;
        font-size: 15px;
        letter-spacing: 0.3px;
    }

    .maxim-brand-shield {
        position: relative;
        display: inline-flex;
        align-items: center;
        color: #ffc107;
        font-size: 18px;
    }

    /* Sidebar Quick Search Box */
    .maxim-sidebar-search-box {
        padding: 8px 10px !important;
        background-color: #1a1e21;
        border-bottom: 1px solid #2d3238;
        margin-bottom: 2px !important;
    }

    .maxim-search-form {
        display: flex;
        width: 100%;
        position: relative;
    }

    .maxim-search-input {
        width: 100%;
        background-color: #2b3035 !important;
        border: 1px solid #495057 !important;
        color: #f8f9fa !important;
        border-radius: 3px 0 0 3px !important;
        padding: 5px 8px !important;
        font-size: 11.5px !important;
        outline: none !important;
    }

    .maxim-search-input::placeholder {
        color: #868e96 !important;
    }

    .maxim-search-input:focus {
        border-color: #007bff !important;
    }

    .maxim-search-btn {
        background-color: #007bff !important;
        color: #ffffff !important;
        border: 1px solid #007bff !important;
        border-radius: 0 3px 3px 0 !important;
        padding: 5px 10px !important;
        cursor: pointer !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
    }

    .maxim-search-btn:hover {
        background-color: #0069d9 !important;
    }

    .maxim-search-suggestions {
        position: absolute;
        z-index: 10;
        inset: 100% 0 auto;
        max-height: 18rem;
        overflow-y: auto;
        background: #fff;
        color: #212529;
        border: 1px solid #cbd5e1;
        border-radius: 0 0 4px 4px;
        box-shadow: 0 4px 10px rgb(0 0 0 / 20%);
        font-size: 13px;
    }

    .maxim-search-suggestions[x-cloak] {
        display: none;
    }

    .maxim-search-suggestions a,
    .maxim-search-status {
        display: block;
        padding: 7px 10px;
        overflow-wrap: anywhere;
    }

    .maxim-search-suggestions a:is(:hover, :focus-visible) {
        background: #0069d9;
        color: #fff;
    }

    .signal-dashboard-grid {
        display: grid;
        gap: 0.75rem;
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .signal-dashboard-counter,
    .signal-dashboard-card {
        min-width: 0;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
    }

    .signal-dashboard-counter {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        min-height: 52px;
        padding: 6px 14px;
        background: #fff;
        border: 2px solid var(--dashboard-card-color);
        color: #212529;
    }

    .signal-dashboard-counter-icon {
        width: 32px;
        height: 32px;
        flex: none;
        color: var(--dashboard-card-color);
    }

    .signal-dashboard-counter-label {
        display: block;
        font-size: 12px;
        line-height: 1.2;
    }

    .signal-dashboard-count {
        display: block;
        font-size: 22px;
        font-weight: 700;
        line-height: 1.1;
        font-variant-numeric: tabular-nums;
    }

    .signal-dashboard-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 110px;
        background: var(--dashboard-card-color);
        color: #fff;
    }

    .signal-dashboard-card-title > :is(a, span) {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 7px 14px;
        border-radius: 0 0 4px 4px;
        background: rgba(0, 0, 0, 0.16);
        font-size: 13.5px;
        font-weight: 700;
    }

    a.signal-dashboard-counter:hover,
    .signal-dashboard-card-title > a:hover {
        filter: brightness(0.92);
    }

    .signal-dashboard a:focus-visible {
        outline: 2px solid #138496;
        outline-offset: 2px;
    }

    .signal-dashboard-card-chevron {
        width: 16px;
        height: 16px;
        flex: none;
    }

    .signal-dashboard-values {
        display: grid;
        gap: 4px;
        padding: 10px 14px;
    }

    .signal-dashboard-values > div {
        display: flex;
        flex-wrap: wrap;
        flex-direction: row-reverse;
        justify-content: space-between;
        align-items: baseline;
        gap: 0.1rem 0.5rem;
    }

    .signal-dashboard-values dt {
        font-size: 14px;
    }

    .signal-dashboard-values dd {
        font-size: 18px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    @media (max-width: 1023px) {
        .signal-dashboard-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 480px) {
        .signal-dashboard-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    .fi-dashboard-page:has(.reseller-dashboard) {
        --reseller-surface: #fff;
        --reseller-ink: #192d2e;
        --reseller-muted: #526769;
        --reseller-line: #d7e3df;
        --reseller-accent: #17675b;
        --reseller-icon: #e8f4ef;
    }

    .dark .fi-dashboard-page:has(.reseller-dashboard) {
        --reseller-surface: #192c2e;
        --reseller-ink: #edf6f3;
        --reseller-muted: #b4c9c5;
        --reseller-line: #3b5451;
        --reseller-accent: #8fe0c9;
        --reseller-icon: #274840;
    }

    .dark .fi-main:has(.reseller-dashboard) {
        background: #142323 !important;
    }

    .fi-dashboard-page:has(.reseller-dashboard) .fi-header-heading {
        color: var(--reseller-ink) !important;
    }

    .reseller-dashboard-counters,
    .reseller-dashboard-cards {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .reseller-dashboard-counters {
        overflow: hidden;
        margin-bottom: 1rem;
        border: 1px solid var(--reseller-line);
        border-radius: 0.85rem;
        background: #173a38;
        color: #f3fcf8;
    }

    .reseller-dashboard-counter {
        min-width: 0;
        padding: 1rem 1.15rem;
    }

    .reseller-dashboard-counter + .reseller-dashboard-counter {
        border-inline-start: 1px solid #40635b;
    }

    .reseller-dashboard-counters a:hover {
        background: #244b45;
    }

    .reseller-dashboard-counter-label,
    .reseller-dashboard-counter-value {
        display: block;
    }

    .reseller-dashboard-counter-label {
        color: #bfe0d6;
        font-size: var(--panel-text-body);
    }

    .reseller-dashboard-counter-value {
        font-size: clamp(1.625rem, 2.5vw, 2rem);
        font-variant-numeric: tabular-nums;
        line-height: 1.2;
    }

    .reseller-dashboard-sms-progress {
        display: block;
        width: 100%;
        height: 0.3rem;
        margin-top: 0.3rem;
        accent-color: #8fe0c9;
    }

    .reseller-dashboard-icon {
        box-sizing: content-box;
        width: 1.125rem;
        height: 1.125rem;
        padding: 0.5rem;
        flex: none;
        border-radius: 0.55rem;
        background: var(--reseller-icon);
        color: var(--reseller-accent);
    }

    .reseller-dashboard-counter .reseller-dashboard-icon {
        background: #2b554a;
        color: #b6f2dd;
    }

    .reseller-dashboard-arrow {
        width: 0.9rem;
        height: 0.9rem;
        margin-inline-start: auto;
        flex: none;
    }

    .reseller-dashboard-cards {
        gap: 1rem;
    }

    .reseller-dashboard-card {
        min-width: 0;
        padding: 0.9rem 1.1rem;
        border: 1px solid var(--reseller-line);
        border-radius: 0.85rem;
        background: var(--reseller-surface);
        color: var(--reseller-ink);
    }

    .reseller-dashboard-card-title {
        font-size: 1rem;
        font-weight: 700;
    }

    .reseller-dashboard-card a:hover {
        color: var(--reseller-accent);
        text-decoration: underline;
        text-underline-offset: 0.2em;
    }

    .reseller-dashboard a:focus-visible {
        outline: 2px solid #3b9d88;
        outline-offset: 3px;
    }

    .reseller-dashboard-counters a:focus-visible {
        outline-offset: -4px;
    }

    .reseller-dashboard-values {
        margin-top: 0.65rem;
    }

    .reseller-dashboard-values > div {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.25rem 0.65rem;
        padding: 0.32rem 0;
    }

    .reseller-dashboard-values > div + div {
        border-top: 1px solid var(--reseller-line);
    }

    .reseller-dashboard-values dt {
        color: var(--reseller-muted);
        font-size: var(--panel-text-body);
    }

    .reseller-dashboard-values dt a {
        color: var(--reseller-accent);
        text-decoration: underline;
        text-underline-offset: 0.2em;
    }

    .reseller-dashboard-values dd {
        font-size: 1rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    #dashboard-reports {
        scroll-margin-top: 4.5rem;
    }

    .fi-dashboard-page:has(.reseller-dashboard) .fi-wi-chart .fi-section {
        height: 100%;
        border-color: var(--reseller-line) !important;
        border-radius: 0.85rem !important;
        background: var(--reseller-surface) !important;
    }

    .fi-dashboard-page:has(.reseller-dashboard) .fi-wi-chart .fi-section-header-title {
        color: var(--reseller-ink) !important;
    }

    @media (max-width: 980px) {
        .reseller-dashboard-cards {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 580px) {
        .reseller-dashboard-counters,
        .reseller-dashboard-cards {
            grid-template-columns: minmax(0, 1fr);
        }

        .reseller-dashboard-counter + .reseller-dashboard-counter {
            border-inline-start: 0;
            border-top: 1px solid #40635b;
        }
    }

    .zone-financial-grid,
    .zone-analysis-grid,
    .zone-analysis-metrics {
        display: grid;
        gap: 0.75rem;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
    }

    .zone-analysis-grid {
        gap: 1.5rem;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 23rem), 1fr));
    }

    .zone-dashboard-metric {
        padding: 0.875rem;
        overflow-wrap: anywhere;
    }

    .zone-dashboard-anchor {
        scroll-margin-top: 4.5rem;
    }

    .zone-collection-progress {
        display: block;
        width: 100%;
        height: 0.75rem;
        accent-color: #047857;
    }
    .reseller-cash-list,
    .reseller-cash-entry {
        color: #212529;
        font-size: 16px;
        line-height: 1.5;
    }
    .fi-layout:has(.reseller-cash-list, .reseller-cash-entry, .cash-account-ledger) {
        --sidebar-width: 250px;
    }
    .fi-main:has(.reseller-cash-list, .reseller-cash-entry, .cash-account-ledger) {
        background: white !important;
        padding-inline: 23px 15px;
    }
    .reseller-cash-list { padding-top: 44px; }
    .reseller-cash-list td > a:not(.cash-list-action) { margin-left: 8px; }
    .reseller-cash-list h1 {
        text-align: center;
        font-size: 19.2px;
        font-weight: 700;
    }
    .reseller-cash-list-overflow { overflow-x: auto; margin-top: 16px; padding-bottom: 16px; }
    .reseller-cash-list table { border-collapse: collapse; width: 100%; min-width: 620px; }
    .reseller-cash-list table :is(th, td) { border: 1px solid #dee2e6; padding: 12px; text-align: left; }
    .reseller-cash-list table thead th {
        background: #f2f2f2 !important;
        color: #212529 !important;
        font-size: 16px !important;
        font-weight: 700 !important;
        text-transform: none !important;
        letter-spacing: normal !important;
        border: 1px solid #dee2e6 !important;
        padding: 12px !important;
    }
    .reseller-cash-list tbody tr:nth-child(even),
    .reseller-cash-list tfoot { background: #f2f2f2; }
    .reseller-cash-list tfoot { font-weight: 700; font-style: italic; }
    .reseller-cash-list thead th:nth-child(2), .reseller-cash-list thead th:last-child { text-align: right; }
    .reseller-cash-list td.cash-amount { text-align: right; }
    .reseller-cash-list a { color: #007bff; }
    .reseller-cash-list a:hover { text-decoration: underline; }
    .reseller-cash-list .cash-list-action { display: inline-flex; align-items: center; color: #0000ff; }
    .reseller-cash-list .cash-list-action i { font-size: 32px; line-height: 34px; }
    .reseller-cash-entry fieldset { padding-inline: 15px; }
    .reseller-cash-entry legend {
        text-align: center;
        font-weight: 700;
        width: 100%;
        margin-bottom: 16px;
    }
    .reseller-cash-entry:has(.cash-form-voucher) legend { font-size: 24px; font-weight: 400; margin-bottom: 8px; }
    .reseller-cash-entry .cash-form-grid {
        display: grid;
        grid-template-columns: minmax(122px, 30%) minmax(0, 1fr);
        grid-auto-rows: minmax(68px, auto);
        align-items: center;
        border: 1px solid #dee2e6;
    }
    .reseller-cash-entry .cash-form-voucher {
        grid-template-columns: max-content minmax(0, 1fr) max-content minmax(0, 1fr);
        grid-auto-rows: minmax(80px, auto);
    }
    .reseller-cash-entry .cash-form-grid > :is(label, span, dt, dd) { padding: 12px; }
    .reseller-cash-entry :is(input, select, textarea) {
        background-color: #fff;
        color: #212529;
        border: 1px solid #ced4da;
        border-radius: 3px;
        min-height: 36px;
        padding: 5px 8px;
        width: calc(100% - 24px);
        margin-inline: 12px;
    }
    .reseller-cash-entry textarea { min-height: 62px; }
    .reseller-cash-entry .cash-form-buttons { display: flex; justify-content: center; gap: 8px; margin-top: 16px; }
    .reseller-cash-entry button {
        background: #efefef;
        border: 2px outset #5a5a5a;
        color: #000;
        padding: 1px 6px;
    }
    .reseller-cash-entry button:disabled { opacity: .65; }
    .reseller-cash-entry .cash-form-errors { color: #b42318; margin-top: 12px; }
    @media (max-width: 720px) {
        .reseller-cash-entry .cash-form-voucher { grid-template-columns: max-content minmax(0, 1fr); }
    }
    .cash-account-ledger { color: #212529; font-size: 13px; line-height: 1.5; }
    .cash-account-ledger h1 { background: #17a2b8; color: white; font-weight: 700; padding: 5px 8px; }
    .cash-account-ledger .ledger-filters {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px 22px;
        padding: 12px 15px;
        background: #f7f7f7;
        border: 1px solid #dee2e6;
    }
    .cash-account-ledger :is(.ledger-filters label, .ledger-date-range, .ledger-search label) {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .cash-account-ledger .ledger-date-range { flex-wrap: wrap; }
    .cash-account-ledger :is(input, select) {
        border: 1px solid #aaa;
        background-color: white;
        color: #212529;
        border-radius: 3px;
        font-size: inherit;
        padding: 4px 7px;
        min-height: 29px;
    }
    .cash-account-ledger .ledger-context { padding: 12px 15px; }
    .cash-account-ledger .ledger-grid { padding-inline: 15px; }
    .cash-account-ledger .ledger-controls { margin-bottom: 6px; }
    .cash-account-ledger .ledger-export { display: flex; align-items: center; gap: 4px; margin-bottom: 8px; }
    .cash-account-ledger .ledger-export a,
    .cash-account-ledger :is(.ledger-export, .ledger-date-range, .ledger-pagination) button {
        background: linear-gradient(white, #e9e9e9);
        border: 1px solid #bbb;
        border-radius: 3px;
        padding: 5px 11px;
    }
    .cash-account-ledger button:disabled { opacity: .55; }
    .cash-account-ledger .ledger-search,
    .cash-account-ledger .ledger-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
    .cash-account-ledger .ledger-table-overflow { overflow-x: auto; }
    .cash-account-ledger table { border-collapse: collapse; width: 100%; min-width: 760px; }
    .cash-account-ledger table :is(td, th) { border: 1px solid #ddd; padding: 10px 18px; text-align: left; }
    .cash-account-ledger table thead th {
        background: #f2f2f2 !important;
        color: #212529 !important;
        font-weight: 400 !important;
        text-transform: none !important;
        font-size: inherit !important;
        letter-spacing: normal !important;
        border: 1px solid #ddd !important;
        padding: 10px 14px 10px 18px !important;
    }
    .cash-account-ledger thead button { display: flex; justify-content: space-between; gap: 10px; width: 100%; white-space: nowrap; }
    .cash-account-ledger thead button span { color: #777; }
    .cash-account-ledger .ledger-balance-header { background: #eee; font-weight: 700; }
    .cash-account-ledger tbody tr:nth-child(even), .cash-account-ledger tfoot { background: #f7f7f7; }
    .cash-account-ledger td.ledger-amount { text-align: right; font-variant-numeric: tabular-nums; }
    .cash-account-ledger .ledger-pagination { margin-top: 8px; }
    .cash-account-ledger .ledger-errors { color: #b42318; padding: 8px 15px 0; }
    .mobile-only {
        display: none;
    }

    .customer-list-controls {
        display: contents;
    }

    .customer-list-search-field .mobile-only {
        display: none;
    }

    #customer-list-search::placeholder {
        color: transparent;
    }

    @media screen and (max-width: 639px) {
        .fi-topbar > nav:has(> .fi-topbar-open-sidebar-btn) {
            gap: 8px;
            padding-inline: 16px !important;
        }

        .fi-topbar > nav > :is(.fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn) {
            order: -1;
            flex: none;
            width: 2.75rem;
            height: 2.75rem;
            margin: 0;
        }

        .fi-topbar .fi-user-menu button {
            display: grid;
            width: 2.75rem;
            height: 2.75rem;
            place-items: center;
        }

        .fi-header > div:last-child {
            align-self: flex-start !important;
        }

        .fi-header :is(.fi-btn, .fi-icon-btn) {
            min-height: 2.75rem !important;
        }

        .mobile-only {
            display: revert;
        }

        .mobile-card-table {
            --mobile-card-border: #dbe3eb;
            --mobile-card-label: #475569;
            display: block;
            position: relative;
            min-width: 0 !important;
            width: 100%;
            white-space: normal !important;
        }

        .mobile-card-table > thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
            white-space: nowrap;
        }

        .mobile-card-table > colgroup {
            display: none;
        }

        .mobile-card-table > :is(tbody, tfoot) {
            display: block;
        }

        .mobile-card-table > :is(tbody, tfoot) > tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            column-gap: 0.875rem;
            padding: 0.75rem;
        }

        .mobile-card-table > :is(tbody, tfoot) > tr > :is(td, th) {
            display: block;
            min-width: 0;
            padding: 0.375rem 0 !important;
            border: 0 !important;
            text-align: start !important;
            white-space: normal !important;
            overflow-wrap: anywhere;
        }

        .mobile-card-table > :is(tbody, tfoot) > tr > :is(:first-child, [colspan]) {
            grid-column: 1 / -1;
        }

        .mobile-card-table td[data-mobile-label]::before {
            display: block;
            margin-bottom: 0.125rem;
            color: var(--mobile-card-label);
            font-size: var(--panel-text-caption);
            font-weight: 600;
            line-height: 1.35;
            content: attr(data-mobile-label) / "";
        }

        .mobile-card-table td[data-mobile-empty] {
            display: none;
        }

        .customer-list-controls {
            --customer-control-surface: #fff;
            --customer-control-subtle: #f8fafc;
            --customer-control-border: #cbd5e1;
            --customer-control-text: #1e293b;
            --customer-control-muted: #475569;
            --customer-control-accent: #0f766e;
            display: grid;
            gap: 0.625rem;
            padding: 0.75rem;
            border: 1px solid var(--customer-control-border);
            border-radius: 0.875rem;
            background: var(--customer-control-surface);
            color: var(--customer-control-text);
            font-size: 0.8125rem;
        }

        .dark .customer-list-controls {
            --customer-control-surface: #172033;
            --customer-control-subtle: #1e293b;
            --customer-control-border: #475569;
            --customer-control-text: #f1f5f9;
            --customer-control-muted: #cbd5e1;
            --customer-control-accent: #5eead4;
        }

        .customer-list-controls .customer-filter {
            border: 0;
            background: transparent;
        }

        .customer-list-controls .customer-filter-toolbar {
            gap: 0.5rem;
            padding: 0;
        }

        .customer-list-controls .customer-filter-toolbar button {
            border-color: var(--customer-control-accent);
            border-radius: 0.5rem;
            background: var(--customer-control-subtle);
            color: var(--customer-control-accent);
        }

        .customer-list-controls .customer-filter-status {
            max-inline-size: 100%;
            overflow-wrap: anywhere;
        }

        .customer-list-controls .customer-filter-form {
            margin-top: 0.625rem;
            padding: 0.75rem 0 0;
        }

        .customer-list-controls .customer-list-batch {
            text-align: start !important;
            border-top: 1px solid var(--customer-control-border);
        }

        .customer-list-controls .customer-list-batch-actions {
            justify-content: flex-start !important;
        }

        .customer-list-controls .customer-list-select-all {
            gap: 0.5rem !important;
            min-height: 2.75rem;
            color: var(--customer-control-text) !important;
            font-size: inherit !important;
            font-weight: 600 !important;
        }

        .customer-list-select-all input {
            accent-color: var(--customer-control-accent);
        }

        .customer-list-controls .customer-list-toolbar,
        .customer-list-controls .customer-list-search {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr);
            min-width: 0;
            gap: 0.625rem !important;
        }

        .customer-list-controls .customer-list-utilities {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 0.5rem !important;
        }

        .customer-list-controls .dt-buttons {
            flex: 1 0 8rem;
            border-color: var(--customer-control-border) !important;
            border-radius: 0.5rem !important;
        }

        .customer-list-controls .dt-buttons button {
            flex: 1;
            padding-inline: 0.375rem !important;
            border-color: var(--customer-control-border) !important;
            background: var(--customer-control-subtle) !important;
            color: var(--customer-control-text) !important;
            font-size: inherit !important;
        }

        .customer-list-page-control label {
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.375rem;
            color: var(--customer-control-muted);
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .customer-list-page-control label::after {
            content: "";
            position: absolute;
            inset-inline-end: 0.625rem;
            width: 0.375rem;
            height: 0.375rem;
            margin-top: -0.125rem;
            border: solid var(--customer-control-muted);
            border-width: 0 1.5px 1.5px 0;
            transform: rotate(45deg);
            pointer-events: none;
        }

        .customer-list-controls .customer-list-page-size {
            appearance: none;
            min-width: 3.625rem;
            padding-inline: 0.375rem 1.25rem !important;
        }

        .customer-list-controls .customer-list-desktop-copy {
            display: none;
        }

        .customer-list-search-field {
            position: relative;
        }

        .customer-list-search-field label {
            position: absolute;
            inset-inline-start: 0.75rem;
            color: var(--customer-control-muted) !important;
        }

        .customer-list-controls .customer-list-search-field .mobile-only {
            display: block;
        }

        .customer-list-controls :is(#customer-list-search, .customer-list-page-size) {
            border: 1px solid var(--customer-control-border) !important;
            border-radius: 0.5rem !important;
            background-color: var(--customer-control-surface) !important;
            color: var(--customer-control-text) !important;
        }

        .customer-list-controls #customer-list-search {
            width: 100% !important;
            min-width: 0;
            padding-inline-start: 2.25rem !important;
        }

        .customer-list-controls #customer-list-search::placeholder {
            color: var(--customer-control-muted);
            font-size: 0.875rem;
        }

        .customer-list-controls :is(input, select, button, summary):focus-visible {
            outline: 2px solid var(--customer-control-accent) !important;
            outline-offset: 2px;
        }

        .customer-list-controls .customer-list-toolbar :is(.dt-buttons button, .customer-list-page-size, #customer-list-search),
        .customer-list :is(.customer-filter button, .customer-filter input, .customer-filter select, .dataTables_paginate button),
        .cash-flow-filters :is(input, select) {
            min-height: 2.75rem;
        }

        .customer-list :is(.customer-filter input, .customer-filter select, .customer-list-page-size, #customer-list-search),
        .cash-flow-filters :is(input, select) {
            font-size: 1rem !important;
        }

        .customer-list .dataTables_paginate {
            flex-wrap: wrap;
        }

        .customer-list .customer-list-table {
            --customer-row-height: 2.25rem;
            --customer-header-height: 2.25rem;
            overflow: visible !important;
            border-radius: 0.5rem !important;
            scroll-margin-top: 64px;
        }

        .customer-list-table #customer_table {
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.8125rem;
        }

        #customer_table :is(th, td):nth-child(n + 5),
        #customer_table .customer-list-desktop-label,
        #customer_table .customer-username > span,
        #customer_table .customer-name > a {
            display: none;
        }

        #customer_table thead {
            position: sticky;
            top: 64px;
            z-index: 1;
        }

        #customer_table thead th {
            height: var(--customer-header-height);
            padding: 0 0.25rem !important;
            border-width: 0 1px 0 0 !important;
        }

        #customer_table thead th:first-child {
            width: 11%;
        }

        #customer_table thead th:nth-child(2) {
            width: 24%;
        }

        #customer_table thead th:nth-child(3) {
            width: 34%;
        }

        #customer_table .customer-list-record td {
            height: var(--customer-row-height);
            padding: 0 0.25rem;
            border-width: 0 1px 1px 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        #customer_table .customer-list-record td:nth-child(4),
        #customer_table thead th:nth-child(4) {
            border-right: 0 !important;
        }

        #customer_table .customer-list-record input[type="checkbox"] {
            width: 0.875rem;
            height: 0.875rem;
            vertical-align: middle;
        }

        #customer_table .customer-username {
            max-inline-size: 100%;
            gap: 0.1875rem;
        }

        #customer_table .customer-username > i {
            inline-size: 0.75rem;
            font-size: 0.6875rem !important;
        }

        #customer_table .customer-username > a {
            flex: 1 1 auto;
            min-inline-size: 0;
        }

        #customer_table .customer-name,
        #customer_table :is(.customer-username a, .customer-name .customer-list-long-value) {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .customer-list-summary {
            width: 100%;
            gap: 0.75rem !important;
            padding: 0.75rem !important;
        }

        .customer-list-summary table {
            width: 100%;
        }

        .customer-list-summary-divider {
            width: 100% !important;
            height: 1px !important;
        }

        .customer-list-modal {
            padding: 0.75rem !important;
        }

        .customer-list-modal > div {
            max-height: calc(100dvh - 1.5rem);
            overflow: auto !important;
            overscroll-behavior: contain;
        }

        .cash-flow-filters > div {
            width: 100%;
        }

        .cash-flow-filters :is(input, select) {
            width: 100%;
        }

        .reseller-cash-list {
            padding-top: 1rem;
        }

        .reseller-cash-list .cash-list-action {
            min-width: 2.75rem;
            min-height: 2.75rem;
        }

        .reseller-cash-list .cash-list-action i {
            font-size: 1.375rem;
        }

        .reseller-cash-list .mobile-card-table td:first-child,
        .cash-flow-report .mobile-card-table td:first-child {
            border-bottom: 1px solid var(--mobile-card-border) !important;
            font-weight: 700;
        }

        .reseller-cash-list td[data-mobile-action]:not(:has(a)) {
            display: none;
        }

        .mobile-scroll-hint {
            margin: 0.125rem 0 0.5rem;
            color: #475569;
            font-size: 0.8125rem;
        }

        .dark .mobile-scroll-hint {
            color: #cbd5e1;
        }

        #maxim_matrix_table {
            min-width: 0 !important;
            border-collapse: separate !important;
            border-spacing: 0;
        }

        #maxim_matrix_table tr > :first-child:not([colspan]) {
            position: sticky;
            left: 0;
            z-index: 1;
            min-width: 8rem;
            max-width: 10rem;
            background: inherit;
            box-shadow: 2px 0 3px #0002;
        }

        #maxim_matrix_table thead tr > :first-child {
            white-space: nowrap !important;
        }

        #maxim_matrix_table tbody tr > :first-child a {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .zone-customer-summary .fi-ta-table tr > :nth-child(2) {
            position: sticky;
            left: 0;
            z-index: 1;
            min-width: 7rem !important;
            max-width: 8rem;
            background-color: #fff;
            box-shadow: 2px 0 3px #0002;
        }

        .zone-customer-summary .fi-ta-table tr > :nth-child(2) :is(a, span) {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .dark .zone-customer-summary .fi-ta-table tr > :nth-child(2) {
            background-color: #1f2937;
        }

        .dark .mobile-card-table:not(.reseller-cash-list table) {
            --mobile-card-border: #475569;
            --mobile-card-label: #cbd5e1;
        }
    }

    @media print {
        .fi-layout:has(.cash-account-ledger) :is(.fi-sidebar, .fi-topbar, .ledger-filters, .ledger-controls, .ledger-pagination) {
            display: none !important;
        }
        .cash-account-ledger table { min-width: 0; }
        .cash-account-ledger h1 { color: #212529; background: white; }
    }
</style>
