<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\BillingCycle;
use App\Models\DistributionBox;
use App\Models\Invoice;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. POP Infrastructure (Authentic maXim Central Main POP)
        $mainPop = Pop::updateOrCreate(
            ['code' => 'MAIN'],
            [
                'name' => 'Main_POP',
                'customer_prefix' => 'MAIN',
                'is_main' => true,
                'pop_type' => 'pop',
                'manager_name' => 'Md. Atik Faisal',
                'phone' => '01700000001',
                'email' => 'hq@signal.com',
                'address' => 'Core Datacenter, Mohakhali, Dhaka',
                'permissions' => null, // Main POP has all permissions inherently
                'is_active' => true,
                'mac_require' => true,
                'mac_auth' => false,
                'enable_expiry' => true,
            ]
        );

        $mirpurPop = Pop::firstOrCreate(
            ['code' => 'POP-MIR'],
            [
                'name' => 'Mirpur Branch POP',
                'is_main' => false,
                'manager_name' => 'Ariful Islam',
                'phone' => '01955667788',
                'email' => 'mirpur@signal.com',
                'address' => 'Plot 14, Section 10, Mirpur, Dhaka',
                'permissions' => [
                    'create_subscribers',
                    'edit_subscribers',
                    'renew_subscribers',
                    'collect_payments',
                    'check_laser',
                ],
                'is_active' => true,
            ]
        );

        $uttaraPop = Pop::firstOrCreate(
            ['code' => 'POP-UTT'],
            [
                'name' => 'Uttara Branch POP',
                'is_main' => false,
                'manager_name' => 'Hasan Mahmud',
                'phone' => '01711223344',
                'email' => 'uttara@signal.com',
                'address' => 'House 12, Sector 7, Uttara, Dhaka',
                'permissions' => [
                    'create_subscribers',
                    'edit_subscribers',
                    'renew_subscribers',
                    'change_password',
                    'grant_grace_time',
                    'collect_payments',
                    'check_laser',
                ],
                'is_active' => true,
            ]
        );

        // 1. Default Super Admin (Signal Icon HQ)
        $admin = User::firstOrCreate(
            ['email' => 'atikfaisalemon@gmail.com'],
            [
                'name' => 'Signal Icon',
                'username' => 'signal@icon',
                'role' => 'Operations',
                'status' => 'active',
                'mobile' => '01711895223',
                'address' => 'Gopinathpur, Akkelpur, Joypurhat.',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
                'cash_group' => 'CASH',
                'password' => Hash::make('Admin@Emon@2026#'),
                'plain_password_hint' => 'Admin@Emon@2026#',
                'pop_id' => $mainPop->id,
            ]
        );
        $admin->update([
            'username' => 'signal@icon',
            'role' => 'Operations',
            'pop_id' => $mainPop->id,
            'plain_password_hint' => 'Admin@Emon@2026#',
        ]);

        // 2. Md Firoz (Operations Engineer)
        $firoz = User::firstOrCreate(
            ['email' => 'podnarpol@gamil.com'],
            [
                'name' => 'Md Firoz',
                'username' => 'firoz@signalicon',
                'role' => 'Operations',
                'status' => 'active',
                'mobile' => '01703952684',
                'address' => 'Ratnahar, Gopinathpur, Akkelpur, Joypurhat',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
                'cash_group' => 'CASH',
                'password' => Hash::make('password'),
                'plain_password_hint' => 'password',
                'pop_id' => $mainPop->id,
            ]
        );

        // 3. Durjoy Basak (Operations Engineer)
        $durjoy = User::firstOrCreate(
            ['email' => 'durjoyayon@gmail.com'],
            [
                'name' => 'Durjoy Basak',
                'username' => 'durjoy1@signalicon',
                'role' => 'Operations',
                'status' => 'active',
                'mobile' => '01712955616',
                'password' => Hash::make('password'),
                'plain_password_hint' => 'password',
                'pop_id' => $mainPop->id,
            ]
        );

        // Mirpur Branch Operator
        $mirpurUser = User::firstOrCreate(
            ['email' => 'mirpur@signal.com'],
            [
                'name' => 'Mirpur POP Operator',
                'username' => 'mirpur_op',
                'role' => 'SUPPORT',
                'password' => Hash::make('password'),
                'plain_password_hint' => 'password',
                'pop_id' => $mirpurPop->id,
            ]
        );
        $mirpurUser->update(['pop_id' => $mirpurPop->id]);

        // Uttara Branch Operator
        $uttaraUser = User::firstOrCreate(
            ['email' => 'uttara@signal.com'],
            [
                'name' => 'Uttara POP Operator',
                'username' => 'uttara_op',
                'role' => 'SUPPORT',
                'password' => Hash::make('password'),
                'plain_password_hint' => 'password',
                'pop_id' => $uttaraPop->id,
            ]
        );
        $uttaraUser->update(['pop_id' => $uttaraPop->id]);

        // Starter Areas
        $areaUttara = Area::firstOrCreate(
            ['name' => 'Uttara Sector 7'],
            ['code' => 'UTT-07', 'description' => 'Sector 7, Uttara Model Town']
        );

        $areaDhanmondi = Area::firstOrCreate(
            ['name' => 'Dhanmondi'],
            ['code' => 'DHM-01', 'description' => 'Dhanmondi Residential Area']
        );

        $areaMirpur = Area::firstOrCreate(
            ['name' => 'Mirpur 10'],
            ['code' => 'MIR-10', 'description' => 'Mirpur 10 Circle and Surrounding']
        );

        // Starter Internet Packages
        $pkg10 = Package::firstOrCreate(
            ['name' => '10 Mbps Regular'],
            [
                'price' => 500.00,
                'download_speed' => '10M',
                'upload_speed' => '10M',
                'mikrotik_profile' => '10M_Profile',
                'validity_days' => 30,
                'is_active' => true,
                'description' => 'Entry level high speed package',
            ]
        );

        $pkg20 = Package::firstOrCreate(
            ['name' => '20 Mbps Standard'],
            [
                'price' => 800.00,
                'download_speed' => '20M',
                'upload_speed' => '20M',
                'mikrotik_profile' => '20M_Profile',
                'validity_days' => 30,
                'is_active' => true,
                'description' => 'Standard household package',
            ]
        );

        $pkg30 = Package::firstOrCreate(
            ['name' => '30 Mbps Premium'],
            [
                'price' => 1200.00,
                'download_speed' => '30M',
                'upload_speed' => '30M',
                'mikrotik_profile' => '30M_Profile',
                'validity_days' => 30,
                'is_active' => true,
                'description' => 'High speed premium fiber plan',
            ]
        );

        // Sample Router
        $router = Router::firstOrCreate(
            ['name' => 'Core BRAS MikroTik'],
            [
                'ip_address' => '192.168.88.1',
                'api_port' => 8728,
                'username' => 'admin',
                'password' => 'admin123',
                'use_ssl' => false,
                'is_active' => true,
                'identity' => 'MikroTik-Main',
                'routeros_version' => '7.15',
                'description' => 'Main distribution router located in Server Room',
            ]
        );

        // Sample OLT
        $olt = Olt::firstOrCreate(
            ['name' => 'Central POP BDCOM OLT'],
            [
                'brand' => 'bdcom',
                'ip_address' => '10.10.10.2',
                'snmp_community' => 'public',
                'snmp_port' => 161,
                'telnet_ssh_port' => 23,
                'is_active' => true,
                'description' => 'Core distribution OLT located in Rack 1, Slot 4',
            ]
        );

        // 6. Real SDT Zones (from live maXim billing system)
        $zoneAladipur = Zone::firstOrCreate(
            ['sdt_id' => '1000'],
            [
                'name' => 'ALADIPUR_POP',
                'pop_id' => $mainPop->id,
                'login_username' => 'khalek@signalicon',
                'contact_name' => 'Khalek Mollah',
                'phone' => '01744949686',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
                'address' => 'Gopinathpur, Akkelpur, Joypurhat, Bangladesh',
                'balance' => -1820.48,
                'overdraft_limit' => 2000.00,
                'status' => 'active',
            ]
        );

        $zoneAymapur = Zone::firstOrCreate(
            ['sdt_id' => '1690'],
            [
                'name' => 'AYMAPUR_POP',
                'pop_id' => $mainPop->id,
                'login_username' => 'aymapur@signalicon',
                'contact_name' => 'Md Johny',
                'phone' => '01888231878',
                'mobile_2' => '01727077178',
                'email' => 'mdjohnyjohny443@gmail.com',
                'district' => 'Joypurhat',
                'thana' => 'Khetlal',
                'address' => 'Aymapur, Mahamudpur, Khetlal, Joypurhat',
                'balance' => 67.65,
                'overdraft_limit' => 0.00,
                'status' => 'active',
            ]
        );

        $zoneMortuzapur = Zone::firstOrCreate(
            ['sdt_id' => '1001'],
            [
                'name' => 'MORTUZAPUR',
                'pop_id' => $mainPop->id,
                'login_username' => 'ibrahim@signalicon',
                'contact_name' => 'Ibrahim',
                'phone' => '01713747723',
                'district' => 'Bogura',
                'thana' => 'Dupchancia',
                'address' => 'Mortuzapur, Dupchancia, Bogura',
                'balance' => -6892.48,
                'overdraft_limit' => 30000.00,
                'status' => 'active',
            ]
        );

        // 6.1 Authentic maXim POPs
        $popMain = $mainPop;
        $popMain->update([
            'router_id' => $router->id,
        ]);

        $popAladipur = Pop::updateOrCreate(
            ['code' => 'ALAD'],
            [
                'name' => 'ALADIPUR_POP',
                'is_main' => false,
                'pop_type' => 'pop',
                'zone_id' => $zoneAladipur->id,
                'parent_id' => $popMain->id,
                'router_id' => $router->id,
                'is_active' => true,
                'customer_prefix' => 'ALAD',
                'mac_require' => true,
                'mac_auth' => false,
                'enable_expiry' => true,
            ]
        );

        $popAymapur1 = Pop::updateOrCreate(
            ['code' => 'AYMA1'],
            [
                'name' => 'Aymapur__pop',
                'is_main' => false,
                'pop_type' => 'pop',
                'zone_id' => $zoneAymapur->id,
                'parent_id' => $popMain->id,
                'router_id' => $router->id,
                'is_active' => true,
                'customer_prefix' => 'AYM1',
                'mac_require' => true,
                'mac_auth' => false,
                'enable_expiry' => true,
            ]
        );

        $popAymapur2 = Pop::updateOrCreate(
            ['code' => 'AYMA2'],
            [
                'name' => 'Aymapur_pop',
                'is_main' => false,
                'pop_type' => 'pop',
                'zone_id' => null,
                'parent_id' => $popMain->id,
                'router_id' => $router->id,
                'is_active' => false,
                'address' => 'Aymapur, Mahamudpur, Khetlal, Joypurhat',
                'customer_prefix' => 'AYM2',
                'mac_require' => true,
                'mac_auth' => false,
                'enable_expiry' => true,
            ]
        );

        $popMortuzapur = Pop::updateOrCreate(
            ['code' => 'MORT'],
            [
                'name' => 'mortuzapur_pop',
                'is_main' => false,
                'pop_type' => 'pop',
                'zone_id' => $zoneMortuzapur->id,
                'parent_id' => $popMain->id,
                'router_id' => $router->id,
                'is_active' => true,
                'customer_prefix' => 'MORT',
                'mac_require' => true,
                'mac_auth' => false,
                'enable_expiry' => true,
            ]
        );

        // Link Zones to their respective POPs
        $zoneAladipur->update(['pop_id' => $popAladipur->id]);
        $zoneAymapur->update(['pop_id' => $popAymapur1->id]);
        $zoneMortuzapur->update(['pop_id' => $popMortuzapur->id]);

        // 6.1.1 Zone Operator Users for login
        User::updateOrCreate(
            ['username' => 'khalek@signalicon'],
            [
                'name' => 'Khalek Mollah (ALADIPUR_POP)',
                'email' => 'khalek@signalicon.com',
                'mobile' => '01744949686',
                'role' => 'Operations',
                'status' => 'active',
                'pop_id' => $popAladipur->id,
                'password' => Hash::make('Admin@Emon@2026#'),
                'plain_password_hint' => 'Admin@Emon@2026#',
            ]
        );

        User::updateOrCreate(
            ['username' => 'aymapur@signalicon'],
            [
                'name' => 'Md Johny (AYMAPUR_POP)',
                'email' => 'mdjohnyjohny443@gmail.com',
                'mobile' => '01888231878',
                'role' => 'Operations',
                'status' => 'active',
                'pop_id' => $popAymapur1->id,
                'password' => Hash::make('Admin@Emon@2026#'),
                'plain_password_hint' => 'Admin@Emon@2026#',
            ]
        );

        User::updateOrCreate(
            ['username' => 'ibrahim@signalicon'],
            [
                'name' => 'Ibrahim (MORTUZAPUR)',
                'email' => 'ibrahim@signalicon.com',
                'mobile' => '01713747723',
                'role' => 'Operations',
                'status' => 'active',
                'pop_id' => $popMortuzapur->id,
                'password' => Hash::make('Admin@Emon@2026#'),
                'plain_password_hint' => 'Admin@Emon@2026#',
            ]
        );

        // 6.2 Standard Billing Cycles
        BillingCycle::firstOrCreate(['name' => 'Day of 1'], ['cycle_day' => 1, 'type' => 'calendar_day', 'is_active' => true]);
        BillingCycle::firstOrCreate(['name' => 'Day of 10'], ['cycle_day' => 10, 'type' => 'calendar_day', 'is_active' => true]);
        BillingCycle::firstOrCreate(['name' => 'Day of 15'], ['cycle_day' => 15, 'type' => 'calendar_day', 'is_active' => true]);
        BillingCycle::firstOrCreate(['name' => 'Day of 20'], ['cycle_day' => 20, 'type' => 'calendar_day', 'is_active' => true]);
        BillingCycle::firstOrCreate(['name' => 'Monthly Rolling (30 Days)'], ['cycle_day' => 1, 'type' => 'rolling', 'is_active' => true]);

        // Seed Distribution Boxes
        $boxAladipur = DistributionBox::firstOrCreate(
            ['name' => 'TJ-Box 01 (Aladipur)'],
            [
                'zone_id' => $zoneAladipur->id,
                'pop_id' => $mainPop->id,
                'thana' => 'Akkelpur',
                'location_details' => 'Gopinathpur Bazar, Pole #4',
                'capacity_ports' => 8,
                'status' => 'active',
            ]
        );

        $boxAymapur = DistributionBox::firstOrCreate(
            ['name' => 'TJ-Box 02 (Aymapur)'],
            [
                'zone_id' => $zoneAymapur->id,
                'pop_id' => $mainPop->id,
                'thana' => 'Khetlal',
                'location_details' => 'Mahamudpur More, Splitter Box #2',
                'capacity_ports' => 16,
                'status' => 'active',
            ]
        );

        // 7. Starter Subscribers matching maXim billing
        $subTomal = Subscriber::firstOrCreate(
            ['pppoe_username' => 'tomal@signalicon'],
            [
                'customer_id' => '1014',
                'name' => 'Tomal Hossain',
                'phone' => '01712345678',
                'email' => 'tomal@signalicon.com',
                'nid_number' => '19922692512345678',
                'father_name' => 'Md. Rustam Ali',
                'mother_name' => 'Rasheda Begum',
                'occupation' => 'Businessman',
                'date_of_birth' => '1992-08-14',
                'house_no' => 'Holding 12',
                'road_no' => 'Main Road',
                'flat_level' => '1st Floor',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
                'address' => 'Gopinathpur Bazar, Akkelpur, Joypurhat',
                'pop_id' => $mainPop->id,
                'zone_id' => $zoneAladipur->id,
                'box_id' => $boxAladipur->id,
                'pppoe_password' => 'tomal@123',
                'connection_type' => 'home_pppoe',
                'router_id' => $router->id,
                'package_id' => $pkg20->id,
                'expiry_date' => now()->addDays(25),
                'balance' => 0.00,
                'monthly_discount' => 100.00,
                'billing_cycle_day' => 10,
                'status' => 'active',
                'billing_cycle' => 'monthly_rolling',
                'comment' => 'Splitter #1, Port 2 (maXim ID: 98265)',
            ]
        );
        $subTomal->update([
            'customer_id' => '1014',
            'connection_type' => 'home_pppoe',
            'billing_cycle_day' => 10,
            'monthly_discount' => 100.00,
            'district' => 'Joypurhat',
            'thana' => 'Akkelpur',
            'nid_number' => '19922692512345678',
        ]);

        $sub1 = Subscriber::firstOrCreate(
            ['pppoe_username' => 'hasan_10m'],
            [
                'customer_id' => '1044',
                'name' => 'Hasan Mahmud',
                'phone' => '01711223344',
                'email' => 'hasan@example.com',
                'nid_number' => '19902692512345678',
                'father_name' => 'Mahmudul Hasan',
                'district' => 'Dhaka',
                'thana' => 'Uttara',
                'address' => 'House 12, Road 4, Sector 7, Uttara, Dhaka',
                'area_id' => $areaUttara->id,
                'pop_id' => $uttaraPop->id,
                'zone_id' => $zoneAladipur->id,
                'box_id' => $boxAladipur->id,
                'pppoe_password' => 'hasan#123',
                'connection_type' => 'home_pppoe',
                'router_id' => $router->id,
                'package_id' => $pkg10->id,
                'expiry_date' => now()->addDays(20),
                'balance' => 0.00,
                'monthly_discount' => 0.00,
                'billing_cycle_day' => 10,
                'status' => 'active',
                'billing_cycle' => 'monthly_rolling',
                'comment' => 'Splitter 1, Port 3',
            ]
        );
        $sub1->update([
            'customer_id' => '1044',
            'connection_type' => 'home_pppoe',
            'billing_cycle_day' => 10,
        ]);

        $sub2 = Subscriber::firstOrCreate(
            ['pppoe_username' => 'tanvir_20m'],
            [
                'customer_id' => '1052',
                'name' => 'Tanvir Ahmed',
                'phone' => '01899887766',
                'email' => 'tanvir@example.com',
                'nid_number' => '19932692512345678',
                'district' => 'Dhaka',
                'thana' => 'Dhanmondi',
                'address' => 'Flat 5B, Green Tower, Dhanmondi, Dhaka',
                'area_id' => $areaDhanmondi->id,
                'pop_id' => $mainPop->id,
                'zone_id' => $zoneAymapur->id,
                'box_id' => $boxAymapur->id,
                'pppoe_password' => 'tanvir#2026',
                'connection_type' => 'office_pppoe',
                'router_id' => $router->id,
                'package_id' => $pkg20->id,
                'expiry_date' => now()->addDays(2), // Expiring soon!
                'balance' => -800.00, // Due 800
                'monthly_discount' => 0.00,
                'billing_cycle_day' => 15,
                'status' => 'active',
                'billing_cycle' => 'monthly_rolling',
                'comment' => 'Expiring in 2 days',
            ]
        );
        $sub2->update([
            'customer_id' => '1052',
            'connection_type' => 'office_pppoe',
            'billing_cycle_day' => 15,
            'balance' => -800.00,
        ]);

        $sub3 = Subscriber::firstOrCreate(
            ['pppoe_username' => 'arif_expired'],
            [
                'customer_id' => '1060',
                'name' => 'Ariful Islam',
                'phone' => '01955667788',
                'email' => 'arif@example.com',
                'nid_number' => '19952692512345678',
                'district' => 'Dhaka',
                'thana' => 'Mirpur',
                'address' => 'House 45, Mirpur 10, Dhaka',
                'area_id' => $areaMirpur->id,
                'pop_id' => $mirpurPop->id,
                'zone_id' => $zoneMortuzapur->id,
                'pppoe_password' => 'arif#pass',
                'connection_type' => 'home_pppoe',
                'router_id' => $router->id,
                'package_id' => $pkg10->id,
                'expiry_date' => now()->subDays(3), // Expired!
                'balance' => -500.00, // Due 500
                'monthly_discount' => 0.00,
                'billing_cycle_day' => 1,
                'status' => 'expired',
                'billing_cycle' => 'monthly_rolling',
                'comment' => 'Payment due',
            ]
        );
        $sub3->update([
            'customer_id' => '1060',
            'connection_type' => 'home_pppoe',
            'billing_cycle_day' => 1,
            'balance' => -500.00,
        ]);

        // Link ONUs with Optical Laser Power readings
        Onu::firstOrCreate(
            ['olt_id' => $olt->id, 'pon_port' => 'EPON0/1', 'onu_id' => 1],
            [
                'subscriber_id' => $sub1->id,
                'name' => 'Hasan ONU (BDCOM 1004TB)',
                'mac_or_sn' => 'E067.B3A1.2291',
                'last_rx_power' => -18.85, // Optimal (Green)
                'last_tx_power' => 2.15,
                'status' => 'online',
                'last_checked_at' => now()->subMinutes(15),
            ]
        );

        Onu::firstOrCreate(
            ['olt_id' => $olt->id, 'pon_port' => 'EPON0/1', 'onu_id' => 2],
            [
                'subscriber_id' => $sub2->id,
                'name' => 'Tanvir ONU (VSOL V2801)',
                'mac_or_sn' => 'E067.B3A1.2292',
                'last_rx_power' => -24.40, // High attenuation (Yellow)
                'last_tx_power' => 2.10,
                'status' => 'online',
                'last_checked_at' => now()->subMinutes(30),
            ]
        );

        Onu::firstOrCreate(
            ['olt_id' => $olt->id, 'pon_port' => 'EPON0/2', 'onu_id' => 1],
            [
                'subscriber_id' => $sub3->id,
                'name' => 'Arif ONU (Huawei HG8010H)',
                'mac_or_sn' => '4857.5443.99A1',
                'last_rx_power' => -28.50, // Critical signal (Red)
                'last_tx_power' => 0.00,
                'status' => 'los',
                'last_checked_at' => now()->subHours(1),
            ]
        );

        // Seed Sample Invoices
        $inv1 = Invoice::firstOrCreate(
            ['invoice_number' => 'INV-202609-0001'],
            [
                'subscriber_id' => $sub1->id,
                'package_id' => $pkg10->id,
                'amount' => 500.00,
                'due_date' => now()->subDays(5),
                'status' => 'paid',
                'paid_at' => now()->subDays(5),
                'notes' => 'Monthly bill paid via bKash',
            ]
        );

        // Seed Payment Receipt for Invoice 1
        Payment::firstOrCreate(
            ['invoice_id' => $inv1->id],
            [
                'subscriber_id' => $sub1->id,
                'amount' => 500.00,
                'payment_method' => 'bkash',
                'transaction_id' => '9KJ882A1B',
                'received_by' => 'System / Online bKash',
                'payment_date' => now()->subDays(5),
                'notes' => 'Automatic online recharge',
            ]
        );

        Invoice::firstOrCreate(
            ['invoice_number' => 'INV-202609-0002'],
            [
                'subscriber_id' => $sub2->id,
                'package_id' => $pkg20->id,
                'amount' => 800.00,
                'due_date' => now()->addDays(2),
                'status' => 'unpaid',
                'notes' => 'Current cycle bill',
            ]
        );

        Invoice::firstOrCreate(
            ['invoice_number' => 'INV-202609-0003'],
            [
                'subscriber_id' => $sub3->id,
                'package_id' => $pkg10->id,
                'amount' => 500.00,
                'due_date' => now()->subDays(3),
                'status' => 'unpaid',
                'notes' => 'Overdue payment - account disconnected',
            ]
        );

        // Seed Accounting module (Chart of Accounts, Cash/Bank Drawers)
        $this->call(AccountingSeeder::class);

        // Seed Maxim Replication module (Tickets, SMS, Corporate, FTTH, Reports, Vendor)
        $this->call(MaximReplicationSeeder::class);
        $this->call(MortuzapurLinkPermissionsSeeder::class);
    }
}
