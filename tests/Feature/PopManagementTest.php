<?php

namespace Tests\Feature;

use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\PopResource;
use App\Filament\Resources\SubscriberResource;
use App\Filament\Resources\SubscriberResource\Pages\CreateSubscriber;
use App\Filament\Resources\SubscriberResource\Pages\ListSubscribers;
use App\Filament\Resources\SubscriberResource\Pages\ViewSubscriber;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Zone;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery\MockInterface;
use Tests\TestCase;

class PopManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Pop $mainPop;

    protected Pop $branchPop;

    protected Pop $secondBranchPop;

    protected User $mainUser;

    protected User $branchUser;

    protected User $secondBranchUser;

    protected Router $router;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mainPop = Pop::create([
            'name' => 'HQ Main POP',
            'code' => 'HQ-01',
            'is_main' => true,
        ]);

        $this->branchPop = Pop::create([
            'name' => 'Mirpur Sub-POP',
            'code' => 'MIR-SUB',
            'is_main' => false,
            'permissions' => [
                'create_subscribers',
                'edit_subscribers',
                'renew_subscribers',
                'collect_payments',
            ],
        ]);

        $this->secondBranchPop = Pop::create([
            'name' => 'Uttara Sub-POP',
            'code' => 'UTT-SUB',
            'is_main' => false,
            'permissions' => [
                'create_subscribers',
                'edit_subscribers',
            ],
        ]);

        $this->mainUser = User::factory()->create([
            'pop_id' => $this->mainPop->id,
        ]);

        $this->branchUser = User::factory()->create([
            'pop_id' => $this->branchPop->id,
        ]);

        $this->secondBranchUser = User::factory()->create([
            'pop_id' => $this->secondBranchPop->id,
        ]);

        $this->router = Router::create([
            'name' => 'Edge BRAS',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => '10M Package',
            'price' => 500,
            'download_speed' => '10M',
            'upload_speed' => '10M',
            'mikrotik_profile' => '10M_Profile',
            'validity_days' => 30,
        ]);
    }

    public function test_main_pop_has_all_permissions_automatically(): void
    {
        $this->assertTrue($this->mainPop->isMain());
        $this->assertTrue($this->mainUser->isMainPop());

        // Any arbitrary module permission returns true for Main POP
        $this->assertTrue($this->mainPop->hasPermission('create_subscribers'));
        $this->assertTrue($this->mainPop->hasPermission('delete_subscribers'));
        $this->assertTrue($this->mainPop->hasPermission('grant_grace_time'));
        $this->assertTrue($this->mainPop->hasPermission('manage_routers'));
        $this->assertTrue($this->mainPop->hasPermission('super_admin_custom_action'));

        $this->assertTrue($this->mainUser->hasPopPermission('delete_subscribers'));
        $this->assertTrue($this->mainUser->hasPopPermission('manage_routers'));
    }

    public function test_branch_pop_has_only_selective_permissions_granted(): void
    {
        $this->assertFalse($this->branchPop->isMain());
        $this->assertFalse($this->branchUser->isMainPop());

        // Granted permissions
        $this->assertTrue($this->branchPop->hasPermission('create_subscribers'));
        $this->assertTrue($this->branchPop->hasPermission('edit_subscribers'));
        $this->assertTrue($this->branchPop->hasPermission('renew_subscribers'));
        $this->assertTrue($this->branchUser->hasPopPermission('create_subscribers'));

        // Ungranted permissions
        $this->assertFalse($this->branchPop->hasPermission('delete_subscribers'));
        $this->assertFalse($this->branchPop->hasPermission('grant_grace_time'));
        $this->assertFalse($this->branchPop->hasPermission('manage_routers'));
        $this->assertFalse($this->branchUser->hasPopPermission('delete_subscribers'));
        $this->assertFalse($this->branchUser->hasPopPermission('grant_grace_time'));
        $this->assertFalse($this->branchUser->hasPopPermission('manage_routers'));
    }

    public function test_main_pop_creating_subscriber_defaults_to_main_pop(): void
    {
        $this->actingAs($this->mainUser);

        Livewire::test(CreateSubscriber::class)
            ->fillForm([
                'name' => 'HQ New Customer',
                'phone' => '01700112233',
                'pppoe_username' => 'hq_new_user',
                'pppoe_password' => 'secret123',
                'router_id' => $this->router->id,
                'package_id' => $this->package->id,
                'expiry_date' => now()->addDays(30)->format('Y-m-d H:i:s'),
                'status' => 'active',
                'billing_cycle' => 'monthly_rolling',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $subscriber = Subscriber::where('pppoe_username', 'hq_new_user')->first();
        $this->assertNotNull($subscriber);
        $this->assertEquals($this->mainPop->id, $subscriber->pop_id);
    }

    public function test_branch_pop_creating_subscriber_is_automatically_locked_to_their_pop(): void
    {
        $this->actingAs($this->branchUser);

        Livewire::test(CreateSubscriber::class)
            ->fillForm([
                'name' => 'Mirpur Local Customer',
                'phone' => '01900112233',
                'pppoe_username' => 'mirpur_local_user',
                'pppoe_password' => 'secret123',
                'router_id' => $this->router->id,
                'package_id' => $this->package->id,
                'expiry_date' => now()->addDays(30)->format('Y-m-d H:i:s'),
                'status' => 'active',
                'billing_cycle' => 'monthly_rolling',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $subscriber = Subscriber::where('pppoe_username', 'mirpur_local_user')->first();
        $this->assertNotNull($subscriber);
        $this->assertEquals($this->branchPop->id, $subscriber->pop_id);
    }

    public function test_create_customer_steps_save_the_selected_package_and_device_details(): void
    {
        $this->mock(MikrotikService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('syncSecret')->once()->andReturn(true);
        });

        $page = Livewire::actingAs($this->mainUser)->test(CreateSubscriber::class)
            ->assertSee('Create Customer')
            ->assertSet('registration.customer_id', '1000')
            ->set('registration', $this->registrationDetails('workflow-example'))
            ->set('registration.customer_id', 'ABC-2501')
            ->call('nextCustomerStep')
            ->assertHasErrors(['registration.customer_id' => 'regex'])
            ->set('registration.customer_id', '2501')
            ->call('nextCustomerStep')
            ->assertHasNoErrors()
            ->assertSee('Device & Link Info')
            ->call('nextDeviceStep')
            ->assertHasErrors('registration.link.device')
            ->set('registration.link.device', 'GPON')
            ->set('registration.link.serial_number', 'DEMO-ONU-01')
            ->set('registration.link.cables.0.id', 'CABLE-A')
            ->set('registration.link.cables.0.color', 'blue')
            ->call('nextDeviceStep')
            ->assertHasNoErrors()
            ->assertSee('Package & Billing Cycle');

        $this->assertDatabaseMissing('subscribers', ['pppoe_username' => 'workflow-example']);

        $page->set('registration.pop_id', $this->mainPop->id)
            ->set('registration.package_id', $this->package->id)
            ->set('registration.billing_cycle_day', 5)
            ->call('finishRegistration')
            ->assertHasNoErrors()
            ->assertRedirect();

        $customer = Subscriber::where('pppoe_username', 'workflow-example')->sole();
        $this->assertSame('2501', $customer->customer_id);
        $this->assertSame($this->package->id, $customer->package_id);
        $this->assertSame($this->mainPop->id, $customer->pop_id);
        $this->assertSame(5, $customer->billing_cycle_day);
        $this->assertSame(5, $customer->expiry_date->day);
        $this->assertSame('other', $customer->identity_document_type);
        $this->assertSame('DEMO-ONU-01', $customer->device_link_details['serial_number']);
        $this->assertSame(['id' => 'CABLE-A', 'color' => 'blue'], $customer->device_link_details['cables'][0]);

        Livewire::test(CreateSubscriber::class)
            ->assertSet('registration.customer_id', '2502')
            ->set('registration', [...$this->registrationDetails('duplicate-customer-id'), 'customer_id' => '2501'])
            ->call('nextCustomerStep')
            ->assertHasErrors(['registration.customer_id' => 'unique']);
    }

    public function test_branch_create_customer_can_skip_device_and_cannot_submit_another_pop(): void
    {
        $this->mock(MikrotikService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('syncSecret')->once()->andReturn(true);
        });

        Livewire::actingAs($this->branchUser)->test(CreateSubscriber::class)
            ->set('registration', $this->registrationDetails('branch-workflow-example'))
            ->call('nextCustomerStep')
            ->call('nextDeviceStep', true)
            ->assertSee($this->branchPop->name)
            ->assertDontSee($this->secondBranchPop->name)
            ->set('registration.pop_id', $this->secondBranchPop->id)
            ->set('registration.package_id', $this->package->id)
            ->set('registration.billing_cycle_day', 27)
            ->call('finishRegistration')
            ->assertHasErrors('registration.pop_id')
            ->set('registration.pop_id', $this->branchPop->id)
            ->call('finishRegistration')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('subscribers', [
            'pppoe_username' => 'branch-workflow-example',
            'customer_id' => '1000',
            'pop_id' => $this->branchPop->id,
            'device_link_details' => null,
        ]);
    }

    private function registrationDetails(string $username): array
    {
        return [
            'name' => 'Workflow Example',
            'pppoe_username' => $username,
            'pppoe_password' => 'Local-test-password-1',
            'password_confirmation' => 'Local-test-password-1',
            'phone' => '01000000000',
            'connection_type' => 'home_pppoe',
            'gender' => '1',
            'nid_number' => 'LOCAL-QA',
            'identity_document_type' => 'other',
            'house_no' => 'Example house',
            'district' => 'Joypurhat',
            'thana' => 'Akkelpur',
            'link' => ['connection' => 'Fiber Optic', 'cables' => [[], [], []]],
        ];
    }

    public function test_strict_isolation_branch_pops_cannot_see_subscribers_from_other_pops(): void
    {
        $subMirpur = Subscriber::create([
            'name' => 'Mirpur Client',
            'phone' => '01711111111',
            'pppoe_username' => 'client_mirpur',
            'pppoe_password' => 'pass1',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->branchPop->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        $subHq = Subscriber::create([
            'name' => 'HQ Client',
            'phone' => '01722222222',
            'pppoe_username' => 'client_hq',
            'pppoe_password' => 'pass2',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->mainPop->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        $subUttara = Subscriber::create([
            'name' => 'Uttara Client',
            'phone' => '01733333333',
            'pppoe_username' => 'client_uttara',
            'pppoe_password' => 'pass3',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->secondBranchPop->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        // 1. Mirpur Branch User can ONLY see Mirpur subscribers
        $this->actingAs($this->branchUser);
        $mirpurVisible = SubscriberResource::getEloquentQuery()->pluck('id')->toArray();
        $this->assertContains($subMirpur->id, $mirpurVisible);
        $this->assertNotContains($subHq->id, $mirpurVisible);
        $this->assertNotContains($subUttara->id, $mirpurVisible);
        $this->assertTrue(SubscriberResource::canView($subMirpur));
        $this->assertFalse(SubscriberResource::canView($subHq));
        $this->assertFalse(SubscriberResource::canView($subUttara));

        // 2. Uttara Branch User can ONLY see Uttara subscribers
        $this->actingAs($this->secondBranchUser);
        $uttaraVisible = SubscriberResource::getEloquentQuery()->pluck('id')->toArray();
        $this->assertContains($subUttara->id, $uttaraVisible);
        $this->assertNotContains($subMirpur->id, $uttaraVisible);
        $this->assertNotContains($subHq->id, $uttaraVisible);
        $this->assertTrue(SubscriberResource::canView($subUttara));
        $this->assertFalse(SubscriberResource::canView($subMirpur));
        $this->assertFalse(SubscriberResource::canView($subHq));

        // 3. Main User sees all subscribers
        $this->actingAs($this->mainUser);
        $mainVisible = SubscriberResource::getEloquentQuery()->pluck('id')->toArray();
        $this->assertContains($subMirpur->id, $mainVisible);
        $this->assertContains($subHq->id, $mainVisible);
        $this->assertContains($subUttara->id, $mainVisible);
    }

    public function test_main_pop_can_transfer_subscriber_to_another_pop(): void
    {
        $subscriber = Subscriber::create([
            'name' => 'Transferable Customer',
            'phone' => '01799887766',
            'pppoe_username' => 'transfer_me',
            'pppoe_password' => 'pass123',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->mainPop->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        $this->actingAs($this->mainUser);

        // Before transfer: Mirpur branch cannot see this user
        $this->actingAs($this->branchUser);
        $this->assertNotContains($subscriber->id, SubscriberResource::getEloquentQuery()->pluck('id')->toArray());

        // Main user performs transfer to Mirpur branch
        $this->actingAs($this->mainUser);
        Livewire::test(ListSubscribers::class)
            ->callTableAction('transferPop', $subscriber, data: [
                'target_pop_id' => $this->branchPop->id,
                'transfer_note' => 'Moved to Mirpur sector 10',
            ])
            ->assertHasNoTableActionErrors();

        $subscriber->refresh();
        $this->assertEquals($this->branchPop->id, $subscriber->pop_id);
        $this->assertStringContainsString('Moved to Mirpur sector 10', $subscriber->comment);
        $this->assertStringContainsString('Mirpur Sub-POP', $subscriber->comment);

        // Now Mirpur branch CAN see the transferred user
        $this->actingAs($this->branchUser);
        $this->assertContains($subscriber->id, SubscriberResource::getEloquentQuery()->pluck('id')->toArray());

        // But Uttara branch CANNOT see the transferred user
        $this->actingAs($this->secondBranchUser);
        $this->assertNotContains($subscriber->id, SubscriberResource::getEloquentQuery()->pluck('id')->toArray());

        // Main user can still see and manage the user
        $this->actingAs($this->mainUser);
        $this->assertContains($subscriber->id, SubscriberResource::getEloquentQuery()->pluck('id')->toArray());
    }

    public function test_view_subscriber_header_transfer_pop_action(): void
    {
        $subscriber = Subscriber::create([
            'name' => 'Profile Customer',
            'phone' => '01755443322',
            'pppoe_username' => 'profile_user',
            'pppoe_password' => 'pass123',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->mainPop->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        $this->actingAs($this->mainUser);

        Livewire::test(ViewSubscriber::class, ['record' => $subscriber->getKey()])
            ->assertActionVisible('transferPop')
            ->callAction('transferPop', data: [
                'target_pop_id' => $this->secondBranchPop->id,
                'transfer_note' => 'Handover to Uttara',
            ])
            ->assertHasNoActionErrors();

        $subscriber->refresh();
        $this->assertEquals($this->secondBranchPop->id, $subscriber->pop_id);
    }

    public function test_branch_pop_cannot_transfer_subscriber(): void
    {
        $subscriber = Subscriber::create([
            'name' => 'Branch Subscriber',
            'phone' => '01711223344',
            'pppoe_username' => 'branch_sub',
            'pppoe_password' => 'pass123',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->branchPop->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        $this->actingAs($this->branchUser);

        // transferPop action is not visible on table
        Livewire::test(ListSubscribers::class)
            ->assertTableActionHidden('transferPop', $subscriber);

        // transferPop action is not visible on profile
        Livewire::test(ViewSubscriber::class, ['record' => $subscriber->getKey()])
            ->assertActionHidden('transferPop');
    }

    public function test_invoices_and_payments_are_isolated_by_pop(): void
    {
        $subMirpur = Subscriber::create([
            'name' => 'Mirpur Invoice Client',
            'phone' => '01711111112',
            'pppoe_username' => 'inv_mirpur',
            'pppoe_password' => 'pass1',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->branchPop->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        $subHq = Subscriber::create([
            'name' => 'HQ Invoice Client',
            'phone' => '01722222223',
            'pppoe_username' => 'inv_hq',
            'pppoe_password' => 'pass2',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'pop_id' => $this->mainPop->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        $invMirpur = Invoice::create([
            'invoice_number' => 'INV-TEST-001',
            'subscriber_id' => $subMirpur->id,
            'package_id' => $this->package->id,
            'amount' => 500,
            'due_date' => now()->addDays(5),
            'status' => 'unpaid',
        ]);

        $invHq = Invoice::create([
            'invoice_number' => 'INV-TEST-002',
            'subscriber_id' => $subHq->id,
            'package_id' => $this->package->id,
            'amount' => 500,
            'due_date' => now()->addDays(5),
            'status' => 'unpaid',
        ]);

        $payMirpur = Payment::create([
            'invoice_id' => $invMirpur->id,
            'subscriber_id' => $subMirpur->id,
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now(),
        ]);

        $payHq = Payment::create([
            'invoice_id' => $invHq->id,
            'subscriber_id' => $subHq->id,
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now(),
        ]);

        // Branch user only sees Mirpur invoices & payments
        $this->actingAs($this->branchUser);
        $invoices = InvoiceResource::getEloquentQuery()->pluck('id')->toArray();
        $payments = PaymentResource::getEloquentQuery()->pluck('id')->toArray();

        $this->assertContains($invMirpur->id, $invoices);
        $this->assertNotContains($invHq->id, $invoices);

        $this->assertContains($payMirpur->id, $payments);
        $this->assertNotContains($payHq->id, $payments);

        // Main user sees all invoices & payments
        $this->actingAs($this->mainUser);
        $allInvoices = InvoiceResource::getEloquentQuery()->pluck('id')->toArray();
        $allPayments = PaymentResource::getEloquentQuery()->pluck('id')->toArray();

        $this->assertContains($invMirpur->id, $allInvoices);
        $this->assertContains($invHq->id, $allInvoices);
        $this->assertContains($payMirpur->id, $allPayments);
        $this->assertContains($payHq->id, $allPayments);
    }

    public function test_only_main_pop_can_manage_pops_resource(): void
    {
        $this->actingAs($this->mainUser);
        $this->assertTrue(PopResource::canViewAny());

        $this->actingAs($this->branchUser);
        $this->assertFalse(PopResource::canViewAny());
    }

    public function test_pop_resource_lists_pops_with_main_badge(): void
    {
        $this->actingAs($this->mainUser);

        Livewire::test(PopResource\Pages\ListPops::class)
            ->assertSuccessful()
            ->assertSee('HQ Main POP')
            ->assertSee('Mirpur Sub-POP')
            ->assertSee('★ Main POP');
    }

    public function test_admin_can_attach_a_router_from_the_pop_ip_column(): void
    {
        Livewire::actingAs($this->mainUser)->test(PopResource\Pages\ListPops::class)
            ->assertSee('Attach router to Mirpur Sub-POP')
            ->mountTableAction('assign_router', $this->branchPop)
            ->assertSee('No router assigned.')
            ->setTableActionData(['router_id' => $this->router->id])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors()
            ->assertSee('Edit router for Mirpur Sub-POP')
            ->assertSee('Edge BRAS [10.0.0.1]');

        $this->assertDatabaseHas(Pop::class, [
            'id' => $this->branchPop->id,
            'router_id' => $this->router->id,
        ]);
    }

    public function test_router_editor_prefills_existing_router_and_rejects_unknown_router(): void
    {
        $this->branchPop->update(['router_id' => $this->router->id]);

        Livewire::actingAs($this->mainUser)->test(PopResource\Pages\ListPops::class)
            ->mountTableAction('assign_router', $this->branchPop)
            ->assertTableActionDataSet(['router_id' => $this->router->id])
            ->assertSee('Current router: Edge BRAS [10.0.0.1]')
            ->setTableActionData(['router_id' => $this->router->id + 100])
            ->callMountedTableAction()
            ->assertHasTableActionErrors(['router_id' => 'exists']);

        $this->assertDatabaseHas(Pop::class, [
            'id' => $this->branchPop->id,
            'router_id' => $this->router->id,
        ]);
    }

    public function test_main_pop_creation_uses_signal_icon_owner_regardless_of_the_list_filter(): void
    {
        $zone = Zone::create(['name' => 'Separate Zone']);
        $zonePop = $zone->ownedPops()->create(['name' => 'Zone POP', 'code' => 'ZONE-POP']);

        Livewire::actingAs($this->mainUser)->test(PopResource\Pages\ListPops::class)
            ->filterTable('zone_id', $zone->id)
            ->assertCanSeeTableRecords([$zonePop])
            ->assertCanNotSeeTableRecords([$this->mainPop])
            ->assertSee('Myself (Signal Icon)')
            ->fillForm(['name' => 'Personal AREA', 'pop_type' => 'area'], 'creationForm')
            ->set('data.zone_id', $zone->id)
            ->set('data.is_main', true)
            ->set('data.parent_id', $zonePop->id)
            ->call('createPop')
            ->assertHasFormErrors(['parent_id'], 'creationForm')
            ->set('data.parent_id', $this->mainPop->id)
            ->call('createPop')
            ->assertHasNoFormErrors([], 'creationForm')
            ->filterTable('zone_id', '0')
            ->assertSee('Personal AREA')
            ->assertCanNotSeeTableRecords([$zonePop]);

        $this->assertDatabaseHas(Pop::class, [
            'name' => 'Personal AREA',
            'zone_id' => null,
            'is_main' => false,
            'parent_id' => $this->mainPop->id,
            'mac_require' => false,
            'mac_auth' => false,
        ]);
    }

    public function test_direct_create_pop_page_saves_a_personal_pop_and_returns_to_the_list(): void
    {
        Livewire::actingAs($this->mainUser)->test(PopResource\Pages\CreatePop::class)
            ->assertSee('Myself (Signal Icon)')
            ->fillForm(['name' => 'Personal NOC', 'pop_type' => 'NOC'])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(PopResource::getUrl('index'));

        $this->assertDatabaseHas(Pop::class, ['name' => 'Personal NOC', 'zone_id' => null, 'pop_type' => 'NOC']);
    }

    public function test_pop_exports_follow_the_current_list_search(): void
    {
        Livewire::actingAs($this->mainUser)->test(PopResource\Pages\ListPops::class)
            ->searchTable('Mirpur Sub-POP')
            ->call('getPopExportRows')
            ->assertReturned([
                ['POP Owner', 'POP Name', 'IP', 'Manager', 'MAC Auth', 'Address', 'Parent', 'Type', 'Status', 'Prefix'],
                ['Signal Icon', 'Mirpur Sub-POP', '-', '', 'Off', '', '', 'POP', 'Active', ''],
            ])
            ->call('exportPops', 'csv')
            ->assertFileDownloaded('pops.csv')
            ->call('exportPops', 'xlsx')
            ->assertFileDownloaded('pops.xlsx');
    }

    public function test_only_one_main_pop_can_exist_at_any_time(): void
    {
        $this->assertEquals(1, Pop::where('is_main', true)->count());
        $this->assertTrue($this->mainPop->fresh()->is_main);
        $this->assertFalse($this->branchPop->fresh()->is_main);

        // Designate branch POP as Main POP
        $this->branchPop->update(['is_main' => true]);

        // There should still be exactly 1 Main POP
        $this->assertEquals(1, Pop::where('is_main', true)->count());
        $this->assertTrue($this->branchPop->fresh()->is_main);
        $this->assertFalse($this->mainPop->fresh()->is_main);
    }

    public function test_main_pop_cannot_be_deleted(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The Main POP cannot be deleted.');

        $this->mainPop->delete();
    }

    public function test_zone_operator_std_john_relation_with_home_soho_pop(): void
    {
        // 1. Reseller / SDT Zone for Md Johny ("STD John")
        $zone = Zone::create([
            'name' => 'AYMAPUR_POP',
            'sdt_id' => '1690',
            'reseller_id' => '159153',
            'contact_name' => 'Md Johny',
            'login_username' => 'aymapur@signalicon',
            'password' => 'secret123',
            'email' => 'mdjohnyjohny443@gmail.com',
            'phone' => '01888231878',
            'status' => 'active',
        ]);

        // 2. POP under HOME / SOHO section
        $pop = Pop::create([
            'name' => 'Aymapur__pop',
            'code' => 'AYMA1',
            'is_main' => false,
            'pop_type' => 'pop',
            'zone_id' => $zone->id,
            'is_active' => true,
        ]);

        $zone->update(['pop_id' => $pop->id]);

        // Relationship assertions
        $this->assertEquals($zone->id, $pop->zone_id);
        $this->assertEquals('AYMAPUR_POP', $pop->owner_name);
        $this->assertEquals('AYMAPUR_POP', $pop->owner->name);
        $this->assertEquals($pop->id, $zone->fresh()->pop_id);
        $this->assertEquals($pop->id, $zone->effective_pop->id);
        $this->assertTrue($zone->ownedPops->contains($pop));

        // 3. Customer assigned to POP auto-syncs zone and owner
        $subscriber = Subscriber::create([
            'name' => 'Aymapur Customer',
            'phone' => '01899999999',
            'pppoe_username' => 'aymapur_sub_01',
            'pppoe_password' => 'password123',
            'pop_id' => $pop->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'balance' => 0,
            'expiry_date' => now()->addDays(30),
        ]);

        $this->assertEquals($zone->id, $subscriber->fresh()->zone_id);
        $this->assertEquals('AYMAPUR_POP', $subscriber->owner_name);
        $this->assertEquals('Md Johny', $subscriber->owner_contact);

        // 4. View subscriber displays authentic maXim Owner, POP/AREA and bottom POP Name bar
        $this->actingAs($this->mainUser);
        Livewire::test(ViewSubscriber::class, ['record' => $subscriber->id])
            ->assertSuccessful()
            ->assertSee('AYMAPUR_POP')
            ->assertSee('Aymapur__pop')
            ->assertSee('Show Login Msg');
    }
}
