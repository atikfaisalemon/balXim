<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VendorInvoiceResource\Pages;
use App\Models\VendorInvoice;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class VendorInvoiceResource extends Resource
{
    protected static ?string $model = VendorInvoice::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'VENDOR';

    protected static ?string $navigationLabel = 'My Invoices';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('vendor')) ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('vendor_name')
                    ->label('Company / Vendor Name')
                    ->placeholder('e.g. Summit Communications Ltd, Fiber@Home')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('invoice_for')
                    ->label('Invoice For (Month/Period)')
                    ->placeholder('e.g. 2026-09')
                    ->required(),
                Forms\Components\TextInput::make('invoice_amount')
                    ->label('Invoice Amount (BDT)')
                    ->numeric()
                    ->prefix('৳')
                    ->required(),
                Forms\Components\TextInput::make('paid_amount')
                    ->label('Paid Amount (BDT)')
                    ->numeric()
                    ->prefix('৳')
                    ->default(0.00),
                Forms\Components\DatePicker::make('due_date')
                    ->label('Payment Due Date')
                    ->default(now()->addDays(15)),
                Forms\Components\Textarea::make('remarks')
                    ->label('Invoice Notes / Bandwidth Capacity')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('vendor_name')
                    ->label('Company Name')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('invoice_for')
                    ->label('Invoice For')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('invoice_amount')
                    ->label('Invoice Amount')
                    ->money('BDT')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('paid_amount')
                    ->label('Paid Amount')
                    ->money('BDT')
                    ->color('success'),
                Tables\Columns\TextColumn::make('due_amount')
                    ->label('Invoice Due')
                    ->money('BDT')
                    ->weight('bold')
                    ->color(fn ($state) => (float) $state > 0 ? 'danger' : 'gray'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'danger' => 'Unpaid',
                        'warning' => 'Partial',
                        'success' => 'Paid',
                    ]),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('pay')
                    ->label('Pay Now')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (VendorInvoice $record): bool => $record->due_amount > 0)
                    ->form([
                        Forms\Components\TextInput::make('payment_amount')
                            ->label('Disbursement Amount (BDT)')
                            ->numeric()
                            ->required()
                            ->default(fn (VendorInvoice $record) => $record->due_amount),
                    ])
                    ->action(function (VendorInvoice $record, array $data): void {
                        $paid = (float) $data['payment_amount'];
                        $newPaid = (float) $record->paid_amount + $paid;
                        $record->update([
                            'paid_amount' => $newPaid,
                        ]);

                        Notification::make()
                            ->title("Paid ৳{$paid} to {$record->vendor_name}")
                            ->success()
                            ->send();
                    }),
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
            'index' => Pages\ListVendorInvoices::route('/'),
        ];
    }
}
