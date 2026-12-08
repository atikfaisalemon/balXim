<?php

namespace App\Http\Controllers;

use App\Filament\Resources\UserResource;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserExportController extends Controller
{
    /**
     * Export system/staff users list to CSV.
     */
    public function exportUsers(Request $request): StreamedResponse
    {
        abort_unless(UserResource::canViewAny() && $request->user()->hasActionPermission('export_data'), 403);
        $users = UserResource::getEloquentQuery()->with('pop')->orderBy('name')->get();
        $filename = 'staff_user_list_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($users) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'ID',
                'Name',
                'Username',
                'Role',
                'Status',
                'Mobile',
                'Email',
                '2-FA Enabled',
                'Department',
                'Designation',
                'Salary (BDT)',
                'Telegram ID',
                'Address',
                'District',
                'Thana',
                'Cash Group',
                'Assigned POP',
            ]);

            foreach ($users as $user) {
                fputcsv($handle, [
                    $user->id,
                    $user->name,
                    $user->username ?? '',
                    $user->role,
                    $user->status,
                    $user->mobile ?? '',
                    $user->email,
                    $user->usesTwoFactorAuthentication() ? 'YES' : 'NO',
                    $user->department ?? '',
                    $user->designation ?? '',
                    $user->salary,
                    $user->telegram_id ?? '',
                    $user->address ?? '',
                    $user->district ?? '',
                    $user->thana ?? '',
                    $user->cash_group ?? '',
                    $user->pop?->name ?? 'HQ / All POPs',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
