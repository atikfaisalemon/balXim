<?php

namespace Tests\Feature;

use App\Filament\Resources\SubscriberResource;
use App\Filament\Resources\SubscriberResource\Pages\EditSubscriber;
use App\Models\Area;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaximEditCustomerInfoTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Router $router;

    protected Package $package;

    protected Area $area;

    protected Subscriber $subscriber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->router = Router::create([
            'name' => 'Edge BRAS CCR',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => '20 Mbps_Brand @ 500',
            'price' => 500,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'mikrotik_profile' => '20M_Profile',
            'validity_days' => 30,
        ]);

        $this->area = Area::create([
            'name' => 'BAROIL',
        ]);

        $this->subscriber = Subscriber::create([
            'customer_id' => '1176',
            'name' => 'Demo_Baroil',
            'phone' => '01700000012',
            'mobile2' => '01711223344',
            'nid_number' => '10000000000000001',
            'gender' => '1',
            'contact_person' => 'Demo Contact',
            'contact_number' => '01700000012',
            'email' => 'demo-contact@example.test',
            'pppoe_username' => 'demo12@example.test',
            'pppoe_password' => 'demo-pppoe-password',
            'connection_type' => 'home_pppoe',
            'other_service' => 'None',
            'facebook_id' => 'demo.fb',
            'house_no' => '5',
            'road_no' => 'KUTIPARA',
            'flat_level' => '2nd Floor',
            'area_id' => $this->area->id,
            'town' => 'Baroil',
            'district' => 'Joypurhat',
            'thana' => 'Akkelpur',
            'postcode' => '5940',
            'internal_reference' => 'REF-1176',
            'comment' => 'VIP Customer',
            'otp_count' => 0,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
            'balance' => 0,
        ]);
    }

    public function test_edit_customer_page_renders_with_exact_maxim_fields(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->assertSuccessful()
            ->assertSee('EDIT Customer Info.')
            ->assertSee('* Customer ID:')
            ->assertSee('*Company Name/First Name:')
            ->assertSee('* Login ID / Username:')
            ->assertSee('* Mobile 1:')
            ->assertSee('Mobile 2:')
            ->assertSee('* NID/Passport No:')
            ->assertSee('* Gender:')
            ->assertSee('পুরুষ / Male')
            ->assertSee('মহিলা / Female')
            ->assertSee('Contact Person:')
            ->assertSee('Contact Number:')
            ->assertSee('Email:')
            ->assertSee('* Customer Type:')
            ->assertSee('Mess (PPPoE)')
            ->assertSee('Home (PPPoE)')
            ->assertSee('Office (PPPoE)')
            ->assertSee('Home (Static IP)')
            ->assertSee('Office (Static IP)')
            ->assertSee('CableTV')
            ->assertSee('Other Service :')
            ->assertSee('Facebook ID:')
            ->assertSee('Flat/Level:')
            ->assertSee('* House No:')
            ->assertSee('Road No:')
            ->assertSee('Area:')
            ->assertSee('Town:')
            ->assertSee('District:')
            ->assertSee('* Thana:')
            ->assertSee('Country:')
            ->assertSee('Postcode:')
            ->assertSee('Internal Reference:')
            ->assertSee('Remarks:')
            ->assertSee('OTP Count:')
            ->assertSee('Save')
            ->assertSet('customer_id', '1176')
            ->assertSet('name', 'Demo_Baroil')
            ->assertSet('pppoe_username', 'demo12@example.test')
            ->assertSet('phone', '01700000012')
            ->assertSet('district', 'Joypurhat')
            ->assertSet('thana', 'Akkelpur');
    }

    public function test_duplicate_customer_id_and_username_check(): void
    {
        $this->actingAs($this->admin);

        // Create second subscriber
        Subscriber::create([
            'customer_id' => '9999',
            'name' => 'Other User',
            'phone' => '01811223344',
            'pppoe_username' => 'other_user',
            'pppoe_password' => 'secret',
            'house_no' => '10',
            'district' => 'Dhaka',
            'thana' => 'Mirpur',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expiry_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        Livewire::test(EditSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->set('customer_id', '9999')
            ->call('checkCid')
            ->assertSet('cidCheckStatus', 'duplicate')
            ->assertSet('cidMessage', 'Duplicate Customer ID.')
            ->set('customer_id', '1234')
            ->call('checkCid')
            ->assertSet('cidCheckStatus', 'ok')
            ->set('pppoe_username', 'other_user')
            ->call('checkUname')
            ->assertSet('unameCheckStatus', 'duplicate')
            ->assertSet('unameMessage', 'Duplicate Login ID / Username.')
            ->set('pppoe_username', 'new_unique_user')
            ->call('checkUname')
            ->assertSet('unameCheckStatus', 'ok');
    }

    public function test_saving_customer_info_persists_changes_and_redirects(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->set('name', 'Demo Contact Updated Name')
            ->set('phone', '01700000014')
            ->set('mobile2', '01700000015')
            ->set('house_no', '12/A')
            ->set('road_no', 'Station Road')
            ->set('other_service', 'IPTV')
            ->set('facebook_id', 'demo-contact.updated')
            ->set('otp_count', 3)
            ->call('saveCustomer')
            ->assertHasNoErrors()
            ->assertRedirect(SubscriberResource::getUrl('view', ['record' => $this->subscriber]));

        $this->subscriber->refresh();

        $this->assertSame('Demo Contact Updated Name', $this->subscriber->name);
        $this->assertSame('01700000014', $this->subscriber->phone);
        $this->assertSame('01700000015', $this->subscriber->mobile2);
        $this->assertSame('12/A', $this->subscriber->house_no);
        $this->assertSame('Station Road', $this->subscriber->road_no);
        $this->assertSame('IPTV', $this->subscriber->other_service);
        $this->assertSame('demo-contact.updated', $this->subscriber->facebook_id);
        $this->assertSame(3, $this->subscriber->otp_count);
    }

    public function test_quick_add_area_modal_adds_and_selects_area(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->call('openAreaModal')
            ->assertSet('showAreaModal', true)
            ->set('new_area_name', 'MORTUZAPUR')
            ->call('saveArea')
            ->assertSet('showAreaModal', false);

        $newArea = Area::where('name', 'MORTUZAPUR')->first();
        $this->assertNotNull($newArea);

        $this->subscriber->refresh();
    }
}
