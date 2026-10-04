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
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class CorporateCustomerResource extends Resource
{
    protected static ?string $model = Subscriber::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationGroup = 'CORPORATE';

    protected static ?string $navigationLabel = 'List Customer';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('corporate') || $user?->hasActionPermission('new_corp_conn')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_corporate', true);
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
                            ->options(Pop::pluck('name', 'id'))
                            ->required(),
                        Forms\Components\Select::make('zone_id')
                            ->label('Zone / Reseller')
                            ->options(Zone::pluck('name', 'id')),
                        Forms\Components\Select::make('router_id')
                            ->label('Distribution Core Router *')
                            ->options(Router::pluck('name', 'id'))
                            ->required(),
                        Forms\Components\Select::make('package_id')
                            ->label('Service Plan *')
                            ->options(Package::pluck('name', 'id'))
                            ->required(),
                        Forms\Components\TextInput::make('corporate_package_rate')
                            ->label('Negotiated Monthly Rate (BDT)')
                            ->numeric()
                            ->prefix('৳')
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
                    ->options(Pop::pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'disabled' => 'Disabled',
                        'expired' => 'Expired',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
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
