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
       Signal Icon panel theme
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
        --panel-font-display: 'Iowan Old Style', Georgia, serif;
        --panel-text-caption: 0.8125rem;
        --panel-text-body: 0.9375rem;
        --panel-text-title: clamp(1.625rem, 1.3rem + 1.25vw, 2.125rem);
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
        font-size: var(--panel-text-caption) !important;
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
        font-size: var(--panel-text-body) !important;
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
    .fi-modal-heading {
        font-family: var(--panel-font-display);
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

    .fi-header .fi-ac,
    .fi-header-actions {
        gap: 5px !important;
        row-gap: 5px !important;
        align-items: center !important;
    }

    /* Header Action Buttons - Small, Sleek & Compact */
    .fi-header .fi-btn {
        padding: 4px 9px !important;
        min-height: 2rem !important;
        height: auto !important;
        font-size: var(--panel-text-caption) !important;
        font-weight: 600 !important;
        line-height: 1.35 !important;
        border-radius: 3px !important;
        gap: 4.5px !important;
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
    .fi-dashboard-page:has(.signal-dashboard) .fi-header-heading {
        font-family: inherit;
        font-size: 18px !important;
        letter-spacing: -0.2px;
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

    @media screen and (max-width: 639px) {
        .fi-topbar > nav:has(> .fi-topbar-open-sidebar-btn) {
            padding-left: 0 !important;
        }

        .fi-topbar > nav > :is(.fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn) {
            order: -1;
            flex: none;
            width: 2.75rem;
            height: 2.75rem;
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

        .customer-list-search {
            width: 100%;
            flex-wrap: wrap;
            gap: 0.5rem !important;
        }

        .customer-list-search > div:last-child {
            width: 100%;
        }

        #customer-list-search {
            flex: 1;
            min-width: 0;
        }

        .customer-list :is(.customer-filter button, .customer-filter input, .customer-filter select,
            .dt-buttons button, .dataTables_paginate button, select[wire\\:model\\.live], #customer-list-search),
        .cash-flow-filters :is(input, select) {
            min-height: 2.75rem;
        }

        .customer-list :is(.customer-filter input, .customer-filter select, #customer-list-search),
        .cash-flow-filters :is(input, select) {
            font-size: 1rem !important;
        }

        .customer-list .dataTables_paginate {
            flex-wrap: wrap;
        }

        .customer-list-sort {
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            background: #fff;
            color: #1e293b;
        }

        .customer-list-sort summary {
            min-height: 2.75rem;
            padding: 0.75rem;
            font-weight: 600;
            cursor: pointer;
        }

        .customer-list-sort-options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
            padding: 0 0.75rem 0.75rem;
        }

        .customer-list-sort-options button {
            min-height: 2.75rem;
            padding: 0.25rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.375rem;
        }

        .customer-list-sort-options button[aria-pressed="true"] {
            border-color: #0f766e;
            background: #ecfdf5;
            color: #0f766e;
            font-weight: 700;
        }

        .customer-list .customer-list-table {
            overflow: visible !important;
            border-radius: 0.625rem !important;
        }

        #customer_table tbody tr {
            border-radius: 0.625rem;
        }

        #customer_table tbody td:first-child {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding-top: 0 !important;
            margin-bottom: 0.375rem;
            border-bottom: 1px solid var(--mobile-card-border) !important;
        }

        #customer_table tbody td:first-child::before {
            content: "#";
            margin: 0 -0.25rem 0 0;
        }

        .customer-details-toggle {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            min-height: 2.75rem;
            margin-inline-start: auto;
            color: #0f766e;
            font-size: 0.8125rem;
            font-weight: 700;
        }

        .customer-details-toggle[aria-expanded="true"] i {
            transform: rotate(180deg);
        }

        #customer_table tbody tr:not(.customer-details-open) > .customer-detail-field {
            display: none;
        }

        #customer_table tbody td[colspan] {
            justify-content: center;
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
            min-width: 6.75rem;
            max-width: 8rem;
            white-space: normal !important;
            background: inherit;
            overflow-wrap: anywhere;
            box-shadow: 2px 0 3px #0002;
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

        .dark .mobile-card-table:not(#customer_table, .reseller-cash-list table) {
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
