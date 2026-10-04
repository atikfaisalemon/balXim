<?php

namespace App\Filament\Pages;

use App\Models\DistributionBox;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Zone;
use App\Services\MikrotikService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class QuickAddCustomerPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'Add Customer(Less Info)';

    protected static ?string $title = 'Add Customer (Less Info - Rapid Entry)';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.quick-add-customer-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasActionPermission('add_subscriber')) ?? false;
    }

    public ?array $data = [];

    public function mount(): void
    {
        $defaultPop = Pop::where('is_main', true)->first() ?? Pop::first();

        $this->form->fill([
            'pop_id' => Auth::user()?->pop_id ?? $defaultPop?->id,
            'connection_type' => 'home_pppoe',
            'pppoe_password' => '123456',
            'paid_amount' => 0.00,
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Quick Customer Registration')
                    ->description('Rapid subscriber setup for technicians and counter staff.')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Full Name')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('e.g. Mohammad Rahim'),

                        Forms\Components\TextInput::make('phone')
                            ->label('Mobile Phone Number')
                            ->required()
                            ->tel()
                            ->maxLength(20)
                            ->placeholder('e.g. 01712345678'),

                        Forms\Components\TextInput::make('pppoe_username')
                            ->label('PPPoE Username')
                            ->required()
                            ->unique(table: Subscriber::class, column: 'pppoe_username')
                            ->placeholder('e.g. rahim_net'),

                        Forms\Components\TextInput::make('pppoe_password')
                            ->label('PPPoE Password')
                            ->required()
                            ->default('123456'),

                        Forms\Components\Select::make('package_id')
                            ->label('Internet Package')
                            ->options(Package::all()->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $pkg = Package::find($state);
                                    if ($pkg) {
                                        $set('paid_amount', $pkg->price);
                                    }
                                }
                            }),

                        Forms\Components\Select::make('pop_id')
                            ->label('POP')
                            ->options(Pop::pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->preload(),

                        Forms\Components\Select::make('zone_id')
                            ->label('Zone / SDT')
                            ->options(Zone::pluck('name', 'id'))
                            ->searchable()
                            ->preload(),

                        Forms\Components\Select::make('box_id')
                            ->label('Distribution Box / Splitter')
                            ->options(DistributionBox::pluck('name', 'id'))
                            ->searchable()
                            ->preload(),

                        Forms\Components\TextInput::make('paid_amount')
                            ->label('Initial Payment Collected (৳)')
                            ->numeric()
                            ->default(0.00)
                            ->helperText('Payment recorded directly to counter ledger.'),

                        Forms\Components\Select::make('connection_type')
                            ->label('Connection Mode')
                            ->options(Subscriber::CONNECTION_TYPES)
                            ->default('home_pppoe')
                            ->required(),

                        Forms\Components\TextInput::make('address')
                            ->label('Address / House Location')
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->placeholder('e.g. House #12, Road #4, Khetlal'),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function create(): void
    {
        $state = $this->form->getState();

        $pop = ! empty($state['pop_id']) ? Pop::find($state['pop_id']) : null;
        $prefix = $pop?->customer_prefix ?? 'CUST';
        $customerId = strtoupper($prefix).'-'.strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 5));

        $package = Package::find($state['package_id']);
        $validityDays = $package?->validity_days ?? 30;
        $expiryDate = now()->addDays($validityDays);

        $subscriber = Subscriber::create([
            'customer_id' => $customerId,
            'name' => $state['name'],
            'phone' => $state['phone'],
            'pppoe_username' => $state['pppoe_username'],
            'pppoe_password' => $state['pppoe_password'],
            'package_id' => $state['package_id'],
            'pop_id' => $state['pop_id'],
            'zone_id' => $state['zone_id'] ?? null,
            'box_id' => $state['box_id'] ?? null,
            'router_id' => $pop?->router_id ?? Router::first()?->id,
            'connection_type' => $state['connection_type'] ?? 'home_pppoe',
            'address' => $state['address'] ?? null,
            'expiry_date' => $expiryDate,
            'balance' => 0.00,
            'status' => 'active',
            'billing_cycle' => 'monthly_rolling',
            'billing_cycle_day' => 1,
        ]);

        // Process initial payment if paid
        $paidAmount = (float) ($state['paid_amount'] ?? 0);
        if ($paidAmount > 0) {
            $subscriber->recharge(
                days: $validityDays,
                paidAmount: $paidAmount,
                paymentMethod: 'cash',
                discount: 0,
                remarks: 'Initial Quick Registration Payment',
                receivedBy: Auth::user()?->name ?? 'Admin'
            );
        }

        // Sync to MikroTik if router is configured
        if ($subscriber->router && $subscriber->package) {
            try {
                $mikrotik = app(MikrotikService::class);
                $mikrotik->syncSecret(
                    router: $subscriber->router,
                    username: $subscriber->pppoe_username,
                    password: $subscriber->pppoe_password,
                    profile: $subscriber->getMikrotikProfile(),
                    comment: "Cust: {$subscriber->customer_id} | {$subscriber->name}",
                    disabled: false
                );
            } catch (\Exception $e) {
                // Log and continue
            }
        }

        Notification::make()
            ->title('Customer Created Successfully!')
            ->body("Customer ID: {$subscriber->customer_id} (Username: {$subscriber->pppoe_username}) registered with {$package?->name}.")
            ->success()
            ->send();

        $this->form->fill([
            'pop_id' => $pop?->id,
            'connection_type' => 'home_pppoe',
            'pppoe_password' => '123456',
            'paid_amount' => 0.00,
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);
    }
}
