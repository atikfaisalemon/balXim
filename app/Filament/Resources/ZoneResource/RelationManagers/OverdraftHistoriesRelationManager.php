<?php

namespace App\Filament\Resources\ZoneResource\RelationManagers;

use App\Filament\Resources\ZoneResource;
use App\Models\Zone;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class OverdraftHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'overdraftHistories';

    protected static ?string $title = 'Overdraft (OD) Limit History & Audit';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('new_od')
                    ->label('New Overdraft Limit (৳)')
                    ->numeric()
                    ->prefix('৳')
                    ->required(),
                Forms\Components\TextInput::make('od_after_withdraw')
                    ->label('OD After Withdraw (৳)')
                    ->numeric()
                    ->prefix('৳')
                    ->default(0.00),
                Forms\Components\DatePicker::make('withdraw_date')
                    ->label('Withdraw Date'),
                Forms\Components\Textarea::make('remarks')
                    ->label('Remarks / Reason (Max 160 characters)')
                    ->maxLength(160)
                    ->placeholder('e.g. Approved temporary credit extension by Management')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('OD Date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                Tables\Columns\TextColumn::make('old_od')
                    ->label('Old OD')
                    ->money('BDT'),
                Tables\Columns\TextColumn::make('new_od')
                    ->label('New OD')
                    ->money('BDT')
                    ->weight('bold')
                    ->color('warning'),
                Tables\Columns\TextColumn::make('od_after_withdraw')
                    ->label('After Withdraw')
                    ->money('BDT')
                    ->placeholder('0.00'),
                Tables\Columns\TextColumn::make('withdraw_date')
                    ->label('Withdraw Date')
                    ->date('d M Y')
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('done_by')
                    ->label('Done By')
                    ->badge()
                    ->color('primary')
                    ->placeholder('Admin'),
                Tables\Columns\TextColumn::make('remarks')
                    ->label('Remarks / Reason')
                    ->wrap(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->authorize(fn (): bool => ZoneResource::canManageSettings())
                    ->label('Change OD (ADD OD)')
                    ->icon('heroicon-o-credit-card')
                    ->mutateFormDataUsing(function (array $data): array {
                        /** @var Zone $zone */
                        $zone = $this->getOwnerRecord();
                        $data['old_od'] = (float) $zone->overdraft_limit;
                        $data['done_by'] = Auth::user()?->name ?? 'Admin';

                        return $data;
                    })
                    ->after(function (array $data) {
                        /** @var Zone $zone */
                        $zone = $this->getOwnerRecord();
                        $zone->update([
                            'overdraft_limit' => $data['new_od'],
                            'od_after_withdraw' => $data['od_after_withdraw'] ?? 0.00,
                            'withdraw_date' => $data['withdraw_date'] ?? null,
                        ]);

                        Notification::make()
                            ->title('OD Limit Updated')
                            ->body("{$zone->name} OD limit set to ৳".number_format($data['new_od'], 2))
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
