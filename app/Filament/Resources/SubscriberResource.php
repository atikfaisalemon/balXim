<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubscriberResource\Pages;
use App\Filament\Resources\SubscriberResource\RelationManagers;
use App\Filament\Resources\SubscriberResource\Widgets\MaximCustomerListWidget;
use App\Models\Package;
use App\Models\Pop;
use App\Models\SmsLog;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use App\Services\MikrotikService;
use App\Services\OltService;
use App\Services\SmsService;
use App\Support\BangladeshGeoData;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriberResource extends Resource
{
    protected static ?string $model = Subscriber::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'List Customers';

    protected static ?int $navigationSort = 1;

    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make('Add Customer')
                ->group('HOME / SOHO')
                ->icon('heroicon-o-user-plus')
                ->url(static::getUrl('create'))
                ->visible(fn (): bool => static::canCreate())
                ->sort(1),
            NavigationItem::make('List Customers')
                ->group('HOME / SOHO')
                ->icon('heroicon-o-users')
                ->url(static::getUrl('index'))
                ->visible(fn (): bool => static::canViewAny())
                ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.subscribers.*', 'filament.zone.resources.subscribers.*')
                    && ! request()->boolean('newCustomers'))
                ->sort(3),
            NavigationItem::make('New Customer List')
                ->group('HOME / SOHO')
                ->icon('heroicon-o-user-plus')
                ->url(static::getUrl('index', ['newCustomers' => 1]))
                ->visible(fn (): bool => static::canViewAny())
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.subscribers.index', 'filament.zone.resources.subscribers.index')
                    && request()->boolean('newCustomers'))
                ->sort(15),
            NavigationItem::make('Search Customer')
                ->group('HOME / SOHO')
                ->icon('heroicon-o-magnifying-glass')
                ->url(static::getUrl('index', ['searchCustomers' => 1]))
                ->visible(fn (): bool => Auth::user()?->hasZoneMenuLinkPermission('search_customer') ?? false)
                ->sort(10),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->isMainPop() || $user->managedZone) {
            return true;
        }

        return $user->hasZoneMenuLinkPermission('list_customers',
            $user->hasActionPermission('add_subscriber')
            || $user->hasActionPermission('edit_subscriber')
            || $user->hasActionPermission('renew_subscriber')
            || $user->hasActionPermission('check_laser'),
        );
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return $user->hasActionPermission('add_subscriber') && $user->hasZoneMenuLinkPermission('add_customer', default: true);
    }

    public static function canView(Model $record): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    public static function canEdit(Model $record): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return $user->hasActionPermission('edit_subscriber') && static::canView($record);
    }

    public static function canDelete(Model $record): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return $user->hasActionPermission('delete_subscriber') && static::canView($record);
    }

    public static function canChangeBillingCycle(): bool
    {
        $user = Auth::user();

        return $user && $user->hasActionPermission('change_billing_cycle')
            && ($user->isMainPop() || $user->operatorZone()?->allowsBillingCycleChanges());
    }

    public static function paymentCollector(?int $collectorId): ?User
    {
        $operator = Auth::user();
        if ($collectorId === null) {
            return $operator;
        }

        abort_unless($operator?->isMainPop(), 404);

        return User::mainPanel()->where(fn (Builder $users) => $users->where('status', 'active')->orWhereNull('status'))
            ->when(! $operator->canManageMainBankMappings(), fn (Builder $users) => $users->whereKey($operator->id))
            ->findOrFail($collectorId);
    }

    /** @return array<int, string> */
    public static function billingCycleDayOptions(): array
    {
        $user = Auth::user();
        $days = $user && ! $user->isMainPop() ? ($user->operatorZone()?->allowedBillingCycleDays() ?? range(1, 31)) : range(1, 31);

        return array_combine($days, array_map(fn (int $day): string => "Day {$day}", $days));
    }

    /** @return array<int, string> */
    public static function customerOwnerOptions(): array
    {
        return Auth::user()?->canAccessAllCustomerOwners() ? Zone::orderByRaw('LOWER(name)')->orderBy('id')->pluck('name', 'id')->all() : [];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        return $user ? $query->visibleTo($user) : $query->whereRaw('1 = 0');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Customer Identity & BTRC Registration')
                    ->description('Personal profile and statutory telecom compliance')
                    ->schema([
                        Forms\Components\TextInput::make('customer_id')
                            ->label('Customer ID / Account No')
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->placeholder('e.g. 1014')
                            ->helperText('Unique numeric customer account number matching ISP billing code'),
                        Forms\Components\TextInput::make('name')
                            ->label('Customer Full Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Mobile Phone Number (Mobile 1)')
                            ->tel()
                            ->required()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('mobile2')
                            ->label('Mobile 2')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\Select::make('gender')
                            ->label('Gender')
                            ->options([
                                '1' => 'পুরুষ / Male',
                                '2' => 'মহিলা / Female',
                            ])
                            ->default('1'),
                        Forms\Components\TextInput::make('email')
                            ->label('Email Address')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nid_number')
                            ->label('National ID (NID)')
                            ->maxLength(50)
                            ->placeholder('e.g. 19902692512345678'),
                        Forms\Components\TextInput::make('father_name')
                            ->label("Father's Name")
                            ->maxLength(255),
                        Forms\Components\TextInput::make('mother_name')
                            ->label("Mother's Name")
                            ->maxLength(255),
                        Forms\Components\TextInput::make('occupation')
                            ->label('Occupation')
                            ->maxLength(100)
                            ->placeholder('e.g. Business, Engineer, Teacher'),
                        Forms\Components\DatePicker::make('date_of_birth')
                            ->label('Date of Birth'),
                    ])->columns(3),

                Forms\Components\Section::make('Installation Location & Network Hierarchy')
                    ->description('Physical deployment location and network distribution assignment')
                    ->schema([
                        Forms\Components\TextInput::make('house_no')
                            ->label('House / Holding No')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('road_no')
                            ->label('Road / Street / Lane')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('flat_level')
                            ->label('Flat / Floor / Level')
                            ->maxLength(100),
                        Forms\Components\Select::make('district')
                            ->label('District')
                            ->options(BangladeshGeoData::getDistricts())
                            ->default('Dhaka')
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('thana', null)),

                        Forms\Components\Select::make('thana')
                            ->label('Thana / Police Station')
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
                        Forms\Components\Select::make('pop_id')
                            ->label('Point of Presence (POP)')
                            ->relationship('pop', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->default(function () {
                                $user = Auth::user();
                                if ($user && $user->isMainPop()) {
                                    return $user->pop_id ?? Pop::where('is_main', true)->value('id');
                                }

                                return $user?->pop_id;
                            })
                            ->disabled(fn () => ! (Auth::user()?->isMainPop() ?? true))
                            ->dehydrated()
                            ->afterStateUpdated(function (Forms\Set $set, ?int $state) {
                                if ($state) {
                                    $pop = Pop::find($state);
                                    if ($pop?->zone_id) {
                                        $set('zone_id', $pop->zone_id);
                                    }
                                }
                            })
                            ->helperText('Main POP can reassign or transfer POP.'),
                        Forms\Components\Select::make('zone_id')
                            ->label('Zone / SDT')
                            ->relationship('zone', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->default(function () {
                                $user = Auth::user();
                                if ($user && ! $user->isMainPop()) {
                                    return Zone::where('login_username', $user->username)->value('id')
                                        ?? Zone::where('pop_id', $user->pop_id)->value('id');
                                }

                                return null;
                            })
                            ->disabled(fn () => ! (Auth::user()?->isMainPop() ?? true))
                            ->dehydrated()
                            ->afterStateUpdated(function (Forms\Set $set, ?int $state) {
                                if ($state) {
                                    $zone = Zone::find($state);
                                    $popId = $zone?->pop_id ?? Pop::where('zone_id', $state)->value('id');
                                    if ($popId) {
                                        $set('pop_id', $popId);
                                    }
                                }
                            })
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Zone Name')->required(),
                                Forms\Components\TextInput::make('sdt_id')->label('SDT ID'),
                                Forms\Components\TextInput::make('phone')->label('Phone'),
                            ]),
                        Forms\Components\Select::make('box_id')
                            ->label('Distribution Box / Splitter')
                            ->relationship(
                                name: 'box',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query, Forms\Get $get) => $get('zone_id')
                                    ? $query->where('zone_id', $get('zone_id'))
                                    : $query
                            )
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Box / Splitter Name')->required(),
                                Forms\Components\TextInput::make('capacity_ports')->label('Port Capacity')->numeric()->default(8),
                            ]),
                        Forms\Components\Select::make('area_id')
                            ->label('Coverage Area')
                            ->relationship('area', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('town')
                            ->label('Town')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('postcode')
                            ->label('Postcode')
                            ->maxLength(20),
                        Forms\Components\TextInput::make('internal_reference')
                            ->label('Internal Reference')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('other_service')
                            ->label('Other Service')
                            ->maxLength(50),
                        Forms\Components\TextInput::make('facebook_id')
                            ->label('Facebook ID')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('otp_count')
                            ->label('OTP Count')
                            ->numeric()
                            ->default(0),
                        Forms\Components\Textarea::make('address')
                            ->label('Complete Address Details')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(3),

                Forms\Components\Section::make('PPPoE & MikroTik Router Credentials')
                    ->description('Authentication and speed profiling on the gateway router')
                    ->schema([
                        Forms\Components\TextInput::make('pppoe_username')
                            ->label('PPPoE Username')
                            ->prefixIcon('heroicon-o-user')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('pppoe_password')
                            ->label('PPPoE Password')
                            ->password()
                            ->revealable()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('connection_type')
                            ->label('Connection Mode')
                            ->options(Subscriber::CONNECTION_TYPES)
                            ->default('home_pppoe')
                            ->required(),
                        Forms\Components\Select::make('router_id')
                            ->label('Assigned MikroTik Router')
                            ->relationship('router', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('package_id')
                            ->label('Internet Package')
                            ->relationship('package', 'name', fn (Builder $query): Builder => $query->availableForZone(Auth::user()?->operatorZone()))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                if ($state) {
                                    $package = Package::find($state);
                                    if ($package && ! $get('expiry_date')) {
                                        $set('expiry_date', now()->addDays($package->validity_days)->format('Y-m-d H:i:s'));
                                    }
                                }
                            }),
                        Forms\Components\TextInput::make('static_ip')
                            ->label('Static IPv4 Address')
                            ->placeholder('e.g. 103.145.12.34'),
                        Forms\Components\TextInput::make('mac_address')
                            ->label('Bound MAC Address')
                            ->placeholder('e.g. 48:8F:5A:11:22:33'),
                    ])->columns(3),

                Forms\Components\Section::make('Subscription, Financial & Lifecycle Settings')
                    ->description('Billing cycle, balance ledger, validity, and operational lock flags')
                    ->schema([
                        Forms\Components\DateTimePicker::make('expiry_date')
                            ->label('Expiry Date & Time')
                            ->required()
                            ->default(fn () => now()->copy()->day(1)->startOfDay()),
                        Forms\Components\TextInput::make('balance')
                            ->label('Current Balance (৳)')
                            ->numeric()
                            ->default(0.00)
                            ->helperText('Negative is Due (e.g. -500.00), Positive is Advance'),
                        Forms\Components\TextInput::make('monthly_discount')
                            ->label('Monthly Discount (৳)')
                            ->numeric()
                            ->default(0.00)
                            ->helperText('Discount subtracted monthly from package price'),
                        Forms\Components\Select::make('billing_cycle')
                            ->label('Billing Cycle')
                            ->options([
                                'monthly_rolling' => '30 Days Rolling Cycle',
                                'monthly_calendar' => 'Calendar Month (1st - 30th)',
                            ])
                            ->default('monthly_rolling')
                            ->disabled(fn (?Subscriber $record): bool => $record !== null && ! static::canChangeBillingCycle())
                            ->dehydrated(fn (?Subscriber $record): bool => $record === null || static::canChangeBillingCycle())
                            ->required(),
                        Forms\Components\Select::make('billing_cycle_day')
                            ->label('Billing Day')
                            ->options(fn (): array => static::billingCycleDayOptions())
                            ->in(fn (): array => array_keys(static::billingCycleDayOptions()))
                            ->default(fn (): ?int => array_key_first(static::billingCycleDayOptions()))
                            ->disabled(fn (?Subscriber $record): bool => $record !== null && ! static::canChangeBillingCycle())
                            ->dehydrated(fn (?Subscriber $record): bool => $record === null || static::canChangeBillingCycle())
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                if ($state) {
                                    $cycleDay = (int) $state;
                                    $base = $get('expiry_date') ? Carbon::parse($get('expiry_date')) : now();
                                    $daysInMonth = (int) $base->format('t');
                                    $set('expiry_date', $base->copy()->day(min($cycleDay, $daysInMonth))->format('Y-m-d H:i:s'));
                                }
                            })
                            ->helperText('Day of month for recurring billing sweep'),
                        Forms\Components\Select::make('status')
                            ->label('Account Status')
                            ->options([
                                'active' => 'Active',
                                'expired' => 'Expired',
                                'disabled' => 'Disabled',
                            ])
                            ->disabled(fn (?Subscriber $record): bool => $record?->is_corporate && ! Auth::user()->hasActionPermission('corp_status_change'))
                            ->default('active')
                            ->required(),
                        Forms\Components\Toggle::make('is_locked')
                            ->label('Lock PPPoE Access')
                            ->helperText('Prevents authentication on MikroTik and immediately kicks active session'),
                        Forms\Components\Toggle::make('is_vip')
                            ->label('VIP Priority Customer')
                            ->helperText('Designates customer as VIP priority status'),
                        Forms\Components\Toggle::make('is_free')
                            ->label('Complimentary / Free Connection')
                            ->helperText('Exempt from automated monthly invoicing'),
                        Forms\Components\Textarea::make('comment')
                            ->label('NOC / Fiber Notes')
                            ->placeholder('e.g. Splitter #2, Port 4, Core Color: Blue')
                            ->columnSpanFull(),
                    ])->columns(4),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer_id')
                    ->label('Cust ID')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray')
                    ->placeholder('N/A'),
                Tables\Columns\IconColumn::make('is_online')
                    ->label('')
                    ->tooltip(fn (Subscriber $record): string => $record->is_online ? 'MikroTik: Online' : 'MikroTik: Offline')
                    ->boolean()
                    ->trueIcon('heroicon-s-light-bulb')
                    ->falseIcon('heroicon-o-light-bulb')
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->state(fn (Subscriber $record): bool => (bool) $record->is_online),
                Tables\Columns\IconColumn::make('is_locked')
                    ->label('')
                    ->tooltip(fn (Subscriber $record): string => $record->is_locked ? 'Locked' : 'Unlocked')
                    ->boolean()
                    ->trueIcon('heroicon-s-lock-closed')
                    ->falseIcon('heroicon-o-lock-open')
                    ->trueColor('danger')
                    ->falseColor('success'),
                Tables\Columns\TextColumn::make('pppoe_username')
                    ->label('Username')
                    ->searchable()
                    ->weight('bold')
                    ->copyable()
                    ->icon('heroicon-o-identification')
                    ->description(fn (Subscriber $record): ?string => $record->is_vip ? '⭐ VIP' : ($record->is_free ? '🎁 FREE' : null)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (Subscriber $record): string => $record->phone.($record->nid_number ? " | NID: {$record->nid_number}" : '')),
                Tables\Columns\TextColumn::make('connection_type')
                    ->label('Mode')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => Subscriber::CONNECTION_TYPES[$state] ?? ($state ?? 'Home (PPPoE)')),
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->badge()
                    ->color('primary')
                    ->description(fn (Subscriber $record): string => '৳'.number_format($record->package?->price ?? 0, 2)),
                Tables\Columns\TextColumn::make('net_monthly_bill')
                    ->label('Net Bill')
                    ->money('BDT'),
                Tables\Columns\TextColumn::make('balance')
                    ->label('Balance / Due')
                    ->money('BDT')
                    ->sortable()
                    ->color(fn (Subscriber $record): string => (float) $record->balance < 0 ? 'danger' : ((float) $record->balance > 0 ? 'success' : 'gray'))
                    ->description(fn (Subscriber $record): string => (float) $record->balance < 0
                        ? 'Due: ৳'.number_format(abs((float) $record->balance), 2)
                        : ((float) $record->balance > 0 ? 'Adv: ৳'.number_format((float) $record->balance, 2) : 'Settled'))
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('BDT')->label('Total Balance')),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label('Expiry & Grace')
                    ->dateTime('d M Y, h:i A')
                    ->sortable()
                    ->formatStateUsing(fn (Subscriber $record): string => $record->is_free ? 'Never (Free)' : ($record->expiry_date ? $record->expiry_date->format('d M Y, h:i A') : 'N/A'))
                    ->description(function (Subscriber $record): string {
                        if ($record->is_free) {
                            return 'Complimentary';
                        }
                        $isExpired = $record->isExpired() || ($record->expiry_date && $record->expiry_date->isPast()) || $record->status === 'expired';
                        if ($isExpired || $record->hasActiveGracePeriod()) {
                            $graceDate = $record->grace_until ?? ($record->expiry_date ? $record->expiry_date->copy()->addDays($record->grace_period_days ?: 2) : now()->addDays(2));

                            return 'Grace: '.$graceDate->format('d/M/y 12:00');
                        }

                        return $record->expiry_date?->diffForHumans() ?? '';
                    })
                    ->color(function (Subscriber $record): string {
                        if ($record->is_free) {
                            return 'success';
                        }
                        if ($record->isExpired()) {
                            return 'danger';
                        }
                        if ($record->hasActiveGracePeriod()) {
                            return 'warning';
                        }
                        if ($record->expiry_date && $record->expiry_date->diffInDays(now()) <= 3) {
                            return 'warning';
                        }

                        return 'success';
                    }),
                Tables\Columns\TextColumn::make('billing_cycle_day')
                    ->label('Bill Day')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn ($state): string => "Day {$state}")
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (Subscriber $record): string => $record->is_locked ? 'danger' : ($record->is_free ? 'success' : ($record->is_vip ? 'warning' : match ($record->status) {
                        'active' => 'success',
                        'expired' => 'warning',
                        'disabled' => 'danger',
                        default => 'gray',
                    })))
                    ->formatStateUsing(fn (Subscriber $record): string => $record->is_locked ? 'LOCKED' : ($record->is_free ? 'FREE' : ($record->is_vip ? 'VIP ('.strtoupper($record->status).')' : strtoupper($record->status)))),
                Tables\Columns\TextColumn::make('pop.name')
                    ->label('POP')
                    ->badge()
                    ->color('warning')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Main Core'),
                Tables\Columns\TextColumn::make('zone.name')
                    ->label('Zone / SDT')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable()
                    ->placeholder('No Zone'),
                Tables\Columns\TextColumn::make('box.name')
                    ->label('Box / Splitter')
                    ->badge()
                    ->color('gray')
                    ->placeholder('No Box')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Mobile')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->date('Y-m-d')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('last_logout')
                    ->label('Last Logout')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable()
                    ->placeholder('Never')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('area.name')
                    ->label('Area')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('static_ip')
                    ->label('IP')
                    ->searchable()
                    ->placeholder('Dynamic')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('monthly_discount')
                    ->label('Discount')
                    ->money('BDT')
                    ->alignRight()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('used_months')
                    ->label('Used Months')
                    ->alignRight()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('district')
                    ->label('District')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('thana')
                    ->label('Thana')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('nid_number')
                    ->label('NID')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('date_of_birth')
                    ->label('DoB')
                    ->date('Y-m-d')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('flat_level')
                    ->label('Flat/Level')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('house_no')
                    ->label('House')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('road_no')
                    ->label('Road')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('address')
                    ->label('Address')
                    ->limit(25)
                    ->tooltip(fn (Subscriber $record): ?string => $record->address)
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('comment')
                    ->label('Remarks')
                    ->limit(25)
                    ->tooltip(fn (Subscriber $record): ?string => $record->comment)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('is_online')
                    ->label('MikroTik Status')
                    ->options([
                        '1' => 'Online',
                        '0' => 'Offline',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        '1' => $query->where('is_online', true),
                        '0' => $query->where('is_online', false),
                        default => $query,
                    }),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'expired' => 'Expired',
                        'disabled' => 'Disabled',
                    ]),
                Tables\Filters\SelectFilter::make('customer_class')
                    ->label('Customer Class')
                    ->options([
                        'vip' => 'VIP Customer',
                        'free' => 'Free / Complimentary',
                        'regular' => 'Regular Customer',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'vip' => $query->where('is_vip', true),
                        'free' => $query->where('is_free', true),
                        'regular' => $query->where('is_vip', false)->where('is_free', false),
                        default => $query,
                    }),
                Tables\Filters\SelectFilter::make('connection_type')
                    ->label('Connection Mode')
                    ->options(Subscriber::CONNECTION_TYPES),
                Tables\Filters\SelectFilter::make('is_locked')
                    ->label('Access Lock')
                    ->options([
                        '1' => 'Locked Accounts',
                        '0' => 'Unlocked Accounts',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        '1' => $query->where('is_locked', true),
                        '0' => $query->where('is_locked', false),
                        default => $query,
                    }),
                Tables\Filters\SelectFilter::make('balance_status')
                    ->label('Balance / Due')
                    ->options([
                        'due' => 'Has Due (Debt)',
                        'advance' => 'Has Advance',
                        'zero' => 'Settled (Zero)',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'due' => $query->where('balance', '<', 0),
                        'advance' => $query->where('balance', '>', 0),
                        'zero' => $query->where('balance', 0),
                        default => $query,
                    }),
                Tables\Filters\SelectFilter::make('billing_cycle_day')
                    ->label('Billing Day')
                    ->options(array_combine(range(1, 31), array_map(fn ($d) => "Day {$d}", range(1, 31)))),
                Tables\Filters\SelectFilter::make('router_id')
                    ->label('Router')
                    ->relationship('router', 'name'),
                Tables\Filters\SelectFilter::make('area_id')
                    ->label('Coverage Area')
                    ->relationship('area', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('pop_id')
                    ->label('Filter by POP')
                    ->relationship('pop', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn (): bool => Auth::user()?->isMainPop() ?? false),
                Tables\Filters\SelectFilter::make('zone_id')
                    ->label('Filter by Zone / SDT')
                    ->relationship('zone', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('package_id')
                    ->label('Package')
                    ->relationship('package', 'name'),
                Tables\Filters\Filter::make('expiring_soon')
                    ->label('Expiring in ≤ 3 Days')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'active')
                        ->where('expiry_date', '>=', now())
                        ->where('expiry_date', '<=', now()->addDays(3))),
                Tables\Filters\Filter::make('already_expired')
                    ->label('Expired')
                    ->query(fn (Builder $query): Builder => $query->where('expiry_date', '<', now())),
            ])
            ->actions([
                Tables\Actions\Action::make('checkLaserDirect')
                    ->icon('heroicon-o-signal')
                    ->tooltip('Check Optical Laser Diagnostics')
                    ->color(fn (Subscriber $record): string => $record->onu?->power_health['color'] ?? 'warning')
                    ->visible(fn (): bool => Auth::user()?->hasActionPermission('check_laser') ?? false)
                    ->action(function (Subscriber $record, OltService $oltService) {
                        $onu = $record->onu;
                        if (! $onu) {
                            Notification::make()
                                ->title('No ONU Assigned')
                                ->body("Customer {$record->name} does not have an ONU assigned yet.")
                                ->warning()
                                ->send();

                            return;
                        }

                        $result = $oltService->checkLaserPower($onu);
                        if ($result['success']) {
                            $health = $result['health'];
                            Notification::make()
                                ->title("{$onu->pon_port}:{$onu->onu_id} — {$result['rx_power']} dBm")
                                ->body("TX: {$result['tx_power']} dBm | {$health['label']}")
                                ->color($health['color'])
                                ->duration(8000)
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Laser Check Failed')
                                ->body($result['message'])
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\ActionGroup::make([
                    // 1. Recharge / Renew with Payment (irecharge)
                    Tables\Actions\Action::make('recharge')
                        ->label('Renew / Recharge')
                        ->icon('heroicon-o-arrow-path')
                        ->color('success')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('renew_subscriber') ?? false)
                        ->modalHeading(false)
                        ->modalWidth('md')
                        ->modalSubmitAction(false)
                        ->modalCancelAction(false)
                        ->modalContent(fn (Subscriber $record) => view('filament.resources.subscriber-resource.components.recharge-modal', [
                            'subscriber' => $record,
                        ]))
                        ->action(function (Tables\Actions\Action $action, Subscriber $record, array $data, MikrotikService $mikrotik, SmsService $smsService) {
                            abort_unless(Auth::user()?->hasActionPermission('renew_subscriber'), 403);

                            $months = max(1, (int) ($data['months'] ?? ceil(($data['days'] ?? 30) / 30)));
                            $paymentMethod = $data['payment_method'] ?? 'cash';
                            $isCredit = strtolower($paymentMethod) === 'credit';
                            $grandTotal = (float) ($data['grand_total'] ?? $data['paid_amount'] ?? $record->net_monthly_bill);
                            $rcvAmount = $isCredit ? 0.0 : (float) ($data['rcv_amount'] ?? $grandTotal);
                            $discount = (float) ($data['discount'] ?? 0);
                            $remarks = $data['remarks'] ?? null;
                            $receiptNo = $data['receipt_no'] ?? null;
                            $collectorId = isset($data['collector_id']) ? (int) $data['collector_id'] : null;
                            $collector = static::paymentCollector($collectorId);
                            $days = $months * ($record->package?->validity_days ?? 30);

                            try {
                                $payment = $record->recharge(
                                    days: $days,
                                    paidAmount: $rcvAmount,
                                    paymentMethod: $paymentMethod,
                                    discount: $discount,
                                    remarks: $remarks,
                                    receivedBy: $collector?->name ?? 'Admin',
                                    receiptNo: $receiptNo,
                                    collectorId: $collectorId,
                                    isCredit: $isCredit,
                                    months: $months
                                );
                            } catch (ValidationException $exception) {
                                Notification::make()->title($exception->getMessage())->danger()->send();
                                $action->halt();
                            }

                            if ($record->router && $record->package) {
                                try {
                                    $mikrotik->syncSecret(
                                        router: $record->router,
                                        username: $record->pppoe_username,
                                        password: $record->pppoe_password,
                                        profile: $record->package->mikrotik_profile,
                                        comment: "Exp: {$record->expiry_date?->format('Y-m-d')} | Renewed",
                                        disabled: false
                                    );
                                } catch (\Throwable $e) {
                                    // Router sync failover
                                }
                            }

                            try {
                                $smsService->sendPaymentReceipt($payment);
                            } catch (\Throwable $e) {
                                // SMS failover
                            }

                            $action->getLivewire()->dispatch('zone-balance-updated');
                            Notification::make()
                                ->title('Subscription Renewed Successfully!')
                                ->body("Extended until {$record->expiry_date?->format('d M Y, h:i A')}. ".($isCredit ? '[CREDIT/DUE]' : "Trx: {$payment->transaction_id}"))
                                ->success()
                                ->send();
                        }),

                    // 2. Receive Payment / Cash Collection (ureceive)
                    Tables\Actions\Action::make('receivePayment')
                        ->label('Receive Payment')
                        ->icon('heroicon-o-banknotes')
                        ->color('success')
                        ->visible(fn (): bool => Auth::user()?->canReceiveCustomerPayments() ?? false)
                        ->modalHeading(false)
                        ->modalWidth('md')
                        ->modalSubmitAction(false)
                        ->modalCancelAction(false)
                        ->modalContent(fn (Subscriber $record) => view('filament.resources.subscriber-resource.components.receive-payment-modal', [
                            'subscriber' => $record,
                        ])),

                    // 3. Change Package (ipackagechange)
                    Tables\Actions\Action::make('changePackage')
                        ->label('Change Package')
                        ->icon('heroicon-o-squares-plus')
                        ->color('info')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('change_package') ?? false)
                        ->modalHeading(fn (Subscriber $record): string => "Change Package: {$record->pppoe_username}")
                        ->modalDescription('Upgrade or downgrade bandwidth plan and sync profile to MikroTik router immediately.')
                        ->form([
                            Forms\Components\Select::make('package_id')
                                ->label('Select Internet Package')
                                ->options(fn () => Package::availableForZone(Auth::user()?->operatorZone())->pluck('name', 'id'))
                                ->default(fn (Subscriber $record): ?int => $record->package_id)
                                ->required(),
                        ])
                        ->action(function (Subscriber $record, array $data, MikrotikService $mikrotik) {
                            $newPackage = Package::findOrFail($data['package_id']);
                            $record->changePackage($newPackage, $mikrotik);

                            Notification::make()
                                ->title('Package Changed!')
                                ->body("{$record->pppoe_username} profile updated to {$newPackage->name} on router.")
                                ->success()
                                ->send();
                        }),

                    // 4. Change Billing Cycle (ibcyclechangelst)
                    Tables\Actions\Action::make('changeBillingCycle')
                        ->label('Billing Cycle & Day')
                        ->icon('heroicon-o-calendar')
                        ->color('gray')
                        ->visible(fn (): bool => static::canChangeBillingCycle())
                        ->modalHeading(fn (Subscriber $record): string => "Change Billing Cycle: {$record->name}")
                        ->form([
                            Forms\Components\Select::make('billing_cycle')
                                ->label('Billing Cycle Type')
                                ->options([
                                    'monthly_rolling' => 'Monthly Rolling (30 days from payment date)',
                                    'monthly_calendar' => 'Calendar Month (1st to end of month)',
                                ])
                                ->default(fn (Subscriber $record): string => $record->billing_cycle ?? 'monthly_rolling')
                                ->required(),
                            Forms\Components\Select::make('billing_cycle_day')
                                ->label('* New Bill Cycle')
                                ->options(fn (): array => static::billingCycleDayOptions())
                                ->in(fn (): array => array_keys(static::billingCycleDayOptions()))
                                ->default(fn (Subscriber $record): ?int => array_key_exists($record->billing_cycle_day, static::billingCycleDayOptions()) ? $record->billing_cycle_day : null)
                                ->required(),
                        ])
                        ->action(function (Tables\Actions\Action $action, Subscriber $record, array $data) {
                            abort_unless(static::canChangeBillingCycle(), 403);

                            $cycleDay = (int) $data['billing_cycle_day'];
                            try {
                                $newExpiry = $record->changeBillingCycle($data['billing_cycle'], $cycleDay);
                            } catch (ValidationException $exception) {
                                Notification::make()->title($exception->getMessage())->danger()->send();
                                $action->halt();
                            }

                            $action->getLivewire()->dispatch('zone-balance-updated');
                            Notification::make()
                                ->title('Billing Settings Updated')
                                ->body("Billing cycle set to Day {$cycleDay}. Expiry Date updated to {$newExpiry->format('d/M/y')}.")
                                ->success()
                                ->send();
                        }),

                    // 5. Lock / Unlock Customer (lock)
                    Tables\Actions\Action::make('toggleLock')
                        ->label(fn (Subscriber $record): string => $record->is_locked ? 'Unlock Account' : 'Lock Account')
                        ->icon(fn (Subscriber $record): string => $record->is_locked ? 'heroicon-o-lock-open' : 'heroicon-o-lock-closed')
                        ->color(fn (Subscriber $record): string => $record->is_locked ? 'success' : 'danger')
                        ->visible(fn (): bool => (Auth::user()?->hasActionPermission('lock_subscriber') || Auth::user()?->hasActionPermission('permanent_disable')) ?? false)
                        ->requiresConfirmation()
                        ->modalDescription(fn (Subscriber $record): string => $record->is_locked
                            ? 'Unlocking restores package profile on MikroTik and re-enables service.'
                            : 'Locking changes user profile to "Expired" on MikroTik and drops active session.')
                        ->action(function (Subscriber $record, MikrotikService $mikrotik) {
                            $locked = $record->toggleLock($mikrotik);

                            Notification::make()
                                ->title($locked ? 'Customer Account Locked' : 'Customer Account Unlocked')
                                ->body($locked
                                    ? "Profile changed to 'Expired' on MikroTik and active session removed."
                                    : 'Package profile restored on MikroTik.')
                                ->color($locked ? 'danger' : 'success')
                                ->send();
                        }),

                    // 6. Add Monthly Discount (addDiscount)
                    Tables\Actions\Action::make('addDiscount')
                        ->label('Set Monthly Discount')
                        ->icon('heroicon-o-receipt-percent')
                        ->color('primary')
                        ->visible(fn (): bool => Auth::user()?->canSetPermanentDiscount() ?? false)
                        ->modalHeading(fn (Subscriber $record): string => "Monthly Discount: {$record->name}")
                        ->form([
                            Forms\Components\TextInput::make('monthly_discount')
                                ->label('Discount Amount (৳/Month)')
                                ->numeric()
                                ->default(fn (Subscriber $record): float => (float) ($record->monthly_discount ?? 0))
                                ->required(),
                        ])
                        ->action(function (Subscriber $record, array $data) {
                            $record->addDiscount((float) $data['monthly_discount']);

                            Notification::make()
                                ->title('Discount Applied')
                                ->body("Monthly discount updated to ৳{$data['monthly_discount']}. Net bill: ৳".number_format($record->fresh()->net_monthly_bill, 2))
                                ->success()
                                ->send();
                        }),

                    // 7. Change PPPoE Password (hresetpass)
                    Tables\Actions\Action::make('changePassword')
                        ->label('Change Password')
                        ->icon('heroicon-o-key')
                        ->color('warning')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('reset_passwords') ?? false)
                        ->modalHeading(fn (Subscriber $record): string => "Change PPPoE Password: {$record->pppoe_username}")
                        ->form([
                            Forms\Components\TextInput::make('new_password')
                                ->label('New PPPoE Password')
                                ->password()
                                ->revealable()
                                ->required()
                                ->minLength(4),
                        ])
                        ->action(function (Subscriber $record, array $data) {
                            $record->update(['pppoe_password' => $data['new_password']]);

                            Notification::make()
                                ->title('PPPoE Password Changed!')
                                ->body("Credentials updated and synced to router {$record->router?->name}.")
                                ->success()
                                ->send();
                        }),

                    // 8. Grant Grace Time (grantGraceTime)
                    Tables\Actions\Action::make('grantGraceTime')
                        ->label('Grant Grace Time')
                        ->icon('heroicon-o-clock')
                        ->color('info')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('grant_grace_time') ?? false)
                        ->modalHeading(fn (Subscriber $record): string => "Grant Grace Period: {$record->name}")
                        ->form([
                            Forms\Components\TextInput::make('grace_days')
                                ->label('Grace Period (Days)')
                                ->numeric()
                                ->default(2)
                                ->minValue(1)
                                ->maxValue(30)
                                ->required(),
                            Forms\Components\Textarea::make('notes')
                                ->label('Reason / Notes')
                                ->placeholder('e.g. Customer promised payment tomorrow after office'),
                        ])
                        ->action(function (Subscriber $record, array $data, MikrotikService $mikrotik) {
                            $days = (int) $data['grace_days'];
                            $graceUntil = now()->addDays($days);

                            $record->update([
                                'grace_period_days' => $days,
                                'grace_until' => $graceUntil,
                                'status' => 'active',
                            ]);

                            if ($record->router && $record->package) {
                                $mikrotik->syncSecret(
                                    router: $record->router,
                                    username: $record->pppoe_username,
                                    password: $record->pppoe_password,
                                    profile: $record->package->mikrotik_profile,
                                    comment: "Grace until {$graceUntil->format('Y-m-d H:i')} | {$data['notes']}",
                                    disabled: false
                                );
                            }

                            Notification::make()
                                ->title('Grace Time Granted!')
                                ->body("{$record->pppoe_username} protected until {$graceUntil->format('d M Y, h:i A')}.")
                                ->info()
                                ->send();
                        }),

                    // 9. Kick Active PPPoE Session (unlink)
                    Tables\Actions\Action::make('kickSession')
                        ->label('Kick Session')
                        ->icon('heroicon-o-no-symbol')
                        ->color('danger')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('disconnect_session') ?? false)
                        ->requiresConfirmation()
                        ->modalHeading('Disconnect Active PPPoE Session')
                        ->modalDescription('Force disconnect the customer active session from the router. The customer router will immediately reconnect.')
                        ->action(function (Subscriber $record, MikrotikService $mikrotik) {
                            if (! $record->router) {
                                Notification::make()->title('No Router Assigned')->warning()->send();

                                return;
                            }

                            $result = $mikrotik->dropActiveSession($record->router, $record->pppoe_username);

                            if ($result) {
                                Notification::make()
                                    ->title('Session Disconnected')
                                    ->body("Active connection for {$record->pppoe_username} was dropped.")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Could Not Drop Session')
                                    ->body("Unable to disconnect session on {$record->router->name}.")
                                    ->danger()
                                    ->send();
                            }
                        }),

                    // Traffic Graph / Real-Time Bandwidth Monitor
                    Tables\Actions\Action::make('trafficGraph')
                        ->label('Live Traffic Monitor')
                        ->icon('heroicon-o-chart-bar')
                        ->color('info')
                        ->visible(fn (): bool => (Auth::user()?->hasActionPermission('sync_mikrotik') || Auth::user()?->hasActionPermission('view_reports')) ?? false)
                        ->modalHeading(fn (Subscriber $record): string => "Real-Time Bandwidth Monitor: {$record->pppoe_username}")
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close')
                        ->modalWidth('3xl')
                        ->form([
                            Forms\Components\Placeholder::make('graph_view')
                                ->label('')
                                ->content(function (Subscriber $record, MikrotikService $mikrotik) {
                                    $initialTraffic = $mikrotik->getSubscriberTraffic($record);

                                    return view('filament.resources.subscriber-resource.components.traffic-graph-modal', [
                                        'subscriber' => $record,
                                        'initialTraffic' => $initialTraffic,
                                    ]);
                                }),
                        ]),

                    // 10. Force Sync to MikroTik
                    Tables\Actions\Action::make('syncToRouter')
                        ->label('Sync to MikroTik')
                        ->icon('heroicon-o-arrow-up-tray')
                        ->color('info')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('sync_mikrotik') ?? false)
                        ->action(function (Subscriber $record, MikrotikService $mikrotik) {
                            if (! $record->router || ! $record->package) {
                                Notification::make()->title('Router or Package missing')->warning()->send();

                                return;
                            }

                            $profile = $record->getMikrotikProfile();
                            $isDisabled = $record->status === 'disabled';
                            $comment = "Exp: {$record->expiry_date?->format('Y-m-d')} | Status: {$record->status}".($record->is_locked ? ' [LOCKED]' : ($record->isExpired() ? ' [EXPIRED]' : ''));

                            $synced = $mikrotik->syncSecret(
                                router: $record->router,
                                username: $record->pppoe_username,
                                password: $record->pppoe_password,
                                profile: $profile,
                                comment: $comment,
                                disabled: $isDisabled
                            );

                            if ($synced) {
                                Notification::make()
                                    ->title('Secret Synchronized')
                                    ->body("PPPoE secret for {$record->pppoe_username} pushed to {$record->router->name}.")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Sync Failed')
                                    ->body("Could not connect to {$record->router->name}.")
                                    ->warning()
                                    ->send();
                            }
                        }),

                    // 11. Check Fiber Laser Power
                    Tables\Actions\Action::make('checkLaser')
                        ->label('Check Fiber Laser')
                        ->icon('heroicon-o-signal')
                        ->color('warning')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('check_laser') ?? false)
                        ->action(function (Subscriber $record, OltService $oltService) {
                            $onu = $record->onu;
                            if (! $onu) {
                                Notification::make()
                                    ->title('No ONU Assigned')
                                    ->body("Customer {$record->name} does not have an ONU assigned yet.")
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $result = $oltService->checkLaserPower($onu);
                            if ($result['success']) {
                                $health = $result['health'];
                                Notification::make()
                                    ->title("{$onu->pon_port}:{$onu->onu_id} — {$result['rx_power']} dBm")
                                    ->body("TX: {$result['tx_power']} dBm | {$health['label']}")
                                    ->color($health['color'])
                                    ->duration(8000)
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Laser Check Failed')
                                    ->body($result['message'])
                                    ->danger()
                                    ->send();
                            }
                        }),

                    // 12. Transfer POP / Zone (Main POP Only)
                    Tables\Actions\Action::make('transferPop')
                        ->label('Transfer POP / Zone')
                        ->icon('heroicon-o-arrows-right-left')
                        ->color('warning')
                        ->visible(fn (): bool => Auth::user()?->isMainPop() ?? false)
                        ->modalHeading(fn (Subscriber $record): string => "Transfer {$record->name} to Another POP")
                        ->form([
                            Forms\Components\Select::make('target_pop_id')
                                ->label('Destination POP')
                                ->options(fn (Subscriber $record) => Pop::where('id', '!=', $record->pop_id)->pluck('name', 'id'))
                                ->required()
                                ->searchable()
                                ->preload()
                                ->live(),
                            Forms\Components\Select::make('target_zone_id')
                                ->label('Destination Zone / SDT (Optional)')
                                ->options(fn (Forms\Get $get) => Zone::when($get('target_pop_id'), fn ($q, $p) => $q->where('pop_id', $p))->pluck('name', 'id'))
                                ->searchable()
                                ->preload(),
                            Forms\Components\Textarea::make('transfer_note')
                                ->label('Transfer Reason / Notes')
                                ->placeholder('e.g. Relocation or branch territory handover')
                                ->rows(2),
                        ])
                        ->action(function (Subscriber $record, array $data) {
                            $targetPop = Pop::findOrFail($data['target_pop_id']);
                            $oldPopName = $record->pop?->name ?? 'Main POP';
                            $transferredBy = Auth::user()?->name ?? 'Administrator';
                            $timeStr = now()->format('d M Y, h:i A');
                            $note = trim($data['transfer_note'] ?? '');
                            $log = "\n[Transferred from {$oldPopName} to {$targetPop->name} by {$transferredBy} on {$timeStr}".($note ? " | Reason: {$note}" : '').']';

                            $updateData = [
                                'pop_id' => $targetPop->id,
                                'comment' => trim(($record->comment ?? '').$log),
                            ];

                            if (! empty($data['target_zone_id'])) {
                                $updateData['zone_id'] = $data['target_zone_id'];
                            }

                            $record->update($updateData);

                            Notification::make()
                                ->title('Subscriber Transferred Successfully')
                                ->body("{$record->name} ({$record->pppoe_username}) transferred to {$targetPop->name}.")
                                ->success()
                                ->send();
                        }),

                    // 13. Change Customer Priority / Class (Maxim classedit)
                    Tables\Actions\Action::make('changeCustomerPriority')
                        ->label('Change Priority / Class')
                        ->icon('heroicon-o-arrows-right-left')
                        ->color('primary')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('edit_user_class') ?? false)
                        ->modalHeading(fn (Subscriber $record): string => "CHANGE Customer Class/Priority: {$record->name}")
                        ->modalWidth('md')
                        ->modalSubmitActionLabel('Save')
                        ->form([
                            Forms\Components\Placeholder::make('customer_details')
                                ->label('')
                                ->content(fn (Subscriber $record): HtmlString => new HtmlString('
                                    <div style="font-family: inherit; font-size: 13px; line-height: 1.8; margin-bottom: 8px;">
                                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding: 5px 0;">
                                            <span style="color: #64748b; font-weight: 600;">Cust Name:</span>
                                            <strong style="color: #0f172a;">'.e($record->name).'</strong>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding: 5px 0;">
                                            <span style="color: #64748b; font-weight: 600;">Username:</span>
                                            <strong style="color: #0f172a;">'.e($record->pppoe_username).'</strong>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding: 5px 0;">
                                            <span style="color: #64748b; font-weight: 600;">Customer ID:</span>
                                            <strong style="color: #0f172a;">'.e($record->customer_id ?? (string) $record->id).'</strong>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; padding: 5px 0;">
                                            <span style="color: #64748b; font-weight: 600;">OLD Class:</span>
                                            <strong style="color: '.($record->is_vip ? '#d97706' : ($record->is_free ? '#16a34a' : '#475569')).';">'.e($record->is_vip ? 'VIP' : ($record->is_free ? 'Free' : '')).'</strong>
                                        </div>
                                    </div>
                                ')),
                            Forms\Components\Select::make('new_class')
                                ->label('* New Class:')
                                ->options([
                                    'regular' => '',
                                    'vip' => 'VIP',
                                    'free' => 'Free',
                                ])
                                ->placeholder('')
                                ->default(fn (Subscriber $record): string => $record->is_vip ? 'vip' : ($record->is_free ? 'free' : 'regular'))
                                ->required(),
                        ])
                        ->action(function (Subscriber $record, array $data) {
                            $oldClass = $record->is_vip ? 'VIP' : ($record->is_free ? 'Free' : 'None');
                            $newClassKey = $data['new_class'] ?? 'regular';
                            $newClassName = match ($newClassKey) {
                                'vip' => 'VIP',
                                'free' => 'Free',
                                default => 'Regular',
                            };

                            $record->setCustomerClass($newClassKey);

                            $user = Auth::user()?->name ?? 'Admin';
                            $time = now()->format('d M Y, h:i A');
                            $log = "\n[Customer Class updated from {$oldClass} to {$newClassName} by {$user} on {$time}]";
                            $record->update([
                                'comment' => trim(($record->comment ?? '').$log),
                            ]);

                            Notification::make()
                                ->title('Customer Priority / Class Updated')
                                ->body("Customer '{$record->name}' ({$record->pppoe_username}) class updated to {$newClassName}.")
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->recordAction(Tables\Actions\ViewAction::class)
            ->recordUrl(fn (Subscriber $record): string => Pages\ViewSubscriber::getUrl(['record' => $record]))
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // 1. Recharge Selected (submit_bulk 1)
                    Tables\Actions\BulkAction::make('bulkRecharge')
                        ->label('Recharge Selected')
                        ->icon('heroicon-o-bolt')
                        ->color('success')
                        ->visible(fn (): bool => (Auth::user()?->hasActionPermission('bulk_recharge') || Auth::user()?->hasActionPermission('renew_subscriber')) ?? false)
                        ->modalHeading('Bulk Recharge & Renew Selected Subscribers')
                        ->form([
                            Forms\Components\TextInput::make('days')
                                ->label('Extension Days')
                                ->numeric()
                                ->default(30)
                                ->required(),
                            Forms\Components\Select::make('payment_method')
                                ->label('Payment Method')
                                ->options([
                                    'cash' => 'Cash',
                                    'bkash' => 'bKash',
                                    'nagad' => 'Nagad',
                                    'bank' => 'Bank Transfer',
                                ])
                                ->default('cash')
                                ->required(),
                            Forms\Components\TextInput::make('remarks')
                                ->label('Payment Remarks')
                                ->default('Bulk Recharge Renewal'),
                        ])
                        ->action(function (Tables\Actions\BulkAction $action, Collection $records, array $data) {
                            abort_unless(Auth::user()?->hasActionPermission('bulk_recharge') || Auth::user()?->hasActionPermission('renew_subscriber'), 403);

                            try {
                                DB::transaction(function () use ($records, $data): void {
                                    foreach ($records->sortBy('id') as $record) {
                                        $record->recharge(
                                            days: (int) $data['days'],
                                            paidAmount: (float) ($record->package?->price ?? $record->net_monthly_bill),
                                            paymentMethod: $data['payment_method'],
                                            remarks: $data['remarks'],
                                            receivedBy: Auth::user()?->name ?? 'Admin'
                                        );
                                    }
                                }, attempts: 3);
                            } catch (ValidationException $exception) {
                                Notification::make()->title($exception->getMessage())->danger()->send();
                                $action->halt();
                            }

                            $count = $records->count();
                            $action->getLivewire()->dispatch('zone-balance-updated');
                            Notification::make()
                                ->title('Recharge Completed')
                                ->body("{$count} subscribers renewed successfully.")
                                ->success()
                                ->send();
                        }),

                    // 2. Cash Rcv Entry (submit_bulk 2)
                    Tables\Actions\BulkAction::make('bulkReceivePayment')
                        ->label('Cash Rcv Entry')
                        ->icon('heroicon-o-banknotes')
                        ->color('primary')
                        ->visible(fn (): bool => Auth::user()?->canReceiveCustomerPayments() ?? false)
                        ->modalHeading('Bulk Cash Receive Entry')
                        ->form([
                            Forms\Components\Select::make('payment_method')
                                ->label('Payment Method')
                                ->options([
                                    'cash' => 'Cash',
                                    'bkash' => 'bKash',
                                    'nagad' => 'Nagad',
                                    'bank' => 'Bank Transfer',
                                ])
                                ->default('cash')
                                ->required(),
                            Forms\Components\TextInput::make('remarks')
                                ->label('Receipt Note')
                                ->default('Bulk Cash Collection'),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $count = 0;
                            foreach ($records as $record) {
                                $due = $record->balance < 0 ? abs((float) $record->balance) : (float) $record->net_monthly_bill;
                                if ($due > 0) {
                                    $record->receivePayment(
                                        amount: $due,
                                        paymentMethod: $data['payment_method'],
                                        receivedBy: Auth::user()?->name ?? 'Staff',
                                        remarks: $data['remarks']
                                    );
                                    $count++;
                                }
                            }
                            Notification::make()
                                ->title('Cash Receive Entry Completed')
                                ->body("Recorded payments for {$count} subscribers.")
                                ->success()
                                ->send();
                        }),

                    // 3. Send SMS (submit_bulk 3)
                    Tables\Actions\BulkAction::make('bulkSendSms')
                        ->label('Send SMS')
                        ->icon('heroicon-o-chat-bubble-left-ellipsis')
                        ->color('info')
                        ->visible(fn (): bool => (Auth::user()?->hasActionPermission('sms_send') || Auth::user()?->hasActionPermission('sms_to_all')) ?? false)
                        ->modalHeading('Send SMS to Selected Subscribers')
                        ->form([
                            Forms\Components\Textarea::make('message')
                                ->label('SMS Content')
                                ->rows(3)
                                ->required()
                                ->placeholder('Enter message text here...'),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $count = 0;
                            foreach ($records as $record) {
                                if ($record->phone) {
                                    SmsLog::create([
                                        'subscriber_id' => $record->id,
                                        'phone_number' => $record->phone,
                                        'message' => $data['message'],
                                        'status' => 'sent',
                                        'gateway' => 'mimsms',
                                    ]);
                                    $count++;
                                }
                            }
                            Notification::make()
                                ->title('SMS Broadcast Queued')
                                ->body("Queued message for {$count} customer numbers.")
                                ->success()
                                ->send();
                        }),

                    // 4. Update Grace Time (submit_bulk 5)
                    Tables\Actions\BulkAction::make('bulkGraceTime')
                        ->label('Update Grace Time')
                        ->icon('heroicon-o-clock')
                        ->color('warning')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('grant_grace_time') ?? false)
                        ->modalHeading('Update Grace Time for Selected Subscribers')
                        ->form([
                            Forms\Components\TextInput::make('grace_days')
                                ->label('Grace Extension (Days from now)')
                                ->numeric()
                                ->default(3)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $until = now()->addDays((int) $data['grace_days'])->endOfDay();
                            foreach ($records as $record) {
                                $record->grantGraceTime($until);
                            }
                            Notification::make()
                                ->title('Grace Time Granted')
                                ->body("Active grace time set until {$until->format('d M Y, h:i A')} for {$records->count()} accounts.")
                                ->warning()
                                ->send();
                        }),

                    // 5. Lock / Unlock (submit_bulk 6)
                    Tables\Actions\BulkAction::make('bulkLockUnlock')
                        ->label('Lock / Unlock')
                        ->icon('heroicon-o-lock-closed')
                        ->color('gray')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('lock_subscriber') ?? false)
                        ->modalHeading('Lock or Unlock Selected Accounts')
                        ->form([
                            Forms\Components\Select::make('action')
                                ->label('Desired Access State')
                                ->options([
                                    'lock' => 'Lock Accounts (Disable Secret & Terminate Session)',
                                    'unlock' => 'Unlock Accounts (Re-enable on Router)',
                                ])
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data, MikrotikService $mikrotik) {
                            $isLock = ($data['action'] === 'lock');
                            foreach ($records as $record) {
                                if ($isLock && ! $record->is_locked) {
                                    $record->toggleLock($mikrotik);
                                } elseif (! $isLock && $record->is_locked) {
                                    $record->toggleLock($mikrotik);
                                }
                            }
                            Notification::make()
                                ->title($isLock ? 'Subscribers Locked' : 'Subscribers Unlocked')
                                ->body("Updated {$records->count()} accounts on the router.")
                                ->info()
                                ->send();
                        }),

                    // 6. Disable / Enable (submit_bulk 9)
                    Tables\Actions\BulkAction::make('bulkDisableEnable')
                        ->label('Disable / Enable')
                        ->icon('heroicon-o-power')
                        ->color('danger')
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('permanent_disable') ?? false)
                        ->modalHeading('Set Account Status (Active / Disabled)')
                        ->form([
                            Forms\Components\Select::make('status')
                                ->label('Account Status')
                                ->options([
                                    'active' => 'Set Status to ACTIVE',
                                    'disabled' => 'Set Status to DISABLED',
                                ])
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            if (! Auth::user()->hasActionPermission('corp_status_change')) {
                                $records = $records->reject(fn (Subscriber $record): bool => $record->is_corporate);
                            }

                            foreach ($records as $record) {
                                $record->update(['status' => $data['status']]);
                            }
                            Notification::make()
                                ->title('Status Changed')
                                ->body("{$records->count()} accounts set to {$data['status']}.")
                                ->info()
                                ->send();
                        }),

                    // 7. Change Owner (submit_bulk 8)
                    Tables\Actions\BulkAction::make('bulkChangeOwner')
                        ->label('Change Owner')
                        ->icon('heroicon-o-user-group')
                        ->color('info')
                        ->visible(fn (): bool => Auth::user()?->isMainPop() ?? false)
                        ->modalHeading('Transfer Selected Customers to Another POP / Zone')
                        ->form([
                            Forms\Components\Select::make('pop_id')
                                ->label('Destination Point of Presence (POP)')
                                ->relationship('pop', 'name')
                                ->required(),
                            Forms\Components\Select::make('zone_id')
                                ->label('Destination Zone / SDT (Optional)')
                                ->relationship('zone', 'name'),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $targetPop = Pop::findOrFail($data['pop_id']);
                            foreach ($records as $record) {
                                $record->update([
                                    'pop_id' => $targetPop->id,
                                    'zone_id' => $data['zone_id'] ?? $record->zone_id,
                                ]);
                            }
                            Notification::make()
                                ->title('Transfer Completed')
                                ->body("Transferred {$records->count()} subscribers to {$targetPop->name}.")
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => Auth::user()?->hasActionPermission('delete_subscriber') ?? false),
                ]),
            ])
            ->paginationPageOptions([25, 50, 100, 250, 500, 'all'])
            ->defaultPaginationPageOption(100);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Customer Overview & Financial Status')
                    ->icon('heroicon-o-banknotes')
                    ->schema([
                        Infolists\Components\TextEntry::make('customer_id')
                            ->label('Customer ID')
                            ->badge()
                            ->color('gray')
                            ->placeholder('N/A'),
                        Infolists\Components\TextEntry::make('status')
                            ->label('Account Status')
                            ->badge()
                            ->color(fn (Subscriber $record): string => $record->is_locked ? 'danger' : match ($record->status) {
                                'active' => 'success',
                                'expired' => 'warning',
                                'disabled' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (Subscriber $record): string => $record->is_locked ? 'LOCKED' : strtoupper($record->status)),
                        Infolists\Components\TextEntry::make('balance')
                            ->label('Current Balance')
                            ->money('BDT')
                            ->weight('bold')
                            ->color(fn (Subscriber $record): string => (float) $record->balance < 0 ? 'danger' : ((float) $record->balance > 0 ? 'success' : 'gray'))
                            ->formatStateUsing(fn (Subscriber $record): string => (float) $record->balance < 0
                                ? 'Due: ৳'.number_format(abs((float) $record->balance), 2)
                                : ((float) $record->balance > 0 ? 'Advance: ৳'.number_format((float) $record->balance, 2) : 'Settled (৳0.00)')),
                        Infolists\Components\TextEntry::make('package.price')
                            ->label('Package Rate')
                            ->money('BDT'),
                        Infolists\Components\TextEntry::make('monthly_discount')
                            ->label('Monthly Discount')
                            ->money('BDT')
                            ->color('primary'),
                        Infolists\Components\TextEntry::make('net_monthly_bill')
                            ->label('Net Monthly Bill')
                            ->money('BDT')
                            ->weight('bold'),
                        Infolists\Components\TextEntry::make('billing_cycle_day')
                            ->label('Billing Day')
                            ->badge()
                            ->color('gray')
                            ->formatStateUsing(fn ($state): string => "Day {$state} of Month"),
                        Infolists\Components\TextEntry::make('expiry_date')
                            ->label('Expiration Date & Time')
                            ->dateTime('d M Y, h:i A')
                            ->helperText(fn (Subscriber $record): string => $record->expiry_date?->diffForHumans() ?? '')
                            ->color(fn (Subscriber $record): string => $record->isExpired() ? 'danger' : 'success'),
                        Infolists\Components\TextEntry::make('grace_until')
                            ->label('Grace Time')
                            ->badge()
                            ->color(fn (Subscriber $record): string => $record->hasActiveGracePeriod() ? 'warning' : 'gray')
                            ->formatStateUsing(fn (Subscriber $record): string => $record->hasActiveGracePeriod()
                                ? 'Active until '.$record->grace_until->format('d M Y, h:i A')
                                : 'No Active Grace'),
                    ])->columns(5),

                Infolists\Components\Section::make('Identity & Statutory BTRC Information')
                    ->icon('heroicon-o-user')
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label('Customer Full Name')
                            ->weight('bold'),
                        Infolists\Components\TextEntry::make('phone')
                            ->label('Mobile Phone')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('email')
                            ->label('Email Address')
                            ->placeholder('Not provided'),
                        Infolists\Components\TextEntry::make('nid_number')
                            ->label('National ID (NID)')
                            ->copyable()
                            ->placeholder('Not recorded'),
                        Infolists\Components\TextEntry::make('father_name')
                            ->label("Father's Name")
                            ->placeholder('Not recorded'),
                        Infolists\Components\TextEntry::make('mother_name')
                            ->label("Mother's Name")
                            ->placeholder('Not recorded'),
                        Infolists\Components\TextEntry::make('occupation')
                            ->label('Occupation')
                            ->placeholder('Not recorded'),
                        Infolists\Components\TextEntry::make('date_of_birth')
                            ->label('Date of Birth')
                            ->date('d M Y')
                            ->placeholder('Not recorded'),
                    ])->columns(4),

                Infolists\Components\Section::make('Network & PPPoE Credentials')
                    ->icon('heroicon-o-server-stack')
                    ->schema([
                        Infolists\Components\TextEntry::make('pppoe_username')
                            ->label('PPPoE Username')
                            ->weight('bold')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('pppoe_password')
                            ->label('PPPoE Password')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('connection_type')
                            ->label('Connection Mode')
                            ->badge()
                            ->color('info')
                            ->formatStateUsing(fn (?string $state): string => Subscriber::CONNECTION_TYPES[$state] ?? ($state ?? 'Home (PPPoE)')),
                        Infolists\Components\TextEntry::make('router.name')
                            ->label('MikroTik Gateway')
                            ->badge()
                            ->color('primary'),
                        Infolists\Components\TextEntry::make('package.name')
                            ->label('Internet Speed Plan')
                            ->badge()
                            ->color('success'),
                        Infolists\Components\TextEntry::make('speed')
                            ->label('Speed Profile')
                            ->state(fn (Subscriber $record): string => "{$record->package?->download_speed} / {$record->package?->upload_speed}"),
                        Infolists\Components\TextEntry::make('static_ip')
                            ->label('Static IP')
                            ->placeholder('Dynamic / Pool'),
                        Infolists\Components\TextEntry::make('mac_address')
                            ->label('Bound MAC Address')
                            ->placeholder('Not bound'),
                    ])->columns(4),

                Infolists\Components\Section::make('Installation Location & Distribution Assignment')
                    ->icon('heroicon-o-map-pin')
                    ->schema([
                        Infolists\Components\TextEntry::make('owner_label')
                            ->label('Owner / Operator')
                            ->state(fn (Subscriber $record): string => $record->zone ? "{$record->zone->name} (".($record->zone->contact_name ?: 'SDT '.$record->zone->sdt_id).')' : ($record->pop?->owner ? "{$record->pop->owner->name} ({$record->pop->owner->contact_name})" : 'Signal Icon (Main)'))
                            ->badge()
                            ->color('success'),
                        Infolists\Components\TextEntry::make('pop.name')
                            ->label('Assigned POP')
                            ->badge()
                            ->color('warning')
                            ->placeholder('Main Core POP'),
                        Infolists\Components\TextEntry::make('zone.name')
                            ->label('Zone / SDT')
                            ->badge()
                            ->color('info')
                            ->placeholder('No Zone Assigned'),
                        Infolists\Components\TextEntry::make('box.name')
                            ->label('Box / Splitter')
                            ->badge()
                            ->color('gray')
                            ->placeholder('No Box Assigned'),
                        Infolists\Components\TextEntry::make('area.name')
                            ->label('Coverage Area')
                            ->badge()
                            ->color('info')
                            ->placeholder('No Area Assigned'),
                        Infolists\Components\TextEntry::make('house_no')->label('House No')->placeholder('-'),
                        Infolists\Components\TextEntry::make('road_no')->label('Road No')->placeholder('-'),
                        Infolists\Components\TextEntry::make('flat_level')->label('Flat / Level')->placeholder('-'),
                        Infolists\Components\TextEntry::make('thana')->label('Thana')->placeholder('-'),
                        Infolists\Components\TextEntry::make('district')->label('District')->placeholder('-'),
                        Infolists\Components\TextEntry::make('address')
                            ->label('Full Installation Address')
                            ->columnSpanFull()
                            ->placeholder('Not provided'),
                    ])->columns(5),

                Infolists\Components\Section::make('Optical Fiber Diagnostics')
                    ->icon('heroicon-o-signal')
                    ->schema([
                        Infolists\Components\TextEntry::make('onu.olt.name')
                            ->label('Connected OLT')
                            ->placeholder('No ONU assigned'),
                        Infolists\Components\TextEntry::make('onu.pon_port')
                            ->label('PON Port : ONU ID')
                            ->formatStateUsing(fn (Subscriber $record): string => $record->onu ? "{$record->onu->pon_port}:{$record->onu->onu_id}" : 'N/A'),
                        Infolists\Components\TextEntry::make('onu.mac_or_sn')
                            ->label('ONU MAC / Serial')
                            ->placeholder('N/A'),
                        Infolists\Components\TextEntry::make('onu.last_rx_power')
                            ->label('Optical Power (RX)')
                            ->formatStateUsing(fn (?string $state): string => $state !== null ? "{$state} dBm" : 'Untested')
                            ->badge()
                            ->color(function (Subscriber $record): string {
                                if (! $record->onu) {
                                    return 'gray';
                                }

                                return match ($record->onu->getLaserHealth()) {
                                    'good' => 'success',
                                    'warning' => 'warning',
                                    'critical' => 'danger',
                                    default => 'gray',
                                };
                            }),
                    ])->columns(4),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\InvoicesRelationManager::class,
            RelationManagers\PaymentsRelationManager::class,
        ];
    }

    public static function getWidgets(): array
    {
        return [
            MaximCustomerListWidget::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubscribers::route('/'),
            'create' => Pages\CreateSubscriber::route('/create'),
            'view' => Pages\ViewSubscriber::route('/{record}'),
            'edit' => Pages\EditSubscriber::route('/{record}/edit'),
        ];
    }
}
