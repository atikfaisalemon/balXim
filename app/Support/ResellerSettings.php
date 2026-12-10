<?php

namespace App\Support;

use App\Models\CashBankAccount;
use App\Models\Zone;
use Illuminate\Validation\Rule;

class ResellerSettings
{
    private const YES_NO = ['YES' => 'YES', 'NO' => 'NO'];

    private const NO_YES = ['NO' => 'NO', 'YES' => 'YES'];

    private const OPTIONAL_YES_NO = ['' => '', ...self::YES_NO];

    private const OPTIONAL_NO_YES = ['' => '', ...self::NO_YES];

    public const FIELDS = [
        'whatsapp_policy' => ['label' => 'Whatsapp Policy', 'options' => ['' => '', 'ALWAYS' => 'Only Whatsapp', 'YES' => 'SMS for non-Whatsapp', 'NO' => 'SMS + Whatsapp']],
        'customer_id_start_from' => ['label' => 'Customer ID Start From', 'type' => 'number', 'min' => 0, 'max' => 999_999_999_999_999_999],
        'bcyallowed' => ['label' => 'Billing Cycle Change', 'options' => [0 => 'Disallowed', 1 => 'Allowed']],
        'bkash_type' => ['label' => 'bKash', 'options' => ['NO' => 'None', 'YES' => 'Merchant', 'PER' => 'Personal'], 'default' => 'NO'],
        'bkash_number' => ['label' => 'bKash Number', 'type' => 'tel'],
        'bkash_ledger_id' => ['label' => 'bKash Ledger'],
        'rocket_type' => ['label' => 'Rocket', 'options' => self::NO_YES, 'default' => 'NO'],
        'rocket_number' => ['label' => 'Rocket Number', 'type' => 'tel'],
        'max_package_change' => ['label' => 'Max Package Change', 'type' => 'number', 'min' => 0],
        'package_downgrade' => ['label' => 'Package Downgrade', 'options' => self::OPTIONAL_YES_NO],
        'max_billing_cycle_change' => ['label' => 'Max Billing Cycle Change', 'type' => 'number', 'min' => 0],
        'porichoy_api' => ['label' => 'Porichoy API', 'options' => self::OPTIONAL_YES_NO],
        'portal_nid_verification' => ['label' => 'Portal Subscriber Form', 'options' => [-1 => 'NO', 3 => 'YES'], 'default' => '-1'],
        'support_phone' => ['label' => 'SUPPORT Phone No.', 'type' => 'tel'],
        'cash_receive_disabled' => ['label' => 'Cash Receive', 'options' => ['NO' => 'Allowed', 'YES' => 'Disabled'], 'default' => 'NO'],
        'max_cust_per_mobile' => ['label' => 'Max Cust/Mobile', 'type' => 'number', 'min' => 1],
        'jump_billing_cycle' => ['label' => 'Jump Billing Cycle', 'options' => self::NO_YES, 'default' => 'NO'],
        'auto_billing_cycle' => ['label' => 'Auto Billing Cycle', 'options' => self::OPTIONAL_NO_YES],
        'new_conn_expired' => ['label' => 'New Conn Expired', 'options' => self::NO_YES, 'default' => 'NO'],
        'new_conn_grace_days' => ['label' => 'New Conn GRACE', 'type' => 'number', 'min' => 0, 'max' => 2],
        'own_bkash_sms_sync' => ['label' => 'Own bKash SMS Sync', 'options' => self::NO_YES, 'default' => 'NO'],
        'sms_sync_mode' => ['label' => 'SMS Sync Mode', 'options' => ['CASH' => 'Cash Rcv Auto', 'RECHARGE' => 'Cash Rcv+Recharge Auto']],
        'show_home_invoice' => ['label' => 'Show Home Invoice', 'options' => self::YES_NO, 'default' => 'YES'],
        'download_customer' => ['label' => 'Download Customer', 'options' => self::YES_NO, 'default' => 'YES'],
        'max_inactive_days' => ['label' => 'Max Inactive Days', 'type' => 'number', 'min' => 0],
        'default_grace_days' => ['label' => 'Default Grace Days', 'type' => 'number', 'min' => 0, 'default' => 0],
        'default_grace_hour' => ['label' => 'Default Grace HOUR', 'type' => 'number', 'min' => 0, 'max' => 23, 'default' => 12],
        'manual_grace_days' => ['label' => 'Manual Grace Days', 'type' => 'number', 'min' => 0],
        'corporate_menu' => ['label' => 'Corporate Menu', 'options' => self::YES_NO, 'default' => 'YES'],
        'company_sms' => ['label' => 'Company SMS', 'options' => self::OPTIONAL_YES_NO],
        'permanent_discount' => ['label' => 'Permanent Discount', 'options' => self::OPTIONAL_YES_NO],
        'edit_sms_settings' => ['label' => 'Edit SMS Settings', 'options' => self::OPTIONAL_YES_NO],
        'mfs_add_payment' => ['label' => 'MFS Add Payment to Balance', 'options' => self::OPTIONAL_YES_NO],
        'mfs_recharge' => ['label' => 'MFS Recharge Customer', 'options' => self::OPTIONAL_YES_NO],
        'no_nid_lock_days' => ['label' => 'No NID Lock After(days)', 'type' => 'number', 'min' => 0, 'max' => 90],
        'free_vouchers_ott' => ['label' => 'Free Vouchers (OTT)', 'options' => self::OPTIONAL_YES_NO],
        'hide_balance' => ['label' => 'Hide Balance', 'options' => self::OPTIONAL_YES_NO, 'default' => 'NO'],
        'hide_pool' => ['label' => 'Hide Pool', 'options' => self::OPTIONAL_NO_YES, 'default' => 'NO'],
    ];

    /** @return array<string, list<string>> */
    public static function rows(): array
    {
        $rows = [];
        foreach (array_keys(self::FIELDS) as $key) {
            if (in_array($key, ['bkash_number', 'rocket_number'], true)) {
                continue;
            }

            $rows[$key] = match ($key) {
                'bkash_type' => ['bkash_type', 'bkash_number'],
                'rocket_type' => ['rocket_type', 'rocket_number'],
                default => [$key],
            };
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    public static function formValues(Zone $zone): array
    {
        $values = ['bcyallowed' => $zone->allowsBillingCycleChanges() ? '1' : '0'];
        foreach (self::FIELDS as $key => $field) {
            $values[$key] ??= $zone->getSetting($key, $field['default'] ?? null);
        }

        return $values;
    }

    /** @return array<int, string> */
    public static function ledgerOptions(Zone $zone): array
    {
        return CashBankAccount::active()->where('type', 'mobile_banking')
            ->whereIn('pop_id', $zone->customerPops()->select('id'))
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return list<mixed> */
    public static function fieldRules(string $key, Zone $zone): array
    {
        $field = self::FIELDS[$key];

        if ($key === 'bkash_ledger_id') {
            return ['nullable', 'integer', Rule::in(array_keys(self::ledgerOptions($zone)))];
        }

        if (isset($field['options'])) {
            return [array_key_exists('', $field['options']) || $key === 'sms_sync_mode' ? 'nullable' : 'required', Rule::in(array_keys($field['options']))];
        }

        if (($field['type'] ?? null) === 'number') {
            return ['nullable', 'integer', 'min:'.$field['min'], ...(isset($field['max']) ? ['max:'.$field['max']] : [])];
        }

        return ['nullable', 'string', 'max:50'];
    }
}
