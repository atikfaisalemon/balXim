<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarNavigationOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_groups_are_in_exact_maxim_order(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $panel = Filament::getPanel('admin');
        $navigation = $panel->getNavigation();

        $groupLabels = array_map(
            fn ($group) => $group->getLabel(),
            $navigation
        );

        $expectedOrder = [
            'DASHBOARD',
            'SDT / ZONE',
            'HOME / SOHO',
            'CORPORATE',
            'HOTSPOT',
            'TICKETS',
            'SMS',
            'ACCOUNTS',
            'USERS',
            'REPORTS',
            'VENDOR',
            'FTTH',
            'SETTINGS',
        ];

        $this->assertEquals($expectedOrder, array_values($groupLabels));
    }

    public function test_dashboard_page_is_grouped_under_dashboard(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $panel = Filament::getPanel('admin');
        $navigation = $panel->getNavigation();

        $dashboardGroup = collect($navigation)->first(fn ($group) => $group->getLabel() === 'DASHBOARD');
        $this->assertNotNull($dashboardGroup);

        $itemLabels = collect($dashboardGroup->getItems())
            ->map(fn ($item) => $item->getLabel())
            ->values()
            ->all();

        $this->assertContains('Dashboard', $itemLabels);
        $this->assertEquals('Dashboard', $itemLabels[0]);
    }
}
