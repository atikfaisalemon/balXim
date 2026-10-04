<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ExpirationSchedulerTest extends TestCase
{
    use RefreshDatabase;

    protected Router $router;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->router = Router::create([
            'name' => 'Main Gateway',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $this->package = Package::create([
            'name' => '10M Plan',
            'price' => 500.00,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'mikrotik_profile' => '10M_Profile',
            'validity_days' => 30,
        ]);
    }

    public function test_expiration_command_disables_expired_active_subscribers(): void
    {
        $expiredUser = Subscriber::create([
            'name' => 'Expired User',
            'phone' => '01711000001',
            'pppoe_username' => 'expired_sub',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->subMinutes(10), // Expired 10 mins ago
            'status' => 'active',
        ]);

        $validUser = Subscriber::create([
            'name' => 'Valid User',
            'phone' => '01711000002',
            'pppoe_username' => 'valid_sub',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(15), // Still valid
            'status' => 'active',
        ]);

        $this->artisan('isp:check-expirations')
            ->assertSuccessful();

        $this->assertEquals('expired', $expiredUser->fresh()->status);
        $this->assertEquals('active', $validUser->fresh()->status);
    }

    public function test_dry_run_does_not_modify_database(): void
    {
        $expiredUser = Subscriber::create([
            'name' => 'Dry Run User',
            'phone' => '01711000003',
            'pppoe_username' => 'dry_run_sub',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->subHours(2),
            'status' => 'active',
        ]);

        $this->artisan('isp:check-expirations --dry-run')
            ->assertSuccessful();

        // In dry-run mode, status should still remain active
        $this->assertEquals('active', $expiredUser->fresh()->status);
    }

    public function test_expiration_command_calls_mikrotik_to_drop_session(): void
    {
        $mockMikrotik = Mockery::mock(MikrotikService::class);
        $mockMikrotik->shouldReceive('syncSecret')
            ->atLeast()
            ->once()
            ->andReturn(true);
        $mockMikrotik->shouldReceive('dropActiveSession')
            ->atLeast()
            ->once()
            ->with(Mockery::any(), 'kick_expired_sub')
            ->andReturn(true);

        $this->app->instance(MikrotikService::class, $mockMikrotik);

        Subscriber::create([
            'name' => 'Kick On Expire',
            'phone' => '01711000004',
            'pppoe_username' => 'kick_expired_sub',
            'pppoe_password' => 'secret',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->subMinute(),
            'status' => 'active',
        ]);

        $this->artisan('isp:check-expirations')
            ->assertSuccessful();
    }

    public function test_crossing_expired_date_changes_profile_to_expired_and_removes_active_session(): void
    {
        $mockMikrotik = Mockery::mock(MikrotikService::class);

        // When active subscriber expires, syncSecret must receive profile 'Expired' and disabled = false
        $mockMikrotik->shouldReceive('syncSecret')
            ->with(
                Mockery::type(Router::class),
                'expired_pppoe_user',
                'secret123',
                'Expired',
                Mockery::any(),
                false
            )
            ->once()
            ->andReturn(true);

        // Active session must be dropped from ppp/active
        $mockMikrotik->shouldReceive('dropActiveSession')
            ->with(
                Mockery::type(Router::class),
                'expired_pppoe_user'
            )
            ->once()
            ->andReturn(true);

        $this->app->instance(MikrotikService::class, $mockMikrotik);

        // Create an active subscriber whose expiry date is in the past
        $subscriber = Subscriber::withoutEvents(function () {
            return Subscriber::create([
                'name' => 'John Expired',
                'phone' => '01711000099',
                'pppoe_username' => 'expired_pppoe_user',
                'pppoe_password' => 'secret123',
                'router_id' => $this->router->id,
                'package_id' => $this->package->id,
                'expiry_date' => now()->subHours(1),
                'status' => 'active',
            ]);
        });

        $this->artisan('isp:check-expirations')
            ->assertSuccessful();

        $this->assertEquals('expired', $subscriber->fresh()->status);
        $this->assertEquals('Expired', $subscriber->fresh()->getMikrotikProfile());
    }
}
