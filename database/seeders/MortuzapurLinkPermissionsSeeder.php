<?php

namespace Database\Seeders;

use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MortuzapurLinkPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $grantedLinks = [
            'ledger_report', 'cash_bank_list', 'bill_entry', 'voucher_entry', 'bank_mapping', 'daybook', 'cheque_report',
            'add_corporate', 'list_corporate', 'corporate_packages', 'corporate_invoices',
            'login_messages', 'dashboard_page', 'online_users_all', 'online_customers', 'mis_report', 'users_by_interface',
            'distribution_boxes', 'active_customer_summary', 'new_customer_summary', 'inactive_customer_summary',
            'unauthorized_customers', 'add_customer', 'list_customers', 'customer_payments', 'customer_packages',
            'pop', 'search_customer', 'due_report',
            'payment_gateway_report', 'bkash_api_log', 'payment_search', 'connection_link_info',
            'high_volume_users', 'pop_manager_collection',
            'change_password', 'logout',
            'sms_templates', 'send_sms', 'sms_report', 'sms_providers', 'sms_configuration', 'sms_summary', 'sms_synced_data',
            'sales_query', 'list_tickets', 'list_my_tickets', 'add_ticket',
            'activity_log', 'task_list', 'online_staff', 'scheduled_actions', 'add_staff', 'list_staff',
            'my_payments', 'my_rates', 'online_payment',
        ];
        $deniedLinks = ['olt_dashboard', 'olt_ports', 'quick_add_customer', 'bkash_payment'];

        DB::transaction(function () use ($grantedLinks, $deniedLinks): void {
            $zone = Zone::query()->where('sdt_id', '1001')->where('name', 'MORTUZAPUR')->lockForUpdate()->first();
            if ($zone === null) {
                return;
            }

            $settings = $zone->reseller_settings ?? [];
            $settings['menu_link_permissions'] = array_fill_keys($grantedLinks, true) + array_fill_keys($deniedLinks, false);

            $zone->updateQuietly(['reseller_settings' => $settings]);
        });
    }
}
