<?php

namespace App\Support;

use App\Models\User;

class StaffMenuAccess
{
    public const STAFF_MENU_GROUPS = [
        'ACCOUNTS' => [
            'ledger_report' => 'Ledger Report',
            'cash_bank_list' => 'Cash/Bank List',
            'bill_entry' => 'Bill Entry',
            'voucher_entry' => 'Voucher Entry',
            'bank_mapping' => 'Bank User Mapping',
            'daybook' => 'Daybook Report',
        ],
        'DASHBOARD' => [
            'login_messages' => 'Login Msg',
            'online_users_all' => 'Online Users (All)',
            'online_customers' => 'Online Users',
            'users_by_interface' => 'Users by Interface',
        ],
        'HOME / SOHO' => [
            'distribution_boxes' => 'Box',
            'add_customer' => 'Add Customer',
            'list_customers' => 'List Customers',
            'customer_payments' => 'Customer Payments',
            'search_customer' => 'Search Customer',
        ],
        'REPORTS' => [
            'bkash_api_log' => 'bKash API Log',
        ],
        'SDT / ZONE' => [
            'zone_payments' => 'SDT/ZONE Customer Payments',
        ],
        'SETTINGS' => [
            'change_password' => 'Change Password',
            'logout' => 'Logout',
        ],
        'TICKETS' => [
            'sales_query' => 'Sales Query',
            'list_tickets' => 'List Tickets',
            'list_my_tickets' => 'List My Tickets',
            'add_ticket' => 'Add Ticket',
        ],
        'USERS' => [
            'task_list' => 'Task List',
            'scheduled_actions' => 'Schedule Actions',
            'list_staff' => 'List Users',
        ],
    ];

    private const ADDITIONAL_OPTIONS = [
        'authenticator_app' => 'Authenticator App',
        'session_log' => 'Session Log',
        'create_zone' => 'Create SDT / Zone',
        'router_list' => 'Routers',
        'general_settings' => 'System Settings',
        'add_customer_payment' => 'Add Payment',
    ];

    private const LINKS = [
        'areas' => 'area_management',
        'authenticator-app-page' => 'authenticator_app',
        'balance-sheet-page' => 'balance_sheet',
        'bank-mappings' => 'bank_mapping',
        'billing-cycles' => 'billing_cycle',
        'bulk-sms-page' => 'send_sms',
        'cash-bank-accounts' => 'cash_bank_list',
        'cash-bank-accounts/entry/voucher' => 'voucher_entry',
        'change-password-page' => 'change_password',
        'cash-flow-detail-page' => 'cash_flow',
        'cash-flow-page' => 'cash_flow',
        'cheque-records' => 'cheque_report',
        'connection-link-info-page' => 'connection_link_info',
        'corporate-customers' => 'list_corporate',
        'corporate-customers/create' => 'add_corporate',
        'corporate-invoices' => 'corporate_invoices',
        'corporate-packages' => 'corporate_packages',
        'create-ticket-page' => 'add_ticket',
        'customer-analytics-page' => 'reports',
        'customer-count/active' => 'active_customer_summary',
        'customer-count/inactive' => 'inactive_customer_summary',
        'customer-count/new' => 'new_customer_summary',
        'daybook-page' => 'daybook',
        'distribution-boxes' => 'distribution_boxes',
        'due-report-page' => 'due_report',
        'feature-toggles-page' => 'settings',
        'ftth-diagram-page' => 'olt_sw',
        'general-settings-page' => 'general_settings',
        'high-volume-users-page' => 'high_volume_users',
        'hotspot-payment-page' => 'payments',
        'income-statement-page' => 'income_statement',
        'invoices' => 'payments',
        'ip-management-page' => 'reports',
        'ledger-report-page' => 'ledger_report',
        'login-messages-page' => 'login_messages',
        'mis-report-page' => 'mis_report',
        'mobile-banking-log-page' => 'bkash_api_log',
        'my-tickets-page' => 'list_my_tickets',
        'olt-dashboard-page' => 'olt_dashboard',
        'olt-ports' => 'olt_ports',
        'olt-traps-page' => 'olt_sw',
        'olts' => 'olt_ports',
        'online-users-page' => 'online_users_all',
        'onus' => 'olt_ports',
        'optical-power-rules' => 'olt_sw',
        'packages' => 'customer_packages',
        'payment-gateway-report-page' => 'payment_gateway_report',
        'payment-search-page' => 'payment_search',
        'payments' => 'customer_payments',
        'payments/create' => 'add_customer_payment',
        'pop-manager-collection-report-page' => 'pop_manager_collection',
        'pops' => 'pop',
        'quick-add-customer-page' => 'quick_add_customer',
        'routers' => 'router_list',
        'sales-queries' => 'sales_query',
        'scheduled-actions-page' => 'scheduled_actions',
        'session-log-page' => 'session_log',
        'sms-logs' => 'sms_report',
        'sms-providers' => 'sms_providers',
        'sms-setting-page' => 'sms_configuration',
        'sms-summary-page' => 'sms_summary',
        'sms-sync-page' => 'sms_synced_data',
        'sms-templates' => 'sms_templates',
        'subscribers' => 'list_customers',
        'subscribers/create' => 'add_customer',
        'switch-tree-page' => 'olt_sw',
        'tasks' => 'task_list',
        'ticket-topics' => 'tickets',
        'tickets' => 'list_tickets',
        'tickets/create' => 'add_ticket',
        'transaction-search-page' => 'reports',
        'unauthorized-customers-page' => 'unauthorized_customers',
        'user-activity-logs' => 'activity_log',
        'users' => 'list_staff',
        'users/create' => 'add_staff',
        'users/logged-in' => 'online_staff',
        'users-by-interface-page' => 'users_by_interface',
        'vendor-bills' => 'bill_entry',
        'vendor-invoices' => 'vendor',
        'vendor-payment-history-page' => 'my_payments',
        'vendor-tickets' => 'vendor',
        'vouchers' => 'voucher_entry',
        'zone-customer-summary' => 'zone_customer_summary',
        'zone-payments' => 'zone_payments',
        'zones' => 'sdt_zone',
        'zones/create' => 'create_zone',
    ];

