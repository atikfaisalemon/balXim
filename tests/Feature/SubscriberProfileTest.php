<?php

namespace Tests\Feature;

use App\Filament\Resources\SubscriberResource\Pages\ViewSubscriber;
use App\Filament\Resources\SubscriberResource\RelationManagers\InvoicesRelationManager;
use App\Filament\Resources\SubscriberResource\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\Area;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\TicketTopic;
use App\Models\User;
use App\Services\MikrotikService;
use Database\Seeders\FirozPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery\MockInterface;
use Tests\TestCase;

class SubscriberProfileTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Router $router;

    protected Package $package;

    protected Area $area;

    protected Subscriber $subscriber;

    protected Invoice $invoice;

    protected Payment $payment;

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
            'name' => '25M Turbo Fiber',
            'price' => 1200,
            'download_speed' => '25M',
            'upload_speed' => '25M',
            'mikrotik_profile' => '25M_Profile',
            'validity_days' => 30,
        ]);

        $this->area = Area::create([
            'name' => 'Gulshan 1',
            'code' => 'GLS-01',
        ]);

        $this->subscriber = Subscriber::create([
            'name' => 'Shakib Al Hasan',
            'phone' => '01711778899',
            'email' => 'shakib@cricket.bd',
            'address' => 'Avenue 5, Gulshan 1, Dhaka',
            'pppoe_username' => 'shakib_75',
            'pppoe_password' => 'initial#pass',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'expiry_date' => now()->addDays(15),
            'status' => 'active',
            'billing_cycle' => 'monthly_rolling',
        ]);

        $this->invoice = Invoice::create([
            'invoice_number' => 'INV-PROFILE-001',
            'subscriber_id' => $this->subscriber->id,
            'package_id' => $this->package->id,
            'amount' => 1200.00,
            'due_date' => now()->addDays(5),
            'status' => 'paid',
            'paid_at' => now()->subDay(),
        ]);

        $this->payment = Payment::create([
            'subscriber_id' => $this->subscriber->id,
            'invoice_id' => $this->invoice->id,
            'amount' => 1200.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX77889900',
            'payment_date' => now()->subDay(),
            'received_by' => 'Admin',
        ]);
    }

    public function test_firoz_menu_permissions_block_admin_pages_and_restore_when_granted(): void
    {
        $firoz = User::factory()->create(['username' => 'firoz@signalicon', 'status' => 'active']);
        $this->seed(FirozPermissionsSeeder::class);

        $this->actingAs($firoz->fresh());
        $this->get(route('filament.admin.resources.users.index'))->assertOk();
        $this->get(route('filament.admin.resources.users.create'))->assertForbidden();
        $this->get(route('filament.admin.resources.routers.index'))->assertForbidden();
        $this->get(route('filament.admin.pages.login-messages-page'))->assertOk();
        $this->get(route('filament.admin.pages.authenticator-app-page'))->assertOk();
        $this->get(route('filament.admin.pages.cash-flow-page'))->assertForbidden();
        $this->get(route('filament.admin.resources.packages.index'))->assertForbidden();
        $this->get(route('filament.admin.resources.subscribers.index', ['searchCustomers' => 1]))->assertOk();
        $this->get(route('filament.admin.resources.bank-mappings.index'))->assertOk();

        Livewire::actingAs($this->admin->fresh())->test(ListUsers::class)
            ->assertTableActionVisible('menuPermissions', $firoz)
            ->mountTableAction('menuPermissions', $firoz)
            ->set('mountedTableActionsData.0.menu_permissions', ['list_staff'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();
        $this->assertSame(['list_staff'], $firoz->fresh()->menu_permissions);
        $this->actingAs($firoz->fresh());
        $this->get(route('filament.admin.resources.bank-mappings.index'))->assertForbidden();
        $this->get(route('filament.admin.pages.authenticator-app-page'))->assertForbidden();

        Livewire::actingAs($this->admin->fresh())->test(ListUsers::class)
            ->mountTableAction('menuPermissions', $firoz)
            ->set('mountedTableActionsData.0.menu_permissions', ['list_staff', 'bank_mapping'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();
        $this->actingAs($firoz->fresh());
        $this->get(route('filament.admin.resources.bank-mappings.index'))->assertOk();
    }

    public function test_revoking_firoz_cash_receive_permission_leaves_recharge_available(): void
    {
        $firoz = User::factory()->create(['username' => 'firoz@signalicon', 'status' => 'active']);
        $this->seed(FirozPermissionsSeeder::class);
        $record = ['record' => $this->subscriber->getRouteKey()];

        Livewire::actingAs($firoz->fresh())->test(ViewSubscriber::class, $record)
            ->assertActionVisible('recharge')
            ->assertActionVisible('receivePayment')
            ->assertActionVisible('smsReport')
            ->assertActionHidden('smsCustomer')
            ->assertActionHidden('changePackage')
            ->assertActionHidden('editIpAddress');

        Livewire::actingAs($this->admin->fresh())->test(ListUsers::class)
            ->assertTableActionVisible('actionPermissions', $firoz)
            ->mountTableAction('actionPermissions', $firoz)
            ->set('mountedTableActionsData.0.action_permissions', ['renew_subscriber'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();
        $this->assertSame(['renew_subscriber'], $firoz->fresh()->action_permissions);

        Livewire::actingAs($firoz->fresh())->test(ViewSubscriber::class, $record)
            ->assertActionVisible('recharge')
            ->assertActionHidden('receivePayment')
            ->call('executeReceivePayment', $this->subscriber->id, 100)
            ->assertForbidden();
        $this->assertDatabaseMissing('payments', ['subscriber_id' => $this->subscriber->id, 'amount' => 100]);

        Livewire::actingAs($this->admin->fresh())->test(ListUsers::class)
            ->mountTableAction('actionPermissions', $firoz)
            ->set('mountedTableActionsData.0.action_permissions', ['renew_subscriber', 'add_payment'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        Livewire::actingAs($firoz->fresh())->test(ViewSubscriber::class, $record)->assertActionVisible('receivePayment');
    }

    public function test_subscriber_profile_page_renders_with_full_details(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->assertSuccessful()
            ->assertSee('Shakib Al Hasan')
            ->assertSee('01711778899')
            ->assertSee('shakib_75')
            ->assertSee('25M Turbo Fiber')
            ->assertSee('Gulshan 1')
            ->assertSee('ACTIVE');
    }

    public function test_change_pppoe_password_from_profile_page_syncs_to_mikrotik(): void
    {
        $this->actingAs($this->admin);

        $this->mock(MikrotikService::class, function (MockInterface $mock) {
            $mock->shouldReceive('syncSecret')
                ->once()
                ->with(
                    \Mockery::type(Router::class),
                    'shakib_75',
                    'newSecretPass#2026',
                    '25M_Profile',
                    \Mockery::any(),
                    false
                )
                ->andReturn(true);
        });

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('changePassword', [
                'new_password' => 'newSecretPass#2026',
            ])
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertEquals('newSecretPass#2026', $this->subscriber->pppoe_password);
    }

    public function test_grant_grace_time_from_profile_page(): void
    {
        $this->actingAs($this->admin);

        $this->mock(MikrotikService::class, function (MockInterface $mock) {
            $mock->shouldReceive('syncSecret')->once()->andReturn(true);
        });

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('grantGraceTime', [
                'grace_days' => 4,
                'notes' => 'Customer traveling, requested 4 days grace',
            ])
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertEquals(4, $this->subscriber->grace_period_days);
        $this->assertTrue($this->subscriber->hasActiveGracePeriod());
        $this->assertFalse($this->subscriber->isExpired());
    }

    public function test_change_billing_cycle_from_profile_page(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('changeBillingCycle', [
                'billing_cycle' => 'monthly_calendar',
            ])
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertEquals('monthly_calendar', $this->subscriber->billing_cycle);
    }

    public function test_invoices_ledger_relation_manager_renders_on_profile(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(InvoicesRelationManager::class, [
            'ownerRecord' => $this->subscriber,
            'pageClass' => ViewSubscriber::class,
        ])
            ->assertSuccessful()
            ->assertSee('INV-PROFILE-001')
            ->assertSee('PAID');
    }

    public function test_payments_ledger_relation_manager_renders_on_profile(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(PaymentsRelationManager::class, [
            'ownerRecord' => $this->subscriber,
            'pageClass' => ViewSubscriber::class,
        ])
            ->assertSuccessful()
            ->assertSee('TRX77889900')
            ->assertSee('BKASH');
    }

    public function test_create_ticket_from_profile_page_creates_ticket(): void
    {
        $this->actingAs($this->admin);

        $topic = TicketTopic::create([
            'name' => 'Optical Fiber Break',
            'type' => 'technical',
            'team' => 'noc',
            'is_active' => true,
        ]);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('createTicket', [
                'topic_id' => $topic->id,
                'priority' => 'high',
                'details' => 'Customer having optical signal loss.',
                'instructions' => 'Check junction box port 2.',
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('tickets', [
            'subscriber_id' => $this->subscriber->id,
            'topic_id' => $topic->id,
            'priority' => 'high',
            'details' => 'Customer having optical signal loss.',
        ]);
    }

    public function test_change_mac_address_from_profile_page(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('changeMacAddress', [
                'mac_address' => 'AA:BB:CC:DD:EE:FF',
            ])
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertEquals('AA:BB:CC:DD:EE:FF', $this->subscriber->mac_address);
    }

    public function test_add_permanent_discount_from_profile_page(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('addDiscount', [
                'monthly_discount' => 150.00,
            ])
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertEquals(150.00, (float) $this->subscriber->monthly_discount);
    }

    public function test_edit_ip_address_from_profile_page(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('editIpAddress', [
                'static_ip' => '172.24.2.99',
                'connection_type' => 'static_ip',
            ])
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertEquals('172.24.2.99', $this->subscriber->static_ip);
        $this->assertEquals('static_ip', $this->subscriber->connection_type);
    }

    public function test_grace_time_only_shown_when_subscriber_is_expired_or_in_grace(): void
    {
        $this->actingAs($this->admin);

        // 1. When subscriber is active & not expired: grace time should NOT be shown
        $this->subscriber->update([
            'status' => 'active',
            'expiry_date' => now()->addDays(10),
            'grace_until' => null,
        ]);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->assertDontSee('Update grace time.');

        // 2. When subscriber is expired: grace time SHOULD be shown
        $this->subscriber->update([
            'status' => 'expired',
            'expiry_date' => now()->subDay(),
            'grace_until' => null,
        ]);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->assertSee('Update grace time.');

        // 3. When subscriber has active grace period: grace time SHOULD be shown
        $this->subscriber->update([
            'status' => 'active',
            'expiry_date' => now()->subDay(),
            'grace_until' => now()->addDays(2),
        ]);

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->assertSee('Update grace time.');
    }

    public function test_recharge_connection_modal_executes_recharge(): void
    {
        $this->actingAs($this->admin);

        $oldExpiry = now()->subDays(2);
        $this->subscriber->update([
            'status' => 'expired',
            'expiry_date' => $oldExpiry,
        ]);

        $this->mock(MikrotikService::class, function (MockInterface $mock) {
            $mock->shouldReceive('syncSecret')->once()->andReturn(true);
        });

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->call('executeRecharge', 2, 2400.0, 'bkash', '2 months recharge payment')
            ->assertHasNoErrors();

        $this->subscriber->refresh();
        $this->assertEquals('active', $this->subscriber->status);
        $this->assertTrue($this->subscriber->expiry_date->isFuture());
        $this->assertDatabaseHas('payments', [
            'subscriber_id' => $this->subscriber->id,
            'amount' => 2400.0,
            'payment_method' => 'bkash',
        ]);
    }

    public function test_toggle_lock_from_profile_changes_profile_to_expired_and_drops_active_session(): void
    {
        $this->actingAs($this->admin);

        $this->mock(MikrotikService::class, function (MockInterface $mock) {
            $mock->shouldReceive('setSecretProfile')
                ->once()
                ->with(
                    \Mockery::type(Router::class),
                    $this->subscriber->pppoe_username,
                    'Expired',
                    false
                )
                ->andReturn(true);

            $mock->shouldReceive('dropActiveSession')
                ->atLeast()->once()
                ->with(
                    \Mockery::type(Router::class),
                    $this->subscriber->pppoe_username
                )
                ->andReturn(true);

            $mock->shouldReceive('syncSecret')->zeroOrMoreTimes()->andReturn(true);
        });

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('toggleLock')
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertTrue($this->subscriber->is_locked);
    }

    public function test_toggle_lock_when_locked_restores_package_profile(): void
    {
        $this->actingAs($this->admin);

        $this->subscriber->update(['is_locked' => true]);

        $this->mock(MikrotikService::class, function (MockInterface $mock) {
            $mock->shouldReceive('setSecretProfile')
                ->once()
                ->with(
                    \Mockery::type(Router::class),
                    $this->subscriber->pppoe_username,
                    '25M_Profile',
                    false
                )
                ->andReturn(true);

            $mock->shouldReceive('dropActiveSession')
                ->atLeast()->once()
                ->with(
                    \Mockery::type(Router::class),
                    $this->subscriber->pppoe_username
                )
                ->andReturn(true);

            $mock->shouldReceive('syncSecret')->zeroOrMoreTimes()->andReturn(true);
        });

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('toggleLock')
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertFalse($this->subscriber->is_locked);
    }

    public function test_toggle_lock_and_sms_from_profile_page_changes_profile_drops_session_and_sends_sms(): void
    {
        $this->actingAs($this->admin);

        $this->mock(MikrotikService::class, function (MockInterface $mock) {
            $mock->shouldReceive('setSecretProfile')
                ->once()
                ->with(
                    \Mockery::type(Router::class),
                    $this->subscriber->pppoe_username,
                    'Expired',
                    false
                )
                ->andReturn(true);

            $mock->shouldReceive('dropActiveSession')
                ->atLeast()->once()
                ->with(
                    \Mockery::type(Router::class),
                    $this->subscriber->pppoe_username
                )
                ->andReturn(true);

            $mock->shouldReceive('syncSecret')->zeroOrMoreTimes()->andReturn(true);
        });

        Livewire::test(ViewSubscriber::class, [
            'record' => $this->subscriber->getKey(),
        ])
            ->callAction('toggleLockAndSms')
            ->assertHasNoActionErrors();

        $this->subscriber->refresh();
        $this->assertTrue($this->subscriber->is_locked);

        $this->assertDatabaseHas('sms_logs', [
            'subscriber_id' => $this->subscriber->id,
            'phone' => $this->subscriber->phone,
        ]);
    }
}
