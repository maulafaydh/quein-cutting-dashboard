<?php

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

    $this->service = app(DashboardService::class);
});

test('spv and operator are strictly scoped to their own factory', function () {
    $spvP1 = User::where('role', 'spv')->whereNotNull('factory_id')->first();
    $factoryP2 = Factory::where('id', '!=', $spvP1->factory_id)->first();

    expect($this->service->resolveFactoryId($spvP1, $factoryP2->id))->toBe($spvP1->factory_id)
        ->and($this->service->resolveFactoryIds($spvP1, [$factoryP2->id]))->toBe([$spvP1->factory_id]);

    $options = $this->service->getFilterOptions($spvP1);
    expect($options['factories'])->toHaveCount(1)
        ->and($options['factories']->first()->id)->toBe($spvP1->factory_id);

    $admin = User::where('role', 'admin')->first();
    expect($this->service->resolveFactoryId($admin, $factoryP2->id))->toBe($factoryP2->id);
    expect(count($this->service->getFilterOptions($admin)['factories']))->toBeGreaterThan(1);
});

test('v2 summary scores, spreading, cutwork, and panel inspection data compute cleanly', function () {
    $admin = User::where('role', 'admin')->first();

    $summary = $this->service->getV2SummaryScores($admin, []);
    expect($summary)->toHaveKeys(['overall_score', 'cutwork_score', 'panel_score', 'spreading_summary', 'prior_period']);

    $spreading = $this->service->getSpreadingV2Data($admin, []);
    expect($spreading)->toHaveKeys(['total_reports', 'total_cuts', 'total_layers', 'total_rolls', 'daily_activity', 'style_breakdown']);

    $cutwork = $this->service->getCutworkAnalysis($admin, []);
    expect($cutwork)->toHaveKeys(['total_points', 'ok_points', 'fail_points', 'deviation_histogram']);

    $impact = $this->service->getCutworkDeviationImpact($admin, [], 0);
    expect($impact)->toHaveKeys(['scale', 'total_hits', 'impact_styles', 'reports']);

    $panelV2 = $this->service->getPanelInspectionV2Data($admin, []);
    expect($panelV2)->toHaveKeys(['total_inspected', 'pass_qty', 'total_defects', 'pass_rate', 'fail_rate', 'defects', 'daily_dates', 'defect_daily_series']);

    if (! empty($panelV2['defects'])) {
        $firstCode = $panelV2['defects'][0]['code'];
        $drilldown = $this->service->getPanelDrilldown($admin, [], 'defect', $firstCode);
        expect($drilldown)->toHaveKeys(['type', 'key', 'items']);
    }
});