    /** @return array<string, string> */
    public static function options(): array
    {
        $links = array_merge(...array_values(ZonePermissionCatalog::MENU_GROUPS));

        return array_merge(...array_values(self::STAFF_MENU_GROUPS)) + User::MENU_PERMISSIONS
            + self::ADDITIONAL_OPTIONS + array_intersect_key($links, array_flip(array_values(self::LINKS)));
    }

    public static function allows(User $user, string $url): bool
    {
        if ($user->managedZone) {
            return true;
        }

        $path = trim(parse_url($url, PHP_URL_PATH) ?: '', '/');
        [$panel, $section, $subpage, $operation] = array_pad(explode('/', $path, 4), 4, null);

        if (! in_array($panel, ['admin', 'zone'], true) || in_array($section, [null, 'dashboard'], true)) {
            return true;
        }

        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $parameters);
        if ($section === 'subscribers' && $subpage === null && ($parameters['matrixFilter'] ?? null) === 'ON') {
            return $user->hasZoneMenuLinkPermission('online_customers', $user->hasZoneMenuLinkPermission('list_customers'));
        }

        $link = $section === 'subscribers' && $subpage === null && ($parameters['searchCustomers'] ?? null) === '1'
            ? 'search_customer'
            : (self::LINKS[$section.'/'.$subpage.'/'.$operation] ?? self::LINKS[$section.'/'.$subpage] ?? self::LINKS[$section] ?? null);
        if ($link !== null && array_key_exists($link, $user->menu_link_permissions ?? [])) {
            return $user->hasZoneMenuLinkPermission($link);
        }

        if ($user->menu_permissions === null) {
            return true;
        }

        if ($link === null) {
            return false;
        }

        if ($user->isMainPop() && $link === 'payment_search'
            && $user->hasAnyActionPermission('full_payment_report', 'payment_receive_report')) {
            return true;
        }

        if ($user->isMainPop() && $link === 'sdt_zone' && $user->hasActionPermission('view_zones')) {
            return true;
        }

        return $user->hasZoneMenuLinkPermission($link);
    }
}
