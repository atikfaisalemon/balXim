<?php

namespace App\Models;

use App\Support\StaffMenuAccess;
use App\Support\ZonePermissionCatalog;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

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
        'created_by',
        'reseller_staff',
        'staff_zone_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'authenticator_secret',
        'last_authenticator_step',
        'plain_password_hint',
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
        'Other CUSTOMERS' => 'CUSTOMERS',
        'Other SUPPLIERS' => 'SUPPLIERS',
        'Other Staff' => 'Other Staff',
    ];

    public const RESELLER_STAFF_ROLES = [
        'Operations' => 'Operations',
        'SUPPORT' => 'SUPPORT',
        'BANK' => 'BANK',
        'Other CUSTOMERS' => 'CUSTOMERS',
        'Other SUPPLIERS' => 'SUPPLIERS',
        'Other Staff' => 'Other Staff',
        'STORE' => 'STORE',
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
        'ledger_report' => 'Ledger Report',
        'cash_flow' => 'Cash Flow',
        'balance_sheet' => 'Balance Sheet',
        'income_statement' => 'Income Statement',
        'area_management' => 'Area / SQ Location',
        'cash_bank_list' => 'Cash/Bank List',
        'bank_mapping' => 'Bank User Mapping',
        'voucher_entry' => 'Voucher Entry',
        'bill_entry' => 'Bill Entry',
        'daybook' => 'Daybook Report',
        'cheque_report' => 'Cheque Report',
        'zone_payments' => 'Zone Payments',
        'zone_customer_summary' => 'Zone Customer Summary',
        'reports' => 'Reports & MIS',
        'tickets' => 'Trouble Tickets',
        'sms' => 'SMS Gateway & Reports',
        'vendor' => 'Vendor & Invoices',
        'settings' => 'System & Router Settings',
        'users' => 'Users & Staff Management',
    ];

    public const ACTION_PERMISSIONS = [
        'add_pop' => 'Home/SOHO - Add POP',
        'edit_pop' => 'Home/SOHO - Edit POP',
        'delete_pop' => 'Home/SOHO - Delete POP',
        'edit_customer_payment' => 'Home/SOHO - Edit Customer Payment',
        'add_subscriber' => 'Home/SOHO - New Customer Connection',
        'edit_subscriber' => 'Home/SOHO - Edit Customer Info',
        'delete_subscriber' => 'Home/SOHO - Delete Customer',
        'renew_subscriber' => 'Home/SOHO - Recharge / Renew Customer',
        'change_package' => 'Home/SOHO - Package Change',
        'change_billing_cycle' => 'Home/SOHO - Billing Cycle Change',
        'billing_cycle_change_bulk' => 'Home/SOHO - Billing Cycle Change (Bulk)',
        'lock_subscriber' => 'Home/SOHO - Lock / Unlock Customer',
        'lock_subscriber_with_sms' => 'Home/SOHO - Lock / Unlock and Notify Customer',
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
        'edit_customer_ip' => 'Home/SOHO - Edit Customer IP Address',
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
        'bank_manage_accounts' => 'Financials - Manage Zone Bank Accounts',
        'bank_manage_mappings' => 'Financials - Manage Zone Bank Mappings',
        'view_passwords' => 'Security - View Passwords',
        'reset_passwords' => 'Security - Reset Passwords',
        'sms_send' => 'SMS - Send SMS',
        'sms_settings' => 'SMS - SMS Settings',
        'sms_to_all' => 'SMS - SMS to All Customers',
        'create_ticket' => 'Tickets - Create Ticket',
        'close_ticket' => 'Tickets - Close Ticket',
        'corp_edit_payment' => 'Corporate - Edit Payment',
        'corp_status_change' => 'Corporate - Change Customer Status',
        'corp_due_entry' => 'Corporate - Due Entry',
        'corp_edit_rate' => 'Corporate - Edit Customer Rate',
        'new_corp_conn' => 'Corporate - New Connection',
        'edit_corporate_customer' => 'Corporate - Edit Customer',
        'manage_corporate_invoices' => 'Corporate - Manage Invoices',
        'manage_corporate_packages' => 'Corporate - Manage Packages',
        'edit_role' => 'Users - Edit Staff Role',
        'reset_user_pass' => 'Users - Reset User Password',
        'user_allow_acc_head' => 'Users - Allowed Accounts Head',
        'user_create_staff' => 'Users - Create User',
        'user_login_as_staff' => 'Users - Login as User',
        'user_edit_staff' => 'Users - Edit User Info',
        'user_edit_action' => 'Users - Edit Action Permissions',
        'user_edit_links' => 'Users - Edit Menu Links',
        'view_customer_password' => 'Home/SOHO - View Customer Password',
        'view_customer_payment_history' => 'Home/SOHO - Customer Payment History',
        'view_customer_ledger' => 'Home/SOHO - Customer Ledger',
        'view_customer_link' => 'Home/SOHO - View Connection Link',
        'view_customer_history' => 'Home/SOHO - View Customer Activity History',
        'view_customer_login_messages' => 'Home/SOHO - View Customer Login Messages',
        'view_customer_sms' => 'Home/SOHO - View Customer SMS History',
        'view_customer_traffic' => 'Home/SOHO - View Customer Traffic',
        'ping_customer' => 'Home/SOHO - Ping Customer',
        'open_customer_router' => 'Home/SOHO - Open Customer Router',
        'print_customer_receipt' => 'Home/SOHO - Print Customer Payment Slip',
        'view_customer_invoice' => 'Home/SOHO - Show Customer Invoice',
        'cross_zone_customers' => 'Home/SOHO - Access Reseller Customers from Main Panel',
        'view_reports' => 'View Reports & Analytics',
        'cash_in' => 'Accounts - Cash In',
        'edit_customer_location' => 'Home/SOHO - Edit Location',
        'view_customer_billing_cycle' => 'Home/SOHO - Customer Billing Cycle View',
        'view_customer_package_rate' => 'Home/SOHO - Customer Package Rate View',
        'view_customer_pop' => 'Home/SOHO - Customer POP View',
        'create_package' => 'Home/SOHO - Create Package',
        'edit_package' => 'Home/SOHO - Edit Package',
        'edit_package_rate' => 'Home/SOHO - Edit Package Rate',
        'delete_package' => 'Home/SOHO - Delete Package',
        'payment_receive_report' => 'Home/SOHO - Payment Receive Report',
        'full_payment_report' => 'Home/SOHO - Full Payment Report',
        'dis_report' => 'Home/SOHO - DIS Report',
        'view_zones' => 'SDT/Zone - List SDT View',
        'add_zone' => 'SDT/Zone - Add Zone',
        'edit_zone' => 'SDT/Zone - Edit Zone',
        'manage_zone_settings' => 'SDT/Zone - Manage Privileged Settings',
        'reset_zone_password' => 'SDT/Zone - Reset Password',
        'allow_zone_billing_cycle' => 'SDT/Zone - Allow Billing Cycle',
        'view_zone_customer_summary' => 'SDT/Zone - Customer Summary',
        'add_zone_pop' => 'SDT/Zone - Add POP',
        'view_zone_package_rates' => 'SDT/Zone - View Package Rates',
        'view_zone_payment_report' => 'SDT/Zone - Payment Report',
        'receive_zone_payment' => 'SDT/Zone - Receive Payment',
        'add_zone_payment' => 'SDT/Zone - Add Payment',
        'manage_router_records' => 'Settings - Add/Edit Router',
        'delete_router' => 'Settings - Delete Router',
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

    public const DEFAULT_RESELLER_ACCOUNT_MENUS = [
        'ledger_report', 'cash_bank_list', 'bank_mapping', 'voucher_entry', 'bill_entry',
        'daybook', 'cheque_report',
    ];

    public const DEFAULT_RESELLER_MENUS = [
        'dashboard', 'subscribers', 'corporate', 'payments', 'tickets', 'users',
        ...self::DEFAULT_RESELLER_ACCOUNT_MENUS,
        'zone_payments', 'zone_customer_summary',
    ];

    public const DEFAULT_RESELLER_ACTIONS = [
        'add_subscriber', 'edit_subscriber', 'delete_subscriber', 'renew_subscriber',
        'change_package', 'change_billing_cycle', 'billing_cycle_change_bulk', 'lock_subscriber',
        'permanent_disable', 'permanent_discount', 'discount', 'due_entry', 'bulk_due_entry',
        'bulk_recharge', 'credit_customer_add', 'credit_recharge', 'edit_login_id',
        'edit_user_mac', 'edit_user_mobile', 'edit_user_pop', 'edit_user_class', 'edit_rcv_amount',
        'edit_sw_port', 'link_info_edit', 'btrc_form_view', 'btrc_form_edit', 'btrc_form_print',
        'export_cust_info', 'export_data', 'grant_grace_time', 'check_laser', 'onu_restart',
        'disconnect_session', 'disconnect_customer_mikrotik', 'add_payment', 'return_payment',
        'bank_manage_accounts', 'bank_manage_mappings', 'create_ticket', 'close_ticket',
        'corp_edit_payment', 'new_corp_conn', 'edit_role', 'user_create_staff',
        'user_edit_action', 'user_edit_links', 'user_login_as_staff', 'user_edit_staff', 'reset_user_pass',
    ];

    protected static function booted(): void
    {
        static::deleting(fn (User $user): bool => ! $user->managedZone()->exists());
    }

    /**
     * Determine whether user can access Filament panels.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->status === 'deactivated') {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->isMainPop(),
            'zone' => ! $this->isMainPop() && ! in_array($this->operatorZone()?->status, [null, 'inactive'], true),
            default => false,
        };
    }

    public function assignedPanelId(): string
    {
        return $this->isMainPop() ? 'admin' : 'zone';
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
        return ! $this->reseller_staff && ($this->pop_id === null || ($this->pop?->isMain() ?? false))
            && ! $this->managedZone;
    }

    public function usesTwoFactorAuthentication(): bool
    {
        return $this->two_factor_enabled || $this->authenticator_secret !== null;
    }

    public function staffZone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'staff_zone_id');
    }

    public function staffWorkspace(): ?string
    {
        if ($this->isMainPop()) {
            return 'main';
        }

        $zoneId = $this->operatorZone()?->getKey();

        return $zoneId === null ? null : 'zone:'.$zoneId;
    }

    public function sharesStaffWorkspace(User $user): bool
    {
        $workspace = $this->staffWorkspace();

        return $workspace !== null && $workspace === $user->staffWorkspace();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function revealablePassword(): ?string
    {
        $password = $this->plain_password_hint;

        return filled($password) && Hash::check($password, $this->password) ? $password : null;
    }

    public function managedZone(): HasOne
    {
        return $this->hasOne(Zone::class, 'login_username', 'username');
    }

    public function scopeMainPanel(Builder $query): Builder
    {
        return $query->where('users.reseller_staff', false)->whereDoesntHave('managedZone')
            ->where(fn (Builder $users) => $users->whereNull('users.pop_id')
                ->orWhereHas('pop', fn (Builder $pop) => $pop->where('is_main', true)));
    }

    public function scopeVisibleTo(Builder $query, User $viewer): Builder
    {
        if ($viewer->isMainPop()) {
            return $query->mainPanel();
        }

        $zone = $viewer->operatorZone();
        if (! $zone) {
            return $query->whereKey($viewer->id);
        }

        return $query->where(fn (Builder $staff) => $staff
            ->where(fn (Builder $operators) => $operators
                ->where(fn (Builder $workspace) => $workspace
                    ->where('users.staff_zone_id', $zone->id)
                    ->orWhere(fn (Builder $legacy) => $legacy
                        ->where('users.reseller_staff', false)
                        ->whereIn('users.pop_id', $zone->customerPops()->select('id'))))
                ->whereDoesntHave('managedZone', fn (Builder $owner) => $owner->whereKeyNot($zone->id)))
            ->orWhereHas('managedZone', fn (Builder $owner) => $owner->whereKey($zone->id)));
    }

    public function operatorZone(): ?Zone
    {
        if ($this->managedZone) {
            return $this->managedZone;
        }

        if ($this->reseller_staff) {
            return $this->staffZone;
        }

        if (! $this->pop_id || $this->pop?->isMain()) {
            return null;
        }

        if ($this->pop?->zone) {
            return $this->pop->zone;
        }

        $zones = Zone::where('pop_id', $this->pop_id)->limit(2)->get();

        return $zones->count() === 1 ? $zones->first() : null;
    }

    /**
     * Determines if the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Matches maXim: only Main Panel administrators can undo a customer recharge
     * (never Resellers or restricted Staff Users).
     */
    public function canUndoCustomerRecharge(): bool
    {
        if (! $this->isMainPop()) {
            return false;
        }

        return $this->isAdmin() || ($this->menu_permissions === null && $this->action_permissions === null);
    }

    public function canManageMainBankMappings(): bool
    {
        return $this->isMainPop() && $this->hasActionPermission('bank_manage_mappings')
            && ($this->isAdmin() || $this->action_permissions !== null || $this->menu_permissions === null);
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
        'disconnect_customer_mikrotik' => 'disconnect_session',
        'disconnect_session' => 'disconnect_customer_mikrotik',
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
        if ($this->isMainPop() && $this->action_permissions === null) {
            return true;
        }

        return $this->hasActionPermission($permission);
    }

    /**
     * Check whether user has access to a specific menu link.
     */
    public function hasMenuPermission(string $menu): bool
    {
        if (is_bool($this->menu_link_permissions[$menu] ?? null)) {
            return $this->hasZoneMenuLinkPermission($menu);
        }

        if ($this->isMainPop()) {
            return $this->menu_permissions === null || in_array($menu, $this->menu_permissions, true);
        }

        $zone = $this->operatorZone();

        if ($this->managedZone && in_array($menu, self::DEFAULT_RESELLER_ACCOUNT_MENUS, true)
            && ($zone->menu_permissions === null || (
                $zone->menu_permissions === ['dashboard']
                && $zone->action_permissions === null
                && $zone->permissions === null
            ))) {
            return true;
        }

        if ($zone && $zone->menu_permissions !== null) {
            return $this->menuIncludes($menu, (array) $zone->menu_permissions)
                && ($this->managedZone || $this->menu_permissions === null
                    || $this->menuIncludes($menu, $this->menu_permissions));
        }

        if ($this->menu_permissions !== null) {
            return $this->menuIncludes($menu, (array) $this->menu_permissions);
        }

        return false;
    }

    public function hasZoneMenuLinkPermission(string $link, bool $default = false): bool
    {
        $zone = $this->operatorZone();
        if ($zone?->getSetting('corporate_menu') === 'NO'
            && in_array($link, ['add_corporate', 'list_corporate', 'corporate_packages', 'corporate_invoices'], true)) {
            return false;
        }

        $override = $this->menu_link_permissions[$link] ?? null;
        if ($override === false) {
            return false;
        }

        $keys = ZonePermissionCatalog::menuKeys($link);
        $allowed = $zone?->getSetting('menu_link_permissions.'.$link);
        if (is_bool($allowed)) {
            if ($override === true || $this->managedZone || $this->menu_permissions === null) {
                return $allowed;
            }

            $menus = $this->menu_permissions;

            return $allowed && ($default || array_any($keys, fn (string $key): bool => $this->menuIncludes($key, $menus)));
        }

        if ($override === true) {
            return $zone?->menu_permissions === null
                || array_any($keys, fn (string $key): bool => $this->menuIncludes($key, $zone->menu_permissions));
        }

        return $default || array_any($keys, fn (string $key): bool => $this->hasMenuPermission($key));
    }

    public static function normalizeMenuPermissions(array $permissions): array
    {
        $legacy = [
            'ledgers' => ['ledger_report', 'cash_bank_list', 'bank_mapping', 'voucher_entry', 'daybook', 'cheque_report'],
            'list_customers' => ['subscribers'],
            'view_reports' => ['reports'],
        ];

        $normalized = [];
        foreach ($permissions as $permission) {
            if (is_string($permission)) {
                array_push($normalized, ...($legacy[$permission] ?? [$permission]));
            }
        }

        $knownMenus = StaffMenuAccess::options() + array_merge(...array_values(ZonePermissionCatalog::MENU_GROUPS));

        return array_values(array_intersect(array_keys($knownMenus), $normalized));
    }

    private function menuIncludes(string $menu, array $permissions): bool
    {
        return in_array($menu, $permissions, true)
            || in_array($menu, self::normalizeMenuPermissions($permissions), true);
    }

    /**
     * Check whether user has access to a specific action.
     */
    public function hasActionPermission(string $action): bool
    {
        if ($this->isMainPop() && $this->action_permissions === null) {
            return true;
        }

        $accepted = self::actionPermissionKeys($action);

        $zone = $this->operatorZone();

        $zonePermissions = $zone?->action_permissions ?? $zone?->permissions;
        if ($zonePermissions !== null) {
            return array_intersect($accepted, $zonePermissions) !== []
                && ($this->managedZone || $this->action_permissions === null
                    || array_intersect($accepted, $this->action_permissions) !== []);
        }

        return array_intersect($accepted, $this->action_permissions ?? $this->pop?->permissions ?? []) !== [];
    }

    public function hasAnyActionPermission(string ...$permissions): bool
    {
        return array_any($permissions, fn (string $permission): bool => $this->hasActionPermission($permission));
    }

    public function canReceiveCustomerPayments(): bool
    {
        if ($this->operatorZone()?->getSetting('cash_receive_disabled') === 'YES') {
            return false;
        }

        if ($this->isMainPop()) {
            return $this->hasActionPermission('add_payment');
        }

        return $this->hasAnyActionPermission('add_payment', 'due_entry', 'renew_subscriber')
            || ($this->managedZone !== null && $this->hasZoneMenuLinkPermission('customer_payments'));
    }

    public function canSetPermanentDiscount(): bool
    {
        return $this->hasAnyActionPermission('permanent_discount', 'discount')
            && $this->operatorZone()?->getSetting('permanent_discount') !== 'NO';
    }

    public function canDownloadCustomers(): bool
    {
        return $this->operatorZone()?->getSetting('download_customer') !== 'NO';
    }

    public function canAccessAllCustomerOwners(): bool
    {
        return $this->isMainPop() && $this->hasActionPermission('cross_zone_customers');
    }

    /** @return list<string> */
    public static function actionPermissionKeys(string $action): array
    {
        $keys = [$action, self::PERMISSION_ALIASES[$action] ?? $action];
        if ($action === 'reset_passwords') {
            $keys[] = 'change_passwords';
        }

        return $keys;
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
    public function copySettingsFrom(User $sourceUser, array $allowedMenus, array $allowedActions, ?array $allowedAccountHeads): void
    {
        $this->update([
            'role' => $sourceUser->role,
            'cash_group' => $sourceUser->cash_group,
            'allowed_ips' => $sourceUser->allowed_ips,
            'menu_permissions' => array_values(array_intersect($sourceUser->menu_permissions ?? array_keys($allowedMenus), array_keys($allowedMenus))),
            'action_permissions' => array_values(array_intersect($sourceUser->action_permissions ?? array_keys($allowedActions), array_keys($allowedActions))),
            'account_heads' => $allowedAccountHeads === null ? $this->account_heads
                : array_values(array_intersect($sourceUser->account_heads ?? [], array_keys($allowedAccountHeads))),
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
            'plain_password_hint' => 'encrypted',
            'two_factor_enabled' => 'boolean',
            'authenticator_secret' => 'encrypted',
            'reseller_staff' => 'boolean',
            'salary' => 'decimal:2',
            'allowed_ips' => 'array',
            'menu_permissions' => 'array',
            'menu_link_permissions' => 'array',
            'action_permissions' => 'array',
            'account_heads' => 'array',
        ];
    }
}
