<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SalesQueryResource\Pages;
use App\Models\Pop;
use App\Models\SalesQuery;
use App\Models\User;
use App\Models\Zone;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class SalesQueryResource extends Resource
{
    protected static ?string $model = SalesQuery::class;

    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?string $navigationGroup = 'TICKETS';

    protected static ?string $navigationLabel = 'Sales Query';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('tickets') || $user?->hasMenuPermission('reports')) ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Prospect Details')
                    ->schema([
                        Forms\Components\TextInput::make('customer_name')
                            ->label('Customer / Organization Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('mobile')
                            ->label('Mobile Number')
                            ->tel()
                            ->required()
                            ->maxLength(50),
                        Forms\Components\Select::make('connection_type')
                            ->label('Connection Type')
                            ->options([
                                'PPPoE' => 'PPPoE',
                                'Static' => 'Static IP',
                                'Corporate' => 'Corporate Lease',
                                'Hotspot' => 'Hotspot',
                            ])
                            ->default('PPPoE')
                            ->required(),
                        Forms\Components\DatePicker::make('expected_date')
                            ->label('Expected Connection Date'),
                        Forms\Components\TextInput::make('cost')
                            ->label('Estimated Cost / Setup Fee')
                            ->numeric()
                            ->prefix('৳')
                            ->default(0.00),
                        Forms\Components\Select::make('status')
                            ->options([
                                'new' => 'New',
                                'contacted' => 'Contacted',
                                'feasibility_check' => 'Feasibility Check',
                                'connected' => 'Connected',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('new')
                            ->required(),
                        Forms\Components\Select::make('pop_id')
                            ->label('Target POP')
                            ->options(Pop::pluck('name', 'id'))
                            ->searchable(),
                        Forms\Components\Select::make('zone_id')
                            ->label('Target Zone / Reseller')
                            ->options(Zone::pluck('name', 'id'))
                            ->searchable(),
                        Forms\Components\Select::make('assigned_to')
                            ->label('Sales Rep Assigned')
                            ->options(User::pluck('name', 'id'))
                            ->searchable(),
                        Forms\Components\Textarea::make('address')
                            ->label('Prospect Location / Address')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('details')
                            ->label('Requirement Details')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('comments')
                            ->label('Sales Follow-up Comments')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sq_number')
                    ->label('SQ ID')
                    ->weight('bold')
                    ->color('primary')
                    ->searchable(),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Customer Detail')
                    ->description(fn (SalesQuery $record): string => "{$record->mobile} | {$record->connection_type}")
                    ->searchable(['customer_name', 'mobile']),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'info' => 'new',
                        'warning' => 'contacted',
                        'primary' => 'feasibility_check',
                        'success' => 'connected',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),
                Tables\Columns\TextColumn::make('cost')
                    ->label('Cost')
                    ->money('BDT')
                    ->sortable(),
                Tables\Columns\TextColumn::make('expected_date')
                    ->label('Expected Date')
                    ->date('d M Y')
                    ->default('-'),
                Tables\Columns\TextColumn::make('pop.name')
                    ->label('POP')
                    ->default('-'),
                Tables\Columns\TextColumn::make('zone.name')
                    ->label('Zone / Reseller')
                    ->default('-'),
                Tables\Columns\TextColumn::make('assignee.name')
                    ->label('Assigned To')
                    ->default('Unassigned'),
                Tables\Columns\TextColumn::make('entryUser.name')
                    ->label('Entry By')
                    ->default('System'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Entry Date')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'new' => 'New',
                        'contacted' => 'Contacted',
                        'feasibility_check' => 'Feasibility Check',
                        'connected' => 'Connected',
                        'cancelled' => 'Cancelled',
                    ]),
                Tables\Filters\SelectFilter::make('pop_id')
                    ->label('POP')
                    ->options(Pop::pluck('name', 'id')),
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
            'index' => Pages\ListSalesQueries::route('/'),
        ];
    }
}
