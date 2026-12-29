<?php

namespace Tests\Feature;

use App\Filament\Pages\LedgerReportPage;
use App\Filament\Resources\BankMappingResource;
use App\Filament\Resources\CashBankAccountResource;
use App\Filament\Resources\CashBankAccountResource\Pages\AccountLedger;
use App\Filament\Resources\CashBankAccountResource\Pages\CashEntry;
use App\Filament\Resources\VendorBillResource\Pages\CreateVendorBill;
use App\Models\AccountHead;
use App\Models\BankMapping;
use App\Models\CashBankAccount;
use App\Models\Pop;
use App\Models\User;
use App\Models\VendorBill;
use App\Models\Voucher;
use App\Models\Zone;
use App\Services\AccountingService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ZoneBankIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $zoneOperator;

    protected Pop $mainPop;

    protected Pop $zonePop;

    protected Zone $zone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mainPop = Pop::create([
            'name' => 'Main_POP',
            'code' => 'HQ-01',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->zonePop = Pop::create([
            'name' => 'ALADIPUR_POP',
            'code' => 'ALD-01',
            'is_main' => false,
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Super Admin',
            'username' => 'admin@signalicon',
            'email' => 'admin@signalicon.com',
            'role' => 'Operations',
            'pop_id' => $this->mainPop->id,
            'status' => 'active',
        ]);

        $this->zone = Zone::create([
            'name' => 'ALADIPUR_ZONE',
            'sdt_id' => '1000',
            'pop_id' => $this->zonePop->id,
            'login_username' => 'khalek@signalicon',
            'password' => Hash::make('Admin@Emon@2026#'),
            'plain_password_hint' => 'Admin@Emon@2026#',
            'contact_name' => 'Khalek Mollah',
            'phone' => '01744949686',
            'status' => 'active',
            'menu_permissions' => ['dashboard', 'subscribers', 'payments', 'ledgers'],
            'action_permissions' => ['add_subscriber', 'renew_subscriber'],
        ]);

        $this->zoneOperator = User::where('username', 'khalek@signalicon')->first();
    }

    public function test_zone_creation_auto_provisions_account_with_pop_name(): void
    {
        $cashAccount = CashBankAccount::where('pop_id', $this->zonePop->id)->first();

        $this->assertNotNull($cashAccount, 'Cash account should be auto-provisioned on Zone creation');
        $this->assertEquals('ALADIPUR_ZONE', $cashAccount->name, 'Default account name should be the Zone name');
        $this->assertEquals('cash', $cashAccount->type);
        $this->assertSame('0.00', $cashAccount->cash_limit);
        $this->assertEquals($this->zonePop->id, $cashAccount->pop_id);
    }

    public function test_unconfigured_legacy_zone_owner_sees_accounts_without_granting_staff_access(): void
    {
        $this->zone->update(['menu_permissions' => null]);
        $staff = User::factory()->create(['pop_id' => $this->zonePop->id]);
        $url = route('filament.zone.resources.cash-bank-accounts.index');

        $this->actingAs($this->zoneOperator->refresh())
            ->get($url)
            ->assertSee('Cash/Bank List')
            ->assertSee($this->zone->name);

        $this->flushSession()->actingAs($staff)->get($url)->assertForbidden();
    }

    public function test_zone_owner_can_view_accounts_with_empty_permissions_but_cannot_post_cash_entries(): void
    {
        $this->zone->update(['menu_permissions' => ['dashboard'], 'action_permissions' => null, 'permissions' => null]);
        $url = route('filament.zone.resources.cash-bank-accounts.index');

        $this->actingAs($this->zoneOperator->refresh())->get($url)->assertSuccessful();

        $this->zone->update(['menu_permissions' => []]);
        $this->actingAs($this->zoneOperator->refresh())->get($url)
            ->assertSee('Cash Balance List')
            ->assertDontSee('aria-label="Cash Transfer"', false);

        $account = CashBankAccount::where('pop_id', $this->zonePop->id)->sole();
        $this->get(route('filament.zone.resources.cash-bank-accounts.entry', ['operation' => 'transfer', 'account' => $account->id]))
            ->assertForbidden();
    }

    public function test_zone_operator_only_sees_own_pop_accounts(): void
    {
        // Create a main POP bank account
        CashBankAccount::create([
            'name' => 'Company Bank - Dutch Bangla',
            'type' => 'bank',
            'pop_id' => $this->mainPop->id,
            'current_balance' => 500000.00,
            'is_active' => true,
        ]);

        // Create another zone's account
        $otherPop = Pop::create([
            'name' => 'OTHER_POP',
            'code' => 'OTH-01',
            'is_main' => false,
            'is_active' => true,
        ]);
        CashBankAccount::create([
            'name' => 'Other Zone Account',
            'type' => 'cash',
            'pop_id' => $otherPop->id,
            'current_balance' => 1000.00,
            'is_active' => true,
        ]);

        // Zone operator scoped query should only return their POP's accounts
        $this->actingAs($this->zoneOperator);
        $query = CashBankAccountResource::getEloquentQuery();
        $results = $query->get();

        foreach ($results as $account) {
            $this->assertEquals($this->zonePop->id, $account->pop_id,
                "Zone operator should only see accounts belonging to their POP, got: {$account->name}");
        }

        $this->assertTrue($results->count() >= 1, 'Zone should have at least the auto-provisioned account');
    }

    public function test_main_bank_list_excludes_zone_accounts(): void
    {
        $mainBank = CashBankAccount::create([
            'name' => 'Company Bank',
            'type' => 'bank',
            'pop_id' => $this->mainPop->id,
            'current_balance' => 100000.00,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);
        $zoneBank = CashBankAccount::where('pop_id', $this->zonePop->id)->firstOrFail();
        $this->assertSame([$mainBank->id], CashBankAccountResource::getEloquentQuery()->pluck('id')->all());
        $this->get(route('filament.admin.resources.cash-bank-accounts.edit', $zoneBank))->assertNotFound();
    }

    public function test_reseller_bill_entry_creates_a_bill_for_its_own_pop(): void
    {
        $this->zone->update(['menu_permissions' => ['bill_entry']]);
        $this->actingAs($this->zoneOperator->refresh());
        Filament::setCurrentPanel(Filament::getPanel('zone'));

        Livewire::test(CreateVendorBill::class)
            ->fillForm([
                'vendor_name' => 'Local Supplier',
                'amount' => 1500,
                'bill_no' => 'LOCAL-55',
                'bill_date' => '2026-10-01',
                'due_date' => '2026-10-15',
                'period_from' => '2026-09-01',
                'period_to' => '2026-09-30',
                'pop_id' => $this->mainPop->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.zone.resources.vendor-bills.index'));

        $this->assertDatabaseHas('vendor_bills', [
            'bill_no' => 'LOCAL-55',
            'pop_id' => $this->zonePop->id,
            'created_by' => $this->zoneOperator->id,
            'status' => 'unpaid',
        ]);
    }

    public function test_reseller_with_bill_access_cannot_open_a_main_panel_bill(): void
    {
        $this->zone->update(['menu_permissions' => ['bill_entry']]);
        $bill = VendorBill::create([
            'vendor_name' => 'Main Supplier',
            'amount' => 850,
            'bill_date' => '2026-10-01',
            'pop_id' => $this->mainPop->id,
        ]);

        $this->actingAs($this->zoneOperator->refresh())
            ->get(route('filament.zone.resources.vendor-bills.edit', $bill))
            ->assertNotFound();
    }

    public function test_zone_operator_bank_mapping_is_isolated(): void
    {
        // Create main POP account and mapping
        $mainAccount = CashBankAccount::create([
            'name' => 'Main Cash Drawer',
            'type' => 'cash',
            'pop_id' => $this->mainPop->id,
            'current_balance' => 10000.00,
            'is_active' => true,
        ]);
        BankMapping::create([
            'cash_bank_account_id' => $mainAccount->id,
            'user_id' => $this->admin->id,
            'can_deposit' => true,
            'can_withdraw' => true,
        ]);

        // Create zone account mapping
        $zoneAccount = CashBankAccount::where('pop_id', $this->zonePop->id)->first();
        BankMapping::create([
            'cash_bank_account_id' => $zoneAccount->id,
            'user_id' => $this->zoneOperator->id,
            'can_deposit' => true,
            'can_withdraw' => false,
        ]);

        // Zone operator should only see their own mappings
        $this->actingAs($this->zoneOperator);
        $query = BankMappingResource::getEloquentQuery();
        $results = $query->get();

        foreach ($results as $mapping) {
            $account = CashBankAccount::find($mapping->cash_bank_account_id);
            $this->assertEquals($this->zonePop->id, $account->pop_id,
                'Zone operator should only see bank mappings for their POP accounts');
        }

        $this->assertCount(1, $results, 'Zone operator should see exactly 1 mapping');
    }

    public function test_main_bank_assignment_limits_staff_to_one_account_and_view_only_blocks_entries(): void
    {
        $employee = User::factory()->for($this->mainPop)->create([
            'menu_permissions' => ['cash_bank_list', 'ledger_report', 'bank_mapping'],
            'action_permissions' => [],
        ]);
        $assigned = CashBankAccount::create(['name' => 'Employee Drawer', 'type' => 'cash', 'pop_id' => $this->mainPop->id]);
        $other = CashBankAccount::create(['name' => 'HQ Operating Bank', 'type' => 'bank', 'pop_id' => $this->mainPop->id]);
        $this->actingAs($this->admin);

        Livewire::test(BankMappingResource\Pages\ListBankMappings::class)
            ->callAction('assignBankCash', data: [
                'cash_bank_account_id' => $assigned->id,
                'user_id' => $employee->id,
                'permission' => 'view',
            ])
            ->assertHasNoActionErrors()
            ->assertSee('View Only');

        $this->assertDatabaseHas('bank_mappings', [
            'cash_bank_account_id' => $assigned->id,
            'user_id' => $employee->id,
            'can_deposit' => false,
            'can_withdraw' => false,
        ]);

        $this->actingAs($employee)->get(route('filament.admin.resources.cash-bank-accounts.index'))
            ->assertSee($assigned->name)
            ->assertDontSee($other->name)
            ->assertDontSee('aria-label="Expense Entry"', false);
        $this->get(route('filament.admin.resources.cash-bank-accounts.ledger', $assigned))->assertSuccessful();
        $this->get(route('filament.admin.resources.cash-bank-accounts.ledger', $other))->assertNotFound();
        $this->get(route('cash-accounts.ledger.export', ['account' => $other->id, 'format' => 'csv']))->assertNotFound();
        $this->get(route('filament.admin.resources.cash-bank-accounts.entry', ['operation' => 'expense', 'account' => $assigned->id]))
            ->assertForbidden();
        $this->get(route('filament.admin.resources.bank-mappings.create'))->assertForbidden();
    }

    public function test_main_bank_assignment_rejects_a_second_mapping_and_can_be_reassigned_by_editing(): void
    {
        $this->actingAs($this->admin);
        $employee = User::factory()->for($this->mainPop)->create([
            'menu_permissions' => ['cash_bank_list'],
            'action_permissions' => [],
        ]);
        $oldAccount = CashBankAccount::create(['name' => 'Old staff drawer', 'type' => 'cash', 'pop_id' => $this->mainPop->id]);
        $newAccount = CashBankAccount::create(['name' => 'New staff drawer', 'type' => 'cash', 'pop_id' => $this->mainPop->id]);
        $assignment = BankMapping::create([
            'user_id' => $employee->id, 'cash_bank_account_id' => $oldAccount->id,
            'can_deposit' => false, 'can_withdraw' => false,
        ]);

        Livewire::test(BankMappingResource\Pages\CreateBankMapping::class)
            ->fillForm(['user_id' => $employee->id, 'cash_bank_account_id' => $newAccount->id, 'permission' => 'entry'])
            ->call('create')
            ->assertHasFormErrors(['user_id']);

        Livewire::test(BankMappingResource\Pages\EditBankMapping::class, ['record' => $assignment->id])
            ->assertFormSet(['permission' => 'view'])
            ->fillForm(['cash_bank_account_id' => $newAccount->id, 'permission' => 'entry'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('bank_mappings', [
            'id' => $assignment->id, 'user_id' => $employee->id, 'cash_bank_account_id' => $newAccount->id,
            'can_deposit' => true, 'can_withdraw' => true,
        ]);
        $this->assertDatabaseCount('bank_mappings', 1);
        $this->actingAs($employee)->get(route('filament.admin.resources.cash-bank-accounts.entry', [
            'operation' => 'expense', 'account' => $newAccount->id,
        ]))->assertSuccessful();
        $this->get(route('filament.admin.resources.cash-bank-accounts.entry', [
            'operation' => 'expense', 'account' => $oldAccount->id,
        ]))->assertNotFound();
    }

    public function test_main_bank_mapping_list_excludes_zone_users_and_accounts(): void
    {
        $mainAccount = CashBankAccount::create([
            'name' => 'Main Cash',
            'type' => 'cash',
            'pop_id' => $this->mainPop->id,
            'current_balance' => 5000.00,
            'is_active' => true,
        ]);
        $mainMapping = BankMapping::create([
            'cash_bank_account_id' => $mainAccount->id,
            'user_id' => $this->admin->id,
        ]);

        $zoneAccount = CashBankAccount::where('pop_id', $this->zonePop->id)->first();
        BankMapping::create([
            'cash_bank_account_id' => $zoneAccount->id,
            'user_id' => $this->zoneOperator->id,
        ]);

        $this->actingAs($this->admin);
        $query = BankMappingResource::getEloquentQuery();
        $results = $query->get();

        $this->assertSame([$mainMapping->id], $results->modelKeys());
    }

    public function test_default_account_always_exists_for_each_zone(): void
    {
        // Create a second zone
        $secondPop = Pop::create([
            'name' => 'AYMAPUR_POP',
            'code' => 'AYM-01',
            'is_main' => false,
            'is_active' => true,
        ]);

        Zone::create([
            'name' => 'AYMAPUR_ZONE',
            'sdt_id' => '1001',
            'pop_id' => $secondPop->id,
            'login_username' => 'aymapur@signalicon',
            'password' => Hash::make('Admin@Emon@2026#'),
            'contact_name' => 'Aymapur Contact',
            'phone' => '01711223344',
            'status' => 'active',
        ]);

        // First zone's account
        $firstZoneAccount = CashBankAccount::where('pop_id', $this->zonePop->id)->first();
        $this->assertNotNull($firstZoneAccount);
        $this->assertEquals('ALADIPUR_ZONE', $firstZoneAccount->name);

        // Second zone's account
        $secondZoneAccount = CashBankAccount::where('pop_id', $secondPop->id)->first();
        $this->assertNotNull($secondZoneAccount, 'Second zone should also get an auto-provisioned account');
        $this->assertEquals('AYMAPUR_ZONE', $secondZoneAccount->name, 'Account name should be the Zone name');
    }

    public function test_cash_bank_menu_does_not_grant_the_mapping_menu(): void
    {
        $this->zone->update(['menu_permissions' => ['dashboard', 'cash_bank_list']]);
        $this->actingAs($this->zoneOperator->refresh());

        $this->get(route('filament.zone.resources.cash-bank-accounts.index'))->assertSuccessful();
        $this->get(route('filament.zone.resources.bank-mappings.index'))->assertForbidden();
    }

    public function test_reseller_cash_balance_list_has_transfer_and_expense_links_and_refuses_account_editing(): void
    {
        $account = CashBankAccount::where('pop_id', $this->zonePop->id)->sole();
        $this->actingAs($this->zoneOperator);

        $this->get(route('filament.zone.resources.cash-bank-accounts.index'))
            ->assertSeeInOrder(['Cash Balance List', 'Name', 'Balance', 'Transfer', 'Expense', 'Cash Limit', 'TOTAL:'])
            ->assertSee('aria-label="Cash Transfer"', false)
            ->assertSee('aria-label="Expense Entry"', false);
        $this->get(route('filament.zone.resources.cash-bank-accounts.edit', $account))->assertSuccessful();
        $this->assertFalse(CashBankAccountResource::canDelete($account));
    }

    public function test_main_panel_uses_the_cash_balance_list_without_edit_controls(): void
    {
        $account = CashBankAccount::create(['name' => 'Main Cash', 'pop_id' => $this->mainPop->id, 'type' => 'cash', 'is_active' => true]);
        $this->actingAs($this->admin)
            ->get(route('filament.admin.resources.cash-bank-accounts.index'))
            ->assertSuccessful()
            ->assertSeeInOrder(['Cash Balance List', 'Name', 'Balance', 'Transfer', 'Expense', 'Cash Limit', 'TOTAL:'])
            ->assertDontSee('New Cash/Bank Account');

        foreach (['transfer', 'expense'] as $operation) {
            $this->get(route('filament.admin.resources.cash-bank-accounts.entry', ['operation' => $operation, 'account' => $account->id]))->assertSuccessful();
        }
    }

    public function test_main_cash_in_debits_the_opened_drawer_and_credits_the_selected_source_once(): void
    {
        $this->actingAs($this->admin);
        $source = CashBankAccount::create(['name' => 'Source Drawer', 'pop_id' => $this->mainPop->id,
            'type' => 'cash', 'current_balance' => 100, 'is_active' => true]);
        $destination = CashBankAccount::create(['name' => 'Receiving Drawer', 'pop_id' => $this->mainPop->id,
            'type' => 'cash', 'current_balance' => 20, 'is_active' => true]);

        $url = route('filament.admin.resources.cash-bank-accounts.entry', [
            'operation' => 'cash-in', 'account' => $destination->id,
        ]);
        $this->get(route('filament.admin.resources.cash-bank-accounts.index'))->assertSee($url);
        $this->get($url)->assertSeeInOrder(['Cash IN', 'From', 'Source Drawer', 'To', 'Receiving Drawer', 'Submit']);

        $page = Livewire::withQueryParams(['account' => $destination->id])->test(CashEntry::class, ['operation' => 'cash-in'])
            ->set('data', ['credit_type' => 'cash', 'debit_type' => 'cash', 'from' => $destination->id,
                'amount' => '25.50', 'date' => '2026-11-25T11:10', 'description' => 'Cash put into receiving drawer'])
            ->call('postEntry')
            ->assertHasErrors(['data.from' => 'in']);
        $page->set('data.from', $source->id)->call('postEntry')->call('postEntry')->assertHasNoErrors();

        $voucher = Voucher::sole();
        $this->assertSame('contra', $voucher->voucher_type);
        $this->assertSame('74.50', $source->fresh()->current_balance);
        $this->assertSame('45.50', $destination->fresh()->current_balance);
        $this->assertSame('25.50', $voucher->ledgerEntries()->where('cash_bank_account_id', $destination->id)->sole()->debit);
    }

    public function test_reseller_staff_can_only_see_explicitly_mapped_accounts(): void
    {
        $this->zone->update(['menu_permissions' => ['cash_bank_list', 'ledger_report']]);
        $employee = User::factory()->for($this->zonePop)->create(['menu_permissions' => ['cash_bank_list', 'ledger_report']]);
        $assigned = CashBankAccount::create(['name' => 'Assigned Branch Drawer', 'zone_id' => $this->zone->id, 'pop_id' => $this->zonePop->id, 'type' => 'cash']);
        $unassigned = CashBankAccount::create(['name' => 'Shared Branch Bank', 'zone_id' => $this->zone->id, 'pop_id' => $this->zonePop->id, 'type' => 'bank']);
        BankMapping::create(['cash_bank_account_id' => $assigned->id, 'user_id' => $employee->id,
            'can_deposit' => false, 'can_withdraw' => false]);

        $this->actingAs($employee)->get(route('filament.zone.resources.cash-bank-accounts.index'))
            ->assertSee($assigned->name)
            ->assertDontSee($unassigned->name)
            ->assertDontSee('Cash IN');
        $this->get(route('filament.zone.resources.cash-bank-accounts.ledger', $unassigned))->assertNotFound();

        $this->actingAs($this->zoneOperator->refresh());
        Filament::setCurrentPanel(Filament::getPanel('zone'));
        Livewire::withQueryParams(['account' => $unassigned->id])
            ->test(CashEntry::class, ['operation' => 'cash-in'])
            ->assertForbidden();
    }

    public function test_cash_list_opens_the_selected_accounts_ledger_and_exports_only_its_entries(): void
    {
        $this->freezeTime();
        $drawer = CashBankAccount::where('pop_id', $this->zonePop->id)->sole();
        $drawer->update(['current_balance' => 1000]);
        $sibling = CashBankAccount::create([
            'name' => 'Other Local Drawer', 'pop_id' => $this->zonePop->id, 'type' => 'cash', 'is_active' => true,
        ]);
        $head = AccountHead::create(['code' => '4190', 'name' => 'Local Receipts', 'type' => 'income', 'is_active' => true]);
        $accounting = app(AccountingService::class);
        $accounting->recordCashIn($drawer, 200, $head, 'Selected account receipt', $this->zoneOperator);
        $accounting->recordCashIn($sibling, 50, $head, 'Other local receipt', $this->zoneOperator);
        $url = route('filament.zone.resources.cash-bank-accounts.ledger', $drawer);
        $this->actingAs($this->zoneOperator);

        $this->get(route('filament.zone.resources.cash-bank-accounts.index'))
            ->assertSee($url)
            ->assertDontSee('ledger-report-page?account_id=');
        $this->get($url)
            ->assertSee('Ledger Report')
            ->assertSee('Selected account receipt')
            ->assertDontSee('Other local receipt')
            ->assertSee('1,000.00')
            ->assertSee('1,200.00');

        foreach (['csv', 'xlsx'] as $format) {
            $download = $this->get(route('cash-accounts.ledger.export', [
                'account' => $drawer->id, 'format' => $format, 'voucher_type' => 'all',
                'counter_account' => 'all', 'from' => now()->subDays(7)->toDateString(), 'to' => now()->toDateString(),
            ]))->assertDownload("ledger-{$drawer->id}.{$format}");
            $file = $download->baseResponse->getFile()->getPathname();
            if ($format === 'csv') {
                $this->assertStringContainsString('Selected account receipt', file_get_contents($file));
                $this->assertStringNotContainsString('Other local receipt', file_get_contents($file));
            }
            unlink($file);
        }

        Filament::setCurrentPanel(Filament::getPanel('zone'));
        Livewire::test(AccountLedger::class, ['record' => $drawer->id])
            ->set('draft.voucher_type', 'expense')
            ->call('applyFilters')
            ->assertHasNoErrors()
            ->assertDontSee('Selected account receipt');
    }

    public function test_reseller_account_ledger_does_not_resolve_a_main_panel_bank_account(): void
    {
        $foreign = CashBankAccount::create([
            'name' => 'Main Bank', 'pop_id' => $this->mainPop->id, 'type' => 'bank', 'is_active' => true,
        ]);

        $this->actingAs($this->zoneOperator)
            ->get(route('filament.zone.resources.cash-bank-accounts.ledger', $foreign))
            ->assertNotFound();
        $this->get(route('cash-accounts.ledger.export', ['account' => $foreign->id, 'format' => 'csv']))->assertNotFound();
    }

    public function test_reseller_receipt_and_withdrawal_post_balanced_vouchers_after_review(): void
    {
        $this->actingAs($this->zoneOperator);
        Filament::setCurrentPanel(Filament::getPanel('zone'));
        $drawer = CashBankAccount::where('pop_id', $this->zonePop->id)->sole();
        $source = AccountHead::create(['code' => '4190', 'name' => 'Other Receipts', 'type' => 'income', 'is_active' => true]);
        $expense = AccountHead::create(['code' => '6190', 'name' => 'Office Expense', 'type' => 'expense', 'is_active' => true]);
        $date = '2026-11-25T11:10';

        $this->get(route('filament.zone.resources.cash-bank-accounts.entry', ['operation' => 'voucher']))
            ->assertSee('Accounting Entry');

        $receipt = Livewire::test(CashEntry::class, ['operation' => 'voucher'])
            ->set('data', ['credit_type' => 'source', 'from' => $source->id, 'debit_type' => 'cash', 'to' => $drawer->id,
                'amount' => '500.25', 'date' => $date, 'description' => 'Cash receipt'])
            ->call('reviewEntry')
            ->assertHasNoErrors();
        $this->assertDatabaseCount('vouchers', 0);
        $receipt->call('postEntry')->assertRedirect(route('filament.zone.resources.cash-bank-accounts.index'));

        Livewire::withQueryParams(['account' => $drawer->id])->test(CashEntry::class, ['operation' => 'expense'])
            ->set('data', ['credit_type' => 'cash', 'debit_type' => 'expense', 'to' => $expense->id,
                'amount' => '120.25', 'date' => $date, 'description' => 'Local cash withdrawal'])
            ->call('reviewEntry')
            ->call('postEntry')
            ->assertHasNoErrors();

        $this->assertSame('380.00', $drawer->refresh()->current_balance);
        $receiptVoucher = Voucher::where('voucher_type', 'receipt')->sole();
        $withdrawalVoucher = Voucher::where('voucher_type', 'expense')->sole();
        $this->assertSame('2026-11-25 11:10', $receiptVoucher->date->format('Y-m-d H:i'));
        $this->assertSame('500.25', $receiptVoucher->ledgerEntries()->where('cash_bank_account_id', $drawer->id)->sole()->debit);
        $this->assertSame('120.25', $withdrawalVoucher->ledgerEntries()->where('cash_bank_account_id', $drawer->id)->sole()->credit);
        $this->assertSame('120.25', $withdrawalVoucher->ledgerEntries()->where('account_head_id', $expense->id)->sole()->debit);
    }

    public function test_reseller_transfer_refuses_a_destination_outside_its_zone(): void
    {
        $drawer = CashBankAccount::where('pop_id', $this->zonePop->id)->sole();
        $foreign = CashBankAccount::create(['name' => 'Main Drawer', 'pop_id' => $this->mainPop->id, 'type' => 'cash', 'is_active' => true]);
        $this->actingAs($this->zoneOperator);

        Livewire::withQueryParams(['account' => $drawer->id])->test(CashEntry::class, ['operation' => 'transfer'])
            ->set('data', ['credit_type' => 'cash', 'debit_type' => 'cash', 'to' => $foreign->id,
                'amount' => '15.00', 'date' => '2026-11-25T11:10', 'description' => 'Out of zone'])
            ->call('reviewEntry')
            ->assertHasErrors(['data.to' => 'in']);

        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_reseller_transfer_posts_once_between_accounts_in_its_zone(): void
    {
        $drawer = CashBankAccount::where('pop_id', $this->zonePop->id)->sole();
        $drawer->update(['current_balance' => 100]);
        $destination = CashBankAccount::create(['name' => 'Bank Clearing', 'zone_id' => $this->zone->id, 'pop_id' => $this->zonePop->id,
            'type' => 'bank', 'current_balance' => 0, 'is_active' => true]);
        $this->actingAs($this->zoneOperator);
        Filament::setCurrentPanel(Filament::getPanel('zone'));

        Livewire::withQueryParams(['account' => $drawer->id])->test(CashEntry::class, ['operation' => 'transfer'])
            ->set('data', ['credit_type' => 'cash', 'debit_type' => 'cash', 'to' => $destination->id,
                'amount' => '15.00', 'date' => '2026-11-25T11:10', 'description' => 'Transfer to bank'])
            ->call('reviewEntry')
            ->call('postEntry')
            ->call('postEntry')
            ->assertHasNoErrors();

        $this->assertSame('85.00', $drawer->refresh()->current_balance);
        $this->assertSame('15.00', $destination->refresh()->current_balance);
        $this->assertSame('contra', Voucher::sole()->voucher_type);
    }

    public function test_view_only_mapping_disables_entries_and_accounts_without_access_are_hidden(): void
    {
        $this->zone->update(['menu_permissions' => ['cash_bank_list', 'ledger_report']]);
        $staff = User::factory()->for($this->zonePop)->create(['menu_permissions' => ['cash_bank_list', 'ledger_report']]);
        $visible = CashBankAccount::where('pop_id', $this->zonePop->id)->firstOrFail();
        BankMapping::create([
            'cash_bank_account_id' => $visible->id,
            'user_id' => $staff->id,
            'can_deposit' => false,
            'can_withdraw' => false,
        ]);
        $restricted = CashBankAccount::create([
            'name' => 'Restricted Zone Drawer',
            'zone_id' => $this->zone->id,
            'pop_id' => $this->zonePop->id,
            'type' => 'cash',
            'user_id' => $this->admin->id,
            'current_balance' => 12345,
            'is_active' => true,
        ]);

        $this->actingAs($staff);

        $this->get(route('filament.zone.resources.cash-bank-accounts.index'))
            ->assertSee($visible->name)
            ->assertDontSee($restricted->name)
            ->assertDontSee('aria-label="Cash Transfer"', false)
            ->assertDontSee('aria-label="Expense Entry"', false);
        $this->get(route('filament.zone.resources.cash-bank-accounts.entry', [
            'operation' => 'transfer',
            'account' => $visible->id,
        ]))->assertForbidden();

        Livewire::withQueryParams(['account_id' => $restricted->id])
            ->test(LedgerReportPage::class)
            ->assertDontSee($restricted->name)
            ->assertDontSee('12,345');
    }

    public function test_zone_owner_can_map_own_drawer_to_zone_staff_as_view_only(): void
    {
        $this->zone->update([
            'menu_permissions' => ['bank_mapping', 'cash_bank_list'],
            'action_permissions' => ['bank_manage_mappings'],
        ]);
        $staff = User::factory()->create(['pop_id' => $this->zonePop->id]);
        $zoneBank = CashBankAccount::where('pop_id', $this->zonePop->id)->firstOrFail();
        $mainBank = CashBankAccount::create(['name' => 'Main Only Bank', 'type' => 'bank', 'pop_id' => $this->mainPop->id]);

        $this->actingAs($this->zoneOperator->refresh());

        Livewire::test(BankMappingResource\Pages\CreateBankMapping::class)
            ->fillForm([
                'cash_bank_account_id' => $mainBank->id,
                'user_id' => $staff->id,
                'permission' => 'view',
            ])
            ->call('create')
            ->assertHasFormErrors(['cash_bank_account_id' => 'in']);

        Livewire::test(BankMappingResource\Pages\CreateBankMapping::class)
            ->fillForm([
                'cash_bank_account_id' => $zoneBank->id,
                'user_id' => $staff->id,
                'permission' => 'view',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(CashBankAccount::availableTo($staff)->whereKey($zoneBank->id)->exists());
        $this->assertFalse(CashBankAccount::availableTo($staff, 'can_deposit')->whereKey($zoneBank->id)->exists());
        $this->assertTrue(CashBankAccount::availableTo($this->zoneOperator, 'can_deposit')->whereKey($zoneBank->id)->exists());
    }

    public function test_zone_owner_can_add_a_bank_only_to_an_owned_pop(): void
    {
        $this->zone->update([
            'menu_permissions' => ['cash_bank_list'],
            'action_permissions' => ['bank_manage_accounts'],
        ]);

        $this->actingAs($this->zoneOperator->refresh());

        $account = [
            'name' => 'Reseller Deposit Bank',
            'type' => 'bank',
            'current_balance' => 0,
        ];

        Livewire::test(CashBankAccountResource\Pages\CreateCashBankAccount::class)
            ->fillForm([...$account, 'pop_id' => $this->mainPop->id])
            ->call('create')
            ->assertHasFormErrors(['pop_id' => 'in']);

        Livewire::test(CashBankAccountResource\Pages\CreateCashBankAccount::class)
            ->fillForm([...$account, 'pop_id' => $this->zonePop->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('cash_bank_accounts', [
            'name' => 'Reseller Deposit Bank',
            'pop_id' => $this->zonePop->id,
            'user_id' => $this->zoneOperator->id,
        ]);
    }
}
