<?php

namespace App\Livewire\Dashboard;

use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Cutting Inspection Dashboard V2')]
class DashboardV2 extends Component
{
    #[Url]
    public ?string $dateFrom = null;

    #[Url]
    public ?string $dateTo = null;

    #[Url]
    public array $factoryIds = [];

    #[Url]
    public array $buyers = [];

    #[Url]
    public array $styles = [];

    #[Url]
    public array $items = [];

    public array $pendingFactoryIds = [];

    public array $pendingBuyers = [];

    public array $pendingStyles = [];

    public array $pendingItems = [];

    public string $spreadingChartMetric = 'layers'; // layers | cuts | rolls

    public ?int $selectedCutworkScale = null;

    public array $selectedMonitorDefectCodes = [];

    public bool $monitorCodesInitialized = false;

    public ?string $drilldownType = null;

    public ?string $drilldownKey = null;

    public ?string $drilldownTitle = null;

    public function mount(DashboardService $dashboardService): void
    {
        $user = Auth::user();
        $this->factoryIds = $dashboardService->resolveFactoryIds($user, $this->factoryIds);
        $this->pendingFactoryIds = $this->factoryIds;
        $this->pendingBuyers = $this->buyers;
        $this->pendingStyles = $this->styles;
        $this->pendingItems = $this->items;

        if (! $this->dateFrom || ! $this->dateTo) {
            $now = Carbon::now('Asia/Jakarta');
            $this->dateFrom = $now->copy()->subDays(29)->toDateString();
            $this->dateTo = $now->toDateString();
        }
    }

    public function setDateRange(string $from, string $to): void
    {
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $this->dateFrom = $from;
        $this->dateTo = $to;
        $this->monitorCodesInitialized = false;
    }

    public function applyPreset(string $preset): void
    {
        $now = Carbon::now('Asia/Jakarta');
        $this->dateTo = $now->toDateString();
        $this->dateFrom = match ($preset) {
            '7d' => $now->copy()->subDays(6)->toDateString(),
            'this_month' => $now->copy()->startOfMonth()->toDateString(),
            default => $now->copy()->subDays(29)->toDateString(),
        };
        $this->monitorCodesInitialized = false;
    }

    public function applyFilters(DashboardService $dashboardService): void
    {
        $user = Auth::user();
        $cleanFactories = array_values(array_unique(array_map('intval', array_filter(
            $this->pendingFactoryIds,
            fn ($v) => $v !== null && $v !== ''
        ))));

        $this->factoryIds = $dashboardService->resolveFactoryIds($user, $cleanFactories);
        $this->buyers = array_values(array_unique(array_filter($this->pendingBuyers, fn ($v) => $v !== null && $v !== '')));
        $this->styles = array_values(array_unique(array_filter($this->pendingStyles, fn ($v) => $v !== null && $v !== '')));
        $this->items = array_values(array_unique(array_filter($this->pendingItems, fn ($v) => $v !== null && $v !== '')));

        $this->pruneDependentFilters($dashboardService, $user, pruneBuyers: true);

        $this->pendingFactoryIds = $this->factoryIds;
        $this->pendingBuyers = $this->buyers;
        $this->pendingStyles = $this->styles;
        $this->pendingItems = $this->items;

        $this->monitorCodesInitialized = false;
    }

    public function resetFilters(): void
    {
        $user = Auth::user();
        $this->buyers = [];
        $this->styles = [];
        $this->items = [];
        $this->pendingBuyers = [];
        $this->pendingStyles = [];
        $this->pendingItems = [];
        $this->monitorCodesInitialized = false;

        if ($user->isAdmin()) {
            $this->factoryIds = [];
            $this->pendingFactoryIds = [];
        }
    }

    public function addMonitorDefectCode(string $code): void
    {
        $code = trim($code);
        if ($code === '' || in_array($code, $this->selectedMonitorDefectCodes, true)) {
            return;
        }

        $this->selectedMonitorDefectCodes[] = $code;
        $this->monitorCodesInitialized = true;
    }

    public function removeMonitorDefectCode(string $code): void
    {
        $this->selectedMonitorDefectCodes = array_values(array_filter(
            $this->selectedMonitorDefectCodes,
            fn ($c) => $c !== $code
        ));
        $this->monitorCodesInitialized = true;
    }

