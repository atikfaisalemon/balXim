<?php

namespace App\Filament\Resources;

use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\UserResource\Pages;
use App\Models\Pop;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Support\BangladeshGeoData;
use App\Support\StaffMenuAccess;
use App\Support\StaffRolePermissions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'USERS';

    protected static ?string $navigationLabel = 'List Users';

    protected static ?int $navigationSort = 2;

    private const ACTION_PERMISSION_GROUPS = [
        'ACCOUNTS' => [
            'cash_in' => 'Cash In',
        ],
        'CORPORATE' => [
            'corp_status_change' => 'Corporate Status Change',
            'corp_due_entry' => 'Corporate Due Entry',
            'corp_edit_rate' => 'Corporate Edit Rate',
            'new_corp_conn' => 'New Corporate Connection',
        ],
        'HOME / SOHO' => [
            'add_pop' => 'Add POP',
            'grant_grace_time' => 'Allow Grace',
            'change_billing_cycle' => 'Billing Cycle Change',
            'billing_cycle_change_bulk' => 'Billing Cycle Change (Bulk)',
            'btrc_form_edit' => 'BTRC Form Edit',
            'btrc_form_print' => 'BTRC Form Print',
            'btrc_form_view' => 'BTRC Form View',
            'bulk_due_entry' => 'Bulk Due Entry',
            'bulk_recharge' => 'Bulk Recharge',
            'create_package' => 'Create Package',
            'credit_customer_add' => 'Credit Customer Add',
            'credit_recharge' => 'Credit Recharge',
            'view_customer_payment_history' => 'Customer Payment History',
            'disconnect_customer_mikrotik' => 'Disconnect Customer from MikroTik',
            'dis_report' => 'DIS Report',
            'discount' => 'Discount',
            'due_entry' => 'Due Entry',
            'edit_login_id' => 'Edit Login ID',
            'edit_package' => 'Edit Package',
            'edit_package_rate' => 'Edit Package Rate',
            'edit_pop' => 'Edit POP',
            'edit_sw_port' => 'Edit Switch/OLT Port',
            'edit_user_class' => 'Edit User Class',
            'edit_subscriber' => 'Edit User Info',
            'edit_customer_ip' => 'Edit User IP',
            'edit_user_mac' => 'Edit User MAC',
            'edit_user_mobile' => 'Edit User Mobile',
            'edit_user_pop' => 'Edit User POP',
            'link_info_edit' => 'Connection Link Info Edit',
            'lock_subscriber' => 'Lock/Unlock',
            'add_subscriber' => 'New Connection',
            'change_package' => 'Package Change',
            'permanent_disable' => 'Permanent Disable',
            'permanent_discount' => 'Permanent Discount',
            'renew_subscriber' => 'Recharge',
            'reset_passwords' => 'Reset Customer Password',
            'return_payment' => 'Return',
        ],
        'SDT / ZONE' => [
            'add_zone' => 'Add SDT/Zone',
            'edit_zone' => 'Edit SDT/Zone',
            'reset_zone_password' => 'Reset SDT Password',
        ],
        'TICKET' => [
            'close_ticket' => 'Close Ticket',
            'create_ticket' => 'Create Ticket',
        ],
        'USERS' => [
            'user_create_staff' => 'Create User',
            'reset_user_pass' => 'Reset User Password',
        ],
    ];

    public static function getNavigationItems(): array
    {
        [$listUsers] = parent::getNavigationItems();

        return [
            NavigationItem::make('Add User')
                ->group(static::getNavigationGroup())
                ->icon('heroicon-o-user-plus')
                ->url(static::getUrl('create'))
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.create'))
                ->visible(fn (): bool => static::canCreate())
                ->sort(1),
            $listUsers->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.*')
                && ! request()->routeIs(static::getRouteBaseName().'.create', static::getRouteBaseName().'.logged-in')),
            NavigationItem::make('Logged in Users')
                ->group(static::getNavigationGroup())
                ->icon('heroicon-o-signal')
                ->url(static::getUrl('logged-in'))
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.logged-in'))
                ->sort(4),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user?->status === 'active' && $user->staffWorkspace() !== null
            && ($user->managedZone || $user->hasZoneMenuLinkPermission('list_staff'));
    }

    public static function isStaffPreview(): bool
    {
        return session()->hasAny(['impersonated_from_admin_id', 'impersonated_from_staff_id']);
    }

    public static function canManageStaff(string $permission): bool
    {
        $user = Auth::user();

        return static::canViewAny() && ! static::isStaffPreview()
            && ($user->isMainPop() || $user->managedZone)
            && $user->hasActionPermission($permission);
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->isMainPop()) {
            return static::canManageStaff('user_create_staff');
        }

        return static::canViewAny()
            && $user->operatorZone() !== null
            && ($user->managedZone !== null || $user->hasActionPermission('user_create_staff'))
            && $user->hasZoneMenuLinkPermission('add_staff');
    }

    public static function canEdit(Model $record): bool
    {
        return static::canSetStaffPermission($record, 'user_edit_staff');
    }

    public static function canManageCredentialsFor(User $actor, User $staff): bool
    {
        return $actor->sharesStaffWorkspace($staff) && ! $staff->managedZone
            && (! $staff->hasActionPermission('view_passwords') || $actor->hasActionPermission('view_passwords'));
    }

    public static function canLoginAsStaff(User $staff): bool
    {
        $actor = Auth::user();

        return static::canManageStaff('user_login_as_staff') && ! $staff->is($actor)
            && $staff->status === 'active' && static::canManageCredentialsFor($actor, $staff)
            && static::coversStaffAccess($actor, $staff);
    }

    public static function canResetStaffPassword(User $staff): bool
    {
        return static::canSetStaffPermission($staff, 'reset_user_pass') && static::coversStaffAccess(Auth::user(), $staff);
    }

    private static function coversStaffAccess(User $actor, User $staff): bool
    {
        return array_all(array_keys(User::ACTION_PERMISSIONS), fn (string $permission): bool => ! $staff->hasActionPermission($permission)
            || $actor->hasActionPermission($permission))
            && array_all(array_keys(StaffMenuAccess::options()), fn (string $menu): bool => ! $staff->hasZoneMenuLinkPermission($menu)
                || $actor->hasZoneMenuLinkPermission($menu));
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record) && (Auth::user()?->isMainPop() ?? false) && ! $record->is(Auth::user());
    }

    public static function canDeleteAny(): bool
    {
        return static::canManageStaff('user_edit_staff') && (Auth::user()?->isMainPop() ?? false);
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny() && Auth::user()->sharesStaffWorkspace($record)
            && ($record->is(Auth::user()) || static::canEdit($record));
    }

    public static function canRevealStaffPassword(User $staff): bool
    {
        return static::canManageStaff('view_passwords') && static::canManageCredentialsFor(Auth::user(), $staff)
            && static::coversStaffAccess(Auth::user(), $staff);
    }

    public static function canToggleStaffStatus(User $staff): bool
    {
        return ! $staff->is(Auth::user()) && (static::canEdit($staff) || static::canSetStaffPermission($staff, 'user_edit_action'));
    }

    public static function canSetStaffPermission(User $staff, string $permission): bool
    {
        return static::canManageStaff($permission) && static::canManageCredentialsFor(Auth::user(), $staff)
            && ($permission !== 'edit_role' || (! $staff->isAdmin() && ! $staff->is(Auth::user())))
            && (Auth::user()->isMainPop() || ! $staff->is(Auth::user()));
    }

    public static function assignableMenuPermissions(): array
    {
        $user = Auth::user();

        return array_filter(StaffMenuAccess::options(), fn (string $key): bool => $user?->hasZoneMenuLinkPermission($key) ?? false, ARRAY_FILTER_USE_KEY);
    }

    public static function assignableActionPermissions(): array
    {
        $user = Auth::user();
        $permissions = User::ACTION_PERMISSIONS;

        if (! $user?->isMainPop()) {
            $permissions = array_diff_key($permissions, array_flip([
                'view_passwords', 'user_create_staff', 'user_edit_action', 'user_edit_links', 'edit_role', 'reset_user_pass',
                'user_allow_acc_head', 'user_login_as_staff', 'user_edit_staff',
            ]));
        }

        return array_filter($permissions, fn (string $key): bool => $user?->hasActionPermission($key) ?? false, ARRAY_FILTER_USE_KEY);
    }

    /** @return array{menu_permissions: list<string>, action_permissions: list<string>} */
    public static function assignableRoleDefaults(string $role): array
    {
        $defaults = StaffRolePermissions::forRole(Auth::user(), $role);

        return [
            'menu_permissions' => array_values(array_intersect($defaults['menu_permissions'], array_keys(static::assignableMenuPermissions()))),
            'action_permissions' => array_values(array_intersect($defaults['action_permissions'], array_keys(static::assignableActionPermissions()))),
        ];
    }

    public static function assignableAccountHeads(): array
    {
        $actor = Auth::user();

        return $actor?->isMainPop() ? User::ACCOUNT_HEADS
            : array_intersect_key(User::ACCOUNT_HEADS, array_flip($actor?->account_heads ?? []));
    }

    public static function staffRoles(): array
    {
        return Auth::user()?->isMainPop() ? User::ROLES : User::RESELLER_STAFF_ROLES;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        return $user ? $query->visibleTo($user) : $query->whereRaw('1 = 0');
    }

    private static function panelPops(Builder $query): Builder
    {
        $user = Auth::user();

        return $user->isMainPop() ? $query->where('is_main', true) : $query->whereKey($user->pop_id);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identity & Role')
                    ->description('Full name, role, login ID, and assigned POP')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Full Name')
                            ->placeholder('e.g. Md Firoz, Durjoy Basak')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('username')
                            ->label('Login Username / ID')
                            ->placeholder('e.g. firoz@signalicon')
                            ->rule(fn () => Auth::user()->isMainPop() ? 'nullable' : Rule::unique('zones', 'login_username'))
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('Email Address')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\Select::make('role')
                            ->label('User Role')
                            ->options(fn (): array => static::staffRoles())
                            ->in(fn (): array => array_keys(static::staffRoles()))
                            ->visible(fn (User $record): bool => static::canSetStaffPermission($record, 'edit_role'))
                            ->default('Operations')
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('pop_id')
                            ->label('Assigned POP')
                            ->relationship('pop', 'name', fn (Builder $query): Builder => static::panelPops($query))
                            ->in(fn (): array => static::panelPops(Pop::query())->pluck('id')->all())
                            ->default(fn () => Auth::user()?->pop_id ?? Pop::where('is_main', true)->value('id'))
                            ->searchable()
                            ->preload()
                            ->visible(fn (): bool => Auth::user()->isMainPop())
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'active' => 'Active',
                                'deactivated' => 'Deactivated',
                            ])
                            ->default('active')
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Credentials & Security')
                    ->description('Login password, 2-Factor Authentication, and IP whitelist')
                    ->schema([
                        Forms\Components\TextInput::make('password')
                            ->visible(fn (User $record): bool => static::canResetStaffPassword($record))
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $context): bool => $context === 'create'),
                        Forms\Components\Toggle::make('two_factor_enabled')
                            ->label('Two-Factor Authentication (2-FA)')
                            ->default(false)
                            ->disabled(fn (?User $record): bool => ! ($record?->two_factor_enabled ?? false) && ! Login::canSendVerificationCode())
                            ->helperText(fn (): string => Login::canSendVerificationCode()
                                ? 'Require an email verification code at sign-in.'
                                : 'Configure email delivery before enabling 2-FA.'),
                        Forms\Components\TagsInput::make('allowed_ips')
                            ->label('IP Whitelist / Restrictions')
                            ->placeholder('Add allowed IP address (e.g. 103.145.118.2)')
                            ->helperText('Leave empty to allow logins from any network.')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Employment & Compensation')
                    ->schema([
                        Forms\Components\TextInput::make('department')
                            ->label('Department')
                            ->placeholder('e.g. Operations, NOC, Accounts'),
                        Forms\Components\TextInput::make('designation')
                            ->label('Designation')
                            ->placeholder('e.g. Senior Network Engineer, Support Executive'),
                        Forms\Components\TextInput::make('salary')
                            ->label('Basic Salary (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0.00),
                        Forms\Components\TextInput::make('cash_group')
                            ->label('Cash Group (Grp)')
                            ->placeholder('e.g. CASH, BANK, PETTY')
                            ->default('CASH'),
                        Forms\Components\TextInput::make('mr_book_no')
                            ->label('Money Receipt (MR) Book Series')
                            ->placeholder('e.g. MR-2026-A'),
                        Forms\Components\TextInput::make('telegram_id')
                            ->label('Telegram User / Chat ID')
                            ->placeholder('e.g. 984521092'),
                    ])->columns(3),

                Forms\Components\Section::make('Contact & Location')
                    ->schema([
                        Forms\Components\TextInput::make('mobile')
                            ->label('Primary Mobile / Phone')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('mobile_2')
                            ->label('Alternate Mobile')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('contact_person')
                            ->label('Emergency Contact Person'),
                        Forms\Components\TextInput::make('contact_number')
                            ->label('Emergency Contact Phone'),
                        Forms\Components\TextInput::make('address')
                            ->label('Address Line 1')
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('address_2')
                            ->label('Address Line 2')
                            ->columnSpan(2),
                        Forms\Components\Select::make('district')
                            ->label('District')
                            ->options(BangladeshGeoData::getDistricts())
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('thana')
                            ->label('Thana / Upazila'),
                        Forms\Components\TextInput::make('zip_code')
                            ->label('Postal / Zip Code'),
                    ])->columns(3),

                Forms\Components\Section::make('Access Permissions & Menus')
                    ->schema([
                        Forms\Components\CheckboxList::make('menu_permissions')
                            ->label('Menu / Link Permissions')
                            ->options(fn (): array => static::assignableMenuPermissions())
                            ->visible(fn (User $record): bool => static::canSetStaffPermission($record, 'user_edit_links'))
                            ->columns(3)
                            ->helperText('Select which navigation areas this user is permitted to view.'),
                        Forms\Components\CheckboxList::make('action_permissions')
                            ->label('Action & Operational Rights')
                            ->options(fn (): array => static::assignableActionPermissions())
                            ->visible(fn (User $record): bool => static::canSetStaffPermission($record, 'user_edit_action'))
                            ->columns(3)
                            ->helperText('Select operational abilities granted to this staff member.'),
                        Forms\Components\CheckboxList::make('account_heads')
                            ->label('Allowed Accounts / Cash Collection Heads')
                            ->visible(fn (User $record): bool => static::canSetStaffPermission($record, 'user_allow_acc_head'))
                            ->options(fn (): array => static::assignableAccountHeads())
                            ->columns(2)
                            ->helperText('Financial ledgers this operator can record collections to.'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Administrator Notes')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function staffCreationSteps(): array
    {
        $mainPanel = Auth::user()->isMainPop();
        $roles = $mainPanel ? User::ROLES : User::RESELLER_STAFF_ROLES;

        return [
            Forms\Components\Wizard\Step::make('Select User Role')
                ->schema([
                    Forms\Components\Select::make('role')
                        ->label('User Role')
                        ->options($roles)
                        ->default($mainPanel ? StaffRolePermissions::DEFAULT_MAIN_ROLE : null)
                        ->in(array_keys($roles))
                        ->live()
                        ->afterStateUpdated(function (?string $state, Forms\Set $set): void {
                            $permissions = $state === null ? [] : static::assignableRoleDefaults($state);
                            $set('menu_permissions', $permissions['menu_permissions'] ?? []);
                            $set('action_permissions', $permissions['action_permissions'] ?? []);
                        })
                        ->required(),
                ]),
            Forms\Components\Wizard\Step::make('Staff Details')
                ->schema([
                    Forms\Components\Section::make('Contact Information')
                        ->schema([
                            Forms\Components\TextInput::make('name')->label('Name')->required()->maxLength(255),
                            Forms\Components\TextInput::make('email')->label('Email')->email()->required()->unique()->maxLength(255),
                            Forms\Components\TextInput::make('mobile')->label('Mobile 1')->tel()->required()->maxLength(50),
                            Forms\Components\TextInput::make('mobile_2')->label('Mobile 2')->tel()->maxLength(50),
                            Forms\Components\TextInput::make('salary')->numeric()->minValue(0)->default(0),
                            Forms\Components\TextInput::make('department')->maxLength(255),
                            Forms\Components\TextInput::make('designation')->maxLength(255),
                            Forms\Components\TextInput::make('contact_person')->maxLength(255),
                            Forms\Components\TextInput::make('contact_number')->tel()->maxLength(50),
                        ])->columns(2),
                    Forms\Components\Section::make('Sign-in')
                        ->schema([
                            Forms\Components\TextInput::make('username')
                                ->label('Login ID')
                                ->required()
                                ->maxLength(255)
                                ->unique()
                                ->rule(Rule::unique('zones', 'login_username')),
                            Forms\Components\Select::make('pop_id')
                                ->label('Assigned POP')
                                ->relationship('pop', 'name', fn (Builder $query): Builder => static::panelPops($query))
                                ->default(fn (): ?int => Auth::user()->pop_id ?? Pop::where('is_main', true)->value('id'))
                                ->in(fn (): array => static::panelPops(Pop::query())->pluck('id')->all())
                                ->visible($mainPanel)
                                ->required($mainPanel),
                            Forms\Components\TextInput::make('password')
                                ->password()
                                ->revealable()
                                ->maxLength(255)
                                ->required(),
                            Forms\Components\TextInput::make('password_confirmation')
                                ->label('Retype Password')
                                ->password()
                                ->required()
                                ->same('password')
                                ->dehydrated(false),
                        ])->columns(2),
                    Forms\Components\Section::make('Address')
                        ->schema([
                            Forms\Components\TextInput::make('address')->required()->maxLength(255),
                            Forms\Components\TextInput::make('address_2')->label('Address 2')->maxLength(255),
                            Forms\Components\Select::make('district')
                                ->options(BangladeshGeoData::getDistricts())
                                ->in(array_keys(BangladeshGeoData::getDistricts()))
                                ->searchable()
                                ->live()
                                ->afterStateUpdated(fn (Forms\Set $set) => $set('thana', null))
                                ->required(),
                            Forms\Components\Select::make('thana')
                                ->options(fn (Forms\Get $get): array => BangladeshGeoData::getThanas($get('district')))
                                ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                                ->searchable()
                                ->required(),
                            Forms\Components\TextInput::make('zip_code')->label('Postal Code')->maxLength(20),
                            Forms\Components\Textarea::make('notes')->label('Remarks')->columnSpanFull(),
                        ])->columns(2),
                ]),
            Forms\Components\Wizard\Step::make('Permissions')
                ->schema([
                    Forms\Components\CheckboxList::make('menu_permissions')
                        ->label('Link Permissions')
                        ->options(fn (): array => static::assignableMenuPermissions())
                        ->default(fn (Forms\Get $get): array => $get('role') === null ? [] : static::assignableRoleDefaults($get('role'))['menu_permissions'])
                        ->columns(2),
                    Forms\Components\CheckboxList::make('action_permissions')
                        ->label('Action Permissions')
                        ->options(fn (): array => static::assignableActionPermissions())
                        ->default(fn (Forms\Get $get): array => $get('role') === null ? [] : static::assignableRoleDefaults($get('role'))['action_permissions'])
                        ->columns(2),
                    Forms\Components\CheckboxList::make('account_heads')
                        ->label('Allowed Accounts Head')
                        ->options(User::ACCOUNT_HEADS)
                        ->visible($mainPanel)
                        ->columns(2),
                ]),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'creator' => fn ($relation) => $relation->getQuery()->visibleTo(Auth::user())->select(['users.id', 'users.name']),
                'managedZone', 'pop.zone', 'staffZone',
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('username')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('role')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('status')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('mobile')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('two_factor_enabled')->sortable(),
                Tables\Columns\TextColumn::make('department')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('designation')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('telegram_id')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('salary')->searchable()->sortable()
                    ->visible(fn (): bool => static::canManageStaff('user_edit_staff')),
                Tables\Columns\TextColumn::make('address')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('cash_group')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('ip_access')
                    ->visible(fn (): bool => static::canManageStaff('user_edit_staff'))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('allowed_ips', $direction)),
                Tables\Columns\TextColumn::make('created_at')->sortable(),
                Tables\Columns\TextColumn::make('creator.name'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')->options(fn (): array => static::staffRoles()),
                Tables\Filters\SelectFilter::make('status')
                    ->options(['active' => 'Active', 'deactivated' => 'Deactivated'])
                    ->default('active'),
            ])
            ->defaultSort('mobile', 'desc')
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->actions([
                Tables\Actions\Action::make('toggleTwoFactor')
                    ->authorize(fn (User $record): bool => static::canEdit($record) && $record->authenticator_secret === null)
                    ->label(fn (User $record): string => $record->usesTwoFactorAuthentication() ? '2-FA ON' : '2-FA OFF')
                    ->requiresConfirmation()
                    ->modalHeading('Change two-factor authentication')
                    ->modalDescription('When enabled, a verification code is sent to the user’s email at sign-in.')
                    ->action(function (User $record): void {
                        if (! $record->two_factor_enabled && ! Login::canSendVerificationCode()) {
                            Notification::make()->title('Configure email delivery before enabling 2-FA')->danger()->send();

                            return;
                        }

                        $record->update(['two_factor_enabled' => ! $record->two_factor_enabled]);
                    }),
                Tables\Actions\Action::make('linkTelegram')
                    ->authorize(fn (User $record): bool => static::canEdit($record))
                    ->label('Link Telegram ID')
                    ->fillForm(fn (User $record): array => ['telegram_id' => $record->telegram_id])
                    ->form([
                        Forms\Components\TextInput::make('telegram_id')
                            ->label('Telegram ID')
                            ->rule('regex:/^-?[0-9]+$/')
                            ->maxLength(24),
                    ])
                    ->action(fn (User $record, array $data): bool => $record->update($data)),
                Tables\Actions\Action::make('toggleStatus')
                    ->authorize(fn (User $record): bool => static::canToggleStaffStatus($record))
                    ->label(fn (User $record): string => $record->status === 'active' ? 'Deactivate' : 'Activate')
                    ->color(fn (User $record): string => $record->status === 'active' ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $record->toggleStatus();

                        Notification::make()->title('Status Updated')->success()->send();
                    }),
                Tables\Actions\Action::make('loginAsUser')
                    ->label('Login')
                    ->icon('heroicon-s-arrow-right-on-rectangle')
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->tooltip('Login as this User')
                    ->url(fn (User $record): string => route('user.impersonate', $record))
                    ->authorize(fn (User $record): bool => static::canLoginAsStaff($record)),

                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()->label('View User Dossier'),

                    // 1. Reset Password
                    Tables\Actions\Action::make('resetPassword')
                        ->authorize(fn (User $record): bool => static::canResetStaffPassword($record))
                        ->label('Reset Password')
                        ->icon('heroicon-o-key')
                        ->color('gray')
                        ->form([
                            Forms\Components\TextInput::make('new_password')
                                ->label('New Password')
                                ->password()
                                ->revealable()
                                ->required()
                                ->minLength(4)
                                ->maxLength(255),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update([
                                'password' => Hash::make($data['new_password']),
                                'plain_password_hint' => static::canRevealStaffPassword($record) ? $data['new_password'] : null,
                            ]);

                            Notification::make()
                                ->title('Password Reset')
                                ->body("Password for {$record->name} successfully updated.")
                                ->success()
                                ->send();
                        }),

                    // 2. View Password
                    Tables\Actions\Action::make('viewPassword')
                        ->authorize(fn (User $record): bool => static::canRevealStaffPassword($record))
                        ->label('View Password')
                        ->icon('heroicon-o-eye')
                        ->color('gray')
                        ->modalHeading('View Password')
                        ->mountUsing(function (User $record): void {
                            UserActivityLog::create([
                                'user_id' => Auth::id(),
                                'action' => 'View Password',
                                'module' => 'Users',
                                'remarks' => "Staff user #{$record->id}",
                                'pop_id' => Auth::user()->pop_id,
                                'ip_address' => request()->ip(),
                                'created_at' => now(),
                            ]);
                        })
                        ->modalContent(fn (User $record) => view('filament.resources.user-resource.components.view-password', [
                            'username' => $record->username ?? $record->email,
                            'password' => $record->revealablePassword(),
                        ]))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close')
                        ->action(fn (): null => null),

                    // 3. Allowed IPs / IP Whitelist
                    Tables\Actions\Action::make('allowedIps')
                        ->authorize(fn (User $record): bool => static::canEdit($record))
                        ->label('IP Restrictions')
                        ->icon('heroicon-o-globe-alt')
                        ->color('info')
                        ->form([
                            Forms\Components\TagsInput::make('allowed_ips')
                                ->label('Whitelisted IP Addresses')
                                ->placeholder('e.g. 103.145.118.2, 192.168.1.50')
                                ->default(fn (User $record) => $record->allowed_ips ?? [])
                                ->helperText('Leave empty to allow logins from any network location.'),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['allowed_ips' => $data['allowed_ips'] ?? []]);

                            Notification::make()->title('IP Restrictions Updated')->success()->send();
                        }),

                    // 4. Menu Permissions
                    Tables\Actions\Action::make('menuPermissions')
                        ->authorize(fn (User $record): bool => static::canSetStaffPermission($record, 'user_edit_links'))
                        ->label('Menu Permissions')
                        ->icon('heroicon-o-bars-3')
                        ->color('primary')
                        ->modalHeading(fn (User $record): string => "Edit Link Permission for {$record->name}")
                        ->modalWidth(MaxWidth::FourExtraLarge)
                        ->stickyModalHeader()
                        ->stickyModalFooter()
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close')
                        ->form([
                            Forms\Components\CheckboxList::make('menu_permissions')
                                ->label('Allowed Navigation Menus')
                                ->hiddenLabel()
                                ->options(fn (): array => static::assignableMenuPermissions())
                                ->default(fn (User $record) => $record->menu_permissions ?? [])
                                ->view('filament.resources.user-resource.components.menu-permissions'),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['menu_permissions' => array_values(array_intersect(
                                $data['menu_permissions'] ?? [],
                                array_keys(static::assignableMenuPermissions()),
                            ))]);

                            Notification::make()->title('Menu Permissions Saved')->success()->send();
                        }),

                    // 5. Action Permissions
                    Tables\Actions\Action::make('actionPermissions')
                        ->authorize(fn (User $record): bool => static::canSetStaffPermission($record, 'user_edit_action'))
                        ->label('Action Permissions')
                        ->icon('heroicon-o-shield-check')
                        ->color('warning')
                        ->modalHeading(fn (User $record): string => "Edit Action Permissions for {$record->name}")
                        ->modalWidth(MaxWidth::SixExtraLarge)
                        ->stickyModalHeader()
                        ->stickyModalFooter()
                        ->modalSubmitActionLabel('Save')
                        ->form([
                            Forms\Components\CheckboxList::make('action_permissions')
                                ->label('Operational Action Rights')
                                ->hiddenLabel()
                                ->options(fn (): array => static::assignableActionPermissions())
                                ->default(fn (User $record) => $record->action_permissions ?? [])
                                ->view('filament.resources.user-resource.components.action-permissions', [
                                    'permissionGroups' => self::ACTION_PERMISSION_GROUPS,
                                ]),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['action_permissions' => array_values(array_intersect(
                                $data['action_permissions'] ?? [],
                                array_keys(static::assignableActionPermissions()),
                            ))]);

                            Notification::make()->title('Action Permissions Saved')->success()->send();
                        }),

                    // 6. Account Heads
                    Tables\Actions\Action::make('accountHeads')
                        ->authorize(fn (User $record): bool => static::canSetStaffPermission($record, 'user_allow_acc_head'))
                        ->label('Allowed Accounts Head')
                        ->icon('heroicon-o-book-open')
                        ->color('success')
                        ->form([
                            Forms\Components\CheckboxList::make('account_heads')
                                ->label('Permitted Collection Heads')
                                ->options(fn (): array => static::assignableAccountHeads())
                                ->default(fn (User $record) => $record->account_heads ?? [])
                                ->columns(2),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['account_heads' => array_values(array_intersect(
                                $data['account_heads'] ?? [],
                                array_keys(static::assignableAccountHeads()),
                            ))]);

                            Notification::make()->title('Accounts Head Saved')->success()->send();
                        }),

                    // 7. Change Role
                    Tables\Actions\Action::make('changeRole')
                        ->authorize(fn (User $record): bool => static::canSetStaffPermission($record, 'edit_role'))
                        ->label('Change Role')
                        ->icon('heroicon-o-user')
                        ->color('info')
                        ->form([
                            Forms\Components\Select::make('role')
                                ->label('Select Role')
                                ->options(fn (): array => Auth::user()->isMainPop() ? User::ROLES : User::RESELLER_STAFF_ROLES)
                                ->in(fn (Forms\Components\Select $component): array => array_keys($component->getOptions()))
                                ->default(fn (User $record) => $record->role)
                                ->required(),
                        ])
                        ->action(function (User $record, array $data) {
                            if ($record->role !== $data['role']) {
                                $record->update(['role' => $data['role'], ...static::assignableRoleDefaults($data['role'])]);
                            }

                            Notification::make()->title('Role Updated')->success()->send();
                        }),

                    // 8. Money Receipt Book Allocation
                    Tables\Actions\Action::make('mrBook')
                        ->authorize(fn (): bool => Auth::user()?->isMainPop() ?? false)
                        ->label('MR Book Allocation')
                        ->icon('heroicon-o-ticket')
                        ->color('gray')
                        ->form([
                            Forms\Components\TextInput::make('mr_book_no')
                                ->label('Allocated Receipt Book #')
                                ->default(fn (User $record) => $record->mr_book_no)
                                ->placeholder('e.g. MR-2026-B01'),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['mr_book_no' => $data['mr_book_no']]);

                            Notification::make()->title('MR Book Saved')->success()->send();
                        }),

                    // 9. Copy Settings From Another User
                    Tables\Actions\Action::make('copySettings')
                        ->authorize(fn (User $record): bool => static::canSetStaffPermission($record, 'user_edit_action')
                            && static::canSetStaffPermission($record, 'user_edit_links')
                            && static::canSetStaffPermission($record, 'edit_role'))
                        ->label('Copy Settings From')
                        ->icon('heroicon-o-document-duplicate')
                        ->color('gray')
                        ->form([
                            Forms\Components\Select::make('source_user_id')
                                ->label('Select Source User to Copy From')
                                ->options(fn (User $record) => static::getEloquentQuery()->whereKeyNot($record->id)->whereIn('role', array_keys(static::staffRoles()))
                                    ->whereDoesntHave('managedZone')->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->required()
                                ->helperText('This will copy the selected user\'s Role, Cash Group, IP Restrictions, Menu Permissions, and Action Permissions.'),
                        ])
                        ->action(function (User $record, array $data) {
                            $sourceUser = static::getEloquentQuery()->whereKeyNot($record->id)
                                ->whereIn('role', array_keys(static::staffRoles()))->findOrFail($data['source_user_id']);
                            abort_unless(static::canManageCredentialsFor(Auth::user(), $sourceUser), 403);
                            $record->copySettingsFrom(
                                $sourceUser,
                                static::assignableMenuPermissions(),
                                static::assignableActionPermissions(),
                                static::canSetStaffPermission($record, 'user_allow_acc_head') ? static::assignableAccountHeads() : null,
                            );

                            Notification::make()
                                ->title('Settings Copied')
                                ->body("Settings from {$sourceUser->name} successfully copied to {$record->name}.")
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->recordAction(Tables\Actions\ViewAction::class)
            ->recordUrl(fn (User $record): string => Pages\ViewUser::getUrl(['record' => $record]))
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'logged-in' => Pages\ListLoggedInUsers::route('/logged-in'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
