<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class StaffRolePermissions
{
    private const DEFAULTS = [
        'Operations' => [
            'menu_permissions' => [
                'cash_bank_list', 'bill_entry', 'bank_mapping', 'ledger_report', 'voucher_entry', 'daybook',
                'login_messages', 'users_by_interface', 'online_customers', 'online_users_all',
                'customer_payments', 'add_customer', 'distribution_boxes', 'list_customers', 'search_customer',
                'bkash_api_log', 'zone_payments', 'logout', 'change_password',
                'list_tickets', 'list_my_tickets', 'add_ticket', 'sales_query', 'scheduled_actions', 'list_staff', 'task_list',
            ],
            'action_permissions' => [
                'cash_in', 'new_corp_conn', 'change_billing_cycle', 'bulk_recharge', 'credit_customer_add',
                'view_customer_payment_history', 'disconnect_customer_mikrotik', 'discount', 'due_entry',
                'edit_sw_port', 'edit_customer_location', 'edit_subscriber', 'edit_user_mac', 'edit_user_mobile',
                'link_info_edit', 'lock_subscriber', 'add_subscriber', 'permanent_discount', 'renew_subscriber',
                'reset_passwords', 'return_payment',
            ],
        ],
        'ACCOUNTS' => [
            'menu_permissions' => [
                'cheque_report', 'bill_entry', 'voucher_entry', 'cash_bank_list', 'bank_mapping', 'daybook',
                'add_corporate', 'corporate_invoices', 'list_corporate', 'login_messages', 'online_users_all',
                'online_customers', 'users_by_interface', 'due_report', 'add_customer', 'customer_payments',
                'list_customers', 'search_customer', 'payment_gateway_report', 'bkash_api_log', 'zone_payments',
                'change_password', 'logout', 'sales_query', 'task_list', 'scheduled_actions',
            ],
            'action_permissions' => ['view_customer_payment_history', 'edit_sw_port', 'payment_receive_report'],
        ],
        'CSD' => [
            'menu_permissions' => ['ledger_report', 'zone_payments', 'sales_query', 'task_list'],
            'action_permissions' => [],
        ],
        'SUPPORT' => [
            'menu_permissions' => [
                'login_messages', 'users_by_interface', 'list_customers', 'customer_packages', 'search_customer',
                'distribution_boxes', 'zone_payments', 'change_password', 'logout', 'sales_query', 'list_tickets',
                'list_my_tickets', 'add_ticket', 'task_list', 'scheduled_actions',
            ],
            'action_permissions' => [
                'btrc_form_edit', 'btrc_form_print', 'btrc_form_view', 'view_customer_billing_cycle',
                'view_customer_package_rate', 'view_customer_payment_history', 'view_customer_pop',
                'disconnect_customer_mikrotik', 'edit_sw_port', 'edit_user_class', 'edit_subscriber',
                'edit_user_mac', 'edit_user_mobile', 'reset_passwords', 'view_zones', 'close_ticket', 'create_ticket',
            ],
        ],
        'HR & Admin' => [
            'menu_permissions' => ['zone_payments', 'sales_query', 'task_list'],
            'action_permissions' => [],
        ],
        'NOC' => [
            'menu_permissions' => [
                'ledger_report', 'corporate_packages', 'list_corporate', 'add_corporate', 'online_customers',
                'online_users_all', 'users_by_interface', 'login_messages', 'pop', 'list_customers', 'session_log',
                'customer_payments', 'add_customer', 'distribution_boxes', 'customer_packages', 'billing_cycle',
                'due_report', 'search_customer', 'bkash_api_log', 'zone_payments', 'sdt_zone', 'create_zone',
                'zone_customer_summary', 'router_list', 'general_settings', 'change_password', 'logout',
                'sms_summary', 'sms_synced_data', 'sms_report', 'send_sms', 'sms_configuration', 'sms_providers',
                'sales_query', 'list_tickets', 'list_my_tickets', 'add_ticket', 'list_staff', 'activity_log',
                'add_staff', 'task_list', 'scheduled_actions', 'my_payments',
            ],
            'action_permissions' => [
                'add_pop', 'create_package', 'view_customer_payment_history', 'disconnect_customer_mikrotik',
                'edit_sw_port', 'edit_login_id', 'edit_pop', 'edit_package', 'edit_customer_ip', 'edit_subscriber',
                'edit_user_mac', 'edit_user_mobile', 'edit_user_pop', 'lock_subscriber', 'reset_passwords',
                'add_zone', 'edit_zone', 'reset_zone_password', 'allow_zone_billing_cycle',
                'view_zone_customer_summary', 'add_zone_pop', 'view_zone_package_rates', 'view_zone_payment_report',
                'manage_router_records', 'sms_send', 'sms_settings', 'close_ticket', 'create_ticket',
            ],
        ],
        'SALES' => [
            'menu_permissions' => ['zone_payments', 'sales_query', 'task_list'],
            'action_permissions' => ['close_ticket'],
        ],
        'BANK' => [
            'menu_permissions' => ['sales_query'],
            'action_permissions' => [],
        ],
        'BILLING' => [
            'menu_permissions' => [
                'bill_entry', 'cheque_report', 'cash_bank_list', 'bank_mapping', 'voucher_entry', 'daybook',
                'corporate_invoices', 'distribution_boxes', 'customer_payments', 'bkash_api_log',
                'add_customer_payment', 'zone_payments', 'sdt_zone', 'change_password', 'sales_query',
                'list_my_tickets', 'task_list',
            ],
            'action_permissions' => [
                'view_customer_payment_history', 'due_entry', 'edit_user_mobile', 'full_payment_report',
                'payment_receive_report', 'view_zones', 'receive_zone_payment', 'add_zone_payment',
                'view_zone_payment_report', 'close_ticket',
            ],
        ],
    ];

    /** @return array{menu_permissions: list<string>, action_permissions: list<string>} */
    public static function forRole(User $actor, string $role): array
    {
        $workspace = $actor->staffWorkspace();
        $stored = DB::table('user_role_permissions')->where('workspace', $workspace)->where('role', $role)->first();
        $defaults = $workspace === 'main' ? self::DEFAULTS[$role] ?? [] : [];

        return [
            'menu_permissions' => self::resolve($stored?->menu_permissions, $defaults['menu_permissions'] ?? []),
            'action_permissions' => self::resolve($stored?->action_permissions, $defaults['action_permissions'] ?? []),
        ];
    }

    /** @param list<string> $default
     * @return list<string>
     */
    private static function resolve(?string $stored, array $default): array
    {
        return $stored === null ? $default : json_decode($stored, true, flags: JSON_THROW_ON_ERROR);
    }
}
