<?php

namespace App\Filament\Pages;

use App\Models\Olt;
use App\Models\Onu;
use App\Services\OltOnuPoller;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

class OltPortsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'olt-ports';

    protected static ?string $title = 'OLT Ports';

    protected static ?string $navigationIcon = 'heroicon-o-queue-list';

    protected static ?string $navigationGroup = 'FTTH';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.olt-ports-page';

    #[Url(as: 'olt')]
    public ?int $oltId = null;

    #[Url]
    public string $port = '';

    #[Url]
    public string $status = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user?->hasZoneMenuLinkPermission('olt_ports', $user->isMainPop() && ($user->menu_permissions === null || $user->hasPopPermission('manage_olts'))) ?? false;
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function getMaxContentWidth(): MaxWidth
    {
        return MaxWidth::Full;
    }

    #[Computed]
    public function selectedOlt(): ?Olt
    {
        return $this->oltId ? Olt::query()->find($this->oltId, [
            'id', 'name', 'ip_address', 'is_active', 'inventory_snapshot', 'snmp_port', 'snmp_monitoring_enabled',
            'onu_synced_at', 'onu_sync_error', 'discovered_pon_ports',
        ]) : null;
    }

    public function updatedOltId(): void
    {
        unset($this->selectedOlt);
        $this->clearFilters();
    }

    public function updatedPort(): void
    {
        $this->resetPage($this->getTablePaginationPageName());
    }

    public function updatedStatus(): void
    {
        $this->updatedPort();
    }

    public function selectPort(string $port): void
    {
        $this->port = $port;
        $this->updatedPort();
    }

    public function clearFilters(): void
    {
        $this->port = '';
        $this->status = '';
        $this->resetTable();
    }

    public function canSync(): bool
    {
        return (bool) ($this->selectedOlt?->is_active && Auth::user()?->isMainPop() && Auth::user()?->hasPopPermission('manage_olts'));
    }

    public function syncNow(OltOnuPoller $poller): void
    {
        abort_unless($this->canSync(), 403);

        $result = $poller->poll($this->selectedOlt);
        unset($this->selectedOlt);
        $this->resetTable();

        Notification::make()->title($result['success'] ? 'OLT synchronized' : 'OLT synchronization unavailable')
            ->body($result['message'])->status($result['success'] ? 'success' : 'warning')->persistent()->send();
    }

    private function deviceOnus(): Builder
    {
        $olt = $this->selectedOlt;
        $query = Onu::query()->where('olt_id', $olt?->getKey());

        if ($olt?->onu_synced_at !== null) {
            $query->where('olt_reported', true);
        }

        return $query;
    }

    protected function getViewData(): array
    {
        $olt = $this->selectedOlt;
        $ports = [];

        if ($olt) {
            foreach ($olt->discovered_pon_ports ?? [] as $port => $state) {
                $ports[$port] = ['state' => $state, 'total' => 0, 'online' => 0, 'down' => 0, 'unknown' => 0];
            }

            $counts = $this->deviceOnus()->select(['pon_port', 'status'])
                ->selectRaw('COUNT(*) AS total')->groupBy('pon_port', 'status')->toBase()->get();

            foreach ($counts as $count) {
                $ports[$count->pon_port] ??= ['state' => 'unknown', 'total' => 0, 'online' => 0, 'down' => 0, 'unknown' => 0];
                $status = match ($count->status) {
                    'online' => 'online',
                    'offline', 'los' => 'down',
                    default => 'unknown',
                };
                $ports[$count->pon_port][$status] += (int) $count->total;
                $ports[$count->pon_port]['total'] += (int) $count->total;
            }

            uksort($ports, 'strnatcasecmp');
        }

        return [
            'devices' => Olt::query()->orderBy('name')->get(['id', 'name', 'inventory_snapshot']),
            'selectedOlt' => $olt,
            'ports' => $ports,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->deviceOnus()
                ->when($this->port !== '', fn (Builder $query) => $query->where('pon_port', $this->port))
                ->when($this->status !== '', fn (Builder $query) => $this->status === 'down'
                    ? $query->whereIn('status', ['offline', 'los'])
                    : $query->where('status', $this->status))
                ->with(['subscriber' => fn (BelongsTo $relation): Builder => $relation->getQuery()->visibleTo(Auth::user())->select('id', 'pppoe_username')]))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('pon_port')->orderBy('onu_id'))
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(50)
            ->columns([
                Tables\Columns\TextColumn::make('pon_port')->label('PON port')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('onu_id')->label('ONU ID')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'online' => 'success',
                        'los' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('last_rx_power')->label('RX (dBm)')->sortable()->placeholder('—'),
                Tables\Columns\TextColumn::make('last_tx_power')->label('TX (dBm)')->sortable()->placeholder('—'),
                Tables\Columns\TextColumn::make('olt_telemetry.temperature')->label('Temp (°C)')->placeholder('—'),
                Tables\Columns\TextColumn::make('customer')->label('Customer')
                    ->state(fn (Onu $record): ?string => $record->subscriber?->pppoe_username)->placeholder('Unassigned'),
                Tables\Columns\TextColumn::make('mac_or_sn')->label('MAC / Serial')->searchable()->placeholder('—'),
                Tables\Columns\TextColumn::make('olt_telemetry.distance')->label('Distance (m)')->placeholder('—'),
                Tables\Columns\TextColumn::make('olt_telemetry.model')->label('Model')->placeholder('—'),
                Tables\Columns\TextColumn::make('olt_telemetry.vendor')->label('Vendor')->placeholder('—'),
                Tables\Columns\TextColumn::make('last_checked_at')->label('Last checked')->dateTime('d M Y H:i')->sortable()->placeholder('—'),
            ])
            ->actions([
                Tables\Actions\Action::make('onuDetails')->label('Details')->icon('heroicon-o-information-circle')
                    ->modalHeading(fn (Onu $record): string => $record->pon_port.':'.$record->onu_id)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->infolist([
                        TextEntry::make('status')->badge(),
                        TextEntry::make('mac_or_sn')->label('MAC / Serial')->placeholder('—'),
                        TextEntry::make('last_rx_power')->label('RX (dBm)')->placeholder('—'),
                        TextEntry::make('last_tx_power')->label('TX (dBm)')->placeholder('—'),
                        TextEntry::make('olt_telemetry.temperature')->label('Temperature (°C)')->placeholder('—'),
                        TextEntry::make('olt_telemetry.distance')->label('Distance (m)')->placeholder('—'),
                        TextEntry::make('olt_telemetry.model')->label('Model')->placeholder('—'),
                        TextEntry::make('olt_telemetry.vendor')->label('Vendor')->placeholder('—'),
                        TextEntry::make('last_checked_at')->label('Last checked')->dateTime('d M Y H:i')->placeholder('—'),
                    ]),
            ])
            ->emptyStateHeading('No ONU interfaces to show');
    }
}
