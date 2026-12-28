@php
    $pv2 = $panelV2 ?? [];
    $formatDefectName = static fn (string $name): string => str_ireplace('Cutting Accuration', 'Cutting Accuracy', $name);

    $defects = $pv2['defects'] ?? [];
    $dailyDates = $pv2['daily_dates'] ?? [];
    $defectDailySeries = $pv2['defect_daily_series'] ?? [];
    $selectedCodes = $selectedMonitorDefectCodes ?? [];

    $activeSeries = [];
    foreach ($selectedCodes as $code) {
        if (isset($defectDailySeries[$code])) {
            $activeSeries[] = $defectDailySeries[$code];
        }
    }

    $unselectedDefects = array_values(array_filter(
        $defects,
        fn ($d) => ! in_array($d['code'], $selectedCodes, true)
    ));

    // Compute chart geometry with bottom Y-offset so 0.00% markers never collide with the X-axis baseline
    $maxRateRaw = 0.0;
    foreach ($activeSeries as $ser) {
        foreach ($ser['points'] as $pt) {
            if ($pt['rate'] > $maxRateRaw) {
                $maxRateRaw = $pt['rate'];
            }
        }
    }
    if ($maxRateRaw <= 0) {
        $yMax = 0.40;
    } elseif ($maxRateRaw <= 0.25) {
        $yMax = round(max(0.16, ceil(($maxRateRaw * 1.25) * 25) / 25), 2);
    } else {
        $yMax = ceil(($maxRateRaw * 1.25) * 10) / 10;
    }

    $svgW = 620;
    $svgH = 210;
    $padL = 42;
    $padR = 10;
    $padT = 20;
    $padB = 20;
    $yBottomOffset = 7;
    $plotStartX = $padL + 8;
    $plotW = ($svgW - $padR) - $plotStartX;
    $plotH = $svgH - $padT - $padB;
    $usableH = $plotH - $yBottomOffset;
    $zeroY = $padT + $usableH;
    $axisBottomY = $padT + $plotH;
    $numDates = count($dailyDates);
    $labelStep = $numDates > 8 ? (int) ceil($numDates / 5) : 1;
    $chartRevealKey = substr(md5(json_encode([
        array_column($dailyDates, 'date'),
        array_column($activeSeries, 'code'),
        array_map(static fn (array $s): array => array_column($s['points'] ?? [], 'rate'), $activeSeries),
    ])), 0, 10);

    // Monotone cubic interpolation (Fritsch-Carlson) for smooth curves without overshoot below 0.00%
    $buildSmoothSvgPaths = static function (array $pts, float $baselineY): array {
        $n = count($pts);
        if ($n === 0) {
            return ['line' => '', 'activeLine' => '', 'zeroLine' => '', 'area' => ''];
        }
        if ($n === 1) {
            $single = "M {$pts[0]['x']},{$pts[0]['y']}";

            return [
                'line' => $single,
                'activeLine' => ($pts[0]['pt']['rate'] ?? 0) > 0 ? $single : '',
                'zeroLine' => ($pts[0]['pt']['rate'] ?? 0) <= 0 ? $single : '',
                'area' => '',
            ];
        }

        $dxs = [];
        $slopes = [];
        for ($i = 0; $i < $n - 1; $i++) {
            $dx = $pts[$i + 1]['x'] - $pts[$i]['x'];
            $dy = $pts[$i + 1]['y'] - $pts[$i]['y'];
            $dxs[] = $dx;
            $slopes[] = $dx != 0.0 ? ($dy / $dx) : 0.0;
        }

        $tangents = [$slopes[0]];
        for ($i = 1; $i < $n - 1; $i++) {
            if ($slopes[$i - 1] * $slopes[$i] <= 0) {
                $tangents[] = 0.0;
            } else {
                $dxPrev = $dxs[$i - 1];
                $dxNext = $dxs[$i];
                $common = $dxPrev + $dxNext;
                $tangents[] = $common > 0
                    ? (3 * $common) / ((($common + $dxNext) / $slopes[$i - 1]) + (($common + $dxPrev) / $slopes[$i]))
                    : 0.0;
            }
        }
        $tangents[] = $slopes[$n - 2];

        $linePath = "M {$pts[0]['x']},{$pts[0]['y']}";
        $activeLine = '';
        $zeroLine = '';
        $prevActive = false;
        $prevZero = false;

        for ($i = 0; $i < $n - 1; $i++) {
            $dx = $dxs[$i];
            $x1 = round($pts[$i]['x'] + $dx / 3, 2);
            $y1 = round(min($baselineY, $pts[$i]['y'] + ($tangents[$i] * $dx) / 3), 2);
            $x2 = round($pts[$i + 1]['x'] - $dx / 3, 2);
            $y2 = round(min($baselineY, $pts[$i + 1]['y'] - ($tangents[$i + 1] * $dx) / 3), 2);
            $curveCmd = "C {$x1},{$y1} {$x2},{$y2} {$pts[$i + 1]['x']},{$pts[$i + 1]['y']}";
            $linePath .= " {$curveCmd}";

            $isZeroSegment = (($pts[$i]['pt']['rate'] ?? 0) <= 0.0) && (($pts[$i + 1]['pt']['rate'] ?? 0) <= 0.0);
            if ($isZeroSegment) {
                $zeroLine .= ($prevZero ? ' ' : ($zeroLine !== '' ? ' ' : '')."M {$pts[$i]['x']},{$pts[$i]['y']} ").$curveCmd;
                $prevZero = true;
                $prevActive = false;
            } else {
                $activeLine .= ($prevActive ? ' ' : ($activeLine !== '' ? ' ' : '')."M {$pts[$i]['x']},{$pts[$i]['y']} ").$curveCmd;
                $prevActive = true;
                $prevZero = false;
            }
        }

        $areaPath = "{$linePath} L {$pts[$n - 1]['x']},{$baselineY} L {$pts[0]['x']},{$baselineY} Z";

        return [
            'line' => $linePath,
            'activeLine' => $activeLine,
            'zeroLine' => $zeroLine,
            'area' => $areaPath,
        ];
    };

    // Prebuild shared daily matrix (sorted descending per date) & single max-peak per series
    $dailyMatrix = [];
    $slotColW = $numDates > 1 ? ($plotW / ($numDates - 1)) : $plotW;

    foreach ($dailyDates as $dIdx => $dd) {
        $xPos = $numDates > 1
            ? $plotStartX + ($dIdx / ($numDates - 1)) * $plotW
            : $plotStartX + ($plotW / 2);
        $dayItems = [];
        foreach ($activeSeries as $ser) {
            $pt = $ser['points'][$dIdx] ?? ['rate' => 0.0, 'count' => 0, 'inspected' => $dd['inspected'] ?? 0];
            $cy = $zeroY - (($pt['rate'] / $yMax) * $usableH);
            $dayItems[] = [
                'code' => $ser['code'],
                'name' => $formatDefectName($ser['name']),
                'color' => $ser['color'],
                'rate' => (float) $pt['rate'],
                'count' => (int) $pt['count'],
                'inspected' => (int) $pt['inspected'],
                'y' => round($cy, 2),
            ];
        }
        usort($dayItems, fn ($a, $b) => $b['rate'] <=> $a['rate'] ?: $b['count'] <=> $a['count']);

        $dailyMatrix[] = [
            'dateLabel' => $dd['label'],
            'x' => round($xPos, 2),
            'items' => $dayItems,
        ];
    }
