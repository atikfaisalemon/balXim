<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SubscriberManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Router $router;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->router = Router::create([
            'name' => 'Edge BRAS',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'api_admin',
            'password' => 'secret123',
        ]);

        $this->package = Package::create([
            'name' => '20 Mbps Gamer',
            'price' => 1000.00,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'mikrotik_profile' => '20M_Gamer_Profile',
            'validity_days' => 30,
        ]);
    }

    public function test_subscriber_can_be_created_with_observer_trigger(): void
    {
        $subscriber = Subscriber::create([
            'name' => 'Rahim Ahmed',
            'phone' => '01812345678',
            'email' => 'rahim@example.com',
            'address' => 'Dhanmondi, Dhaka',
            'pppoe_username' => 'rahim_20m',
            'pppoe_password' => 'rahim@pass',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('subscribers', [
            'pppoe_username' => 'rahim_20m',
            'status' => 'active',
        ]);

        $this->assertFalse($subscriber->isExpired());
    }

    public function test_expired_subscriber_status_check(): void
    {
        $subscriber = Subscriber::create([
            'name' => 'Karim Hasan',
            'phone' => '01912345678',
            'pppoe_username' => 'karim_expired',
            'pppoe_password' => 'karim@pass',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->subDay(),
            'status' => 'expired',
        ]);

        $this->assertTrue($subscriber->isExpired());
    }

    public function test_subscriber_update_triggers_session_drop_when_disabled(): void
    {
        $mockMikrotik = Mockery::mock(MikrotikService::class);
        $mockMikrotik->shouldReceive('syncSecret')->andReturn(true);
        $mockMikrotik->shouldReceive('dropActiveSession')
            ->once()
            ->with(Mockery::any(), 'test_kick_user')
            ->andReturn(true);

        $this->app->instance(MikrotikService::class, $mockMikrotik);

        $subscriber = Subscriber::create([
            'name' => 'Kick Test User',
            'phone' => '01711112222',
            'pppoe_username' => 'test_kick_user',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        // When status is updated to disabled, dropActiveSession should be called
        $subscriber->update(['status' => 'disabled']);
        $this->assertEquals('disabled', $subscriber->fresh()->status);
    }

    public function test_authenticated_admin_can_view_subscribers_resource(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get('/admin/subscribers');
        $response->assertSuccessful();
    }
}
