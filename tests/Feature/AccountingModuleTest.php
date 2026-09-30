<?php

namespace Tests\Feature;

use App\Filament\Pages\BalanceSheetPage;
use App\Filament\Pages\CashFlowDetailPage;
use App\Filament\Pages\CashFlowPage;
use App\Filament\Pages\DaybookPage;
use App\Filament\Pages\IncomeStatementPage;
use App\Filament\Pages\LedgerReportPage;
use App\Filament\Resources\CashBankAccountResource;
use App\Filament\Resources\VoucherResource;
use App\Models\AccountHead;
use App\Models\CashBankAccount;
use App\Models\LedgerEntry;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Zone;
use App\Models\ZonePayment;
use App\Services\AccountingService;
use Database\Seeders\AccountingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
