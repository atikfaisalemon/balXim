<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPortalAndReceiptsTest extends TestCase
{
    use RefreshDatabase;

    protected Subscriber $subscriber;

    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $router = Router::create([
            'name' => 'Main Edge',
            'ip_address' => '192.168.1.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $package = Package::create([
            'name' => '10M Ultra',
            'price' => 500,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'mikrotik_profile' => '10M_Profile',
            'validity_days' => 30,
        ]);

        $this->subscriber = Subscriber::create([
            'name' => 'Farhan Chowdhury',
            'phone' => '01811223344',
            'pppoe_username' => 'farhan_fiber',
            'pppoe_password' => 'secret',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addDays(10),
            'status' => 'active',
        ]);

        $this->invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-001',
            'subscriber_id' => $this->subscriber->id,
            'package_id' => $package->id,
            'amount' => 500.00,
            'due_date' => now()->addDays(3),
            'status' => 'unpaid',
        ]);
    }

    public function test_customer_portal_home_loads(): void
    {
        $response = $this->get('/portal');
        $response->assertSuccessful();
        $response->assertSee('Customer Self-Care');
    }

    public function test_customer_portal_search_by_username(): void
    {
        $response = $this->post('/portal', [
            'query' => 'farhan_fiber',
        ]);

        $response->assertSuccessful();
        $response->assertSee('Farhan Chowdhury');
        $response->assertSee('10M Ultra');
        $response->assertSee('ACTIVE');
    }

    public function test_customer_portal_search_by_phone(): void
    {
        $response = $this->post('/portal', [
            'query' => '01811223344',
        ]);

        $response->assertSuccessful();
        $response->assertSee('Farhan Chowdhury');
        $response->assertSee('INV-TEST-001');
    }

    public function test_printable_receipt_loads(): void
    {
        $this->get(route('invoices.print', $this->invoice))->assertNotFound();

        $portal = $this->post('/portal', ['query' => $this->subscriber->pppoe_username]);
        $document = HTMLDocument::createFromString($portal->getContent());
        $url = $document->querySelector('a[href*="/invoices/"]')->getAttribute('href');

        $response = $this->get($url);
        $response->assertSuccessful();
        $response->assertSee('INV-TEST-001');
        $response->assertSee('SIGNAL BROADBAND');
        $response->assertSee('Farhan Chowdhury');
    }

    public function test_admin_can_access_sms_logs(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/sms-logs')->assertSuccessful();
    }
}
