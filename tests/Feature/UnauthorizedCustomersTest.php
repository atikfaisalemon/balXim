<?php

namespace Tests\Feature;

use App\Filament\Pages\UnauthorizedCustomersPage;
use App\Filament\Widgets\MaximLiveStatusWidget;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\UnauthorizedCustomer;
use App\Models\User;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class UnauthorizedCustomersTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Pop $pop;

    protected Router $router;

    protected Package $package;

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
            'ip_address' => '10.248.0.112',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => '500-TK',
            'price' => 500,
            'download_speed' => '15M',
            'upload_speed' => '5M',
            'mikrotik_profile' => '500-TK',
            'validity_days' => 30,
        ]);
    }

    public function test_unauthorized_customers_page_renders_successfully(): void
    {
        $this->actingAs($this->admin);

        UnauthorizedCustomer::create([
            'router_id' => $this->router->id,
            'username' => 'ranaam@signalicon',
            'password' => '5007',
            'profile' => '500-TK',
            'connected_ip' => '172.24.3.187',
            'is_online' => true,
            'status' => 'unauthorized',
            'detected_on' => now(),
            'last_seen_online' => now(),
        ]);

        $response = $this->get('/admin/unauthorized-customers-page');
        $response->assertSuccessful();
        $response->assertSee('Unauthorized Users in Mikrotik');
        $response->assertSee('Unauthorized Users Count per Mikrotik');
        $response->assertSee('Unauthorized Users Details in Mikrotik');
        $response->assertSee('SIGNAL-ICON-Access');
        $response->assertSee('ranaam@signalicon');
        $response->assertSee('172.24.3.187');
    }

    public function test_legacy_maxim_and_alias_routes_redirect_to_unauthorized_page(): void
    {
        $this->actingAs($this->admin);

        $res1 = $this->get('/mainPage.jsp?linkname=unauthuser');
        $res1->assertRedirect('/admin/unauthorized-customers-page');

        $res2 = $this->get('/admin/unauthuser');
        $res2->assertRedirect('/admin/unauthorized-customers-page');

        $res3 = $this->get('/admin/unauthorized-customers');
        $res3->assertRedirect('/admin/unauthorized-customers-page');
    }

    public function test_maxim_dashboard_card_links_and_shows_unauthorized_count(): void
    {
        $this->actingAs($this->admin);

        UnauthorizedCustomer::create([
            'router_id' => $this->router->id,
            'username' => 'unauth_demo_1',
            'password' => 'pass1',
            'status' => 'unauthorized',
        ]);

        UnauthorizedCustomer::create([
            'router_id' => $this->router->id,
            'username' => 'unauth_demo_2',
            'password' => 'pass2',
            'status' => 'unauthorized',
        ]);

        $widget = new MaximLiveStatusWidget;
        $data = $widget->getViewData();

        $this->assertEquals(2, $data['unauthorizedCount']);

        $res = $this->get('/admin');
        $res->assertSuccessful();
        $res->assertSee('/admin/unauthorized-customers-page');
        $res->assertSee('UnAuthorized Customers');
    }

    public function test_check_user_in_mikrotik_detail_modal(): void
    {
        $this->actingAs($this->admin);

        $record = UnauthorizedCustomer::create([
            'router_id' => $this->router->id,
            'username' => 'ranaam@signalicon',
            'password' => '5007',
            'profile' => '500-TK',
            'connected_ip' => '172.24.3.187',
            'comment' => 'test-comment',
            'status' => 'unauthorized',
        ]);

        Livewire::test(UnauthorizedCustomersPage::class)
            ->call('checkUserInMikrotik', $record->id)
            ->assertSet('showDetailModal', true)
            ->assertSee('User details in Mikrotik')
            ->assertSee('Name=')
            ->assertSee('ranaam@signalicon')
            ->assertSee('5007');
    }

    public function test_register_unauthorized_secret_as_subscriber(): void
    {
        $this->actingAs($this->admin);

        $record = UnauthorizedCustomer::create([
            'router_id' => $this->router->id,
            'username' => 'ranaam@signalicon',
            'password' => '5007',
            'profile' => '500-TK',
            'connected_ip' => '172.24.3.187',
            'status' => 'unauthorized',
        ]);

        Livewire::test(UnauthorizedCustomersPage::class)
            ->call('openRegisterModal', $record->id)
            ->assertSet('showRegisterModal', true)
            ->set('registerForm.name', 'Mohammad Rana')
            ->set('registerForm.phone', '01712345678')
            ->set('registerForm.package_id', $this->package->id)
            ->set('registerForm.pop_id', $this->pop->id)
            ->set('registerForm.router_id', $this->router->id)
            ->call('saveSubscriber');

        $this->assertDatabaseHas('subscribers', [
            'pppoe_username' => 'ranaam@signalicon',
            'name' => 'Mohammad Rana',
            'package_id' => $this->package->id,
        ]);

        $this->assertDatabaseMissing('unauthorized_customers', [
            'id' => $record->id,
        ]);
    }

    public function test_toggle_disabled_calls_mikrotik_service(): void
    {
        $mock = Mockery::mock(MikrotikService::class);
        $mock->shouldReceive('toggleSecret')
            ->once()
            ->with(Mockery::any(), 'adnanvpn', true)
            ->andReturn(true);

        $this->app->instance(MikrotikService::class, $mock);
        $this->actingAs($this->admin);

        $record = UnauthorizedCustomer::create([
            'router_id' => $this->router->id,
            'username' => 'adnanvpn',
            'is_disabled' => false,
            'status' => 'unauthorized',
        ]);

        Livewire::test(UnauthorizedCustomersPage::class)
            ->call('toggleDisabled', $record->id);

        $this->assertTrue($record->fresh()->is_disabled);
    }

    public function test_delete_secret_calls_mikrotik_service_and_removes_record(): void
    {
        $mock = Mockery::mock(MikrotikService::class);
        $mock->shouldReceive('deleteSecret')
            ->once()
            ->with(Mockery::any(), 'adnanvpn')
            ->andReturn(true);

        $this->app->instance(MikrotikService::class, $mock);
        $this->actingAs($this->admin);

        $record = UnauthorizedCustomer::create([
            'router_id' => $this->router->id,
            'username' => 'adnanvpn',
            'status' => 'unauthorized',
        ]);

        Livewire::test(UnauthorizedCustomersPage::class)
            ->call('deleteSecret', $record->id);

        $this->assertDatabaseMissing('unauthorized_customers', [
            'id' => $record->id,
        ]);
    }
}
