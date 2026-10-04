<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CorporateInvoiceResource\Pages;
use App\Models\CorporateInvoice;
use App\Models\Subscriber;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class CorporateInvoiceResource extends Resource
{
    protected static ?string $model = CorporateInvoice::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-currency-bangladeshi';

    protected static ?string $navigationGroup = 'CORPORATE';

    protected static ?string $navigationLabel = 'All Invoice';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('corporate') || $user?->hasActionPermission('corp_edit_payment')) ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('subscriber_id')
                    ->label('Corporate Client')
                    ->options(Subscriber::where('is_corporate', true)->pluck('company_name', 'id'))
                    ->searchable()
                    ->required(),
                Forms\Components\TextInput::make('invoice_for_month')
                    ->label('Invoice Month (YYYY-MM)')
                    ->default(now()->format('Y-m'))
                    ->required(),
                Forms\Components\TextInput::make('amount')
                    ->label('Service Amount (BDT)')
                    ->numeric()
                    ->prefix('৳')
                    ->required(),
                Forms\Components\TextInput::make('vat_amount')
                    ->label('VAT / Tax (5%)')
                    ->numeric()
                    ->prefix('৳')
                    ->default(0.00),
                Forms\Components\TextInput::make('total_amount')
                    ->label('Grand Total')
                    ->numeric()
                    ->prefix('৳')
                    ->required(),
                Forms\Components\Select::make('payment_terms')
                    ->options([
                        'Prepaid' => 'Prepaid',
                        '30/3' => '30/3',
                        '30/7' => '30/7',
                        '30/10' => '30/10',
                        '30/15' => '30/15',
                        '30/30' => '30/30',
                    ])
                    ->default('30/15'),
                Forms\Components\Select::make('status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'paid' => 'Paid',
                        'partial' => 'Partial',
                    ])
                    ->default('unpaid'),
                Forms\Components\DatePicker::make('due_date')
                    ->label('Payment Due Date')
                    ->default(now()->addDays(15)),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Invoice #')
                    ->weight('bold')
                    ->color('primary')
                    ->searchable(),
                Tables\Columns\TextColumn::make('subscriber.company_name')
                    ->label('Company Name')
                    ->description(fn (CorporateInvoice $record): string => "Attn: {$record->subscriber?->contact_person} | {$record->subscriber?->phone}")
                    ->searchable(),
                Tables\Columns\TextColumn::make('invoice_for_month')
                    ->label('Invoice For')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount')
                    ->money('BDT'),
                Tables\Columns\TextColumn::make('vat_amount')
                    ->label('VAT')
                    ->money('BDT'),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('BDT')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('paid_amount')
                    ->label('Paid')
                    ->money('BDT')
                    ->color('success'),
                Tables\Columns\TextColumn::make('due_amount')
                    ->label('Due')
                    ->money('BDT')
                    ->color(fn ($state) => (float) $state > 0 ? 'danger' : 'gray'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'danger' => 'unpaid',
                        'warning' => 'partial',
                        'success' => 'paid',
                    ]),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'paid' => 'Paid',
                        'unpaid' => 'Unpaid',
                        'partial' => 'Partial',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('pay')
                    ->label('Record Payment')
                    ->icon('heroicon-o-currency-bangladeshi')
                    ->color('success')
                    ->visible(fn (CorporateInvoice $record): bool => $record->due_amount > 0)
                    ->form([
                        Forms\Components\TextInput::make('payment_amount')
                            ->label('Received Amount (BDT)')
                            ->numeric()
                            ->required()
                            ->default(fn (CorporateInvoice $record) => $record->due_amount),
                    ])
                    ->action(function (CorporateInvoice $record, array $data): void {
                        $paid = (float) $data['payment_amount'];
                        $newPaid = (float) $record->paid_amount + $paid;
                        $newDue = max(0.0, (float) $record->total_amount - $newPaid);
                        $record->update([
                            'paid_amount' => $newPaid,
                            'due_amount' => $newDue,
                            'status' => $newDue <= 0 ? 'paid' : 'partial',
                        ]);

                        Notification::make()
                            ->title('Payment Recorded')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCorporateInvoices::route('/'),
        ];
    }
}
