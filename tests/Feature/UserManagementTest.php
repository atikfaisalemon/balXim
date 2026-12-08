<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\AuthenticatorAppPage;
use App\Filament\Resources\UserResource;
use App\Models\Pop;
use App\Models\User;
use App\Support\AuthenticatorCode;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Pop $mainPop;

    protected Pop $branchPop;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mainPop = Pop::create([
            'name' => 'HQ Main POP',
            'code' => 'POP-MAIN',
            'is_main' => true,
        ]);

        $this->branchPop = Pop::create([
            'name' => 'Mirpur POP',
            'code' => 'POP-MIR',
            'is_main' => false,
        ]);

        $this->adminUser = User::create([
            'name' => 'Signal Icon',
            'username' => 'signal@icon',
            'email' => 'admin@signalicon.com',
            'role' => 'Operations',
            'status' => 'active',
            'password' => Hash::make('fixture-authenticator-password'),
            'plain_password_hint' => 'fixture-authenticator-password',
            'pop_id' => $this->mainPop->id,
        ]);
    }

    public function test_can_create_staff_user_with_full_details(): void
    {
        $user = User::create([
            'name' => 'Md Firoz',
            'username' => 'firoz@signalicon',
            'email' => 'firoz@signalicon.com',
            'role' => 'Operations',
            'status' => 'active',
            'mobile' => '01703952684',
            'mobile_2' => '01703952685',
            'two_factor_enabled' => true,
            'department' => 'Operations',
            'designation' => 'Operations Engineer',
            'telegram_id' => '123456789',
            'salary' => 25000.00,
            'address' => 'Ratnahar, Gopinathpur',
            'district' => 'Joypurhat',
            'thana' => 'Akkelpur',
            'cash_group' => 'CASH',
            'mr_book_no' => 'MR-2026-F01',
            'allowed_ips' => ['103.145.118.2', '192.168.1.100'],
            'menu_permissions' => ['dashboard', 'subscribers', 'payments'],
            'action_permissions' => ['add_subscriber', 'renew_subscriber'],
            'password' => Hash::make('password'),
            'plain_password_hint' => 'password',
            'pop_id' => $this->mainPop->id,
        ]);

        $this->assertDatabaseHas('users', [
            'username' => 'firoz@signalicon',
            'mobile' => '01703952684',
            'cash_group' => 'CASH',
            'salary' => 25000.00,
        ]);

        $this->assertTrue($user->two_factor_enabled);
        $this->assertCount(2, $user->allowed_ips);
        $this->assertTrue($user->isIpAllowed('103.145.118.2'));
        $this->assertFalse($user->isIpAllowed('180.211.200.1'));
    }

    public function test_user_resource_lists_staff_users(): void
    {
        User::create([
            'name' => 'Durjoy Basak',
            'username' => 'durjoy1@signalicon',
            'email' => 'durjoy@signalicon.com',
            'role' => 'Operations',
            'status' => 'active',
            'mobile' => '01712955616',
            'password' => Hash::make('secret'),
            'pop_id' => $this->mainPop->id,
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(UserResource\Pages\ListUsers::class)
            ->assertSuccessful()
            ->assertSee('Durjoy Basak')
            ->assertSee('durjoy1@signalicon')
            ->assertSee('Operations');
    }

    public function test_reset_password_table_action(): void
    {
        $staff = User::create([
            'name' => 'Test Operator',
            'username' => 'operator1',
            'email' => 'operator1@test.com',
            'role' => 'SUPPORT',
            'password' => Hash::make('oldpass'),
            'plain_password_hint' => 'oldpass',
            'pop_id' => $this->mainPop->id,
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(UserResource\Pages\ListUsers::class)
            ->callTableAction('resetPassword', $staff, data: [
                'new_password' => 'NewSecretPass2026',
            ])
            ->assertHasNoTableActionErrors();

        $staff->refresh();
        $this->assertTrue(Hash::check('NewSecretPass2026', $staff->password));
        $this->assertEquals('NewSecretPass2026', $staff->plain_password_hint);
    }

    public function test_password_is_encrypted_until_an_authorized_view_action_is_opened(): void
    {
        $staff = User::factory()->create([
            'password' => 'fixture-staff-visible-password',
            'plain_password_hint' => 'fixture-staff-visible-password',
            'pop_id' => $this->mainPop->id,
        ]);

        $this->actingAs($this->adminUser);
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->assertDontSee('fixture-staff-visible-password')
            ->mountTableAction('viewPassword', $staff)
            ->assertSee('fixture-staff-visible-password')
            ->unmountTableAction()
            ->assertDontSee('fixture-staff-visible-password');

        $this->assertDatabaseMissing('users', ['id' => $staff->id, 'plain_password_hint' => 'fixture-staff-visible-password']);
        $this->assertDatabaseHas('user_activity_logs', ['user_id' => $this->adminUser->id, 'action' => 'View Password']);
        $this->assertArrayNotHasKey('plain_password_hint', $staff->toArray());
    }

    public function test_password_action_requires_view_passwords_permission(): void
    {
        $staff = User::factory()->create([
            'password' => 'fixture-staff-hidden-password',
            'plain_password_hint' => 'fixture-staff-hidden-password',
            'pop_id' => $this->mainPop->id,
        ]);
        $this->adminUser->update(['action_permissions' => ['export_data']]);

        $this->actingAs($this->adminUser);
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->mountTableAction('viewPassword', $staff)
            ->assertDontSee('fixture-staff-hidden-password');

        $this->assertDatabaseMissing('user_activity_logs', ['user_id' => $this->adminUser->id, 'action' => 'View Password']);
    }

    public function test_role_permissions_are_applied_to_existing_staff(): void
    {
        $staff = User::factory()->create(['role' => 'NOC', 'pop_id' => $this->mainPop->id]);
        $otherStaff = User::factory()->create(['role' => 'SUPPORT', 'pop_id' => $this->mainPop->id]);

        $this->actingAs($this->adminUser);
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->filterTable('role', 'NOC')
            ->mountAction('roleMenus')
            ->set('mountedActionsData.0.menu_permissions', ['payments'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame(['payments'], $staff->fresh()->menu_permissions);
        $this->assertNull($otherStaff->fresh()->menu_permissions);
    }

    public function test_staff_role_forms_load_maxim_defaults_and_preserve_explicit_empty_overrides(): void
    {
        $this->actingAs($this->adminUser);

        $page = Livewire::test(UserResource\Pages\ListUsers::class)
            ->filterTable('role', 'SUPPORT')
            ->mountAction('roleActions');

        $this->assertContains('close_ticket', $page->get('mountedActionsData.0.action_permissions'));
        $this->assertNotContains('add_subscriber', $page->get('mountedActionsData.0.action_permissions'));

        $page->set('mountedActionsData.0.action_permissions', [])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->mountAction('roleActions')
            ->assertSet('mountedActionsData.0.action_permissions', []);
    }

    public function test_bank_role_assignment_allows_sales_queries_and_replaces_previous_access(): void
    {
        $staff = User::factory()->for($this->mainPop)->create([
            'role' => 'Operations',
            'menu_permissions' => ['list_staff', 'list_customers'],
            'action_permissions' => ['edit_subscriber'],
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(UserResource\Pages\ListUsers::class)
            ->callTableAction('changeRole', $staff, data: ['role' => 'BANK'])
            ->assertHasNoTableActionErrors();

        $staff->refresh();
        $this->assertSame(['sales_query'], $staff->menu_permissions);
        $this->assertFalse($staff->hasActionPermission('edit_subscriber'));
        $this->actingAs($staff)->get('/admin/sales-queries')->assertOk();
        $this->actingAs($staff)->get('/admin/subscribers')->assertForbidden();
    }

    public function test_team_members_can_be_assigned_and_removed(): void
    {
        $member = User::factory()->create(['pop_id' => $this->mainPop->id]);

        $this->actingAs($this->adminUser);
        $page = Livewire::withQueryParams(['teams' => true])->test(UserResource\Pages\ListUsers::class)
            ->callAction('addTeam', data: ['name' => 'Field Team'])
            ->assertHasNoActionErrors();
        $teamId = DB::table('user_teams')->where('name', 'Field Team')->value('id');

        $page->callAction('assignTeam', data: ['team' => $teamId, 'member' => $member->id])
            ->assertHasNoActionErrors()
            ->assertSee($member->name)
            ->callAction('removeTeamMember', arguments: ['team' => $teamId, 'member' => $member->id])
            ->assertHasNoActionErrors()
            ->assertDontSee($member->name);

        $this->assertDatabaseMissing('user_team_members', ['user_id' => $member->id]);
    }

    public function test_allowed_ips_restriction_action(): void
    {
        $staff = User::create([
            'name' => 'Restricted Operator',
            'username' => 'restricted_op',
            'email' => 'restricted@test.com',
            'role' => 'NOC',
            'password' => Hash::make('secret'),
            'pop_id' => $this->mainPop->id,
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(UserResource\Pages\ListUsers::class)
            ->callTableAction('allowedIps', $staff, data: [
                'allowed_ips' => ['10.0.0.5', '10.0.0.6'],
            ])
            ->assertHasNoTableActionErrors();

        $staff->refresh();
        $this->assertEquals(['10.0.0.5', '10.0.0.6'], $staff->allowed_ips);
        $this->assertTrue($staff->isIpAllowed('10.0.0.5'));
        $this->assertFalse($staff->isIpAllowed('192.168.1.1'));
    }

    public function test_permissions_configuration_actions(): void
    {
        $staff = User::create([
            'name' => 'Permitted Staff',
            'username' => 'perm_staff',
            'email' => 'perm@test.com',
            'role' => 'ACCOUNTS',
            'password' => Hash::make('secret'),
            'pop_id' => $this->mainPop->id,
        ]);

        $this->actingAs($this->adminUser);

        // Menu permissions
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->callTableAction('menuPermissions', $staff, data: [
                'menu_permissions' => ['dashboard', 'payments', 'ledger_report'],
            ])
            ->assertHasNoTableActionErrors();

        // Action permissions
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->callTableAction('actionPermissions', $staff, data: [
                'action_permissions' => ['add_payment', 'export_data'],
            ])
            ->assertHasNoTableActionErrors();

        $staff->refresh();
        $this->assertSame(['dashboard', 'payments', 'ledger_report'], $staff->menu_permissions);
        $this->assertSame(['add_payment', 'export_data'], $staff->action_permissions);
    }

    public function test_copy_settings_from_another_user(): void
    {
        $templateUser = User::create([
            'name' => 'Template Senior Engineer',
            'username' => 'senior_eng',
            'email' => 'senior@test.com',
            'role' => 'NOC',
            'cash_group' => 'PETTY',
            'allowed_ips' => ['10.10.10.1', '10.10.10.2'],
            'menu_permissions' => ['dashboard', 'olt_sw', 'settings'],
            'action_permissions' => ['change_package', 'reset_passwords'],
            'password' => Hash::make('secret'),
            'pop_id' => $this->mainPop->id,
        ]);

        $newUser = User::create([
            'name' => 'Junior Engineer',
            'username' => 'junior_eng',
            'email' => 'junior@test.com',
            'role' => 'SUPPORT',
            'password' => Hash::make('secret'),
            'pop_id' => $this->mainPop->id,
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(UserResource\Pages\ListUsers::class)
            ->callTableAction('copySettings', $newUser, data: [
                'source_user_id' => $templateUser->id,
            ])
            ->assertHasNoTableActionErrors();

        $newUser->refresh();
        $this->assertEquals('NOC', $newUser->role);
        $this->assertEquals('PETTY', $newUser->cash_group);
        $this->assertEquals(['10.10.10.1', '10.10.10.2'], $newUser->allowed_ips);
        $this->assertEquals(['dashboard', 'olt_sw', 'settings'], $newUser->menu_permissions);
        $this->assertEquals(['change_package', 'reset_passwords'], $newUser->action_permissions);
    }

    public function test_toggle_status_action_and_panel_access(): void
    {
        $staff = User::create([
            'name' => 'Field Agent',
            'username' => 'field_agent',
            'email' => 'field@test.com',
            'role' => 'Operations',
            'status' => 'active',
            'password' => Hash::make('secret'),
            'pop_id' => $this->mainPop->id,
        ]);

        $panel = Panel::make()->id('admin');

        $this->assertTrue($staff->canAccessPanel($panel));

        $this->actingAs($this->adminUser);

        // Deactivate user
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->callTableAction('toggleStatus', $staff)
            ->assertHasNoTableActionErrors();

        $staff->refresh();
        $this->assertEquals('deactivated', $staff->status);
        $this->assertFalse($staff->canAccessPanel($panel));

        // Activate again
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->filterTable('status', 'deactivated')
            ->callTableAction('toggleStatus', $staff)
            ->assertHasNoTableActionErrors();

        $staff->refresh();
        $this->assertEquals('active', $staff->status);
        $this->assertTrue($staff->canAccessPanel($panel));
    }

    public function test_change_role_and_mr_book_actions(): void
    {
        $staff = User::create([
            'name' => 'Promoted Employee',
            'username' => 'promoted_emp',
            'email' => 'promoted@test.com',
            'role' => 'SUPPORT',
            'password' => Hash::make('secret'),
            'pop_id' => $this->mainPop->id,
        ]);

        $this->actingAs($this->adminUser);

        // Change role
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->callTableAction('changeRole', $staff, data: [
                'role' => 'CSD Manager',
            ])
            ->assertHasNoTableActionErrors();

        // Assign MR Book
        Livewire::test(UserResource\Pages\ListUsers::class)
            ->callTableAction('mrBook', $staff, data: [
                'mr_book_no' => 'MR-2026-SERIES-9',
            ])
            ->assertHasNoTableActionErrors();

        $staff->refresh();
        $this->assertEquals('CSD Manager', $staff->role);
        $this->assertEquals('MR-2026-SERIES-9', $staff->mr_book_no);
    }

    public function test_users_csv_export_endpoint(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->get(route('users.export-csv'));
        $response->assertSuccessful();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_two_factor_login_requires_the_code_sent_to_the_staff_email(): void
    {
        $this->adminUser->update(['two_factor_enabled' => true]);
        $login = Livewire::test(Login::class)->fillForm([
            'login' => $this->adminUser->username,
            'password' => 'fixture-authenticator-password',
        ]);

        $login->call('authenticate')->assertHasNoFormErrors();
        $this->assertGuest();

        $message = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame($this->adminUser->email, $message->getTo()[0]->getAddress());
        preg_match('/[0-9]{6}/', $message->getTextBody(), $matches);

        $login->fillForm(['verification_code' => '000000'])
            ->call('authenticate')
            ->assertHasFormErrors(['verification_code']);
        $this->assertGuest();

        $login->fillForm(['verification_code' => $matches[0]])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.pages.dashboard'));

        $this->assertAuthenticatedAs($this->adminUser);
    }

    public function test_staff_can_enrol_an_authenticator_and_reused_codes_are_rejected(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->partialMock(AuthenticatorCode::class)->shouldReceive('newSecret')->once()->andReturn($secret);
        $this->travelTo('1970-01-01 00:00:59 UTC');

        Livewire::actingAs($this->adminUser)->test(AuthenticatorAppPage::class)
            ->mountAction('enableAuthenticator')
            ->assertSee($secret)
            ->setActionData(['password' => 'fixture-authenticator-password', 'code' => '287082'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Authenticator app enabled');

        $this->assertDatabaseMissing('users', ['id' => $this->adminUser->id, 'authenticator_secret' => $secret]);
        $this->assertSame($secret, $this->adminUser->fresh()->authenticator_secret);
        auth()->logout();

        $login = Livewire::test(Login::class)->fillForm(['login' => $this->adminUser->username, 'password' => 'fixture-authenticator-password']);
        $login->call('authenticate')->assertHasNoFormErrors();
        $this->assertGuest();
        $login->fillForm(['verification_code' => '287082'])->call('authenticate')->assertHasFormErrors(['verification_code']);
        $this->assertGuest();

        $this->travelTo('2005-03-18 01:58:29 UTC');
        $login->fillForm(['verification_code' => '081804'])->call('authenticate')->assertHasNoFormErrors();
        $this->assertGuest();
        $login->fillForm(['verification_code' => '081804'])->call('authenticate')->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($this->adminUser);
    }

    public function test_user_cannot_sign_in_outside_their_ip_whitelist(): void
    {
        $this->adminUser->update(['allowed_ips' => ['192.0.2.100']]);

        Livewire::test(Login::class)
            ->fillForm(['login' => $this->adminUser->username, 'password' => 'fixture-authenticator-password'])
            ->call('authenticate')
            ->assertHasFormErrors(['login']);

        $this->assertGuest();
    }

    public function test_can_login_with_username_or_email(): void
    {
        Livewire::test(Login::class)
            ->fillForm([
                'login' => 'signal@icon',
                'password' => 'fixture-authenticator-password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.pages.dashboard'));

        $this->assertAuthenticatedAs($this->adminUser);

        auth()->logout();

        Livewire::test(Login::class)
            ->fillForm([
                'login' => 'admin@signalicon.com',
                'password' => 'fixture-authenticator-password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.pages.dashboard'));

        $this->assertAuthenticatedAs($this->adminUser);
    }
}
