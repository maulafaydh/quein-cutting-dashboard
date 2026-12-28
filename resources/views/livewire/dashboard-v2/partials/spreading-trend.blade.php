@php
    $sp = $spreadingV2 ?? [];
    $dailyActivity = $sp['daily_activity'] ?? [];

    $activeMetric = $spreadingChartMetric ?? 'layers';
    $metricField = match ($activeMetric) {
        'cuts' => 'cuts_count',
        'rolls' => 'rolls_count',
        default => 'layers_count',
    };
    $metricLabel = match ($activeMetric) {
        'cuts' => 'Cuts',
        'rolls' => 'Fabric Rolls',
        default => 'Layers Spread',
    };
    $metricColor = match ($activeMetric) {
        'cuts' => '#3b82f6',
        'rolls' => '#10b981',
        default => '#f59e0b',
    };

    $maxMetric = 1;
    foreach ($dailyActivity as $da) {
        $v = (int) ($da[$metricField] ?? 0);
        if ($v > $maxMetric) {
            $maxMetric = $v;
        }
    }
    $yMax = max(4, (int) ceil(($maxMetric * 1.15) / 4) * 4);

    $svgW = 620;
    $svgH = 205;
    $padL = 40;
    $padR = 10;
    $padT = 16;
    $padB = 18;
    $plotW = $svgW - $padL - $padR;
    $plotH = $svgH - $padT - $padB;
    $numDays = count($dailyActivity);
    $labelStep = $numDays > 10 ? (int) ceil($numDays / 6) : 1;
    $periodDataSig = substr(md5(json_encode(array_map(
        static fn (array $da): array => [
            $da['date'] ?? '',
            $da['layers_count'] ?? 0,
            $da['cuts_count'] ?? 0,
            $da['rolls_count'] ?? 0,
        ],
        $dailyActivity
    ))), 0, 10);
    $waveAnimKey = $periodDataSig.'-'.$activeMetric;
@endphp

<!-- Row 3 Tengah: DAILY SPREADING ACTIVITY TREND (Mode TV Compact) -->
<div
    class="min-w-0 h-full min-h-[280px] lg:min-h-0 rounded-[12px] border border-[#E2E8F0] dark:border-slate-800 bg-white dark:bg-slate-900 p-2.5 shadow-xs flex flex-col gap-1.5 overflow-hidden"
    x-data="{ hoverDay: null, fastWave: false, lastPeriodSig: @js($periodDataSig) }"
    :style="fastWave ? '--wave-dur: 420ms; --wave-spread: 180ms;' : '--wave-dur: 900ms; --wave-spread: 450ms;'"
