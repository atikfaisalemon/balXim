<?php

namespace App\Filament\Pages;

use App\Models\BillingCycle;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\UserActivityLog;
use App\Models\Zone;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportCustomerPage extends Page
{
    use WithFileUploads;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'Import Customer';

    protected static ?int $navigationSort = 12;

    protected static string $view = 'filament.pages.import-customer-page';

    public ?int $selectedPopId = null;

    public ?int $selectedZoneId = null;

    public ?int $defaultPackageId = null;

    public ?int $defaultBillingCycleId = null;

    public mixed $csvFile = null;

    /**
     * @var array{imported: int, skipped: int, errors: list<string>}|null
     */
    public ?array $importSummary = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasActionPermission('create_subscriber')) ?? false;
    }

    public function getTitle(): string
    {
        return 'Import Customer (with Due)';
    }

    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="maxim_customer_import_template.csv"',
        ];

        $columns = [
            'customer_id',
            'name',
            'pppoe_username',
            'pppoe_password',
            'phone',
            'package',
            'due_amount',
            'address',
            'nid_number',
        ];

        $sample = [
            '1201',
            'Sample Customer',
            'sample@signalicon',
            '123456',
            '01700000000',
            Package::first()?->name ?? '10 Mbps',
            '500',
            'Gopinathpur, Akkelpur',
            '1990123456789',
        ];

        return response()->streamDownload(function () use ($columns, $sample): void {
            $handle = fopen('php://output', 'w');
            if ($handle !== false) {
                fputcsv($handle, $columns);
                fputcsv($handle, $sample);
                fclose($handle);
            }
        }, 'maxim_customer_import_template.csv', $headers);
    }

    public function importCustomers(): void
    {
        $this->validate([
            'csvFile' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'selectedPopId' => ['nullable', 'exists:pops,id'],
            'selectedZoneId' => ['nullable', 'exists:zones,id'],
            'defaultPackageId' => ['nullable', 'exists:packages,id'],
            'defaultBillingCycleId' => ['nullable', 'exists:billing_cycles,id'],
        ]);

        $path = $this->csvFile->getRealPath();
        if (! $path || ! is_readable($path)) {
            Notification::make()->title('Unable to read uploaded CSV file.')->danger()->send();

            return;
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            Notification::make()->title('Failed to open CSV stream.')->danger()->send();

            return;
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);
            Notification::make()->title('CSV file is empty.')->danger()->send();

            return;
        }

        $normalizedHeader = array_map(fn ($col): string => strtolower(trim((string) $col)), $header);
        $packagesByName = Package::all()->keyBy(fn (Package $pkg): string => strtolower(trim($pkg->name)));
        $fallbackPackage = $this->defaultPackageId ? Package::find($this->defaultPackageId) : Package::first();
        $fallbackPopId = $this->selectedPopId ?? Auth::user()?->pop_id ?? Pop::first()?->id;
        $fallbackCycleId = $this->defaultBillingCycleId ?? BillingCycle::first()?->id;
        $fallbackRouterId = Router::where('is_active', true)->value('id') ?? Router::value('id');

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $lineNumber = 1;

        DB::transaction(function () use (
            $handle,
            $normalizedHeader,
            $packagesByName,
            $fallbackPackage,
            $fallbackPopId,
            $fallbackCycleId,
            $fallbackRouterId,
            &$imported,
            &$skipped,
            &$errors,
            &$lineNumber
        ): void {
            while (($row = fgetcsv($handle)) !== false) {
                $lineNumber++;
                if (count(array_filter($row, fn ($v): bool => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $record = [];
                foreach ($normalizedHeader as $index => $colName) {
                    $record[$colName] = trim((string) ($row[$index] ?? ''));
                }

                $username = $record['pppoe_username'] ?? ($record['username'] ?? '');
                $name = $record['name'] ?? '';

                if ($username === '' || $name === '') {
                    $skipped++;
                    $errors[] = "Row {$lineNumber}: Missing name or pppoe_username.";

                    continue;
                }

                if (Subscriber::where('pppoe_username', $username)->exists()) {
                    $skipped++;
                    $errors[] = "Row {$lineNumber}: Username '{$username}' already exists.";

                    continue;
                }

                $packageName = strtolower($record['package'] ?? '');
                $package = $packageName !== '' && $packagesByName->has($packageName)
                    ? $packagesByName->get($packageName)
                    : $fallbackPackage;

                $dueAmount = max(0, (float) ($record['due_amount'] ?? 0));

                Subscriber::create([
                    'customer_id' => $record['customer_id'] !== '' ? $record['customer_id'] : (string) (Subscriber::max('id') + 1001),
                    'name' => $name,
                    'pppoe_username' => $username,
                    'pppoe_password' => $record['pppoe_password'] !== '' ? $record['pppoe_password'] : '123456',
                    'phone' => $record['phone'] ?? '',
                    'address' => $record['address'] ?? '',
                    'nid_number' => $record['nid_number'] ?? null,
                    'pop_id' => $fallbackPopId,
                    'zone_id' => $this->selectedZoneId,
                    'router_id' => $fallbackRouterId,
                    'package_id' => $package?->id,
                    'billing_cycle_id' => $fallbackCycleId,
                    'monthly_bill' => $package?->price ?? 0,
                    'balance' => $dueAmount > 0 ? -$dueAmount : 0,
                    'expiry_date' => now()->addMonth(),
                    'status' => 'active',
                    'connection_type' => 'home_pppoe',
                ]);

                $imported++;
            }
        });

        fclose($handle);

        if ($imported > 0) {
            UserActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'Import Customer',
                'module' => 'HOME / SOHO',
                'remarks' => "Imported {$imported} customer(s) via CSV (skipped {$skipped}).",
                'pop_id' => $fallbackPopId,
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);
        }

        $this->importSummary = [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 15),
        ];

        $this->csvFile = null;

        Notification::make()
            ->title("Import complete: {$imported} added, {$skipped} skipped")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        return [
            'pops' => Pop::orderBy('name')->get(),
            'zones' => Zone::orderBy('name')->get(),
            'packages' => Package::orderBy('name')->get(),
            'billingCycles' => BillingCycle::orderBy('id')->get(),
        ];
    }
}
