<?php

namespace Database\Seeders;

use App\Models\AccountHead;
use App\Models\BankMapping;
use App\Models\CashBankAccount;
use App\Models\Pop;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;

class AccountingSeeder extends Seeder
{
    public function run(): void
    {
        $mainPop = Pop::where('is_main', true)->first() ?? Pop::first();

        // 1. Chart of Accounts (Account Heads)
        $heads = [
            // ASSETS
            ['code' => '1000', 'name' => 'Current Asset', 'type' => 'asset', 'parent_id' => null, 'is_system' => true],
            ['code' => '1100', 'name' => 'Cash in Hand', 'type' => 'asset', 'parent_id' => '1000', 'is_system' => true],
            ['code' => '1200', 'name' => 'Bank Accounts', 'type' => 'asset', 'parent_id' => '1000', 'is_system' => true],
            ['code' => '1300', 'name' => 'Customer Receivables', 'type' => 'asset', 'parent_id' => '1000', 'is_system' => true],
            ['code' => '1400', 'name' => 'Zone Receivables', 'type' => 'asset', 'parent_id' => '1000', 'is_system' => true],

            // LIABILITIES
            ['code' => '2000', 'name' => 'Current Liability', 'type' => 'liability', 'parent_id' => null, 'is_system' => true],
            ['code' => '2100', 'name' => 'Customer Prepayment', 'type' => 'liability', 'parent_id' => '2000', 'is_system' => true],
            ['code' => '2200', 'name' => 'Vendor Payables', 'type' => 'liability', 'parent_id' => '2000', 'is_system' => true],

            // EQUITY
            ['code' => '3000', 'name' => 'Retained Earnings', 'type' => 'equity', 'parent_id' => null, 'is_system' => true],
            ['code' => '3100', 'name' => 'Capital Account', 'type' => 'equity', 'parent_id' => '3000', 'is_system' => true],

            // REVENUE / INCOME
            ['code' => '4000', 'name' => 'Subscription Revenue', 'type' => 'income', 'parent_id' => null, 'is_system' => true],
            ['code' => '4100', 'name' => 'Corporate Internet Revenue', 'type' => 'income', 'parent_id' => '4000', 'is_system' => true],
            ['code' => '4200', 'name' => 'Zone Revenue', 'type' => 'income', 'parent_id' => '4000', 'is_system' => true],
            ['code' => '4300', 'name' => 'OTC & Installation Charge', 'type' => 'income', 'parent_id' => '4000', 'is_system' => true],
            ['code' => '4900', 'name' => 'Other Income', 'type' => 'income', 'parent_id' => '4000', 'is_system' => true],

            // COGS
            ['code' => '5000', 'name' => 'Bandwidth Upstream Cost', 'type' => 'cogs', 'parent_id' => null, 'is_system' => true],
            ['code' => '5100', 'name' => 'Fiber Core Rent', 'type' => 'cogs', 'parent_id' => '5000', 'is_system' => true],
            ['code' => '5200', 'name' => 'NTTN Transmission Cost', 'type' => 'cogs', 'parent_id' => '5000', 'is_system' => true],

            // OPERATING & GENERAL EXPENSES
            ['code' => '6000', 'name' => 'Operating Expense', 'type' => 'expense', 'parent_id' => null, 'is_system' => true],
            ['code' => '6100', 'name' => 'Office Rent', 'type' => 'expense', 'parent_id' => '6000', 'is_system' => true],
            ['code' => '6200', 'name' => 'Staff Salary & Bonus', 'type' => 'expense', 'parent_id' => '6000', 'is_system' => true],
            ['code' => '6300', 'name' => 'Electricity & Utility', 'type' => 'expense', 'parent_id' => '6000', 'is_system' => true],
            ['code' => '6400', 'name' => 'Fiber Maintenance & Splicing', 'type' => 'expense', 'parent_id' => '6000', 'is_system' => true],
            ['code' => '6500', 'name' => 'Server & Equipment Maintenance', 'type' => 'expense', 'parent_id' => '6000', 'is_system' => true],
            ['code' => '6600', 'name' => 'Marketing & Promotional Expense', 'type' => 'expense', 'parent_id' => '6000', 'is_system' => true],
            ['code' => '6700', 'name' => 'Office Entertainment & Tea', 'type' => 'expense', 'parent_id' => '6000', 'is_system' => true],
            ['code' => '6900', 'name' => 'Miscellaneous Expense', 'type' => 'expense', 'parent_id' => '6000', 'is_system' => true],
        ];

        $codeToId = [];
        foreach ($heads as $headData) {
            $parentId = null;
            if ($headData['parent_id'] && isset($codeToId[$headData['parent_id']])) {
                $parentId = $codeToId[$headData['parent_id']];
            }

            $head = AccountHead::firstOrCreate(
                ['code' => $headData['code']],
                [
                    'name' => $headData['name'],
                    'type' => $headData['type'],
                    'parent_id' => $parentId,
                    'is_system' => $headData['is_system'],
                    'is_active' => true,
                ]
            );

            $codeToId[$headData['code']] = $head->id;
        }

        $cashHead = AccountHead::where('code', '1100')->first();
        $adminUser = User::where('username', 'signal@icon')->first() ?? User::first();
        $firozUser = User::where('username', 'firoz@signalicon')->first();
        $durjoyUser = User::where('username', 'durjoy1@signalicon')->first();

        // 2. Cash and Bank Accounts (matching live maXim billing portal: ৳2,537,481.00 total)
        $cashAccounts = [
            [
                'name' => 'Signal Icon',
                'type' => 'cash',
                'user_id' => $adminUser?->id,
                'pop_id' => $mainPop?->id,
                'current_balance' => 263565.00,
                'cash_limit' => 500000.00,
                'account_head_id' => $cashHead?->id,
            ],
            [
                'name' => 'Md Firoz',
                'type' => 'cash',
                'user_id' => $firozUser?->id,
                'pop_id' => $mainPop?->id,
                'current_balance' => 20564.00,
                'cash_limit' => 50000.00,
                'account_head_id' => $cashHead?->id,
            ],
            [
                'name' => 'MD Atik Faisal Emon',
                'type' => 'cash',
                'user_id' => $adminUser?->id,
                'pop_id' => $mainPop?->id,
                'current_balance' => 2252452.00,
                'cash_limit' => 3000000.00,
                'account_head_id' => $cashHead?->id,
            ],
            [
                'name' => 'Durjoy Basak',
                'type' => 'cash',
                'user_id' => $durjoyUser?->id,
                'pop_id' => $mainPop?->id,
                'current_balance' => 900.00,
                'cash_limit' => 20000.00,
                'account_head_id' => $cashHead?->id,
            ],
        ];

        foreach ($cashAccounts as $accData) {
            $acc = CashBankAccount::firstOrCreate(
                ['name' => $accData['name']],
                $accData
            );

            if ($acc->user_id) {
                BankMapping::firstOrCreate([
                    'cash_bank_account_id' => $acc->id,
                    'user_id' => $acc->user_id,
                ], [
                    'can_deposit' => true,
                    'can_withdraw' => true,
                ]);
            }
        }

        // Seed dedicated cash collection drawers for each SDT Zone
        $zones = Zone::all();
        foreach ($zones as $zone) {
            $operatorUser = User::where('username', $zone->login_username)->first();
            $zoneDrawer = CashBankAccount::firstOrCreate([
                'name' => ($zone->contact_name ?: $zone->name).' Cash Drawer',
            ], [
                'type' => 'cash',
                'user_id' => $operatorUser?->id,
                'pop_id' => $zone->pop_id,
                'current_balance' => 0.00,
                'cash_limit' => 50000.00,
                'account_head_id' => $cashHead?->id,
                'is_active' => true,
            ]);

            if ($operatorUser) {
                BankMapping::firstOrCreate([
                    'cash_bank_account_id' => $zoneDrawer->id,
                    'user_id' => $operatorUser->id,
                ], [
                    'can_deposit' => true,
                    'can_withdraw' => true,
                ]);
            }
        }
    }
}
