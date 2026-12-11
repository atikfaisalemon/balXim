<?php

namespace Tests\Feature;

use App\Filament\Pages\SmsSummaryPage;
use App\Filament\Widgets\IspOverviewWidget;
use App\Filament\Widgets\MaximLiveStatusWidget;
use App\Models\CorporateInvoice;
use App\Models\DistributionBox;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Router;
use App\Models\SmsLog;
use App\Models\Subscriber;
use App\Models\UnauthorizedCustomer;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZonePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Subscriber $subscriber;

    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();

        $router = Router::create([
            'name' => 'Edge BRAS',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $package = Package::create([
            'name' => '15M Gamer',
            'price' => 800,
            'download_speed' => '15M',
            'upload_speed' => '15M',
            'mikrotik_profile' => '15M_Profile',
            'validity_days' => 30,
        ]);

        $this->subscriber = Subscriber::create([
            'name' => 'Tareq Aziz',
            'phone' => '01711999888',
            'pppoe_username' => 'tareq_fiber',
            'pppoe_password' => 'secret',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expiry_date' => now()->addDays(20),
            'status' => 'active',
        ]);

        $this->invoice = Invoice::create([
            'invoice_number' => 'INV-WIDGET-001',
            'subscriber_id' => $this->subscriber->id,
            'package_id' => $package->id,
            'amount' => 800.00,
            'due_date' => now()->addDays(5),
            'status' => 'unpaid',
        ]);
    }

    public function test_dashboard_overview_widget_renders_successfully(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(IspOverviewWidget::class)
            ->assertSuccessful()
            ->assertSee('Active Subscribers')
            ->assertSee('This Month Collection')
            ->assertSee('Pending Unpaid Dues');
    }

    public function test_maxim_live_status_widget_renders_successfully(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(MaximLiveStatusWidget::class)
            ->assertSuccessful()
            ->assertSee('Active Customers')
            ->assertSee('Online User')
            ->assertSee('Collection [Home]')
            ->assertSee('Collection [Corp.]')
            ->assertSee('Total Due')
            ->assertSee('Collection [Zone/SDT]')
            ->assertSee('UnAuthorized Customers')
            ->assertSee('FREE Users (online/total)');
    }

    public function test_main_dashboard_shows_activity_cards_and_all_four_charts(): void
    {
        Livewire::withoutLazyLoading();
        $this->subscriber->update(['balance' => -110.25]);
        $zone = Zone::create(['name' => 'Zone Receivables', 'status' => 'active']);
        $this->addDashboardCustomer($zone, 'Zone Debtor', -999.25);

        $this->actingAs($this->admin)->get('/admin')
            ->assertSuccessful()
            ->assertSee('Active Customers')
            ->assertSee('Collection [Zone/SDT]')
            ->assertSee(route('filament.admin.resources.zone-payments.index'))
            ->assertSee('Active & Online Users')
            ->assertSee('Revenue & Collection')
            ->assertSee('SMS Activity')
            ->assertSee('Ticket Report')
            ->assertSee('110.25')
            ->assertDontSee('999.25')
            ->assertDontSee('Zone Debtor');
    }

    public function test_dashboard_counts_online_and_free_customers_visible_to_the_panel(): void
    {
        $zone = Zone::create(['name' => 'Dashboard Zone', 'status' => 'active']);
        $freePackage = $this->subscriber->package->replicate();
        $freePackage->fill(['name' => 'Free plan', 'price' => 0])->save();
        $this->addDashboardCustomer($zone, 'Online Free Customer', 0)->update([
            'package_id' => $freePackage->id,
            'is_online' => true,
            'is_locked' => true,
        ]);
        $this->subscriber->update(['is_online' => true, 'is_free' => true]);

        $this->actingAs($this->admin);
        $adminDashboard = (new MaximLiveStatusWidget)->getViewData();

        $this->assertSame(1, $adminDashboard['onlineCount']);
        $this->assertSame(1, $adminDashboard['otherOnline']);
        $this->assertSame(2, $adminDashboard['freeTotal']);
        $this->assertSame(2, $adminDashboard['freeOnline']);

        $this->actingAs(User::factory()->create(['action_permissions' => []]));
        $restrictedDashboard = (new MaximLiveStatusWidget)->getViewData();

        $this->assertSame(0, $restrictedDashboard['otherOnline']);
        $this->assertSame(1, $restrictedDashboard['freeTotal']);
    }

    public function test_main_dashboard_counts_shared_router_detections_and_unlinked_sms_logs(): void
    {
        $zone = Zone::create(['name' => 'Shared Router Zone', 'status' => 'active']);
        $this->addDashboardCustomer($zone, 'Shared Router Customer', 0);
        UnauthorizedCustomer::create([
            'router_id' => $this->subscriber->router_id,
            'username' => 'detected-on-shared-router',
            'status' => 'unauthorized',
        ]);
        SmsLog::create(['phone' => '01700000000', 'message' => 'Test SMS', 'status' => 'sent', 'sent_at' => now()]);

        $this->actingAs($this->admin);
        $dashboard = (new MaximLiveStatusWidget)->getViewData();

        $this->assertSame(1, $dashboard['unauthorizedCount']);
        $this->assertSame(1, $dashboard['smsSentToday']);
    }

    public function test_dashboard_counts_legacy_zone_payments_and_keeps_undated_corporate_amounts_out_of_period_totals(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(10));
        $this->subscriber->update(['is_corporate' => true]);
        $corporateInvoice = CorporateInvoice::create([
            'subscriber_id' => $this->subscriber->id,
            'invoice_for_month' => now()->format('Y-m'),
            'amount' => 900,
            'paid_amount' => 700,
        ]);
        $corporateInvoice->receipts()->create(['voucher_type' => 'receipt', 'date' => now(), 'amount' => 300, 'status' => 'approved']);
        $corporateInvoice->receipts()->create(['voucher_type' => 'receipt', 'date' => now(), 'amount' => 100, 'status' => 'raw']);
        $zone = Zone::create(['name' => 'Legacy Settlement Zone', 'status' => 'active']);
        ZonePayment::withoutEvents(fn () => ZonePayment::create(['zone_id' => $zone->id, 'amount' => 250, 'payment_date' => now()]));

        $this->actingAs($this->admin);
        $dashboard = (new MaximLiveStatusWidget)->getViewData();

        $this->assertSame(300.0, $dashboard['corpTodayCollection']);
        $this->assertSame(300.0, $dashboard['corpPaid']);
        $this->assertSame(400.0, $dashboard['corpPaidWithoutDatedReceipts']);
        $this->assertSame(250.0, $dashboard['zoneTodayCollection']);
        $this->assertSame(250.0, $dashboard['zoneMonthCollection']);
    }

    public function test_dashboard_uses_dhaka_day_and_month_boundaries_for_recorded_activity(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 17:59:00', 'UTC'));
        SmsLog::create(['phone' => '01700000000', 'message' => 'Previous day', 'status' => 'sent', 'sent_at' => now()]);
        SmsLog::create(['phone' => '01700000000', 'message' => 'Current day', 'status' => 'sent', 'sent_at' => now()->addMinutes(2)]);
        Payment::withoutEvents(fn () => Payment::create([
            'invoice_id' => $this->invoice->id, 'subscriber_id' => $this->subscriber->id,
            'amount' => 250, 'payment_method' => 'cash', 'payment_date' => now(),
        ]));
        $this->travel(2)->minutes();
        Payment::withoutEvents(fn () => Payment::create([
            'invoice_id' => $this->invoice->id, 'subscriber_id' => $this->subscriber->id,
            'amount' => 500, 'payment_method' => 'cash', 'payment_date' => now(),
        ]));

        $this->actingAs($this->admin);
        $dashboard = (new MaximLiveStatusWidget)->getViewData();
        $smsSummary = (new SmsSummaryPage)->getViewData();

        $this->assertSame('December', $dashboard['currentMonthName']);
        $this->assertSame(500.0, $dashboard['todayCollection']);
        $this->assertSame(500.0, $dashboard['monthCollection']);
        $this->assertSame(1, $dashboard['smsSentToday']);
        $this->assertSame(1, $smsSummary['todaySent']);
        $this->assertSame(1, $smsSummary['monthSent']);
    }

    public function test_zone_dashboard_shows_reseller_cards_and_reports_with_scoped_balances(): void
    {
        Livewire::withoutLazyLoading();
        $this->subscriber->update(['balance' => -110.25]);
        $pop = Pop::create(['name' => 'Reseller POP', 'code' => 'RESELLER', 'is_main' => false]);
        $zone = Zone::create([
            'name' => 'Reseller Dashboard Fixture',
            'pop_id' => $pop->id,
            'status' => 'active',
            'login_username' => 'reseller-dashboard',
            'balance' => -175.50,
            'menu_permissions' => ['dashboard', 'subscribers'],
        ]);
        $zoneOperator = $zone->getOperatorUser();
        $this->addDashboardCustomer($zone, 'Own Reseller Customer', -220.75);
        $corporate = $this->addDashboardCustomer($zone, 'Own Corporate Customer', 0, isCorporate: true);
        CorporateInvoice::create([
            'subscriber_id' => $corporate->id,
            'invoice_for_month' => now()->format('Y-m'),
            'amount' => 330.25,
            'due_date' => now(),
        ]);
        $otherZone = Zone::create(['name' => 'Other Reseller', 'status' => 'active']);
        $this->addDashboardCustomer($otherZone, 'Other Reseller Customer', -999.25);

        $this->actingAs($zoneOperator)->get('/zone')
            ->assertSuccessful()
            ->assertSeeTextInOrder([
                'Active Customers', 'New Users', 'SMS', 'User Status', 'New Users',
                'Collection [Home]', 'Total Due', '220.75', '330.25', 'Open Tickets', 'SMS Sent',
                'Ticket Report', 'Disconnect Analysis (last 1 hour)', 'Revenue & Collection Report', 'Average SMS Sending Report',
            ])
            ->assertSee(route('filament.zone.resources.subscribers.index', ['matrixFilter' => 'recently_added']))
            ->assertSee(route('filament.zone.pages.dashboard').'#dashboard-reports')
            ->assertDontSee('Customer Outstanding Dues')
            ->assertDontSee('Recent Customer Payments')
            ->assertDontSee('Collection [Corp.]')
            ->assertDontSee('Collection [Zone/SDT]')
            ->assertDontSee('>UnAuthorized Customers</h3>', false)
            ->assertDontSee('FREE Users (online/total)')
            ->assertDontSee('110.25')
            ->assertDontSee('999.25')
            ->assertDontSee('Other Reseller Customer');
    }

    public function test_zone_login_messages_show_only_its_recorded_customer_connections(): void
    {
        $zone = Zone::create([
            'name' => 'Local Reseller',
            'status' => 'active',
            'login_username' => 'local-reseller',
            'menu_permissions' => ['dashboard'],
        ]);
        $otherZone = Zone::create(['name' => 'Other Reseller', 'status' => 'active']);
        $this->addDashboardCustomer($zone, 'Own Connection', 0)->update(['last_seen_online' => now()]);
        $this->addDashboardCustomer($zone, 'Unrecorded Connection', 0);
        $this->addDashboardCustomer($otherZone, 'Other Connection', 0)->update(['last_seen_online' => now()]);

        $this->actingAs($zone->getOperatorUser())->get(route('filament.zone.pages.login-messages-page'))
            ->assertSuccessful()
            ->assertSeeText('Own Connection')
            ->assertDontSeeText('Unrecorded Connection')
            ->assertDontSeeText('Other Connection');
    }

    public function test_zone_mis_and_interface_reports_use_the_reseller_customer_scope(): void
    {
        $ownPop = Pop::create(['name' => 'Own Subscriber POP', 'code' => 'OWN', 'is_main' => false]);
        $otherPop = Pop::create(['name' => 'Other Subscriber POP', 'code' => 'OTHER', 'is_main' => false]);
        $zone = Zone::create([
            'name' => 'Local Reseller',
            'status' => 'active',
            'login_username' => 'local-reseller',
            'pop_id' => $ownPop->id,
            'menu_permissions' => ['dashboard'],
        ]);
        $otherZone = Zone::create(['name' => 'Other Reseller', 'status' => 'active', 'pop_id' => $otherPop->id]);
        $ownBox = DistributionBox::create(['name' => 'Local Access Box', 'zone_id' => $zone->id, 'pop_id' => $ownPop->id]);
        $otherBox = DistributionBox::create(['name' => 'Other Access Box', 'zone_id' => $otherZone->id, 'pop_id' => $otherPop->id]);
        $this->addDashboardCustomer($zone, 'Own Subscriber', 0)->update(['box_id' => $ownBox->id]);
        $this->addDashboardCustomer($otherZone, 'Other Subscriber', 0)->update(['box_id' => $otherBox->id]);

        $this->actingAs($zone->getOperatorUser())->get(route('filament.zone.pages.mis-report-page'))
            ->assertSuccessful()
            ->assertSeeText('Own Subscriber POP')
            ->assertDontSeeText('Other Subscriber POP');

        $this->get(route('filament.zone.pages.users-by-interface-page'))
            ->assertSuccessful()
            ->assertSeeText('Local Access Box')
            ->assertDontSeeText('Other Access Box');
    }

    private function addDashboardCustomer(Zone $zone, string $name, float $balance, bool $isCorporate = false): Subscriber
    {
        $customer = $this->subscriber->replicate(['customer_id', 'pppoe_username']);
        $customer->fill([
            'name' => $name,
            'pppoe_username' => str()->slug($name),
            'zone_id' => $zone->id,
            'pop_id' => $zone->pop_id,
            'balance' => $balance,
            'is_corporate' => $isCorporate,
        ])->save();

        return $customer;
    }
}
