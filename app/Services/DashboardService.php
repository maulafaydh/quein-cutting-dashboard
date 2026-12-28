<?php

namespace App\Services;

use App\Models\Cut;
use App\Models\CutworkRow;
use App\Models\Factory;
use App\Models\PanelInspectionDefect;
use App\Models\PanelInspectionRow;
use App\Models\Report;
use App\Models\ReportActivity;
use App\Models\ReportStage;
use App\Models\SpreadingLot;
use App\Models\SpreadingRoll;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Single source of truth for defect colors keyed by defect code or normalized name.
     *
     * @var array<string, string>
     */
    public const DEFECT_COLOR_MAP = [
        'L' => '#EF4444',
        'STAIN' => '#EF4444',
        'D' => '#F59E0B',
        'HOLE' => '#F59E0B',
        'A' => '#3B82F6',
        'CREASE MARK' => '#3B82F6',
        'F' => '#8B5CF6',
        'PILLING BAR' => '#8B5CF6',
        'E' => '#06B6D4',
        'SLUB' => '#06B6D4',
        'B' => '#10B981',
        'SNAGING' => '#10B981',
        'SNAGGING' => '#10B981',
        'O' => '#F97316',
        'CUTTING ACCURACY' => '#F97316',
        'CUTTING ACCURATION' => '#F97316',
        'C' => '#EC4899',
        'DIRTY' => '#EC4899',
        'G' => '#64748B',
        'VERTICAL LINE' => '#64748B',
    ];

    /**
     * Deterministic fallback palette for defect codes outside DEFECT_COLOR_MAP.
     *
     * @var array<int, string>
     */
    public const DEFECT_FALLBACK_COLORS = [
        '#84CC16',
        '#6366F1',
        '#14B8A6',
        '#D946EF',
        '#E11D48',
        '#0EA5E9',
        '#CA8A04',
        '#7C3AED',
    ];

    /**
     * Resolve deterministic hex color for a defect code or name.
     */
    public static function getDefectColor(string $code, string $name = ''): string
    {
        $normalizedCode = strtoupper(trim($code));
        if ($normalizedCode !== '' && isset(self::DEFECT_COLOR_MAP[$normalizedCode])) {
            return self::DEFECT_COLOR_MAP[$normalizedCode];
        }

        $normalizedName = strtoupper(trim($name));
        if ($normalizedName !== '' && isset(self::DEFECT_COLOR_MAP[$normalizedName])) {
            return self::DEFECT_COLOR_MAP[$normalizedName];
        }

        $hashSeed = $normalizedCode !== '' ? $normalizedCode : ($normalizedName !== '' ? $normalizedName : 'UNKNOWN');
        $hashIndex = abs((int) crc32($hashSeed)) % count(self::DEFECT_FALLBACK_COLORS);

        return self::DEFECT_FALLBACK_COLORS[$hashIndex];
    }

    /**
     * Choose high-contrast dark or white foreground text for a defect swatch background.
     */
    public static function getDefectChipTextColor(string $hexColor): string
    {
        $hex = ltrim(trim($hexColor), '#');
        if (strlen($hex) !== 6) {
            return '#FFFFFF';
        }

        $channels = [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];

        $linear = array_map(
            static fn (float $c): float => $c <= 0.03928 ? ($c / 12.92) : (($c + 0.055) / 1.055) ** 2.4,
            $channels
        );

        $luminance = (0.2126 * $linear[0]) + (0.7152 * $linear[1]) + (0.0722 * $linear[2]);

        return $luminance > 0.30 ? '#0F172A' : '#FFFFFF';
    }

    /**
     * Resolve factory id based on user role and input filter.
     * SPV and Operators are strictly locked to their assigned factory (BR Golden Rule 1).
     */
    public function resolveFactoryId(User $user, ?int $requestedFactoryId = null): ?int
    {
        if ($user->isAdmin()) {
            return $requestedFactoryId ?: null;
        }

        return $user->factory_id;
    }

    /**
     * Resolve one or more factory IDs based on user role and input filter.
     * SPV and Operators are strictly locked to their assigned factory (BR Golden Rule 1).
     *
     * @return array<int, int>
     */
    public function resolveFactoryIds(User $user, int|array|null $requestedFactoryIds = null): array
    {
        if (! $user->isAdmin()) {
            return $user->factory_id ? [(int) $user->factory_id] : [];
        }

        if ($requestedFactoryIds === null || $requestedFactoryIds === '') {
            return [];
        }

        $items = is_array($requestedFactoryIds) ? $requestedFactoryIds : [$requestedFactoryIds];

        return array_values(array_unique(array_filter(array_map('intval', $items), fn (int $id) => $id > 0)));
    }

    /**
     * Normalize single or multi-select string filter values into a clean array.
     *
     * @return array<int, string>
     */
    protected function normalizeFilterValues(string|array|null $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $items = is_array($value) ? $value : [$value];

        return array_values(array_unique(array_filter(
            array_map(fn ($v) => trim((string) $v), $items),
            fn (string $v) => $v !== ''
        )));
    }

    /**
     * Get cascading filter options (Factories, Buyers, Styles, Items).
     */
    public function getFilterOptions(User $user, int|array|null $factoryId = null, string|array|null $buyer = null, string|array|null $style = null): array
    {
        $resolvedFactoryIds = $this->resolveFactoryIds($user, $factoryId);
        $buyersFilter = $this->normalizeFilterValues($buyer);
        $stylesFilter = $this->normalizeFilterValues($style);

        // 1. Factories
        $factoriesQuery = Factory::where('is_active', true);
        if (! $user->isAdmin()) {
            $factoriesQuery->where('id', $user->factory_id);
        }
        $factories = $factoriesQuery->orderBy('code')->get(['id', 'code', 'name', 'report_prefix']);

        // 2. Base reports query
        $reportsQuery = Report::query();
        if (! empty($resolvedFactoryIds)) {
            $reportsQuery->whereIn('factory_id', $resolvedFactoryIds);
        }

        // 3. Buyers
        $buyers = (clone $reportsQuery)
            ->whereNotNull('buyer')
            ->where('buyer', '!=', '')
            ->distinct()
            ->orderBy('buyer')
            ->pluck('buyer')
            ->values()
            ->all();

        // 4. Styles (dependent on Buyer)
        $stylesQuery = clone $reportsQuery;
        if (! empty($buyersFilter)) {
            $stylesQuery->whereIn('buyer', $buyersFilter);
        }
        $styles = $stylesQuery
            ->whereNotNull('style')
            ->where('style', '!=', '')
            ->distinct()
            ->orderBy('style')
            ->pluck('style')
            ->values()
            ->all();

        // 5. Items (dependent on Style)
        $itemsQuery = clone $reportsQuery;
        if (! empty($buyersFilter)) {
            $itemsQuery->whereIn('buyer', $buyersFilter);
        }
        if (! empty($stylesFilter)) {
            $itemsQuery->whereIn('style', $stylesFilter);
        }
        $items = $itemsQuery
            ->whereNotNull('item')
            ->where('item', '!=', '')
            ->distinct()
            ->orderBy('item')
            ->pluck('item')
            ->values()
            ->all();

        return [
            'factories' => $factories,
            'buyers' => $buyers,
            'styles' => $styles,
            'items' => $items,
        ];
    }

    /**
     * Get distinct (factory_id, buyer, style, item) combinations for instant client-side filter cascading.
     */
    public function getFilterMatrix(User $user): array
    {
        $query = Report::query()->select(['factory_id', 'buyer', 'style', 'item'])->distinct();

        if (! $user->isAdmin()) {
            $query->where('factory_id', $user->factory_id);
        }

        return $query->get()
            ->map(fn ($r) => [
                'f' => (int) $r->factory_id,
                'b' => $r->buyer ? (string) $r->buyer : '',
                's' => $r->style ? (string) $r->style : '',
                'i' => $r->item ? (string) $r->item : '',
            ])
            ->values()
            ->all();
    }

    /**
     * Build base query for reports with applied filters.
     */
    public function applyReportFilters(Builder $query, User $user, array $filters = []): Builder
    {
        $factoryIds = $this->resolveFactoryIds($user, $filters['factory_id'] ?? null);
        if (! empty($factoryIds)) {
            $query->whereIn('reports.factory_id', $factoryIds);
        }

        $buyers = $this->normalizeFilterValues($filters['buyer'] ?? null);
        if (! empty($buyers)) {
            $query->whereIn('reports.buyer', $buyers);
        }

        $styles = $this->normalizeFilterValues($filters['style'] ?? null);
        if (! empty($styles)) {
            $query->whereIn('reports.style', $styles);
        }

        $items = $this->normalizeFilterValues($filters['item'] ?? null);
        if (! empty($items)) {
            $query->whereIn('reports.item', $items);
        }

        if (! empty($filters['date_from'])) {
            $query->where('reports.spreading_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->where('reports.spreading_date', '<=', $filters['date_to']);
        }

        return $query;
    }

    /**
     * Resolve current and equivalent prior date comparison windows from filters.
     *
     * @return array{current_start: string, current_end: string, prior_start: string, prior_end: string, days: int, prior_label: string}
     */
    protected function resolveDateComparisonWindows(array $filters, ?Carbon $referenceDate = null): array
    {
        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $startDate = Carbon::parse($filters['date_from']);
            $endDate = Carbon::parse($filters['date_to']);
            if ($startDate->gt($endDate)) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
            $daysDiff = (int) $startDate->diffInDays($endDate) + 1;

            // Equivalent prior period:
            // prior_end = startDate - 1 day
            // prior_start = prior_end - (daysDiff - 1) days
            $priorEnd = $startDate->copy()->subDay();
            $priorStart = $priorEnd->copy()->subDays($daysDiff - 1);
        } else {
            $now = $referenceDate ? $referenceDate->copy() : Carbon::now('Asia/Jakarta');
            $startDate = $now->copy()->startOfWeek(CarbonInterface::MONDAY);
            $endDate = $now->copy()->endOfWeek(CarbonInterface::SUNDAY);
            $priorStart = $now->copy()->subWeek()->startOfWeek(CarbonInterface::MONDAY);
            $priorEnd = $now->copy()->subWeek()->endOfWeek(CarbonInterface::SUNDAY);
            $daysDiff = 7;
        }

        return [
            'current_start' => $startDate->toDateString(),
            'current_end' => $endDate->toDateString(),
            'prior_start' => $priorStart->toDateString(),
            'prior_end' => $priorEnd->toDateString(),
            'days' => $daysDiff,
            'prior_label' => "{$priorStart->format('d M')} - {$priorEnd->format('d M Y')}",
        ];
    }

    /**
     * Calculate core metrics for a specific filtered period.
     */
    protected function calculateMetricsForPeriod(User $user, array $filters): array
    {
        $baseReportQuery = $this->applyReportFilters(Report::query(), $user, $filters);
        $reportIds = (clone $baseReportQuery)->pluck('reports.id')->all();
        $reportCount = count($reportIds);

        if ($reportCount === 0) {
            return [
                'report_count' => 0,
                'panel_defect_rate' => null,
                'panel_qty_fail' => 0,
                'panel_qty_inspect' => 0,
                'cutwork_ok_rate' => null,
                'cutwork_points_in_tolerance_rate' => null,
                'cutwork_reject_rate' => null,
                'cutwork_ok_rows' => 0,
                'cutwork_fail_rows' => 0,
                'cutwork_total_rows' => 0,
                'roll_reject_rate' => null,
                'roll_reject_count' => 0,
                'roll_total_count' => 0,
                'approval_lead_time' => null,
                'return_rate' => null,
            ];
        }

        // 1. 100% Panel Defect Rate: only approved stage 3 reports
        $approvedPanelReportIds = ReportStage::whereIn('report_id', $reportIds)
            ->where('stage', 3)
            ->where('status', 'approved')
            ->pluck('report_id')
            ->all();

        $panelQtyInspect = 0;
        $panelQtyFail = 0;
        $panelDefectRate = null;

        if (! empty($approvedPanelReportIds)) {
            $panelRows = PanelInspectionRow::whereHas('cut', function ($q) use ($approvedPanelReportIds) {
                $q->whereIn('report_id', $approvedPanelReportIds);
            })->withCount(['defects as distinct_defect_fabrics' => function ($q) {
                $q->select(DB::raw('count(distinct fabric_no)'));
            }])->get(['id', 'qty_inspect']);

            $panelQtyInspect = (int) $panelRows->sum('qty_inspect');
            $panelQtyFail = (int) $panelRows->sum('distinct_defect_fabrics');

            if ($panelQtyInspect > 0) {
                $panelDefectRate = round(($panelQtyFail / $panelQtyInspect) * 100, 2);
            }
        }

        // 2. Cutwork OK Rate: only approved stage 2 reports
        $approvedCutworkReportIds = ReportStage::whereIn('report_id', $reportIds)
            ->where('stage', 2)
            ->where('status', 'approved')
            ->pluck('report_id')
            ->all();

        $cutworkTotalRows = 0;
        $cutworkOkRows = 0;
        $cutworkOkRate = null;
        $cutworkPointsInToleranceRate = null;

        if (! empty($approvedCutworkReportIds)) {
            $cutworkStats = CutworkRow::whereHas('cut', function ($q) use ($approvedCutworkReportIds) {
                $q->whereIn('report_id', $approvedCutworkReportIds);
            })->selectRaw("
                COUNT(*) as total_rows,
                SUM(CASE WHEN result = 'ok' THEN 1 ELSE 0 END) as ok_rows,
                SUM(CASE WHEN ABS(top_x) <= 2 THEN 1 ELSE 0 END) +
                SUM(CASE WHEN ABS(top_y) <= 2 THEN 1 ELSE 0 END) +
                SUM(CASE WHEN ABS(center_x) <= 2 THEN 1 ELSE 0 END) +
                SUM(CASE WHEN ABS(center_y) <= 2 THEN 1 ELSE 0 END) +
                SUM(CASE WHEN ABS(bottom_x) <= 2 THEN 1 ELSE 0 END) +
                SUM(CASE WHEN ABS(bottom_y) <= 2 THEN 1 ELSE 0 END) as ok_points
            ")->first();

            $cutworkTotalRows = (int) ($cutworkStats?->total_rows ?? 0);
            $cutworkOkRows = (int) ($cutworkStats?->ok_rows ?? 0);
            $cutworkOkPoints = (int) ($cutworkStats?->ok_points ?? 0);

            if ($cutworkTotalRows > 0) {
                $cutworkOkRate = round(($cutworkOkRows / $cutworkTotalRows) * 100, 2);
                $cutworkPointsInToleranceRate = round(($cutworkOkPoints / ($cutworkTotalRows * 6)) * 100, 2);
            }
        }

        // 3. Spreading Roll Reject: only approved stage 1 reports
        $approvedSpreadingReportIds = ReportStage::whereIn('report_id', $reportIds)
            ->where('stage', 1)
            ->where('status', 'approved')
            ->pluck('report_id')
            ->all();

        $rollTotalCount = 0;
        $rollRejectCount = 0;
        $rollRejectRate = null;

        $moistureTotalLots = 0;
        $moistureFailLots = 0;
        $moistureFailRate = null;

        $cutsTotal = 0;
        $surfaceFailCuts = 0;
        $surfaceFailRate = null;
        $markerOffCuts = 0;
        $markerOffRate = null;

        if (! empty($approvedSpreadingReportIds)) {
            $rollStats = SpreadingRoll::whereHas('lot.cut', function ($q) use ($approvedSpreadingReportIds) {
                $q->whereIn('report_id', $approvedSpreadingReportIds);
            })->selectRaw("
                COUNT(*) as total_rolls,
                SUM(CASE WHEN result = 'Reject' THEN 1 ELSE 0 END) as reject_rolls
            ")->first();

            $rollTotalCount = (int) ($rollStats?->total_rolls ?? 0);
            $rollRejectCount = (int) ($rollStats?->reject_rolls ?? 0);

            if ($rollTotalCount > 0) {
                $rollRejectRate = round(($rollRejectCount / $rollTotalCount) * 100, 2);
            }

            // Moisture stats from SpreadingLot
            $moistureStats = SpreadingLot::whereHas('cut', function ($q) use ($approvedSpreadingReportIds) {
                $q->whereIn('report_id', $approvedSpreadingReportIds);
            })->selectRaw("
                COUNT(*) as total_lots,
                SUM(CASE WHEN moisture_result = 'Fail' THEN 1 ELSE 0 END) as fail_lots
            ")->first();

            $moistureTotalLots = (int) ($moistureStats?->total_lots ?? 0);
            $moistureFailLots = (int) ($moistureStats?->fail_lots ?? 0);
            if ($moistureTotalLots > 0) {
                $moistureFailRate = round(($moistureFailLots / $moistureTotalLots) * 100, 2);
            }

            // Surface & Marker stats from Cut
            $cutStats = Cut::whereIn('report_id', $approvedSpreadingReportIds)->selectRaw('
                COUNT(*) as total_cuts,
                SUM(CASE WHEN surface_pass = 0 OR surface_pass = false THEN 1 ELSE 0 END) as surface_fails,
                SUM(CASE WHEN marker_ok = 0 OR marker_ok = false THEN 1 ELSE 0 END) as marker_offs
            ')->first();

            $cutsTotal = (int) ($cutStats?->total_cuts ?? 0);
            $surfaceFailCuts = (int) ($cutStats?->surface_fails ?? 0);
            $markerOffCuts = (int) ($cutStats?->marker_offs ?? 0);

            if ($cutsTotal > 0) {
                $surfaceFailRate = round(($surfaceFailCuts / $cutsTotal) * 100, 2);
                $markerOffRate = round(($markerOffCuts / $cutsTotal) * 100, 2);
            }
        }

        // 4. Approval Lead Time (average hours between submitted_at and approved_at)
        $approvedStages = ReportStage::whereIn('report_id', $reportIds)
            ->where('status', 'approved')
            ->whereNotNull('submitted_at')
            ->whereNotNull('approved_at')
            ->get(['submitted_at', 'approved_at']);

        $approvalLeadTimeHours = null;
        if ($approvedStages->isNotEmpty()) {
            $totalSeconds = $approvedStages->sum(function ($s) {
                return $s->approved_at->diffInSeconds($s->submitted_at);
            });
            $avgSeconds = $totalSeconds / $approvedStages->count();
            $approvalLeadTimeHours = round($avgSeconds / 3600, 2);
        }

        // 5. Return Rate (returns count / submits count)
        $activities = ReportActivity::whereIn('report_id', $reportIds)
            ->selectRaw("
                SUM(CASE WHEN action LIKE '%Kembalikan%' OR action = 'returned' THEN 1 ELSE 0 END) as returned_count,
                SUM(CASE WHEN action LIKE '%Submit%' OR action = 'submitted' THEN 1 ELSE 0 END) as submitted_count
            ")->first();

        $submittedCount = (int) ($activities?->submitted_count ?? 0);
        $returnedCount = (int) ($activities?->returned_count ?? 0);
        $returnRate = $submittedCount > 0 ? round(($returnedCount / $submittedCount) * 100, 2) : null;

        return [
            'report_count' => $reportCount,
            'panel_defect_rate' => $panelDefectRate,
            'panel_qty_fail' => $panelQtyFail,
            'panel_qty_inspect' => $panelQtyInspect,
            'cutwork_ok_rate' => $cutworkOkRate,
            'cutwork_points_in_tolerance_rate' => $cutworkPointsInToleranceRate,
            'cutwork_reject_rate' => $cutworkOkRate !== null ? round(100 - $cutworkOkRate, 2) : null,
            'cutwork_ok_rows' => $cutworkOkRows,
            'cutwork_fail_rows' => $cutworkTotalRows - $cutworkOkRows,
            'cutwork_total_rows' => $cutworkTotalRows,
            'roll_reject_rate' => $rollRejectRate,
            'roll_reject_count' => $rollRejectCount,
            'roll_total_count' => $rollTotalCount,
            'moisture_fail_rate' => $moistureFailRate,
            'moisture_fail_lots' => $moistureFailLots,
            'moisture_total_lots' => $moistureTotalLots,
            'surface_fail_rate' => $surfaceFailRate,
            'surface_fail_cuts' => $surfaceFailCuts,
            'surface_total_cuts' => $cutsTotal,
            'marker_off_rate' => $markerOffRate,
            'marker_off_cuts' => $markerOffCuts,
            'marker_total_cuts' => $cutsTotal,
            'approval_lead_time' => $approvalLeadTimeHours,
            'return_rate' => $returnRate,
        ];
    }

    /**
     * Get 100% Panel Drill-down detail.
     * Shows which Style, PO (pno), and Item contributed defects for a specific panel part or defect code.
     *
     * @param  string  $type  'part' or 'defect'
     * @param  string  $key  Panel part name (e.g. 'FRONT') or defect code (e.g. 'S')
     */
    public function getPanelDrilldown(User $user, array $filters, string $type, string $key): array
    {
        $baseReportQuery = $this->applyReportFilters(Report::query(), $user, $filters);
        $reportIds = (clone $baseReportQuery)->pluck('reports.id')->all();

        if (empty($reportIds)) {
            return [
                'type' => $type,
                'key' => $key,
                'total_defects' => 0,
                'total_reports' => 0,
                'items' => [],
            ];
        }

        $approvedReportIds = ReportStage::whereIn('report_id', $reportIds)
            ->where('stage', 3)
            ->where('status', 'approved')
            ->pluck('report_id')
            ->all();

        if (empty($approvedReportIds)) {
            return [
                'type' => $type,
                'key' => $key,
                'total_defects' => 0,
                'total_reports' => 0,
                'items' => [],
            ];
        }

        $query = PanelInspectionDefect::query()
            ->with(['row.cut.report', 'defectCode'])
            ->whereHas('row.cut', function ($q) use ($approvedReportIds) {
                $q->whereIn('report_id', $approvedReportIds);
            });

        if ($type === 'part') {
            $query->whereHas('row', function ($q) use ($key) {
                $q->whereRaw('UPPER(panel_name) = ?', [strtoupper(trim($key))]);
            });
        } elseif ($type === 'defect') {
            $query->whereHas('defectCode', function ($q) use ($key) {
                $q->where('code', trim($key));
            });
        }

        $defects = $query->get();

        if ($defects->isEmpty()) {
            return [
                'type' => $type,
                'key' => $key,
                'total_defects' => 0,
                'total_reports' => 0,
                'items' => [],
            ];
        }

        $totalDefects = $defects->count();
        $grouped = [];

        foreach ($defects as $defect) {
            $report = $defect->row?->cut?->report;
            if (! $report) {
                continue;
            }

            $reportId = $report->id;
            if (! isset($grouped[$reportId])) {
                $grouped[$reportId] = [
                    'report_id' => $report->id,
                    'report_no' => $report->report_no,
                    'style' => $report->style ?? '-',
                    'pno' => $report->pno ?? '-',
                    'item' => $report->item ?? '-',
                    'buyer' => $report->buyer ?? '-',
                    'color' => $report->color ?? '-',
                    'panel_date' => $report->panel_date?->format('d M Y') ?? '-',
                    'defect_count' => 0,
                    'sub_items' => [],
                ];
            }

            $grouped[$reportId]['defect_count']++;

            if ($type === 'part') {
                $subKey = $defect->defectCode?->code ?? 'OTHER';
                $subName = $defect->defectCode?->name ?? 'Lain-lain';
                if (! isset($grouped[$reportId]['sub_items'][$subKey])) {
                    $grouped[$reportId]['sub_items'][$subKey] = [
                        'code' => $subKey,
                        'name' => $subName,
                        'count' => 0,
                    ];
                }
                $grouped[$reportId]['sub_items'][$subKey]['count']++;
            } else {
                $subPart = strtoupper(trim($defect->row?->panel_name ?: 'UNKNOWN'));
                if (! isset($grouped[$reportId]['sub_items'][$subPart])) {
                    $grouped[$reportId]['sub_items'][$subPart] = [
                        'name' => $subPart,
                        'count' => 0,
                    ];
                }
                $grouped[$reportId]['sub_items'][$subPart]['count']++;
            }
        }

        $items = [];
        foreach ($grouped as $g) {
            uasort($g['sub_items'], fn ($a, $b) => $b['count'] <=> $a['count']);
            $g['sub_items'] = array_slice(array_values($g['sub_items']), 0, 3);
            $g['contribution_pct'] = $totalDefects > 0 ? round(($g['defect_count'] / $totalDefects) * 100, 1) : 0.0;
            $items[] = $g;
        }

        usort($items, fn ($a, $b) => $b['defect_count'] <=> $a['defect_count']);

        return [
            'type' => $type,
            'key' => $key,
            'total_defects' => $totalDefects,
            'total_reports' => count($items),
            'items' => $items,
        ];
    }

    /**
     * Get Cutwork Analysis (Tolerance Heatmap & Deviation Histogram).
     */
    public function getCutworkAnalysis(User $user, array $filters = []): array
    {
        $baseReportQuery = $this->applyReportFilters(Report::query(), $user, $filters);
        $reportIds = (clone $baseReportQuery)->pluck('reports.id')->all();

        if (empty($reportIds)) {
            return [
                'total_rows' => 0,
                'ok_rows' => 0,
                'fail_rows' => 0,
                'ok_rate' => null,
                'total_points' => 0,
                'ok_points' => 0,
                'fail_points' => 0,
                'points_in_tolerance_rate' => null,
                'heatmap' => [],
                'deviation_histogram' => [],
            ];
        }

        $approvedReportIds = ReportStage::whereIn('report_id', $reportIds)
            ->where('stage', 2)
            ->where('status', 'approved')
            ->pluck('report_id')
            ->all();

        if (empty($approvedReportIds)) {
            return [
                'total_rows' => 0,
                'ok_rows' => 0,
                'fail_rows' => 0,
                'ok_rate' => null,
                'total_points' => 0,
                'ok_points' => 0,
                'fail_points' => 0,
                'points_in_tolerance_rate' => null,
                'heatmap' => [],
                'deviation_histogram' => [],
            ];
        }

        $rows = CutworkRow::whereHas('cut', function ($q) use ($approvedReportIds) {
            $q->whereIn('report_id', $approvedReportIds);
        })->get();

        $totalRows = $rows->count();
        if ($totalRows === 0) {
            return [
                'total_rows' => 0,
                'ok_rows' => 0,
                'fail_rows' => 0,
                'ok_rate' => null,
                'total_points' => 0,
                'ok_points' => 0,
                'fail_points' => 0,
                'points_in_tolerance_rate' => null,
                'heatmap' => [],
                'deviation_histogram' => [],
            ];
        }

        $okRows = $rows->where('result', 'ok')->count();
        $failRows = $totalRows - $okRows;
        $okRate = round(($okRows / $totalRows) * 100, 2);

        // Point tolerance: 6 points per row (|val| <= 2 is within tolerance +/- 1/16)
        $totalPoints = $totalRows * 6;
        $pointsInTolerance = 0;
        $pointKeys = ['top_x', 'top_y', 'center_x', 'center_y', 'bottom_x', 'bottom_y'];
        $histogram = array_fill_keys(range(-7, 7), 0);

        // Bias counts
        $exactZero = 0;
        $positiveBias = 0;
        $negativeBias = 0;

        // Size breakdown
        $sizeStats = [];

        // Heatmap: panel x 6 points (% out of tolerance)
        $heatmapData = [];

        foreach ($rows as $row) {
            $panelName = $row->panel_name ?: 'UNKNOWN';
            if (! isset($heatmapData[$panelName])) {
                $heatmapData[$panelName] = [
                    'total_rows' => 0,
                    'points_out' => array_fill_keys($pointKeys, 0),
                ];
            }
            $heatmapData[$panelName]['total_rows']++;

            $sLabel = $row->size_label ?: 'Standard';
            if (! isset($sizeStats[$sLabel])) {
                $sizeStats[$sLabel] = [
                    'size_label' => $sLabel,
                    'total_rows' => 0,
                    'ok_rows' => 0,
                    'fail_rows' => 0,
                    'points_out' => 0,
                ];
            }
            $sizeStats[$sLabel]['total_rows']++;
            if ($row->result === 'ok') {
                $sizeStats[$sLabel]['ok_rows']++;
            } else {
                $sizeStats[$sLabel]['fail_rows']++;
            }

            foreach ($pointKeys as $key) {
                $val = (int) $row->{$key};
                if (abs($val) <= 2) {
                    $pointsInTolerance++;
                } else {
                    $heatmapData[$panelName]['points_out'][$key]++;
                    $sizeStats[$sLabel]['points_out']++;
                }

                if ($val === 0) {
                    $exactZero++;
                } elseif ($val > 0) {
                    $positiveBias++;
                } else {
                    $negativeBias++;
                }

                $clampedVal = max(-7, min(7, $val));
                $histogram[$clampedVal]++;
            }
        }

        $pointsInToleranceRate = round(($pointsInTolerance / $totalPoints) * 100, 2);

        // Bias dominance
        $posRate = $totalPoints > 0 ? round(($positiveBias / $totalPoints) * 100, 1) : 0.0;
        $negRate = $totalPoints > 0 ? round(($negativeBias / $totalPoints) * 100, 1) : 0.0;
        $zeroRate = $totalPoints > 0 ? round(($exactZero / $totalPoints) * 100, 1) : 0.0;

        $dominantBias = 'Seimbang';
        if ($posRate > $negRate + 5) {
            $dominantBias = 'Cenderung Melebar (+)';
        } elseif ($negRate > $posRate + 5) {
            $dominantBias = 'Cenderung Menyusut (−)';
        }

        // Format size accuracy
        $formattedSizes = [];
        foreach ($sizeStats as $s) {
            $n = $s['total_rows'];
            $okPct = $n > 0 ? round(($s['ok_rows'] / $n) * 100, 1) : 0.0;

            $grade = 'A';
            if ($okPct < 85.0) {
                $grade = 'C';
            } elseif ($okPct < 95.0) {
                $grade = 'B';
            }

            $formattedSizes[] = [
                'size_label' => $s['size_label'],
                'total_rows' => $n,
                'ok_rows' => $s['ok_rows'],
                'fail_rows' => $s['fail_rows'],
                'ok_rate' => $okPct,
                'points_out' => $s['points_out'],
                'grade' => $grade,
            ];
        }
        usort($formattedSizes, function ($a, $b) {
            if ($b['fail_rows'] === $a['fail_rows']) {
                return $a['ok_rate'] <=> $b['ok_rate'];
            }

            return $b['fail_rows'] <=> $a['fail_rows'];
        });

        // Format heatmap
        $formattedHeatmap = [];
        foreach ($heatmapData as $panelName => $data) {
            $n = $data['total_rows'];
            $pointPercents = [];
            foreach ($pointKeys as $key) {
                $outCount = $data['points_out'][$key];
                $pointPercents[$key] = [
                    'out_count' => $outCount,
                    'out_rate' => $n > 0 ? round(($outCount / $n) * 100, 1) : 0.0,
                ];
            }

            $formattedHeatmap[] = [
                'panel_name' => $panelName,
                'rows_count' => $n,
                'points' => $pointPercents,
            ];
        }

        return [
            'total_rows' => $totalRows,
            'ok_rows' => $okRows,
            'fail_rows' => $failRows,
            'ok_rate' => $okRate,
            'total_points' => $totalPoints,
            'ok_points' => $pointsInTolerance,
            'fail_points' => max(0, $totalPoints - $pointsInTolerance),
            'points_in_tolerance_rate' => $pointsInToleranceRate,
            'heatmap' => $formattedHeatmap,
            'deviation_histogram' => $histogram,
            'bias_analysis' => [
                'total_points' => $totalPoints,
                'exact_zero' => $exactZero,
                'zero_rate' => $zeroRate,
                'positive_bias' => $positiveBias,
                'positive_rate' => $posRate,
                'negative_bias' => $negativeBias,
                'negative_rate' => $negRate,
                'dominant_bias' => $dominantBias,
            ],
            'size_accuracy' => $formattedSizes,
        ];
    }

    /**
     * Calculate delta (difference) between two nullable values.
     */
    protected function calculateDelta(?float $current, ?float $previous): ?float
    {
        if ($current === null || $previous === null) {
            return null;
        }

        return round($current - $previous, 2);
    }

    /**
     * Compute overall average score across non-null stage scores.
     */
    protected function computeAverageScore(?float ...$scores): ?float
    {
        $available = array_values(array_filter(
            $scores,
            fn ($v) => $v !== null
        ));

        return ! empty($available)
            ? round(array_sum($available) / count($available), 2)
            : null;
    }

    /**
     * Summarize approved Stage 1 spreading volume metrics for a filtered period.
     *
     * @return array{total_reports: int, total_cuts: int, total_layers: int, total_rolls: int}
     */
    protected function calculateSpreadingVolumeSummary(User $user, array $filters): array
    {
        $reportIds = $this->applyReportFilters(Report::query(), $user, $filters)->pluck('reports.id')->all();
        $approvedSpreadingIds = empty($reportIds)
            ? []
            : ReportStage::whereIn('report_id', $reportIds)
                ->where('stage', 1)
                ->where('status', 'approved')
                ->pluck('report_id')
                ->all();

        $spreadingStats = ['total_reports' => 0, 'total_cuts' => 0, 'total_layers' => 0, 'total_rolls' => 0];
        if (! empty($approvedSpreadingIds)) {
            $cuts = Cut::whereIn('report_id', $approvedSpreadingIds)
                ->with(['lots.rolls'])
                ->get();
            $spreadingStats['total_reports'] = count($approvedSpreadingIds);
            $spreadingStats['total_cuts'] = $cuts->count();
            foreach ($cuts as $c) {
                $spreadingStats['total_layers'] += (int) $c->qty_layer;
                foreach ($c->lots as $l) {
                    $spreadingStats['total_rolls'] += $l->rolls->count();
                }
            }
        }

        return $spreadingStats;
    }

    /**
     * Get Dashboard V2 Global KPI Scores with equivalent prior-period comparison.
     */
    public function getV2SummaryScores(User $user, array $filters = []): array
    {
        $windows = $this->resolveDateComparisonWindows($filters);

        $currentFilters = array_merge($filters, [
            'date_from' => $windows['current_start'],
            'date_to' => $windows['current_end'],
        ]);
        $priorFilters = array_merge($filters, [
            'date_from' => $windows['prior_start'],
            'date_to' => $windows['prior_end'],
        ]);

        $metrics = $this->calculateMetricsForPeriod($user, $currentFilters);
        $priorMetrics = $this->calculateMetricsForPeriod($user, $priorFilters);

        $cutworkScore = $metrics['cutwork_points_in_tolerance_rate'];
        $panelScore = $metrics['panel_defect_rate'] !== null
            ? round(100 - $metrics['panel_defect_rate'], 2)
            : null;
        $overallScore = $this->computeAverageScore($cutworkScore, $panelScore);

        $priorCutworkScore = $priorMetrics['cutwork_points_in_tolerance_rate'];
        $priorPanelScore = $priorMetrics['panel_defect_rate'] !== null
            ? round(100 - $priorMetrics['panel_defect_rate'], 2)
            : null;
        $priorOverallScore = $this->computeAverageScore($priorCutworkScore, $priorPanelScore);

        $spreadingStats = $this->calculateSpreadingVolumeSummary($user, $currentFilters);
        $priorSpreadingStats = $this->calculateSpreadingVolumeSummary($user, $priorFilters);

        $hasPriorReports = (($priorMetrics['report_count'] ?? 0) > 0) || ($priorSpreadingStats['total_reports'] > 0);
        $spreadingLayersDelta = $hasPriorReports
            ? ($spreadingStats['total_layers'] - $priorSpreadingStats['total_layers'])
            : null;
        $spreadingLayersPct = ($hasPriorReports && $priorSpreadingStats['total_layers'] > 0)
            ? round((($spreadingStats['total_layers'] - $priorSpreadingStats['total_layers']) / $priorSpreadingStats['total_layers']) * 100, 1)
            : null;

        return [
            'overall_score' => $overallScore,
            'spreading_summary' => $spreadingStats,
            'cutwork_score' => $cutworkScore,
            'panel_score' => $panelScore,
            'report_count' => $metrics['report_count'] ?? 0,
            'overall_delta' => $this->calculateDelta($overallScore, $priorOverallScore),
            'cutwork_delta' => $this->calculateDelta($cutworkScore, $priorCutworkScore),
            'panel_delta' => $this->calculateDelta($panelScore, $priorPanelScore),
            'spreading_layers_delta' => $spreadingLayersDelta,
            'spreading_layers_pct' => $spreadingLayersPct,
            'prior' => [
                'overall_score' => $priorOverallScore,
                'cutwork_score' => $priorCutworkScore,
                'panel_score' => $priorPanelScore,
                'spreading_summary' => $priorSpreadingStats,
                'report_count' => $priorMetrics['report_count'] ?? 0,
            ],
            'prior_period' => [
                'start' => $windows['prior_start'],
                'end' => $windows['prior_end'],
                'days' => $windows['days'],
                'label' => $windows['prior_label'],
            ],
        ];
    }

    /**
     * Get Dashboard V2 Spreading Monitoring data (activity volume, daily trend, and style breakdown).
     */
    public function getSpreadingV2Data(User $user, array $filters = []): array
    {
        $reportQuery = $this->applyReportFilters(Report::query(), $user, $filters);
        $reportIds = $reportQuery->pluck('reports.id')->all();

        $approvedReportIds = empty($reportIds)
            ? []
            : ReportStage::whereIn('report_id', $reportIds)
                ->where('stage', 1)
                ->where('status', 'approved')
                ->pluck('report_id')
                ->all();

        $reports = empty($approvedReportIds)
            ? collect()
            : Report::whereIn('id', $approvedReportIds)
                ->with(['cuts.lots.rolls:id,lot_id'])
                ->orderByDesc('spreading_date')
                ->orderByDesc('id')
                ->get();

        $totalCuts = 0;
        $totalLayers = 0;
        $totalLots = 0;
        $totalRolls = 0;

        $dailyBuckets = [];
        $styleMap = [];

        foreach ($reports as $report) {
            $dateKey = $report->spreading_date?->toDateString();
            $dateFormatted = $report->spreading_date?->format('d/m/Y') ?? '-';

            if ($dateKey) {
                if (! isset($dailyBuckets[$dateKey])) {
                    $dailyBuckets[$dateKey] = ['reports' => 0, 'cuts' => 0, 'layers' => 0, 'rolls' => 0];
                }
                $dailyBuckets[$dateKey]['reports']++;
            }

            $rCutsCount = 0;
            $rLayersCount = 0;
            $rLotsCount = 0;
            $rRollsCount = 0;

            foreach ($report->cuts as $cut) {
                $rCutsCount++;
                $totalCuts++;
                $layers = (int) $cut->qty_layer;
                $rLayersCount += $layers;
                $totalLayers += $layers;

                foreach ($cut->lots as $lot) {
                    $rLotsCount++;
                    $totalLots++;
                    $lotRollCount = $lot->rolls->count();
                    $rRollsCount += $lotRollCount;
                    $totalRolls += $lotRollCount;

                    if ($dateKey) {
                        $dailyBuckets[$dateKey]['rolls'] += $lotRollCount;
                    }
                }

                if ($dateKey) {
                    $dailyBuckets[$dateKey]['cuts']++;
                    $dailyBuckets[$dateKey]['layers'] += $layers;
                }
            }

            $styleKey = trim((string) ($report->style ?? '')) ?: '-';
            if (! isset($styleMap[$styleKey])) {
                $styleMap[$styleKey] = [
                    'style' => $styleKey,
                    'buyer' => $report->buyer ?? '-',
                    'reports_count' => 0,
                    'cuts_count' => 0,
                    'layers_count' => 0,
                    'lots_count' => 0,
                    'rolls_count' => 0,
                    'latest_date' => $dateFormatted,
                ];
            }
            $styleMap[$styleKey]['reports_count']++;
            $styleMap[$styleKey]['cuts_count'] += $rCutsCount;
            $styleMap[$styleKey]['layers_count'] += $rLayersCount;
            $styleMap[$styleKey]['lots_count'] += $rLotsCount;
            $styleMap[$styleKey]['rolls_count'] += $rRollsCount;
        }

        // Build continuous daily activity timeline across filter range
        $dailyActivity = [];
        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $dFrom = Carbon::parse($filters['date_from']);
            $dTo = Carbon::parse($filters['date_to']);
            $spanDays = (int) $dFrom->diffInDays($dTo) + 1;
            if ($spanDays <= 35) {
                $cursor = $dFrom->copy();
                while ($cursor->lte($dTo)) {
                    $key = $cursor->toDateString();
                    $b = $dailyBuckets[$key] ?? ['reports' => 0, 'cuts' => 0, 'layers' => 0, 'rolls' => 0];
                    $dailyActivity[] = [
                        'date' => $key,
                        'label' => $cursor->format('d M'),
                        'reports_count' => $b['reports'],
                        'cuts_count' => $b['cuts'],
                        'layers_count' => $b['layers'],
                        'rolls_count' => $b['rolls'],
                    ];
                    $cursor->addDay();
                }
            }
        }
        if (empty($dailyActivity) && ! empty($dailyBuckets)) {
            ksort($dailyBuckets);
            foreach ($dailyBuckets as $key => $b) {
                $dailyActivity[] = [
                    'date' => $key,
                    'label' => Carbon::parse($key)->format('d M'),
                    'reports_count' => $b['reports'],
                    'cuts_count' => $b['cuts'],
                    'layers_count' => $b['layers'],
                    'rolls_count' => $b['rolls'],
                ];
            }
        }

        $styleBreakdown = array_values($styleMap);
        usort($styleBreakdown, fn ($a, $b) => $b['layers_count'] <=> $a['layers_count'] ?: $b['cuts_count'] <=> $a['cuts_count']);

        return [
            'total_reports' => $reports->count(),
            'total_cuts' => $totalCuts,
            'total_layers' => $totalLayers,
            'total_lots' => $totalLots,
            'total_rolls' => $totalRolls,
            'daily_activity' => $dailyActivity,
            'style_breakdown' => $styleBreakdown,
        ];
    }

    /**
     * Get Dashboard V2 100% Inspection data focused on defect types and trends.
     */
    public function getPanelInspectionV2Data(User $user, array $filters = []): array
    {
        $reportQuery = $this->applyReportFilters(Report::query(), $user, $filters);
        $reportIds = $reportQuery->pluck('reports.id')->all();

        $approvedReportIds = empty($reportIds)
            ? []
            : ReportStage::whereIn('report_id', $reportIds)
                ->where('stage', 3)
                ->where('status', 'approved')
                ->pluck('report_id')
                ->all();

        if (empty($approvedReportIds)) {
            return [
                'total_inspected' => 0,
                'pass_qty' => 0,
                'total_defects' => 0,
                'pass_rate' => 0.0,
                'fail_rate' => 0.0,
                'defects' => [],
                'top5_detail_total' => ['defect_count' => 0, 'defect_pct' => 0.0, 'top_style_count' => 0, 'top_style_pct' => 0.0],
                'daily_dates' => [],
                'defect_daily_series' => [],
            ];
        }

        $rows = PanelInspectionRow::whereHas('cut', fn ($q) => $q->whereIn('report_id', $approvedReportIds))
            ->with(['cut.report', 'defects.defectCode'])
            ->get();

        $totalInspected = 0;
        $totalDefects = 0;
        $defectMap = [];
        $dailyInspectedMap = [];
        $dailyDefectMap = [];

        foreach ($rows as $row) {
            $report = $row->cut?->report;
            if (! $report) {
                continue;
            }

            $qtyInspect = (int) $row->qty_inspect;
            $totalInspected += $qtyInspect;

            $dateKey = $report->spreading_date?->toDateString();
            if ($dateKey) {
                $dailyInspectedMap[$dateKey] = ($dailyInspectedMap[$dateKey] ?? 0) + $qtyInspect;
            }

            foreach ($row->defects as $defect) {
                $totalDefects++;
                $code = $defect->defectCode?->code ?? 'OTHER';
                $name = $defect->defectCode?->name ?? 'Others';

                if (! isset($defectMap[$code])) {
                    $defectMap[$code] = [
                        'code' => $code,
                        'name' => $name,
                        'count' => 0,
                        'styles' => [],
                    ];
                }
                $defectMap[$code]['count']++;
                $stName = $report->style ?? '-';
                $defectMap[$code]['styles'][$stName] = ($defectMap[$code]['styles'][$stName] ?? 0) + 1;

                if ($dateKey) {
                    $dailyDefectMap[$code][$dateKey] = ($dailyDefectMap[$code][$dateKey] ?? 0) + 1;
                }
            }
        }

        // Format defects sorted descending
        uasort($defectMap, fn ($a, $b) => $b['count'] <=> $a['count']);
        $defects = [];
        $running = 0;
        foreach ($defectMap as $d) {
            $running += $d['count'];
            arsort($d['styles']);

            // Build top 2 styles + Others breakdown for Defect Detail table
            $allStylesForDefect = $d['styles'];
            $topStylesRows = [];
            $top2 = array_slice($allStylesForDefect, 0, 2, true);
            $top2Sum = 0;
            foreach ($top2 as $stName => $cnt) {
                $top2Sum += $cnt;
                $topStylesRows[] = [
                    'style' => $stName,
                    'is_others' => false,
                    'count' => $cnt,
                    'pct_of_defect' => $d['count'] > 0 ? round(($cnt / $d['count']) * 100, 2) : 0.0,
                ];
            }
            $remainingStyleCount = $d['count'] - $top2Sum;
            if ($remainingStyleCount > 0) {
                $topStylesRows[] = [
                    'style' => 'Others',
                    'is_others' => true,
                    'count' => $remainingStyleCount,
                    'pct_of_defect' => $d['count'] > 0 ? round(($remainingStyleCount / $d['count']) * 100, 2) : 0.0,
                ];
            }

            $defectColor = self::getDefectColor((string) $d['code'], (string) $d['name']);

            $defects[] = [
                'code' => $d['code'],
                'name' => $d['name'],
                'color' => $defectColor,
                'chip_text_color' => self::getDefectChipTextColor($defectColor),
                'count' => $d['count'],
                'percentage' => $totalDefects > 0 ? round(($d['count'] / $totalDefects) * 100, 2) : 0.0,
                'cumulative_percentage' => $totalDefects > 0 ? round(($running / $totalDefects) * 100, 2) : 0.0,
                'top_styles' => $topStylesRows,
            ];
        }

        // All Defect Detail totals
        $topStyleTotalCount = 0;
        foreach ($defects as $dItem) {
            foreach ($dItem['top_styles'] as $ts) {
                $topStyleTotalCount += $ts['count'];
            }
        }
        $top5DetailTotal = [
            'defect_count' => $totalDefects,
            'defect_pct' => $totalDefects > 0 ? 100.0 : 0.0,
            'top_style_count' => $topStyleTotalCount,
            'top_style_pct' => $totalDefects > 0 ? round(($topStyleTotalCount / $totalDefects) * 100, 2) : 0.0,
        ];

        // Daily date axis for Defect Monitoring line chart
        $dailyDates = [];
        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $dFrom = Carbon::parse($filters['date_from']);
            $dTo = Carbon::parse($filters['date_to']);
            $spanDays = (int) $dFrom->diffInDays($dTo) + 1;
            if ($spanDays <= 35) {
                $cursor = $dFrom->copy();
                while ($cursor->lte($dTo)) {
                    $key = $cursor->toDateString();
                    $dailyDates[] = [
                        'date' => $key,
                        'label' => $cursor->format('d M'),
                        'inspected' => $dailyInspectedMap[$key] ?? 0,
                    ];
                    $cursor->addDay();
                }
            }
        }
        if (empty($dailyDates) && ! empty($dailyInspectedMap)) {
            ksort($dailyInspectedMap);
            foreach ($dailyInspectedMap as $key => $insp) {
                $dailyDates[] = [
                    'date' => $key,
                    'label' => Carbon::parse($key)->format('d M'),
                    'inspected' => $insp,
                ];
            }
        }

        // Build per-defect daily series (rate % per day)
        $defectDailySeries = [];
        foreach ($defects as $d) {
            $code = $d['code'];
            $points = [];
            foreach ($dailyDates as $dd) {
                $dKey = $dd['date'];
                $insp = $dd['inspected'];
                $cnt = $dailyDefectMap[$code][$dKey] ?? 0;
                $rate = $insp > 0 ? round(($cnt / $insp) * 100, 2) : 0.0;
                $points[] = [
                    'date' => $dKey,
                    'label' => $dd['label'],
                    'count' => $cnt,
                    'inspected' => $insp,
                    'rate' => $rate,
                ];
            }
            $defectDailySeries[$code] = [
                'code' => $code,
                'name' => $d['name'],
                'color' => $d['color'],
                'chip_text_color' => $d['chip_text_color'] ?? self::getDefectChipTextColor((string) $d['color']),
                'points' => $points,
            ];
        }

        $failRate = $totalInspected > 0 ? round(($totalDefects / $totalInspected) * 100, 2) : 0.0;
        $passRate = $totalInspected > 0 ? round(max(0, 100 - $failRate), 2) : 0.0;
        $passQty = max(0, $totalInspected - $totalDefects);

        return [
            'total_inspected' => $totalInspected,
            'pass_qty' => $passQty,
            'total_defects' => $totalDefects,
            'pass_rate' => $passRate,
            'fail_rate' => $failRate,
            'defects' => $defects,
            'top5_detail_total' => $top5DetailTotal,
            'daily_dates' => $dailyDates,
            'defect_daily_series' => $defectDailySeries,
        ];
    }

    /**
     * Get impacted styles and reports for a specific cutwork deviation scale (-7 to +7).
     */
    public function getCutworkDeviationImpact(User $user, array $filters, int $scale): array
    {
        $scale = max(-7, min(7, $scale));
        $pointLabels = [
            'top_x' => 'Top X',
            'top_y' => 'Top Y',
            'center_x' => 'Center X',
            'center_y' => 'Center Y',
            'bottom_x' => 'Bottom X',
            'bottom_y' => 'Bottom Y',
        ];

        $reportQuery = $this->applyReportFilters(Report::query(), $user, $filters);
        $reportIds = $reportQuery->pluck('reports.id')->all();

        $approvedReportIds = empty($reportIds)
            ? []
            : ReportStage::whereIn('report_id', $reportIds)
                ->where('stage', 2)
                ->where('status', 'approved')
                ->pluck('report_id')
                ->all();

        if (empty($approvedReportIds)) {
            return [
                'scale' => $scale,
                'total_hits' => 0,
                'impact_styles' => [],
                'reports' => [],
            ];
        }

        $rows = CutworkRow::whereHas('cut', fn ($q) => $q->whereIn('report_id', $approvedReportIds))
            ->with(['cut.report'])
            ->get();

        $totalHits = 0;
        $styleMap = [];
        $reportItems = [];

        foreach ($rows as $row) {
            $matchedPoints = [];
            foreach ($pointLabels as $pk => $pLabel) {
                if ($row->{$pk} === null) {
                    continue;
                }
                $val = max(-7, min(7, (int) $row->{$pk}));
                if ($val === $scale) {
                    $matchedPoints[] = $pLabel;
                }
            }

            if (empty($matchedPoints)) {
                continue;
            }

            $report = $row->cut?->report;
            if (! $report) {
                continue;
            }

            $hits = count($matchedPoints);
            $totalHits += $hits;

            $styleKey = ($report->buyer ?? '-').'|'.($report->style ?? '-');
            if (! isset($styleMap[$styleKey])) {
                $styleMap[$styleKey] = [
                    'buyer' => $report->buyer ?? '-',
                    'style' => $report->style ?? '-',
                    'hits' => 0,
                    'report_ids' => [],
                    'panels' => [],
                    'points' => [],
                ];
            }
            $styleMap[$styleKey]['hits'] += $hits;
            $styleMap[$styleKey]['report_ids'][$report->id] = true;
            $panelName = $row->panel_name ?: 'UNKNOWN';
            $styleMap[$styleKey]['panels'][$panelName] = ($styleMap[$styleKey]['panels'][$panelName] ?? 0) + $hits;
            foreach ($matchedPoints as $mp) {
                $styleMap[$styleKey]['points'][$mp] = ($styleMap[$styleKey]['points'][$mp] ?? 0) + 1;
            }

            $reportItems[] = [
                'report_no' => $report->report_no ?? '-',
                'buyer' => $report->buyer ?? '-',
                'style' => $report->style ?? '-',
                'pno' => $report->pno ?? '-',
                'panel_name' => $panelName,
                'size_label' => $row->size_label ?? '-',
                'points' => $matchedPoints,
                'hits' => $hits,
                'result' => $row->result ?? 'ok',
            ];
        }

        $impactStyles = [];
        foreach ($styleMap as $st) {
            arsort($st['panels']);
            arsort($st['points']);
            $impactStyles[] = [
                'buyer' => $st['buyer'],
                'style' => $st['style'],
                'hits' => $st['hits'],
                'reports_count' => count($st['report_ids']),
                'top_panels' => array_slice($st['panels'], 0, 3, true),
                'top_points' => array_slice($st['points'], 0, 3, true),
            ];
        }
        usort($impactStyles, fn ($a, $b) => $b['hits'] <=> $a['hits']);
        usort($reportItems, fn ($a, $b) => $b['hits'] <=> $a['hits']);

        return [
            'scale' => $scale,
            'total_hits' => $totalHits,
            'impact_styles' => $impactStyles,
            'reports' => array_slice($reportItems, 0, 50),
        ];
    }
}
