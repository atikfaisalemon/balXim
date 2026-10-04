<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TicketTopicResource\Pages;
use App\Models\TicketTopic;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class TicketTopicResource extends Resource
{
    protected static ?string $model = TicketTopic::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'TICKETS';

    protected static ?string $navigationLabel = 'Ticket Topics';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('tickets')) ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Topic Name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('type')
                    ->label('Topic Type')
                    ->options([
                        'complain' => 'Complain',
                        'task' => 'Task',
                    ])
                    ->default('complain')
                    ->required(),
                Forms\Components\TextInput::make('team')
                    ->label('Assigned Team')
                    ->placeholder('e.g. Field Support, NOC')
                    ->maxLength(255),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active Status')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Topic Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Topic Type')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->colors([
                        'danger' => 'complain',
                        'info' => 'task',
                    ]),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean(),
                Tables\Columns\TextColumn::make('team')
                    ->label('Teams')
                    ->default('-'),
                Tables\Columns\TextColumn::make('tickets_count')
                    ->label('Total Tickets')
                    ->counts('tickets')
                    ->badge(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'complain' => 'Complain',
                        'task' => 'Task',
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTicketTopics::route('/'),
        ];
    }
}
