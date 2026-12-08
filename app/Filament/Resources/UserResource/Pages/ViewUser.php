<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Infolists\Components\Fieldset;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('toggleStatus')
                ->authorize(fn (User $record): bool => UserResource::canToggleStaffStatus($record))
                ->label(fn (User $record): string => $record->status === 'active' ? 'Deactivate User' : 'Activate User')
                ->icon('heroicon-o-power')
                ->color(fn (User $record): string => $record->status === 'active' ? 'danger' : 'success')
                ->requiresConfirmation()
                ->action(function (User $record) {
                    $record->toggleStatus();
                    Notification::make()->title('Status Changed')->body("{$record->name} is now {$record->status}.")->success()->send();
                }),
            Actions\EditAction::make(),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Staff Identity & Role')
                    ->icon('heroicon-o-identification')
                    ->schema([
                        TextEntry::make('name')->label('Full Name')->weight('bold'),
                        TextEntry::make('username')->label('Login Username / ID')->badge()->color('primary')->placeholder('N/A'),
                        TextEntry::make('email')->label('Email Address')->copyable(),
                        TextEntry::make('role')
                            ->label('Role')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'Operations' => 'info',
                                'ACCOUNTS' => 'success',
                                'NOC' => 'warning',
                                'SUPPORT' => 'primary',
                                'HR & Admin' => 'secondary',
                                default => 'gray',
                            }),
                        TextEntry::make('status')
                            ->label('Account Status')
                            ->badge()
                            ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger'),
                        TextEntry::make('pop.name')->label('Assigned POP')->badge()->color('warning')->placeholder('HQ Main POP'),
                        IconEntry::make('two_factor_enabled')->label('2-FA Enabled')->state(fn (User $record): bool => $record->usesTwoFactorAuthentication())->boolean(),
                    ])->columns(4),

                Section::make('Contact & Communication')
                    ->icon('heroicon-o-phone')
                    ->schema([
                        TextEntry::make('mobile')->label('Primary Mobile')->placeholder('N/A'),
                        TextEntry::make('mobile_2')->label('Alternate Mobile')->placeholder('N/A'),
                        TextEntry::make('telegram_id')->label('Telegram ID')->placeholder('N/A'),
                        TextEntry::make('contact_person')->label('Emergency Contact')->placeholder('N/A'),
                        TextEntry::make('contact_number')->label('Emergency Phone')->placeholder('N/A'),
                    ])->columns(3),

                Section::make('Employment & Financials')
                    ->icon('heroicon-o-briefcase')
                    ->schema([
                        TextEntry::make('department')->label('Department')->placeholder('N/A'),
                        TextEntry::make('designation')->label('Designation')->placeholder('N/A'),
                        TextEntry::make('salary')->label('Basic Salary')->money('BDT'),
                        TextEntry::make('cash_group')->label('Cash Collection Group (Grp)')->badge()->color('gray'),
                        TextEntry::make('mr_book_no')->label('Money Receipt Book #')->placeholder('Not allocated'),
                    ])->columns(3),

                Section::make('Address & Location')
                    ->icon('heroicon-o-map-pin')
                    ->schema([
                        TextEntry::make('address')->label('Address Line 1')->columnSpan(2)->placeholder('N/A'),
                        TextEntry::make('address_2')->label('Address Line 2')->columnSpan(2)->placeholder('N/A'),
                        TextEntry::make('district')->label('District')->placeholder('N/A'),
                        TextEntry::make('thana')->label('Thana / Upazila')->placeholder('N/A'),
                        TextEntry::make('zip_code')->label('Postal Code')->placeholder('N/A'),
                        TextEntry::make('country')->label('Country'),
                    ])->columns(3),

                Section::make('Access Control & IP Restrictions')
                    ->icon('heroicon-o-shield-check')
                    ->schema([
                        TextEntry::make('allowed_ips')
                            ->label('Whitelisted IP Addresses')
                            ->badge()
                            ->color('info')
                            ->placeholder('No IP restrictions (login allowed anywhere)'),
                        Fieldset::make('Permissions Summary')
                            ->schema([
                                TextEntry::make('menu_permissions')
                                    ->label('Granted Menus')
                                    ->badge()
                                    ->color('primary')
                                    ->formatStateUsing(fn (string $state): string => User::MENU_PERMISSIONS[$state] ?? $state)
                                    ->placeholder('Default POP Access'),
                                TextEntry::make('action_permissions')
                                    ->label('Granted Actions')
                                    ->badge()
                                    ->color('warning')
                                    ->formatStateUsing(fn (string $state): string => User::ACTION_PERMISSIONS[$state] ?? $state)
                                    ->placeholder('Default POP Rights'),
                                TextEntry::make('account_heads')
                                    ->label('Allowed Account Heads')
                                    ->badge()
                                    ->color('success')
                                    ->formatStateUsing(fn (string $state): string => User::ACCOUNT_HEADS[$state] ?? $state)
                                    ->placeholder('All Standard Heads'),
                            ])->columns(3),
                        TextEntry::make('notes')->label('Admin Notes')->placeholder('No notes recorded.')->columnSpanFull(),
                    ]),
            ]);
    }
}
