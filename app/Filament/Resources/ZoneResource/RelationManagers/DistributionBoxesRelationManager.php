<?php

namespace App\Filament\Resources\ZoneResource\RelationManagers;

use App\Filament\Resources\ZoneResource;
use App\Models\DistributionBox;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class DistributionBoxesRelationManager extends RelationManager
{
    protected static string $relationship = 'boxes';

    protected static ?string $title = 'Distribution Boxes / Splitters';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Box Name')
                    ->required(),
                Forms\Components\TextInput::make('thana')
                    ->label('Thana / Upazila'),
                Forms\Components\TextInput::make('capacity_ports')
                    ->label('Capacity Ports')
                    ->numeric()
                    ->default(8)
                    ->required(),
                Forms\Components\Select::make('status')
                    ->options([
                        'active' => 'Active',
                        'maintenance' => 'Maintenance',
                        'full' => 'Port Full',
                        'inactive' => 'Inactive',
                    ])
                    ->default('active')
                    ->required(),
                Forms\Components\TextInput::make('location_details')
                    ->label('Physical Pole / Pillar Location')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Box Name')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('thana')
                    ->label('Thana'),
                Tables\Columns\TextColumn::make('capacity_ports')
                    ->label('Capacity'),
                Tables\Columns\TextColumn::make('used_ports_count')
                    ->label('Used Ports'),
                Tables\Columns\TextColumn::make('available_ports_count')
                    ->label('Available Ports')
                    ->badge()
                    ->color(fn (DistributionBox $record) => $record->available_ports_count > 0 ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'active' => 'success',
                        'maintenance' => 'warning',
                        'full' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->authorize(fn (): bool => ZoneResource::canManageSettings())->label('Add Box to Zone'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->authorize(fn (): bool => ZoneResource::canManageSettings()),
                Tables\Actions\DeleteAction::make()
                    ->authorize(fn (): bool => ZoneResource::canManageSettings()),
            ]);
    }
}
