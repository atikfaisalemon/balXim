<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PackageResource\Pages;
use App\Models\Package;
use App\Models\Router;
use App\Services\MikrotikService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PackageResource extends Resource
{
    protected static ?string $model = Package::class;

    protected static ?string $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'Packages';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->isMainPop()) {
            return true;
        }

        return $user->hasZoneMenuLinkPermission('customer_packages', $user->hasActionPermission('change_package'));
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user && ! $user->isMainPop()) {
            $zone = $user->operatorZone();

            return $zone ? $query->availableForZone($zone) : $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('create_package');
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('edit_package');
    }

    private static function canEditRate(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('edit_package_rate');
    }

    private static function monthlyPriceInput(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('price')
            ->label('Monthly Price')
            ->numeric()
            ->minValue(0)
            ->maxValue(99999999.99)
            ->rules(['decimal:0,2'])
            ->required()
            ->prefix('৳');
    }

    public static function canDelete(Model $record): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('delete_package');
    }

    public static function canDeleteAny(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('delete_package');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Package Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Package Name')
                            ->placeholder('e.g. 10 Mbps Ultra')
                            ->required()
                            ->maxLength(255),
                        static::monthlyPriceInput()
                            ->disabled(fn (string $operation): bool => $operation === 'edit' && ! static::canEditRate()),
                        Forms\Components\TextInput::make('download_speed')
                            ->label('Download Speed')
                            ->placeholder('e.g. 10M or 20M')
                            ->required(),
                        Forms\Components\TextInput::make('upload_speed')
                            ->label('Upload Speed')
                            ->placeholder('e.g. 10M or 20M')
                            ->required(),
                        Forms\Components\TextInput::make('mikrotik_profile')
                            ->label('MikroTik Profile Name')
                            ->helperText('Exact name of PPP Profile configured on MikroTik (e.g. 500-TK, 600-TK, 1000-TK, 400-TK)')
                            ->placeholder('e.g. 500-TK')
                            ->datalist(function () {
                                $router = Router::where('is_active', true)->first();
                                if ($router) {
                                    try {
                                        return app(MikrotikService::class)->getProfiles($router);
                                    } catch (\Throwable $e) {
                                        return ['default', '500-TK', '600-TK', '1000-TK', '400-TK'];
                                    }
                                }

                                return ['default', '500-TK', '600-TK', '1000-TK', '400-TK'];
                            })
                            ->required(),
                        Forms\Components\TextInput::make('validity_days')
                            ->label('Validity (Days)')
                            ->required()
                            ->numeric()
                            ->default(30),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active / Sellable')
                            ->default(true),
                        Forms\Components\Textarea::make('description')
                            ->label('Plan Description')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Plan Name')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('own_rate')
                    ->label('Own Rate (Wholesale)')
                    ->visible(fn (): bool => Auth::user() !== null && ! Auth::user()->isMainPop())
                    ->state(function (Package $record): string {
                        $zone = Auth::user()?->operatorZone();
                        $rate = $zone?->packageRates()->where('package_id', $record->id)->value('custom_price');

                        return $rate !== null ? '৳'.number_format((float) $rate, 2) : '—';
                    })
                    ->badge()
                    ->color('warning'),
                Tables\Columns\TextColumn::make('price')
                    ->label(fn (): string => Auth::user() && ! Auth::user()->isMainPop() ? 'Customer Rate (Retail)' : 'Monthly Rate')
                    ->money('BDT')
                    ->sortable(),
                Tables\Columns\TextColumn::make('download_speed')
                    ->label('Download')
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('upload_speed')
                    ->label('Upload')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('mikrotik_profile')
                    ->label('MikroTik Profile')
                    ->searchable(),
                Tables\Columns\TextColumn::make('subscribers_count')
                    ->label('Active Users')
                    ->counts('subscribers')
                    ->badge()
                    ->color('success'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('editPackageRate')
                    ->label('Edit Package Rate')
                    ->icon('heroicon-o-currency-bangladeshi')
                    ->authorize(fn (): bool => static::canEditRate())
                    ->fillForm(fn (Package $record): array => ['price' => $record->price])
                    ->form([static::monthlyPriceInput()])
                    ->action(function (Package $record, array $data): void {
                        $record->update(['price' => $data['price']]);

                        Notification::make()->title('Package Rate Updated')->success()->send();
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPackages::route('/'),
            'create' => Pages\CreatePackage::route('/create'),
            'edit' => Pages\EditPackage::route('/{record}/edit'),
        ];
    }
}
