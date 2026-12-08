<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\CorporateInvoice;
use App\Models\CorporatePackage;
use App\Models\MobileBankingLog;
use App\Models\OpticalPowerRule;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\SmsProvider;
use App\Models\SmsSetting;
use App\Models\SmsTemplate;
use App\Models\Subscriber;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\TicketTopic;
use App\Models\User;
use App\Models\VendorInvoice;
use App\Models\VendorTicket;
use Illuminate\Database\Seeder;

class MaximReplicationSeeder extends Seeder
{
    public function run(): void
    {
        $mainPop = Pop::where('is_main', true)->first();
        $admin = User::where('username', 'signal@icon')->first() ?? User::first();

        // 1. Ticket Topics from live maXim
        $topics = [
            ['name' => 'PC Ethernet Connection', 'type' => 'complain', 'team' => 'Field Support'],
            ['name' => 'New PPPoE Connection', 'type' => 'task', 'team' => 'Installation Team'],
            ['name' => 'New Static Connection', 'type' => 'task', 'team' => 'NOC'],
            ['name' => 'New Corporate Connection Connectivity', 'type' => 'task', 'team' => 'Corporate Sales & NOC'],
            ['name' => 'Internet Speed Slow', 'type' => 'complain', 'team' => 'NOC & Field'],
            ['name' => 'Unstable Connection', 'type' => 'complain', 'team' => 'NOC'],
            ['name' => 'Packet loss', 'type' => 'complain', 'team' => 'NOC'],
            ['name' => 'Link Shift', 'type' => 'task', 'team' => 'Field Support'],
            ['name' => 'High Optical Power loss', 'type' => 'complain', 'team' => 'Fiber Team'],
            ['name' => 'Connect ONU to PC', 'type' => 'task', 'team' => 'Field Support'],
            ['name' => 'ONU Red Signal', 'type' => 'complain', 'team' => 'Fiber Team'],
            ['name' => 'Connected Without Internet', 'type' => 'complain', 'team' => 'Helpdesk'],
        ];

        foreach ($topics as $t) {
            TicketTopic::firstOrCreate(['name' => $t['name']], [
                'type' => $t['type'],
                'team' => $t['team'],
                'is_active' => true,
            ]);
        }

        // 2. SMS Templates & Provider
        $templates = [
            [
                'name' => 'Billing Expiry Reminder',
                'type' => 'billing',
                'message' => 'Dear Customer, your internet account #CUSTOMER_ID# will expire on #EXPIRY_DATE#. Please pay Tk #DUE+RATE# to enjoy uninterrupted service. - Signal Icon',
                'is_unicode' => false,
            ],
            [
                'name' => 'Payment Confirmation Alert',
                'type' => 'payment',
                'message' => 'Dear User, We have received Tk. #AMOUNT# for #CUSTOMER_ID#. Your account will be active until #EXPIRY_DATE#. Thank you. - Signal Icon',
                'is_unicode' => false,
            ],
            [
                'name' => 'Welcome New Customer',
                'type' => 'welcome',
                'message' => 'Welcome to Signal Icon Network! Your user ID is #CUSTOMER_ID#, package: #PACKAGE#. Helpline: 01711895223.',
                'is_unicode' => false,
            ],
            [
                'name' => 'Ticket Open Notification',
                'type' => 'ticket_open',
                'message' => 'Dear Customer, ticket ##TICKET_NO# has been registered for your complain. Our technical team is working on it. - Signal Icon',
                'is_unicode' => false,
            ],
            [
                'name' => 'Ticket Resolved Notification',
                'type' => 'ticket_close',
                'message' => 'Dear Customer, your ticket ##TICKET_NO# has been resolved. Thank you for your patience. - Signal Icon',
                'is_unicode' => false,
            ],
        ];

        foreach ($templates as $tmpl) {
            SmsTemplate::firstOrCreate(['name' => $tmpl['name']], $tmpl);
        }

        SmsProvider::firstOrCreate(['name' => 'Signal Icon SMS Gateway'], [
            'provider_type' => 'SMS',
            'api_url' => 'https://api.sms-gateway.com/v1/send',
            'api_key' => 'SIG_ICON_API_KEY_2026',
            'sender_id' => 'SignalIcon',
            'rate_per_sms' => 0.2500,
            'balance' => 2450.00,
            'is_active' => true,
        ]);

        SmsProvider::firstOrCreate(['name' => 'WhatsApp Business Cloud'], [
            'provider_type' => 'WAPP',
            'api_url' => 'https://graph.facebook.com/v19.0/messages',
            'rate_per_sms' => 0.5000,
            'balance' => 1500.00,
            'is_active' => true,
        ]);

        if ($mainPop) {
            SmsSetting::firstOrCreate(['pop_id' => $mainPop->id], [
                'billing_alert_enabled' => true,
                'billing_alert_days_before' => 2,
                'billing_alert_template' => 'Dear Customer, your internet account #CUSTOMER_ID# will expire on #EXPIRY_DATE#. Please pay Tk #DUE+RATE#. - Signal Icon',
                'payment_alert_enabled' => true,
                'welcome_alert_enabled' => true,
                'ticket_open_alert_enabled' => true,
                'ticket_close_alert_enabled' => true,
            ]);
        }

        // 3. Optical Power Color Rules from live maXim
        OpticalPowerRule::firstOrCreate(['high_power' => -24.0, 'low_power' => -8.0], [
            'rule_name' => 'Optimal Signal Range',
            'color_code' => 'green',
            'remarks' => 'Optimal optical power (-24.0 dBm to -8.0 dBm)',
            'is_active' => true,
        ]);

        OpticalPowerRule::firstOrCreate(['high_power' => -24.001, 'low_power' => -26.0], [
            'rule_name' => 'High Attenuation / Warning',
            'color_code' => 'orange',
            'remarks' => 'Warning attenuation (-24.001 dBm to -26.0 dBm)',
            'is_active' => true,
        ]);

        OpticalPowerRule::firstOrCreate(['high_power' => -99999.0, 'low_power' => -26.001], [
            'rule_name' => 'Critical Loss / LOS',
            'color_code' => 'red',
            'remarks' => 'Critical loss / Red light / Fiber cut',
            'is_active' => true,
        ]);

        // 4. Corporate Packages
        $corp10 = CorporatePackage::firstOrCreate(['name' => 'Corporate Dedicated 10 Mbps CIR'], [
            'bandwidth_cir' => '10 Mbps 1:1',
            'rate_type' => 'Monthly',
            'price' => 5000.00,
            'unit' => 'Mbps',
            'frequency' => 'Monthly',
            'remarks' => 'Dedicated Bandwidth with 99.5% uptime SLA guarantee',
            'is_active' => true,
        ]);

        CorporatePackage::firstOrCreate(['name' => 'Corporate Dedicated 25 Mbps CIR'], [
            'bandwidth_cir' => '25 Mbps 1:1',
            'rate_type' => 'Monthly',
            'price' => 12000.00,
            'unit' => 'Mbps',
            'frequency' => 'Monthly',
            'remarks' => 'Priority peering, 24/7 dedicated account manager',
            'is_active' => true,
        ]);

        // 5. Sample Corporate Customer
        $subCorp = Subscriber::firstOrCreate(
            ['pppoe_username' => 'corp_islami_bank'],
            [
                'customer_id' => 'CORP-1001',
                'name' => 'Islami Bank Bangladesh Ltd - Akkelpur Branch',
                'is_corporate' => true,
                'company_name' => 'Islami Bank Bangladesh Ltd',
                'contact_person' => 'Md. Rezaul Karim (IT Officer)',
                'contact_number' => '01711998877',
                'payment_terms' => '30/15',
                'corporate_package_rate' => 5000.00,
                'phone' => '01711998877',
                'email' => 'akkelpur@islamibankbd.com',
                'address' => 'Station Road, Akkelpur Bazar, Joypurhat',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
                'pop_id' => $mainPop?->id,
                'router_id' => Router::first()?->id,
                'package_id' => Package::first()?->id,
                'expiry_date' => now()->addMonth(),
                'pppoe_password' => 'corp@123',
                'connection_type' => 'static_ip',
                'static_ip' => '103.145.12.50',
                'balance' => 0.00,
                'status' => 'active',
                'sla_details' => '99.5% uptime, 4-hour MTTR response',
            ]
        );

        CorporateInvoice::firstOrCreate(
            ['invoice_number' => 'C-INV-202609-001'],
            [
                'subscriber_id' => $subCorp->id,
                'invoice_for_month' => '2026-09',
                'amount' => 5000.00,
                'vat_amount' => 250.00,
                'total_amount' => 5250.00,
                'paid_amount' => 5250.00,
                'due_amount' => 0.00,
                'payment_terms' => '30/15',
                'status' => 'paid',
                'due_date' => now()->addDays(15),
            ]
        );

        // 6. Sample Ticket
        $topicRed = TicketTopic::where('name', 'ONU Red Signal')->first();
        $sampleSub = Subscriber::where('pppoe_username', 'tanvir_20m')->first() ?? $subCorp;
        Ticket::firstOrCreate(
            ['ticket_number' => 'TKT-2026-00001'],
            [
                'subscriber_id' => $sampleSub->id,
                'topic_id' => $topicRed?->id,
                'topic_name' => $topicRed?->name ?? 'Complain',
                'assigned_to' => $admin?->id,
                'opened_by' => $admin?->id,
                'details' => 'Customer reports red light blinking on ONU after heavy rain.',
                'instructions' => 'Check optical power at TJ box #2 and splice if patch cord is broken.',
                'status' => 'open',
                'priority' => 'high',
                'last_comment' => 'Assigned to field technician for immediate dispatch.',
            ]
        );

        // 7. Vendor Invoices (Upstream Bandwidth)
        VendorInvoice::firstOrCreate(['vendor_name' => 'Summit Communications Ltd', 'invoice_for' => '2026-09'], [
            'invoice_amount' => 85000.00,
            'paid_amount' => 85000.00,
            'due_amount' => 0.00,
            'status' => 'Paid',
            'due_date' => now()->addDays(10),
            'remarks' => 'Monthly 1 Gbps NTTN transmission bill',
        ]);

        VendorInvoice::firstOrCreate(['vendor_name' => 'Fiber@Home Ltd', 'invoice_for' => '2026-09'], [
            'invoice_amount' => 120000.00,
            'paid_amount' => 60000.00,
            'due_amount' => 60000.00,
            'status' => 'Partial',
            'due_date' => now()->addDays(5),
            'remarks' => 'IIG Upstream Bandwidth transit',
        ]);

        // 8. Vendor Ticket
        VendorTicket::firstOrCreate(['ticket_number' => 'VTKT-2026-0001'], [
            'vendor_name' => 'Summit Communications Ltd',
            'topic' => 'High latency on NTTN Bogura-Joypurhat ring',
            'assigned_to' => 'NOC Team',
            'details' => 'Latency jumped to 45ms with 2% packet loss during peak hours.',
            'status' => 'In Progress',
            'opened_at' => now()->subHours(5),
        ]);

        // 9. Tasks
        Task::firstOrCreate(['title' => 'Splice fiber core 4 at Gopinathpur Railway crossing'], [
            'assigned_to' => $admin?->id,
            'priority' => 'high',
            'status' => 'in_progress',
            'due_date' => now()->addDay(),
            'notes' => 'Railway construction works damaged overhead fiber duct.',
            'created_by' => $admin?->id,
        ]);

        // 10. Sample Mobile Banking Log (bKash / Nagad)
        MobileBankingLog::firstOrCreate(['trx_id' => 'BKH98231XA'], [
            'gateway' => 'BKASH',
            'channel' => 'PGW',
            'sender_number' => '01712345678',
            'amount' => 800.00,
            'subscriber_id' => $sampleSub->id,
            'customer_username' => $sampleSub->pppoe_username,
            'pop_id' => $mainPop?->id,
            'status' => 'completed',
            'remarks' => 'Recharge via bKash Checkout URL',
            'ref' => 'WEBHOOK_BKH_98231',
            'received_at' => now()->subHours(2),
        ]);

        // 11. Packages from live maXim
        $pkg15 = Package::firstOrCreate(['name' => '15 Mbps'], [
            'price' => 450.00,
            'download_speed' => '15M',
            'upload_speed' => '15M',
            'mikrotik_profile' => 'profile-15m',
            'validity_days' => 30,
        ]);
        $pkg20 = Package::firstOrCreate(['name' => '20 Mbps'], [
            'price' => 500.00,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'mikrotik_profile' => 'profile-20m',
            'validity_days' => 30,
        ]);
        $pkg12 = Package::firstOrCreate(['name' => '12 Mbps'], [
            'price' => 500.00,
            'download_speed' => '12M',
            'upload_speed' => '12M',
            'mikrotik_profile' => 'profile-12m',
            'validity_days' => 30,
        ]);
        $pkg20Brand = Package::firstOrCreate(['name' => '20 Mbps_Brand'], [
            'price' => 500.00,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'mikrotik_profile' => 'profile-20m-brand',
            'validity_days' => 30,
        ]);
        Package::firstOrCreate(['name' => '8 Mbps'], ['price' => 400.00, 'download_speed' => '8M', 'upload_speed' => '8M', 'mikrotik_profile' => 'profile-8m', 'validity_days' => 30]);
        Package::firstOrCreate(['name' => '10 Mbps'], ['price' => 450.00, 'download_speed' => '10M', 'upload_speed' => '10M', 'mikrotik_profile' => 'profile-10m', 'validity_days' => 30]);
        Package::firstOrCreate(['name' => '25 Mbps'], ['price' => 600.00, 'download_speed' => '25M', 'upload_speed' => '25M', 'mikrotik_profile' => 'profile-25m', 'validity_days' => 30]);

        // 12. Areas from live maXim
        $areaMortuzapur = Area::firstOrCreate(['name' => 'Mortuzapur']);
        $areaRatnahar = Area::firstOrCreate(['name' => 'RATNAHAR']);
        $areaHoripur = Area::firstOrCreate(['name' => 'HORIPUR']);
        Area::firstOrCreate(['name' => 'ALIMAHAMUDPUR']);
        Area::firstOrCreate(['name' => 'BAZAR']);

        // 13. OLTs from live maXim
        $this->call(MaximOltInventorySeeder::class);

        // 14. Real subscribers from live maXim portal
        $liveSubscribers = [
            [
                'customer_id' => '1014',
                'pppoe_username' => 'tomal@signalicon',
                'name' => 'Tomal Bhai',
                'package_id' => $pkg15->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-10 12:00:00',
                'grace_until' => '2026-10-10 23:59:59',
                'last_logout' => '2026-09-28 17:25:10',
                'phone' => '01700000000',
                'created_at' => '2024-11-15 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'area_id' => $areaMortuzapur->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 10,
                'district' => 'Bogura',
                'thana' => 'Dupchanchia',
            ],
            [
                'customer_id' => '1044',
                'pppoe_username' => 'shohagmortu@signalicon',
                'name' => 'Shohag',
                'package_id' => $pkg15->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-10 12:00:00',
                'grace_until' => '2026-10-10 23:59:59',
                'last_logout' => '2026-09-28 17:25:09',
                'phone' => '01700000000',
                'created_at' => '2024-11-15 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'area_id' => $areaMortuzapur->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 10,
                'district' => 'Bogura',
                'thana' => 'Dupchanchia',
            ],
            [
                'customer_id' => '1095',
                'pppoe_username' => 'ibrahimrt@signalicon',
                'name' => 'Ibrahim (RT)',
                'package_id' => $pkg20->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-10 12:00:00',
                'grace_until' => '2026-10-10 23:59:59',
                'last_logout' => '2026-09-28 17:51:57',
                'phone' => '01772930827',
                'created_at' => '2025-12-29 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'house_no' => '9',
                'area_id' => $areaRatnahar->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 10,
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
            ],
            [
                'customer_id' => '1096',
                'pppoe_username' => 'abbarik@signalicon',
                'name' => 'AB Barik',
                'package_id' => $pkg20->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-10 12:00:00',
                'grace_until' => '2026-10-10 23:59:59',
                'last_logout' => '2026-09-28 17:51:53',
                'phone' => '01712345679',
                'created_at' => '2025-12-29 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'house_no' => '10',
                'road_no' => 'POSHIM-PARA',
                'area_id' => $areaHoripur->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 10,
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
            ],
            [
                'customer_id' => '1097',
                'pppoe_username' => 'mahi12@signalicon',
                'name' => 'Mahi',
                'package_id' => $pkg20->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-27 12:00:00',
                'grace_until' => '2026-10-27 23:59:59',
                'last_logout' => '2026-09-28 17:51:47',
                'phone' => '01712345680',
                'created_at' => '2025-12-29 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'house_no' => '10',
                'road_no' => 'POSHIM-PARA',
                'area_id' => $areaHoripur->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 27,
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
            ],
            [
                'customer_id' => '1098',
                'pppoe_username' => 'shipon1@signalicon',
                'name' => 'Shipon Horipur',
                'package_id' => $pkg20->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-10 12:00:00',
                'grace_until' => '2026-10-10 23:59:59',
                'last_logout' => '2026-09-28 17:51:56',
                'phone' => '01318900716',
                'created_at' => '2025-12-29 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'house_no' => '10',
                'road_no' => 'MONDOL-PARA',
                'area_id' => $areaHoripur->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 10,
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
            ],
            [
                'customer_id' => '1099',
                'pppoe_username' => 'vulu@signalicon',
                'name' => 'Vulu',
                'package_id' => $pkg20->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-10 12:00:00',
                'grace_until' => '2026-10-10 23:59:59',
                'last_logout' => '2026-09-28 17:51:29',
                'phone' => '01712345681',
                'created_at' => '2025-12-29 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'house_no' => '10',
                'road_no' => 'POSHIM-PARA',
                'area_id' => $areaHoripur->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 10,
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
            ],
            [
                'customer_id' => '1100',
                'pppoe_username' => 'sobuj13@signalicon',
                'name' => 'Sobuj mekar',
                'package_id' => $pkg20Brand->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-10 12:00:00',
                'grace_until' => '2026-10-10 23:59:59',
                'last_logout' => '2026-09-28 17:51:41',
                'phone' => '01784964645',
                'created_at' => '2025-12-29 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'house_no' => '10',
                'road_no' => 'POSHIM-PARA',
                'area_id' => $areaHoripur->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 10,
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
            ],
            [
                'customer_id' => '1101',
                'pppoe_username' => 'pesta@signalicon',
                'name' => 'Pesta',
                'package_id' => $pkg12->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-10 12:00:00',
                'grace_until' => '2026-10-10 23:59:59',
                'last_logout' => '2026-09-28 17:51:24',
                'phone' => '01773099710',
                'created_at' => '2025-12-29 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'house_no' => '10',
                'road_no' => 'POSHIM-PARA',
                'area_id' => $areaHoripur->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 10,
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
            ],
            [
                'customer_id' => '1102',
                'pppoe_username' => 'litonhori@signalicon',
                'name' => 'Liton',
                'package_id' => $pkg20->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-10 12:00:00',
                'grace_until' => '2026-10-10 23:59:59',
                'last_logout' => '2026-09-28 17:51:36',
                'phone' => '01737841129',
                'created_at' => '2025-12-29 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'house_no' => '10',
                'road_no' => 'POSHIM-PARA',
                'area_id' => $areaHoripur->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 10,
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
            ],
            [
                'customer_id' => '9107',
                'pppoe_username' => 'demo-pppoe@example.test',
                'name' => 'Demo Subscriber',
                'package_id' => $pkg20->id,
                'balance' => 0.00,
                'expiry_date' => '2026-10-10 00:00:00',
                'grace_until' => '2026-10-15 12:00:00',
                'phone' => '01700000000',
                'created_at' => '2025-12-29 10:00:00',
                'status' => 'active',
                'is_locked' => false,
                'house_no' => '10',
                'road_no' => 'Demo Road',
                'address' => '10 Demo Road',
                'mac_address' => '02:00:00:00:00:10',
                'static_ip' => '192.0.2.56',
                'area_id' => $areaHoripur->id,
                'connection_type' => 'home_pppoe',
                'billing_cycle_day' => 10,
                'pppoe_password' => 'demo-pppoe-password',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
            ],
        ];

        $router = Router::first();
        foreach ($liveSubscribers as $subData) {
            $pass = $subData['pppoe_password'] ?? '123456';
            Subscriber::updateOrCreate(
                ['customer_id' => $subData['customer_id']],
                array_merge([
                    'pop_id' => $mainPop?->id,
                    'router_id' => $router?->id,
                    'pppoe_password' => $pass,
                    'monthly_discount' => 0.00,
                ], $subData)
            );
        }
    }
}
