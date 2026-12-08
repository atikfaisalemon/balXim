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
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('pop')) ?? false;
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('add_pop');
    }

    public static function canCreateForZone(): bool
    {
        $user = Auth::user();

        return $user?->isMainPop() && $user->hasActionPermission('add_zone_pop') && ZoneResource::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('edit_pop');
    }

    public static function canDelete(Model $record): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('delete_pop') && ! $record->is_main;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user && ! $user->isMainPop()) {
            $zone = $user->operatorZone();
            if ($zone) {
                $query->whereIn('pops.id', $zone->customerPops()->select('id'));
            } else {
                $query->whereKey($user->pop_id);
            }
        }

        return $query;
    }

    public static function creationForm(Form $form, ?Zone $zone = null): Form
    {
        $yesNo = [1 => 'YES (default)', 0 => 'NO'];
        $uplinkTypes = ['cat5' => 'Cat-5', 'opticfiber' => 'Optical Fiber'];

        return $form->columns(1)->inlineLabel()->schema([
            Forms\Components\Placeholder::make('owner')
                ->label($zone ? 'Reseller' : 'Admin')
                ->content($zone?->name ?? 'Myself (Signal Icon)'),
            Forms\Components\TextInput::make('name')->label('POP/AREA Name')->rule('string')->required()->maxLength(100),
            Forms\Components\TextInput::make('address')->rule('string')->maxLength(255),
            Forms\Components\TextInput::make('remarks')->rule('string')->maxLength(255),
            Forms\Components\Select::make('parent_id')
                ->label('Parent AREA')
                ->options(fn (): array => static::parentPops($zone)->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->rule('integer'),
            Forms\Components\Select::make('pop_type')
                ->label('POP Type')->options(Pop::POP_TYPES)->in(array_keys(Pop::POP_TYPES))->required(),
            Forms\Components\Select::make('mac_require')
                ->label('User MAC Required?')->options($yesNo)->default('0')->rules(['boolean'])->required(),
            Forms\Components\Select::make('mac_auth')
                ->label('MAC Auth')->options($yesNo)->default('0')->rules(['boolean'])->required(),
            Forms\Components\Select::make('uplink_type')
                ->options($uplinkTypes)->in(array_keys($uplinkTypes)),
            Forms\Components\TextInput::make('latitude')->numeric()->minValue(-90)->maxValue(90),
            Forms\Components\TextInput::make('longitude')->numeric()->minValue(-180)->maxValue(180),
            Forms\Components\TextInput::make('uplink_length')
                ->numeric()->step('0.01')->minValue(0)->maxValue(999999.99)->rule('decimal:0,2')->suffix('m'),
            Forms\Components\Select::make('is_active')
                ->label('Status')->options([1 => 'YES', 0 => 'NO'])->default('1')->rules(['boolean'])->required(),
            Forms\Components\Select::make('core_color')
                ->label('Core Color')->options(Pop::CORE_COLORS)->in(array_keys(Pop::CORE_COLORS)),
            Forms\Components\Toggle::make('is_store')
                ->label('Create Store')->default(false)->live()->rules(['boolean'])
                ->helperText(fn (Forms\Get $get): ?string => $get('is_store') ? 'Create New Store' : null),
        ]);
    }

    public static function createOwnedPop(array $data, ?Zone $zone = null): Pop
    {
        abort_unless($zone === null ? static::canCreate() : static::canCreateForZone(), 403);

        return DB::transaction(function () use ($data, $zone): Pop {
            if ($zone) {
                $zone = ZoneResource::getEloquentQuery()->lockForUpdate()->findOrFail($zone->id);
            }

            if (filled($data['parent_id'] ?? null) && ! static::parentPops($zone)->whereKey($data['parent_id'])->exists()) {
                throw ValidationException::withMessages(['data.parent_id' => 'Select a parent POP from this owner.']);
            }

            $pop = Pop::create([
                ...Arr::only($data, [
                    'name', 'address', 'remarks', 'parent_id', 'pop_type', 'mac_require', 'mac_auth',
                    'uplink_type', 'latitude', 'longitude', 'uplink_length', 'is_active', 'core_color', 'is_store',
                ]),
                'code' => 'POP-'.Str::upper(Str::random(12)),
                'zone_id' => $zone?->id,
                'is_main' => false,
                'store_name' => ($data['is_store'] ?? false) ? $data['name'] : null,
            ]);

            if ($zone && $zone->refresh()->pop_id === $pop->id) {
                $zone->save();
            }

            return $pop;
        });
    }

    private static function parentPops(?Zone $zone): Builder
    {
        return $zone ? $zone->customerPops() : Pop::query()->whereNull('zone_id');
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
                    ->state(fn (Pop $record, Pages\ListPops $livewire): string => $livewire->zone?->name ?? $record->owner_label)
                    ->weight('bold')
                    ->color(fn (Pop $record): string => $record->is_active ? 'primary' : 'danger')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('zone', fn (Builder $zone) => $zone->whereLike('name', "%{$search}%"))
                            ->when(str_contains('signal icon', strtolower($search)),
                                fn (Builder $query): Builder => $query->orWhereNull('pops.zone_id'));
                    })
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                        ->orderBy(Zone::select('name')->whereColumn('zones.id', 'pops.zone_id'), $direction)),

                Tables\Columns\TextColumn::make('name')
                    ->label('POP Name')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Pop $record): ?string => $record->is_main ? '★ Main POP' : null),

                Tables\Columns\ViewColumn::make('router_label')
                    ->label('IP')
                    ->view('filament.resources.pop-resource.components.router-cell')
                    ->disabledClick(),

                Tables\Columns\TextColumn::make('manager.name')
                    ->label('Manager')
                    ->default(fn (Pop $record): ?string => $record->manager_name)
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('mac_auth')
                    ->label('MAC Auth')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off'),

                Tables\Columns\TextColumn::make('address')
                    ->label('Address')
                    ->limit(25)
                    ->searchable()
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
                    ->disabled(fn (): bool => ! static::canCreate())
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->tooltip('When Enabled, Expired Customers of this POP will not be able to use internet.'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('zone_id')
                    ->label('POP Owner')
                    ->placeholder('All owners')
                    ->options(fn () => Zone::orderBy('name')->pluck('name', 'id')->prepend('Signal Icon', '0'))
                    ->visible(fn (Pages\ListPops $livewire): bool => static::canCreate() && $livewire->zoneId === null)
                    ->query(function (Builder $query, array $data): Builder {
                        $owner = $data['value'] ?? null;

                        return match (true) {
                            $owner === '0' || $owner === 0 => $query->whereNull('pops.zone_id'),
                            is_int($owner) || (is_string($owner) && ctype_digit($owner)) => $query->where('pops.zone_id', $owner),
                            default => $query,
                        };
                    }),

                Tables\Filters\SelectFilter::make('pop_type')->label('POP Type')->options(Pop::POP_TYPES),
                Tables\Filters\TernaryFilter::make('is_active')->label('Status'),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->paginated([25, 50, 100, 200, 300, 'all'])
            ->defaultPaginationPageOption(25)
            ->defaultSort('name')
            ->emptyStateHeading('No POPs found')
            ->actionsColumnLabel('Actions')
            ->actions([Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('loginToZone')
                    ->authorize(fn (): bool => static::canCreate())
                    ->label('Zone Login')
                    ->icon('heroicon-s-arrow-right-on-rectangle')
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->tooltip('Login directly into this POP\'s Zone')
                    ->url(fn (Pop $record): ?string => ($record->zone ?? $record->zones()->first()) ? route('zone.login', $record->zone ?? $record->zones()->first()) : null)
                    ->visible(fn (Pop $record): bool => ! $record->is_main && ($record->zone !== null || $record->zones()->exists()) && (Auth::user()?->isMainPop() ?? false)),

                Tables\Actions\Action::make('assign_router')
                    ->authorize(fn (): bool => static::canCreate())
                    ->label('Edit Router')
                    ->icon('heroicon-o-server-stack')
                    ->color('primary')
                    ->modalHeading(fn (Pop $record): string => "Attach Router with POP {$record->name}")
                    ->modalDescription(fn (Pop $record): string => $record->router
                        ? "Current router: {$record->router_label}"
                        : 'No router assigned.')
                    ->modalSubmitActionLabel('Submit')
                    ->fillForm(fn (Pop $record): array => ['router_id' => $record->router_id])
                    ->form([
                        Forms\Components\Select::make('router_id')
                            ->label('Router')
                            ->options(fn (): array => Router::query()->orderBy('name')->get(['id', 'name', 'ip_address'])
                                ->mapWithKeys(fn (Router $router): array => [$router->id => "{$router->name} [{$router->ip_address}]"])->all())
                            ->required()
                            ->rule('integer')
                            ->exists(Router::class, 'id')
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
                    ->authorize(fn (): bool => static::canCreate())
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
                    ->authorize(fn (): bool => static::canCreate())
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
            ])->extraAttributes(['aria-label' => 'POP actions'])]);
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
            'zone' => Pages\ListPops::route('/zone/{zone}'),
            'edit' => Pages\EditPop::route('/{record}/edit'),
        ];
    }
}
