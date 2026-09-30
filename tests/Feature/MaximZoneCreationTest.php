<?php

namespace Tests\Feature;

use App\Filament\Resources\ZoneResource\Pages\CreateZone;
use App\Models\Package;
use App\Models\Pop;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZonePackageRate;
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

        Livewire::test(CreateZone::class)
            ->assertSuccessful()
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
                'login_username' => 'apple@12',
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
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('zones', [
            'name' => 'Apple djdkld',
            'sdt_id' => '1873',
            'email' => 'atikfaisalemon@gmail.com',
            'phone' => '01712965007',
            'contact_name' => 'MD Atik Faisal Emon',
            'login_username' => 'apple@12',
            'district' => 'Joypurhat',
            'thana' => 'Akkelpur',
            'zip_code' => '5940',
            'notes' => 'Zone created via maXim UI replica',
        ]);

        $createdZone = Zone::where('login_username', 'apple@12')->first();
        $this->assertNotNull($createdZone);
        $this->assertEquals('Akkelpur', $createdZone->reseller_settings['address2'] ?? null);
        $this->assertTrue(Hash::check('Admin@Emon@2026#', $createdZone->password));

        // Auto-created User account
        $this->assertDatabaseHas('users', [
            'username' => 'apple@12',
            'email' => 'atikfaisalemon@gmail.com',
            'name' => 'MD Atik Faisal Emon',
        ]);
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
                'password' => 'SecretPass@2026',
                'phone' => '01711223344',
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
