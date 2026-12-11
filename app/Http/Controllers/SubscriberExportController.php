<?php

namespace App\Http\Controllers;

use App\Filament\Resources\SubscriberResource;
use App\Models\Subscriber;
use App\Support\StaffMenuAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberExportController extends Controller
{
    public function exportDisReport(Request $request): StreamedResponse
    {
        $user = $request->user();

        abort_unless($user?->status === 'active'
            && $user->hasActionPermission('dis_report')
            && $user->canDownloadCustomers()
            && SubscriberResource::canViewAny()
            && StaffMenuAccess::allows($user, SubscriberResource::getUrl('index', panel: $user->assignedPanelId())), 403);

        $customers = Subscriber::query()
            ->visibleTo($user)
            ->where('is_corporate', false)
            ->with(['package:id,name,download_speed,upload_speed', 'pop:id,name'])
            ->lazyById();

        return response()->streamDownload(function () use ($customers): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, [
                'Customer ID', 'Name of Client', 'Mobile Number', 'Email', 'Address', 'House No',
                'Road No', 'Thana', 'District', 'Connection Type', 'POP', 'Package',
                'Download Speed', 'Upload Speed', 'Allocated IP', 'Status', 'Connection Date',
            ], escape: '');

            foreach ($customers as $customer) {
                $row = [
                    $customer->customer_id, $customer->name, $customer->phone, $customer->email,
                    $customer->address, $customer->house_no, $customer->road_no, $customer->thana,
                    $customer->district, Subscriber::CONNECTION_TYPES[$customer->connection_type] ?? $customer->connection_type,
                    $customer->pop?->name, $customer->package?->name, $customer->package?->download_speed,
                    $customer->package?->upload_speed, $customer->static_ip, $customer->status,
                    $customer->created_at?->toDateString(),
                ];

                fputcsv($output, array_map(
                    fn (?string $value): string => preg_match('/^(?:\s*[=+\-@]|[\t\r\n])/', $value ?? '') ? "'".$value : ($value ?? ''),
                    $row,
                ), escape: '');
            }

            fclose($output);
        }, 'dis_report_'.today()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Export subscribers / customers list to CSV matching maXim export format.
     */
    public function exportSubscribers(Request $request): StreamedResponse
    {
        $currentUser = $request->user();

        abort_unless($currentUser
            && $currentUser->status !== 'deactivated'
            && $currentUser->canDownloadCustomers()
            && ($currentUser->hasAnyActionPermission('export_cust_info', 'export_data')
                || ($currentUser->hasAnyActionPermission('btrc_form_print', 'view_reports')
                    && $currentUser->operatorZone()?->getSetting('show_home_invoice') !== 'NO'))
            && SubscriberResource::canViewAny()
            && StaffMenuAccess::allows($currentUser, SubscriberResource::getUrl('index', panel: $currentUser->assignedPanelId())), 403);

        $query = Subscriber::with(['pop', 'zone', 'box', 'package', 'router'])
            ->visibleTo($currentUser);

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