@endphp

<!-- Row 2 Kanan: DEFECT MONITORING 100% PANEL (Mode TV Compact) -->
<div
    class="min-w-0 h-full min-h-[280px] lg:min-h-0 rounded-[12px] border border-[#E2E8F0] dark:border-slate-800 bg-white dark:bg-slate-900 p-2.5 shadow-xs flex flex-col gap-1.5 overflow-hidden"
    x-data="{
        addOpen: false,
        hoveredSeries: null,
        hoveredDateIdx: null,
        dailyMatrix: @js($dailyMatrix),
        get activeDay() {
            if (this.hoveredDateIdx === null) return null;
            return this.dailyMatrix[this.hoveredDateIdx] ?? null;
        },
        getSeriesY(code) {
            if (!this.activeDay || !this.activeDay.items) return -100;
            const found = this.activeDay.items.find(i => i.code === code);
            return found ? found.y : -100;
        }
    }"
>
    <div class="shrink-0 space-y-1">
        <div class="flex items-center justify-between gap-2">
            <h3 class="min-w-0 flex items-center gap-1.5 text-[11.5px] leading-none truncate">
                <span class="h-2 w-2 rounded-full bg-blue-600 shrink-0"></span>
                <span class="font-bold uppercase tracking-wider text-slate-800 dark:text-white shrink-0">Defect Monitoring</span>
                <span class="text-slate-400 dark:text-slate-500 shrink-0">&bull;</span>
                <span class="italic font-normal normal-case tracking-normal text-[10.5px] text-slate-500 dark:text-slate-400 truncate">100% Panel Inspection</span>
            </h3>
            <span wire:loading.remove wire:target="addMonitorDefectCode, removeMonitorDefectCode" class="text-[10px] font-medium text-[#475569] dark:text-slate-300 shrink-0">Daily Defect Rate (%)</span>
            <span wire:loading.flex wire:target="addMonitorDefectCode, removeMonitorDefectCode" style="display: none;" class="items-center gap-1 px-1.5 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-[10px] font-bold text-blue-700 dark:text-blue-300">
                <svg class="h-2.5 w-2.5 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Updating chart...</span>
            </span>
        </div>

        <!-- Filter Defect (Hover Pill = Highlight Line) -->
        <div
            wire:loading.class="opacity-60 pointer-events-none"
            wire:target="addMonitorDefectCode, removeMonitorDefectCode"
            class="flex flex-wrap items-center gap-1 text-[10px] transition-opacity duration-150"
        >
            <span class="font-bold text-[#475569] dark:text-slate-300 text-[10px]">Filter Defects:</span>
            @foreach ($activeSeries as $ser)
                @php
                    $serDisplayName = $formatDefectName($ser['name']);
                    $serColor = $ser['color'] ?? \App\Services\DashboardService::getDefectColor((string) $ser['code'], (string) $ser['name']);
                    $serTextColor = $ser['chip_text_color'] ?? \App\Services\DashboardService::getDefectChipTextColor($serColor);
                @endphp
                <span
                    @mouseenter="hoveredSeries = @js($ser['code'])"
                    @mouseleave="hoveredSeries = null"
                    :class="(hoveredSeries && hoveredSeries !== @js($ser['code'])) ? 'opacity-35' : 'opacity-100 ring-1 ring-slate-400/50 dark:ring-slate-500/60'"
                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-bold shadow-2xs transition-opacity cursor-default leading-none"
                    style="background-color: {{ $serColor }}; color: {{ $serTextColor }};"
                >
                    <span>[{{ $ser['code'] }}] {{ \Illuminate\Support\Str::limit($serDisplayName, 16) }}</span>
                    <button
                        type="button"
                        wire:click="removeMonitorDefectCode('{{ $ser['code'] }}')"
                        class="hover:opacity-75 font-black cursor-pointer leading-none"
                        title="Remove from chart"
                    >&times;</button>
                </span>
            @endforeach

            @if (! empty($unselectedDefects))
                <div class="relative" @click.outside="addOpen = false">
                    <button
                        type="button"
                        @click="addOpen = !addOpen"
                        class="h-5 w-5 rounded-full border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-blue-600 hover:text-white hover:border-blue-600 flex items-center justify-center font-black transition cursor-pointer text-[11px] leading-none"
                        title="Add defect code to chart"
                    >+</button>

                    <div
                        x-show="addOpen"
                        x-cloak
                        class="absolute left-0 mt-1.5 z-30 w-64 max-h-56 overflow-y-auto rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl p-1.5 space-y-1"
                    >
                        @foreach ($unselectedDefects as $ud)
                            @php
                                $udDisplayName = $formatDefectName($ud['name']);
                                $udColor = $ud['color'] ?? \App\Services\DashboardService::getDefectColor((string) ($ud['code'] ?? ''), (string) ($ud['name'] ?? ''));
                            @endphp
                            <button
                                type="button"
                                wire:click="addMonitorDefectCode('{{ $ud['code'] }}')"
                                @click="addOpen = false"
                                class="w-full text-left px-2.5 py-1.5 rounded-xl text-xs hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-between gap-2 cursor-pointer"
                            >
                                <span class="flex items-center gap-1.5 min-w-0">
                                    <span class="h-2 w-2 rounded-full shrink-0" style="background-color: {{ $udColor }};"></span>
                                    <span class="truncate font-semibold text-slate-800 dark:text-slate-100">[{{ $ud['code'] }}] {{ $udDisplayName }}</span>
                                </span>
                                <span class="text-[11px] font-bold text-[#475569] dark:text-slate-300 shrink-0">{{ $ud['count'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Interactive SVG Line Chart -->
    <div class="relative flex-1 min-h-0 flex flex-col justify-center w-full min-w-0">
        <div
            wire:loading.flex
            wire:target="addMonitorDefectCode, removeMonitorDefectCode"
            style="display: none;"
            class="absolute inset-0 z-30 items-center justify-center rounded-2xl bg-white/75 dark:bg-slate-900/75 backdrop-blur-[1px]"
            aria-live="polite"
            role="status"
        >
            <div class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2.5 shadow-lg text-xs font-bold text-slate-800 dark:text-slate-100">
                <svg class="h-4 w-4 animate-spin text-blue-600 dark:text-blue-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Updating trend chart...</span>
            </div>
        </div>
        @if (empty($dailyDates) || empty($activeSeries))
            <div class="h-full min-h-[180px] rounded-xl border border-dashed border-slate-300 dark:border-slate-700 flex items-center justify-center text-xs font-medium text-[#475569] dark:text-slate-300 text-center px-4">
                {{ empty($defects) ? 'No defect data available for this period.' : 'Select at least 1 defect in Filter Defects above to display the trend chart.' }}
            </div>
        @else
            <div class="relative w-full h-full flex-1 flex items-center cursor-chart-crosshair" @mouseleave="hoveredDateIdx = null">
                <!-- Shared / Unified Tooltip (Sorted Descending) -->
                <div
                    x-show="activeDay !== null"
                    x-cloak
                    class="pointer-events-none absolute top-1 z-20 min-w-[210px] max-w-[270px] rounded-xl border border-slate-200 dark:border-slate-700 bg-white/95 dark:bg-slate-900/95 text-slate-800 dark:text-white backdrop-blur-xs px-3 py-2 text-xs shadow-xl space-y-1.5"
                    :class="(hoveredDateIdx !== null && hoveredDateIdx >= Math.floor(dailyMatrix.length / 2)) ? 'left-2' : 'right-2'"
                >
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700/80 pb-1">
                        <span class="font-extrabold text-blue-600 dark:text-blue-300" x-text="activeDay?.dateLabel"></span>
                        <span class="text-[11px] text-[#64748B] dark:text-slate-400" x-text="(activeDay?.items?.[0]?.inspected ?? 0) + ' panels inspected'"></span>
                    </div>
                    <div class="space-y-1">
                        <template x-for="item in (activeDay?.items || [])" :key="item.code">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-1.5 min-w-0">
                                    <span class="h-2 w-2 rounded-full shrink-0" :style="'background-color:' + item.color"></span>
                                    <span class="truncate font-semibold text-slate-700 dark:text-slate-100" x-text="'[' + item.code + '] ' + item.name"></span>
                                </span>
                                <span class="shrink-0 font-bold tabular-nums text-right">
                                    <span x-text="item.rate.toFixed(2) + '%'" :class="item.rate > 0 ? 'text-slate-900 dark:text-white' : 'text-[#64748B] dark:text-slate-500'"></span>
                                    <span class="text-[11px] text-[#64748B] dark:text-slate-400 ml-0.5" x-text="'(' + item.count + ')'"></span>
                                </span>
                            </div>
                        </template>
                    </div>
                </div>

                <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" preserveAspectRatio="xMidYMid meet" class="w-full h-full select-none">
                    <defs>
                        <clipPath id="defectRevealClip-{{ $chartRevealKey }}" wire:key="defect-reveal-clip-{{ $chartRevealKey }}">
                            <rect
                                x="{{ $padL - 6 }}"
                                y="0"
                                width="{{ $svgW - $padL - $padR + 14 }}"
                                height="{{ $svgH }}"
                                class="defect-chart-reveal-rect"
                            />
                        </clipPath>
                        @foreach ($activeSeries as $serIdx => $ser)
                            <linearGradient id="defectAreaGrad{{ $serIdx }}" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="{{ $ser['color'] }}" stop-opacity="0.22" />
                                <stop offset="100%" stop-color="{{ $ser['color'] }}" stop-opacity="0.01" />
                            </linearGradient>
                        @endforeach
                    </defs>

                    <text x="4" y="{{ $padT - 9 }}" class="fill-[#475569] dark:fill-slate-300 text-[10px] font-bold">Defect Rate (%)</text>

                    <line
                        x1="{{ $padL }}" y1="{{ $axisBottomY }}"
                        x2="{{ $svgW - $padR }}" y2="{{ $axisBottomY }}"
                        class="stroke-slate-300 dark:stroke-slate-700"
                        stroke-width="1.2"
                    />

                    @foreach (range(0, 4) as $step)
                        @php
                            $ratio = $step / 4;
                            $yPos = $zeroY - ($ratio * $usableH);
                            $tickVal = number_format($yMax * $ratio, 2).'%';
                        @endphp
                        <line
                            x1="{{ $padL }}" y1="{{ $yPos }}"
                            x2="{{ $svgW - $padR }}" y2="{{ $yPos }}"
                            class="{{ $step === 0 ? 'stroke-slate-300 dark:stroke-slate-700' : 'stroke-slate-200 dark:stroke-slate-800' }}"
                            stroke-width="{{ $step === 0 ? '1.1' : '1' }}"
                            @if ($step > 0)
                                stroke-dasharray="3 3"
                            @endif
                        />
                        <text
                            x="{{ $padL - 6 }}"
                            y="{{ $yPos + 3.5 }}"
                            text-anchor="end"
                            class="fill-[#475569] dark:fill-slate-300 text-[10px] font-semibold"
                        >{{ $tickVal }}</text>
                    @endforeach

                    @foreach ($dailyDates as $dIdx => $dd)
                        @php
                            $xPos = $numDates > 1
                                ? $plotStartX + ($dIdx / ($numDates - 1)) * $plotW
                                : $plotStartX + ($plotW / 2);
                        @endphp
                        @if ($dIdx % $labelStep === 0 || $dIdx === $numDates - 1)
                            <text
                                x="{{ $xPos }}"
                                y="{{ $svgH - 5 }}"
                                text-anchor="middle"
                                class="fill-[#475569] dark:fill-slate-300 text-[10px] font-semibold"
                            >{{ $dd['label'] }}</text>
                        @endif
                    @endforeach

                    <line
                        x-show="activeDay !== null"
                        x-cloak
                        :x1="activeDay ? activeDay.x : 0"
                        :x2="activeDay ? activeDay.x : 0"
                        y1="{{ $padT - 14 }}"
                        y2="{{ $axisBottomY }}"
                        class="stroke-slate-600/60 dark:stroke-white/35 pointer-events-none"
                        stroke-width="1.35"
                        stroke-dasharray="4 3"
                    />

                    @php
                        $seriesRenderData = [];

                        foreach ($activeSeries as $serIdx => $ser) {
                            $coords = [];
                            foreach ($ser['points'] as $pIdx => $pt) {
                                $cx = $numDates > 1
                                    ? $plotStartX + ($pIdx / ($numDates - 1)) * $plotW
                                    : $plotStartX + ($plotW / 2);
                                $cy = $zeroY - (($pt['rate'] / $yMax) * $usableH);
                                $coords[] = [
                                    'x' => round($cx, 2),
                                    'y' => round($cy, 2),
                                    'pt' => $pt,
                                ];
                            }

                            $dashConfig = match ($serIdx) {
                                0 => ['array' => '', 'offset' => '0'],
                                1 => ['array' => '6 4', 'offset' => '0'],
                                2 => ['array' => '6 4', 'offset' => '5'],
                                default => ['array' => '3 3', 'offset' => $serIdx % 2 === 1 ? '0' : '3'],
                            };

                            $seriesRenderData[] = [
                                'serIdx' => $serIdx,
                                'ser' => $ser,
                                'coords' => $coords,
                                'smoothPaths' => $buildSmoothSvgPaths($coords, (float) $zeroY),
                                'dashConfig' => $dashConfig,
                                'baseWidth' => $serIdx === 0 ? 2.6 : 2.2,
                            ];
                        }
                    @endphp

                    <g wire:key="defect-series-group-{{ $chartRevealKey }}" clip-path="url(#defectRevealClip-{{ $chartRevealKey }})">
                        @foreach ($seriesRenderData as $sd)
                            @php
                                $serIdx = $sd['serIdx'];
                                $ser = $sd['ser'];
                                $coords = $sd['coords'];
                                $smoothPaths = $sd['smoothPaths'];
                                $dashConfig = $sd['dashConfig'];
                                $baseWidth = $sd['baseWidth'];
                            @endphp

                            <g
                                class="transition-opacity duration-150"
                                :style="(hoveredSeries && hoveredSeries !== @js($ser['code'])) ? 'opacity: 0.18;' : 'opacity: 1;'"
                            >
                                @if (count($coords) > 1)
                                    <path
                                        fill="url(#defectAreaGrad{{ $serIdx }})"
                                        d="{{ $smoothPaths['area'] }}"
                                        class="pointer-events-none"
                                    />
                                    @if ($smoothPaths['zeroLine'] !== '')
                                        <path
                                            fill="none"
                                            stroke="{{ $ser['color'] }}"
                                            stroke-width="1.3"
                                            :stroke-opacity="hoveredSeries === @js($ser['code']) ? 0.65 : 0.14"
                                            stroke-linecap="round"
                                            d="{{ $smoothPaths['zeroLine'] }}"
                                            class="pointer-events-none transition-all duration-150"
                                        />
                                    @endif
                                    @if ($smoothPaths['activeLine'] !== '')
                                        <path
                                            fill="none"
                                            stroke="{{ $ser['color'] }}"
                                            :stroke-width="hoveredSeries === @js($ser['code']) ? 3.4 : {{ $baseWidth }}"
                                            @if ($dashConfig['array'] !== '')
                                                stroke-dasharray="{{ $dashConfig['array'] }}"
                                                stroke-dashoffset="{{ $dashConfig['offset'] }}"
                                            @endif
                                            stroke-linejoin="round"
                                            stroke-linecap="round"
                                            d="{{ $smoothPaths['activeLine'] }}"
                                            class="pointer-events-none transition-all duration-150"
                                        />
                                    @endif
                                    <path
                                        fill="none"
                                        stroke="transparent"
                                        stroke-width="12"
                                        d="{{ $smoothPaths['line'] }}"
                                        class="cursor-pointer"
                                        @mouseenter="hoveredSeries = @js($ser['code'])"
                                        @mouseleave="hoveredSeries = null"
                                    />
                                @endif

                                @foreach ($coords as $pIdx => $c)
                                    @if ($c['pt']['rate'] > 0)
                                        <circle
                                            cx="{{ $c['x'] }}"
                                            cy="{{ $c['y'] }}"
                                            :r="hoveredDateIdx === {{ $pIdx }} ? (hoveredSeries === @js($ser['code']) ? 8 : 7) : 4"
                                            fill="{{ $ser['color'] }}"
                                            stroke-width="1.5"
                                            class="pointer-events-none stroke-white dark:stroke-slate-900 transition-all duration-150"
                                        />
                                    @endif
                                @endforeach
                            </g>
                        @endforeach
                    </g>

                    <g x-show="activeDay !== null" x-cloak class="pointer-events-none">
                        @foreach ($activeSeries as $ser)
                            <g :style="(hoveredSeries && hoveredSeries !== @js($ser['code'])) ? 'opacity: 0.25;' : 'opacity: 1;'">
                                <circle
                                    :cx="activeDay ? activeDay.x : -100"
                                    :cy="getSeriesY(@js($ser['code']))"
                                    :r="(hoveredSeries && hoveredSeries === @js($ser['code'])) ? 13.5 : 11"
                                    fill="{{ $ser['color'] }}"
                                    fill-opacity="0.24"
                                />
                                <circle
                                    :cx="activeDay ? activeDay.x : -100"
                                    :cy="getSeriesY(@js($ser['code']))"
                                    :r="(hoveredSeries && hoveredSeries === @js($ser['code'])) ? 8 : 7"
                                    fill="{{ $ser['color'] }}"
                                    stroke-width="2"
                                    class="stroke-white dark:stroke-slate-900"
                                />
                            </g>
                        @endforeach
                    </g>

                    @foreach ($dailyMatrix as $dIdx => $dm)
                        @php
                            $hitW = max(10, round($slotColW, 2));
                            $hitX = round($dm['x'] - ($hitW / 2), 2);
                        @endphp
                        <rect
                            x="{{ $hitX }}"
                            y="{{ $padT - 16 }}"
                            width="{{ $hitW }}"
                            height="{{ $plotH + 20 }}"
                            fill="transparent"
                            class="cursor-chart-crosshair"
                            @mouseenter="hoveredDateIdx = {{ $dIdx }}"
                        />
                    @endforeach
                </svg>
            </div>
        @endif
    </div>
</div>