    protected function pruneDependentFilters(
        DashboardService $dashboardService,
        $user,
        bool $pruneBuyers = false,
        bool $pruneStyles = true
    ): void {
        $options = $dashboardService->getFilterOptions($user, $this->factoryIds, $this->buyers, $this->styles);

        if ($pruneBuyers) {
            $this->buyers = array_values(array_intersect($this->buyers, $options['buyers']));
            $options = $dashboardService->getFilterOptions($user, $this->factoryIds, $this->buyers, $this->styles);
        }

        if ($pruneStyles) {
            $this->styles = array_values(array_intersect($this->styles, $options['styles']));
            $options = $dashboardService->getFilterOptions($user, $this->factoryIds, $this->buyers, $this->styles);
        }

        $this->items = array_values(array_intersect($this->items, $options['items']));
    }

    public function setSpreadingChartMetric(string $metric): void
    {
        if (in_array($metric, ['layers', 'cuts', 'rolls'], true)) {
            $this->spreadingChartMetric = $metric;
        }
    }

    public function selectCutworkScale(?int $scale): void
    {
        if ($scale === null || $this->selectedCutworkScale === $scale) {
            $this->selectedCutworkScale = null;

            return;
        }

        $this->selectedCutworkScale = max(-7, min(7, $scale));
    }

    public function clearCutworkScale(): void
    {
        $this->selectedCutworkScale = null;
    }

    public function openPanelDrilldown(string $type, string $key, string $title = ''): void
    {
        $this->drilldownType = $type;
        $this->drilldownKey = $key;
        $this->drilldownTitle = $title ?: ($type === 'part' ? "Panel: {$key}" : "Defect Code: {$key}");
    }

    public function closePanelDrilldown(): void
    {
        $this->closeDrilldown();
    }

    public function closeDrilldown(): void
    {
        $this->drilldownType = null;
        $this->drilldownKey = null;
        $this->drilldownTitle = null;
    }

    public function render(DashboardService $dashboardService)
    {
        $user = Auth::user();
        $resolvedFactoryIds = $dashboardService->resolveFactoryIds($user, $this->factoryIds);

        $filterOptions = $dashboardService->getFilterOptions(
            $user,
            $user->isAdmin() ? [] : $resolvedFactoryIds,
            [],
            []
        );
        $filterMatrix = $dashboardService->getFilterMatrix($user);

        $refDate = Carbon::now('Asia/Jakarta');
        if (! $this->dateFrom || ! $this->dateTo) {
            $this->dateFrom = $refDate->copy()->subDays(29)->toDateString();
            $this->dateTo = $refDate->toDateString();
        }

        $startDate = Carbon::parse($this->dateFrom);
        $endDate = Carbon::parse($this->dateTo);
        $daysCount = (int) $startDate->diffInDays($endDate) + 1;

        $periodInfo = [
            'days' => $daysCount,
            'label' => "{$startDate->format('d M')} - {$endDate->format('d M Y')} ({$daysCount} days)",
        ];

        $filters = [
            'factory_id' => $resolvedFactoryIds,
            'buyer' => $this->buyers,
            'style' => $this->styles,
            'item' => $this->items,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ];

        $data = [
            'user' => $user,
            'filterOptions' => $filterOptions,
            'filterMatrix' => $filterMatrix,
            'periodInfo' => $periodInfo,
            'summaryScores' => $dashboardService->getV2SummaryScores($user, $filters),
            'spreadingV2' => $dashboardService->getSpreadingV2Data($user, $filters),
            'cutworkAnalysis' => $dashboardService->getCutworkAnalysis($user, $filters),
            'cutworkDeviationImpact' => $this->selectedCutworkScale !== null
                ? $dashboardService->getCutworkDeviationImpact($user, $filters, $this->selectedCutworkScale)
                : null,
        ];

        $panelV2 = $dashboardService->getPanelInspectionV2Data($user, $filters);
        $availableCodes = array_column($panelV2['defects'] ?? [], 'code');

        if (! $this->monitorCodesInitialized) {
            $this->selectedMonitorDefectCodes = array_slice($availableCodes, 0, 3);
            $this->monitorCodesInitialized = true;
        } else {
            $this->selectedMonitorDefectCodes = array_values(array_intersect(
                $this->selectedMonitorDefectCodes,
                $availableCodes
            ));
        }

        $data['panelV2'] = $panelV2;
        $data['panelDrilldown'] = ($this->drilldownType && $this->drilldownKey)
            ? $dashboardService->getPanelDrilldown($user, $filters, $this->drilldownType, $this->drilldownKey)
            : null;

        return view('livewire.dashboard-v2.dashboard-v2', $data);
    }
}
