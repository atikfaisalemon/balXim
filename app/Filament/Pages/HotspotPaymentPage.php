<?php

namespace App\Filament\Pages;

use App\Models\Payment;
use App\Models\Pop;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class HotspotPaymentPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-wifi';

    protected static ?string $navigationGroup = 'HOTSPOT';

    protected static ?string $navigationLabel = 'Customer Payments';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.hotspot-payment-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('corporate')) ?? false;
    }

    public ?array $data = [];

    public $vouchers = [];

    public function mount(): void
    {
        $this->form->fill([
            'validity' => '1_day',
            'rate' => 20.00,
            'quantity' => 5,
        ]);

        $this->vouchers = [
            ['code' => 'HS-'.strtoupper(Str::random(6)), 'plan' => '1 Day Unlimited', 'price' => 20, 'status' => 'Active'],
            ['code' => 'HS-'.strtoupper(Str::random(6)), 'plan' => '3 Days Unlimited', 'price' => 50, 'status' => 'Active'],
            ['code' => 'HS-'.strtoupper(Str::random(6)), 'plan' => '7 Days Unlimited', 'price' => 100, 'status' => 'Used'],
            ['code' => 'HS-'.strtoupper(Str::random(6)), 'plan' => '30 Days Unlimited', 'price' => 300, 'status' => 'Active'],
        ];
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('pop_id')
                    ->label('Hotspot Zone / POP')
                    ->options(Pop::pluck('name', 'id'))
                    ->required(),
                Forms\Components\Select::make('validity')
                    ->label('Voucher Plan')
                    ->options([
                        '1_hour' => '1 Hour (10 BDT)',
                        '1_day' => '1 Day (20 BDT)',
                        '3_days' => '3 Days (50 BDT)',
                        '7_days' => '7 Days (100 BDT)',
                        '30_days' => '30 Days (300 BDT)',
                    ])
                    ->required(),
                Forms\Components\TextInput::make('quantity')
                    ->label('Quantity to Generate')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(50)
                    ->default(5)
                    ->required(),
                Forms\Components\TextInput::make('rate')
                    ->label('Price per Voucher (BDT)')
                    ->numeric()
                    ->prefix('৳')
                    ->default(20.00)
                    ->required(),
            ])
            ->columns(4)
            ->statePath('data');
    }

    public function generateVouchers(): void
    {
        $state = $this->form->getState();
        $qty = (int) $state['quantity'];
        $plan = match ($state['validity']) {
            '1_hour' => '1 Hour Fast',
            '1_day' => '1 Day Unlimited',
            '3_days' => '3 Days Unlimited',
            '7_days' => '7 Days Unlimited',
            default => '30 Days Unlimited',
        };

        for ($i = 0; $i < $qty; $i++) {
            $this->vouchers[] = [
                'code' => 'HS-'.strtoupper(Str::random(6)),
                'plan' => $plan,
                'price' => (float) $state['rate'],
                'status' => 'Active',
            ];
        }

        Notification::make()
            ->title("Generated {$qty} Hotspot Vouchers Successfully")
            ->success()
            ->send();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Payment::query()->where('payment_method', 'hotspot')->orWhere('received_by', 'like', '%Hotspot%')->latest('id'))
            ->columns([
                Tables\Columns\TextColumn::make('payment_date')->label('Date')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('transaction_id')->label('Voucher / TrxID')->weight('bold')->color('primary'),
                Tables\Columns\TextColumn::make('subscriber.name')->label('Customer / MAC')->default('Guest Hotspot User'),
                Tables\Columns\TextColumn::make('amount')->label('Paid Amount')->money('BDT')->weight('bold')->color('success'),
                Tables\Columns\TextColumn::make('received_by')->label('Payment Gateway')->default('Captive Portal bKash'),
            ]);
    }
}
