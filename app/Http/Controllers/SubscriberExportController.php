<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberExportController extends Controller
{
    /**
     * Export subscribers / customers list to CSV matching maXim export format.
     */
    public function exportSubscribers(Request $request): StreamedResponse
    {
        $currentUser = Auth::user();
        $query = Subscriber::with(['pop', 'zone', 'box', 'package', 'router']);

        if ($currentUser && ! $currentUser->isMainPop()) {
            $query->where('pop_id', $currentUser->pop_id);
        }

        $subscribers = $query->orderBy('id', 'desc')->get();
        $filename = 'customer_list_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($subscribers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'ID',
                'Customer ID',
                'PPPoE Username',
                'Customer Name',
                'Phone',
                'Email',
                'Connection Type',
                'Package',
                'Package Price (BDT)',
                'Monthly Discount (BDT)',
                'Net Monthly Bill (BDT)',
                'Balance (BDT)',
                'Status',
                'Is Locked',
                'Billing Cycle Day',
                'Expiry Date',
                'Grace Until',
                'POP',
                'Zone / SDT',
                'Box / Splitter',
                'Router',
                'NID Number',
                'Father Name',
                'Mother Name',
                'Occupation',
                'Date of Birth',
                'House No',
                'Road No',
                'Flat / Level',
                'District',
                'Thana',
                'Address',
                'Static IP',
                'MAC Address',
                'Created At',
            ]);

            foreach ($subscribers as $sub) {
                fputcsv($handle, [
                    $sub->id,
                    $sub->customer_id ?? '',
                    $sub->pppoe_username,
                    $sub->name,
                    $sub->phone,
                    $sub->email ?? '',
                    Subscriber::CONNECTION_TYPES[$sub->connection_type] ?? $sub->connection_type,
                    $sub->package?->name ?? '',
                    $sub->package?->price ?? 0,
                    $sub->monthly_discount ?? 0,
                    $sub->net_monthly_bill,
                    $sub->balance ?? 0,
                    strtoupper($sub->status),
                    $sub->is_locked ? 'YES' : 'NO',
                    $sub->billing_cycle_day ?? 10,
                    $sub->expiry_date?->format('Y-m-d H:i:s') ?? '',
                    $sub->grace_until?->format('Y-m-d H:i:s') ?? '',
                    $sub->pop?->name ?? 'Main POP',
                    $sub->zone?->name ?? '',
                    $sub->box?->name ?? '',
                    $sub->router?->name ?? '',
                    $sub->nid_number ?? '',
                    $sub->father_name ?? '',
                    $sub->mother_name ?? '',
                    $sub->occupation ?? '',
                    $sub->date_of_birth?->format('Y-m-d') ?? '',
                    $sub->house_no ?? '',
                    $sub->road_no ?? '',
                    $sub->flat_level ?? '',
                    $sub->district ?? '',
                    $sub->thana ?? '',
                    $sub->address ?? '',
                    $sub->static_ip ?? '',
                    $sub->mac_address ?? '',
                    $sub->created_at?->format('Y-m-d H:i:s') ?? '',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
