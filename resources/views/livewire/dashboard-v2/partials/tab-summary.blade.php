@php
    $scores = $summaryScores ?? [];
    $overall = $scores['overall_score'] ?? null;
    $overallDelta = $scores['overall_delta'] ?? null;

    $priorPeriod = $scores['prior_period'] ?? ['days' => 30, 'label' => '-'];
    $priorDays = (int) ($priorPeriod['days'] ?? 30);
    $priorLabel = (string) ($priorPeriod['label'] ?? '-');
    $priorScores = $scores['prior'] ?? [];

    $spSum = $scores['spreading_summary'] ?? ['total_reports' => 0, 'total_cuts' => 0, 'total_layers' => 0, 'total_rolls' => 0];
    $spLayersDelta = $scores['spreading_layers_delta'] ?? null;
    $spLayersPct = $scores['spreading_layers_pct'] ?? null;
    $priorSpLayers = (int) ($priorScores['spreading_summary']['total_layers'] ?? 0);

    $cw = $cutworkAnalysis ?? [];
    $cwTotal = (int) ($cw['total_points'] ?? 0);
    $cwOk = (int) ($cw['ok_points'] ?? 0);
    $cwFail = (int) ($cw['fail_points'] ?? 0);
    $cwScore = $scores['cutwork_score'] ?? null;
    $cwDelta = $scores['cutwork_delta'] ?? null;
    $cwColor = $cwScore === null
        ? 'text-slate-500 dark:text-slate-400'
        : ($cwScore >= 95 ? 'text-emerald-600 dark:text-emerald-400' : ($cwScore >= 85 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400'));

    $pn = $panelV2 ?? [];
    $pnInspected = (int) ($pn['total_inspected'] ?? 0);
    $pnPass = (int) ($pn['pass_qty'] ?? max(0, $pnInspected - (int) ($pn['total_defects'] ?? 0)));
    $pnDefects = (int) ($pn['total_defects'] ?? 0);
    $pnFailRate = (float) ($pn['fail_rate'] ?? 0);
    $pnScore = $scores['panel_score'] ?? null;
    $pnDelta = $scores['panel_delta'] ?? null;
    $pnColor = $pnScore === null
        ? 'text-slate-500 dark:text-slate-400'
        : ($pnScore >= 95 ? 'text-emerald-600 dark:text-emerald-400' : ($pnScore >= 85 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400'));

    $formatBadge = static function (?float $delta): array {
        if ($delta === null) {
            return ['text' => 'Initial Period', 'cls' => 'bg-slate-100 text-[#475569] border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'];
        }
        if ($delta > 0) {
            return ['text' => 'Up', 'cls' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60'];
        }
        if ($delta < 0) {
            return ['text' => 'Down', 'cls' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800/60'];
        }

        return ['text' => 'Stable', 'cls' => 'bg-slate-100 text-[#475569] border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'];
    };

    $cwBadge = $formatBadge($cwDelta);
    $pnBadge = $formatBadge($pnDelta);

    $kpiMotionKey = substr(md5(json_encode([
        $dateFrom ?? null,
        $dateTo ?? null,
        $factoryIds ?? [],
        $buyers ?? [],
        $styles ?? [],
        $items ?? [],
        $overall,
        $cwScore,
        $pnScore,
        $spSum['total_layers'] ?? 0,
    ])), 0, 10);
@endphp

@once
    <script>
        window.dashboardKpiCounter = function (target, decimals, delayMs, durationMs) {
            return {
                target: target,
                decimals: decimals || 0,
                delayMs: delayMs || 0,
                durationMs: durationMs || 1000,
                display: target === null ? '-' : new Intl.NumberFormat('en-US', {
                    minimumFractionDigits: decimals || 0,
                    maximumFractionDigits: decimals || 0,
                }).format(target),
                rafId: null,
                timerId: null,
                formatVal(val) {
                    return new Intl.NumberFormat('en-US', {
                        minimumFractionDigits: this.decimals,
                        maximumFractionDigits: this.decimals,
                    }).format(val);
                },
                init() {
                    if (this.target === null || Number.isNaN(Number(this.target))) {
                        this.display = '-';
                        return;
                    }
                    const endVal = Number(this.target);
                    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        this.display = this.formatVal(endVal);
                        return;
                    }
                    this.display = this.formatVal(0);
                    this.timerId = setTimeout(() => {
                        const start = performance.now();
                        const step = (now) => {
                            const progress = Math.min(1, (now - start) / this.durationMs);
                            const eased = 1 - Math.pow(1 - progress, 3);
                            this.display = this.formatVal(endVal * eased);
                            if (progress < 1) {
                                this.rafId = requestAnimationFrame(step);
                            } else {
                                this.display = this.formatVal(endVal);
                            }
                        };
                        this.rafId = requestAnimationFrame(step);
                    }, this.delayMs);
                },
                destroy() {
                    if (this.timerId) clearTimeout(this.timerId);
                    if (this.rafId) cancelAnimationFrame(this.rafId);
                },
            };
        };
    </script>
@endonce

<!-- Row 1: KPI Summary (4 Columns Compact TV Mode) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 items-stretch">
    <!-- 1. Overall Score (Dark Card) -->
    <div class="min-w-0 rounded-[12px] bg-[#0f172a] dark:bg-slate-950 border border-slate-800 px-3 py-2 text-white shadow-xs flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-slate-300 leading-none">Overall Score</span>
            @if ($overallDelta !== null)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold leading-none {{ $overallDelta > 0 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : ($overallDelta < 0 ? 'bg-rose-500/20 text-rose-300 border border-rose-400/30' : 'bg-white/10 text-slate-300 border border-white/15') }}">
                    {{ $overallDelta > 0 ? 'Up' : ($overallDelta < 0 ? 'Down' : 'Stable') }}
                </span>
            @else
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold leading-none bg-white/10 text-slate-300">Initial Period</span>
            @endif
        </div>

        <div class="my-1 space-y-0.5">
            <div class="flex items-baseline gap-1">
                <span
                    wire:key="kpi-overall-{{ $kpiMotionKey }}"
                    x-data="window.dashboardKpiCounter(@js($overall !== null ? (float) $overall : null), 2, 0, 1000)"
                    x-text="display"
                    class="text-xl xl:text-[23px] font-bold tracking-tight text-white leading-none tabular-nums"
                >{{ $overall !== null ? number_format($overall, 2) : '-' }}</span>
                <span class="text-[11px] font-bold text-slate-400">%</span>
            </div>
            <div
                class="text-[10.5px] font-semibold flex flex-wrap items-center gap-1 leading-tight"
                title="Comparison period: {{ $priorLabel }} ({{ $priorDays }} days)"
            >
                @if ($overallDelta !== null)
                    <span class="{{ $overallDelta > 0 ? 'text-emerald-400' : ($overallDelta < 0 ? 'text-rose-400' : 'text-slate-300') }}">
                        {{ $overallDelta > 0 ? '▲ +' : ($overallDelta < 0 ? '▼ ' : '') }}{{ number_format($overallDelta, 2) }}%
                    </span>
                    <span class="text-slate-400">vs Previous period ({{ $priorDays }} days)</span>
                @else
                    <span class="text-slate-400">No Previous period data ({{ $priorDays }} days)</span>
                @endif
            </div>
        </div>

        <div class="pt-1 border-t border-white/10 text-[10.5px] text-slate-300 flex items-center justify-between gap-2 leading-tight">
            <span class="truncate">Average of Cutting &amp; 100% Panel</span>
            <span class="font-bold text-slate-100 whitespace-nowrap">{{ number_format($scores['report_count'] ?? 0) }} reports</span>
        </div>
    </div>

    <!-- 2. Cutting Accuracy -->
    <button
        type="button"
        onclick="document.getElementById('section-cutwork-spreading')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
        class="min-w-0 group text-left rounded-[12px] border border-[#E2E8F0] dark:border-slate-800 bg-white dark:bg-slate-900 px-3 py-2 shadow-xs hover:border-blue-400 dark:hover:border-blue-600 transition-all cursor-pointer flex flex-col justify-between"
    >
        <div class="flex items-center justify-between gap-2 w-full">
            <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-blue-700 dark:text-blue-300 leading-none">
                Cutting Accuracy
            </span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold leading-none border {{ $cwBadge['cls'] }}">
                {{ $cwBadge['text'] }}
            </span>
        </div>

        <div class="my-1 space-y-0.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-baseline gap-1">
                    <span
                        wire:key="kpi-cutwork-{{ $kpiMotionKey }}"
                        x-data="window.dashboardKpiCounter(@js($cwScore !== null ? (float) $cwScore : null), 2, 60, 1000)"
                        x-text="display"
                        class="text-xl xl:text-[23px] font-bold tracking-tight {{ $cwColor }} leading-none tabular-nums"
                    >{{ $cwScore !== null ? number_format($cwScore, 2) : '-' }}</span>
                    <span class="text-[11px] font-bold text-[#64748B] dark:text-slate-400">%</span>
                </div>
                <div class="flex flex-col items-end justify-center gap-0.5 leading-tight tabular-nums text-[11px] whitespace-nowrap shrink-0">
                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($cwOk) }} Pass</span>
                    <span class="font-semibold text-rose-600 dark:text-rose-400">{{ number_format($cwFail) }} Fail</span>
                </div>
            </div>
            <div
                class="text-[10.5px] font-semibold flex items-center justify-between gap-1.5 leading-tight"
                title="Comparison period: {{ $priorLabel }} ({{ $priorDays }} days)"
            >
                <div class="flex flex-wrap items-center gap-1 min-w-0">
                    @if ($cwDelta !== null)
                        <span class="{{ $cwDelta > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($cwDelta < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-[#475569] dark:text-slate-300') }}">
                            {{ $cwDelta > 0 ? '▲ +' : ($cwDelta < 0 ? '▼ ' : '') }}{{ number_format($cwDelta, 2) }}%
                        </span>
                        <span class="text-[#64748B] dark:text-slate-400">vs Previous period ({{ $priorDays }} days)</span>
                    @else
                        <span class="text-[#64748B] dark:text-slate-400">No Previous period data ({{ $priorDays }} days)</span>
                    @endif
                </div>
                <span class="text-[9.5px] italic font-normal text-slate-400 dark:text-slate-500 whitespace-nowrap shrink-0">(measurement point)</span>
            </div>
        </div>

        <div class="pt-1 border-t border-slate-200 dark:border-slate-800 text-[10.5px] text-[#475569] dark:text-slate-300 flex items-center justify-between gap-2 w-full leading-tight">
            <span class="truncate">{{ number_format($cwTotal) }} measurement points (&plusmn;1/16")</span>
            <span class="font-bold text-blue-600 dark:text-blue-400 inline-flex items-center gap-0.5 group-hover:translate-x-0.5 transition-transform whitespace-nowrap">
                Cutwork &darr;
            </span>
        </div>
    </button>

    <!-- 3. 100% Panel Inspection -->
    <button
        type="button"
        onclick="document.getElementById('section-panel-inspection')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
        class="min-w-0 group text-left rounded-[12px] border border-[#E2E8F0] dark:border-slate-800 bg-white dark:bg-slate-900 px-3 py-2 shadow-xs hover:border-emerald-400 dark:hover:border-emerald-600 transition-all cursor-pointer flex flex-col justify-between"
    >
        <div class="flex items-center justify-between gap-2 w-full">
            <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-300 leading-none">
                100% Panel Inspection
            </span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold leading-none border {{ $pnBadge['cls'] }}">
                {{ $pnBadge['text'] }}
            </span>
        </div>

        <div class="my-1 space-y-0.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-baseline gap-1">
                    <span
                        wire:key="kpi-panel-{{ $kpiMotionKey }}"
                        x-data="window.dashboardKpiCounter(@js($pnScore !== null ? (float) $pnScore : null), 2, 120, 1000)"
                        x-text="display"
                        class="text-xl xl:text-[23px] font-bold tracking-tight {{ $pnColor }} leading-none tabular-nums"
                    >{{ $pnScore !== null ? number_format($pnScore, 2) : '-' }}</span>
                    <span class="text-[11px] font-bold text-[#64748B] dark:text-slate-400">%</span>
                </div>
                <div class="flex flex-col items-end justify-center gap-0.5 leading-tight tabular-nums text-[11px] whitespace-nowrap shrink-0">
                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($pnPass) }} No Defect</span>
                    <span class="font-semibold text-rose-600 dark:text-rose-400">{{ number_format($pnDefects) }} Defect</span>
                </div>
            </div>
            <div
                class="text-[10.5px] font-semibold flex items-center justify-between gap-1.5 leading-tight"
                title="Comparison period: {{ $priorLabel }} ({{ $priorDays }} days)"
            >
                <div class="flex flex-wrap items-center gap-1 min-w-0">
                    @if ($pnDelta !== null)
                        <span class="{{ $pnDelta > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($pnDelta < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-[#475569] dark:text-slate-300') }}">
                            {{ $pnDelta > 0 ? '▲ +' : ($pnDelta < 0 ? '▼ ' : '') }}{{ number_format($pnDelta, 2) }}%
                        </span>
                        <span class="text-[#64748B] dark:text-slate-400">vs Previous period ({{ $priorDays }} days)</span>
                    @else
                        <span class="text-[#64748B] dark:text-slate-400">No Previous period data ({{ $priorDays }} days)</span>
                    @endif
                </div>
                <span class="text-[9.5px] italic font-normal text-slate-400 dark:text-slate-500 whitespace-nowrap shrink-0">(panel)</span>
            </div>
        </div>

        <div class="pt-1 border-t border-slate-200 dark:border-slate-800 text-[10.5px] text-[#475569] dark:text-slate-300 flex items-center justify-between gap-2 w-full leading-tight">
            <span class="truncate">{{ number_format($pnInspected) }} panels (Defect {{ number_format($pnFailRate, 2) }}%)</span>
            <span class="font-bold text-blue-600 dark:text-blue-400 inline-flex items-center gap-0.5 group-hover:translate-x-0.5 transition-transform whitespace-nowrap">
                100% Panel &darr;
            </span>
        </div>
    </button>

    <!-- 4. Total Spreading -->
    <button
        type="button"
        onclick="document.getElementById('section-cutwork-spreading')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
        class="min-w-0 group text-left rounded-[12px] border border-[#E2E8F0] dark:border-slate-800 bg-white dark:bg-slate-900 px-3 py-2 shadow-xs hover:border-amber-400 dark:hover:border-amber-600 transition-all cursor-pointer flex flex-col justify-between"
    >
        <div class="flex items-center justify-between gap-2 w-full">
            <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-amber-700 dark:text-amber-300 leading-none">
                Total Spreading
            </span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold leading-none bg-amber-100/90 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                {{ number_format($spSum['total_reports']) }} reports
            </span>
        </div>

        <div class="my-1 space-y-0.5">
            <div class="flex items-baseline gap-1.5 flex-wrap">
                <span
                    wire:key="kpi-spreading-{{ $kpiMotionKey }}"
                    x-data="window.dashboardKpiCounter(@js((int) ($spSum['total_layers'] ?? 0)), 0, 180, 1000)"
                    x-text="display"
                    class="text-xl xl:text-[23px] font-bold tracking-tight text-slate-900 dark:text-white leading-none tabular-nums"
                >{{ number_format($spSum['total_layers']) }}</span>
                <span class="text-[11px] font-bold text-[#475569] dark:text-slate-300">layers</span>
            </div>
            <div
                class="text-[10.5px] font-semibold flex flex-wrap items-center gap-1 leading-tight"
                title="Comparison period: {{ $priorLabel }} ({{ number_format($priorSpLayers) }} layers)"
            >
                @if ($spLayersDelta !== null)
                    <span class="{{ $spLayersDelta > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($spLayersDelta < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-[#475569] dark:text-slate-300') }}">
                        {{ $spLayersDelta > 0 ? '▲ +' : ($spLayersDelta < 0 ? '▼ ' : '') }}{{ number_format($spLayersDelta) }} layers
                        @if ($spLayersPct !== null)
                            ({{ $spLayersPct > 0 ? '+' : '' }}{{ number_format($spLayersPct, 1) }}%)
                        @endif
                    </span>
                    <span class="text-[#64748B] dark:text-slate-400">vs Previous period ({{ $priorDays }} days)</span>
                @else
                    <span class="text-[#64748B] dark:text-slate-400">No Previous period data ({{ $priorDays }} days)</span>
                @endif
            </div>
        </div>

        <div class="pt-1 border-t border-slate-200 dark:border-slate-800 text-[10.5px] text-[#475569] dark:text-slate-300 flex items-center justify-between gap-2 w-full leading-tight">
            <span class="truncate">{{ number_format($spSum['total_cuts']) }} cuts &bull; {{ number_format($spSum['total_rolls']) }} rolls</span>
            <span class="font-bold text-blue-600 dark:text-blue-400 inline-flex items-center gap-0.5 group-hover:translate-x-0.5 transition-transform whitespace-nowrap">
                Spreading &darr;
            </span>
        </div>
    </button>
</div>
