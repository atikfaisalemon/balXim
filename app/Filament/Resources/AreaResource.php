<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AreaResource\Pages;
use App\Models\Area;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;

class AreaResource extends Resource
{
    protected static ?string $model = Area::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'Area / SQ Location';

    protected static ?int $navigationSort = 14;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('distribution_boxes') || $user?->hasMenuPermission('settings')) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(Auth::user());
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Area / Zone Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Area / Zone Name')
                            ->required()
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule): Unique {
                                    $user = Auth::user();
                                    $zoneId = $user && ! $user->isMainPop() ? $user->operatorZone()?->id : null;

                                    return $zoneId === null
                                        ? $rule->whereNull('zone_id')
                                        : $rule->where('zone_id', $zoneId);
                                }
                            )
                            ->maxLength(255)
                            ->placeholder('e.g. Dhanmondi, Mirpur-10, Sector 3 Uttara'),
                        Forms\Components\TextInput::make('code')
                            ->label('Area Code / Tag')
                            ->maxLength(50)
                            ->placeholder('e.g. DHM-27, UTT-03'),
                        Forms\Components\Textarea::make('description')
                            ->label('Description / Coverage Details')
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Coverage notes, street boundaries, or hub information...'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Area / Zone Name')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->placeholder('None'),
                Tables\Columns\TextColumn::make('subscribers_count')
                    ->label('Subscribers')
                    ->counts('subscribers')
                    ->badge()
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Description')
                    ->limit(50)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordAction(Tables\Actions\ViewAction::class)
            ->actions([
                Tables\Actions\ViewAction::make(),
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
            'index' => Pages\ListAreas::route('/'),
            'create' => Pages\CreateArea::route('/create'),
            'edit' => Pages\EditArea::route('/{record}/edit'),
        ];
    }
}
