@php
    $pv2 = $panelV2 ?? [];
    $totalInspected = (int) ($pv2['total_inspected'] ?? 0);
    $totalDefects = (int) ($pv2['total_defects'] ?? 0);
    $passRate = (float) ($pv2['pass_rate'] ?? 0.0);
    $failRate = (float) ($pv2['fail_rate'] ?? 0.0);

    $formatDefectName = static fn (string $name): string => str_ireplace('Cutting Accuration', 'Cutting Accuracy', $name);

    $defects = $pv2['defects'] ?? [];
    $top10Defects = array_slice($defects, 0, 10);

    $maxTop10Pct = 0.0;
    foreach ($top10Defects as $td) {
        if ((float) ($td['percentage'] ?? 0) > $maxTop10Pct) {
            $maxTop10Pct = (float) $td['percentage'];
        }
    }
    $paretoStepPct = $maxTop10Pct <= 35 ? 5 : 10;
    $paretoAxisMaxPct = max($paretoStepPct * 3, (int) (ceil(($maxTop10Pct * 1.18) / $paretoStepPct) * $paretoStepPct));
    $paretoTicks = range(0, $paretoAxisMaxPct, $paretoStepPct);
    $top10MotionKey = substr(md5(json_encode(array_map(
        static fn (array $d): array => [$d['code'] ?? '', $d['count'] ?? 0, $d['percentage'] ?? 0],
        $top10Defects
    ))), 0, 10);
@endphp

<!-- Row 2 Kiri: 100% INSPECTION - TOP 10 DEFECT (Mode TV Compact) -->
<div class="min-w-0 h-full min-h-[280px] lg:min-h-0 rounded-[12px] border border-[#E2E8F0] dark:border-slate-800 bg-white dark:bg-slate-900 p-2.5 shadow-xs flex flex-col gap-1.5 overflow-hidden">
    <div class="shrink-0">
        <div class="flex items-center justify-between gap-1.5">
            <h3 class="min-w-0 flex items-center gap-1.5 text-[11.5px] leading-none truncate">
                <span class="h-2 w-2 rounded-full bg-rose-500 shrink-0"></span>
                <span class="font-bold uppercase tracking-wider text-rose-700 dark:text-rose-400 shrink-0">Top 10 Defect</span>
                <span class="text-slate-400 dark:text-slate-500 shrink-0">&bull;</span>
                <span class="italic font-normal normal-case tracking-normal text-[10.5px] text-slate-500 dark:text-slate-400 truncate">100% Panel Inspection</span>
            </h3>
            <span wire:loading.remove wire:target="openPanelDrilldown" class="text-[10px] font-medium text-[#475569] dark:text-slate-300 shrink-0">Click bar</span>
            <span wire:loading.flex wire:target="openPanelDrilldown" style="display: none;" class="items-center gap-1 px-1.5 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-[10px] font-bold text-blue-700 dark:text-blue-300 shrink-0">
                <svg class="h-2.5 w-2.5 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Loading...</span>
            </span>
        </div>
    </div>

    @if (empty($top10Defects))
        <div class="flex-1 min-h-0 flex items-center justify-center text-xs font-medium text-[#475569] dark:text-slate-300">
            No defects recorded in this period.
        </div>
    @else
        <div
            wire:loading.class="opacity-60 pointer-events-none"
            wire:target="openPanelDrilldown"
            class="flex-1 min-h-0 flex flex-col justify-between transition-opacity duration-150"
        >
            <!-- Horizontal Bar Rows (Top 10) -->
            <div wire:key="top10-bars-{{ $top10MotionKey }}" class="flex-1 min-h-0 flex flex-col justify-between gap-0">
                @foreach ($top10Defects as $idx => $d)
                    @php
                        $displayName = $formatDefectName($d['name']);
                        $barColor = $d['color'] ?? \App\Services\DashboardService::getDefectColor((string) ($d['code'] ?? ''), (string) ($d['name'] ?? ''));
                        $pctVal = (float) ($d['percentage'] ?? 0);
                        $barWidthPct = min(100, round(($pctVal / $paretoAxisMaxPct) * 100, 2));
                        $barDelayMs = $idx * 55;
                        $labelDelayMs = $barDelayMs + 260;
                    @endphp
                    <button
                        type="button"
                        wire:click="openPanelDrilldown('defect', '{{ $d['code'] }}', 'Defect Code: [{{ $d['code'] }}] {{ $displayName }}')"
                        title="[{{ $d['code'] }}] {{ $displayName }} — {{ number_format($d['count']) }} pcs ({{ number_format($pctVal, 2) }}%) — Click for details"
                        class="w-full flex items-center group cursor-pointer rounded py-0 hover:bg-slate-50/90 dark:hover:bg-slate-800/50 transition text-left flex-1 min-h-[16px]"
                    >
                        <!-- Left Label -->
                        <span class="w-24 xl:w-28 shrink-0 pr-1.5 text-right text-[10px] font-semibold text-[#475569] dark:text-slate-200 group-hover:text-blue-700 dark:group-hover:text-blue-400 truncate leading-none">
                            [{{ $d['code'] }}] {{ $displayName }}
                        </span>

                        <!-- Right Bar Plot Area -->
                        <span class="relative flex-1 flex items-center h-full border-l border-slate-200 dark:border-slate-700/80 pr-14">
                            @foreach ($paretoTicks as $tIdx => $tick)
                                @if ($tIdx > 0)
                                    @php $tickLeft = round(($tick / $paretoAxisMaxPct) * 100, 4); @endphp
                                    <span
                                        class="pointer-events-none absolute top-0 bottom-0 border-l border-slate-100 dark:border-slate-800/70"
                                        style="left: {{ $tickLeft }}%;"
                                    ></span>
                                @endif
                            @endforeach

                            <!-- Colored Rounded Bar + Value at Tip -->
                            <span class="relative z-10 flex items-center w-full">
                                <span
                                    class="h-2.5 rounded-r-full rounded-l-[2px] transition-all duration-300 group-hover:brightness-110 shrink-0 motion-bar-grow-x"
                                    style="width: {{ max(1.5, $barWidthPct) }}%; background-color: {{ $barColor }}; animation-delay: {{ $barDelayMs }}ms;"
                                ></span>
                                <span
                                    class="ml-1 text-[10px] font-bold text-slate-900 dark:text-white whitespace-nowrap tabular-nums leading-none motion-label-fade"
                                    style="animation-delay: {{ $labelDelayMs }}ms;"
                                >
                                    {{ number_format($pctVal, 2) }}%
                                    <span class="font-semibold text-[#64748B] dark:text-slate-400">({{ number_format($d['count']) }})</span>
                                </span>
                            </span>
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- X-Axis Percentage Ticks -->
            <div class="shrink-0 flex items-center mt-0.5">
                <span class="w-24 xl:w-28 shrink-0 pr-1.5"></span>
                <div class="relative flex-1 h-3.5 border-t border-slate-200 dark:border-slate-700/80 mr-14">
                    @foreach ($paretoTicks as $tick)
                        @php $tickPos = round(($tick / $paretoAxisMaxPct) * 100, 4); @endphp
                        <span
                            class="absolute top-0.5 -translate-x-1/2 text-[10px] font-semibold text-[#475569] dark:text-slate-400 tabular-nums leading-none"
                            style="left: {{ $tickPos }}%;"
                        >{{ $tick }}%</span>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
