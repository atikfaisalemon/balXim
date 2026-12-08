<?php

namespace Tests\Feature;

use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Filament\Resources\ZoneResource\Pages\CreateZone;
use App\Models\CashBankAccount;
use App\Models\Package;
use App\Models\Pop;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZonePackageRate;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MaximZoneCreationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected Pop $pop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pop = Pop::create([
            'name' => 'HQ Main POP',
            'code' => 'HQ-01',
            'is_main' => true,
        ]);

        $this->adminUser = User::factory()->create([
            'pop_id' => $this->pop->id,
            'role' => 'Super Admin',
        ]);
    }

    public function test_create_zone_page_renders_with_maxim_ui_elements(): void
    {
        $this->actingAs($this->adminUser);

        $this->get(route('filament.admin.resources.zones.index'))
            ->assertSee('List ZONE')
            ->assertSee(route('filament.admin.resources.zones.create'))
            ->assertDontSee('Create SDT/Zone');

        $this->get(route('filament.admin.resources.zones.create'))
            ->assertSee('Create SDT/Zone')
            ->assertSee(route('filament.admin.resources.zones.index'));

        Livewire::test(CreateZone::class)
            ->assertSuccessful()
            ->assertFormSet(['address' => null, 'district' => 'Joypurhat', 'thana' => null])
            ->assertSee('Create SDT/Zone')
            ->assertSee('SDT ID:')
            ->assertSee('* ZONE Name:')
            ->assertSee('Email:')
            ->assertSee('* Mobile 1:')
            ->assertSee('Mobile 2:')
            ->assertSee('Contact Name')
            ->assertSee('Contact Number:')
            ->assertSee('* Login Id:')
            ->assertSee('* Password::')
            ->assertSee('* Retype Password::')
            ->assertSee('* Address:')
            ->assertSee('Address2:')
            ->assertSee('* District')
            ->assertSee('* Thana')
            ->assertSee('Zip/Post Code')
            ->assertSee('Hints/Remarks:')
            ->assertSee('Copy From:')
            ->assertSee('Next');
    }

    public function test_next_sdt_id_is_auto_generated(): void
    {
        Zone::create([
            'name' => 'Existing Zone',
            'sdt_id' => '1872',
            'pop_id' => $this->pop->id,
        ]);

        $nextId = CreateZone::getNextSdtId();
        $this->assertEquals('1873', $nextId);
    }

    public function test_creates_zone_with_full_maxim_fields(): void
    {
        $this->actingAs($this->adminUser);

        Livewire::test(CreateZone::class)
            ->fillForm([
                'name' => 'Apple djdkld',
                'sdt_id' => '1873',
                'email' => 'atikfaisalemon@gmail.com',
                'phone' => '01712965007',
                'mobile_2' => '01888231878',
                'contact_name' => 'MD Atik Faisal Emon',
                'contact_number' => '01712965007',
                'login_username' => 'zone-operator@example.test',
                'password' => 'Admin@Emon@2026#',
                'password_confirmation' => 'Admin@Emon@2026#',
                'address' => 'Gopinathpur, Akkelpur, Joypurhat, Bangladesh',
                'address2' => 'Akkelpur',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
                'zip_code' => '5940',
                'notes' => 'Zone created via maXim UI replica',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.resources.zones.index'));

        $this->assertDatabaseHas('zones', [
            'name' => 'Apple djdkld',
            'sdt_id' => '1873',
            'email' => 'atikfaisalemon@gmail.com',
            'phone' => '01712965007',
            'contact_name' => 'MD Atik Faisal Emon',
            'login_username' => 'zone-operator@example.test',
            'district' => 'Joypurhat',
            'thana' => 'Akkelpur',
            'zip_code' => '5940',
            'notes' => 'Zone created via maXim UI replica',
        ]);

        $createdZone = Zone::where('login_username', 'zone-operator@example.test')->first();
        $this->assertNotNull($createdZone);
        $this->assertEquals('Akkelpur', $createdZone->reseller_settings['address2'] ?? null);
        $this->assertTrue(Hash::check('Admin@Emon@2026#', $createdZone->password));

        // Auto-created User account
        $this->assertDatabaseHas('users', [
            'username' => 'zone-operator@example.test',
            'email' => 'atikfaisalemon@gmail.com',
            'name' => 'MD Atik Faisal Emon',
        ]);

        $operator = User::where('username', 'zone-operator@example.test')->sole();
        $this->assertSame('Operations', $operator->role);
        $this->assertSame($createdZone->pop_id, $operator->pop_id);
        $drawer = CashBankAccount::where('pop_id', $createdZone->pop_id)->where('type', 'cash')->sole();
        $this->assertSame($createdZone->pop->name, $drawer->name);
        $this->assertSame($operator->id, $drawer->user_id);
        $this->assertFalse($operator->delete());
        $this->assertModelExists($operator);

        $this->actingAs($operator);
        $this->get(route('filament.zone.resources.cash-bank-accounts.index'))->assertSee($drawer->name);
        $this->get(route('filament.zone.resources.users.create'))->assertSee('Select User Role');
        $this->get(route('filament.zone.pages.cash-flow-page'))->assertForbidden();
        $this->get(route('filament.zone.pages.unauthorized-customers-page'))->assertForbidden();
        $this->get(route('filament.zone.resources.sales-queries.index'))->assertForbidden();

        Filament::setCurrentPanel(Filament::getPanel('zone'));

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'New reseller staff',
                'email' => 'new-reseller-staff@example.test',
                'username' => 'new-reseller-staff',
                'mobile' => '01700000000',
                'role' => 'SUPPORT',
                'password' => 'test-password',
                'password_confirmation' => 'test-password',
                'address' => 'Akkelpur',
                'district' => 'Joypurhat',
                'thana' => 'Akkelpur',
                'menu_permissions' => ['tickets'],
                'action_permissions' => ['create_ticket'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $staff = User::where('username', 'new-reseller-staff')->sole();
        $this->assertTrue($staff->hasActionPermission('create_ticket'));
        $this->assertFalse($staff->hasMenuPermission('cash_bank_list'));
        $this->assertFalse($staff->hasActionPermission('user_create_staff'));

        Livewire::test(ListUsers::class)
            ->callTableAction('changeRole', $staff, data: ['role' => 'BANK'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('BANK', $staff->refresh()->role);
    }

    public function test_copy_from_copies_package_rates_and_settings(): void
    {
        $pkg = Package::create([
            'name' => '15 Mbps Unlimited',
            'price' => 800,
            'download_speed' => '15M',
            'upload_speed' => '15M',
            'mikrotik_profile' => '15M_Prof',
            'validity_days' => 30,
        ]);

        $sourceZone = Zone::create([
            'name' => 'MORTUZAPUR',
            'sdt_id' => '104883',
            'pop_id' => $this->pop->id,
            'reseller_settings' => [
                'whatsapp_policy' => 'ALWAYS',
                'bkash_type' => 'Merchant',
            ],
            'menu_permissions' => ['list_customers', 'view_reports'],
        ]);

        ZonePackageRate::create([
            'zone_id' => $sourceZone->id,
            'package_id' => $pkg->id,
            'custom_price' => 700.00,
            'is_enabled' => true,
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(CreateZone::class)
            ->fillForm([
                'name' => 'ALADIPUR_SUB_ZONE',
                'sdt_id' => '1874',
                'login_username' => 'aladipur@zone',
                'password' => 'fixture-zone-password-2026',
                'password_confirmation' => 'fixture-zone-password-2026',
                'phone' => '01711223344',
                'address' => 'Akkelpur, Joypurhat',
                'thana' => 'Akkelpur',
                'copy_from' => $sourceZone->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $newZone = Zone::where('login_username', 'aladipur@zone')->first();
        $this->assertNotNull($newZone);

        // Assert reseller_settings and menu_permissions copied
        $this->assertEquals('ALWAYS', $newZone->reseller_settings['whatsapp_policy'] ?? null);
        $this->assertEquals('Merchant', $newZone->reseller_settings['bkash_type'] ?? null);
        $this->assertEquals(['list_customers', 'view_reports'], $newZone->menu_permissions);

        // Assert package rates copied
        $this->assertDatabaseHas('zone_package_rates', [
            'zone_id' => $newZone->id,
            'package_id' => $pkg->id,
            'custom_price' => 700.00,
            'is_enabled' => 1,
        ]);
    }
}
