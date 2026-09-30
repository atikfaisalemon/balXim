<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserExportController extends Controller
{
    /**
     * Export system/staff users list to CSV.
     */
    public function exportUsers(Request $request): StreamedResponse
    {
        $currentUser = Auth::user();
        $query = User::with('pop');

        if ($currentUser && ! $currentUser->isMainPop()) {
            $query->where('pop_id', $currentUser->pop_id);
        }

        $users = $query->orderBy('name')->get();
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
                    $user->two_factor_enabled ? 'YES' : 'NO',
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
