<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'plain_password_hint',
        'role',
        'status',
        'mobile',
        'mobile_2',
        'two_factor_enabled',
        'department',
        'designation',
        'telegram_id',
        'salary',
        'contact_person',
        'contact_number',
        'address',
        'address_2',
        'district',
        'thana',
        'zip_code',
        'country',
        'cash_group',
        'allowed_ips',
        'menu_permissions',
        'action_permissions',
        'account_heads',
        'mr_book_no',
        'notes',
        'pop_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public const ROLES = [
        'Operations' => 'Operations',
        'ACCOUNTS' => 'ACCOUNTS',
        'CSD' => 'CSD',
        'SUPPORT' => 'SUPPORT',
        'HR & Admin' => 'HR & Admin',
        'NOC' => 'NOC',
        'SALES' => 'SALES',
        'BANK' => 'BANK',
        'BILLING' => 'BILLING',
        'RECOVERY' => 'RECOVERY',
        'Digital Marketing' => 'Digital Marketing',
        'Fiber Team' => 'Fiber Team',
        'CSD Manager' => 'CSD Manager',
        'STORE' => 'STORE',
        'Other Staff' => 'Other Staff',
    ];

    public const MENU_PERMISSIONS = [
        'dashboard' => 'Dashboard & Analytics',
        'subscribers' => 'Subscribers / Customers',
        'sdt_zone' => 'SDT / Zone Management',
        'pop' => 'POP Management',
        'distribution_boxes' => 'Distribution Boxes',
        'corporate' => 'Corporate Customers & Invoices',
        'olt_sw' => 'OLT & Switches (FTTH)',
        'billing_cycle' => 'Billing Cycle',
        'payments' => 'Customer & Zone Payments',
        'ledgers' => 'Financial Ledgers & Accounts',
        'reports' => 'Reports & MIS',
        'tickets' => 'Trouble Tickets',
        'sms' => 'SMS Gateway & Reports',
        'vendor' => 'Vendor & Invoices',
        'settings' => 'System & Router Settings',
        'users' => 'Users & Staff Management',
    ];

    public const ACTION_PERMISSIONS = [
        'add_subscriber' => 'Home/SOHO - New Customer Connection',
        'edit_subscriber' => 'Home/SOHO - Edit Customer Info',
        'delete_subscriber' => 'Home/SOHO - Delete Customer',
        'renew_subscriber' => 'Home/SOHO - Recharge / Renew Customer',
        'change_package' => 'Home/SOHO - Package Change',
        'change_billing_cycle' => 'Home/SOHO - Billing Cycle Change',
        'billing_cycle_change_bulk' => 'Home/SOHO - Billing Cycle Change (Bulk)',
        'lock_subscriber' => 'Home/SOHO - Lock / Unlock Customer',
        'permanent_disable' => 'Home/SOHO - Permanent Disable',
        'permanent_discount' => 'Home/SOHO - Permanent Discount',
        'discount' => 'Home/SOHO - Discount',
        'due_entry' => 'Home/SOHO - Due Entry',
        'bulk_due_entry' => 'Home/SOHO - Bulk Due Entry',
        'bulk_recharge' => 'Home/SOHO - Bulk Recharge',
        'credit_customer_add' => 'Home/SOHO - Credit Customer Add',
        'credit_recharge' => 'Home/SOHO - Credit Recharge',
        'edit_login_id' => 'Home/SOHO - Edit Login ID',
        'edit_user_mac' => 'Home/SOHO - Edit User MAC',
        'edit_user_mobile' => 'Home/SOHO - Edit User Mobile',
        'edit_user_pop' => 'Home/SOHO - Edit User POP',
        'edit_user_class' => 'Home/SOHO - Edit User Class',
        'edit_rcv_amount' => 'Home/SOHO - Edit Received Amount',
        'edit_sw_port' => 'Home/SOHO - Edit Switch/OLT Port',
        'link_info_edit' => 'Home/SOHO - Connection Link Info Edit',
        'btrc_form_view' => 'Home/SOHO - BTRC Form View',
        'btrc_form_edit' => 'Home/SOHO - BTRC Form Edit',
        'btrc_form_print' => 'Home/SOHO - BTRC Form Print',
        'export_cust_info' => 'Home/SOHO - Export Customer Info',
        'export_data' => 'Export Reports (CSV/Excel)',
        'grant_grace_time' => 'Grant Grace Time',
        'check_laser' => 'FTTH - Check Optical Laser Diagnostics',
        'manage_olts' => 'FTTH - Access OLT & Optical Ports',
        'onu_restart' => 'FTTH - ONU Restart',
        'disconnect_session' => 'Disconnect PPPoE Session',
        'disconnect_customer_mikrotik' => 'Disconnect Customer from MikroTik',
        'sync_mikrotik' => 'Sync to MikroTik Router',
        'add_payment' => 'Financials - Receive Payment / Collection',
        'adjust_od' => 'Financials - Set Overdraft Limit',
        'return_payment' => 'Financials - Return Payment',
        'view_passwords' => 'Security - View Passwords',
        'reset_passwords' => 'Security - Reset Passwords',
        'sms_send' => 'SMS - Send SMS',
        'sms_settings' => 'SMS - SMS Settings',
        'sms_to_all' => 'SMS - SMS to All Customers',
        'create_ticket' => 'Tickets - Create Ticket',
        'close_ticket' => 'Tickets - Close Ticket',
        'corp_edit_payment' => 'Corporate - Edit Payment',
        'new_corp_conn' => 'Corporate - New Connection',
        'edit_role' => 'Users - Edit Staff Role',
        'reset_user_pass' => 'Users - Reset User Password',
        'user_allow_acc_head' => 'Users - Allowed Accounts Head',
        'user_edit_action' => 'Users - Edit Action Permissions',
        'user_edit_links' => 'Users - Edit Menu Links',
        'view_reports' => 'View Reports & Analytics',
    ];

    public const ACCOUNT_HEADS = [
        'cash' => 'Cash in Hand',
        'bank' => 'Bank Account',
        'bkash' => 'bKash Merchant',
        'nagad' => 'Nagad Merchant',
        'rocket' => 'Rocket',
        'customer_collections' => 'Customer Subscription Collections',
        'zone_collections' => 'Zone / Reseller Collections',
    ];

    /**
     * Determine whether user can access Filament panels.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->status !== 'deactivated';
    }

    public function pop()
    {
        return $this->belongsTo(Pop::class);
    }

    /**
     * Determines if the user belongs to the Main POP (unrestricted access).
     */
    public function isMainPop(): bool
    {
        if ($this->pop_id === null) {
            return true;
        }

        return $this->pop?->isMain() ?? false;
    }

    public const PERMISSION_ALIASES = [
        'create_subscribers' => 'add_subscriber',
        'add_subscriber' => 'create_subscribers',
        'edit_subscribers' => 'edit_subscriber',
        'edit_subscriber' => 'edit_subscribers',
        'delete_subscribers' => 'delete_subscriber',
        'delete_subscriber' => 'delete_subscribers',
        'renew_subscribers' => 'renew_subscriber',
        'renew_subscriber' => 'renew_subscribers',
        'change_passwords' => 'reset_passwords',
        'change_password' => 'reset_passwords',
        'reset_passwords' => 'change_password',
        'collect_payments' => 'add_payment',
        'add_payment' => 'collect_payments',
        'manage_routers' => 'sync_mikrotik',
        'sync_mikrotik' => 'manage_routers',
        'manage_packages' => 'change_package',
        'change_package' => 'manage_packages',
    ];

    /**
     * Check if user's POP / Zone has permission for a specific feature.
     */
    public function hasPopPermission(string $permission): bool
    {
        if ($this->isMainPop() && empty($this->action_permissions)) {
            return true;
        }

        return $this->hasActionPermission($permission);
    }

    /**
     * Check whether user has access to a specific menu link.
     */
    public function hasMenuPermission(string $menu): bool
    {
        if ($this->isMainPop() && empty($this->menu_permissions)) {
            return true;
        }

        $zone = Zone::where('login_username', $this->username)->first()
            ?? ($this->pop_id ? Zone::where('pop_id', $this->pop_id)->first() : null);

        if ($zone && $zone->menu_permissions !== null) {
            return in_array($menu, (array) $zone->menu_permissions, true);
        }

        if ($this->menu_permissions !== null) {
            return in_array($menu, (array) $this->menu_permissions, true);
        }

        return false;
    }

    /**
     * Check whether user has access to a specific action.
     */
    public function hasActionPermission(string $action): bool
    {
        if ($this->isMainPop() && empty($this->action_permissions)) {
            return true;
        }

        $alias = self::PERMISSION_ALIASES[$action] ?? null;

        $zone = Zone::where('login_username', $this->username)->first()
            ?? ($this->pop_id ? Zone::where('pop_id', $this->pop_id)->first() : null);

        // If the Zone has explicit action permissions configured, strictly enforce them
        if ($zone && $zone->action_permissions !== null) {
            $perms = (array) $zone->action_permissions;
            if (in_array($action, $perms, true) || ($alias && in_array($alias, $perms, true))) {
                return true;
            }

            return false;
        }

        // If user has direct action_permissions set
        if ($this->action_permissions !== null) {
            $perms = (array) $this->action_permissions;
            if (in_array($action, $perms, true) || ($alias && in_array($alias, $perms, true))) {
                return true;
            }

            return false;
        }

        // Fallback for legacy zone permissions
        if ($zone && is_array($zone->permissions)) {
            if (in_array($action, $zone->permissions, true) || ($alias && in_array($alias, $zone->permissions, true))) {
                return true;
            }

            return false;
        }

        if ($this->pop) {
            $popPerms = (array) ($this->pop->permissions ?? []);
            if (in_array($action, $popPerms, true) || ($alias && in_array($alias, $popPerms, true))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if incoming IP is allowed according to user's IP restriction whitelist.
     */
    public function isIpAllowed(?string $ip): bool
    {
        if (empty($this->allowed_ips)) {
            return true;
        }

        if ($ip === null) {
            return true;
        }

        return in_array($ip, (array) $this->allowed_ips, true);
    }

    /**
     * Copy role, permissions, and IP restrictions from another user.
     */
    public function copySettingsFrom(User $sourceUser): void
    {
        $this->update([
            'role' => $sourceUser->role,
            'cash_group' => $sourceUser->cash_group,
            'allowed_ips' => $sourceUser->allowed_ips,
            'menu_permissions' => $sourceUser->menu_permissions,
            'action_permissions' => $sourceUser->action_permissions,
            'account_heads' => $sourceUser->account_heads,
        ]);
    }

    /**
     * Toggle active/deactivated status.
     */
    public function toggleStatus(): void
    {
        $newStatus = $this->status === 'active' ? 'deactivated' : 'active';
        $this->update(['status' => $newStatus]);
    }

    public function assignedTickets()
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function activityLogs()
    {
        return $this->hasMany(UserActivityLog::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_enabled' => 'boolean',
            'salary' => 'decimal:2',
            'allowed_ips' => 'array',
            'menu_permissions' => 'array',
            'action_permissions' => 'array',
            'account_heads' => 'array',
        ];
    }
}
