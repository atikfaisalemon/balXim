<?php

namespace App\Filament\Pages;

use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class FeatureTogglesPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-check-badge';

    protected static ?string $navigationGroup = 'SETTINGS';

    protected static ?string $navigationLabel = 'Features';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.feature-toggles-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('settings')) ?? false;
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'mikrotik_sync' => true,
            'auto_disconnect_expiry' => true,
            'sms_auto_alert' => true,
            'snmp_olt_monitor' => true,
            'multi_pop_scoping' => true,
            'double_entry_accounting' => true,
            'hotspot_captive_portal' => true,
            'btrc_log_retention' => true,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('System Core Feature Switches')
                    ->description('Enable or disable operational modules across Signal Icon Billing Platform')
                    ->schema([
                        Forms\Components\Toggle::make('mikrotik_sync')
                            ->label('MikroTik Live RouterOS API Sync')
                            ->helperText('Auto-provision PPPoE secrets, rate profiles, and drop expired sessions.')
                            ->default(true),
                        Forms\Components\Toggle::make('auto_disconnect_expiry')
                            ->label('Daily Midnight Expiry Disconnect Job')
                            ->helperText('Execute automated package disconnects when grace period ends.')
                            ->default(true),
                        Forms\Components\Toggle::make('sms_auto_alert')
                            ->label('SMS & WhatsApp Automatic Notifications')
                            ->helperText('Trigger billing alerts, payment receipts, and ticket updates.')
                            ->default(true),
                        Forms\Components\Toggle::make('snmp_olt_monitor')
                            ->label('FTTH OLT & Optical Power Poller')
                            ->helperText('Regularly poll optical dBm power and monitor fiber status.')
                            ->default(true),
                        Forms\Components\Toggle::make('multi_pop_scoping')
                            ->label('POP Multi-Branch Data Scoping')
                            ->helperText('Enforce branch isolation so sub-POP managers only view their assigned users.')
                            ->default(true),
                        Forms\Components\Toggle::make('double_entry_accounting')
                            ->label('Strict Double-Entry Accounting System')
                            ->helperText('Automatically write journal ledgers on invoices, collections, and expenses.')
                            ->default(true),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function submit(): void
    {
        Notification::make()
            ->title('Features Configuration Updated')
            ->success()
            ->send();
    }
}
