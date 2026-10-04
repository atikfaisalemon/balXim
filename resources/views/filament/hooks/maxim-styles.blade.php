<script>
    (function () {
        try {
            var raw = localStorage.getItem('collapsedGroups');
            if (raw) {
                var stored = JSON.parse(raw);
                if (Array.isArray(stored) && stored.length === 0) {
                    localStorage.removeItem('collapsedGroups');
                }
            }
        } catch (e) {}
    })();
</script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<style>
    /* =========================================================
       maXim ISP Billing Theme - Precise Replica for Signal Icon
       ========================================================= */

    :root {
        --maxim-dark: #212529;
        --maxim-dark-sidebar: #212529;
        --maxim-hover-dark: #2c3b41;
        --maxim-cyan: #17a2b8;
        --maxim-cyan-dark: #138496;
        --maxim-blue: #007bff;
        --maxim-green: #28a745;
        --maxim-yellow: #ffc107;
        --maxim-red: #dc3545;
        --maxim-bg-gray: #f4f6f9;
        --maxim-border: #dee2e6;
    }

    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol" !important;
        background-color: var(--maxim-bg-gray) !important;
        color: #212529;
    }

    /* Top Navigation Bar */
    header.fi-topbar,
    .fi-topbar {
        background-color: var(--maxim-dark) !important;
        border-bottom: 1px solid #343a40 !important;
        box-shadow: 0 2px 4px rgba(0,0,0,0.12) !important;
        height: 58px !important;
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
    .fi-dropdown-panel {
        background-color: #ffffff !important;
        border: 1px solid #dee2e6 !important;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15) !important;
        border-radius: 6px !important;
        z-index: 9999 !important;
    }

    .fi-dropdown-panel * {
        color: #212529 !important;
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
        font-size: 13.5px !important;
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
        font-size: 13px !important;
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
    }

    /* Group Labels & Dropdown Headers (e.g. DASHBOARD, SDT / ZONE, HOME / SOHO) */
    .fi-sidebar-group-button {
        cursor: pointer !important;
        border-radius: 4px !important;
        padding: 8px 12px !important;
        margin: 1px 4px !important;
        display: flex !important;
        align-items: center !important;
        transition: background-color 0.15s, color 0.15s !important;
    }

    .fi-sidebar-group-button:hover {
        background-color: var(--maxim-hover-dark) !important;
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

    .fi-sidebar-group .fi-sidebar-group-button:hover::before {
        color: #ffffff !important;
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

    .fi-sidebar-group-button:hover .fi-sidebar-group-label,
    .fi-sidebar-group-button:hover span {
        color: #ffffff !important;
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

    .fi-sidebar-group-button:hover .fi-sidebar-group-collapse-button,
    .fi-sidebar-group-button:hover .fi-sidebar-group-collapse-button::after {
        color: #ffffff !important;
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
        transition: background-color 0.15s, color 0.15s !important;
    }

    .fi-sidebar-item-button span,
    .fi-sidebar-item-label {
        color: #c2c7d0 !important;
        font-size: 12.5px !important;
    }

    .fi-sidebar-item-button:hover {
        background-color: var(--maxim-hover-dark) !important;
        color: #ffffff !important;
    }

    .fi-sidebar-item-button:hover span,
    .fi-sidebar-item-button:hover .fi-sidebar-item-label {
        color: #ffffff !important;
    }

    /* Active Item */
    .fi-sidebar-item.fi-active .fi-sidebar-item-button,
    .fi-sidebar-item-button[aria-current="page"] {
        background-color: var(--maxim-cyan) !important;
        color: #ffffff !important;
        font-weight: 600 !important;
    }

    .fi-sidebar-item.fi-active span,
    .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    .fi-sidebar-item-button[aria-current="page"] span,
    .fi-sidebar-item-button[aria-current="page"] .fi-sidebar-item-label {
        color: #ffffff !important;
        font-weight: 600 !important;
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
        min-height: calc(100vh - 58px) !important;
        padding-top: 14px !important;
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

    /* Table Header: Solid Teal (#17a2b8) with bold white text */
    .fi-ta-header-cell,
    table thead th,
    .fi-ta-table thead tr th {
        background-color: var(--maxim-cyan) !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        font-size: 11.5px !important;
        letter-spacing: 0.3px !important;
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
        font-size: 12.5px !important;
        padding: 8px 10px !important;
        color: #2d3748 !important;
    }

    /* Buttons - maXim style */
    .fi-btn {
        border-radius: 3px !important;
    }

    .fi-btn-primary,
    .fi-btn[type="submit"] {
        background-color: var(--maxim-cyan) !important;
        border-color: var(--maxim-cyan-dark) !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        border-radius: 3px !important;
        box-shadow: 0 1px 2px rgba(0,0,0,0.1) !important;
    }

    .fi-btn-primary:hover,
    .fi-btn[type="submit"]:hover {
        background-color: var(--maxim-cyan-dark) !important;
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
        font-size: 12.5px !important;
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
        row-gap: 10px !important;
        gap: 10px !important;
    }

    /* Compact Header Container */
    .fi-header {
        gap: 6px !important;
        row-gap: 6px !important;
        margin-bottom: 0 !important;
        padding: 0 !important;
    }

    /* Breadcrumbs */
    .fi-breadcrumbs {
        font-size: 11px !important;
        margin-bottom: 2px !important;
        line-height: 1.2 !important;
    }

    .fi-breadcrumbs ol,
    .fi-breadcrumbs li {
        font-size: 11px !important;
        line-height: 1.2 !important;
        gap: 4px !important;
    }

    .fi-breadcrumbs a,
    .fi-breadcrumbs span {
        font-size: 11px !important;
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

    /* Page Heading (Title) */
    .fi-header-heading {
        font-size: 18px !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
        letter-spacing: -0.2px !important;
        color: #212529 !important;
        margin: 0 !important;
    }

    /* Page Subheading */
    .fi-header-subheading {
        font-size: 11.5px !important;
        margin-top: 2px !important;
        color: #6c757d !important;
        line-height: 1.3 !important;
    }

    /* Header Actions Container - Reset Tailwind sm:mt-7 offset */
    .fi-header > div:last-child {
        margin-top: 0 !important;
        align-self: center !important;
    }

    .fi-header .fi-ac,
    .fi-header-actions {
        gap: 5px !important;
        row-gap: 5px !important;
        align-items: center !important;
    }

    /* Header Action Buttons - Small, Sleek & Compact */
    .fi-header .fi-btn {
        padding: 4px 9px !important;
        min-height: 28px !important;
        height: 28px !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        line-height: 1 !important;
        border-radius: 3px !important;
        gap: 4.5px !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08) !important;
        white-space: nowrap !important;
        letter-spacing: 0.1px !important;
    }

    .fi-header .fi-btn .fi-btn-label {
        font-size: 11.5px !important;
        font-weight: 600 !important;
        line-height: 1 !important;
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
        font-size: 14px !important;
    }

    /* Topbar Quick Action Icons Bar */
    .maxim-top-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-right: 14px;
    }

    @media (max-width: 991px) {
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
        border-radius: 3px;
        transition: color 0.15s, background-color 0.15s;
    }

    .maxim-top-action-link:hover {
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

    .maxim-shield-badge {
        position: absolute;
        top: -6px;
        right: -8px;
        background-color: #dc3545;
        color: #ffffff;
        font-size: 9px;
        font-weight: 700;
        padding: 1px 4px;
        border-radius: 8px;
        line-height: 1;
        border: 1px solid #ffffff;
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
</style>
