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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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
}
