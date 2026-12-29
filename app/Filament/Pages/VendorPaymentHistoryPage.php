<?php

namespace App\Filament\Pages;

use App\Models\VendorInvoice;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class VendorPaymentHistoryPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'VENDOR';

    protected static ?string $navigationLabel = 'My Payment History';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.vendor-payment-history-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('my_payments')) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(VendorInvoice::query()->where('paid_amount', '>', 0)->latest('updated_at'))
            ->columns([
                Tables\Columns\TextColumn::make('updated_at')->label('Payment Date')->dateTime('d M Y, h:i A')->sortable(),
                Tables\Columns\TextColumn::make('vendor_name')->label('Vendor Name')->weight('bold')->searchable(),
                Tables\Columns\TextColumn::make('invoice_for')->label('Invoice Period')->badge(),
                Tables\Columns\TextColumn::make('paid_amount')->label('Disbursed Amount')->money('BDT')->weight('bold')->color('success'),
                Tables\Columns\TextColumn::make('due_amount')->label('Remaining Due')->money('BDT'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'Paid',
                        'warning' => 'Partial',
                    ]),
            ]);
    }
}
