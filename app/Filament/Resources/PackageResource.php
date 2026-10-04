<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PackageResource\Pages;
use App\Models\Package;
use App\Models\Router;
use App\Services\MikrotikService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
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

        return $user->hasMenuPermission('subscribers') || $user->hasActionPermission('change_package');
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->isMainPop() ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->isMainPop() ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return Auth::user()?->isMainPop() ?? false;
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
                        Forms\Components\TextInput::make('price')
                            ->label('Monthly Price')
                            ->required()
                            ->numeric()
                            ->prefix('৳'),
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
                Tables\Columns\TextColumn::make('price')
                    ->label('Monthly Rate')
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
