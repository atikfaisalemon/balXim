<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PopResource\Pages;
use App\Models\Pop;
use App\Models\Router;
use App\Models\User;
use App\Models\Zone;
use App\Services\MikrotikService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PopResource extends Resource
{
    protected static ?string $model = Pop::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'POP';

    protected static ?int $navigationSort = 6;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('pop')) ?? false;
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('pop')) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('pop')) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return (Auth::user()?->isMainPop() ?? true) && ! $record->is_main;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('POP Identity & Structure')
                    ->description('Configure authentic maXim POP configuration and network hierarchy.')
                    ->schema([
                        Forms\Components\Select::make('zone_id')
                            ->label('POP Owner')
                            ->placeholder('Myself (Signal Icon)')
                            ->relationship('zone', 'name')
                            ->searchable()
                            ->preload()
                            ->helperText('Select Zone owner or leave blank for Myself (Signal Icon Central HQ).'),

                        Forms\Components\TextInput::make('name')
                            ->label('POP / AREA Name')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('e.g. ALADIPUR_POP, Main_POP'),

                        Forms\Components\TextInput::make('customer_prefix')
                            ->label('Customer ID Prefix')
                            ->maxLength(4)
                            ->placeholder('e.g. MAIN, ALAD')
                            ->helperText('Max 4 characters prefix assigned to customer IDs in this POP.'),

                        Forms\Components\Select::make('parent_id')
                            ->label('Parent AREA')
                            ->placeholder('None (Top-Level)')
                            ->options(fn (?Pop $record) => Pop::query()
                                ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                                ->pluck('name', 'id'))
                            ->searchable()
                            ->preload(),

                        Forms\Components\Select::make('pop_type')
                            ->label('POP Type')
                            ->options(Pop::POP_TYPES)
                            ->default('pop')
                            ->required(),

                        Forms\Components\Select::make('mac_require')
                            ->label('User MAC Required?')
                            ->options([
                                1 => 'YES (default)',
                                0 => 'NO',
                            ])
                            ->default(1),

                        Forms\Components\Select::make('mac_auth')
                            ->label('MAC Auth')
                            ->options([
                                1 => 'YES (default)',
                                0 => 'NO',
                            ])
                            ->default(0),

                        Forms\Components\Select::make('uplink_type')
                            ->label('Uplink Type')
                            ->options([
                                'cat5' => 'Cat-5',
                                'opticfiber' => 'Optical Fiber',
                            ])
                            ->placeholder('Select Uplink Type'),

                        Forms\Components\Select::make('core_color')
                            ->label('Core Color')
                            ->options(Pop::CORE_COLORS)
                            ->placeholder('Select Fiber Core Color'),

                        Forms\Components\TextInput::make('uplink_length')
                            ->label('Uplink Length')
                            ->numeric()
                            ->suffix('m')
                            ->placeholder('Length in meters'),

                        Forms\Components\TextInput::make('latitude')
                            ->label('Latitude')
                            ->maxLength(30)
                            ->placeholder('e.g. 23.8103'),

                        Forms\Components\TextInput::make('longitude')
                            ->label('Longitude')
                            ->maxLength(30)
                            ->placeholder('e.g. 90.4125'),

                        Forms\Components\TextInput::make('address')
                            ->label('Address')
                            ->maxLength(255)
                            ->placeholder('Physical location / address of the POP')
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('remarks')
                            ->label('Remarks')
                            ->maxLength(255)
                            ->placeholder('Additional notes / remarks')
                            ->columnSpanFull(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Active Status')
                            ->default(true),

                        Forms\Components\Toggle::make('enable_expiry')
                            ->label('Enable Expiry')
                            ->default(true)
                            ->helperText('When enabled, expired customers of this POP will not be able to use internet.'),

                        Forms\Components\Toggle::make('is_store')
                            ->label('Create Store')
                            ->live()
                            ->default(false),

                        Forms\Components\TextInput::make('store_name')
                            ->label('Store Name')
                            ->visible(fn (Forms\Get $get): bool => (bool) $get('is_store'))
                            ->placeholder('Enter inventory store name'),
                    ])->columns(2),

                Forms\Components\Section::make('Assignments & Identification')
                    ->collapsed()
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Unique System Code')
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->placeholder('Auto-generated if blank'),

                        Forms\Components\Select::make('router_id')
                            ->label('Assigned Router')
                            ->relationship('router', 'name')
                            ->searchable()
                            ->preload(),

                        Forms\Components\Select::make('manager_id')
                            ->label('Assigned Manager')
                            ->relationship('manager', 'name')
                            ->searchable()
                            ->preload(),

                        Forms\Components\Toggle::make('is_main')
                            ->label('Designate as Main POP (Central HQ)')
                            ->helperText(fn (?Pop $record): string => $record && $record->is_main
                                ? 'This is the active Main POP. Exactly one Main POP exists in the system. Designating another POP will transfer Main POP rights.'
                                : 'Designating this POP as Main POP will grant full HQ rights and automatically demote the current Main POP.')
                            ->disabled(fn (?Pop $record): bool => (bool) ($record && $record->is_main && Pop::where('is_main', true)->count() <= 1))
                            ->live(),

                        Forms\Components\CheckboxList::make('permissions')
                            ->label('Allowed Module Operations')
                            ->options(Pop::PERMISSIONS)
                            ->visible(fn (Forms\Get $get): bool => ! $get('is_main'))
                            ->columns(2)
                            ->bulkToggleable(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('owner_label')
                    ->label('POP Owner')
                    ->weight('bold')
                    ->color(fn (Pop $record): string => $record->is_active ? 'primary' : 'danger')
                    ->searchable(query: function ($query, string $search) {
                        return $query->whereHas('zone', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('POP Name')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Pop $record): ?string => $record->customer_prefix ? "Prefix: {$record->customer_prefix}" : null),

                Tables\Columns\TextColumn::make('is_main')
                    ->label('Role')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->formatStateUsing(fn (bool $state): string => $state ? '★ Main POP' : 'Branch POP'),

                Tables\Columns\TextColumn::make('router_label')
                    ->label('IP')
                    ->badge(false)
                    ->color(fn (Pop $record): string => $record->router_id ? 'info' : 'gray'),

                Tables\Columns\TextColumn::make('manager')
                    ->label('Manager')
                    ->formatStateUsing(fn (Pop $record): string => $record->manager?->name ?? $record->manager_name ?? '-')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('mac_auth')
                    ->label('MAC Auth')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off'),

                Tables\Columns\TextColumn::make('address')
                    ->label('Address')
                    ->limit(25)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('parent.name')
                    ->label('Parent')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('pop_type')
                    ->label('Type')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => Pop::POP_TYPES[$state] ?? strtoupper((string) $state)),

                Tables\Columns\TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Active' : 'Inactive'),

                Tables\Columns\TextColumn::make('customer_prefix')
                    ->label('Prefix')
                    ->badge()
                    ->color('warning')
                    ->placeholder('-'),

                Tables\Columns\ToggleColumn::make('enable_expiry')
                    ->label('Enable Expiry')
                    ->tooltip('When Enabled, Expired Customers of this POP will not be able to use internet.'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('zone_id')
                    ->label('POP Owner')
                    ->options(fn () => Zone::pluck('name', 'id')->prepend('Signal Icon (HQ)', '0'))
                    ->query(function ($query, array $data) {
                        if (isset($data['value'])) {
                            if ($data['value'] === '0') {
                                $query->whereNull('zone_id');
                            } else {
                                $query->where('zone_id', $data['value']);
                            }
                        }
                    }),

                Tables\Filters\SelectFilter::make('pop_type')
                    ->label('POP Type')
                    ->options(Pop::POP_TYPES),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active Status'),
            ])
            ->actions([
                Tables\Actions\Action::make('loginToZone')
                    ->label('Zone Login')
                    ->icon('heroicon-s-arrow-right-on-rectangle')
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->tooltip('Login directly into this POP\'s Zone')
                    ->url(fn (Pop $record): ?string => ($record->zone ?? $record->zones()->first()) ? route('zone.login', $record->zone ?? $record->zones()->first()) : null)
                    ->visible(fn (Pop $record): bool => ! $record->is_main && ($record->zone !== null || $record->zones()->exists()) && ((Auth::user()?->isMainPop() ?? false) || session()->has('impersonated_from_admin_id'))),

                Tables\Actions\Action::make('assign_router')
                    ->label('Edit Router')
                    ->icon('heroicon-o-server-stack')
                    ->color('primary')
                    ->form([
                        Forms\Components\Select::make('router_id')
                            ->label('Assign Router / BRAS')
                            ->options(Router::all()->mapWithKeys(fn ($r) => [$r->id => "{$r->name} [{$r->ip_address}]"]))
                            ->default(fn (Pop $record) => $record->router_id)
                            ->required()
                            ->searchable(),
                    ])
                    ->action(function (Pop $record, array $data): void {
                        $record->update(['router_id' => $data['router_id']]);
                        Notification::make()
                            ->title('Router Assigned')
                            ->body("Assigned Router to POP {$record->name}.")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('sync2mik')
                    ->label('Sync MikroTik')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->tooltip('Sync POP to MikroTik Router')
                    ->action(function (Pop $record): void {
                        if (! $record->router) {
                            Notification::make()
                                ->title('No Router Assigned')
                                ->body('Please assign a router to this POP before syncing.')
                                ->warning()
                                ->send();

                            return;
                        }

                        try {
                            $service = app(MikrotikService::class);
                            $result = $service->testConnection($record->router);

                            if ($result['success'] ?? false) {
                                Notification::make()
                                    ->title('MikroTik Synced')
                                    ->body("Successfully synced with {$record->router->name} ({$record->router->ip_address}).")
                                    ->success()
                                    ->send();
                            } else {
                                throw new \Exception($result['message'] ?? 'Connection test failed.');
                            }
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Sync Failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Tables\Actions\Action::make('assign_manager')
                    ->label('Edit Manager')
                    ->icon('heroicon-o-user')
                    ->color('info')
                    ->form([
                        Forms\Components\Select::make('manager_id')
                            ->label('Assign POP Manager')
                            ->options(User::pluck('name', 'id'))
                            ->default(fn (Pop $record) => $record->manager_id)
                            ->searchable()
                            ->preload(),
                    ])
                    ->action(function (Pop $record, array $data): void {
                        $user = User::find($data['manager_id']);
                        $record->update([
                            'manager_id' => $data['manager_id'],
                            'manager_name' => $user?->name,
                        ]);

                        Notification::make()
                            ->title('Manager Assigned')
                            ->body("Assigned {$user?->name} as manager of {$record->name}.")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Pop $record): bool => ! $record->is_main),
            ])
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
            'index' => Pages\ListPops::route('/'),
            'create' => Pages\CreatePop::route('/create'),
            'edit' => Pages\EditPop::route('/{record}/edit'),
        ];
    }
}
