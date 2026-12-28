<?php

use App\Livewire\Dashboard\DashboardV2;
use App\Models\Factory;
use App\Models\User;
use App\Services\DashboardService;
use Database\Seeders\AqlRuleSeeder;
use Database\Seeders\DashboardDummySeeder;
use Database\Seeders\DefectCodeSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\FactorySeeder;
use Database\Seeders\PanelMasterSeeder;
use Database\Seeders\UserSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([
        FactorySeeder::class,
        DefectCodeSeeder::class,
        AqlRuleSeeder::class,
        PanelMasterSeeder::class,
        UserSeeder::class,
        EmployeeSeeder::class,
        DashboardDummySeeder::class,
    ]);
});

test('guests are redirected from dashboard v2 to login', function () {
    $this->get('/dashboard-v2')->assertRedirect('/login');
});

test('dashboard v2 renders single page command center with all divisions and interactive controls', function () {
    $admin = User::where('role', 'admin')->first();

    $this->actingAs($admin)
        ->get('/dashboard-v2')
        ->assertOk()
        ->assertSeeLivewire(DashboardV2::class)
        ->assertSee('Cutting Inspection Dashboard')
        ->assertSee('overflow-x-clip', false)
        ->assertSee('availableStyles', false)
        ->assertSee('availableItems', false)
        ->assertSee('handleAutoScrollSpace', false)
        ->assertSee('press Space to pause auto-scroll')
        ->assertSee('id="section-panel-inspection"', false)
        ->assertSee('id="section-cutwork-spreading"', false)
        ->assertSee('Overall Score')
        ->assertSee('Total Spreading')
        ->assertSee('Cutting Accuracy')
        ->assertSee('100% Panel Inspection')
        ->assertSee('Pass')
        ->assertSee('Fail')
        ->assertSee('(measurement point)')
        ->assertSee('No Defect')
        ->assertSee('Defect')
        ->assertSee('(panel)')
        ->assertDontSee('Cutting &amp; Spreading', false)
        ->assertSee('defect-chart-reveal-rect', false)
        ->assertSee('dashboardKpiCounter', false)
        ->assertSee('motion-bar-grow-x', false)
        ->assertSee('motion-bar-grow-y', false)
        ->assertSee('motion-fade-in-350', false)
        ->assertSee('motion-progress-fill', false)
        ->assertSee('Previous period (30 days)')
        ->assertDontSee('vs target')
        ->assertDontSee('Skor Artwork')
        ->assertDontSee('Buka Dashboard V1')
        ->assertSee('window.toggleAppTheme', false)
        ->assertSee('Daily Spreading Trend')
        ->assertSee('Summary Spreading by Style')
        ->assertDontSee('Rekap Aktivitas per Meja')
        ->assertDontSee('Inspect Qty:')
        ->assertDontSee('Passing Rate:')
        ->assertDontSee('Defect Rate:')
        ->assertSee('Top 10 Defect')
        ->assertSee('Defect Detail')
        ->assertSee('Defect Monitoring')
        ->assertDontSee('All Scales')
        ->assertSee('Within Tolerance')
        ->assertSee('Out of Tolerance')
        ->assertDontSee('Reject Only (Fail)')
        ->assertDontSee('Riwayat / History Spreading');

    Livewire::actingAs($admin)
        ->test(DashboardV2::class)
        ->assertSee('Overall Score')
        ->assertSee('Daily Spreading Trend')
        ->assertSee('Summary Spreading by Style')
        ->assertSee('wire:target="setSpreadingChartMetric"', false)
        ->assertDontSee('Rekap Aktivitas per Meja')
        ->assertDontSee('Riwayat / History Spreading')
        ->call('setSpreadingChartMetric', 'cuts')
        ->assertSet('spreadingChartMetric', 'cuts')
        ->call('setSpreadingChartMetric', 'rolls')
        ->assertSet('spreadingChartMetric', 'rolls')
        ->assertSee('measurement points (&plusmn;1/16")', false)
        ->assertDontSee('All Scales')
        ->assertSee('Within Tolerance')
        ->assertSee('Out of Tolerance')
        ->call('selectCutworkScale', 0)
        ->assertSet('selectedCutworkScale', 0)
        ->assertSee('Deviation Impact Distribution 0')
        ->call('clearCutworkScale')
        ->assertSet('selectedCutworkScale', null)
        ->assertSee('Apply Filter')
        ->assertSee('Applying filters &amp; loading data...', false)
        ->assertSee('Resetting filters &amp; loading data...', false)
        ->assertSee('Loading report details...')
        ->assertSee('Closing details...')
        ->assertSee('Updating trend chart...')
        ->assertSee('Loading deviation impact...')
        ->assertSee('Closing deviation impact...')
        ->assertDontSee('Inspect Qty:')
        ->assertDontSee('Passing Rate:')
        ->assertDontSee('Defect Rate:')
        ->assertSee('Top 10 Defect')
        ->assertSee('Defect Detail')
        ->assertSee('Top Style (Most Contribute)')
        ->assertSee('Defect Monitoring')
        ->assertDontSee('Cutting Accuration');
});

test('dashboard v2 defers filter selections until applyFilters and clears all on resetFilters', function () {
    $admin = User::where('role', 'admin')->first();
    $factory = Factory::where('is_active', true)->orderBy('code')->first();

    $component = Livewire::actingAs($admin)
        ->test(DashboardV2::class)
        ->set('pendingFactoryIds', [$factory->id])
        ->assertSet('factoryIds', []);

    $component->call('applyFilters')
        ->assertSet('factoryIds', [$factory->id])
        ->assertSet('pendingFactoryIds', [$factory->id]);

    $component->call('resetFilters')
        ->assertSet('factoryIds', [])
        ->assertSet('pendingFactoryIds', [])
        ->assertSet('buyers', [])
        ->assertSet('pendingBuyers', []);
});

test('dashboard v2 enforces factory isolation for spv', function () {
    $spv = User::where('role', 'spv')->whereNotNull('factory_id')->first();
    $otherFactory = Factory::where('id', '!=', $spv->factory_id)->first();

    Livewire::actingAs($spv)
        ->test(DashboardV2::class, ['factoryIds' => [$otherFactory->id]])
        ->assertSet('factoryIds', [$spv->factory_id])
        ->assertSet('pendingFactoryIds', [$spv->factory_id]);
});

test('dashboard v2 assigns deterministic single-source colors for defects across all cards', function () {
    $service = app(DashboardService::class);

    expect($service::getDefectColor('L', 'Stain'))->toBe('#EF4444')
        ->and($service::getDefectColor('D', 'Hole'))->toBe('#F59E0B')
        ->and($service::getDefectColor('A', 'Crease mark'))->toBe('#3B82F6')
        ->and($service::getDefectChipTextColor('#F59E0B'))->toBe('#0F172A')
        ->and($service::getDefectChipTextColor('#EF4444'))->toBe('#FFFFFF')
        ->and($service::getDefectColor('Z9', 'Unknown Z9'))->toBe($service::getDefectColor('Z9', 'Unknown Z9'));

    $admin = User::where('role', 'admin')->first();
    $panelV2 = $service->getPanelInspectionV2Data($admin, []);

    foreach ($panelV2['defects'] as $def) {
        $expected = $service::getDefectColor((string) $def['code'], (string) $def['name']);
        expect($def['color'])->toBe($expected)
            ->and($panelV2['defect_daily_series'][$def['code']]['color'])->toBe($expected);
    }
});
