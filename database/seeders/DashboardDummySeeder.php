<?php

namespace Database\Seeders;

use App\Models\Cut;
use App\Models\CutSize;
use App\Models\CutworkRow;
use App\Models\DefectCode;
use App\Models\Factory;
use App\Models\PanelInspectionDefect;
use App\Models\PanelInspectionRow;
use App\Models\PanelMaster;
use App\Models\Report;
use App\Models\ReportActivity;
use App\Models\ReportArtworkPanel;
use App\Models\ReportStage;
use App\Models\RollDefect;
use App\Models\SpreadingLot;
use App\Models\SpreadingRoll;
use App\Models\User;
use App\Services\ReportNumberGenerator;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardDummySeeder extends Seeder
{
    /**
     * Run the database seeds for realistic dashboard evaluation.
     */
    public function run(): void
    {
        $factory1 = Factory::where('code', '1')->first();
        $factory2 = Factory::where('code', '2')->first();
        $factory3 = Factory::where('code', '3')->first();

        if (! $factory1 || ! $factory2) {
            return;
        }

        $factories = [$factory1, $factory2, $factory3 ?? $factory1];

        $users = [
            '1' => [
                'op' => User::where('role', 'operator')->where('factory_id', $factory1->id)->first(),
                'spv' => User::where('role', 'spv')->where('factory_id', $factory1->id)->first(),
            ],
            '2' => [
                'op' => User::where('role', 'operator')->where('factory_id', $factory2->id)->first(),
                'spv' => User::where('role', 'spv')->where('factory_id', $factory2->id)->first(),
            ],
            '3' => [
                'op' => User::where('role', 'operator')->where('factory_id', $factory3?->id)->first() ?? User::where('role', 'operator')->first(),
                'spv' => User::where('role', 'spv')->where('factory_id', $factory1->id)->first(),
            ],
        ];

        $defectCodes = DefectCode::all();
        $panelMasters = PanelMaster::where('is_active', true)->get();
        if ($panelMasters->isEmpty()) {
            return;
        }

        $artworkPanelCandidates = $panelMasters->whereIn('abbr', ['ARM', 'BK', 'JKT', 'KRO', 'UND'])->values();
        if ($artworkPanelCandidates->isEmpty()) {
            $artworkPanelCandidates = $panelMasters->take(5);
        }

        $cutworkPanelCandidates = $panelMasters->whereNotIn('id', $artworkPanelCandidates->pluck('id'))->take(8)->values();

        DB::disableQueryLog();

        if (app()->runningUnitTests()) {
            $this->seedTestDataset($factories, $users, $defectCodes, $artworkPanelCandidates, $cutworkPanelCandidates);

            return;
        }

        $this->seedLargeDataset($factories, $users, $defectCodes, $artworkPanelCandidates, $cutworkPanelCandidates, 500);
    }

    protected function seedTestDataset(
        array $factories,
        array $users,
        Collection $defectCodes,
        Collection $artworkPanelCandidates,
        Collection $cutworkPanelCandidates
    ): void {
        $buyersData = [
            [
                'buyer' => 'ADIDAS',
                'styles' => [
                    ['style' => 'S2608WR0204', 'items' => ['70038499', '70038500']],
                    ['style' => 'S2608WR0205', 'items' => ['70038601', '70038602']],
                ],
            ],
            [
                'buyer' => 'PUMA',
                'styles' => [
                    ['style' => 'PM-TRACK-01', 'items' => ['88019201', '88019202']],
                    ['style' => 'PM-TEE-02', 'items' => ['88019310', '88019311']],
                ],
            ],
            [
                'buyer' => 'UNIQLO',
                'styles' => [
                    ['style' => 'UQ-DRY-EX', 'items' => ['55012340', '55012341']],
                    ['style' => 'UQ-AIRISM', 'items' => ['55014560', '55014561']],
                ],
            ],
        ];

        $referenceNow = Carbon::parse('2026-11-24 10:00:00');
        $reportsPerWeek = [
            -7 => 4,
            -6 => 5,
            -5 => 5,
            -4 => 6,
            -3 => 6,
            -2 => 6,
            -1 => 6,
            0 => 5,
        ];

        $reportCounterYear = (int) $referenceNow->format('y');
        $numberGenerator = app(ReportNumberGenerator::class);

        foreach ($reportsPerWeek as $weekOffset => $count) {
            $baseWeekDate = $referenceNow->copy()->addWeeks($weekOffset)->startOfWeek();

            for ($i = 0; $i < $count; $i++) {
                $targetFactory = $factories[($weekOffset + $i + 30) % count($factories)];
                $buyerChoice = $buyersData[($i + abs($weekOffset)) % count($buyersData)];
                $buyer = $buyerChoice['buyer'];
                $styleChoice = $buyerChoice['styles'][$i % count($buyerChoice['styles'])];
                $spreadingDate = $baseWeekDate->copy()->addDays(min(5, $i));

                $workflowType = 'approved';
                if ($weekOffset === 0) {
                    if ($i === 2) {
                        $workflowType = 'stage3_submitted';
                    } elseif ($i === 3) {
                        $workflowType = 'stage2_submitted';
                    } elseif ($i === 4) {
                        $workflowType = 'stage1_returned';
                    }
                }

                $this->createDummyReport(
                    seqIndex: ($weekOffset * 100) + $i,
                    i: $i,
                    targetFactory: $targetFactory,
                    users: $users,
                    buyer: $buyer,
                    style: $styleChoice['style'],
                    item: $styleChoice['items'][$i % count($styleChoice['items'])],
                    spreadingDate: $spreadingDate,
                    workflowType: $workflowType,
                    defectCodes: $defectCodes,
                    artworkPanelCandidates: $artworkPanelCandidates,
                    cutworkPanelCandidates: $cutworkPanelCandidates,
                    numberGenerator: $numberGenerator,
                    reportCounterYear: $reportCounterYear,
                );
            }
        }
    }

    protected function seedLargeDataset(
        array $factories,
        array $users,
        Collection $defectCodes,
        Collection $artworkPanelCandidates,
        Collection $cutworkPanelCandidates,
        int $totalReports
    ): void {
        $buyersData = [
            [
                'buyer' => 'ADIDAS',
                'styles' => [
                    ['style' => 'S2608WR0204', 'items' => ['70038499', '70038500']],
                    ['style' => 'S2608WR0205', 'items' => ['70038601', '70038602']],
                    ['style' => 'AD-TRACK-09', 'items' => ['70039110', '70039111']],
                ],
            ],
            [
                'buyer' => 'UNIQLO',
                'styles' => [
                    ['style' => 'UQ-DRY-EX', 'items' => ['55012340', '55012341']],
                    ['style' => 'UQ-AIRISM', 'items' => ['55014560', '55014561']],
                    ['style' => 'UQ-ULTRA-LT', 'items' => ['55019901', '55019902']],
                ],
            ],
            [
                'buyer' => 'LACOSTE',
                'styles' => [
                    ['style' => 'LC-POLO-12', 'items' => ['33018401', '33018402']],
                    ['style' => 'LC-FLEECE-03', 'items' => ['33018510', '33018511']],
                ],
            ],
            [
                'buyer' => 'THE NORTH FACE',
                'styles' => [
                    ['style' => 'TNF-NUPTSE', 'items' => ['91024401', '91024402']],
                    ['style' => 'TNF-APEX-04', 'items' => ['91024520', '91024521']],
                ],
            ],
            [
                'buyer' => 'COLUMBIA',
                'styles' => [
                    ['style' => 'CL-OMNI-07', 'items' => ['44011201', '44011202']],
                    ['style' => 'CL-SHELL-02', 'items' => ['44011305', '44011306']],
                ],
            ],
            [
                'buyer' => 'LULULEMON',
                'styles' => [
                    ['style' => 'LL-DEFINE-01', 'items' => ['66010101', '66010102']],
                    ['style' => 'LL-ALIGN-05', 'items' => ['66010210', '66010211']],
                ],
            ],
            [
                'buyer' => 'UNDER ARMOR',
                'styles' => [
                    ['style' => 'UA-TECH-11', 'items' => ['22014101', '22014102']],
                    ['style' => 'UA-HOVR-08', 'items' => ['22014205', '22014206']],
                ],
            ],
            [
                'buyer' => 'NEW BALANCE',
                'styles' => [
                    ['style' => 'NB-ESS-06', 'items' => ['11017801', '11017802']],
                    ['style' => 'NB-CORE-14', 'items' => ['11017905', '11017906']],
                ],
            ],
            [
                'buyer' => 'OAKLEY',
                'styles' => [
                    ['style' => 'OK-PRO-03', 'items' => ['88015101', '88015102']],
                    ['style' => 'OK-HYD-09', 'items' => ['88015205', '88015206']],
                ],
            ],
            [
                'buyer' => 'ADIDAS MAKE TO FORECAST',
                'styles' => [
                    ['style' => 'AMF-WOVEN-01', 'items' => ['77019101', '77019102']],
                    ['style' => 'AMF-KNIT-02', 'items' => ['77019205', '77019206']],
                ],
            ],
        ];

        $now = Carbon::now('Asia/Jakarta');
        $reportCounterYear = (int) $now->format('y');
        $numberGenerator = app(ReportNumberGenerator::class);

        DB::transaction(function () use (
            $totalReports,
            $factories,
            $users,
            $buyersData,
            $defectCodes,
            $artworkPanelCandidates,
            $cutworkPanelCandidates,
            $now,
            $reportCounterYear,
            $numberGenerator
        ) {
            for ($n = 0; $n < $totalReports; $n++) {
                $targetFactory = $factories[$n % count($factories)];
                $buyerChoice = $buyersData[$n % count($buyersData)];
                $buyer = $buyerChoice['buyer'];
                $styleChoice = $buyerChoice['styles'][(int) ($n / count($buyersData)) % count($buyerChoice['styles'])];
                $item = $styleChoice['items'][$n % count($styleChoice['items'])];

                // Spread reports across the last 60 days ending today (with ~70% inside last 30 days)
                $daysAgo = $n < (int) ($totalReports * 0.70)
                    ? ($n % 29) + 1
                    : 30 + ($n % 30);
                $spreadingDate = $now->copy()->subDays($daysAgo)->startOfDay();

                $workflowType = 'approved';
                if ($n >= $totalReports - 40) {
                    if ($n % 15 === 0) {
                        $workflowType = 'stage3_submitted';
                    } elseif ($n % 17 === 0) {
                        $workflowType = 'stage2_submitted';
                    } elseif ($n % 23 === 0) {
                        $workflowType = 'stage1_returned';
                    }
                }

                $this->createDummyReport(
                    seqIndex: $n,
                    i: $n,
                    targetFactory: $targetFactory,
                    users: $users,
                    buyer: $buyer,
                    style: $styleChoice['style'],
                    item: $item,
                    spreadingDate: $spreadingDate,
                    workflowType: $workflowType,
                    defectCodes: $defectCodes,
                    artworkPanelCandidates: $artworkPanelCandidates,
                    cutworkPanelCandidates: $cutworkPanelCandidates,
                    numberGenerator: $numberGenerator,
                    reportCounterYear: $reportCounterYear,
                );
            }
        });
    }

    protected function createDummyReport(
        int $seqIndex,
        int $i,
        Factory $targetFactory,
        array $users,
        string $buyer,
        string $style,
        string $item,
        Carbon $spreadingDate,
        string $workflowType,
        Collection $defectCodes,
        Collection $artworkPanelCandidates,
        Collection $cutworkPanelCandidates,
        ReportNumberGenerator $numberGenerator,
        int $reportCounterYear
    ): void {
        $colors = ['WHITE', 'BLACK', 'NAVY', 'GREY', 'RED', 'ROYAL BLUE'];
        $pnos = ['SHELL A', 'SHELL B', 'LINING'];
        $groupings = ['A', 'B'];

        $fKey = $targetFactory->code;
        $operator = $users[$fKey]['op'] ?? User::where('role', 'operator')->first();
        $spv = $users[$fKey]['spv'] ?? User::where('role', 'spv')->first();

        $cutworkDate = $spreadingDate->copy();
        $panelDate = $spreadingDate->copy()->addDay();
        $reportNo = $numberGenerator->generate($targetFactory, $reportCounterYear);

        $report = Report::create([
            'report_no' => $reportNo,
            'factory_id' => $targetFactory->id,
            'kp' => strtoupper(substr(preg_replace('/[^A-Z0-9]/i', '', $buyer), 0, 2)).(40000000 + abs($seqIndex)),
            'buyer' => $buyer,
            'style' => $style,
            'item' => $item,
            'color' => $colors[abs($seqIndex) % count($colors)],
            'pno' => $pnos[$i % count($pnos)],
            'grouping' => $groupings[$i % count($groupings)],
            'pro' => (string) (4200 + ($i * 3)),
            'spreading_date' => $spreadingDate->toDateString(),
            'cutwork_date' => $cutworkDate->toDateString(),
            'panel_date' => $panelDate->toDateString(),
            'created_by' => $operator->id,
            'spreading_inspector_nik' => $operator->nik,
            'spreading_inspector_name' => $operator->name,
            'current_stage' => match ($workflowType) {
                'stage1_returned' => 1,
                'stage2_submitted' => 2,
                'stage3_submitted' => 3,
                default => 4,
            },
            'revision' => $workflowType === 'stage1_returned' ? 2 : 1,
            'created_at' => $spreadingDate->copy()->setTime(8, 0),
            'updated_at' => $panelDate->copy()->setTime(16, 0),
        ]);

                // Create Artwork Panel for this report (1 or 2 panels)
                $chosenArtwork = $artworkPanelCandidates[$i % $artworkPanelCandidates->count()];
                ReportArtworkPanel::create([
                    'report_id' => $report->id,
                    'panel_master_id' => $chosenArtwork->id,
                    'panel_name' => $chosenArtwork->name.' ('.$chosenArtwork->abbr.')',
                ]);

                // Stage 1: Spreading
                $s1Status = ($workflowType === 'stage1_returned') ? 'returned' : 'approved';
                $s1SubmitAt = $spreadingDate->copy()->setTime(11, 30);
                $s1ApproveAt = $spreadingDate->copy()->setTime(13, 15);

                ReportStage::create([
                    'report_id' => $report->id,
                    'stage' => 1,
                    'status' => $s1Status,
                    'work_date' => $spreadingDate->toDateString(),
                    'operator_nik' => $operator->nik,
                    'operator_name' => $operator->name,
                    'inspector_user_id' => $operator->id,
                    'inspector_nik' => $operator->nik,
                    'inspector_name' => $operator->name,
                    'revision' => $workflowType === 'stage1_returned' ? 2 : 1,
                    'submitted_by' => $operator->id,
                    'submitted_at' => $s1SubmitAt,
                    'approved_by' => $s1Status === 'approved' ? $spv->id : null,
                    'approved_at' => $s1Status === 'approved' ? $s1ApproveAt : null,
                    'return_note' => $workflowType === 'stage1_returned' ? 'Periksa kembali toleransi lebar kain roll 2' : null,
                ]);

                ReportActivity::create([
                    'report_id' => $report->id,
                    'stage' => 1,
                    'user_id' => $operator->id,
                    'action' => 'Submit Spreading',
                    'created_at' => $s1SubmitAt,
                ]);

                if ($s1Status === 'approved') {
                    ReportActivity::create([
                        'report_id' => $report->id,
                        'stage' => 1,
                        'user_id' => $spv->id,
                        'action' => 'Setujui Spreading',
                        'note' => "Disetujui oleh {$spv->name}",
                        'created_at' => $s1ApproveAt,
                    ]);
                } else {
                    ReportActivity::create([
                        'report_id' => $report->id,
                        'stage' => 1,
                        'user_id' => $spv->id,
                        'action' => 'Kembalikan Spreading',
                        'note' => 'Periksa kembali toleransi lebar kain roll 2',
                        'created_at' => $spreadingDate->copy()->setTime(13, 0),
                    ]);
                }

                // Stage 2: Cutwork
                $s2Status = match ($workflowType) {
                    'stage1_returned' => 'none',
                    'stage2_submitted' => 'submitted',
                    default => 'approved',
                };

                $s2SubmitAt = $cutworkDate->copy()->setTime(14, 0);
                $s2ApproveAt = $cutworkDate->copy()->setTime(15, 30);

                ReportStage::create([
                    'report_id' => $report->id,
                    'stage' => 2,
                    'status' => $s2Status,
                    'work_date' => $s2Status !== 'none' ? $cutworkDate->toDateString() : null,
                    'operator_nik' => $operator->nik,
                    'operator_name' => $operator->name,
                    'inspector_user_id' => $operator->id,
                    'inspector_nik' => $operator->nik,
                    'inspector_name' => $operator->name,
                    'revision' => 1,
                    'submitted_by' => $s2Status !== 'none' ? $operator->id : null,
                    'submitted_at' => $s2Status !== 'none' ? $s2SubmitAt : null,
                    'approved_by' => $s2Status === 'approved' ? $spv->id : null,
                    'approved_at' => $s2Status === 'approved' ? $s2ApproveAt : null,
                ]);

                if ($s2Status !== 'none') {
                    ReportActivity::create([
                        'report_id' => $report->id,
                        'stage' => 2,
                        'user_id' => $operator->id,
                        'action' => 'Submit Cutwork',
                        'created_at' => $s2SubmitAt,
                    ]);
                }
                if ($s2Status === 'approved') {
                    ReportActivity::create([
                        'report_id' => $report->id,
                        'stage' => 2,
                        'user_id' => $spv->id,
                        'action' => 'Setujui Cutwork',
                        'note' => "Disetujui oleh {$spv->name}",
                        'created_at' => $s2ApproveAt,
                    ]);
                }

                // Stage 3: 100% Panel
                $s3Status = match ($workflowType) {
                    'stage1_returned', 'stage2_submitted' => 'none',
                    'stage3_submitted' => 'submitted',
                    default => 'approved',
                };

                $s3SubmitAt = $panelDate->copy()->setTime(15, 0);
                $s3ApproveAt = $panelDate->copy()->setTime(16, 45);

                ReportStage::create([
                    'report_id' => $report->id,
                    'stage' => 3,
                    'status' => $s3Status,
                    'work_date' => $s3Status !== 'none' ? $panelDate->toDateString() : null,
                    'operator_nik' => $operator->nik,
                    'operator_name' => $operator->name,
                    'inspector_user_id' => $operator->id,
                    'inspector_nik' => $operator->nik,
                    'inspector_name' => $operator->name,
                    'revision' => 1,
                    'submitted_by' => $s3Status !== 'none' ? $operator->id : null,
                    'submitted_at' => $s3Status !== 'none' ? $s3SubmitAt : null,
                    'approved_by' => $s3Status === 'approved' ? $spv->id : null,
                    'approved_at' => $s3Status === 'approved' ? $s3ApproveAt : null,
                ]);

                if ($s3Status !== 'none') {
                    ReportActivity::create([
                        'report_id' => $report->id,
                        'stage' => 3,
                        'user_id' => $operator->id,
                        'action' => 'Submit 100% Panel',
                        'created_at' => $s3SubmitAt,
                    ]);
                }
                if ($s3Status === 'approved') {
                    ReportActivity::create([
                        'report_id' => $report->id,
                        'stage' => 3,
                        'user_id' => $spv->id,
                        'action' => 'Setujui 100% Panel',
                        'note' => "Disetujui oleh {$spv->name}",
                        'created_at' => $s3ApproveAt,
                    ]);
                }

                // Create Cuts
                $layers = [28, 50, 75, 100, 120];
                $cutQtyLayer = $layers[abs($seqIndex) % count($layers)];
                $tableNo = 'Table '.(($i % 4) + 1);

                $cut = Cut::create([
                    'report_id' => $report->id,
                    'cut_no' => 1,
                    'qty_layer' => $cutQtyLayer,
                    'inspect_qty' => $cutQtyLayer <= 50 ? 8 : ($cutQtyLayer <= 90 ? 13 : 20),
                    'inspect_qty_manual' => false,
                    'table_no' => $tableNo,
                    'width' => 58.00,
                    'length' => 6.50,
                    'surface_pass' => ($i % 12 !== 0), // 92% pass, 8% fail
                    'marker_ok' => ($i % 15 !== 0), // 93% pass, 7% fail
                ]);

                // Cut Sizes
                CutSize::create(['cut_id' => $cut->id, 'size' => 'S', 'ratio' => 1, 'qty_komponen' => 2]);
                CutSize::create(['cut_id' => $cut->id, 'size' => 'M', 'ratio' => 2, 'qty_komponen' => 2]);
                CutSize::create(['cut_id' => $cut->id, 'size' => 'L', 'ratio' => 1, 'qty_komponen' => 2]);

                // Spreading Lot & Rolls
                $moisturePass = ($i % 14 !== 0); // ~7% fail
                $lot = SpreadingLot::create([
                    'cut_id' => $cut->id,
                    'lot_no' => 'LOT-'.(202600 + ($i * 7)),
                    'moisture_result' => $moisturePass ? 'Pass' : 'Fail',
                ]);

                $rollCount = ($i % 3) + 2;
                for ($r = 1; $r <= $rollCount; $r++) {
                    $isRollReject = ($r === $rollCount && $i % 5 === 0); // some rejected rolls
                    $roll = SpreadingRoll::create([
                        'lot_id' => $lot->id,
                        'roll_no' => (string) $r,
                        'relax_started_at' => '07:30',
                        'result' => $isRollReject ? 'Reject' : 'Pass',
                        'note' => $isRollReject ? 'Bahan berkerut / crease mark' : null,
                    ]);

                    if ($isRollReject) {
                        $defCode = $defectCodes[($i + $r) % $defectCodes->count()];
                        RollDefect::create([
                            'roll_id' => $roll->id,
                            'defect_code_id' => $defCode->id,
                        ]);
                    }
                }

                // Cutwork Rows (3 to 4 rows per cut)
                if ($s2Status !== 'none') {
                    $sizes = ['S/1', 'M/1', 'M/2', 'L/1'];
                    foreach ($sizes as $idx => $sizeLabel) {
                        $pPanel = $cutworkPanelCandidates[$idx % $cutworkPanelCandidates->count()];
                        // ~88% rows pass (|pt| <= 2), ~12% fail (|pt| > 2)
                        $isRowFail = ($i % 6 === 0 && $idx === 1);

                        if ($isRowFail) {
                            $points = [
                                'top_x' => 0,
                                'top_y' => 3, // out of tolerance (+1/8)
                                'center_x' => 1,
                                'center_y' => 0,
                                'bottom_x' => -4, // out of tolerance (-1/4)
                                'bottom_y' => 1,
                                'result' => 'fail',
                            ];
                        } else {
                            $pts = [-1, 0, 1, 2, -2];
                            $points = [
                                'top_x' => $pts[($i + $idx) % 5],
                                'top_y' => $pts[($i + $idx + 1) % 5],
                                'center_x' => $pts[($i + $idx + 2) % 5],
                                'center_y' => 0,
                                'bottom_x' => $pts[($i + $idx + 3) % 5],
                                'bottom_y' => $pts[($i + $idx + 4) % 5],
                                'result' => 'ok',
                            ];
                        }

                        CutworkRow::create(array_merge([
                            'cut_id' => $cut->id,
                            'size_label' => $sizeLabel,
                            'panel_master_id' => $pPanel->id,
                            'panel_name' => $pPanel->name.' ('.$pPanel->abbr.')',
                            'remark' => $isRowFail ? 'Cenderung melebar di bagian atas' : null,
                        ], $points));
                    }
                }

                // 100% Panel Rows & Defects (for Artwork Panel)
                if ($s3Status !== 'none') {
                    $panelSizes = ['S/1', 'M/1', 'M/2', 'L/1'];
                    foreach ($panelSizes as $pIdx => $sizeLabel) {
                        $pRow = PanelInspectionRow::create([
                            'cut_id' => $cut->id,
                            'size_label' => $sizeLabel,
                            'panel_master_id' => $chosenArtwork->id,
                            'panel_name' => $chosenArtwork->name.' ('.$chosenArtwork->abbr.')',
                            'qty_inspect' => $cutQtyLayer,
                            'qty_inspect_manual' => false,
                        ]);

                        // Inject defects into some rows (~15-20% of inspection rows have defects)
                        if (($i + $pIdx) % 3 === 0) {
                            // Defect count per row (1 to 3 defects)
                            $defectNum = (($i + $pIdx) % 2) + 1;
                            for ($d = 0; $d < $defectNum; $d++) {
                                // 65% of defects occur on bottom 5 layers (1, 2, 3, 4, 5) to showcase layer analysis!
                                $fabricNo = ($d % 2 === 0 || $i % 2 === 0)
                                    ? (string) (($d % 5) + 1)
                                    : (string) min($cutQtyLayer, 10 + ($d * 5));

                                // Pick realistic Pareto defects across 9 defect types so Top 5 + Detail auto-scroll are populated
                                $paretoCodes = ['A', 'B', 'C', 'D', 'E', 'O', 'L', 'F', 'G'];
                                $chosenCodeStr = $paretoCodes[($i + $d) % count($paretoCodes)];
                                $chosenDefCode = $defectCodes->firstWhere('code', $chosenCodeStr) ?? $defectCodes->first();

                                PanelInspectionDefect::create([
                                    'panel_inspection_row_id' => $pRow->id,
                                    'defect_code_id' => $chosenDefCode->id,
                                    'fabric_no' => $fabricNo,
                                ]);
                            }
                        }
                    }
                }
    }
}
