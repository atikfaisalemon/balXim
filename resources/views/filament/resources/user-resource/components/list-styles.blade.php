<style>
    .fi-main:has(.maxim-user-list) {
        background: #fff !important;
        padding-inline: clamp(14px, 3vw, 38px) !important;
        min-width: 0;
    }

    .fi-layout:has(.maxim-user-list) { --sidebar-width: 250px; }
    .maxim-user-list > section { display: block; padding-block: 0 !important; }
    .maxim-user-content { padding-top: 42px; min-width: 0; }
    .fi-main:has(.maxim-user-list) { max-width: none; }

    @media (min-width: 1024px) {
        .fi-layout:has(.maxim-user-list) :is(.fi-topbar, .fi-topbar nav, .fi-sidebar-header) { height: 81px !important; }
        .fi-main:has(.maxim-user-list) { padding-right: 30px !important; }
    }
    .maxim-user-list { color: #212529; font: 13px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
    .maxim-user-list h1 { margin: 0; font-size: 24px; line-height: 1.5; font-weight: 700; text-align: center; }

    .maxim-user-filters {
        display: grid;
        grid-template-columns: .95fr .9fr 1.04fr 1.4fr 1fr;
        align-items: center;
        gap: 8px;
        padding-inline: 20px;
        min-height: 28px;
    }

    .maxim-user-filters label { font-weight: 700; }
    .maxim-user-filters button, .maxim-user-filters a { justify-self: start; white-space: nowrap; }
    .maxim-user-filters button i, .maxim-user-filters a i, .maxim-user-filters .maxim-user-glyph { color: #347be5; font-size: 26px; }
    .maxim-user-filters select, .maxim-user-toolbar select {
        appearance: auto;
        width: 90px;
        padding: 0 2px;
        border: 1px solid #767676;
        border-radius: 2px;
        background: #fff;
        font: inherit;
        font-weight: 400;
        line-height: normal;
    }
    .maxim-user-filters select:first-child { min-width: 90px; }
    .maxim-user-filters label:first-child select { width: 120px; }
    .maxim-user-toolbar select { width: 75px; }
    .maxim-user-toolbar, .maxim-user-footer { display: flex; align-items: start; justify-content: space-between; gap: 12px; }
    .maxim-user-toolbar { margin-bottom: 10px; }
    .maxim-user-toolbar input {
        margin-left: 4px;
        width: 153px;
        height: 25px;
        padding: 1px 3px;
        border: 2px inset #ccc;
        border-radius: 0;
        background: #fff;
        color: inherit;
        font: inherit;
    }

    .maxim-user-scroll { overflow-x: auto; }
    .maxim-user-scroll table { width: 100%; border-collapse: collapse; border-bottom: 1px solid #111; white-space: nowrap; }
    .maxim-user-scroll thead th {
        position: relative;
        background-color: #80c8ca !important;
        color: #212529 !important;
        font: 700 13px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
        letter-spacing: normal !important;
        text-transform: none !important;
        text-align: left;
        border: 1px solid #dee2e6 !important;
        border-bottom-color: #111 !important;
        padding: 10px 20px 10px 18px !important;
    }
    .maxim-user-list th button { display: block; width: 100%; text-align: inherit; }
    .maxim-user-sort { position: absolute; top: 50%; right: 6px; display: flex; gap: 0; transform: translateY(-50%); color: #c1cbcb; pointer-events: none; }
    .maxim-user-sort span + span { margin-left: -4px; }
    .maxim-user-list th[aria-sort="ascending"] .maxim-user-sort span:first-child,
    .maxim-user-list th[aria-sort="descending"] .maxim-user-sort span:last-child { color: #374151; }
    .maxim-user-scroll td { border: 1px solid #ddd; padding: 4px 6px; text-align: left; vertical-align: top; }
    .maxim-user-scroll tbody tr:nth-child(odd) { background: #f9f9f9; }
    .maxim-user-scroll tbody tr:hover { background: #f6f6f6; }
    .maxim-user-scroll tbody tr:last-child td { border-bottom-color: #111; }
    .maxim-user-scroll td.maxim-user-empty { text-align: center; }

    .fi-modal-window:has(.staff-action-permissions) { max-block-size: calc(100dvh - 2rem); }
    .fi-modal-content:has(.staff-action-permissions) { min-block-size: 0; overflow-y: auto; }
    .fi-modal-window:has(.staff-action-permissions) > :is(.fi-modal-header, .fi-modal-footer) { flex-shrink: 0; }
    .staff-action-permissions table { border-collapse: collapse; min-width: 29rem; }
    .staff-action-permissions :is(th, td) {
        border: 1px solid #dce5e9;
        padding: 8px 12px;
        text-align: start;
        vertical-align: middle;
    }
    .staff-action-permissions :is(thead, th[scope="rowgroup"]) { background: #e6f3f4; color: #134955; }
    .staff-action-permissions tbody tr:nth-child(even) { background: #f5f8fa; }
    .staff-action-permissions th[scope="row"] { font-weight: 500; }
    .staff-action-permissions tr > :last-child { text-align: center; }

    .fi-modal-window:has(.staff-menu-permissions) { max-block-size: calc(100dvh - 2rem); }
    .fi-modal-content:has(.staff-menu-permissions) { min-block-size: 0; overflow-y: auto; }
    .fi-modal-window:has(.staff-menu-permissions) > :is(.fi-modal-header, .fi-modal-footer) { flex-shrink: 0; }
    .fi-modal-window:has(.staff-menu-permissions) .fi-modal-header > div:last-child { flex: 1; text-align: center; }
    .staff-menu-permissions { width: 100%; max-width: 50rem; border: 1px solid #d5e0e5; border-radius: 6px; overflow: hidden; }
    .staff-menu-permissions details + details { border-top: 1px solid #435360; }
    .staff-menu-permissions summary {
        display: flex;
        align-items: center;
        gap: 9px;
        min-height: 46px;
        padding: 9px 15px;
        background: #2d3b47;
        color: #f8fafc;
        cursor: pointer;
        font-size: .875rem;
        font-weight: 700;
        list-style: none;
    }
    .staff-menu-permissions summary::-webkit-details-marker { display: none; }
    .staff-menu-permissions summary:hover { background: #405261; }
    .staff-menu-permissions details[open] summary { background: #1d3540; box-shadow: inset 3px 0 #42b5b9; }
    .staff-menu-permissions summary:focus-visible { outline: 2px solid #61d2d5; outline-offset: -3px; }
    .staff-menu-chevron { margin-inline-start: auto; }
    .staff-menu-permissions details[open] .staff-menu-chevron { transform: rotate(180deg); }
    .staff-menu-option {
        display: flex;
        align-items: center;
        gap: 11px;
        min-height: 40px;
        padding: 8px 16px 8px 36px;
        border-top: 1px solid #e2eaee;
        background: #f5f8fa;
        color: #233643;
        font-size: .875rem;
        cursor: pointer;
    }
    .staff-menu-option:hover { background: #edf5f7; }
    .staff-menu-option:has(input[disabled]) { cursor: default; }
    .staff-menu-note { margin-inline-start: auto; color: #556974; font-size: .75rem; }
    .maxim-user-glyph { display: inline-block; vertical-align: -.125em; }
    .maxim-user-name:hover, .maxim-user-link:hover { text-decoration: underline; }
    .maxim-user-icon { display: inline-block; width: 100%; text-align: center; color: #007bff; font-size: 26px; line-height: 1; }
    .maxim-user-password { color: #000; width: auto; }
    .maxim-user-password + .maxim-user-password { margin-left: 3px; }
    .maxim-user-icon:hover { opacity: .75; }
    .maxim-user-telegram { color: #212529; margin-inline: 7px; }
    .maxim-user-btn {
        display: inline-block;
        border: 1px solid #17a2b8;
        border-radius: 3px;
        padding: 4px 8px;
        color: #17a2b8;
        font-size: 14px;
        line-height: 1.5;
    }
    .maxim-user-btn:hover, .maxim-user-copy { background: #17a2b8; color: #fff; }
    .maxim-user-copy:hover { background: #138496; }
    .maxim-user-2fa {
        display: inline-block;
        min-width: 106px;
        border-radius: 4px;
        padding: 7px 12px;
        background: #545b62;
        color: #fff;
        text-align: center;
        font-size: 16px;
    }
    .maxim-user-2fa.is-on { background: #28a745; }

    .maxim-user-footer { padding-top: 9px; align-items: center; }
    .maxim-user-footer nav { display: flex; align-items: center; gap: 3px; }
    .maxim-user-footer button { color: #333; }
    .maxim-user-footer button:disabled { color: #666; cursor: default; }
    .maxim-user-footer button[aria-current="page"] { border: 1px solid #979797; border-radius: 2px; padding-inline: 5px; background: linear-gradient(#fff, #dcdcdc); }

    @media (max-width: 900px) {
        .maxim-user-filters { display: flex; flex-wrap: wrap; gap: 6px 16px; padding: 0 0 8px; }
        .maxim-user-content { padding-top: 24px; }
    }
</style>
