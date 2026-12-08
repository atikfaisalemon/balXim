<?php

namespace Tests\Feature;

use App\Filament\Resources\UserResource\Pages\ListUsers;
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
