<?php

namespace App\Filament\Pages;

use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class GeneralSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'SETTINGS';

    protected static ?string $navigationLabel = 'System Settings';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.general-settings-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('settings')) ?? false;
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'isp_name' => 'Signal Icon',
            'helpline_phone' => '01711895223',
            'support_email' => 'atikfaisalemon@gmail.com',
            'office_address' => 'Gopinathpur, Akkelpur, Joypurhat, Bangladesh',
            'currency_symbol' => '৳',
            'default_grace_days' => 2,
            'btrc_license_no' => 'BTRC/ISP/NAT-2024/091',
            'invoice_footer' => 'Thank you for choosing Signal Icon. For instant recharge, please visit our online portal or pay via bKash Merchant.',
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('ISP Profile & Identity')
                    ->schema([
                        Forms\Components\TextInput::make('isp_name')
                            ->label('ISP Brand Name')
                            ->required(),
                        Forms\Components\TextInput::make('btrc_license_no')
                            ->label('BTRC ISP License Number'),
                        Forms\Components\TextInput::make('helpline_phone')
                            ->label('24/7 Helpline Phone')
                            ->tel()
                            ->required(),
                        Forms\Components\TextInput::make('support_email')
                            ->label('Official Support Email')
                            ->email()
                            ->required(),
                        Forms\Components\Textarea::make('office_address')
                            ->label('Head Office Address')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Billing & Invoicing Preferences')
                    ->schema([
                        Forms\Components\TextInput::make('currency_symbol')
                            ->label('Currency Symbol')
                            ->default('৳')
                            ->required(),
                        Forms\Components\TextInput::make('default_grace_days')
                            ->label('Default Grace Period (Days)')
                            ->numeric()
                            ->default(2)
                            ->required(),
                        Forms\Components\Textarea::make('invoice_footer')
                            ->label('Invoice Note / Footer Disclaimer')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function submit(): void
    {
        Notification::make()
            ->title('System Settings Saved Successfully')
            ->success()
            ->send();
    }
}
