<?php

namespace Database\Seeders;

use App\Models\Pop;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ZoneOperatorSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            [
                'name' => 'Apple djdkld',
                'sdt_id' => '1867',
                'reseller_id' => '332929',
                'cid' => '04337664773b2b2d',
                'login_username' => 'apple@12',
                'password' => 'Admin@11223344',
                'contact_name' => 'MD Atik Faisal Emon',
                'email' => 'atikfaisalemon@gmail.com',
                'phone' => '01712965007',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
                'address' => 'Gopinathpur, Akkelpur, Joypurhat, Bangladesh',
                'balance' => 0.00,
                'overdraft_limit' => 0.00,
                'billing_date' => '2026-09-21',
                'billing_cycle_change_allowed' => true,
                'status' => 'active',
                'parent_name' => 'Signal Icon',
                'account_manager_name' => 'MD Atik Faisal Emon',
                'reseller_settings' => [
                    'whatsapp_policy' => 'YES',
                    'auto_billing_cycle' => 'YES',
                    'new_conn_expired' => 'YES',
                    'new_conn_grace_days' => 0,
                    'bcyallowed' => 1,
                    'show_home_invoice' => 'YES',
                    'download_customer' => 'YES',
                    'corporate_menu' => 'YES',
                    'company_sms' => 'YES',
                    'mfs_add_payment' => 'YES',
                    'mfs_recharge' => 'YES',
                ],
            ],
            [
                'name' => 'AYMAPUR_POP',
                'sdt_id' => '1690',
                'reseller_id' => '159153',
                'cid' => '522ae9dedd482167',
                'login_username' => 'aymapur@signalicon',
                'password' => 'aymapur@',
                'contact_name' => 'Md Johny',
                'email' => 'mdjohnyjohny443@gmail.com',
                'phone' => '01888231878',
                'mobile_2' => '01727077178',
                'district' => 'Joypurhat',
                'thana' => 'Khetlal',
                'address' => 'Aymapur, Mahamudpur, Khetlal , Khetlal , Joypurhat',
                'balance' => 67.65,
                'overdraft_limit' => 0.00,
                'billing_date' => '2026-02-01',
                'billing_cycle_change_allowed' => true,
                'status' => 'active',
                'parent_name' => 'Signal Icon',
                'account_manager_name' => 'Durjoy Basak',
                'reseller_settings' => [
                    'whatsapp_policy' => 'YES',
                    'auto_billing_cycle' => 'YES',
                    'new_conn_expired' => 'YES',
                    'new_conn_grace_days' => 1,
                    'bcyallowed' => 1,
                    'show_home_invoice' => 'YES',
                    'download_customer' => 'YES',
                    'corporate_menu' => 'YES',
                    'company_sms' => 'YES',
                    'mfs_add_payment' => 'YES',
                    'mfs_recharge' => 'YES',
                ],
            ],
            [
                'name' => 'ALADIPUR_POP',
                'sdt_id' => '1000',
                'reseller_id' => '104880',
                'cid' => '3d01098e32e404b7',
                'login_username' => 'khalek@signalicon',
                'password' => 'khalek@321',
                'contact_name' => 'Khalek Mollah',
                'email' => 'khalek@signalicon.com',
                'phone' => '01744949686',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
                'address' => 'Gopinathpur, Akkelpur, Joypurhat, Bangladesh',
                'balance' => -1820.48,
                'overdraft_limit' => 2000.00,
                'billing_date' => '2025-12-28',
                'billing_cycle_change_allowed' => true,
                'status' => 'active',
                'parent_name' => 'Signal Icon',
                'account_manager_name' => 'Md Firoz',
                'reseller_settings' => [
                    'whatsapp_policy' => 'YES',
                    'auto_billing_cycle' => 'YES',
                    'new_conn_expired' => 'YES',
                    'new_conn_grace_days' => 0,
                    'bcyallowed' => 1,
                    'show_home_invoice' => 'YES',
                    'download_customer' => 'YES',
                    'corporate_menu' => 'YES',
                    'company_sms' => 'YES',
                    'mfs_add_payment' => 'YES',
                    'mfs_recharge' => 'YES',
                ],
            ],
            [
                'name' => 'MORTUZAPUR',
                'sdt_id' => '1001',
                'reseller_id' => '104883',
                'cid' => '6dd6fbb64454851d',
                'login_username' => 'ibrahim@signalicon',
                'password' => 'ibrahim12',
                'contact_name' => 'Ibrahim',
                'email' => 'ibrahim@signalicon.com',
                'phone' => '01713747723',
                'district' => 'Bogura',
                'thana' => 'Dupchancia',
                'address' => 'Mortuzapur, Dupchancia, Bogura , Bogura',
                'balance' => -3792.48,
                'overdraft_limit' => 30000.00,
                'billing_date' => '2025-12-28',
                'billing_cycle_change_allowed' => true,
                'status' => 'active',
                'parent_name' => 'Signal Icon',
                'account_manager_name' => 'MD Atik Faisal Emon',
                'reseller_settings' => [
                    'whatsapp_policy' => 'YES',
                    'auto_billing_cycle' => 'YES',
                    'new_conn_expired' => 'YES',
                    'new_conn_grace_days' => 0,
                    'bcyallowed' => 1,
                    'show_home_invoice' => 'YES',
                    'download_customer' => 'YES',
                    'corporate_menu' => 'YES',
                    'company_sms' => 'YES',
                    'mfs_add_payment' => 'YES',
                    'mfs_recharge' => 'YES',
                ],
            ],
        ];

        $mainPop = Pop::where('is_main', true)->first() ?? Pop::first();

        foreach ($zones as $data) {
            $accountManager = User::where('name', $data['account_manager_name'])->first();

            $zone = Zone::where('sdt_id', $data['sdt_id'])
                ->orWhere('login_username', $data['login_username'])
                ->first();

            $matchingPop = Pop::where('zone_id', $zone?->id)->first()
                ?? Pop::where('name', $data['name'])->first();

            $payload = [
                'name' => $data['name'],
                'sdt_id' => $data['sdt_id'],
                'reseller_id' => $data['reseller_id'],
                'cid' => $data['cid'],
                'pop_id' => $matchingPop?->id ?? $zone?->pop_id ?? $mainPop?->id,
                'login_username' => $data['login_username'],
                'contact_name' => $data['contact_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'mobile_2' => $data['mobile_2'] ?? null,
                'district' => $data['district'],
                'thana' => $data['thana'],
                'address' => $data['address'],
                'balance' => $data['balance'],
                'overdraft_limit' => $data['overdraft_limit'],
                'billing_date' => $data['billing_date'],
                'billing_cycle_change_allowed' => $data['billing_cycle_change_allowed'],
                'status' => $data['status'],
                'parent_name' => $data['parent_name'],
                'account_manager_id' => $accountManager?->id,
                'account_manager_name' => $data['account_manager_name'],
                'reseller_settings' => $data['reseller_settings'],
                'password' => Hash::make($data['password']),
                'plain_password_hint' => $data['password'],
            ];

            if (! $zone) {
                $zone = Zone::create($payload);
            } else {
                $zone->update($payload);
            }

            // Operator user is already synced via Zone::saved(), but ensure password hint is saved
            $user = User::where('username', $zone->login_username)->first();
            if ($user) {
                $user->password = Hash::make($data['password']);
                $user->plain_password_hint = $data['password'];
                $user->save();
            }
        }

        $this->call(MortuzapurLinkPermissionsSeeder::class);
    }
}
