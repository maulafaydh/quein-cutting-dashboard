@php
    $cw = $cutworkAnalysis ?? [];
    $histogram = $cw['deviation_histogram'] ?? [];

    $allScales = range(-7, 7);
    $okScales = [-2, -1, 0, 1, 2];
    $rejectScales = [-7, -6, -5, -4, -3, 3, 4, 5, 6, 7];

    $getMaxForScales = static function (array $scales) use ($histogram): int {
        $maxVal = 1;
        foreach ($scales as $sc) {
            if (($histogram[$sc] ?? 0) > $maxVal) {
                $maxVal = (int) $histogram[$sc];
            }
        }

        return $maxVal;
    };

    $histLabels = [
        -7 => '−>1', -6 => '−1', -5 => '−½', -4 => '−¼', -3 => '−⅛', -2 => '−1/16', -1 => '−1/32',
        0 => '0',
        1 => '+1/32', 2 => '+1/16', 3 => '+⅛', 4 => '+¼', 5 => '+½', 6 => '+1', 7 => '+>1',
    ];

    $histogramModes = [
        'all' => [
            'scales' => $allScales,
            'max' => $getMaxForScales($allScales),
            'gridClass' => 'grid-cols-15 gap-0.5 px-0',
            'minWidthClass' => 'min-w-[260px] lg:min-w-0 w-full',
            'zeroMuted' => false,
            'minHeight' => 5,
            'selectedBg' => 'bg-blue-50/90 dark:bg-blue-950/40 ring-2 ring-blue-500',
            'selectedText' => 'text-blue-600 dark:text-blue-400',
            'selectedAxis' => 'bg-blue-600 text-white',
        ],
        'ok' => [
            'scales' => $okScales,
            'max' => $getMaxForScales($okScales),
            'gridClass' => 'grid-cols-5 gap-2 px-2',
            'minWidthClass' => 'min-w-[220px] lg:min-w-0 w-full',
            'zeroMuted' => true,
            'minHeight' => 8,
            'selectedBg' => 'bg-emerald-50/90 dark:bg-emerald-950/40 ring-2 ring-emerald-500',
            'selectedText' => 'text-emerald-600 dark:text-emerald-400',
            'selectedAxis' => 'bg-emerald-600 text-white',
        ],
        'reject' => [
            'scales' => $rejectScales,
            'max' => $getMaxForScales($rejectScales),
            'gridClass' => 'grid-cols-10 gap-1 px-0.5',
            'minWidthClass' => 'min-w-[240px] lg:min-w-0 w-full',
            'zeroMuted' => true,
            'minHeight' => 8,
            'selectedBg' => 'bg-rose-50 dark:bg-rose-950/40 ring-2 ring-rose-500',
            'selectedText' => 'text-rose-600 dark:text-rose-400',
            'selectedAxis' => 'bg-rose-600 text-white',
        ],
    ];

    $selectedScale = $selectedCutworkScale;
    $cutworkMotionKey = substr(md5(json_encode($histogram)), 0, 10);
@endphp

<!-- Row 3 Kiri: CUTTING ACCURACY (Mode TV Compact) -->
<div
    class="min-w-0 h-full min-h-[280px] lg:min-h-0 rounded-[12px] border border-[#E2E8F0] dark:border-slate-800 bg-white dark:bg-slate-900 p-2.5 shadow-xs flex flex-col gap-1.5 overflow-hidden"
    x-data="{ focusMode: 'all' }"
