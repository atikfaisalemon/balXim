<?php

use App\Http\Controllers\CashAccountLedgerExportController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\SubscriberExportController;
use App\Http\Controllers\SubscriberSearchSuggestionController;
use App\Http\Controllers\SubscriberTrafficController;
use App\Http\Controllers\UserExportController;
use App\Http\Controllers\ZoneExportController;
use App\Http\Controllers\ZoneImpersonationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Redirect root to Admin Login
Route::get('/', function () {
    return redirect()->route('filament.admin.auth.login');
});

// Customer Self-Care Portal
Route::get('/portal', [CustomerPortalController::class, 'index'])->name('portal.index');
Route::post('/portal', [CustomerPortalController::class, 'lookup'])->name('portal.lookup');

// Legacy maXim ISP Billing URL Compatibility Route
Route::match(['get', 'post'], '/mainPage.jsp', function (Request $request) {
    $linkname = $request->input('linkname');
    $panel = $request->user() && ! $request->user()->isMainPop() ? 'zone' : 'admin';
    $popId = $request->query('pops') ?: $request->input('pops');
    $billCycle = $request->query('bill_cycle') ?: $request->input('bill_cycle');
    $filter = $request->query('s_exp') ?: $request->input('s_exp');

    if (in_array($linkname, ['listicustomers0', 'listcust-2', 'listicustomers'], true)) {
        $params = [];
        if (in_array($linkname, ['listcust-2', 'listicustomers'], true)) {
            $params['viewMode'] = 'list';
        }
        if ($popId && $popId !== '-1') {
            $params['matrixPopId'] = (int) $popId;
        }
        if ($billCycle && $billCycle !== '-1') {
            $params['matrixBillCycle'] = (int) $billCycle;
        }
        if ($filter && $filter !== 'ND') {
            $params['matrixFilter'] = $filter;
        }

        return redirect()->route("filament.{$panel}.resources.subscribers.index", $params);
    }

    $destination = match ($linkname) {
        'panels' => 'pages.dashboard',
        'unauthuser' => 'pages.unauthorized-customers-page',
        'addreseller' => 'resources.zones.create',
        'listreseller' => 'resources.zones.index',
        'reselleruc' => 'pages.zone-customer-summary',
        'resellerpayrep' => 'resources.zone-payments.index',
        'addicustomer' => 'resources.subscribers.create',
        'searchicustomer' => 'resources.subscribers.index',
        'onlineuser2' => 'pages.online-users-page',
        'icustomerpayments-2' => 'resources.payments.index',
        'listCorp' => 'resources.corporate-customers.index',
        'create_ticket' => 'pages.create-ticket-page',
        'list_ticket' => 'resources.tickets.index',
        'list_sq_tkt' => 'resources.sales-queries.index',
        'list_sms' => 'resources.sms-logs.index',
        'oltdash' => 'pages.olt-dashboard-page',
        'tasks' => 'resources.tasks.index',
        'file_upload' => 'pages.import-customer-page',
        'vas_user_report' => 'pages.vas-user-report-page',
        'schk' => 'pages.security-check-page',
        default => null,
    };

    return $destination ? redirect()->route("filament.{$panel}.{$destination}") : redirect("/{$panel}");
});

// Friendly aliases for unauthorized customers page
Route::get('/admin/unauthuser', function () {
    return redirect('/admin/unauthorized-customers-page');
});
Route::get('/admin/unauthorized-customers', function () {
    return redirect('/admin/unauthorized-customers-page');
});

// Printable Invoices & Money Receipts
Route::get('/invoices/{invoice}/print', [ReceiptController::class, 'printInvoice'])->name('invoices.print');
Route::get('/payments/{payment}/print', [ReceiptController::class, 'printPayment'])->name('payments.print');

// SDT / Zone, User & Customer CSV Exports & Zone Impersonation
Route::middleware(['auth'])->group(function () {
    Route::get('/subscribers/search-suggestions', SubscriberSearchSuggestionController::class)->name('subscribers.search-suggestions');
    Route::get('/cash-bank-accounts/{account}/ledger/export/{format}', CashAccountLedgerExportController::class)
        ->whereNumber('account')->whereIn('format', ['csv', 'xlsx'])->name('cash-accounts.ledger.export');
    Route::get('/subscribers/export/csv', [SubscriberExportController::class, 'exportSubscribers'])->name('subscribers.export-csv');
    Route::get('/subscribers/export/dis', [SubscriberExportController::class, 'exportDisReport'])->name('subscribers.export-dis');
    Route::get('/subscribers/{subscriber}/live-traffic', [SubscriberTrafficController::class, 'getLiveTraffic'])->name('subscribers.live-traffic');
    Route::get('/zones/export/csv', [ZoneExportController::class, 'exportZones'])->name('zones.export-csv');
    Route::get('/zones/export/xlsx', [ZoneExportController::class, 'exportZones'])->defaults('format', 'xlsx')->name('zones.export-xlsx');
    Route::get('/zone-payments/export/csv', [ZoneExportController::class, 'exportPayments'])->name('zone-payments.export-csv');
    Route::get('/users/export/csv', [UserExportController::class, 'exportUsers'])->name('users.export-csv');

    // Zone & Operator Impersonation
    Route::get('/admin/zones/{zone}/login', [ZoneImpersonationController::class, 'login'])->name('zone.login');
    Route::post('/users/{user}/login', [ZoneImpersonationController::class, 'impersonateUser'])->name('user.impersonate');
    Route::post('/users/leave-preview', [ZoneImpersonationController::class, 'leaveStaff'])->name('user.leave-preview');
    Route::get('/admin/leave-zone', [ZoneImpersonationController::class, 'leave'])->name('zone.leave');
});
