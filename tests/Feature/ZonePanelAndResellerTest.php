<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\TaskResource\Pages\ListTasks;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\CashBankAccount;
use App\Models\Pop;
use App\Models\Task;
use App\Models\User;
use App\Models\Zone;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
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
            'password' => Hash::make('fixture-reseller-panel-password'),
            'plain_password_hint' => 'fixture-reseller-panel-password',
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

    public function test_main_session_cannot_open_zone_pages_directly(): void
    {
        $this->actingAs($this->admin)->withSession([
            'zone_dashboard_selected_id' => $this->zone->id,
        ]);

        foreach (['pages.dashboard', 'resources.users.index', 'resources.cash-bank-accounts.index'] as $page) {
            $this->get(route("filament.zone.{$page}"))
                ->assertRedirect(route('filament.admin.pages.dashboard'));
        }
    }

    public function test_main_staff_list_and_export_exclude_zone_users(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('filament.admin.resources.users.index'))
            ->assertSuccessful()
            ->assertDontSee($this->zoneOperator->username);
        $this->get(route('filament.admin.resources.users.view', $this->zoneOperator))
            ->assertNotFound();
        $this->assertStringNotContainsString(
            $this->zoneOperator->username,
            $this->get(route('users.export-csv'))->assertSuccessful()->streamedContent(),
        );
    }

    public function test_limited_main_staff_has_only_assigned_menu_links_and_user_actions(): void
    {
        $staff = User::factory()->create([
            'pop_id' => $this->mainPop->id,
            'status' => 'active',
            'menu_permissions' => ['dashboard', 'list_staff', 'list_customers', 'task_list'],
            'action_permissions' => ['reset_user_pass'],
        ]);
        $colleague = User::factory()->create([
            'pop_id' => $this->mainPop->id,
            'menu_permissions' => ['dashboard'],
            'action_permissions' => [],
        ]);

        $this->actingAs($staff);
        $list = $this->get(route('filament.admin.resources.users.index'));
        $list->assertOk()->assertSee($colleague->name)->assertSee('Reset Password')
            ->assertDontSee('View Password')->assertDontSee('Menu/Link to Role')
            ->assertDontSee('Teams')->assertDontSee('SMS Logs &amp; Messaging', false);
        $this->get(route('filament.admin.resources.users.create'))->assertForbidden();
        $this->get(route('filament.admin.resources.users.view', $colleague))->assertForbidden();
        $this->get(route('filament.admin.resources.users.logged-in'))->assertForbidden();
        $this->get(route('users.export-csv'))->assertForbidden();
        $this->get(route('filament.admin.resources.routers.index'))->assertForbidden();
        $this->get(route('filament.admin.resources.tasks.index'))->assertOk();
        $this->get(route('filament.admin.resources.subscribers.index'))->assertOk();
        $this->get(route('filament.admin.resources.subscribers.create'))->assertForbidden();
        $this->post(route('user.impersonate', $colleague))->assertForbidden();
    }

    public function test_reseller_staff_with_a_removed_pop_can_never_become_main_staff(): void
    {
        $staff = User::factory()->for($this->zone, 'staffZone')->create([
            'reseller_staff' => true,
            'pop_id' => null,
        ]);

        $this->assertSame('zone', $staff->assignedPanelId());
        $this->assertFalse(User::mainPanel()->whereKey($staff->id)->exists());
        $this->assertTrue(User::visibleTo($this->zoneOperator)->whereKey($staff->id)->exists());
        $this->actingAs($this->admin);
        $this->get(route('filament.admin.resources.users.view', $staff))->assertNotFound();
    }

    public function test_reseller_role_templates_and_teams_stay_in_their_workspace(): void
    {
        $this->zone->update([
            'menu_permissions' => ['dashboard', 'users', 'payments'],
            'action_permissions' => ['user_edit_links', 'user_edit_action', 'add_payment'],
        ]);
        $workspace = $this->zoneOperator->fresh()->staffWorkspace();
        $staff = User::factory()->for($this->zone, 'staffZone')->create([
            'reseller_staff' => true,
            'role' => 'Operations',
            'pop_id' => $this->zonePop->id,
        ]);
        DB::table('user_role_permissions')->insert(['role' => 'Operations', 'workspace' => 'main', 'menu_permissions' => '["reports"]']);
        $mainTeam = DB::table('user_teams')->insertGetId(['workspace' => 'main', 'name' => 'Office']);
        $this->actingAs($this->zoneOperator->fresh());
        $page = Livewire::withQueryParams(['teams' => true])->test(ListUsers::class);
        $page->callAction('addTeam', data: ['name' => 'Office'])->assertHasNoActionErrors();
        $page->callAction('assignTeam', data: ['team' => $mainTeam, 'member' => $staff->id])->assertHasActionErrors(['team']);
        $this->assertDatabaseMissing('user_team_members', ['user_team_id' => $mainTeam, 'user_id' => $staff->id]);
        $this->assertDatabaseHas('user_teams', ['name' => 'Office', 'workspace' => $workspace]);

        Livewire::test(ListUsers::class)
            ->callAction('roleMenus', data: ['role' => 'Operations', 'menu_permissions' => ['dashboard']])
            ->assertHasNoActionErrors();

        $this->assertSame(['dashboard'], $staff->fresh()->menu_permissions);
        $this->assertDatabaseHas('user_role_permissions', ['role' => 'Operations', 'workspace' => 'main', 'menu_permissions' => '["reports"]']);
    }

    public function test_zone_staff_list_excludes_main_and_other_zone_staff(): void
    {
        $this->zone->update(['menu_permissions' => ['users']]);
        $staff = User::factory()->create(['pop_id' => $this->zonePop->id, 'name' => 'Local Zone Desk']);
        $foreignPop = Pop::create(['name' => 'Other POP', 'code' => 'OTHER']);
        Zone::create(['name' => 'Other Zone', 'pop_id' => $foreignPop->id]);
        $foreignStaff = User::factory()->create(['pop_id' => $foreignPop->id, 'name' => 'Other Zone Desk']);

        $this->actingAs($this->zoneOperator->refresh())
            ->get(route('filament.zone.resources.users.index'))
            ->assertSuccessful()
            ->assertSee($staff->name)
            ->assertDontSee($this->admin->name)
            ->assertDontSee($foreignStaff->name);
        $this->get(route('filament.zone.resources.users.view', $foreignStaff))->assertNotFound();
    }

    public function test_logged_in_users_lists_only_current_sessions_in_the_reseller_panel(): void
    {
        config(['session.driver' => 'database', 'session.lifetime' => 120]);
        $this->freezeTime();
        $this->zone->update(['menu_permissions' => ['users']]);
        $staff = User::factory()->create(['pop_id' => $this->zonePop->id, 'name' => 'Active Local Desk']);
        $expiredStaff = User::factory()->create(['pop_id' => $this->zonePop->id, 'name' => 'Expired Local Desk']);

        DB::table('sessions')->insert([
            ['id' => 'active-staff', 'user_id' => $staff->id, 'payload' => '', 'last_activity' => now()->subMinute()->timestamp],
            ['id' => 'expired-staff', 'user_id' => $expiredStaff->id, 'payload' => '', 'last_activity' => now()->subHours(3)->timestamp],
            ['id' => 'active-admin', 'user_id' => $this->admin->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ]);

        $this->actingAs($this->zoneOperator->refresh())
            ->get(route('filament.zone.resources.users.logged-in'))
            ->assertSee($staff->name)
            ->assertDontSee($expiredStaff->name)
            ->assertDontSee($this->admin->name);
    }

    public function test_reseller_task_list_excludes_main_panel_tasks(): void
    {
        $localTask = Task::create(['title' => 'Reseller follow-up', 'assigned_to' => $this->zoneOperator->id]);
        $mainTask = Task::create(['title' => 'Main office follow-up', 'assigned_to' => $this->admin->id]);

        $this->actingAs($this->zoneOperator)
            ->get(route('filament.zone.resources.tasks.index'))
            ->assertSee($localTask->title)
            ->assertDontSee($mainTask->title);
    }

    public function test_reseller_cannot_assign_a_task_to_main_panel_staff(): void
    {
        $this->actingAs($this->zoneOperator);

        Livewire::test(ListTasks::class)
            ->callAction('create', data: [
                'title' => 'Outside assignment',
                'assigned_to' => $this->admin->id,
            ])
            ->assertHasActionErrors(['assigned_to' => 'in']);

        $this->assertDatabaseMissing('tasks', ['title' => 'Outside assignment']);
    }

    public function test_logged_in_users_reads_authenticated_file_sessions(): void
    {
        $sessionPath = sys_get_temp_dir().'/signal-icon-sessions-'.Str::uuid();
        File::makeDirectory($sessionPath);
        config(['session.driver' => 'file', 'session.files' => $sessionPath]);
        $staff = User::factory()->create(['pop_id' => $this->mainPop->id, 'name' => 'Signed-in Office Desk']);

        try {
            $session = clone app('session')->driver();
            $session->setId(Str::random(40));
            $session->put(Auth::guard()->getName(), $staff->id);
            $session->save();

            $this->actingAs($this->admin)
                ->get(route('filament.admin.resources.users.logged-in'))
                ->assertSee($staff->name);
        } finally {
            File::deleteDirectory($sessionPath);
        }
    }

    public function test_shared_login_accepts_zone_credentials_and_opens_the_assigned_zone(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->withSession(['url.intended' => route('filament.admin.resources.users.index')]);

        Livewire::test(Login::class)
            ->fillForm(['login' => $this->zoneOperator->username, 'password' => 'fixture-reseller-panel-password'])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.zone.pages.dashboard'));

        $this->assertAuthenticatedAs($this->zoneOperator);
        $this->get('/admin')->assertRedirect('/zone');
        $this->get('/zone')->assertSuccessful()->assertSee($this->zone->name.' Dashboard');
    }

    public function test_shared_login_rejects_an_incorrect_zone_password(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['login' => $this->zoneOperator->username, 'password' => 'incorrect-reseller-password'])
            ->call('authenticate')
            ->assertHasFormErrors(['login']);

        $this->assertGuest();
    }

    public function test_main_panel_has_quick_actions_and_creation_links(): void
    {
        $this->actingAs($this->admin)->get('/admin')
            ->assertSuccessful()
            ->assertSee('aria-label="Quick actions"', false)
            ->assertDontSee('aria-label="Zone account"', false)
            ->assertSee('images/balxim_logo_horizontal.png')
            ->assertSee('aria-label="Search Customer"', false)
            ->assertSee('action="'.route('filament.admin.resources.subscribers.index').'"', false)
            ->assertSee(route('filament.admin.resources.subscribers.create'))
            ->assertSee(route('filament.admin.resources.users.create'))
            ->assertSee(route('filament.admin.resources.corporate-customers.create'));
    }

    public function test_zone_panel_keeps_zone_navigation_without_main_quick_actions(): void
    {
        $this->zone->update(['balance' => -3500.83]);

        $this->actingAs($this->zoneOperator)->get('/zone')
            ->assertSuccessful()
            ->assertSeeInOrder([
                '<style data-zone-topbar-styles>',
                'aria-label="Zone account"',
                'width="36"',
                'height="36"',
                'SDT '.$this->zone->sdt_id,
                $this->zone->name,
                'Balance with Main',
                '−৳3,500.83',
            ], false)
            ->assertSeeTextInOrder(['Dashboard', 'Login Msg', 'MIS Report', 'Online Users (All)', 'Users by Interface', 'Online Users', 'Chart & Report'])
            ->assertSee(route('filament.zone.pages.login-messages-page'))
            ->assertSee(route('filament.zone.pages.dashboard').'#dashboard-reports')
            ->assertSee(route('filament.zone.resources.subscribers.create'))
            ->assertDontSee('aria-label="Quick actions"', false)
            ->assertDontSee(route('filament.admin.resources.subscribers.create'));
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
        $this->get(route('filament.admin.resources.zones.index'))->assertSuccessful();

        $otherZone = Zone::create(['name' => 'Other Test Zone', 'status' => 'active']);

        // 1. Jump into zone via login route
        $loginResponse = $this->get(route('zone.login', $this->zone));
        $loginResponse->assertRedirect('/zone');
        $this->assertEquals($this->zoneOperator->id, Auth::id());

        // 2. Verify zone panel is accessible
        $zoneResponse = $this->get('/zone');
        $zoneResponse->assertSuccessful()
            ->assertSee($this->zone->name.' Dashboard')
            ->assertDontSee('Switch Zone')
            ->assertDontSee($otherZone->name.' Dashboard');
        $this->get('/admin')->assertRedirect('/zone');
        $this->get(route('zone.login', $otherZone))->assertForbidden();

        // 3. Return to Super Admin
        $leaveResponse = $this->get(route('zone.leave'));
        $leaveResponse->assertRedirect('/admin/zones');
        $this->assertEquals($this->admin->id, Auth::id());
        $this->get('/admin')->assertSuccessful()->assertSee('Signal Icon Dashboard');
    }
}
