<?php

namespace App\Http\Controllers;

use App\Models\Zone;
use App\Models\ZonePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ZoneExportController extends Controller
{
    /**
     * Export Zone/SDT list to CSV.
     */
    public function exportZones(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $query = Zone::with(['pop', 'subscribers', 'accountManager']);

        if ($user && ! $user->isMainPop()) {
            $query->where('pop_id', $user->pop_id);
        }

        $zones = $query->get();
        $filename = 'sdt_zone_list_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($zones) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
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
            ]);

            foreach ($zones as $zone) {
                fputcsv($handle, [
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
                    $zone->subscribers->count(),
                    $zone->status,
                    $zone->lock_reason ?? '',
                    $zone->billing_date ? $zone->billing_date->format('Y-m-d') : '',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Export Zone collections / payments to CSV.
     */
    public function exportPayments(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $query = ZonePayment::with('zone');

        if ($user && ! $user->isMainPop()) {
            $query->whereHas('zone', fn ($q) => $q->where('pop_id', $user->pop_id));
        }

        $payments = $query->latest('payment_date')->get();
        $filename = 'zone_collections_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($payments) {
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
                'Cheque No',
                'Cheque Bank',
                'Cheque Date',
                'Remarks',
            ]);

            foreach ($payments as $payment) {
                fputcsv($handle, [
                    $payment->payment_date ? $payment->payment_date->format('Y-m-d H:i:s') : '',
                    $payment->zone?->name ?? '',
                    $payment->zone?->sdt_id ?? '',
                    $payment->zone?->reseller_id ?? '',
                    $payment->amount,
                    $payment->payment_method,
                    $payment->receipt_number ?? '',
                    $payment->received_by ?? '',
                    $payment->cheque_number ?? '',
                    $payment->cheque_bank ?? '',
                    $payment->cheque_date ?? '',
                    $payment->remarks ?? '',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
