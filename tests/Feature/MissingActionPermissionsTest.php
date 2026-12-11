<?php

namespace Tests\Feature;

use App\Filament\Resources\CorporateCustomerResource\Pages\EditCorporateCustomer;
use App\Filament\Resources\CorporateCustomerResource\Pages\ListCorporateCustomers;
use App\Filament\Resources\PackageResource\Pages\EditPackage;
use App\Filament\Resources\PackageResource\Pages\ListPackages;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\MikrotikService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MissingActionPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_action_permission_editor_lists_and_saves_all_five_new_permissions(): void
    {
        $mainPop = $this->mainPop();
        $staff = User::factory()->create(['pop_id' => $mainPop->id, 'status' => 'active', 'action_permissions' => []]);
        $this->actingAs(User::factory()->create(['pop_id' => $mainPop->id, 'status' => 'active']));

        Livewire::test(ListUsers::class)
            ->mountTableAction('actionPermissions', $staff)
            ->assertSeeInOrder(['Corporate Status Change', 'Corporate Due Entry', 'Corporate Edit Rate', 'DIS Report', 'Edit Package Rate'])
            ->setTableActionData([
                'action_permissions' => ['corp_status_change', 'corp_due_entry', 'corp_edit_rate', 'dis_report', 'edit_package_rate'],
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertSame(['corp_status_change', 'corp_due_entry', 'corp_edit_rate', 'dis_report', 'edit_package_rate'], $staff->refresh()->action_permissions);
    }

    public function test_corporate_status_permission_changes_status_without_granting_other_corporate_actions(): void
    {
        $corporate = $this->customer(['is_corporate' => true]);
        $this->actingAs(User::factory()->create(['action_permissions' => ['corp_status_change']]));
        $this->mock(MikrotikService::class, function ($mikrotik): void {
            $mikrotik->shouldReceive('syncSecret')->once()->andReturnTrue();
            $mikrotik->shouldReceive('dropActiveSession')->once();
        });

        Livewire::test(ListCorporateCustomers::class)
            ->assertTableActionHidden('enterCorporateDue', $corporate)
            ->assertTableActionHidden('editCorporateRate', $corporate)
            ->callTableAction('changeCorporateStatus', $corporate, data: ['status' => 'disabled'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('disabled', $corporate->refresh()->status);
    }

    public function test_corporate_due_entry_uses_the_negotiated_rate_and_avoids_billing_the_month_twice(): void
    {
        $corporate = $this->customer(['is_corporate' => true, 'corporate_package_rate' => 2510.35, 'payment_terms' => '30/15']);
        $this->actingAs(User::factory()->create(['action_permissions' => ['corp_due_entry']]));
        $data = ['invoice_for_month' => '2026-12', 'amount' => '2510.35', 'due_date' => '2026-12-31'];

        $page = Livewire::test(ListCorporateCustomers::class)
            ->assertTableActionHidden('changeCorporateStatus', $corporate)
            ->mountTableAction('enterCorporateDue', $corporate)
            ->assertSet('mountedTableActionsData.0.amount', 2510.35)
            ->setTableActionData($data)
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();
        $page->callTableAction('enterCorporateDue', $corporate, data: $data)
            ->assertNotified('An invoice already exists for this billing month');

        $invoice = $corporate->corporateInvoices()->sole();
        $this->assertSame('2510.35', $invoice->due_amount);
        $this->assertSame('0.00', $invoice->paid_amount);
        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame('2026-12', $invoice->invoice_for_month);
    }

    public function test_negotiated_rate_requires_its_own_permission_even_in_the_general_customer_form(): void
    {
        $corporate = $this->customer([
            'is_corporate' => true,
            'company_name' => 'Business Client',
            'connection_type' => 'static_ip',
            'payment_terms' => 'Prepaid',
            'corporate_package_rate' => 2500,
        ]);
        $staff = User::factory()->create(['action_permissions' => ['edit_corporate_customer']]);
        $this->actingAs($staff);

        Livewire::test(EditCorporateCustomer::class, ['record' => $corporate->getRouteKey()])
            ->assertFormFieldIsDisabled('corporate_package_rate')
            ->fillForm(['corporate_package_rate' => 7000])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(2500.0, (float) $corporate->refresh()->corporate_package_rate);

        $staff->update(['action_permissions' => ['corp_edit_rate']]);
        Livewire::test(ListCorporateCustomers::class)
            ->assertTableActionHidden('edit', $corporate)
            ->callTableAction('editCorporateRate', $corporate, data: ['corporate_package_rate' => '3200.50'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(3200.50, (float) $corporate->refresh()->corporate_package_rate);
    }

    public function test_package_rate_requires_its_own_permission_even_in_the_general_package_form(): void
    {
        $package = $this->package();
        $staff = User::factory()->create(['action_permissions' => ['edit_package']]);
        $this->actingAs($staff);

        Livewire::test(EditPackage::class, ['record' => $package->getRouteKey()])
            ->assertFormFieldIsDisabled('price')
            ->fillForm(['price' => 1400])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('600.00', $package->refresh()->price);

        $staff->update(['action_permissions' => ['edit_package_rate']]);
        Livewire::test(ListPackages::class)
            ->assertTableActionHidden('edit', $package)
            ->callTableAction('editPackageRate', $package, data: ['price' => '725.50'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('725.50', $package->refresh()->price);
    }

    public function test_dis_export_denies_a_staff_user_with_only_the_general_export_permission(): void
    {
        $this->actingAs(User::factory()->create(['status' => 'active', 'action_permissions' => ['export_cust_info']]));

        $this->get(route('subscribers.export-dis'))->assertForbidden();
    }

    public function test_dis_export_includes_only_in_scope_home_customers_and_protects_csv_cells(): void
    {
        $this->customer(['name' => '=1+1']);
        $this->customer(['name' => 'Out of scope', 'pop_id' => Pop::create(['name' => 'Branch POP', 'code' => 'BRANCH'])->id]);
        $this->customer(['name' => 'Corporate client', 'is_corporate' => true]);
        $this->actingAs(User::factory()->create(['status' => 'active', 'action_permissions' => ['dis_report']]));

        $report = $this->get(route('subscribers.export-dis'))->assertOk()->assertStreamed()->streamedContent();

        $this->assertStringContainsString('Allocated IP', $report);
        $this->assertStringContainsString("'=1+1", $report);
        $this->assertStringNotContainsString('Out of scope', $report);
        $this->assertStringNotContainsString('Corporate client', $report);
    }

    public function test_subscriber_csv_export_requires_export_permission_and_scopes_to_visible_customers(): void
    {
        $this->customer(['name' => 'In scope customer']);
        $this->customer(['name' => 'Out of scope customer', 'pop_id' => Pop::create(['name' => 'Branch POP', 'code' => 'BRANCH'])->id]);

        $this->actingAs(User::factory()->create(['status' => 'active', 'action_permissions' => []]));
        $this->get(route('subscribers.export-csv'))->assertForbidden();

        $this->actingAs(User::factory()->create(['status' => 'active', 'action_permissions' => ['export_cust_info']]));
        $csv = $this->get(route('subscribers.export-csv'))->assertOk()->assertStreamed()->streamedContent();

        $this->assertStringContainsString('In scope customer', $csv);
        $this->assertStringNotContainsString('Out of scope customer', $csv);
    }

    private function customer(array $attributes): Subscriber
    {
        $router = Router::firstOrCreate(
            ['ip_address' => '192.0.2.1'],
            ['name' => 'Test Router', 'username' => 'test', 'password' => 'test'],
        );
        $package = $this->package();

        return Subscriber::withoutEvents(fn (): Subscriber => Subscriber::create($attributes + [
            'customer_id' => fake()->unique()->numerify('#####'),
            'name' => 'Test Subscriber',
            'phone' => '01700000000',
            'pppoe_username' => fake()->unique()->userName(),
            'pppoe_password' => 'test',
            'pop_id' => $this->mainPop()->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => today()->addMonth(),
            'status' => 'active',
        ]));
    }

    private function package(): Package
    {
        return Package::create([
            'name' => 'Home 20 Mbps',
            'price' => 600,
            'download_speed' => '20M',
            'upload_speed' => '20M',
            'mikrotik_profile' => 'HOME20',
        ]);
    }

    private function mainPop(): Pop
    {
        return Pop::firstOrCreate(['code' => 'MAIN'], ['name' => 'Main POP', 'is_main' => true]);
    }
}
