<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CorporateCustomerResource\Pages;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Zone;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CorporateCustomerResource extends Resource
{
    protected static ?string $model = Subscriber::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationGroup = 'CORPORATE';

    protected static ?string $navigationLabel = 'List Customer';

    protected static ?int $navigationSort = 2;

    private const STATUS_OPTIONS = [
        'active' => 'Active',
        'disabled' => 'Disabled',
        'expired' => 'Expired',
    ];

    private static function negotiatedRateInput(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('corporate_package_rate')
            ->label('Negotiated Monthly Rate (BDT)')
            ->numeric()
            ->minValue(0)
            ->maxValue(99999999.99)
            ->rules(['decimal:0,2'])
            ->prefix('৳');
    }

    public static function getNavigationItems(): array
    {
        [$listCustomers] = parent::getNavigationItems();

        return [
            NavigationItem::make('Add Customer')
                ->group(static::getNavigationGroup())
                ->icon('heroicon-o-user-plus')
                ->url(static::getUrl('create'))
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.create'))
                ->visible(fn (): bool => static::canCreate())
                ->sort(1),
            $listCustomers->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.*')
                && ! request()->routeIs(static::getRouteBaseName().'.create')),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('list_corporate', $user->hasActionPermission('new_corp_conn'))) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_corporate', true)->visibleTo(Auth::user());
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        return $user && $user->hasActionPermission('new_corp_conn')
            && ($user->isMainPop() || ($user->pop_id && $user->hasZoneMenuLinkPermission('add_corporate', default: true)));
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('edit_corporate_customer');
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record) && ! $record->corporateInvoices()->whereHas('receipts')->exists();
    }

    public static function canDeleteAny(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('edit_corporate_customer');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Corporate Company Information')
                    ->schema([
                        Forms\Components\Hidden::make('is_corporate')->default(true),
                        Forms\Components\TextInput::make('customer_id')
                            ->label('Customer ID (Org Ref)')
                            ->required()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('company_name')
                            ->label('Company / Org Name *')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name')
                            ->label('Billing / Account Title')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('contact_person')
                            ->label('Contact Person (CName)')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('contact_number')
                            ->label('Contact Person Phone (CNumber)')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('phone')
                            ->label('Primary Mobile (Mobile 1) *')
                            ->tel()
                            ->required()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('email')
                            ->label('Company Email')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\Select::make('payment_terms')
                            ->label('Payment Terms (PTerm)')
                            ->options([
                                'Prepaid' => 'Prepaid',
                                '30/3' => '30/3 (Bill on 30th, Pay in 3 days)',
                                '30/7' => '30/7 (Bill on 30th, Pay in 7 days)',
                                '30/10' => '30/10 (Bill on 30th, Pay in 10 days)',
                                '30/15' => '30/15 (Bill on 30th, Pay in 15 days)',
                                '30/30' => '30/30 (Monthly Net 30)',
                            ])
                            ->default('30/15')
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make('Technical & Network Assignment')
                    ->schema([
                        Forms\Components\TextInput::make('pppoe_username')
                            ->label('Username / Circuit ID *')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(100),
                        Forms\Components\TextInput::make('pppoe_password')
                            ->label('Password / Secret')
                            ->default('corp@123')
                            ->required(),
                        Forms\Components\Select::make('connection_type')
                            ->label('Connection Type')
                            ->options([
                                'static_ip' => 'Static IP (Dedicated)',
                                'office_pppoe' => 'Office PPPoE',
                            ])
                            ->default('static_ip')
                            ->required(),
                        Forms\Components\TextInput::make('static_ip')
                            ->label('Dedicated Public / Private IP')
                            ->maxLength(50),
                        Forms\Components\Select::make('pop_id')
                            ->label('Delivery POP *')
                            ->options(fn () => Pop::query()->when(! Auth::user()->isMainPop(), fn (Builder $query) => $query->whereKey(Auth::user()->pop_id))->pluck('name', 'id'))
                            ->required(),
                        Forms\Components\Select::make('zone_id')
                            ->label('Zone / Reseller')
                            ->options(fn () => Zone::visibleTo(Auth::user())->pluck('name', 'id')),
                        Forms\Components\Select::make('router_id')
                            ->label('Distribution Core Router *')
                            ->options(fn () => Router::query()->when(! Auth::user()->isMainPop(), fn (Builder $query) => $query->whereKey(Auth::user()->pop?->router_id))->pluck('name', 'id'))
                            ->required(),
                        Forms\Components\Select::make('package_id')
                            ->label('Service Plan *')
                            ->options(Package::pluck('name', 'id'))
                            ->required(),
                        static::negotiatedRateInput()
                            ->nullable()
                            ->disabled(fn (string $operation): bool => $operation === 'edit' && ! Auth::user()->hasActionPermission('corp_edit_rate'))
                            ->default(5000.00),
                        Forms\Components\DatePicker::make('expiry_date')
                            ->label('Billing Cycle Renewal Date')
                            ->default(now()->addMonth())
                            ->required(),
                        Forms\Components\Textarea::make('address')
                            ->label('Full Premises Address')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('sla_details')
                            ->label('Service Level Agreement (SLA) & Commitments')
                            ->placeholder('e.g. 99.5% Uptime SLA, 4h MTTR, 24/7 dedicated support')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withSum('corporateInvoices', 'due_amount'))
            ->columns([
                Tables\Columns\TextColumn::make('customer_id')
                    ->label('Customer ID')
                    ->weight('bold')
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('company_name')
                    ->label('Customer Name')
                    ->description(fn (Subscriber $record): string => "Attn: {$record->contact_person} | {$record->pppoe_username}")
                    ->searchable(['company_name', 'name', 'contact_person', 'pppoe_username'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('balance')
                    ->label('Balance')
                    ->money('BDT')
                    ->color(fn ($state) => (float) $state < 0 ? 'danger' : 'success')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('corporate_invoices_sum_due_amount')
                    ->label('Invoice Due')
                    ->default(0)
                    ->money('BDT')
                    ->color(fn ($state): string => (float) $state > 0 ? 'danger' : 'gray'),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Mobile')
                    ->searchable(),
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->default('Dedicated CIR'),
                Tables\Columns\TextColumn::make('payment_terms')
                    ->label('Payment / Invoice')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label('Billing Date')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->default('-'),
                Tables\Columns\TextColumn::make('pop.name')
                    ->label('POP')
                    ->default('-'),
                Tables\Columns\TextColumn::make('zone.name')
                    ->label('Zone')
                    ->default('-'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'active',
                        'danger' => 'disabled',
                        'warning' => 'expired',
                    ]),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('pop_id')
                    ->label('POP')
                    ->options(fn () => Pop::query()->when(! Auth::user()->isMainPop(), fn (Builder $query) => $query->whereKey(Auth::user()->pop_id))->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('status')
                    ->options(self::STATUS_OPTIONS),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('changeCorporateStatus')
                    ->label('Change Status')
                    ->icon('heroicon-o-power')
                    ->authorize(fn (): bool => Auth::user()->hasActionPermission('corp_status_change'))
                    ->fillForm(fn (Subscriber $record): array => ['status' => $record->status])
                    ->form([
                        Forms\Components\Select::make('status')
                            ->options(self::STATUS_OPTIONS)
                            ->in(array_keys(self::STATUS_OPTIONS))
                            ->required(),
                    ])
                    ->action(function (Subscriber $record, array $data): void {
                        $record->update(['status' => $data['status']]);

                        Notification::make()->title('Corporate Status Updated')->success()->send();
                    }),
                Tables\Actions\Action::make('enterCorporateDue')
                    ->label('Due Entry')
                    ->icon('heroicon-o-document-plus')
                    ->authorize(fn (): bool => Auth::user()->hasActionPermission('corp_due_entry'))
                    ->fillForm(fn (Subscriber $record): array => [
                        'invoice_for_month' => now()->format('Y-m'),
                        'amount' => $record->corporate_package_rate ?? $record->package?->price,
                        'due_date' => today()->addDays(15),
                    ])
                    ->form([
                        Forms\Components\TextInput::make('invoice_for_month')
                            ->label('Billing Month (YYYY-MM)')
                            ->rule('date_format:Y-m')
                            ->required(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Amount Due (BDT)')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(99999999.99)
                            ->rules(['decimal:0,2'])
                            ->prefix('৳')
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Payment Due Date')
                            ->required(),
                    ])
                    ->action(function (Subscriber $record, array $data): void {
                        $created = DB::transaction(function () use ($record, $data): bool {
                            $customer = static::getEloquentQuery()->lockForUpdate()->findOrFail($record->getKey());

                            if ($customer->corporateInvoices()->where('invoice_for_month', $data['invoice_for_month'])->exists()) {
                                return false;
                            }

                            $customer->corporateInvoices()->create([
                                'invoice_number' => 'C-INV-'.Str::ulid(),
                                'invoice_for_month' => $data['invoice_for_month'],
                                'amount' => $data['amount'],
                                'vat_amount' => 0,
                                'total_amount' => $data['amount'],
                                'paid_amount' => 0,
                                'payment_terms' => $customer->payment_terms ?? 'Prepaid',
                                'status' => 'unpaid',
                                'due_date' => $data['due_date'],
                            ]);

                            return true;
                        });

                        if (! $created) {
                            Notification::make()->title('An invoice already exists for this billing month')->warning()->send();

                            return;
                        }

                        Notification::make()->title('Corporate Due Recorded')->success()->send();
                    }),
                Tables\Actions\Action::make('editCorporateRate')
                    ->label('Edit Rate')
                    ->icon('heroicon-o-currency-bangladeshi')
                    ->authorize(fn (): bool => Auth::user()->hasActionPermission('corp_edit_rate'))
                    ->fillForm(fn (Subscriber $record): array => ['corporate_package_rate' => $record->corporate_package_rate])
                    ->form([static::negotiatedRateInput()->required()])
                    ->action(function (Subscriber $record, array $data): void {
                        $record->update(['corporate_package_rate' => $data['corporate_package_rate']]);

                        Notification::make()->title('Corporate Rate Updated')->success()->send();
                    }),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCorporateCustomers::route('/'),
            'create' => Pages\CreateCorporateCustomer::route('/create'),
            'edit' => Pages\EditCorporateCustomer::route('/{record}/edit'),
        ];
    }
}
