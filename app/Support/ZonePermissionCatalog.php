<?php

namespace App\Support;

use App\Models\User;
use App\Models\Zone;

class ZonePermissionCatalog
{
    public const MENU_GROUPS = [
        'ACCOUNTS' => [
            'ledger_report' => 'Ledger Report',
            'cash_bank_list' => 'Cash/Bank List',
            'bill_entry' => 'Bill Entry',
            'voucher_entry' => 'Voucher Entry',
            'bank_mapping' => 'Bank User Mapping',
            'daybook' => 'Daybook Report',
            'cheque_report' => 'Cheque Report',
        ],
        'CORPORATE' => [
            'add_corporate' => 'Add Corporate',
            'list_corporate' => 'List Corporate',
            'corporate_packages' => 'PAKAGE',
            'corporate_invoices' => 'All Invoice',
        ],
        'DASHBOARD' => [
            'login_messages' => 'Login Msg',
            'dashboard_page' => 'Deashboard',
            'online_users_all' => 'Online Users (All)',
            'online_customers' => 'Online Users',
            'mis_report' => 'MIS Report',
            'users_by_interface' => 'Users by Interface',
        ],
        'FTTH' => [
            'olt_dashboard' => 'OLT Dashboard',
            'olt_ports' => 'OLT Ports',
        ],
        'HOME / SOHO' => [
            'distribution_boxes' => 'Box',
            'active_customer_summary' => 'Active Customer Summary',
            'new_customer_summary' => 'POP New Customer Summary',
            'inactive_customer_summary' => 'Inactive Customer Summary',
            'unauthorized_customers' => 'UnAuthorized Customer List',
            'add_customer' => 'Add Customer',
            'quick_add_customer' => 'Add Customer (Lessinfo)',
            'list_customers' => 'List Customers',
            'customer_payments' => 'Customer Payments',
            'customer_packages' => 'Packages',
            'pop' => 'POP',
            'search_customer' => 'Search Customer',
            'due_report' => 'Due Report',
        ],
        'REPORTS' => [
            'payment_gateway_report' => 'Payment GW Report',
            'bkash_api_log' => 'bKash API Log',
            'payment_search' => 'Payment Search',
            'connection_link_info' => 'Conn Link Info',
            'high_volume_users' => 'High Volume Users',
            'pop_manager_collection' => 'POP Manager Coll Summ',
        ],
        'SETTINGS' => [
            'change_password' => 'Change Password',
            'authenticator_app' => 'Authenticator App',
            'logout' => 'Logout',
        ],
        'SMS' => [
            'sms_templates' => 'Message Templates',
            'send_sms' => 'Send SMS',
            'sms_report' => 'SMS Report',
            'sms_providers' => 'SMS Provider',
            'sms_configuration' => 'SMS Settings',
            'sms_summary' => 'SMS Summary Report',
            'sms_synced_data' => 'SMS Synced Data',
        ],
        'TICKETS' => [
            'sales_query' => 'Sales Query',
            'list_tickets' => 'List Tickets',
            'list_my_tickets' => 'List My Tickets',
            'add_ticket' => 'Add Ticket',
        ],
        'USERS' => [
            'activity_log' => 'Activity Log',
            'task_list' => 'Task List',
            'online_staff' => 'Online Users',
            'scheduled_actions' => 'Schedule Actions',
            'add_staff' => 'Add User',
            'list_staff' => 'List Users',
        ],
        'VENDOR' => [
            'bkash_payment' => 'bKash Payment',
            'my_payments' => 'My Payments',
            'my_rates' => 'My Rates',
            'online_payment' => 'Online Payment',
        ],
    ];

    public const ACTION_GROUPS = [
        'CORPORATE' => [
            'corp_edit_payment' => 'Corp Edit Payment',
            'new_corp_conn' => 'New Corporate Connection',
        ],
        'FTTH' => [
            'onu_restart' => 'ONU_RESTART',
        ],
        'HOME / SOHO' => [
            'add_pop' => 'Add POP',
            'change_billing_cycle' => 'Billing Cycle Change',
            'billing_cycle_change_bulk' => 'Billing Cycle Change (Bulk)',
            'btrc_form_edit' => 'BTRC FROM EDIT',
            'btrc_form_print' => 'BTRC FROM PRINT',
            'btrc_form_view' => 'BTRC FROM VIEW',
            'bulk_due_entry' => 'Bulk Due Entry',
            'bulk_recharge' => 'Bulk Recharge',
            'credit_customer_add' => 'Credit Customer Add',
            'credit_recharge' => 'Credit Recharge',
            'disconnect_customer_mikrotik' => 'Diconnect Customer from Mikrotik',
            'discount' => 'Discount',
            'due_entry' => 'Due Entry',
            'edit_login_id' => 'Edit Login ID',
            'edit_pop' => 'Edit POP',
            'edit_rcv_amount' => 'EDIT RCV AMOUNT',
            'edit_sw_port' => 'EDIT SW PORT',
            'edit_user_class' => 'EDIT USER CLASS',
            'edit_subscriber' => 'Edit User Info',
            'edit_user_mac' => 'Edit User MAC',
            'edit_user_mobile' => 'Edit User Mobile',
            'edit_user_pop' => 'Edit User POP',
            'edit_customer_payment' => 'EDIT_CUSTOMER_PAYMENT',
            'export_cust_info' => 'EXPORT_CUST_INFO',
            'link_info_edit' => 'LINK_INFO_EDIT',
            'lock_subscriber' => 'Lock/Unlock',
            'add_subscriber' => 'New Connection',
            'change_package' => 'Package Change',
            'permanent_disable' => 'Permanent Disable',
            'permanent_discount' => 'PERMANENT DISCOUNT',
            'renew_subscriber' => 'Recharge',
            'reset_passwords' => 'Reset Customer Pass',
            'return_payment' => 'Return',
            'sms_to_all' => 'SMS_TO_ALL',
        ],
        'SMS' => [
            'sms_send' => 'SMS Send',
            'sms_settings' => 'SMS Settings',
        ],
        'TICKET' => [
            'close_ticket' => 'CLOSE_TKT',
            'create_ticket' => 'Create Ticket',
        ],
        'USERS' => [
            'user_create_staff' => 'Create User',
            'user_edit_staff' => 'Edit User Info',
            'user_login_as_staff' => 'Login as User',
            'view_passwords' => 'View Password',
            'edit_role' => 'EDIT_ROLE',
            'reset_user_pass' => 'Reset User Pass',
            'user_allow_acc_head' => 'User Allow Acc Head',
            'user_edit_action' => 'User Edit Action',
            'user_edit_links' => 'User Edit Links',
        ],
    ];

