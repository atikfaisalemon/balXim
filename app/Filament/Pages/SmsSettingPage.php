<?php

namespace App\Filament\Pages;

use App\Models\Pop;
use App\Models\SmsSetting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class SmsSettingPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-vertical';

    protected static ?string $navigationGroup = 'SMS';

    protected static ?string $navigationLabel = 'SMS Settings';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.sms-setting-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user?->hasZoneMenuLinkPermission('sms_configuration', $user->hasActionPermission('sms_settings')) ?? false;
    }

    public static function canSave(): bool
    {
        $user = Auth::user();

        return static::canAccess() && $user->hasActionPermission('sms_settings')
            && $user->operatorZone()?->getSetting('edit_sms_settings') !== 'NO';
    }

    private function settingsPopId(): ?int
    {
        $user = Auth::user();
        if ($user->isMainPop()) {
            return Pop::where('is_main', true)->value('id');
        }

        $pop = $user->operatorZone()?->customerPops()->orderBy('id')->first();
        abort_unless($pop, 403);

        return $pop->id;
    }

    public ?array $data = [];

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $setting = SmsSetting::query()->where('pop_id', $this->settingsPopId())->first();
        $this->form->fill($setting?->toArray() ?? [
            'billing_alert_enabled' => true,
            'billing_alert_days_before' => 2,
            'billing_alert_template' => 'Dear Customer, your internet account #CUSTOMER_ID# will expire on #EXPIRY_DATE#. Please pay Tk #DUE+RATE# to enjoy uninterrupted service. - Signal Icon',
            'payment_alert_enabled' => true,
            'payment_alert_template' => 'Dear User, We have received Tk. #AMOUNT# for #CUSTOMER_ID#. Your account will be active until #EXPIRY_DATE#. Thank you. - Signal Icon',
            'welcome_alert_enabled' => true,
            'welcome_alert_template' => 'Welcome to Signal Icon Network! Your user ID is #CUSTOMER_ID#, package: #PACKAGE#. Helpline: 01711895223.',
            'ticket_open_alert_enabled' => true,
            'ticket_open_alert_template' => 'Dear Customer, your ticket has been registered. Our technical team is working on it. - Signal Icon',
            'ticket_close_alert_enabled' => true,
            'ticket_close_alert_template' => 'Dear Customer, your ticket has been resolved. Thank you. - Signal Icon',
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Billing & Expiry Alert Triggers')
                    ->description('Automatically dispatch SMS notifications prior to subscription expiry')
                    ->schema([
                        Forms\Components\Toggle::make('billing_alert_enabled')
                            ->label('Enable Billing / Expiry Alerts')
                            ->default(true),
                        Forms\Components\TextInput::make('billing_alert_days_before')
                            ->label('Send Alert Days Before Expiry')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10)
                            ->default(2),
                        Forms\Components\Textarea::make('billing_alert_template')
                            ->label('Billing Alert SMS Template')
                            ->rows(3)
                            ->helperText('Available placeholders: #CUSTOMER_ID#, #EXPIRY_DATE#, #EXPIRY_DATE-1#, #DUE+RATE#, #AMOUNT#, #PACKAGE#')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Payment & Recharge Alerts')
                    ->schema([
                        Forms\Components\Toggle::make('payment_alert_enabled')
                            ->label('Send SMS on Payment Received')
                            ->default(true),
                        Forms\Components\Textarea::make('payment_alert_template')
                            ->label('Payment Alert SMS Template')
                            ->rows(3)
                            ->helperText('Available placeholders: #CUSTOMER_ID#, #AMOUNT#, #EXPIRY_DATE#, #BALANCE#')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Customer Welcome Alerts')
                    ->schema([
                        Forms\Components\Toggle::make('welcome_alert_enabled')
                            ->label('Send SMS to Newly Added Customer')
                            ->default(true),
                        Forms\Components\Textarea::make('welcome_alert_template')
                            ->label('Welcome SMS Template')
                            ->rows(3)
                            ->helperText('Available placeholders: #CUSTOMER_ID#, #USERNAME#, #PACKAGE#, #NAME#')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Ticket Status Alerts')
                    ->schema([
                        Forms\Components\Toggle::make('ticket_open_alert_enabled')
                            ->label('Notify Customer When Ticket Is Created')
                            ->default(true),
                        Forms\Components\Textarea::make('ticket_open_alert_template')
                            ->label('Ticket Open Template')
                            ->rows(2),
                        Forms\Components\Toggle::make('ticket_close_alert_enabled')
                            ->label('Notify Customer When Ticket Is Resolved / Closed')
                            ->default(true),
                        Forms\Components\Textarea::make('ticket_close_alert_template')
                            ->label('Ticket Resolved Template')
                            ->rows(2),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function submit(): void
    {
        abort_unless(static::canSave(), 403);
        SmsSetting::updateOrCreate(['pop_id' => $this->settingsPopId()], $this->form->getState());

        Notification::make()
            ->title('SMS Trigger Settings Saved')
            ->success()
            ->send();
    }
}
