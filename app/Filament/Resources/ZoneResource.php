<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ZoneResource\Pages;
use App\Models\Pop;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZonePayment;
use App\Support\BangladeshGeoData;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ZoneResource extends Resource
{
    protected static ?string $model = Zone::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'SDT / ZONE';

    protected static ?string $navigationLabel = 'List ZONE';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->isMainPop()) {
            return $user->hasMenuPermission('sdt_zone') || $user->hasActionPermission('view_zones');
        }

        return $user->hasMenuPermission('sdt_zone');
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('add_zone');
    }

    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make('Create ZONE')
                ->group('SDT / ZONE')
                ->icon('heroicon-o-user-plus')
                ->url(static::getUrl('create'))
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.create'))
                ->visible(fn (): bool => static::canCreate())
                ->sort(1),
            NavigationItem::make('List ZONE')
                ->group('SDT / ZONE')
                ->icon('heroicon-o-users')
                ->url(static::getUrl('index'))
                ->visible(fn (): bool => static::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs(
                    static::getRouteBaseName().'.index',
                    static::getRouteBaseName().'.view',
                    static::getRouteBaseName().'.edit',
                ))
                ->sort(2),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        return $user ? $query->visibleTo($user) : $query->whereRaw('1 = 0');
    }

    public static function getListQuery(string $status, string $search): Builder
    {
        return static::getEloquentQuery()
            ->when(in_array($status, ['active', 'inactive'], true), fn (Builder $query) => $query->where('status', $status))
            ->when(filled($search), fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $pattern = '%'.trim($search).'%';

                $query->whereLike('name', $pattern)
                    ->orWhereLike('sdt_id', $pattern)
                    ->orWhereLike('reseller_id', $pattern)
                    ->orWhereLike('login_username', $pattern)
                    ->orWhereLike('contact_name', $pattern)
                    ->orWhereLike('phone', $pattern)
                    ->orWhereLike('email', $pattern)
                    ->orWhereLike('address', $pattern)
                    ->orWhereLike('district', $pattern)
                    ->orWhereLike('thana', $pattern);
            }));
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('edit_zone');
    }

    public static function canDelete(Model $record): bool
    {
        return static::canManageSettings() && ! $record->payments()->exists();
    }

    public static function canManageSettings(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('manage_zone_settings');
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Zone Identity')
                    ->description('Primary naming, SDT & Reseller identifiers, parent operator, and assigned network POP')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Zone Name')
                            ->placeholder('e.g. ALADIPUR_POP, Apple djdkld')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('sdt_id')
                            ->label('SDT ID / Code')
                            ->placeholder('e.g. 1000, 1690, 1867')
                            ->maxLength(50)
                            ->helperText('Numeric code used for zone identification.')
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, ?string $state) {
                                if (filled($state) && empty($get('login_username'))) {
                                    $set('login_username', 'zone_'.$state);
                                }
                            })
                            ->live(onBlur: true),
                        Forms\Components\TextInput::make('reseller_id')
                            ->label('maXim Reseller ID')
                            ->placeholder('e.g. 104880, 332929')
                            ->maxLength(50),
                        Forms\Components\TextInput::make('cid')
                            ->label('maXim Hex CID')
                            ->placeholder('e.g. 04337664773b2b2d')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('parent_name')
                            ->label('Parent Reseller / Company')
                            ->default('Signal Icon')
                            ->maxLength(100),
                        Forms\Components\Select::make('account_manager_id')
                            ->label('Account Manager')
                            ->relationship('accountManager', 'name')
                            ->searchable()
                            ->preload()
                            ->afterStateUpdated(function (Forms\Set $set, ?int $state) {
                                if ($state) {
                                    $mgr = User::find($state);
                                    $set('account_manager_name', $mgr?->name);
                                }
                            })
                            ->live(),
                        Forms\Components\Select::make('pop_id')
                            ->label('Assigned POP')
                            ->relationship('pop', 'name')
                            ->default(fn () => Auth::user()?->pop_id ?? Pop::where('is_main', true)->value('id'))
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required(),
                        Forms\Components\TextInput::make('lock_reason')
                            ->label('Lock / Status Reason')
                            ->placeholder('e.g. Overdraft exceeded or account suspended')
                            ->maxLength(255),
                    ])->columns(3),

                Forms\Components\Section::make('Operator Login Account')
                    ->description('Credentials for the Zone operator portal login')
                    ->icon('heroicon-o-lock-closed')
                    ->schema([
                        Forms\Components\TextInput::make('login_username')
                            ->label('Operator Username / Login ID')
                            ->placeholder('e.g. khalek@signalicon, apple@12')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->rule(fn (?Zone $record) => Rule::unique('users', 'username')
                                ->ignore($record?->login_username ? User::where('username', $record->login_username)->value('id') : null))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('password')
                            ->label('Operator Password')
                            ->password()
                            ->revealable()
                            ->placeholder('e.g. Admin@11223344, khalek@321')
                            ->required(fn (string $context): bool => $context === 'create')
                            ->minLength(4)
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn ($state) => filled($state))
                            ->visible(fn (string $operation): bool => in_array($operation, ['create', 'edit']))
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                                if (filled($state)) {
                                    $set('plain_password_hint', $state);
                                }
                            })
                            ->live(onBlur: true)
                            ->helperText(fn (string $context): string => $context === 'create'
                                ? 'Required. Enter initial password for this operator account.'
                                : 'Leave blank to keep existing password.'),
                        Forms\Components\TextInput::make('plain_password_hint')
                            ->label('Stored Password Peek Hint')
                            ->placeholder('e.g. Admin@11223344')
                            ->helperText('Plaintext password peek for quick administrative reference (maXim vresellerpass).')
                            ->visible(fn (): bool => Auth::user()->hasActionPermission('view_passwords'))
                            ->maxLength(255)
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, ?string $state) {
                                if (filled($state) && empty($get('password'))) {
                                    $set('password', $state);
                                }
                            })
                            ->live(onBlur: true),
                    ])->columns(3),

                Forms\Components\Section::make('Contact & Representative')
                    ->schema([
                        Forms\Components\TextInput::make('contact_name')
                            ->label('Contact Person')
                            ->placeholder('e.g. MD Atik Faisal Emon, Khalek Mollah')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Mobile 1 (Primary / OTP)')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('mobile_2')
                            ->label('Mobile 2 (Alternate)')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('email')
                            ->label('Email Address (OTP & Notifications)')
                            ->email()
                            ->maxLength(255),
                    ])->columns(2),

                Forms\Components\Section::make('Geographic Location & GPS')
                    ->schema([
                        Forms\Components\Select::make('district')
                            ->label('District')
                            ->options(BangladeshGeoData::getDistricts())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('thana', null)),
                        Forms\Components\Select::make('thana')
                            ->label('Thana / Upazila')
                            ->options(function (Forms\Get $get, ?string $state): array {
                                $district = $get('district');
                                $options = BangladeshGeoData::getThanas($district);
                                if (filled($state) && ! isset($options[$state])) {
                                    $options[$state] = $state;
                                }

                                return $options;
                            })
                            ->searchable()
                            ->live()
                            ->placeholder('Select or search thana')
                            ->helperText(fn (Forms\Get $get) => empty($get('district')) ? 'Select a district first' : null)
                            ->disabled(fn (Forms\Get $get): bool => empty($get('district'))),
                        Forms\Components\Textarea::make('address')
                            ->label('Detailed Site Address')
                            ->placeholder('e.g. Gopinathpur, Akkelpur, Joypurhat, Bangladesh')
                            ->rows(2)
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('zip_code')
                            ->label('Postal / Zip Code')
                            ->maxLength(20),
                        Forms\Components\TextInput::make('gps_coordinates')
                            ->label('GPS Coordinates (Lat, Lng)')
                            ->placeholder('e.g. 24.9752, 89.0215')
                            ->maxLength(100),
                    ])->columns(3),

                Forms\Components\Section::make('Financials & Overdraft (OD) Controls')
                    ->visible(fn (): bool => static::canManageSettings())
                    ->description('Account balance, credit limit, withdrawal terms, and billing schedule')
                    ->schema([
                        Forms\Components\TextInput::make('balance')
                            ->label('Current Balance (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0.00)
                            ->helperText('Negative balance indicates debt/receivable from zone.'),
                        Forms\Components\TextInput::make('overdraft_limit')
                            ->label('Overdraft Limit (OD) (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0.00)
                            ->helperText('Maximum credit limit permitted before zone subscribers are blocked.'),
                        Forms\Components\TextInput::make('od_after_withdraw')
                            ->label('OD After Withdraw (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0.00),
                        Forms\Components\DatePicker::make('withdraw_date')
                            ->label('OD Withdraw Date'),
                        Forms\Components\DatePicker::make('billing_date')
                            ->label('Zone Regular Billing Date'),
                        Forms\Components\Toggle::make('billing_cycle_change_allowed')
                            ->label('Allow Billing Cycle Changes')
                            ->default(true),
                        Forms\Components\Textarea::make('notes')
                            ->label('Remarks / NOC Notes')
                            ->columnSpanFull(),
                    ])->columns(3),

                Forms\Components\Section::make('maXim Reseller Settings')
                    ->visible(fn (): bool => static::canManageSettings())
                    ->description('Detailed technical and billing policies mirrored from maXim reseller settings')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Forms\Components\Select::make('reseller_settings.whatsapp_policy')
                            ->label('WhatsApp Policy')
                            ->options([
                                'ALWAYS' => 'Only WhatsApp',
                                'YES' => 'SMS for non-WhatsApp',
                                'NO' => 'SMS + WhatsApp',
                            ])
                            ->default('YES'),
                        Forms\Components\TextInput::make('reseller_settings.customer_id_start_from')
                            ->label('Customer ID Start From')
                            ->numeric(),
                        Forms\Components\Select::make('reseller_settings.bcyallowed')
                            ->label('Billing Cycle Change')
                            ->options([
                                '1' => 'Allowed',
                                '0' => 'Disallowed',
                            ])
                            ->default('1'),
                        Forms\Components\Select::make('reseller_settings.bkash_type')
                            ->label('bKash Mode')
                            ->options([
                                'NO' => 'None',
                                'YES' => 'Merchant',
                                'PER' => 'Personal',
                            ])
                            ->default('NO'),
                        Forms\Components\TextInput::make('reseller_settings.bkash_number')
                            ->label('bKash Number')
                            ->tel(),
                        Forms\Components\Select::make('reseller_settings.rocket_type')
                            ->label('Rocket Mode')
                            ->options([
                                'NO' => 'NO',
                                'YES' => 'YES',
                            ])
                            ->default('NO'),
                        Forms\Components\TextInput::make('reseller_settings.rocket_number')
                            ->label('Rocket Number')
                            ->tel(),
                        Forms\Components\TextInput::make('reseller_settings.max_package_change')
                            ->label('Max Package Change')
                            ->numeric(),
                        Forms\Components\Select::make('reseller_settings.package_downgrade')
                            ->label('Package Downgrade')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('YES'),
                        Forms\Components\TextInput::make('reseller_settings.max_billing_cycle_change')
                            ->label('Max Billing Cycle Change')
                            ->numeric()
                            ->default(31),
                        Forms\Components\Select::make('reseller_settings.porichoy_api')
                            ->label('Porichoy API')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('NO'),
                        Forms\Components\Select::make('reseller_settings.portal_nid_verification')
                            ->label('Portal Subscriber Form (NID)')
                            ->options(['-1' => 'NO', '3' => 'YES'])
                            ->default('-1'),
                        Forms\Components\TextInput::make('reseller_settings.support_phone')
                            ->label('SUPPORT Phone No.')
                            ->tel(),
                        Forms\Components\Select::make('reseller_settings.cash_receive_disabled')
                            ->label('Cash Receive')
                            ->options(['NO' => 'Allowed', 'YES' => 'Disabled'])
                            ->default('NO'),
                        Forms\Components\TextInput::make('reseller_settings.max_cust_per_mobile')
                            ->label('Max Cust / Mobile')
                            ->numeric(),
                        Forms\Components\Select::make('reseller_settings.jump_billing_cycle')
                            ->label('Jump Billing Cycle')
                            ->options(['NO' => 'NO', 'YES' => 'YES'])
                            ->default('NO'),
                        Forms\Components\Select::make('reseller_settings.auto_billing_cycle')
                            ->label('Auto Billing Cycle')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('YES'),
                        Forms\Components\Select::make('reseller_settings.new_conn_expired')
                            ->label('New Conn Expired')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('YES'),
                        Forms\Components\TextInput::make('reseller_settings.new_conn_grace_days')
                            ->label('New Conn GRACE (Days)')
                            ->numeric()
                            ->default(0),
                        Forms\Components\Select::make('reseller_settings.own_bkash_sms_sync')
                            ->label('Own bKash SMS Sync')
                            ->options(['NO' => 'NO', 'YES' => 'YES'])
                            ->default('NO'),
                        Forms\Components\Select::make('reseller_settings.sms_sync_mode')
                            ->label('SMS Sync Mode')
                            ->options(['CASH' => 'Cash Rcv Auto', 'RECHARGE' => 'Cash Rcv+Recharge Auto'])
                            ->default('CASH'),
                        Forms\Components\Select::make('reseller_settings.show_home_invoice')
                            ->label('Show Home Invoice')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('YES'),
                        Forms\Components\Select::make('reseller_settings.download_customer')
                            ->label('Download Customer')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('YES'),
                        Forms\Components\TextInput::make('reseller_settings.max_inactive_days')
                            ->label('Max Inactive Days')
                            ->numeric(),
                        Forms\Components\TextInput::make('reseller_settings.default_grace_days')
                            ->label('Default Grace Days')
                            ->numeric()
                            ->default(0),
                        Forms\Components\TextInput::make('reseller_settings.default_grace_hour')
                            ->label('Default Grace HOUR')
                            ->numeric()
                            ->default(12),
                        Forms\Components\TextInput::make('reseller_settings.manual_grace_days')
                            ->label('Manual Grace Days')
                            ->numeric()
                            ->default(2),
                        Forms\Components\Select::make('reseller_settings.corporate_menu')
                            ->label('Corporate Menu')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('YES'),
                        Forms\Components\Select::make('reseller_settings.company_sms')
                            ->label('Company SMS')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('YES'),
                        Forms\Components\Select::make('reseller_settings.permanent_discount')
                            ->label('Permanent Discount')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('NO'),
                        Forms\Components\Select::make('reseller_settings.edit_sms_settings')
                            ->label('Edit SMS Settings')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('YES'),
                        Forms\Components\Select::make('reseller_settings.mfs_add_payment')
                            ->label('MFS Add Payment to Balance')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('YES'),
                        Forms\Components\Select::make('reseller_settings.mfs_recharge')
                            ->label('MFS Recharge Customer')
                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                            ->default('YES'),
                        Forms\Components\TextInput::make('reseller_settings.no_nid_lock_days')
                            ->label('No NID Lock After (Days)')
                            ->numeric(),
                        Forms\Components\Select::make('reseller_settings.free_vouchers_ott')
                            ->label('Free Vouchers (OTT)')
                            ->options(['NO' => 'NO', 'YES' => 'YES'])
                            ->default('NO'),
                        Forms\Components\Select::make('reseller_settings.hide_balance')
                            ->label('Hide Balance')
                            ->options(['NO' => 'NO', 'YES' => 'YES'])
                            ->default('NO'),
                    ])->columns(3),

                Forms\Components\Section::make('Access Permissions & Menus')
                    ->description('Allowed navigation modules, operational rights, and financial account heads')
                    ->icon('heroicon-o-shield-check')
                    ->schema([
                        Forms\Components\CheckboxList::make('menu_permissions')
                            ->label('Menu Permissions / Allowed Menu Links')
                            ->options(User::MENU_PERMISSIONS)
                            ->columns(3)
                            ->helperText('Select which navigation modules this zone operator can access.'),
                        Forms\Components\CheckboxList::make('action_permissions')
                            ->label('Action & Operational Rights (All Permissions)')
                            ->options(User::ACTION_PERMISSIONS)
                            ->columns(2)
                            ->helperText('Select operational abilities granted to this zone operator.'),
                        Forms\Components\CheckboxList::make('account_heads')
                            ->label('Allowed Accounts / Cash Collection Heads')
                            ->options(User::ACCOUNT_HEADS)
                            ->columns(2)
                            ->helperText('Financial ledgers this zone operator can record collections to.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sdt_id')
                    ->label('SDT ID')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Zone $record): ?string => $record->reseller_id ? "Reseller #{$record->reseller_id}" : null)
                    ->placeholder('N/A'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Zone Name')
                    ->weight('bold')
                    ->icon('heroicon-o-user-group')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Zone $record): string => $record->login_username ? "Login: {$record->login_username}" : ''),

                Tables\Columns\TextColumn::make('contact_name')
                    ->label('Contact Info')
                    ->searchable()
                    ->description(fn (Zone $record): ?string => $record->phone ? "Ph: {$record->phone}".($record->email ? " | {$record->email}" : '') : $record->email),

                Tables\Columns\TextColumn::make('balance')
                    ->label('Balance')
                    ->money('BDT')
                    ->sortable()
                    ->color(fn (float $state): string => $state < 0 ? 'danger' : ($state > 0 ? 'success' : 'gray'))
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('overdraft_limit')
                    ->label('OD Limit')
                    ->money('BDT')
                    ->sortable()
                    ->description(fn (Zone $record): ?string => $record->withdraw_date ? 'Withdraw: '.$record->withdraw_date->format('d M Y') : null),

                Tables\Columns\TextColumn::make('account_manager_name')
                    ->label('Acc Manager / Parent')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->placeholder('None')
                    ->description(fn (Zone $record): string => $record->parent_name ?: 'Signal Icon'),

                Tables\Columns\TextColumn::make('district')
                    ->label('Address / Location')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (Zone $record): string => $record->thana ? "{$record->thana}, {$record->district}" : ($record->district ?? 'N/A'))
                    ->description(fn (Zone $record): ?string => $record->address)
                    ->wrap(),

                Tables\Columns\TextColumn::make('billing_date')
                    ->label('Billing Date')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder('N/A'),

                Tables\Columns\IconColumn::make('billing_cycle_change_allowed')
                    ->label('Bill Cy Change')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('subscribers_count')
                    ->counts('subscribers')
                    ->label('Subscribers')
                    ->badge()
                    ->color('gray'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('pop_id')
                    ->label('Assigned POP')
                    ->relationship('pop', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ]),
                Tables\Filters\SelectFilter::make('account_manager_id')
                    ->label('Account Manager')
                    ->relationship('accountManager', 'name'),
            ])
            ->actions([
                // 1. Direct 1-Click Login button (maXim SDT Login)
                Tables\Actions\Action::make('loginToZone')
                    ->label('Login')
                    ->icon('heroicon-s-arrow-right-on-rectangle')
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->tooltip('Login directly into this Zone')
                    ->url(fn (Zone $record): string => route('zone.login', $record))
                    ->visible(fn (): bool => static::canManageSettings()),

                // 2. Reseller Settings Gear Icon (maXim startModal)
                Tables\Actions\Action::make('resellerSettings')
                    ->authorize(fn (): bool => static::canManageSettings())
                    ->label('Settings')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->color('warning')
                    ->iconButton()
                    ->tooltip('Reseller Settings (maXim Policy & Rules)')
                    ->form([
                        Forms\Components\Tabs::make('SettingsTabs')
                            ->tabs([
                                Forms\Components\Tabs\Tab::make('General & WhatsApp')
                                    ->schema([
                                        Forms\Components\Select::make('whatsapp_policy')
                                            ->label('WhatsApp Policy')
                                            ->options([
                                                'ALWAYS' => 'Only WhatsApp',
                                                'YES' => 'SMS for non-WhatsApp',
                                                'NO' => 'SMS + WhatsApp',
                                            ])
                                            ->default(fn (Zone $record) => $record->reseller_settings['whatsapp_policy'] ?? 'YES'),
                                        Forms\Components\TextInput::make('customer_id_start_from')
                                            ->label('Customer ID Start From')
                                            ->numeric()
                                            ->default(fn (Zone $record) => $record->reseller_settings['customer_id_start_from'] ?? null),
                                        Forms\Components\Select::make('bcyallowed')
                                            ->label('Billing Cycle Change')
                                            ->options(['1' => 'Allowed', '0' => 'Disallowed'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['bcyallowed'] ?? '1'),
                                        Forms\Components\TextInput::make('support_phone')
                                            ->label('SUPPORT Phone No.')
                                            ->default(fn (Zone $record) => $record->reseller_settings['support_phone'] ?? null),
                                        Forms\Components\Select::make('cash_receive_disabled')
                                            ->label('Cash Receive')
                                            ->options(['NO' => 'Allowed', 'YES' => 'Disabled'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['cash_receive_disabled'] ?? 'NO'),
                                        Forms\Components\TextInput::make('max_cust_per_mobile')
                                            ->label('Max Cust / Mobile')
                                            ->numeric()
                                            ->default(fn (Zone $record) => $record->reseller_settings['max_cust_per_mobile'] ?? null),
                                    ])->columns(2),

                                Forms\Components\Tabs\Tab::make('MFS & Banking')
                                    ->schema([
                                        Forms\Components\Select::make('bkash_type')
                                            ->label('bKash Mode')
                                            ->options(['NO' => 'None', 'YES' => 'Merchant', 'PER' => 'Personal'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['bkash_type'] ?? 'NO'),
                                        Forms\Components\TextInput::make('bkash_number')
                                            ->label('bKash Number')
                                            ->default(fn (Zone $record) => $record->reseller_settings['bkash_number'] ?? null),
                                        Forms\Components\Select::make('rocket_type')
                                            ->label('Rocket Mode')
                                            ->options(['NO' => 'NO', 'YES' => 'YES'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['rocket_type'] ?? 'NO'),
                                        Forms\Components\TextInput::make('rocket_number')
                                            ->label('Rocket Number')
                                            ->default(fn (Zone $record) => $record->reseller_settings['rocket_number'] ?? null),
                                        Forms\Components\Select::make('mfs_add_payment')
                                            ->label('MFS Add Payment to Balance')
                                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['mfs_add_payment'] ?? 'YES'),
                                        Forms\Components\Select::make('mfs_recharge')
                                            ->label('MFS Recharge Customer')
                                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['mfs_recharge'] ?? 'YES'),
                                        Forms\Components\Select::make('hide_balance')
                                            ->label('Hide Balance in Portal')
                                            ->options(['NO' => 'NO', 'YES' => 'YES'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['hide_balance'] ?? 'NO'),
                                    ])->columns(2),

                                Forms\Components\Tabs\Tab::make('Grace & Inactive Rules')
                                    ->schema([
                                        Forms\Components\Select::make('auto_billing_cycle')
                                            ->label('Auto Billing Cycle')
                                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['auto_billing_cycle'] ?? 'YES'),
                                        Forms\Components\Select::make('new_conn_expired')
                                            ->label('New Connection Expired')
                                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['new_conn_expired'] ?? 'YES'),
                                        Forms\Components\TextInput::make('new_conn_grace_days')
                                            ->label('New Connection Grace Days')
                                            ->numeric()
                                            ->default(fn (Zone $record) => $record->reseller_settings['new_conn_grace_days'] ?? 0),
                                        Forms\Components\TextInput::make('default_grace_days')
                                            ->label('Default Grace Days')
                                            ->numeric()
                                            ->default(fn (Zone $record) => $record->reseller_settings['default_grace_days'] ?? 0),
                                        Forms\Components\TextInput::make('default_grace_hour')
                                            ->label('Default Grace Hour (0-23)')
                                            ->numeric()
                                            ->default(fn (Zone $record) => $record->reseller_settings['default_grace_hour'] ?? 12),
                                        Forms\Components\TextInput::make('manual_grace_days')
                                            ->label('Manual Grace Days')
                                            ->numeric()
                                            ->default(fn (Zone $record) => $record->reseller_settings['manual_grace_days'] ?? 2),
                                        Forms\Components\TextInput::make('max_inactive_days')
                                            ->label('Max Inactive Days')
                                            ->numeric()
                                            ->default(fn (Zone $record) => $record->reseller_settings['max_inactive_days'] ?? null),
                                    ])->columns(2),

                                Forms\Components\Tabs\Tab::make('SMS & Packages')
                                    ->schema([
                                        Forms\Components\Select::make('own_bkash_sms_sync')
                                            ->label('Own bKash SMS Sync')
                                            ->options(['NO' => 'NO', 'YES' => 'YES'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['own_bkash_sms_sync'] ?? 'NO'),
                                        Forms\Components\Select::make('sms_sync_mode')
                                            ->label('SMS Sync Mode')
                                            ->options(['CASH' => 'Cash Rcv Auto', 'RECHARGE' => 'Cash Rcv+Recharge Auto'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['sms_sync_mode'] ?? 'CASH'),
                                        Forms\Components\Select::make('company_sms')
                                            ->label('Company SMS')
                                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['company_sms'] ?? 'YES'),
                                        Forms\Components\Select::make('package_downgrade')
                                            ->label('Allow Package Downgrade')
                                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['package_downgrade'] ?? 'YES'),
                                        Forms\Components\TextInput::make('max_package_change')
                                            ->label('Max Package Changes Permitted')
                                            ->numeric()
                                            ->default(fn (Zone $record) => $record->reseller_settings['max_package_change'] ?? null),
                                        Forms\Components\Select::make('show_home_invoice')
                                            ->label('Show Home Invoice')
                                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['show_home_invoice'] ?? 'YES'),
                                        Forms\Components\Select::make('download_customer')
                                            ->label('Download Customer')
                                            ->options(['YES' => 'YES', 'NO' => 'NO'])
                                            ->default(fn (Zone $record) => $record->reseller_settings['download_customer'] ?? 'YES'),
                                    ])->columns(2),
                            ]),
                    ])
                    ->action(function (Zone $record, array $data) {
                        $current = $record->reseller_settings ?? [];
                        $updated = array_merge($current, $data);
                        $record->update(['reseller_settings' => $updated]);

                        Notification::make()
                            ->title('Settings Saved')
                            ->body("Reseller settings for {$record->name} successfully updated.")
                            ->success()
                            ->send();
                    }),

                // 3. Location GPS Map Pin (maXim gpsInfo)
                Tables\Actions\Action::make('gpsInfo')
                    ->authorize(fn (): bool => static::canManageSettings())
                    ->label('Location')
                    ->icon('heroicon-o-map-pin')
                    ->color('info')
                    ->iconButton()
                    ->tooltip('GPS Coordinates & Map')
                    ->form([
                        Forms\Components\TextInput::make('gps_coordinates')
                            ->label('GPS Coordinates (Latitude, Longitude)')
                            ->placeholder('e.g. 24.9752, 89.0215')
                            ->default(fn (Zone $record) => $record->gps_coordinates),
                        Forms\Components\TextInput::make('address')
                            ->label('Detailed Site Address')
                            ->default(fn (Zone $record) => $record->address),
                    ])
                    ->action(function (Zone $record, array $data) {
                        $record->update([
                            'gps_coordinates' => $data['gps_coordinates'],
                            'address' => $data['address'],
                        ]);
                        Notification::make()->title('Location Updated')->success()->send();
                    }),

                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()->label('Zone Details / Profile'),

                    // Account Manager Assignment (maXim managerModal)
                    Tables\Actions\Action::make('addAccountManager')
                        ->authorize(fn (): bool => static::canManageSettings())
                        ->label('Account Manager')
                        ->icon('heroicon-o-user-plus')
                        ->color('info')
                        ->form([
                            Forms\Components\Select::make('account_manager_id')
                                ->label('Select Account Manager')
                                ->options(User::whereIn('role', ['Operations', 'HR & Admin', 'ACCOUNTS', 'SALES'])->pluck('name', 'id'))
                                ->default(fn (Zone $record) => $record->account_manager_id)
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (Zone $record, array $data) {
                            $user = User::find($data['account_manager_id']);
                            $record->update([
                                'account_manager_id' => $user?->id,
                                'account_manager_name' => $user?->name,
                            ]);
                            Notification::make()
                                ->title('Account Manager Assigned')
                                ->body("{$user?->name} assigned to {$record->name}.")
                                ->success()
                                ->send();
                        }),

                    // Lock / Unlock toggle with comments (maXim lockModal)
                    Tables\Actions\Action::make('toggleLockStatus')
                        ->authorize(fn (): bool => static::canManageSettings())
                        ->label(fn (Zone $record) => $record->status === 'active' ? 'Lock / Make Inactive' : 'Unlock / Make Active')
                        ->icon(fn (Zone $record) => $record->status === 'active' ? 'heroicon-o-lock-closed' : 'heroicon-o-lock-open')
                        ->color(fn (Zone $record) => $record->status === 'active' ? 'danger' : 'success')
                        ->form([
                            Forms\Components\Textarea::make('custcomment')
                                ->label('Add comments for Lock/Unlock')
                                ->placeholder('Reason for changing status...')
                                ->required(),
                        ])
                        ->action(function (Zone $record, array $data) {
                            $newStatus = $record->status === 'active' ? 'inactive' : 'active';
                            $record->update([
                                'status' => $newStatus,
                                'lock_reason' => $data['custcomment'],
                            ]);

                            Notification::make()
                                ->title("Zone {$newStatus}")
                                ->body("Status updated for {$record->name}. Reason: {$data['custcomment']}")
                                ->send();
                        }),

                    // Add Payment / Deposit Modal (maXim reselleraddpayment)
                    Tables\Actions\Action::make('addPayment')
                        ->authorize(fn (): bool => ZonePaymentResource::canCreate())
                        ->label('Add Payment')
                        ->icon('heroicon-o-banknotes')
                        ->color('success')
                        ->form([
                            Forms\Components\TextInput::make('amount')
                                ->label('Payment Amount (৳)')
                                ->numeric()
                                ->prefix('৳')
                                ->required(),
                            Forms\Components\DateTimePicker::make('payment_date')
                                ->label('Payment Date')
                                ->default(now())
                                ->required(),
                            Forms\Components\Select::make('payment_method')
                                ->label('Payment Type')
                                ->options(ZonePayment::METHODS)
                                ->default('cash')
                                ->required()
                                ->live(),
                            Forms\Components\TextInput::make('bank_name')
                                ->label('Bank Name / Account')
                                ->placeholder('e.g. Dutch Bangla Bank'),
                            ZonePaymentResource::receivingAccountField(),
                            Forms\Components\TextInput::make('receipt_number')
                                ->label('Money Receipt # / Trx ID'),
                            Forms\Components\TextInput::make('received_by')
                                ->label('Received By')
                                ->default(fn () => Auth::user()?->name ?? 'Admin'),
                            Forms\Components\Fieldset::make('Cheque Details')
                                ->schema([
                                    Forms\Components\TextInput::make('cheque_number')->label('Cheque No'),
                                    Forms\Components\TextInput::make('cheque_bank')->label('Bank Name'),
                                    Forms\Components\DatePicker::make('cheque_date')->label('Cheque Date'),
                                    Forms\Components\Select::make('cheque_type')->options(['AC Payee' => 'AC Payee', 'Cash' => 'Cash'])->default('AC Payee'),
                                ])
                                ->visible(fn (Forms\Get $get) => $get('payment_method') === 'cheque')
                                ->columns(2),
                            Forms\Components\Textarea::make('remarks')
                                ->label('Remarks / Notes')
                                ->columnSpanFull(),
                        ])
                        ->action(function (Zone $record, array $data) {
                            $record->addPayment($data, Auth::user()?->name ?? 'Admin');

                            Notification::make()
                                ->title('Payment Credited')
                                ->body('৳'.number_format($data['amount'], 2)." credited to {$record->name}.")
                                ->success()
                                ->send();
                        }),

                    // Change OD (ADD OD) (maXim addOD)
                    Tables\Actions\Action::make('adjustOd')
                        ->authorize(fn (): bool => static::canManageSettings())
                        ->label('Change OD (ADD OD)')
                        ->icon('heroicon-o-credit-card')
                        ->color('warning')
                        ->form([
                            Forms\Components\TextInput::make('old_od')
                                ->label('OLD OD (৳)')
                                ->disabled()
                                ->default(fn (Zone $record): float => (float) $record->overdraft_limit),
                            Forms\Components\TextInput::make('old_balance')
                                ->label('OLD Balance (৳)')
                                ->disabled()
                                ->default(fn (Zone $record): float => (float) $record->balance),
                            Forms\Components\TextInput::make('overdraft_limit')
                                ->label('* New OD (৳)')
                                ->numeric()
                                ->prefix('৳')
                                ->default(fn (Zone $record): float => (float) $record->overdraft_limit)
                                ->required(),
                            Forms\Components\TextInput::make('od_after_withdraw')
                                ->label('OD After Withdraw (৳)')
                                ->numeric()
                                ->prefix('৳')
                                ->default(fn (Zone $record): float => (float) $record->od_after_withdraw),
                            Forms\Components\DatePicker::make('withdraw_date')
                                ->label('Withdraw Date')
                                ->default(fn (Zone $record): ?string => $record->withdraw_date?->toDateString()),
                            Forms\Components\Textarea::make('od_reason')
                                ->label('Remarks / Reason (Max 160 characters)')
                                ->maxLength(160)
                                ->placeholder('Remarks must be within 160 characters')
                                ->columnSpanFull(),
                        ])
                        ->action(function (Zone $record, array $data) {
                            $record->adjustOverdraft(
                                (float) $data['overdraft_limit'],
                                $data['od_reason'] ?? null,
                                Auth::user()?->name ?? 'Admin',
                                $data['withdraw_date'] ?? null,
                                isset($data['od_after_withdraw']) ? (float) $data['od_after_withdraw'] : null,
                                clearWithdrawDate: array_key_exists('withdraw_date', $data) && blank($data['withdraw_date']),
                            );

                            Notification::make()
                                ->title('OD Limit Updated')
                                ->body("{$record->name} OD limit set to ৳".number_format($data['overdraft_limit'], 2))
                                ->success()
                                ->send();
                        }),

                    // View Password Modal (maXim vresellerpass)
                    Tables\Actions\Action::make('viewPassword')
                        ->authorize(fn (): bool => Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('view_passwords'))
                        ->label('View Password')
                        ->icon('heroicon-o-eye')
                        ->color('gray')
                        ->modalHeading(fn (Zone $record) => "View SDT/Zone Password: {$record->name}")
                        ->modalDescription(function (Zone $record) {
                            $user = Auth::user()?->name ?? 'Admin';

                            return "Name: {$record->name}\nLogin ID: ".($record->login_username ?? 'N/A')."\nPassword: ".($record->plain_password_hint ?? 'Hashed')."\nNOTE: Password view by {$user} has been recorded for Audit!";
                        }),

                    // Change Password (maXim resellercpass)
                    Tables\Actions\Action::make('changePassword')
                        ->authorize(fn (): bool => Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('reset_zone_password'))
                        ->label('Change Password')
                        ->icon('heroicon-o-key')
                        ->color('gray')
                        ->form([
                            Forms\Components\TextInput::make('new_password')
                                ->label('New Password')
                                ->password()
                                ->revealable()
                                ->required()
                                ->minLength(4),
                        ])
                        ->action(function (Zone $record, array $data) {
                            $record->update([
                                'password' => Hash::make($data['new_password']),
                                'plain_password_hint' => $data['new_password'],
                            ]);

                            Notification::make()
                                ->title('Password Changed')
                                ->body("Password for {$record->login_username} successfully updated.")
                                ->success()
                                ->send();
                        }),

                    // Menu Permissions (maXim permission_link)
                    Tables\Actions\Action::make('menuPermissions')
                        ->authorize(fn (): bool => static::canManageSettings())
                        ->label('Menu Links')
                        ->icon('heroicon-o-bars-3')
                        ->color('primary')
                        ->form([
                            Forms\Components\CheckboxList::make('menu_permissions')
                                ->label('Allowed Menu Links')
                                ->options(User::MENU_PERMISSIONS)
                                ->default(fn (Zone $record): array => $record->menu_permissions ?? [])
                                ->columns(2),
                        ])
                        ->action(function (Zone $record, array $data) {
                            $record->update(['menu_permissions' => $data['menu_permissions'] ?? []]);
                            Notification::make()->title('Menu Links Updated')->success()->send();
                        }),

                    // Action Permissions (maXim ac_permission_link)
                    Tables\Actions\Action::make('actionPermissions')
                        ->authorize(fn (): bool => static::canManageSettings())
                        ->label('Action Permissions')
                        ->icon('heroicon-o-shield-check')
                        ->color('warning')
                        ->form([
                            Forms\Components\CheckboxList::make('action_permissions')
                                ->label('Operational Action Rights (All Permissions)')
                                ->options(User::ACTION_PERMISSIONS)
                                ->default(fn (Zone $record): array => $record->action_permissions ?? ($record->permissions ?? []))
                                ->columns(2),
                        ])
                        ->action(function (Zone $record, array $data) {
                            $validKeys = array_keys(User::ACTION_PERMISSIONS);
                            $perms = array_values(array_intersect($data['action_permissions'] ?? [], $validKeys));
                            $record->update([
                                'action_permissions' => $perms,
                                'permissions' => $perms,
                            ]);
                            if ($record->pop) {
                                $record->pop->update(['permissions' => $perms]);
                            }
                            if (! empty($record->login_username)) {
                                User::where('username', $record->login_username)->update([
                                    'action_permissions' => $perms,
                                ]);
                            }
                            Notification::make()->title('Action Permissions Updated')->success()->send();
                        }),

                    // Allowed Accounts Head
                    Tables\Actions\Action::make('accountHeads')
                        ->authorize(fn (): bool => static::canManageSettings())
                        ->label('Accounts Head')
                        ->icon('heroicon-o-book-open')
                        ->color('success')
                        ->form([
                            Forms\Components\CheckboxList::make('account_heads')
                                ->label('Allowed Collection Heads')
                                ->options(User::ACCOUNT_HEADS)
                                ->default(fn (Zone $record): array => $record->account_heads ?? [])
                                ->columns(2),
                        ])
                        ->action(function (Zone $record, array $data) {
                            $record->update(['account_heads' => $data['account_heads'] ?? []]);
                            Notification::make()->title('Account Heads Updated')->success()->send();
                        }),

                    // Copy Permissions / Settings From (maXim copyFromModal)
                    Tables\Actions\Action::make('copyPermissions')
                        ->authorize(fn (): bool => static::canManageSettings())
                        ->label('Copy Settings From')
                        ->icon('heroicon-o-document-duplicate')
                        ->color('gray')
                        ->form([
                            Forms\Components\Select::make('source_zone_id')
                                ->label('Select Reseller to Copy From')
                                ->options(fn (Zone $record) => Zone::where('id', '!=', $record->id)->pluck('name', 'id'))
                                ->required(),
                        ])
                        ->action(function (Zone $record, array $data) {
                            $source = Zone::find($data['source_zone_id']);
                            if ($source) {
                                $record->update([
                                    'menu_permissions' => $source->menu_permissions,
                                    'action_permissions' => $source->action_permissions,
                                    'account_heads' => $source->account_heads,
                                    'permissions' => $source->permissions,
                                    'reseller_settings' => $source->reseller_settings,
                                    'billing_cycle_change_allowed' => $source->billing_cycle_change_allowed,
                                ]);
                                if ($record->pop && $source->permissions) {
                                    $record->pop->update(['permissions' => $source->permissions]);
                                }
                                Notification::make()->title("Settings & permissions copied from {$source->name}")->success()->send();
                            }
                        }),

                    // Billing Cycle Settings (maXim resellerbillcyc)
                    Tables\Actions\Action::make('billingCycle')
                        ->authorize(fn (): bool => Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('allow_zone_billing_cycle'))
                        ->label('Billing Cycle')
                        ->icon('heroicon-o-calendar')
                        ->color('gray')
                        ->form([
                            Forms\Components\DatePicker::make('billing_date')
                                ->label('Zone Regular Billing Date')
                                ->default(fn (Zone $record) => $record->billing_date),
                            Forms\Components\Toggle::make('billing_cycle_change_allowed')
                                ->label('Allow Billing Cycle Changes')
                                ->default(fn (Zone $record) => $record->billing_cycle_change_allowed),
                        ])
                        ->action(function (Zone $record, array $data) {
                            $record->update([
                                'billing_date' => $data['billing_date'],
                                'billing_cycle_change_allowed' => (bool) $data['billing_cycle_change_allowed'],
                            ]);

                            Notification::make()->title('Billing Cycle Updated')->success()->send();
                        }),

                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->recordAction(Tables\Actions\ViewAction::class)
            ->recordUrl(fn (Zone $record): string => Pages\ViewZone::getUrl(['record' => $record]))
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ZoneResource\RelationManagers\PaymentsRelationManager::class,
            ZoneResource\RelationManagers\OverdraftHistoriesRelationManager::class,
            ZoneResource\RelationManagers\PackageRatesRelationManager::class,
            ZoneResource\RelationManagers\SubscribersRelationManager::class,
            ZoneResource\RelationManagers\DistributionBoxesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListZones::route('/'),
            'create' => Pages\CreateZone::route('/create'),
            'view' => Pages\ViewZone::route('/{record}'),
            'edit' => Pages\EditZone::route('/{record}/edit'),
        ];
    }
}