    private const LEGACY_MENU_KEYS = [
        'session_log' => ['reports'],
        'create_zone' => ['sdt_zone'],
        'general_settings' => ['settings'],
        'router_list' => ['settings'],
        'add_customer_payment' => ['payments', 'customer_payments'],
        'add_corporate' => ['corporate'],
        'list_corporate' => ['corporate'],
        'corporate_invoices' => ['corporate'],
        'login_messages' => ['dashboard', 'reports'],
        'dashboard_page' => ['dashboard'],
        'online_users_all' => ['dashboard', 'reports'],
        'online_customers' => ['subscribers'],
        'mis_report' => ['dashboard', 'reports'],
        'users_by_interface' => ['dashboard', 'reports'],
        'olt_dashboard' => ['olt_sw'],
        'olt_ports' => ['olt_sw'],
        'list_customers' => ['subscribers'],
        'search_customer' => ['subscribers'],
        'customer_payments' => ['payments'],
        'customer_packages' => ['subscribers'],
        'add_customer' => ['subscribers'],
        'quick_add_customer' => ['subscribers'],
        'corporate_packages' => ['corporate'],
        'add_ticket' => ['tickets'],
        'add_staff' => ['users'],
        'sales_query' => ['tickets'],
        'unauthorized_customers' => ['subscribers'],
        'active_customer_summary' => ['reports'],
        'inactive_customer_summary' => ['reports'],
        'new_customer_summary' => ['reports'],
        'zone_payments' => ['sdt_zone'],
        'zone_customer_summary' => ['sdt_zone'],
        'due_report' => ['reports'],
        'payment_gateway_report' => ['reports'],
        'bkash_api_log' => ['reports'],
        'payment_search' => ['reports'],
        'connection_link_info' => ['reports'],
        'high_volume_users' => ['reports'],
        'pop_manager_collection' => ['reports'],
        'change_password' => ['settings'],
        'sms_templates' => ['sms'],
        'send_sms' => ['sms'],
        'sms_report' => ['sms'],
        'sms_providers' => ['sms'],
        'sms_configuration' => ['sms'],
        'sms_summary' => ['sms'],
        'sms_synced_data' => ['sms'],
        'list_tickets' => ['tickets'],
        'list_my_tickets' => ['tickets'],
        'activity_log' => ['users', 'reports'],
        'task_list' => ['users', 'tickets'],
        'online_staff' => ['users'],
        'scheduled_actions' => ['users'],
        'list_staff' => ['users'],
        'my_payments' => ['vendor'],
    ];

    private const LEGACY_ACTION_KEYS = [
        'add_corporate' => ['new_corp_conn'],
        'add_customer' => ['add_subscriber'],
        'quick_add_customer' => ['add_subscriber'],
        'add_ticket' => ['create_ticket'],
        'add_staff' => ['user_create_staff'],
    ];

    /** @return list<string> */
    public static function menuKeys(string $link): array
    {
        return [$link, ...(self::LEGACY_MENU_KEYS[$link] ?? [])];
    }

    public static function menuLinkEnabled(Zone $zone, string $link): bool
    {
        $allowed = $zone->getSetting('menu_link_permissions.'.$link);
        if (is_bool($allowed)) {
            return $allowed;
        }

        $permissions = $zone->menu_permissions ?? [];
        if ($zone->menu_permissions === null || ($permissions === ['dashboard'] && $zone->action_permissions === null && $zone->permissions === null)) {
            $permissions = [...$permissions, ...User::DEFAULT_RESELLER_ACCOUNT_MENUS];
        }

        $actions = $zone->action_permissions ?? $zone->permissions ?? [];

        return array_intersect(self::menuKeys($link), User::normalizeMenuPermissions($permissions)) !== []
            || array_any(self::LEGACY_ACTION_KEYS[$link] ?? [], fn (string $action): bool => array_intersect($actions, User::actionPermissionKeys($action)) !== []);
    }
}
