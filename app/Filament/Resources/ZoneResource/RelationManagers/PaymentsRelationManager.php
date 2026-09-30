<?php

namespace App\Filament\Resources\ZoneResource\RelationManagers;

use App\Models\Zone;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Zone Payment Ledger & Collections';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('amount')
                    ->label('Paid Amount (৳)')
                    ->numeric()
                    ->prefix('৳')
                    ->required(),
                Forms\Components\DateTimePicker::make('payment_date')
                    ->label('Date of Payment')
                    ->default(now())
                    ->required(),
                Forms\Components\Select::make('payment_method')
                    ->label('Payment Method')
                    ->options([
                        'cash' => 'Cash',
                        'bank_transfer' => 'Bank Transfer',
                        'cheque' => 'Cheque',
                        'bkash' => 'bKash',
                        'nagad' => 'Nagad',
                        'rocket' => 'Rocket',
                    ])
                    ->default('cash')
                    ->required()
                    ->live(),
                Forms\Components\TextInput::make('receipt_number')
                    ->label('Money Receipt # / Trx ID')
                    ->placeholder('e.g. MR-99201'),
                Forms\Components\TextInput::make('received_by')
                    ->label('Collected / Received By')
                    ->placeholder('e.g. Accounts Dept'),

                // Cheque details conditional section
                Forms\Components\Fieldset::make('Cheque Information')
                    ->schema([
                        Forms\Components\TextInput::make('cheque_number')
                            ->label('Cheque No'),
                        Forms\Components\TextInput::make('cheque_bank')
                            ->label('Bank Name'),
                        Forms\Components\DatePicker::make('cheque_date')
                            ->label('Cheque Date'),
                        Forms\Components\Select::make('cheque_type')
                            ->label('Cheque Type')
                            ->options([
                                'AC Payee' => 'AC Payee',
                                'Cash' => 'Cash',
                            ])
                            ->default('AC Payee'),
                    ])
                    ->visible(fn (Forms\Get $get) => $get('payment_method') === 'cheque')
                    ->columns(2),

                Forms\Components\Textarea::make('remarks')
                    ->label('Remarks / Notes')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Pay Date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Paid Amount')
                    ->money('BDT')
                    ->weight('bold')
                    ->color('success')
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('BDT')),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Pay Type')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'cash' => 'success',
                        'cheque' => 'warning',
                        'bank_transfer' => 'info',
                        default => 'primary',
                    }),
                Tables\Columns\TextColumn::make('receipt_number')
                    ->label('Receipt #')
                    ->placeholder('N/A')
                    ->copyable(),
                Tables\Columns\TextColumn::make('cheque_details')
                    ->label('Cheque Info')
                    ->formatStateUsing(fn ($record) => $record->cheque_number ? "Chq #{$record->cheque_number} ({$record->cheque_bank})" : 'N/A')
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('received_by')
                    ->label('Received By')
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('entry_by')
                    ->label('Entry By')
                    ->placeholder('Admin'),
                Tables\Columns\TextColumn::make('remarks')
                    ->label('Remarks')
                    ->limit(30),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Record Payment / Deposit')
                    ->icon('heroicon-o-plus')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['entry_by'] = Auth::user()?->name ?? 'Admin';

                        return $data;
                    })
                    ->after(function (array $data) {
                        /** @var Zone $zone */
                        $zone = $this->getOwnerRecord();
                        $zone->increment('balance', (float) $data['amount']);

                        Notification::make()
                            ->title('Zone Payment Recorded')
                            ->body('৳'.number_format($data['amount'], 2)." credited to {$zone->name}.")
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make()
                    ->after(function ($record) {
                        /** @var Zone $zone */
                        $zone = $this->getOwnerRecord();
                        $zone->decrement('balance', (float) $record->amount);
                    }),
            ]);
    }
}
