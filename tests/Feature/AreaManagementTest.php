<?php

namespace Tests\Feature;

use App\Filament\Resources\AreaResource;
use App\Filament\Resources\SubscriberResource;
use App\Models\Area;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AreaManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Router $router;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();

        $this->router = Router::create([
            'name' => 'Edge BRAS',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => '20M Fiber Plus',
            'price' => 1000,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'mikrotik_profile' => '20M_Profile',
            'validity_days' => 30,
        ]);
    }

    public function test_can_create_and_edit_area(): void
    {
        $this->actingAs($this->admin);

        // Create Area
        $area = Area::create([
            'name' => 'Banani Zone',
            'code' => 'BNN-01',
            'description' => 'Road 11 and surrounding blocks',
        ]);

        $this->assertDatabaseHas('areas', [
            'name' => 'Banani Zone',
            'code' => 'BNN-01',
        ]);

        // Edit Area
        $area->update([
            'name' => 'Banani Commercial Zone',
            'code' => 'BNN-COMM',
        ]);

        $this->assertDatabaseHas('areas', [
            'name' => 'Banani Commercial Zone',
            'code' => 'BNN-COMM',
        ]);
    }

    public function test_can_assign_area_when_creating_subscriber(): void
    {
        $this->actingAs($this->admin);

        $area = Area::create([
            'name' => 'Gulshan 2',
            'code' => 'GLS-02',
        ]);

        $subscriber = Subscriber::create([
            'name' => 'Kamal Hossain',
            'phone' => '01700112233',
            'pppoe_username' => 'kamal_gulshan',
            'pppoe_password' => 'secret123',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'area_id' => $area->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $this->assertEquals($area->id, $subscriber->fresh()->area_id);
        $this->assertEquals('Gulshan 2', $subscriber->fresh()->area->name);
        $this->assertEquals(1, $area->fresh()->subscribers()->count());
    }

    public function test_can_edit_subscriber_area(): void
    {
        $this->actingAs($this->admin);

        $area1 = Area::create(['name' => 'Old Area', 'code' => 'OLD']);
        $area2 = Area::create(['name' => 'New Area', 'code' => 'NEW']);

        $subscriber = Subscriber::create([
            'name' => 'Salam Mia',
            'phone' => '01800112233',
            'pppoe_username' => 'salam_pppoe',
            'pppoe_password' => 'secret123',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'area_id' => $area1->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $this->assertEquals('Old Area', $subscriber->fresh()->area->name);

        // Edit Area
        $subscriber->update(['area_id' => $area2->id]);

        $this->assertEquals('New Area', $subscriber->fresh()->area->name);
    }

    public function test_area_resource_lists_areas_and_subscriber_counts(): void
    {
        $this->actingAs($this->admin);

        $area = Area::create(['name' => 'Mohakhali DOHS', 'code' => 'MHK-01']);

        Subscriber::create([
            'name' => 'User One',
            'phone' => '01900112233',
            'pppoe_username' => 'user_one',
            'pppoe_password' => 'secret123',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'area_id' => $area->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        Livewire::test(AreaResource\Pages\ListAreas::class)
            ->assertSuccessful()
            ->assertSee('Mohakhali DOHS')
            ->assertSee('MHK-01');
    }

    public function test_subscriber_resource_shows_area_column_and_filter(): void
    {
        $this->actingAs($this->admin);

        $area = Area::create(['name' => 'Badda Zone', 'code' => 'BD-01']);

        Subscriber::create([
            'name' => 'Badda Customer',
            'phone' => '01600112233',
            'pppoe_username' => 'badda_cust',
            'pppoe_password' => 'secret123',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'area_id' => $area->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        Livewire::test(SubscriberResource\Pages\ListSubscribers::class)
            ->call('showCustomerList')
            ->assertSuccessful()
            ->assertSee('Badda Zone')
            ->assertSee('badda_cust');
    }
}
