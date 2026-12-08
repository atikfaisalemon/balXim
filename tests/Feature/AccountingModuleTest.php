<?php

namespace Tests\Feature;

use App\Filament\Pages\BalanceSheetPage;
use App\Filament\Pages\CashFlowDetailPage;
use App\Filament\Pages\CashFlowPage;
use App\Filament\Pages\DaybookPage;
use App\Filament\Pages\IncomeStatementPage;
use App\Filament\Pages\LedgerReportPage;
use App\Filament\Resources\CashBankAccountResource;
use App\Filament\Resources\ChequeRecordResource\Pages\ListChequeRecords;
use App\Filament\Resources\CorporateInvoiceResource\Pages\ListCorporateInvoices;
use App\Filament\Resources\VendorBillResource\Pages\ListVendorBills;
use App\Filament\Resources\VoucherResource;
use App\Filament\Resources\ZoneResource\Pages\ListZones;
use App\Models\AccountHead;
use App\Models\CashBankAccount;
use App\Models\ChequeRecord;
use App\Models\CorporateInvoice;
use App\Models\LedgerEntry;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\VendorBill;
use App\Models\Voucher;
use App\Models\Zone;
use App\Models\ZonePayment;
use App\Services\AccountingService;
use Database\Seeders\AccountingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AccountingModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Pop $pop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pop = Pop::create([
            'name' => 'Main Headquarter POP',
            'code' => 'POP-MAIN',
            'is_main' => true,
        ]);

        $this->user = User::create([
            'name' => 'Signal Icon',
            'username' => 'signal@icon',
            'email' => 'admin@signalicon.com',
            'password' => bcrypt('password'),
            'role' => 'Operations',
            'pop_id' => $this->pop->id,
        ]);

        $this->seed(AccountingSeeder::class);
    }

    public function test_chart_of_accounts_and_cash_drawers_seeded_correctly(): void
    {
        $this->assertDatabaseHas('account_heads', ['code' => '1000', 'type' => 'asset']);
        $this->assertDatabaseHas('account_heads', ['code' => '4000', 'type' => 'income']);
        $this->assertDatabaseHas('account_heads', ['code' => '6000', 'type' => 'expense']);

        // Check seeded cash drawers matching live maXim
        $this->assertDatabaseHas('cash_bank_accounts', ['name' => 'Signal Icon']);
        $this->assertDatabaseHas('cash_bank_accounts', ['name' => 'Md Firoz']);
        $this->assertDatabaseHas('cash_bank_accounts', ['name' => 'MD Atik Faisal Emon']);
        $this->assertDatabaseHas('cash_bank_accounts', ['name' => 'Durjoy Basak']);

        $totalBalance = (float) CashBankAccount::sum('current_balance');
        $this->assertEquals(2537481.00, $totalBalance);
    }

    public function test_cash_transfer_between_drawers(): void
    {
        $from = CashBankAccount::where('name', 'Signal Icon')->firstOrFail();
        $to = CashBankAccount::where('name', 'Md Firoz')->firstOrFail();

        $initialFrom = (float) $from->current_balance;
        $initialTo = (float) $to->current_balance;

        $service = app(AccountingService::class);
        $voucher = $service->transferCash($from, $to, 5000.00, 'Handover to Firoz', $this->user);

        $this->assertEquals('contra', $voucher->voucher_type);
        $this->assertEquals('internal', $voucher->category);

        $from->refresh();
        $to->refresh();

        $this->assertEquals($initialFrom - 5000.00, (float) $from->current_balance);
        $this->assertEquals($initialTo + 5000.00, (float) $to->current_balance);

        // Verify balanced ledger entries
        $entries = LedgerEntry::where('voucher_id', $voucher->id)->get();
        $this->assertCount(2, $entries);

        $creditEntry = $entries->where('cash_bank_account_id', $from->id)->first();
        $debitEntry = $entries->where('cash_bank_account_id', $to->id)->first();

        $this->assertEquals(5000.00, (float) $creditEntry->credit);
        $this->assertEquals(0, (float) $creditEntry->debit);

        $this->assertEquals(5000.00, (float) $debitEntry->debit);
        $this->assertEquals(0, (float) $debitEntry->credit);
    }

    public function test_direct_expense_entry_deducts_drawer_and_debits_expense(): void
    {
        $drawer = CashBankAccount::where('name', 'Md Firoz')->firstOrFail();
        $expenseHead = AccountHead::where('code', '6100')->firstOrFail(); // Office Rent

        $initialBalance = (float) $drawer->current_balance;

        $service = app(AccountingService::class);
        $voucher = $service->recordExpense($drawer, $expenseHead, 2000.00, 'September Office Rent', $this->user);

        $this->assertEquals('expense', $voucher->voucher_type);

        $drawer->refresh();
        $this->assertEquals($initialBalance - 2000.00, (float) $drawer->current_balance);

        $entries = LedgerEntry::where('voucher_id', $voucher->id)->get();
        $this->assertCount(2, $entries);

        $drawerEntry = $entries->where('cash_bank_account_id', $drawer->id)->first();
        $headEntry = $entries->where('account_head_id', $expenseHead->id)->first();

        $this->assertEquals(2000.00, (float) $drawerEntry->credit);
        $this->assertEquals(2000.00, (float) $headEntry->debit);
    }

    public function test_bill_payment_posts_expense_for_the_selected_date_and_reduces_outstanding_balance(): void
    {
        $drawer = CashBankAccount::where('name', 'Md Firoz')->firstOrFail();
        $bill = VendorBill::create([
            'bill_no' => 'BILL-2026-01',
            'vendor_name' => 'Office Supplier',
            'amount' => 1500,
            'bill_date' => '2026-10-01',
            'pop_id' => $this->pop->id,
        ]);
        $startingBalance = (float) $drawer->current_balance;
        $this->actingAs($this->user);

        Livewire::test(ListVendorBills::class)
            ->callTableAction('pay', $bill, data: [
                'amount' => 500,
                'payment_date' => '2026-10-05',
                'from_account_id' => $drawer->id,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('partially_paid', $bill->refresh()->status);
        $this->assertSame('500.00', $bill->paid_amount);
        $this->assertSame($startingBalance - 500, (float) $drawer->refresh()->current_balance);
        $this->assertSame('2026-10-05', Voucher::where('from_account_id', $drawer->id)->sole()->date->toDateString());
    }

    public function test_customer_recharge_automatically_syncs_with_cashier_and_inflow_ledger(): void
    {
        $router = Router::create([
            'name' => 'Gateway',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'admin',
        ]);

        $package = Package::create([
            'name' => '20M Fiber',
            'price' => 800.00,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'mikrotik_profile' => '20M',
            'validity_days' => 30,
        ]);

        $subscriber = Subscriber::create([
            'customer_id' => '1001',
            'name' => 'Test Customer',
            'phone' => '01700000000',
            'pppoe_username' => 'testuser',
            'pppoe_password' => 'secret',
            'package_id' => $package->id,
            'router_id' => $router->id,
            'pop_id' => $this->pop->id,
            'status' => 'active',
            'balance' => 0.00,
            'expiry_date' => now()->addDays(30),
        ]);

        $cashAccount = CashBankAccount::where('name', 'Signal Icon')->firstOrFail();
        $initialBalance = (float) $cashAccount->current_balance;

        // Perform recharge
        $payment = $subscriber->recharge(
            days: 30,
            paidAmount: 800.00,
            paymentMethod: 'cash',
            receivedBy: $this->user->name
        );

        $this->assertNotNull($payment);

        $cashAccount->refresh();
        $this->assertEquals($initialBalance + 800.00, (float) $cashAccount->current_balance);

        // Verify ledger entry created
        $ledgerEntry = LedgerEntry::where('payment_id', $payment->id)->first();
        $this->assertNotNull($ledgerEntry);
        $this->assertEquals(800.00, (float) $ledgerEntry->debit);
        $this->assertEquals('inflow', $ledgerEntry->voucher->category);
    }

    public function test_zone_payment_syncs_with_accounting_and_cheque_register(): void
    {
        $zone = Zone::create([
            'sdt_id' => '9999',
            'name' => 'Test SDT Zone',
            'pop_id' => $this->pop->id,
            'contact_name' => 'Zone Partner',
            'phone' => '01800000000',
            'status' => 'active',
            'balance' => 0.00,
        ]);

        $payment = ZonePayment::create([
            'zone_id' => $zone->id,
            'amount' => 15000.00,
            'payment_date' => now(),
            'payment_method' => 'cheque',
            'cheque_number' => 'CHQ-554433',
            'cheque_bank' => 'Islami Bank',
            'cheque_date' => now()->toDateString(),
            'remarks' => 'Monthly Zone Bill Collection',
        ]);

        // Check accounting sync
        $ledger = LedgerEntry::where('zone_payment_id', $payment->id)->first();
        $this->assertNotNull($ledger);
        $this->assertEquals(15000.00, (float) $ledger->debit);

        // Check cheque register
        $this->assertDatabaseHas('cheque_records', [
            'cheque_no' => 'CHQ-554433',
            'bank_name' => 'Islami Bank',
            'amount' => 15000.00,
            'status' => 'received',
        ]);
    }

    public function test_cash_flow_statement_calculation(): void
    {
        $service = app(AccountingService::class);
        $cf = $service->getCashFlow(now()->startOfMonth()->toDateString(), now()->endOfDay()->toDateString());

        $this->assertArrayHasKey('rows', $cf);
        $this->assertArrayHasKey('totals', $cf);
        $this->assertGreaterThan(0, count($cf['rows']));

        // Verify closing balance equation for each row
        foreach ($cf['rows'] as $row) {
            $expectedCb = $row['ob'] + $row['inflow'] + $row['b2b_in'] - $row['outflow'] - $row['b2b_out'] - $row['expense'];
            $this->assertEquals($expectedCb, $row['cb']);
        }
    }

    public function test_income_statement_and_balance_sheet_calculation(): void
    {
        $service = app(AccountingService::class);

        // Income Statement
        $pnl = $service->getIncomeStatement(now()->startOfMonth()->toDateString(), now()->endOfDay()->toDateString());
        $this->assertArrayHasKey('revenue', $pnl);
        $this->assertArrayHasKey('gross_profit', $pnl);
        $this->assertArrayHasKey('total_expense', $pnl);
        $this->assertArrayHasKey('net_profit', $pnl);
        $this->assertEquals($pnl['revenue'] - $pnl['cogs'], $pnl['gross_profit']);
        $this->assertEquals($pnl['gross_profit'] - $pnl['total_expense'], $pnl['net_profit']);

        // Balance Sheet
        $bs = $service->getBalanceSheet(now()->startOfMonth()->toDateString(), now()->endOfDay()->toDateString());
        $this->assertArrayHasKey('assets', $bs);
        $this->assertArrayHasKey('liabilities', $bs);
        $this->assertArrayHasKey('equity', $bs);
        $this->assertArrayHasKey('pnl', $bs);
    }

    public function test_voucher_approval_workflow(): void
    {
        $voucher = Voucher::create([
            'voucher_type' => 'journal',
            'date' => now(),
            'amount' => 1000.00,
            'status' => 'raw',
            'description' => 'Test Audit Voucher',
        ]);

        $this->assertEquals('raw', $voucher->status);

        $voucher->check($this->user);
        $this->assertEquals('checked', $voucher->status);
        $this->assertEquals($this->user->id, $voucher->checked_by);

        $voucher->approve($this->user);
        $this->assertEquals('approved', $voucher->status);
        $this->assertEquals($this->user->id, $voucher->approved_by);
    }

    public function test_accounting_filament_pages_render_for_authenticated_user(): void
    {
        $this->actingAs($this->user);

        // Test Resource Index Pages
        $this->get(CashBankAccountResource::getUrl('index'))->assertSuccessful();
        $this->get(VoucherResource::getUrl('index'))->assertSuccessful();

        // Test Custom Audit and Financial Statements Pages
        $this->get(DaybookPage::getUrl())->assertSuccessful();
        $this->get(LedgerReportPage::getUrl())->assertSuccessful();
        $this->get(CashFlowPage::getUrl())->assertSuccessful();
        $this->get(CashFlowDetailPage::getUrl())->assertSuccessful();
        $this->get(BalanceSheetPage::getUrl())->assertSuccessful();
        $this->get(IncomeStatementPage::getUrl())->assertSuccessful();
    }

    public function test_reseller_settlement_credits_the_selected_main_bank_and_reverses_the_same_posting(): void
    {
        $zonePop = Pop::create(['name' => 'Zone POP', 'code' => 'ZONE-X']);
        $zone = Zone::create(['name' => 'Settlement Zone', 'pop_id' => $zonePop->id, 'balance' => -1000]);
        $zoneCash = CashBankAccount::where('pop_id', $zonePop->id)->firstOrFail();
        $mainBank = CashBankAccount::create([
            'name' => 'Main Bank',
            'type' => 'bank',
            'pop_id' => $this->pop->id,
            'current_balance' => 300,
            'is_active' => true,
        ]);
        $this->actingAs($this->user);

        Livewire::test(ListZones::class)
            ->call('openModal', $zone->id, 'payment')
            ->assertSee('Main Bank')
            ->call('executeAddZonePayment', $zone->id, [
                'amount' => 500,
                'payment_method' => 'Bank Transfer',
                'cash_bank_account_id' => $mainBank->id,
            ])
            ->assertHasNoErrors();

        $payment = $zone->payments()->firstOrFail();

        $this->assertSame('-500.00', $zone->fresh()->balance);
        $this->assertSame('800.00', $mainBank->fresh()->current_balance);
        $this->assertSame('0.00', $zoneCash->fresh()->current_balance);
        $this->assertDatabaseHas('ledger_entries', [
            'zone_payment_id' => $payment->id,
            'zone_id' => $zone->id,
            'cash_bank_account_id' => $mainBank->id,
            'pop_id' => $this->pop->id,
            'debit' => 500,
        ]);

        $payment->delete();

        $this->assertSame('-1000.00', $zone->fresh()->balance);
        $this->assertSame('300.00', $mainBank->fresh()->current_balance);
        $this->assertDatabaseMissing('ledger_entries', [
            'zone_id' => $zone->id,
            'cash_bank_account_id' => $mainBank->id,
            'debit' => 500,
        ]);
    }

    public function test_rejected_receiving_account_rolls_back_the_zone_payment_and_balance(): void
    {
        $zonePop = Pop::create(['name' => 'Zone POP', 'code' => 'ZONE-X']);
        $zone = Zone::create(['name' => 'Settlement Zone', 'pop_id' => $zonePop->id, 'balance' => 0]);
        $zoneCash = CashBankAccount::where('pop_id', $zonePop->id)->firstOrFail();

        try {
            $zone->addPayment(['amount' => 500, 'cash_bank_account_id' => $zoneCash->id]);
            $this->fail('A zone drawer cannot receive a main-panel settlement.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cash_bank_account_id', $exception->errors());
        }

        $this->assertSame('0.00', $zone->fresh()->balance);
        $this->assertSame('0.00', $zoneCash->fresh()->current_balance);
        $this->assertDatabaseCount('zone_payments', 0);
    }

    public function test_clearing_a_linked_zone_cheque_only_posts_the_settlement_once(): void
    {
        $zone = Zone::create(['name' => 'Cheque Settlement Zone', 'pop_id' => $this->pop->id]);
        $account = CashBankAccount::where('name', 'Signal Icon')->firstOrFail();
        $openingBalance = (float) $account->current_balance;
        $this->actingAs($this->user);

        $payment = $zone->addPayment([
            'amount' => 1200,
            'payment_method' => 'cheque',
            'cheque_number' => 'ZONE-CHEQUE-001',
            'cheque_bank' => 'Test Bank',
            'cash_bank_account_id' => $account->id,
        ]);
        $cheque = ChequeRecord::where('zone_payment_id', $payment->id)->firstOrFail();

        Livewire::test(ListChequeRecords::class)
            ->callTableAction('mark_cleared', $cheque)
            ->assertHasNoTableActionErrors();

        $this->assertSame('cleared', $cheque->fresh()->status);
        $this->assertEquals($openingBalance + 1200, (float) $account->fresh()->current_balance);
        $this->assertSame('1200.00', $zone->fresh()->balance);
    }

    public function test_cash_flow_uses_posted_ledger_movements_and_preserves_opening_balances(): void
    {
        $account = CashBankAccount::create([
            'name' => 'Report test drawer',
            'type' => 'cash',
            'account_head_id' => AccountHead::where('code', '1100')->value('id'),
            'current_balance' => 900,
            'is_active' => true,
        ]);
        $voucher = app(AccountingService::class)->createVoucher([
            'voucher_type' => 'receipt',
            'category' => 'inflow',
            'date' => '2026-04-03 12:00:00',
            'to_account_id' => $account->id,
            'account_head_id' => AccountHead::where('code', '4000')->value('id'),
            'amount' => 125,
        ]);
        $voucher->update(['to_account_id' => null]);

        $cashFlow = app(AccountingService::class)->getCashFlow('2026-04-01', '2026-04-30');
        $row = collect($cashFlow['rows'])->firstWhere('id', $account->id);

        $this->assertSame(900.0, $row['ob']);
        $this->assertSame(125.0, $row['inflow']);
        $this->assertSame(1025.0, $row['cb']);

        $balanceSheet = app(AccountingService::class)->getBalanceSheet('2026-04-02', '2026-04-30');
        $this->assertSame(125.0, $balanceSheet['assets']['change']);
    }

    public function test_corporate_receipt_posts_once_to_ledger_and_report_uses_collection_date(): void
    {
        $this->freezeTime();
        $this->actingAs($this->user);
        $router = Router::create([
            'name' => 'Billing router',
            'ip_address' => '192.0.2.20',
            'username' => 'admin',
            'password' => 'example',
            'api_port' => 8728,
        ]);
        $package = Package::create(['name' => 'Billing plan', 'price' => 500, 'download_speed' => '10M', 'upload_speed' => '10M', 'mikrotik_profile' => 'billing-plan']);
        $corporate = Subscriber::create([
            'name' => 'Corporate client',
            'phone' => '01700000101',
            'pppoe_username' => 'corporate-report-client',
            'pppoe_password' => 'example',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addMonth(),
            'pop_id' => $this->pop->id,
            'is_corporate' => true,
        ]);
        $zone = Zone::create(['name' => 'Report Zone', 'pop_id' => $this->pop->id]);
        $resellerCustomer = Subscriber::create([
            'name' => 'Reseller customer',
            'phone' => '01700000102',
            'pppoe_username' => 'reseller-report-client',
            'pppoe_password' => 'example',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addMonth(),
            'zone_id' => $zone->id,
        ]);
        $resellerCustomer->receivePayment(amount: 250);
        $invoice = CorporateInvoice::create([
            'subscriber_id' => $corporate->id,
            'invoice_for_month' => now()->subMonth()->format('Y-m'),
            'created_at' => now()->subMonth(),
            'amount' => 1000,
            'total_amount' => 1000,
        ]);
        $account = CashBankAccount::where('name', 'Signal Icon')->firstOrFail();
        $opening = (float) $account->current_balance;

        Livewire::test(ListCorporateInvoices::class)
            ->callTableAction('pay', $invoice, data: [
                'payment_amount' => 350,
                'cash_bank_account_id' => $account->id,
            ])->assertHasNoTableActionErrors();

        $receipt = $invoice->receipts()->sole();
        $this->assertSame('350.00', $invoice->fresh()->paid_amount);
        $this->assertSame('650.00', $invoice->fresh()->due_amount);
        $this->assertSame($opening + 350, (float) $account->fresh()->current_balance);
        $this->assertDatabaseHas('ledger_entries', ['voucher_id' => $receipt->id, 'cash_bank_account_id' => $account->id, 'debit' => 350]);

        $detail = app(AccountingService::class)->getCashFlowDetail(today()->toDateString(), today()->toDateString());
        $this->assertSame(350.0, $detail['corporate_user']['received_amount']);
        $this->assertSame(250.0, $detail['zone']['customer_payment_amount']);
    }

    public function test_reconciliation_previews_then_posts_the_verified_receipt_without_changing_zone_balance(): void
    {
        $zone = Zone::create(['name' => 'Imported Zone', 'pop_id' => $this->pop->id, 'balance' => 800]);
        $payment = ZonePayment::withoutEvents(fn () => $zone->payments()->create([
            'amount' => 800,
            'payment_date' => now()->subMonth(),
            'payment_method' => 'cash',
        ]));
        $account = CashBankAccount::where('name', 'Signal Icon')->firstOrFail();
        $opening = (float) $account->current_balance;
        $options = ['--payment' => $payment->id, '--account' => $account->id, '--balance' => 'excludes'];

        $this->artisan('isp:reconcile-zone-settlements', $options)
            ->expectsOutputToContain('Missing posting')->assertSuccessful();
        $this->assertDatabaseMissing('ledger_entries', ['zone_payment_id' => $payment->id]);
        $this->artisan('isp:reconcile-zone-settlements', $options + ['--apply' => true])
            ->expectsOutputToContain('Posted')->assertSuccessful();
        $this->artisan('isp:reconcile-zone-settlements', $options + ['--apply' => true])
            ->expectsOutputToContain('Already posted')->assertSuccessful();

        $this->assertSame('800.00', $zone->fresh()->balance);
        $this->assertSame($opening + 800, (float) $account->fresh()->current_balance);
        $this->assertSame(2, LedgerEntry::where('zone_payment_id', $payment->id)->count());
    }

    public function test_reconciliation_can_restore_a_missing_account_link_without_crediting_an_already_included_receipt(): void
    {
        $zone = Zone::create(['name' => 'Imported Cheque Zone', 'pop_id' => $this->pop->id]);
        $account = CashBankAccount::where('name', 'Signal Icon')->firstOrFail();
        $payment = $zone->addPayment(['amount' => 120, 'cash_bank_account_id' => $account->id]);
        $debit = LedgerEntry::where('zone_payment_id', $payment->id)->where('debit', '>', 0)->sole();
        $account->refresh();
        $balance = $account->current_balance;
        $debit->update(['cash_bank_account_id' => null, 'account_head_id' => AccountHead::where('code', '1100')->value('id')]);
        $debit->voucher->update(['to_account_id' => null]);
        $payment->updateQuietly(['cash_bank_account_id' => null]);

        $this->artisan('isp:reconcile-zone-settlements', [
            '--payment' => $payment->id,
            '--account' => $account->id,
            '--balance' => 'includes',
            '--apply' => true,
        ])->expectsOutputToContain('Receiving account restored')->assertSuccessful();

        $this->assertSame($account->id, $debit->fresh()->cash_bank_account_id);
        $this->assertSame($account->id, $payment->fresh()->cash_bank_account_id);
        $this->assertSame($balance, $account->fresh()->current_balance);
        $this->assertSame(2, LedgerEntry::where('zone_payment_id', $payment->id)->count());
    }
}