>
    <div class="flex items-center justify-between gap-2 shrink-0">
        <div class="min-w-0">
            <h3 class="text-[11.5px] font-bold uppercase tracking-wider text-slate-800 dark:text-white flex items-center gap-1.5 leading-none whitespace-nowrap">
                <span class="h-2 w-2 rounded-full shrink-0" style="background-color: {{ $metricColor }}"></span>
                <span>Daily Spreading Trend</span>
            </h3>
            <p class="text-[10px] font-medium text-[#475569] dark:text-slate-300 mt-0.5 truncate leading-tight">
                Showing daily volume by {{ strtolower($metricLabel) }}.
            </p>
        </div>

        <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 text-[10px] font-bold shrink-0">
            @foreach (['layers' => 'Layers', 'cuts' => 'Cuts', 'rolls' => 'Rolls'] as $mKey => $mLbl)
                <button
                    type="button"
                    @click="fastWave = true"
                    wire:click="setSpreadingChartMetric('{{ $mKey }}')"
                    wire:loading.attr="disabled"
                    wire:target="setSpreadingChartMetric"
                    class="px-2 py-0.5 rounded-md transition cursor-pointer disabled:opacity-60 {{ $activeMetric === $mKey ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}"
                >
                    {{ $mLbl }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="relative flex-1 min-h-0 flex flex-col justify-center w-full min-w-0">
        <div
            wire:loading.flex
            wire:target="setSpreadingChartMetric"
            style="display: none;"
            class="absolute inset-0 z-20 items-center justify-center rounded-xl bg-white/60 dark:bg-slate-900/60 backdrop-blur-[1px]"
            aria-live="polite"
            role="status"
        >
            <div class="inline-flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white/95 dark:bg-slate-800/95 px-3 py-1.5 shadow-sm text-[11px] font-bold text-slate-700 dark:text-slate-100">
                <svg class="h-3.5 w-3.5 animate-spin text-amber-600 dark:text-amber-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Loading...</span>
            </div>
        </div>
        @if (empty($dailyActivity))
            <div class="h-full min-h-[150px] rounded-xl border border-dashed border-slate-300 dark:border-slate-700 flex items-center justify-center text-xs font-medium text-slate-600 dark:text-slate-300">
                No spreading activity in this period.
            </div>
        @else
            <div class="relative w-full h-full flex-1 flex items-center">
                <div
                    x-show="hoverDay !== null"
                    x-cloak
                    class="pointer-events-none absolute right-2 top-1 z-20 rounded-xl border border-slate-200 dark:border-slate-700 bg-white/95 dark:bg-slate-900/95 text-slate-800 dark:text-white backdrop-blur-xs px-3 py-2 text-[11px] shadow-lg space-y-0.5"
                >
                    <div class="font-extrabold text-amber-600 dark:text-amber-300" x-text="hoverDay?.label"></div>
                    <div class="text-slate-700 dark:text-slate-100 font-semibold" x-text="hoverDay?.summary"></div>
                </div>

                <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" preserveAspectRatio="xMidYMid meet" class="w-full h-full select-none">
                    @foreach (range(0, 4) as $step)
                        @php
                            $ratio = $step / 4;
                            $yPos = $padT + $plotH - ($ratio * $plotH);
                            $tickVal = (int) round($yMax * $ratio);
                        @endphp
                        <line
                            x1="{{ $padL }}" y1="{{ $yPos }}"
                            x2="{{ $svgW - $padR }}" y2="{{ $yPos }}"
                            class="stroke-slate-200 dark:stroke-slate-800"
                            stroke-width="1"
                            stroke-dasharray="{{ $step === 0 ? '0' : '3 3' }}"
                        />
                        <text
                            x="{{ $padL - 6 }}"
                            y="{{ $yPos + 3.5 }}"
                            text-anchor="end"
                            class="fill-[#475569] dark:fill-slate-300 text-[10px] font-semibold"
                        >{{ number_format($tickVal) }}</text>
                    @endforeach

                    @php
                        $slotW = $numDays > 0 ? $plotW / $numDays : $plotW;
                        $barW = max(7, min(28, $slotW * 0.65));
                    @endphp

                    <g
                        wire:key="spreading-wave-{{ $waveAnimKey }}"
                        x-init="if (lastPeriodSig !== @js($periodDataSig)) { fastWave = false; lastPeriodSig = @js($periodDataSig); }"
                    >
                        @foreach ($dailyActivity as $dIdx => $da)
                            @php
                                $val = (int) ($da[$metricField] ?? 0);
                                $barH = $yMax > 0 ? round(($val / $yMax) * $plotH, 2) : 0;
                                $cx = $padL + ($dIdx + 0.5) * $slotW;
                                $bx = round($cx - ($barW / 2), 2);
                                $by = round($padT + $plotH - $barH, 2);
                                $waveRatio = $numDays > 1 ? round($dIdx / ($numDays - 1), 4) : 0;
                            @endphp

                            @if ($val > 0)
                                <rect
                                    x="{{ $bx }}"
                                    y="{{ $by }}"
                                    width="{{ round($barW, 2) }}"
                                    height="{{ $barH }}"
                                    rx="4"
                                    fill="{{ $metricColor }}"
                                    class="motion-bar-grow-y opacity-85 hover:opacity-100 transition-opacity cursor-pointer"
                                    style="--bar-dur: var(--wave-dur, 900ms); animation-delay: calc({{ $waveRatio }} * var(--wave-spread, 450ms));"
                                    @mouseenter="hoverDay = {
                                        label: @js($da['label']),
                                        summary: @js($da['layers_count'] . ' layers • ' . $da['cuts_count'] . ' cuts • ' . $da['rolls_count'] . ' rolls (' . $da['reports_count'] . ' reports)')
                                    }"
                                    @mouseleave="hoverDay = null"
                                />
                                @if ($numDays <= 14 || $val === $maxMetric)
                                    <text
                                        x="{{ $cx }}"
                                        y="{{ max(10, $by - 3) }}"
                                        text-anchor="middle"
                                        fill="{{ $metricColor }}"
                                        class="motion-label-fade text-[10px] font-extrabold pointer-events-none"
                                        style="animation-delay: calc({{ $waveRatio }} * var(--wave-spread, 450ms) + var(--wave-dur, 900ms) * 0.55);"
                                    >{{ number_format($val) }}</text>
                                @endif
                            @else
                                <rect
                                    x="{{ $bx }}"
                                    y="{{ $padT }}"
                                    width="{{ round($barW, 2) }}"
                                    height="{{ $plotH }}"
                                    fill="transparent"
                                    @mouseenter="hoverDay = {
                                        label: @js($da['label']),
                                        summary: '0 spreading activities'
                                    }"
                                    @mouseleave="hoverDay = null"
                                />
                            @endif

                            @if ($dIdx % $labelStep === 0 || $dIdx === $numDays - 1)
                                <text
                                    x="{{ $cx }}"
                                    y="{{ $svgH - 4 }}"
                                    text-anchor="middle"
                                    class="fill-[#475569] dark:fill-slate-300 text-[10px] font-semibold"
                                >{{ $da['label'] }}</text>
                            @endif
                        @endforeach
                    </g>
                </svg>
            </div>
        @endif
    </div>
</div>
