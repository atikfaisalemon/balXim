<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DistributionBoxResource\Pages;
use App\Models\DistributionBox;
use App\Models\Pop;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class DistributionBoxResource extends Resource
{
    protected static ?string $model = DistributionBox::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'Box';

    protected static ?int $navigationSort = 7;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('distribution_boxes', $user->hasActionPermission('edit_sw_port'))) ?? false;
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
        return $form
            ->schema([
                Forms\Components\Section::make('Distribution Box / Splitter Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Box / Splitter Name')
                            ->placeholder('e.g. TJ-Box #04, Splitter-Aladipur')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('zone_id')
                            ->label('Assigned Zone')
                            ->relationship('zone', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('pop_id')
                            ->label('Assigned POP')
                            ->relationship('pop', 'name')
                            ->default(fn () => Auth::user()?->pop_id ?? Pop::where('is_main', true)->value('id'))
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('thana')
                            ->label('Thana / Upazila')
                            ->placeholder('e.g. Akkelpur, Khetlal'),
                        Forms\Components\TextInput::make('capacity_ports')
                            ->label('Port Capacity')
                            ->numeric()
                            ->default(8)
                            ->minValue(1)
                            ->maxValue(128)
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Operational Status')
                            ->options([
                                'active' => 'Active',
                                'maintenance' => 'Maintenance',
                                'full' => 'Port Full',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required(),
                        Forms\Components\TextInput::make('location_details')
                            ->label('Physical Pole / Pillar / Street Location')
                            ->placeholder('e.g. Pole #14, Near Mosjid Market')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('notes')
                            ->label('NOC Fiber / Splicing Notes')
                            ->placeholder('e.g. Spliced on Blue Tube, Core 2')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Box Name')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (DistributionBox $record): ?string => $record->location_details),
                Tables\Columns\TextColumn::make('zone.name')
                    ->label('Zone')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('pop.name')
                    ->label('POP')
                    ->badge()
                    ->color('warning')
                    ->searchable(),
                Tables\Columns\TextColumn::make('thana')
                    ->label('Thana')
                    ->searchable(),
                Tables\Columns\TextColumn::make('capacity_ports')
                    ->label('Total Ports')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('used_ports')
                    ->label('Used Ports')
                    ->badge()
                    ->color('primary')
                    ->getStateUsing(fn (DistributionBox $record): int => $record->used_ports_count),
                Tables\Columns\TextColumn::make('available_ports')
                    ->label('Available')
                    ->badge()
                    ->color(fn (DistributionBox $record): string => $record->available_ports_count > 0 ? 'success' : 'danger')
                    ->getStateUsing(fn (DistributionBox $record): int => $record->available_ports_count),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'maintenance' => 'warning',
                        'full' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('zone_id')
                    ->label('Zone')
                    ->relationship('zone', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'maintenance' => 'Maintenance',
                        'full' => 'Port Full',
                        'inactive' => 'Inactive',
                    ]),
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
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDistributionBoxes::route('/'),
            'create' => Pages\CreateDistributionBox::route('/create'),
            'edit' => Pages\EditDistributionBox::route('/{record}/edit'),
        ];
    }
}
