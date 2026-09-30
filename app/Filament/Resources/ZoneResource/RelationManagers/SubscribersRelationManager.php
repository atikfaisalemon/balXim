<?php

namespace App\Filament\Resources\ZoneResource\RelationManagers;

use App\Filament\Resources\SubscriberResource;
use App\Models\Subscriber;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SubscribersRelationManager extends RelationManager
{
    protected static string $relationship = 'subscribers';

    protected static ?string $title = 'Zone Subscribers';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('pppoe_username')
                    ->label('PPPoE Username')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (Subscriber $record) => $record->phone),
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('box.name')
                    ->label('Box / Splitter')
                    ->badge()
                    ->color('gray')
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label('Expiry Date')
                    ->dateTime('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'active' => 'success',
                        'expired' => 'warning',
                        'disabled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('viewSubscriber')
                    ->label('View Profile')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Subscriber $record) => SubscriberResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
