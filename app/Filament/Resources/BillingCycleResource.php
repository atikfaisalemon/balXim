<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BillingCycleResource\Pages;
use App\Models\BillingCycle;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class BillingCycleResource extends Resource
{
    protected static ?string $model = BillingCycle::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'Billing Cycle';

    protected static ?int $navigationSort = 10;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return (bool) ($user?->isMainPop() && ($user->hasMenuPermission('billing_cycle') || $user->hasActionPermission('change_billing_cycle')));
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDeleteAny(): bool
    {
        return static::canViewAny();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Billing Cycle Configuration')
                    ->description('Define recurring billing cycles for home & office subscribers.')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Billing Cycle Name')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('e.g. Day of 1, Day of 10, Day of 15, Monthly Rolling'),

                        Forms\Components\Select::make('cycle_day')
                            ->label('Billing Day of Month')
                            ->options(array_combine(range(1, 31), range(1, 31)))
                            ->default(1)
                            ->required()
                            ->helperText('Day of each month when bills are generated and cycles reset.'),

                        Forms\Components\Select::make('type')
                            ->label('Cycle Type')
                            ->options([
                                'calendar_day' => 'Fixed Calendar Day (1st - 31st)',
                                'rolling' => 'Rolling Period (30 Days from recharge)',
                            ])
                            ->default('calendar_day')
                            ->required(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Active Status')
                            ->default(true)
                            ->helperText('Whether this billing cycle is available for new subscribers.'),

                        Forms\Components\Textarea::make('description')
                            ->label('Description / Notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Cycle Name')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('cycle_day')
                    ->label('Day of Month')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (int $state): string => "Day {$state}")
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Cycle Type')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'rolling' ? 'warning' : 'success')
                    ->formatStateUsing(fn (string $state): string => $state === 'rolling' ? 'Monthly Rolling' : 'Calendar Day'),

                Tables\Columns\TextColumn::make('subscribers_count')
                    ->label('Subscribers')
                    ->counts('subscribers')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Allow / Active'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active Status'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Allow / Activate Selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => true])),

                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Disallow / Deactivate Selected')
                        ->icon('heroicon-o-x-circle')
                        ->color('warning')
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => false])),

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
            'index' => Pages\ListBillingCycles::route('/'),
            'create' => Pages\CreateBillingCycle::route('/create'),
            'edit' => Pages\EditBillingCycle::route('/{record}/edit'),
        ];
    }
}
