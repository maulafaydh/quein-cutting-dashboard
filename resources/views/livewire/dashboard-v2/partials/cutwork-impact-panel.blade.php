@php
    $histLabels = [
        -7 => '−>1', -6 => '−1', -5 => '−½', -4 => '−¼', -3 => '−⅛', -2 => '−1/16', -1 => '−1/32',
        0 => '0',
        1 => '+1/32', 2 => '+1/16', 3 => '+⅛', 4 => '+¼', 5 => '+½', 6 => '+1', 7 => '+>1',
    ];
    $impact = $cutworkDeviationImpact ?? null;
@endphp

@if ($impact !== null)
    @php
        $sVal = $impact['scale'];
        $sLabel = $histLabels[$sVal] ?? $sVal;
        $isTolOk = abs($sVal) <= 2;
    @endphp
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-slate-950/60 backdrop-blur-xs"
        @keydown.escape.window="$wire.clearCutworkScale()"
    >
        <div
            wire:loading.class="opacity-60 pointer-events-none"
            wire:target="clearCutworkScale"
            class="relative w-full max-w-5xl max-h-[88vh] flex flex-col bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-[#E2E8F0] dark:border-slate-800 overflow-hidden transition-opacity duration-150"
            @click.outside="$wire.clearCutworkScale()"
        >
            <!-- Modal Header -->
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 sm:px-6 py-4 border-b border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/90 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="px-3 py-1 rounded-xl text-xs font-black shrink-0 {{ $isTolOk ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300' }}">
                        Scale {{ $sLabel }} ({{ $sVal }})
                    </span>
                    <div class="min-w-0">
                        <h4 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white truncate">
                            Deviation Impact Distribution {{ $sLabel }}
                        </h4>
                        <p class="text-xs font-medium text-[#475569] dark:text-slate-300 mt-0.5">
                            {{ number_format($impact['total_hits']) }} measurement points across {{ count($impact['impact_styles']) }} styles &bull;
                            {{ $isTolOk ? 'Within tolerance (±1/16")' : 'Out of Tolerance' }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="clearCutworkScale"
                    wire:loading.attr="disabled"
                    wire:target="clearCutworkScale"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-[#475569] dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition cursor-pointer shrink-0"
                >
                    <span wire:loading.remove wire:target="clearCutworkScale">&times; Close</span>
                    <span wire:loading.flex wire:target="clearCutworkScale" style="display: none;" class="items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Closing...</span>
                    </span>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-5 sm:p-6 overflow-y-auto flex-1 space-y-5">
                @if ($impact['total_hits'] === 0)
                    <div class="py-10 text-center text-xs font-medium text-[#475569] dark:text-slate-400">
                        No measurement findings on scale {{ $sLabel }}.
                    </div>
                @else
                    <!-- 1. Impacted Styles Distribution -->
                    <div>
                        <h5 class="text-xs font-extrabold uppercase tracking-wider text-[#475569] dark:text-slate-300 mb-3">
                            Distribution by Impacted Style
                        </h5>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach ($impact['impact_styles'] as $st)
                                <div class="p-3.5 rounded-xl bg-slate-50/90 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800 space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <span class="text-sm font-extrabold text-slate-900 dark:text-white block truncate">{{ $st['style'] }}</span>
                                            <span class="text-[11px] font-medium text-[#475569] dark:text-slate-300">{{ $st['buyer'] }} &bull; {{ $st['reports_count'] }} reports</span>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-black shrink-0 {{ $isTolOk ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300' }}">
                                            {{ $st['hits'] }} pts
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap gap-1 pt-1">
                                        @foreach ($st['top_panels'] as $pName => $pCount)
                                            <span class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                                {{ $pName }} ({{ $pCount }})
                                            </span>
                                        @endforeach
                                        @foreach ($st['top_points'] as $ptName => $ptCount)
                                            <span class="px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-950/40 text-[11px] font-semibold text-blue-700 dark:text-blue-300">
                                                {{ $ptName }} ({{ $ptCount }})
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 2. Impacted Reports & Measurement Points -->
                    <div>
                        <h5 class="text-xs font-extrabold uppercase tracking-wider text-[#475569] dark:text-slate-300 mb-3">
                            Impacted Reports &amp; Measurement Points
                        </h5>
                        <div class="overflow-x-auto max-h-[340px] overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-800">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead class="sticky top-0 bg-slate-100 dark:bg-slate-800">
                                    <tr class="border-b border-slate-200 dark:border-slate-700 text-[#475569] dark:text-slate-200 font-bold">
                                        <th class="py-2.5 px-3">Report No.</th>
                                        <th class="py-2.5 px-3">Buyer / Style</th>
                                        <th class="py-2.5 px-3">PO</th>
                                        <th class="py-2.5 px-3">Panel &amp; Size</th>
                                        <th class="py-2.5 px-3">Measurement Points</th>
                                        <th class="py-2.5 px-3 text-right">Row Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                                    @foreach ($impact['reports'] as $rep)
                                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                            <td class="py-2.5 px-3 font-bold text-blue-600 dark:text-blue-400 whitespace-nowrap">{{ $rep['report_no'] }}</td>
                                            <td class="py-2.5 px-3">
                                                <span class="font-bold text-slate-900 dark:text-white">{{ $rep['style'] }}</span>
                                                <span class="text-[11px] text-[#64748B] dark:text-slate-400 block">{{ $rep['buyer'] }}</span>
                                            </td>
                                            <td class="py-2.5 px-3 text-[#475569] dark:text-slate-300 whitespace-nowrap">{{ $rep['pno'] }}</td>
                                            <td class="py-2.5 px-3 font-semibold text-slate-800 dark:text-slate-200">
                                                {{ $rep['panel_name'] }} <span class="text-[#64748B] dark:text-slate-400">({{ $rep['size_label'] }})</span>
                                            </td>
                                            <td class="py-2.5 px-3">
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach ($rep['points'] as $pt)
                                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-700 dark:text-slate-300">{{ $pt }}</span>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="py-2.5 px-3 text-right">
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $rep['result'] === 'ok' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300' }}">
                                                    {{ $rep['result'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif
