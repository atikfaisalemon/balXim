<?php

namespace App\Http\Controllers;

use App\Filament\Pages\LedgerReportPage;
use App\Filament\Resources\CashBankAccountResource;
use App\Filament\Resources\CashBankAccountResource\Pages\AccountLedger;
use App\Services\AccountingService;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CashAccountLedgerExportController extends Controller
{
    public function __invoke(Request $request, int $account, string $format, AccountingService $accounting): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user->canAccessPanel(Filament::getPanel($user->assignedPanelId()))
            && CashBankAccountResource::canViewAny() && LedgerReportPage::canAccess(), 403);
        $record = CashBankAccountResource::getEloquentQuery()->findOrFail($account);
        $filters = $request->validate([
            'voucher_type' => ['required', Rule::in(array_keys(AccountLedger::VOUCHER_TYPES))],
            'counter_account' => ['required', 'regex:/^(all|cash|head:[1-9][0-9]*)$/'],
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $report = $accounting->getCashAccountLedger($record, Carbon::parse($filters['from'])->startOfDay(),
            Carbon::parse($filters['to'])->endOfDay(), $filters['voucher_type'], $filters['counter_account']);
        $rows = $this->exportRows($report, $filters['search'] ?? '');

        return $format === 'csv' ? $this->downloadCsv($rows, $account) : $this->downloadExcel($rows, $account);
    }

    private function downloadCsv(array $rows, int $account): BinaryFileResponse
    {
        $file = tempnam(sys_get_temp_dir(), 'account-ledger-');
        $output = fopen($file, 'w');

        try {
            foreach ($rows as $row) {
                fputcsv($output, array_map(fn ($cell) => is_string($cell) && preg_match('/^(?:[\t\r\n]|\s*[=+@-])/u', $cell)
                    ? "'".$cell
                    : $cell, $row), escape: '');
            }
        } finally {
            fclose($output);
        }

        return response()->download($file, 'ledger-'.$account.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend();
    }

    private function downloadExcel(array $rows, int $account): BinaryFileResponse
    {
        $file = tempnam(sys_get_temp_dir(), 'account-ledger-');
        $writer = new Writer;
        $writer->openToFile($file);

        try {
            foreach ($rows as $row) {
                $writer->addRow(new Row(array_map(
                    fn ($cell) => is_string($cell) ? new StringCell($cell, null) : Cell::fromValue($cell),
                    $row,
                )));
            }
        } finally {
            $writer->close();
        }

        return response()->download($file, 'ledger-'.$account.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function exportRows(array $report, string $search): array
    {
        $search = Str::lower(Str::limit(trim($search), 120, ''));
        $rows = [array_values(AccountLedger::COLUMNS)];

        foreach ($report['entries'] as $entry) {
            $cells = array_values($entry);
            if ($search === '' || str_contains(Str::lower(implode(' ', $cells)), $search)) {
                $rows[] = $cells;
            }
        }

        $rows[] = ['', '', 'Opening Balance', '', '', '', $report['opening_balance']];
        $rows[] = ['', '', 'TOTAL', '', $report['total_debit'], $report['total_credit'], ''];

        return $rows;
    }
}
