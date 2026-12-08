<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OpticalPowerRulesResource\Pages;
use App\Models\OpticalPowerRule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class OpticalPowerRulesResource extends Resource
{
    protected static ?string $model = OpticalPowerRule::class;

    protected static ?string $navigationIcon = 'heroicon-o-swatch';

    protected static ?string $navigationGroup = 'FTTH';

    protected static ?string $navigationLabel = 'Color Rules';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return (Auth::user()?->hasPopPermission('manage_olts') || Auth::user()?->hasMenuPermission('olt_sw')) ?? false;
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
                Forms\Components\TextInput::make('rule_name')
                    ->label('Rule Label')
                    ->maxLength(255),
                Forms\Components\TextInput::make('high_power')
                    ->label('High Power (dBm)')
                    ->numeric()
                    ->step(0.001)
                    ->required(),
                Forms\Components\TextInput::make('low_power')
                    ->label('Low Power (dBm)')
                    ->numeric()
                    ->step(0.001)
                    ->required(),
                Forms\Components\Select::make('color_code')
                    ->label('Status Color')
                    ->options([
                        'green' => 'Green (Optimal)',
                        'orange' => 'Orange (Warning / High Attenuation)',
                        'red' => 'Red (Critical Loss / LOS)',
                        'yellow' => 'Yellow',
                    ])
                    ->default('green')
                    ->required(),
                Forms\Components\TextInput::make('remarks')
                    ->label('Remarks / Criteria')
                    ->maxLength(255),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active Rule')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('ID')->sortable(),
                Tables\Columns\TextColumn::make('high_power')->label('High Power (dBm)')->sortable(),
                Tables\Columns\TextColumn::make('low_power')->label('Low Power (dBm)')->sortable(),
                Tables\Columns\BadgeColumn::make('color_code')
                    ->label('Status Color')
                    ->colors([
                        'success' => 'green',
                        'warning' => 'orange',
                        'danger' => 'red',
                    ])
                    ->formatStateUsing(fn ($state) => strtoupper((string) $state)),
                Tables\Columns\TextColumn::make('rule_name')->label('Rule Description')->default('-'),
                Tables\Columns\IconColumn::make('is_active')->label('Status')->boolean(),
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
            'index' => Pages\ListOpticalPowerRules::route('/'),
        ];
    }
}
