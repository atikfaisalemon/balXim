<?php

namespace App\Filament\Pages;

use App\Filament\Resources\VoucherResource;
use App\Models\Voucher;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class DaybookPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Daybook';

    protected static ?string $title = 'Daily Audit Journal & Daybook';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.daybook-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('daybook')) ?? false;
    }

    public ?string $startDate = null;

    public ?string $endDate = null;

    public string $category = 'all';

    public string $status = 'all';

    public function mount(): void
    {
        $this->startDate = now()->startOfDay()->toDateString();
        $this->endDate = now()->endOfDay()->toDateString();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $query = VoucherResource::getEloquentQuery()->with(['fromAccount', 'toAccount', 'accountHead', 'createdBy']);

                $start = $this->startDate ?: now()->toDateString();
                $end = $this->endDate ?: now()->toDateString();

                $query->whereDate('date', '>=', $start)
                    ->whereDate('date', '<=', $end);

                if ($this->category !== 'all') {
                    $query->where('category', $this->category);
                }

                if ($this->status !== 'all') {
                    $query->where('status', $this->status);
                }

                return $query->latest('date');
            })
            ->columns([
                Tables\Columns\TextColumn::make('voucher_no')
                    ->label('Voucher No')
                    ->weight('bold')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('date')
                    ->label('Date & Time')
                    ->dateTime('d-M-Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('category')
                    ->label('Category')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'inflow' => 'IN FLOW',
                        'outflow' => 'OUT FLOW',
                        'expense' => 'EXPENSE',
                        'internal' => 'INTERNAL',
                        default => strtoupper($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'inflow' => 'success',
                        'outflow' => 'warning',
                        'expense' => 'danger',
                        'internal' => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('description')
                    ->label('Description / Particulars')
                    ->wrap()
                    ->searchable(),

                Tables\Columns\TextColumn::make('fromAccount.name')
                    ->label('From (Credit)')
                    ->badge()
                    ->color('warning')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('toAccount.name')
                    ->label('To (Debit)')
                    ->badge()
                    ->color('success')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount (৳)')
                    ->money('BDT')
                    ->weight('bold')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'raw' => 'warning',
                        'checked' => 'info',
                        'approved' => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('createdBy.name')
                    ->label('Entry By')
                    ->toggleable(),
            ])
            ->actions([
                Tables\Actions\Action::make('check')
                    ->authorize(fn (): bool => Auth::user()?->isMainPop() ?? false)
                    ->label('Check')
                    ->icon('heroicon-o-check')
                    ->color('info')
                    ->visible(fn (Voucher $record) => $record->status === 'raw')
                    ->action(function (Voucher $record) {
                        $record->check(Auth::user());
                        Notification::make()->title('Voucher Checked')->success()->send();
                    }),

                Tables\Actions\Action::make('approve')
                    ->authorize(fn (): bool => Auth::user()?->isMainPop() ?? false)
                    ->label('Approve')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Voucher $record) => in_array($record->status, ['raw', 'checked']))
                    ->action(function (Voucher $record) {
                        $record->approve(Auth::user());
                        Notification::make()->title('Voucher Approved')->success()->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('batch_check')
                        ->authorize(fn (): bool => Auth::user()?->isMainPop() ?? false)
                        ->label('Check Selected')
                        ->icon('heroicon-o-check')
                        ->color('info')
                        ->action(fn ($records) => $records->each(fn (Voucher $v) => $v->check(Auth::user()))),

                    Tables\Actions\BulkAction::make('batch_approve')
                        ->authorize(fn (): bool => Auth::user()?->isMainPop() ?? false)
                        ->label('Approve Selected')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->action(fn ($records) => $records->each(fn (Voucher $v) => $v->approve(Auth::user()))),
                ]),
            ]);
    }

    public function getMetricsProperty(): array
    {
        $start = $this->startDate ?: now()->toDateString();
        $end = $this->endDate ?: now()->toDateString();

        $query = VoucherResource::getEloquentQuery()->whereDate('date', '>=', $start)->whereDate('date', '<=', $end);

        $inflow = (float) (clone $query)->where('category', 'inflow')->sum('amount');
        $outflow = (float) (clone $query)->where('category', 'outflow')->sum('amount');
        $expense = (float) (clone $query)->where('category', 'expense')->sum('amount');
        $net = $inflow - $outflow - $expense;

        return [
            'inflow' => $inflow,
            'outflow' => $outflow,
            'expense' => $expense,
            'net' => $net,
        ];
    }
}
