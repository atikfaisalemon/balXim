<?php

namespace Tests\Feature;

use App\Filament\Pages\ZoneCustomerSummary;
use App\Filament\Resources\ZoneResource\Pages\ListZones;
use App\Models\Pop;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ZoneImpersonationTest extends TestCase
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

    public function test_super_admin_can_login_to_zone_via_action_url(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('zone.login', $this->zone));

        $response->assertRedirect('/zone');
        $this->assertEquals($this->zoneOperator->id, Auth::id());
        $this->assertEquals($this->admin->id, session('impersonated_from_admin_id'));
        $this->assertEquals($this->zone->name, session('impersonated_zone_name'));
    }

    public function test_zone_operator_cannot_impersonate_another_zone(): void
    {
        $otherPop = Pop::create([
            'name' => 'OTHER_POP',
            'code' => 'OTH-01',
            'is_main' => false,
            'is_active' => true,
        ]);

        $otherZone = Zone::create([
            'name' => 'OTHER_ZONE',
            'sdt_id' => '2000',
            'pop_id' => $otherPop->id,
            'login_username' => 'other@signalicon',
            'status' => 'active',
        ]);

        $this->actingAs($this->zoneOperator);

        $response = $this->get(route('zone.login', $otherZone));

        $response->assertForbidden();
        $this->assertEquals($this->zoneOperator->id, Auth::id());
    }

    public function test_impersonating_admin_can_return_to_super_admin(): void
    {
        $this->actingAs($this->admin);

        // 1. Log in to zone
        $this->get(route('zone.login', $this->zone))->assertRedirect('/zone');
        $this->assertEquals($this->zoneOperator->id, Auth::id());

        // 2. Return to super admin
        $leaveResponse = $this->get(route('zone.leave'));
        $leaveResponse->assertRedirect('/admin/zones');

        $this->assertEquals($this->admin->id, Auth::id());
        $this->assertNull(session('impersonated_from_admin_id'));
        $this->assertNull(session('impersonated_zone_name'));
    }

    public function test_super_admin_can_impersonate_specific_user_and_return(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('user.impersonate', $this->zoneOperator))->assertRedirect('/zone');
        $this->assertEquals($this->zoneOperator->id, Auth::id());
        $this->assertEquals($this->admin->id, session('impersonated_from_admin_id'));

        $this->get(route('zone.leave'))->assertRedirect('/admin/zones');
        $this->assertEquals($this->admin->id, Auth::id());
    }

    public function test_zone_resource_and_summary_render_login_action(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListZones::class)
            ->assertSuccessful()
            ->assertTableActionExists('loginToZone');

        Livewire::test(ZoneCustomerSummary::class)
            ->assertSuccessful()
            ->assertTableActionExists('loginToZone');
    }
}
