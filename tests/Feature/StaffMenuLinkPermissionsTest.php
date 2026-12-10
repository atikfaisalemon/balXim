<?php

namespace Tests\Feature;

use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\Pop;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StaffMenuLinkPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_new_main_panel_staff_has_the_maxim_link_permissions_ready_to_edit(): void
    {
        $pop = Pop::create(['name' => 'Main POP', 'code' => 'MAIN', 'is_main' => true]);
        $admin = User::factory()->for($pop)->create(['status' => 'active']);
        $this->actingAs($admin);
        $expectedLinks = [
            'ledger_report', 'cash_bank_list', 'bill_entry', 'voucher_entry', 'bank_mapping', 'daybook',
            'login_messages', 'online_users_all', 'online_customers', 'users_by_interface',
            'distribution_boxes', 'add_customer', 'list_customers', 'customer_payments', 'search_customer',
            'bkash_api_log', 'zone_payments', 'change_password', 'logout',
            'sales_query', 'list_tickets', 'list_my_tickets', 'add_ticket',
            'task_list', 'scheduled_actions', 'list_staff',
        ];

        Livewire::test(CreateUser::class)
            ->assertSet('data.role', 'Operations')
            ->assertSet('data.menu_permissions', $expectedLinks)
            ->fillForm([
                'name' => 'New Operations Staff',
                'email' => 'operations@example.com',
                'mobile' => '01700000000',
                'username' => 'operations-staff',
                'password' => 'test-password',
                'password_confirmation' => 'test-password',
                'address' => 'Joypurhat',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
            ])
            ->call('create', false)
            ->assertHasNoFormErrors();

        $staff = User::query()->where('username', 'operations-staff')->sole();
        $this->assertSame($expectedLinks, $staff->menu_permissions);
        $this->actingAs($staff)->get('/admin')->assertOk()->assertSee('aria-label="Logout"', escape: false);

        $this->actingAs($admin);
        Livewire::test(ListUsers::class)
            ->mountTableAction('menuPermissions', $staff)
            ->call('setStaffMenuLinkPermission', 'logout', false)
            ->assertHasNoErrors();

        $this->assertSame(['logout' => false], $staff->refresh()->menu_link_permissions);
        $this->actingAs($staff)->get('/admin')->assertOk()->assertDontSee('aria-label="Logout"', escape: false);
    }

    public function test_single_link_changes_save_immediately_without_removing_inherited_access_to_other_pages(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $staff = User::factory()->create(['status' => 'active', 'menu_permissions' => ['reports', 'ledger_report']]);
        $this->actingAs($admin);

        $editor = Livewire::test(ListUsers::class)
            ->mountTableAction('menuPermissions', $staff)
            ->assertSee('Edit Link Permission for '.$staff->name);
        preg_match_all('~<summary>.*?<span>([^<]+)</span>~s', $editor->html(), $groups);
        $this->assertSame(['ACCOUNTS', 'DASHBOARD', 'HOME / SOHO', 'REPORTS', 'SDT / ZONE', 'SETTINGS', 'TICKETS', 'USERS', 'Additional menus'], $groups[1]);

        $editor->call('setStaffMenuLinkPermission', 'bkash_api_log', false)->assertHasNoErrors();
        $editor->call('setStaffMenuLinkPermission', 'daybook', true)->assertHasNoErrors();

        $staff->refresh();
        $this->assertSame(['reports', 'ledger_report'], $staff->menu_permissions);
        $this->assertSame(['bkash_api_log' => false, 'daybook' => true], $staff->menu_link_permissions);
        $this->actingAs($staff);
        $this->get('/admin/mobile-banking-log-page')->assertForbidden();
        $this->get('/admin/daybook-page')->assertOk();
        $this->get('/admin/ledger-report-page')->assertOk();
    }

    public function test_revoking_a_link_applies_to_a_user_with_unrestricted_default_menu_access(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $staff = User::factory()->create(['status' => 'active', 'menu_permissions' => null]);
        $this->actingAs($admin);

        Livewire::test(ListUsers::class)
            ->mountTableAction('menuPermissions', $staff)
            ->call('setStaffMenuLinkPermission', 'online_customers', false)
            ->assertHasNoErrors();

        $this->assertNull($staff->refresh()->menu_permissions);
        $this->actingAs($staff);
        $this->get('/admin/subscribers?matrixFilter=ON')->assertForbidden();
        $this->get('/admin/subscribers')->assertOk();
    }

    public function test_an_editor_cannot_delegate_a_menu_they_cannot_access(): void
    {
        $editor = User::factory()->create([
            'status' => 'active',
            'menu_permissions' => ['list_staff'],
            'action_permissions' => ['user_edit_links'],
        ]);
        $staff = User::factory()->create(['status' => 'active', 'menu_permissions' => [], 'action_permissions' => []]);
        $this->actingAs($editor);

        Livewire::test(ListUsers::class)
            ->mountTableAction('menuPermissions', $staff)
            ->call('setStaffMenuLinkPermission', 'daybook', true)
            ->assertForbidden();

        $this->assertNull($staff->refresh()->menu_link_permissions);
    }
}
