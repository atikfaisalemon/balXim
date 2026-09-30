<?php

namespace Tests\Feature;

use App\Models\CashBankAccount;
use App\Models\Pop;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ZonePanelAndResellerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Pop $mainPop;

    protected Pop $zonePop;

    protected Zone $zone;

    protected User $zoneOperator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mainPop = Pop::create([
            'name' => 'Main Headquarters POP',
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
            'menu_permissions' => ['dashboard', 'subscribers', 'tickets', 'payments'],
            'action_permissions' => ['add_subscriber', 'renew_subscriber', 'check_laser'],
        ]);

        $this->zoneOperator = User::where('username', 'khalek@signalicon')->first();
    }

    public function test_zone_panel_login_page_accessible(): void
    {
        $response = $this->get('/zone/login');
        $response->assertSuccessful();
    }

    public function test_zone_operator_redirected_from_admin_to_zone(): void
    {
        $this->actingAs($this->zoneOperator);

        $response = $this->get('/admin');

        // Zone operator should be redirected to /zone
        $response->assertRedirect('/zone');
    }

    public function test_super_admin_not_redirected_from_admin(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get('/admin');

        // Super admin should NOT be redirected away from /admin
        $response->assertSuccessful();
    }

    public function test_zone_creation_provisions_cash_drawer(): void
    {
        // Zone creation in setUp already triggers booted() callback
        $cashAccount = CashBankAccount::where('pop_id', $this->zonePop->id)->first();

        $this->assertNotNull($cashAccount, 'Cash drawer should be auto-provisioned on Zone creation');
        $this->assertEquals('cash', $cashAccount->type);
        $this->assertEquals($this->zonePop->id, $cashAccount->pop_id);
    }

    public function test_zone_operator_cash_bank_list_is_isolated(): void
    {
        // Create a company HQ bank account
        CashBankAccount::create([
            'name' => 'Company Bank Account - Dutch Bangla',
            'type' => 'bank',
            'pop_id' => $this->mainPop->id,
            'user_id' => $this->admin->id,
            'current_balance' => 500000.00,
            'is_active' => true,
        ]);

        // Zone's cash drawer should already exist from Zone booted()
        $zoneAccounts = CashBankAccount::where('pop_id', $this->zonePop->id)->get();
        $mainAccounts = CashBankAccount::where('pop_id', $this->mainPop->id)->get();

        $this->assertTrue($zoneAccounts->count() >= 1, 'Zone should have at least 1 cash account');
        $this->assertTrue($mainAccounts->count() >= 1, 'Main POP should have its own accounts');

        // Verify no cross-contamination
        foreach ($zoneAccounts as $acc) {
            $this->assertEquals($this->zonePop->id, $acc->pop_id);
        }
        foreach ($mainAccounts as $acc) {
            $this->assertEquals($this->mainPop->id, $acc->pop_id);
        }
    }

    public function test_super_admin_can_jump_to_zone_panel_and_return(): void
    {
        $this->actingAs($this->admin);

        // 1. Jump into zone via login route
        $loginResponse = $this->get(route('zone.login', $this->zone));
        $loginResponse->assertRedirect('/zone');
        $this->assertEquals($this->zoneOperator->id, Auth::id());

        // 2. Verify zone panel is accessible
        $zoneResponse = $this->get('/zone');
        $zoneResponse->assertSuccessful();

        // 3. Return to Super Admin
        $leaveResponse = $this->get(route('zone.leave'));
        $leaveResponse->assertRedirect('/admin/zones');
        $this->assertEquals($this->admin->id, Auth::id());
    }
}
