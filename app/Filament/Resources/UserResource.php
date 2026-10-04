<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\Pop;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'USERS';

    protected static ?string $navigationLabel = 'List Users';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('users')) ?? false;
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('users')) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('users')) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('users')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user && ! $user->isMainPop()) {
            $query->where('pop_id', $user->pop_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        $districts = [
            'Bagerhat' => 'Bagerhat', 'Bandarban' => 'Bandarban', 'Barguna' => 'Barguna',
            'Barisal' => 'Barisal', 'Bhola' => 'Bhola', 'Bogura' => 'Bogura',
            'Brahmanbaria' => 'Brahmanbaria', 'Chandpur' => 'Chandpur', 'Chapainawabganj' => 'Chapainawabganj',
            'Chattogram' => 'Chattogram', 'Chuadanga' => 'Chuadanga', 'Comilla' => 'Comilla',
            'Cox\'s Bazar' => 'Cox\'s Bazar', 'Dhaka' => 'Dhaka', 'Dinajpur' => 'Dinajpur',
            'Faridpur' => 'Faridpur', 'Feni' => 'Feni', 'Gaibandha' => 'Gaibandha',
            'Gazipur' => 'Gazipur', 'Gopalganj' => 'Gopalganj', 'Habiganj' => 'Habiganj',
            'Jamalpur' => 'Jamalpur', 'Jashore' => 'Jashore', 'Jhalakathi' => 'Jhalakathi',
            'Jhenaidah' => 'Jhenaidah', 'Joypurhat' => 'Joypurhat', 'Khagrachhari' => 'Khagrachhari',
            'Khulna' => 'Khulna', 'Kishoreganj' => 'Kishoreganj', 'Kurigram' => 'Kurigram',
            'Kushtia' => 'Kushtia', 'Lakshmipur' => 'Lakshmipur', 'Lalmonirhat' => 'Lalmonirhat',
            'Madaripur' => 'Madaripur', 'Magura' => 'Magura', 'Manikganj' => 'Manikganj',
            'Meherpur' => 'Meherpur', 'Moulvibazar' => 'Moulvibazar', 'Munshiganj' => 'Munshiganj',
            'Mymensingh' => 'Mymensingh', 'Naogaon' => 'Naogaon', 'Narail' => 'Narail',
            'Narayanganj' => 'Narayanganj', 'Narsingdi' => 'Narsingdi', 'Natore' => 'Natore',
            'Netrokona' => 'Netrokona', 'Nilphamari' => 'Nilphamari', 'Noakhali' => 'Noakhali',
            'Pabna' => 'Pabna', 'Panchagarh' => 'Panchagarh', 'Patuakhali' => 'Patuakhali',
            'Pirojpur' => 'Pirojpur', 'Rajbari' => 'Rajbari', 'Rajshahi' => 'Rajshahi',
            'Rangamati' => 'Rangamati', 'Rangpur' => 'Rangpur', 'Satkhira' => 'Satkhira',
            'Shariatpur' => 'Shariatpur', 'Sherpur' => 'Sherpur', 'Sirajganj' => 'Sirajganj',
            'Sunamganj' => 'Sunamganj', 'Sylhet' => 'Sylhet', 'Tangail' => 'Tangail',
            'Thakurgaon' => 'Thakurgaon',
        ];

        return $form
            ->schema([
                Forms\Components\Section::make('Identity & Role')
                    ->description('Full name, role, login ID, and assigned POP')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Full Name')
                            ->placeholder('e.g. Md Firoz, Durjoy Basak')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('username')
                            ->label('Login Username / ID')
                            ->placeholder('e.g. firoz@signalicon')
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('Email Address')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\Select::make('role')
                            ->label('User Role')
                            ->options(User::ROLES)
                            ->default('Operations')
                            ->searchable()
                            ->required(),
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
                                'deactivated' => 'Deactivated',
                            ])
                            ->default('active')
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Credentials & Security')
                    ->description('Login password, 2-Factor Authentication, and IP whitelist')
                    ->schema([
                        Forms\Components\TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create')
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                                if (filled($state)) {
                                    $set('plain_password_hint', $state);
                                }
                            })
                            ->live(onBlur: true),
                        Forms\Components\TextInput::make('plain_password_hint')
                            ->label('Password Peek / Hint')
                            ->helperText('Visible to administrators for fast support.'),
                        Forms\Components\Toggle::make('two_factor_enabled')
                            ->label('Two-Factor Authentication (2-FA)')
                            ->default(false)
                            ->helperText('Require security code for login verification.'),
                        Forms\Components\TagsInput::make('allowed_ips')
                            ->label('IP Whitelist / Restrictions')
                            ->placeholder('Add allowed IP address (e.g. 103.145.118.2)')
                            ->helperText('Leave empty to allow logins from any network.')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Employment & Compensation')
                    ->schema([
                        Forms\Components\TextInput::make('department')
                            ->label('Department')
                            ->placeholder('e.g. Operations, NOC, Accounts'),
                        Forms\Components\TextInput::make('designation')
                            ->label('Designation')
                            ->placeholder('e.g. Senior Network Engineer, Support Executive'),
                        Forms\Components\TextInput::make('salary')
                            ->label('Basic Salary (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0.00),
                        Forms\Components\TextInput::make('cash_group')
                            ->label('Cash Group (Grp)')
                            ->placeholder('e.g. CASH, BANK, PETTY')
                            ->default('CASH'),
                        Forms\Components\TextInput::make('mr_book_no')
                            ->label('Money Receipt (MR) Book Series')
                            ->placeholder('e.g. MR-2026-A'),
                        Forms\Components\TextInput::make('telegram_id')
                            ->label('Telegram User / Chat ID')
                            ->placeholder('e.g. 984521092'),
                    ])->columns(3),

                Forms\Components\Section::make('Contact & Location')
                    ->schema([
                        Forms\Components\TextInput::make('mobile')
                            ->label('Primary Mobile / Phone')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('mobile_2')
                            ->label('Alternate Mobile')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('contact_person')
                            ->label('Emergency Contact Person'),
                        Forms\Components\TextInput::make('contact_number')
                            ->label('Emergency Contact Phone'),
                        Forms\Components\TextInput::make('address')
                            ->label('Address Line 1')
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('address_2')
                            ->label('Address Line 2')
                            ->columnSpan(2),
                        Forms\Components\Select::make('district')
                            ->label('District')
                            ->options($districts)
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('thana')
                            ->label('Thana / Upazila'),
                        Forms\Components\TextInput::make('zip_code')
                            ->label('Postal / Zip Code'),
                    ])->columns(3),

                Forms\Components\Section::make('Access Permissions & Menus')
                    ->schema([
                        Forms\Components\CheckboxList::make('menu_permissions')
                            ->label('Menu / Link Permissions')
                            ->options(User::MENU_PERMISSIONS)
                            ->columns(3)
                            ->helperText('Select which navigation areas this user is permitted to view.'),
                        Forms\Components\CheckboxList::make('action_permissions')
                            ->label('Action & Operational Rights')
                            ->options(User::ACTION_PERMISSIONS)
                            ->columns(3)
                            ->helperText('Select operational abilities granted to this staff member.'),
                        Forms\Components\CheckboxList::make('account_heads')
                            ->label('Allowed Accounts / Cash Collection Heads')
                            ->options(User::ACCOUNT_HEADS)
                            ->columns(2)
                            ->helperText('Financial ledgers this operator can record collections to.'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Administrator Notes')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (User $record): string => $record->designation ? "{$record->designation} ({$record->department})" : ($record->department ?? '')),
                Tables\Columns\TextColumn::make('username')
                    ->label('Username')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable()
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('role')
                    ->label('ROLE')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Operations' => 'info',
                        'ACCOUNTS' => 'success',
                        'NOC' => 'warning',
                        'SUPPORT' => 'primary',
                        'HR & Admin' => 'secondary',
                        default => 'gray',
                    })
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'deactivated' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('mobile')
                    ->label('Mobile')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\IconColumn::make('two_factor_enabled')
                    ->label('2-FA')
                    ->boolean(),
                Tables\Columns\TextColumn::make('salary')
                    ->label('Salary')
                    ->money('BDT')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('cash_group')
                    ->label('Grp')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('pop.name')
                    ->label('POP')
                    ->badge()
                    ->color('warning')
                    ->sortable(),
                Tables\Columns\TextColumn::make('district')
                    ->label('Address')
                    ->formatStateUsing(fn (User $record): string => $record->thana ? "{$record->thana}, {$record->district}" : ($record->district ?? 'N/A'))
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->options(User::ROLES),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'deactivated' => 'Deactivated',
                    ]),
                Tables\Filters\SelectFilter::make('pop_id')
                    ->label('POP')
                    ->relationship('pop', 'name'),
            ])
            ->actions([
                Tables\Actions\Action::make('loginAsUser')
                    ->label('Login')
                    ->icon('heroicon-s-arrow-right-on-rectangle')
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->tooltip('Login as this User')
                    ->url(fn (User $record): string => route('user.impersonate', $record))
                    ->visible(fn (User $record): bool => $record->id !== Auth::id() && ((Auth::user()?->isMainPop() ?? false) || session()->has('impersonated_from_admin_id'))),

                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()->label('View User Dossier'),

                    // 1. Reset Password
                    Tables\Actions\Action::make('resetPassword')
                        ->label('Reset Password')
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
                        ->action(function (User $record, array $data) {
                            $record->update([
                                'password' => Hash::make($data['new_password']),
                                'plain_password_hint' => $data['new_password'],
                            ]);

                            Notification::make()
                                ->title('Password Reset')
                                ->body("Password for {$record->name} successfully updated.")
                                ->success()
                                ->send();
                        }),

                    // 2. View Password
                    Tables\Actions\Action::make('viewPassword')
                        ->label('View Password')
                        ->icon('heroicon-o-eye')
                        ->color('gray')
                        ->modalHeading(fn (User $record) => "Login Credentials: {$record->name}")
                        ->modalDescription(fn (User $record) => 'Username: '.($record->username ?? $record->email).' | Password: '.($record->plain_password_hint ?? 'Hashed / Encrypted')),

                    // 3. Allowed IPs / IP Whitelist
                    Tables\Actions\Action::make('allowedIps')
                        ->label('IP Restrictions')
                        ->icon('heroicon-o-globe-alt')
                        ->color('info')
                        ->form([
                            Forms\Components\TagsInput::make('allowed_ips')
                                ->label('Whitelisted IP Addresses')
                                ->placeholder('e.g. 103.145.118.2, 192.168.1.50')
                                ->default(fn (User $record) => $record->allowed_ips ?? [])
                                ->helperText('Leave empty to allow logins from any network location.'),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['allowed_ips' => $data['allowed_ips'] ?? []]);

                            Notification::make()->title('IP Restrictions Updated')->success()->send();
                        }),

                    // 4. Menu Permissions
                    Tables\Actions\Action::make('menuPermissions')
                        ->label('Menu Permissions')
                        ->icon('heroicon-o-bars-3')
                        ->color('primary')
                        ->form([
                            Forms\Components\CheckboxList::make('menu_permissions')
                                ->label('Allowed Navigation Menus')
                                ->options(User::MENU_PERMISSIONS)
                                ->default(fn (User $record) => $record->menu_permissions ?? [])
                                ->columns(2),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['menu_permissions' => $data['menu_permissions'] ?? []]);

                            Notification::make()->title('Menu Permissions Saved')->success()->send();
                        }),

                    // 5. Action Permissions
                    Tables\Actions\Action::make('actionPermissions')
                        ->label('Action Permissions')
                        ->icon('heroicon-o-shield-check')
                        ->color('warning')
                        ->form([
                            Forms\Components\CheckboxList::make('action_permissions')
                                ->label('Operational Action Rights')
                                ->options(User::ACTION_PERMISSIONS)
                                ->default(fn (User $record) => $record->action_permissions ?? [])
                                ->columns(2),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['action_permissions' => $data['action_permissions'] ?? []]);

                            Notification::make()->title('Action Permissions Saved')->success()->send();
                        }),

                    // 6. Account Heads
                    Tables\Actions\Action::make('accountHeads')
                        ->label('Allowed Accounts Head')
                        ->icon('heroicon-o-book-open')
                        ->color('success')
                        ->form([
                            Forms\Components\CheckboxList::make('account_heads')
                                ->label('Permitted Collection Heads')
                                ->options(User::ACCOUNT_HEADS)
                                ->default(fn (User $record) => $record->account_heads ?? [])
                                ->columns(2),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['account_heads' => $data['account_heads'] ?? []]);

                            Notification::make()->title('Accounts Head Saved')->success()->send();
                        }),

                    // 7. Change Role
                    Tables\Actions\Action::make('changeRole')
                        ->label('Change Role')
                        ->icon('heroicon-o-user')
                        ->color('info')
                        ->form([
                            Forms\Components\Select::make('role')
                                ->label('Select Role')
                                ->options(User::ROLES)
                                ->default(fn (User $record) => $record->role)
                                ->required(),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['role' => $data['role']]);

                            Notification::make()->title('Role Updated')->success()->send();
                        }),

                    // 8. Money Receipt Book Allocation
                    Tables\Actions\Action::make('mrBook')
                        ->label('MR Book Allocation')
                        ->icon('heroicon-o-ticket')
                        ->color('gray')
                        ->form([
                            Forms\Components\TextInput::make('mr_book_no')
                                ->label('Allocated Receipt Book #')
                                ->default(fn (User $record) => $record->mr_book_no)
                                ->placeholder('e.g. MR-2026-B01'),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update(['mr_book_no' => $data['mr_book_no']]);

                            Notification::make()->title('MR Book Saved')->success()->send();
                        }),

                    // 9. Activate / Deactivate Toggle
                    Tables\Actions\Action::make('toggleStatus')
                        ->label(fn (User $record): string => $record->status === 'active' ? 'Deactivate User' : 'Activate User')
                        ->icon('heroicon-o-power')
                        ->color(fn (User $record): string => $record->status === 'active' ? 'danger' : 'success')
                        ->requiresConfirmation()
                        ->modalHeading(fn (User $record): string => ($record->status === 'active' ? 'Deactivate ' : 'Activate ').$record->name)
                        ->modalDescription('Deactivated users cannot log into the billing portal.')
                        ->action(function (User $record) {
                            $record->toggleStatus();

                            Notification::make()
                                ->title('Status Updated')
                                ->body("{$record->name} is now {$record->status}.")
                                ->success()
                                ->send();
                        }),

                    // 10. Copy Settings From Another User
                    Tables\Actions\Action::make('copySettings')
                        ->label('Copy Settings From')
                        ->icon('heroicon-o-document-duplicate')
                        ->color('gray')
                        ->form([
                            Forms\Components\Select::make('source_user_id')
                                ->label('Select Source User to Copy From')
                                ->options(fn (User $record) => User::where('id', '!=', $record->id)->pluck('name', 'id'))
                                ->searchable()
                                ->required()
                                ->helperText('This will copy the selected user\'s Role, Cash Group, IP Restrictions, Menu Permissions, and Action Permissions.'),
                        ])
                        ->action(function (User $record, array $data) {
                            $sourceUser = User::findOrFail($data['source_user_id']);
                            $record->copySettingsFrom($sourceUser);

                            Notification::make()
                                ->title('Settings Copied')
                                ->body("Settings from {$sourceUser->name} successfully copied to {$record->name}.")
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->recordAction(Tables\Actions\ViewAction::class)
            ->recordUrl(fn (User $record): string => Pages\ViewUser::getUrl(['record' => $record]))
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
