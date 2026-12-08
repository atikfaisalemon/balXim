<?php

namespace App\Http\Controllers;

use App\Filament\Resources\ZonePaymentResource;
use App\Filament\Resources\ZoneResource;
use App\Models\ZonePayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ZoneExportController extends Controller
{
    public function exportZones(Request $request, string $format = 'csv'): StreamedResponse
    {
        abort_unless(ZoneResource::canViewAny(), 403);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'inactive', 'all'])],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $query = ZoneResource::getListQuery($filters['status'] ?? 'all', $filters['search'] ?? '')
            ->with(['pop', 'accountManager'])
            ->withCount('subscribers')
            ->orderBy('name')
            ->orderBy('id');
        $filename = 'sdt_zone_list_'.now()->format('Ymd_His').'.'.$format;

        if ($format === 'xlsx') {
            return response()->streamDownload(function () use ($query): void {
                $writer = new Writer;
                $writer->openToFile('php://output');

                try {
                    foreach ($this->zoneExportRows($query) as $row) {
                        $writer->addRow(Row::fromValues($row));
                    }
                } finally {
                    $writer->close();
                }
            }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        }

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');

            try {
                foreach ($this->zoneExportRows($query) as $row) {
                    fputcsv($output, array_map(fn (mixed $value): mixed => is_string($value) && preg_match('/^(?:[\t\r\n]|\s*[=+@-])/u', $value)
                        && ! is_numeric($value) ? "'".$value : $value, $row), escape: '');
                }
            } finally {
                fclose($output);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return iterable<list<string|int|float>> */
    private function zoneExportRows(Builder $query): iterable
    {
        yield [
            'SDT ID',
            'Reseller ID',
            'CID',
            'Zone / Reseller Name',
            'Parent Reseller',
            'Account Manager',
            'Assigned POP',
            'Operator Login',
            'Contact Person',
            'Phone (Mobile 1)',
            'Mobile 2',
            'Email',
            'District',
            'Thana',
            'Address',
            'GPS Coordinates',
            'Balance (BDT)',
            'Overdraft Limit (BDT)',
            'OD After Withdraw (BDT)',
            'Withdraw Date',
            'Billing Cycle Change Allowed',
            'Direct Pay Allowed',
            'Allow Disconnect',
            'Subscribers Count',
            'Status',
            'Lock Reason',
            'Billing Date',
        ];

        foreach ($query->lazy() as $zone) {
            yield [
                $zone->sdt_id ?? '',
                $zone->reseller_id ?? '',
                $zone->cid ?? '',
                $zone->name,
                $zone->parent_name ?? 'Signal Icon',
                $zone->account_manager_name ?? $zone->accountManager?->name ?? '',
                $zone->pop?->name ?? '',
                $zone->login_username ?? '',
                $zone->contact_name ?? '',
                $zone->phone ?? '',
                $zone->mobile_2 ?? '',
                $zone->email ?? '',
                $zone->district ?? '',
                $zone->thana ?? '',
                $zone->address ?? '',
                $zone->gps_coordinates ?? '',
                $zone->balance,
                $zone->overdraft_limit,
                $zone->od_after_withdraw ?? 0,
                $zone->withdraw_date ? $zone->withdraw_date->format('Y-m-d') : '',
                $zone->getSetting('can_change_billing_cycle', false) ? 'Yes' : 'No',
                $zone->getSetting('can_pay_directly', true) ? 'Yes' : 'No',
                $zone->getSetting('allow_disconnect', true) ? 'Yes' : 'No',
                $zone->subscribers_count,
                $zone->status,
                $zone->lock_reason ?? '',
                $zone->billing_date ? $zone->billing_date->format('Y-m-d') : '',
            ];
        }
    }

    /**
     * Export Zone collections / payments to CSV.
     */
    public function exportPayments(Request $request): StreamedResponse
    {
        abort_unless(ZonePaymentResource::canViewAny(), 403);
        $filters = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from_date'), 'after_or_equal:from_date')],
            'zone_id' => ['nullable', 'integer', 'min:1'],
            'payment_method' => ['nullable', Rule::in(array_keys(ZonePayment::METHODS))],
            'received_by' => ['nullable', 'string', 'max:255'],
            'entry_by' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->streamPayments(ZonePaymentResource::getEloquentQuery()
            ->forReport($filters)->latest('payment_date')->orderByDesc('id'));
    }

    private function streamPayments(Builder $query): StreamedResponse
    {
        $query->with(['zone', 'bankAccount']);

        $filename = 'zone_collections_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Payment Date',
                'Zone Name',
                'SDT ID',
                'Reseller ID',
                'Amount (BDT)',
                'Method',
                'Receipt / Trx #',
                'Received By',
                'Entry By',
                'Receiving Account',
                'Cheque No',
                'Cheque Bank',
                'Cheque Date',
                'Remarks',
            ], escape: '');

            foreach ($query->lazy() as $payment) {
                $row = [
                    $payment->payment_date ? $payment->payment_date->format('Y-m-d H:i:s') : '',
                    $payment->zone?->name ?? '',
                    $payment->zone?->sdt_id ?? '',
                    $payment->zone?->reseller_id ?? '',
                    $payment->amount,
                    $payment->payment_method,
                    $payment->receipt_number ?? '',
                    $payment->received_by ?? '',
                    $payment->entry_by ?? '',
                    $payment->bankAccount?->name ?? '',
                    $payment->cheque_number ?? '',
                    $payment->cheque_bank ?? '',
                    $payment->cheque_date ?? '',
                    $payment->remarks ?? '',
                ];
                fputcsv($handle, array_map(static fn ($value) => is_string($value) && preg_match('/^[=+@-]|^[\t\r\n]/', $value)
                    ? "'".$value : $value, $row), escape: '');
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
