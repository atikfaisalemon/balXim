<?php

namespace App\Filament\Pages;

use App\Models\SmsProvider;
use App\Services\PanelDashboardService;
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

        return $user?->hasZoneMenuLinkPermission('sms_synced_data') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(app(PanelDashboardService::class)->smsLogs(Auth::user())->latest('id'))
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
        return Auth::user()->isMainPop() ? SmsProvider::all() : collect();
    }
}
