<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class FirozPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $firoz = User::query()->mainPanel()->where('username', 'firoz@signalicon')->sole();

        $firoz->update([
            'menu_permissions' => [
                'dashboard_page', 'login_messages', 'online_users_all', 'users_by_interface', 'online_customers',
                'zone_payments',
                'add_customer', 'list_customers', 'customer_payments', 'distribution_boxes', 'search_customer',
                'list_tickets', 'list_my_tickets', 'add_ticket', 'sales_query',
                'ledger_report', 'cash_bank_list', 'voucher_entry', 'bill_entry', 'daybook', 'bank_mapping',
                'list_staff', 'task_list', 'scheduled_actions', 'bkash_api_log', 'change_password', 'authenticator_app',
            ],
            'action_permissions' => [
                'add_subscriber', 'edit_subscriber', 'create_ticket',
                'reset_user_pass', 'reset_passwords', 'renew_subscriber', 'add_payment', 'disconnect_session',
                'view_customer_password', 'view_customer_link', 'view_customer_payment_history', 'view_customer_ledger', 'view_customer_sms',
                'view_customer_history', 'view_customer_login_messages', 'view_customer_traffic', 'ping_customer', 'sync_mikrotik', 'print_customer_receipt',
                'view_customer_invoice', 'open_customer_router', 'grant_grace_time', 'change_billing_cycle', 'check_laser',
                'lock_subscriber', 'lock_subscriber_with_sms', 'permanent_disable', 'edit_sw_port',
            ],
        ]);
    }
}
