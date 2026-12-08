<?php

namespace App\Filament\Resources\ZoneResource\RelationManagers;

use App\Filament\Resources\ZoneResource;
use App\Models\ZonePackageRate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PackageRatesRelationManager extends RelationManager
{
    protected static string $relationship = 'packageRates';

    protected static ?string $title = 'Custom Package Rates (Wholesale / Reseller Pricing)';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('package_id')
                    ->label('Internet Package')
                    ->relationship('package', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\TextInput::make('custom_price')
                    ->label('Total Monthly Bill (৳)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(99999999.99)
                    ->step(0.01)
                    ->prefix('৳')
                    ->required()
                    ->helperText('Wholesale rate charged to this zone, including VAT.'),
                Forms\Components\TextInput::make('vat_percent')->label('VAT (%)')->numeric()->minValue(0)->maxValue(100)->step(0.01)->default(0)->required(),
                Forms\Components\TextInput::make('one_time_charge')->label('OTC (৳)')->numeric()->minValue(0)->maxValue(99999999.99)->step(0.01)->default(0)->required(),
                Forms\Components\Toggle::make('is_enabled')
                    ->label('Enable Package for this Zone')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('package.speed')
                    ->label('Speed Profile')
                    ->formatStateUsing(fn ($record) => "↓{$record->package?->download_speed} / ↑{$record->package?->upload_speed}"),
                Tables\Columns\TextColumn::make('package.price')
                    ->label('Regular Retail Price')
                    ->money('BDT')
                    ->color('gray'),
                Tables\Columns\TextColumn::make('custom_price')
                    ->label('Zone Wholesale Rate')
                    ->money('BDT')
                    ->weight('bold')
                    ->color('primary'),
                Tables\Columns\IconColumn::make('is_enabled')
                    ->label('Available')
                    ->boolean(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->authorize(fn (): bool => ZoneResource::canManageSettings())->label('Assign Package Rate'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->authorize(fn (): bool => ZoneResource::canManageSettings()),
                Tables\Actions\Action::make('revokeRate')
                    ->authorize(fn (): bool => ZoneResource::canManageSettings())
                    ->label('Remove Access')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (ZonePackageRate $record): bool => $record->is_enabled && ! $this->isReadOnly())
                    ->action(function (ZonePackageRate $record): void {
                        abort_unless(ZoneResource::canEdit($record->zone), 403);

                        $record->update(['is_enabled' => false]);
                    }),
            ]);
    }
}
