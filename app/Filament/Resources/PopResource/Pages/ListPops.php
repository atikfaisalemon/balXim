<?php

namespace App\Filament\Resources\PopResource\Pages;

use App\Filament\Resources\PopResource;
use App\Filament\Resources\ZoneResource;
use App\Models\Pop;
use App\Models\Zone;
use Filament\Actions\Action;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ListPops extends ListRecords
{
    protected static string $resource = PopResource::class;

    protected static string $view = 'filament.resources.pop-resource.pages.list-pops';

    protected static ?string $title = 'POP Management';

    #[Locked]
    public ?int $zoneId = null;

    /** @var array<string, mixed> */
    public array $data = [];

    public function mount(int|string|null $zone = null): void
    {
        if ($zone !== null) {
            abort_unless(ctype_digit((string) $zone), 404);
            $this->zoneId = (int) $zone;
        }

        parent::mount();

        if ($this->canCreatePop()) {
            $this->creationForm->fill();
        }
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    public static function authorizeResourceAccess(): void
    {
        abort_unless(PopResource::canViewAny() || ZoneResource::canViewAny(), 403);
    }

    protected function authorizeAccess(): void
    {
        if ($this->zoneId === null) {
            abort_unless(PopResource::canViewAny(), 403);

            return;
        }

        abort_unless(ZoneResource::canViewAny(), 403);
        $this->zone;
    }

    #[Computed]
    public function zone(): ?Zone
    {
        return $this->zoneId === null ? null : ZoneResource::getEloquentQuery()->findOrFail($this->zoneId);
    }

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->modifyQueryUsing(function (Builder $query): void {
                if ($this->zone) {
                    $query->whereIn('pops.id', $this->zone->customerPops()->select('pops.id'));
                }
            })
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['zone', 'parent', 'router', 'manager', 'zones']));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createPop')
                ->label('Create POP')
                ->icon('heroicon-m-plus')
                ->url('#create-pop')
                ->visible(fn (): bool => $this->canCreatePop()),
        ];
    }

    protected function getForms(): array
    {
        return $this->canCreatePop() ? ['creationForm'] : [];
    }

    public function canCreatePop(): bool
    {
        return $this->zoneId === null ? PopResource::canCreate() : PopResource::canCreateForZone();
    }

    public function creationForm(Form $form): Form
    {
        return PopResource::creationForm($form->model(Pop::class)->statePath('data'), $this->zone);
    }

    public function createPop(): void
    {
        $this->authorizeAccess();
        abort_unless($this->canCreatePop(), 403);

        PopResource::createOwnedPop($this->creationForm->getState(), $this->zone);

        $this->creationForm->fill();
        $this->resetPage($this->getTablePaginationPageName());
        Notification::make()->title('POP created')->success()->send();
    }

    public function canExportPops(): bool
    {
        $user = Auth::user();

        return $user?->isMainPop() || $user?->hasActionPermission('export_data');
    }

    public function getPopExportRows(): array
    {
        return iterator_to_array($this->popExportRows());
    }

    public function exportPops(string $format): Responsable
    {
        $this->authorizeExport();
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);
        $file = tempnam(sys_get_temp_dir(), 'pop-export-');
        abort_if($file === false, 500);

        try {
            if ($format === 'xlsx') {
                $writer = new Writer;
                $writer->openToFile($file);

                try {
                    foreach ($this->popExportRows() as $row) {
                        $writer->addRow(Row::fromValues($row));
                    }
                } finally {
                    $writer->close();
                }
            } else {
                $this->writePopCsv($file);
            }
        } catch (Throwable $exception) {
            unlink($file);

            throw $exception;
        }

        $download = response()->download($file, "pops.{$format}", [
            'Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();

        return new class($download) implements Responsable
        {
            public function __construct(private BinaryFileResponse $download) {}

            public function toResponse($request): BinaryFileResponse
            {
                return $this->download;
            }
        };
    }

    private function writePopCsv(string $file): void
    {
        $output = fopen($file, 'w');
        abort_if($output === false, 500);

        try {
            foreach ($this->popExportRows() as $row) {
                fputcsv($output, array_map(fn (string $value): string => preg_match('/^(?:[\t\r\n]|\s*[=+@-])/u', $value)
                    ? "'".$value
                    : $value, $row), escape: '');
            }
        } finally {
            fclose($output);
        }
    }

    private function authorizeExport(): void
    {
        $this->authorizeAccess();
        abort_unless($this->canExportPops(), 403);
    }

    /** @return iterable<list<string>> */
    private function popExportRows(): iterable
    {
        $this->authorizeExport();

        yield ['POP Owner', 'POP Name', 'IP', 'Manager', 'MAC Auth', 'Address', 'Parent', 'Type', 'Status', 'Prefix'];

        foreach ($this->getTableQueryForExport()->lazy() as $pop) {
            yield [
                $this->zone?->name ?? $pop->owner_label,
                $pop->name,
                $pop->router_label,
                $pop->manager?->name ?? $pop->manager_name ?? '',
                $pop->mac_auth_label,
                $pop->address ?? '',
                $pop->parent?->name ?? '',
                Pop::POP_TYPES[$pop->pop_type] ?? $pop->pop_type,
                $pop->is_active ? 'Active' : 'Inactive',
                $pop->customer_prefix ?? '',
            ];
        }
    }
}