>
    <!-- Header + Inline Tolerance Toggle Legends -->
    <div class="flex items-start justify-between gap-2 shrink-0">
        <div class="min-w-0 flex-1">
            <h3 class="text-[11.5px] font-bold uppercase tracking-wider text-slate-800 dark:text-white flex items-center gap-1.5 leading-none whitespace-nowrap">
                <span class="h-2 w-2 rounded-full bg-blue-600 shrink-0"></span>
                <span>Cutting Accuracy</span>
            </h3>
            <p class="text-[10px] font-medium text-[#475569] dark:text-slate-300 mt-0.5 truncate leading-tight">
                Click a bar for Style, Panel &amp; Measurement details.
            </p>
        </div>

        <div class="flex flex-col items-end gap-1 shrink-0">
            <span
                wire:loading.flex
                wire:target="selectCutworkScale"
                style="display: none;"
                class="items-center gap-1 px-2 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-[10px] font-bold text-blue-700 dark:text-blue-300 shrink-0"
            >
                <svg class="h-2.5 w-2.5 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Loading...</span>
            </span>

            <div
                wire:loading.remove
                wire:target="selectCutworkScale"
                class="flex flex-wrap items-center justify-end gap-1 text-[9.5px] xl:text-[10px] font-bold"
            >
                <button
                    type="button"
                    @click="focusMode = focusMode === 'ok' ? 'all' : 'ok'"
                    :aria-pressed="(focusMode === 'ok').toString()"
                    :class="focusMode === 'ok'
                        ? 'bg-emerald-50 text-emerald-800 border-emerald-400 ring-2 ring-emerald-500/30 dark:bg-emerald-950/70 dark:text-emerald-200 dark:border-emerald-600 shadow-2xs'
                        : 'bg-white text-emerald-700 border-emerald-200/90 hover:bg-emerald-50/70 dark:bg-slate-900 dark:text-emerald-400 dark:border-emerald-900/70 dark:hover:bg-emerald-950/40'"
                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full border transition cursor-pointer leading-none whitespace-nowrap"
                    title="Filter scales within tolerance (±1/16&quot;) — click again to show all"
                >
                    <span class="h-2 w-2 rounded-xs bg-emerald-500 shrink-0"></span>
                    <span>Within Tolerance</span>
                </button>

                <button
                    type="button"
                    @click="focusMode = focusMode === 'reject' ? 'all' : 'reject'"
                    :aria-pressed="(focusMode === 'reject').toString()"
                    :class="focusMode === 'reject'
                        ? 'bg-rose-50 text-rose-800 border-rose-400 ring-2 ring-rose-500/30 dark:bg-rose-950/70 dark:text-rose-200 dark:border-rose-600 shadow-2xs'
                        : 'bg-white text-rose-700 border-rose-200/90 hover:bg-rose-50/70 dark:bg-slate-900 dark:text-rose-400 dark:border-rose-900/70 dark:hover:bg-rose-950/40'"
                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full border transition cursor-pointer leading-none whitespace-nowrap"
                    title="Filter scales out of tolerance — click again to show all"
                >
                    <span class="h-2 w-2 rounded-xs bg-red-500 shrink-0"></span>
                    <span>Out of Tolerance</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Histogram Modes (Default | Within Tolerance | Out of Tolerance) --}}
    @foreach ($histogramModes as $modeKey => $modeCfg)
        <div
            x-show="focusMode === '{{ $modeKey }}'"
            @if ($modeKey !== 'all') x-cloak @endif
            wire:loading.class="opacity-60 pointer-events-none"
            wire:target="selectCutworkScale"
            class="w-full overflow-x-auto lg:overflow-x-hidden flex-1 flex flex-col justify-end min-h-0 transition-opacity duration-150"
        >
            <div class="{{ $modeCfg['minWidthClass'] }} flex-1 min-h-0 flex flex-col justify-end">
                @php
                    $scalesCount = count($modeCfg['scales']);
                    $centerIdx = ($scalesCount - 1) / 2;
                @endphp
                <div
                    wire:key="cutwork-bars-{{ $modeKey }}-{{ $cutworkMotionKey }}"
                    class="grid {{ $modeCfg['gridClass'] }} grid-rows-1 items-stretch flex-1 min-h-[120px] pt-2 border-b border-[#E2E8F0] dark:border-slate-800"
                >
                    @foreach ($modeCfg['scales'] as $sIdx => $val)
                        @php
                            $count = (int) ($histogram[$val] ?? 0);
                            $heightPercent = $count <= 0
                                ? ($modeCfg['zeroMuted'] ? 4 : $modeCfg['minHeight'])
                                : max($modeCfg['minHeight'], round(($count / $modeCfg['max']) * 85, 1));
                            $isPass = abs($val) <= 2;
                            $isSelected = $selectedScale === $val;
                            $barBg = ($modeCfg['zeroMuted'] && $count <= 0)
                                ? 'bg-slate-200 dark:bg-slate-700'
                                : ($isPass ? 'bg-emerald-500' : 'bg-red-500');
                            $barDelayMs = (int) round(abs($sIdx - $centerIdx) * 45);
                            $labelDelayMs = $barDelayMs + 420;
                        @endphp
                        <button
                            type="button"
                            wire:click="selectCutworkScale({{ $val }})"
                            class="flex flex-col items-center h-full min-h-0 justify-end cursor-pointer rounded-t-md px-0.5 transition focus:outline-hidden {{ $isSelected ? $modeCfg['selectedBg'] : 'hover:bg-slate-50 dark:hover:bg-slate-800/50' }}"
                            title="Click to view impact for scale {{ $histLabels[$val] ?? $val }} ({{ $count }} points)"
                        >
                            <span
                                class="text-[9.5px] leading-none font-bold mb-0.5 tabular-nums shrink-0 motion-label-pop {{ $isSelected ? $modeCfg['selectedText'] : 'text-[#475569] dark:text-slate-300' }}"
                                style="animation-delay: {{ $labelDelayMs }}ms;"
                            >
                                {{ $count }}
                            </span>
                            <div
                                class="w-full rounded-t-sm transition-all duration-200 shrink-0 motion-bar-grow-y {{ $barBg }} {{ $isSelected ? 'opacity-100 shadow-md' : 'opacity-90 hover:opacity-100' }}"
                                style="height: {{ $heightPercent }}%; --bar-dur: 950ms; animation-delay: {{ $barDelayMs }}ms;"
                            ></div>
                        </button>
                    @endforeach
                </div>

                <div class="grid {{ $modeCfg['gridClass'] }} pt-1 shrink-0 text-center text-[9px] xl:text-[10px] font-bold tracking-tighter">
                    @foreach ($modeCfg['scales'] as $val)
                        @php
                            $isSelected = $selectedScale === $val;
                            $axisTextClass = $isSelected
                                ? $modeCfg['selectedAxis']
                                : ($modeKey === 'all' && abs($val) <= 2 ? 'text-emerald-700 dark:text-emerald-400 font-extrabold' : 'text-[#475569] dark:text-slate-300');
                        @endphp
                        <button
                            type="button"
                            wire:click="selectCutworkScale({{ $val }})"
                            class="cursor-pointer rounded py-0.5 leading-none truncate {{ $axisTextClass }}"
                        >
                            {{ $histLabels[$val] ?? $val }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>
