<?php

namespace App\Filament\Pages;

use App\Models\SmsLog;
use App\Models\SmsProvider;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class SmsSyncPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?string $navigationGroup = 'SMS';

    protected static ?string $navigationLabel = 'SMS Sync Report';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.sms-sync-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('sms')) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(SmsLog::query()->latest('id'))
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('Sync ID')->sortable(),
                Tables\Columns\TextColumn::make('subscriber.customer_id')->label('Cust ID')->default('-'),
                Tables\Columns\TextColumn::make('subscriber.name')->label('Customer Name')->default('Broadcast'),
                Tables\Columns\TextColumn::make('phone')->label('Mobile Number')->searchable(),
                Tables\Columns\TextColumn::make('message')->label('Payload')->limit(40),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Delivery')
                    ->colors([
                        'success' => 'sent',
                        'danger' => 'failed',
                    ])
                    ->formatStateUsing(fn ($state) => strtoupper((string) $state)),
                Tables\Columns\TextColumn::make('sent_at')->label('Sync Time')->dateTime('d M Y, h:i:s A'),
            ]);
    }

    public function getProvidersProperty()
    {
        return SmsProvider::all();
    }
}
