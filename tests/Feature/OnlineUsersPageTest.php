<?php

namespace Tests\Feature;

use App\Filament\Pages\OnlineUsersPage;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class OnlineUsersPageTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Pop $pop;

    protected Router $router;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pop = Pop::create([
            'name' => 'Main_POP',
            'code' => 'MAIN',
            'is_main' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Super Admin',
            'username' => 'admin',
            'email' => 'admin@signalicon.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'pop_id' => $this->pop->id,
        ]);

        $this->router = Router::create([
            'name' => 'SIGNAL-ICON-Access',
            'ip_address' => '103.124.226.101',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $package = Package::create([
            'name' => '15 Mbps',
            'price' => 500,
            'download_speed' => '15M',
            'upload_speed' => '5M',
            'mikrotik_profile' => 'default',
            'validity_days' => 30,
        ]);

        Subscriber::create([
            'name' => 'Online Customer',
            'phone' => '01711111111',
            'pppoe_username' => 'online_user_1',
            'pppoe_password' => 'pass',
            'pop_id' => $this->pop->id,
            'router_id' => $this->router->id,
            'package_id' => $package->id,
            'status' => 'active',
            'is_online' => true,
            'balance' => 0,
            'expiry_date' => now()->addDays(20),
        ]);
    }

    public function test_online_users_page_renders_stored_status_without_contacting_mikrotik(): void
    {
        $this->actingAs($this->admin);

        $this->mock(MikrotikService::class)
            ->shouldNotReceive('syncSubscribersOnlineStatus');

        $response = $this->get('/admin/online-users-page');

        $response->assertSuccessful();
        $response->assertSee('ONLINE USERS');
        $response->assertSee('online_user_1');
        $response->assertSee('SIGNAL-ICON-Access');
        $response->assertSee('LOGIN TIME');
    }

    public function test_kick_user_session_calls_mikrotik_service(): void
    {
        $mock = Mockery::mock(MikrotikService::class);
        $mock->shouldReceive('dropActiveSession')
            ->once()
            ->with(Mockery::any(), 'online_user_1')
            ->andReturn(true);

        $this->app->instance(MikrotikService::class, $mock);
        $this->actingAs($this->admin);

        Livewire::test(OnlineUsersPage::class)
            ->call('kickUser', 'online_user_1', $this->router->id)
            ->assertNotified('Active Session Dropped');
    }

    public function test_zone_owner_filter_remains_within_the_authenticated_zone(): void
    {
        $pop = Pop::create(['name' => 'Zone POP', 'code' => 'ONLINE-ZONE', 'is_main' => false]);
        $zone = Zone::create([
            'name' => 'Online Zone',
            'pop_id' => $pop->id,
            'login_username' => 'online-zone',
            'menu_permissions' => ['dashboard'],
        ]);
        $customer = Subscriber::where('pppoe_username', 'online_user_1')->firstOrFail()
            ->replicate(['customer_id', 'pppoe_username']);
        $customer->fill(['pppoe_username' => 'online_zone_1', 'pop_id' => $pop->id, 'zone_id' => $zone->id])->save();

        $this->actingAs($zone->getOperatorUser());

        Livewire::test(OnlineUsersPage::class)
            ->assertSee('online_zone_1')
            ->assertDontSee('online_user_1')
            ->set('selectedOwner', $this->pop->id)
            ->assertDontSee('online_user_1');
    }
}
