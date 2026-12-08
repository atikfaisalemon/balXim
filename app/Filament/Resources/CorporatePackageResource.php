<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CorporatePackageResource\Pages;
use App\Models\CorporatePackage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CorporatePackageResource extends Resource
{
    protected static ?string $model = CorporatePackage::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'CORPORATE';

    protected static ?string $navigationLabel = 'Corporate Packages';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return Auth::user()?->isMainPop() ?? false;
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->isMainPop() && Auth::user()->hasActionPermission('manage_corporate_packages');
    }

    public static function canEdit(Model $record): bool
    {
        return static::canCreate();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canCreate();
    }

    public static function canDeleteAny(): bool
    {
        return static::canCreate();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Plan Name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('bandwidth_cir')
                    ->label('Bandwidth / CIR Guarantee')
                    ->placeholder('e.g. 20 Mbps 1:1')
                    ->required()
                    ->maxLength(100),
                Forms\Components\Select::make('rate_type')
                    ->label('Rate Type')
                    ->options([
                        'Monthly' => 'Monthly Flat',
                        'Burstable' => 'Burstable 95th Percentile',
                        'Per Mbps' => 'Per Mbps Dedicated',
                    ])
                    ->default('Monthly')
                    ->required(),
                Forms\Components\TextInput::make('price')
                    ->label('Plan Rate / Price (BDT)')
                    ->numeric()
                    ->prefix('৳')
                    ->required(),
                Forms\Components\TextInput::make('unit')
                    ->label('Unit')
                    ->default('Mbps')
                    ->required(),
                Forms\Components\TextInput::make('frequency')
                    ->label('Frequency')
                    ->default('Monthly')
                    ->required(),
                Forms\Components\Textarea::make('remarks')
                    ->label('Remarks / SLA Notes')
                    ->rows(2)
                    ->columnSpanFull(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Plan Name')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('bandwidth_cir')
                    ->label('Bandwidth CIR')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('rate_type')
                    ->label('Rate Type'),
                Tables\Columns\TextColumn::make('price')
                    ->label('Price')
                    ->money('BDT')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('unit')
                    ->label('Unit'),
                Tables\Columns\TextColumn::make('frequency')
                    ->label('Frequency'),
                Tables\Columns\TextColumn::make('remarks')
                    ->label('Remarks')
                    ->limit(30)
                    ->default('-'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean(),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCorporatePackages::route('/'),
        ];
    }
}
