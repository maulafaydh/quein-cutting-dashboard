@php
    $pv2 = $panelV2 ?? [];
    $defects = $pv2['defects'] ?? [];
    $allDefectDetail = $defects;
    $top5Total = $pv2['top5_detail_total'] ?? ['defect_count' => 0, 'defect_pct' => 0, 'top_style_count' => 0, 'top_style_pct' => 0];
    $formatDefectName = static fn (string $name): string => str_ireplace('Cutting Accuration', 'Cutting Accuracy', $name);
@endphp

<!-- Row 2 Tengah: DEFECT DETAIL 100% PANEL INSPECTION (Mode TV Compact + Table-Fixed Zero Horizontal Overflow + Auto-Scroll) -->
<div
    class="min-w-0 h-full min-h-[280px] lg:min-h-0 rounded-[12px] border border-[#E2E8F0] dark:border-slate-800 bg-white dark:bg-slate-900 p-2.5 shadow-xs flex flex-col gap-1.5 overflow-hidden"
    :data-autoscroll-overflow="hasOverflow.toString()"
    :data-autoscroll-active="(hasOverflow && enabled).toString()"
    @dashboard-v2-autoscroll-set.window="setAutoScroll($event.detail.enabled)"
    x-data="{
        enabled: true,
        hovering: false,
        hasOverflow: false,
        virtualTop: 0,
        phase: 'idle',
        timerId: null,
        delayId: null,
        ro: null,
        mo: null,
        clearTimers() {
            if (this.timerId) { clearInterval(this.timerId); this.timerId = null; }
            if (this.delayId) { clearTimeout(this.delayId); this.delayId = null; }
        },
        checkOverflow() {
            const el = this.$refs.scrollBox;
            if (!el) return;
            this.hasOverflow = el.scrollHeight > el.clientHeight + 2;
            if (!this.hasOverflow) {
                this.clearTimers();
                this.phase = 'idle';
                el.scrollTop = 0;
                this.virtualTop = 0;
            } else if (this.enabled && !this.hovering && this.phase === 'idle') {
                this.scheduleStart(2500);
            }
        },
        scheduleStart(ms = 2500) {
            this.clearTimers();
            if (!this.enabled || this.hovering || !this.hasOverflow) {
                this.phase = 'idle';
                return;
            }
            this.phase = 'pausing_start';
            this.delayId = setTimeout(() => {
                if (this.enabled && !this.hovering && this.hasOverflow) {
                    this.startScrollLoop();
                } else {
                    this.phase = 'idle';
                }
            }, ms);
        },
        startScrollLoop() {
            this.clearTimers();
            const el = this.$refs.scrollBox;
            if (!el || !this.enabled || this.hovering || !this.hasOverflow) {
                this.phase = 'idle';
                return;
            }
            this.phase = 'scrolling';
            this.virtualTop = el.scrollTop;
            this.timerId = setInterval(() => {
                if (!this.enabled || this.hovering || !this.hasOverflow) {
                    this.clearTimers();
                    this.phase = 'idle';
                    return;
                }
                if (el.scrollTop + el.clientHeight >= el.scrollHeight - 1) {
                    this.clearTimers();
                    this.phase = 'pausing_end';
                    this.delayId = setTimeout(() => {
                        if (!this.enabled || this.hovering || !this.hasOverflow) {
                            this.phase = 'idle';
                            return;
                        }
                        this.phase = 'resetting';
                        el.scrollTo({ top: 0, behavior: 'smooth' });
                        this.virtualTop = 0;
                        this.delayId = setTimeout(() => {
                            if (this.enabled && !this.hovering && this.hasOverflow) {
                                this.startScrollLoop();
                            } else {
                                this.phase = 'idle';
                            }
                        }, 2500);
                    }, 2500);
                    return;
                }
                this.virtualTop += 0.65;
                el.scrollTop = this.virtualTop;
            }, 30);
        },
        pauseScroll() {
            this.hovering = true;
            this.clearTimers();
            this.phase = 'idle';
            if (this.$refs.scrollBox) {
                this.virtualTop = this.$refs.scrollBox.scrollTop;
            }
        },
        resumeScroll() {
            this.hovering = false;
            if (!this.enabled || !this.hasOverflow) return;
            const el = this.$refs.scrollBox;
            if (!el) return;
            this.virtualTop = el.scrollTop;
            if (el.scrollTop + el.clientHeight >= el.scrollHeight - 1) {
                this.scheduleStart(1200);
            } else {
                this.scheduleStart(600);
            }
        },
        onManualScroll() {
            if (this.phase !== 'scrolling' && this.phase !== 'resetting' && this.$refs.scrollBox) {
                this.virtualTop = this.$refs.scrollBox.scrollTop;
            }
        },
        setAutoScroll(state) {
            this.enabled = Boolean(state);
            if (!this.enabled) {
                this.clearTimers();
                this.phase = 'idle';
            } else if (this.hasOverflow && !this.hovering) {
                this.scheduleStart(500);
            }
        },
        toggleAutoScroll() {
            this.setAutoScroll(!this.enabled);
        },
        resetOnUpdate() {
            this.clearTimers();
            this.phase = 'idle';
            if (this.$refs.scrollBox) {
                this.$refs.scrollBox.scrollTop = 0;
                this.virtualTop = 0;
            }
            if (this.$refs.tbodyRef && !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
                this.$refs.tbodyRef.classList.remove('motion-fade-in-350');
                void this.$refs.tbodyRef.offsetWidth;
                this.$refs.tbodyRef.classList.add('motion-fade-in-350');
            }
            this.$nextTick(() => this.checkOverflow());
        },
        init() {
            this.$nextTick(() => {
                this.checkOverflow();
                if (window.ResizeObserver && this.$refs.scrollBox) {
                    this.ro = new ResizeObserver(() => this.checkOverflow());
                    this.ro.observe(this.$refs.scrollBox);
                    if (this.$refs.tbodyRef) {
                        this.ro.observe(this.$refs.tbodyRef);
                    }
                }
                if (window.MutationObserver && this.$refs.tbodyRef) {
                    this.mo = new MutationObserver(() => this.resetOnUpdate());
                    this.mo.observe(this.$refs.tbodyRef, { childList: true, subtree: true, characterData: true });
                }
            });
        },
        destroy() {
            this.clearTimers();
            if (this.ro) this.ro.disconnect();
            if (this.mo) this.mo.disconnect();
        }
    }"
>
    <div class="shrink-0 flex items-start justify-between gap-1.5">
        <div class="min-w-0">
            <h3 class="min-w-0 flex items-center gap-1.5 text-[11.5px] leading-none truncate">
                <span class="h-2 w-2 rounded-full bg-rose-600 shrink-0"></span>
                <span class="font-bold uppercase tracking-wider text-slate-800 dark:text-white shrink-0">Defect Detail</span>
                <span class="text-slate-400 dark:text-slate-500 shrink-0">&bull;</span>
                <span class="italic font-normal normal-case tracking-normal text-[10.5px] text-slate-500 dark:text-slate-400 truncate">100% Panel Inspection</span>
            </h3>
            <p class="text-[10px] font-medium text-[#475569] dark:text-slate-300 mt-0.5 leading-tight truncate">
                All defect types &amp; top contributing styles. Click row for PO details.
            </p>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            <span
                wire:loading.flex
                wire:target="openPanelDrilldown"
                style="display: none;"
                class="items-center gap-1 px-1.5 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-[10px] font-bold text-blue-700 dark:text-blue-300 shrink-0"
            >
                <svg class="h-2.5 w-2.5 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Loading...</span>
            </span>

            <button
                type="button"
                x-show="hasOverflow"
                x-cloak
                @click="toggleAutoScroll()"
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[10px] font-bold transition cursor-pointer shrink-0 leading-none"
                :class="enabled
                    ? (hovering ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300' : 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300')
                    : 'border-slate-300 bg-slate-100 text-[#475569] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'"
                :title="enabled ? 'Click or press Space to pause auto-scroll' : 'Click or press Space to resume auto-scroll'"
            >
                <span class="h-1.5 w-1.5 rounded-full" :class="enabled ? (hovering ? 'bg-amber-500' : 'bg-emerald-500 animate-pulse') : 'bg-slate-400'"></span>
                <span x-text="enabled ? (hovering ? 'Auto (Paused)' : 'Auto Scroll') : 'Auto Off'"></span>
            </button>
        </div>
    </div>

    <div
        wire:loading.class="opacity-60 pointer-events-none"
        wire:target="openPanelDrilldown"
        class="relative flex-1 min-h-0 transition-opacity duration-150"
    >
        <div
            x-ref="scrollBox"
            @mouseenter="pauseScroll()"
            @mouseleave="resumeScroll()"
            @touchstart.passive="pauseScroll()"
            @touchend.passive="resumeScroll()"
            @scroll.passive="onManualScroll()"
            class="w-full h-full max-h-[260px] lg:max-h-none overflow-y-auto overflow-x-auto lg:overflow-x-hidden rounded-lg border border-[#E2E8F0] dark:border-slate-800"
        >
            <table class="w-full table-fixed text-left text-[10.5px] xl:text-[11px] border-collapse">
                <thead class="sticky top-0 z-10 bg-slate-100 dark:bg-slate-800 text-[10px] xl:text-[10.5px] font-bold text-slate-700 dark:text-slate-200 leading-tight">
                    <tr>
                        <th class="py-1 px-1 text-center w-[6%]">No.</th>
                        <th class="py-1 px-1.5 w-[23%]">Defect</th>
                        <th class="py-1 px-1 text-center w-[9%]">Defect Qty</th>
                        <th class="py-1 px-1 text-center w-[10%]">% Total</th>
                        <th class="py-1 px-1.5 w-[27%]">Top Style (Most Contribute)</th>
                        <th class="py-1 px-1 text-center w-[9%]">Qty</th>
                        <th class="py-1 px-1 text-center w-[12%]">% Defect</th>
                        <th class="py-1 px-0.5 w-[4%]"></th>
                    </tr>
                </thead>
                <tbody x-ref="tbodyRef" class="divide-y divide-slate-200/80 dark:divide-slate-800 motion-fade-in-350">
                    @forelse ($allDefectDetail as $dIdx => $d)
                        @php
                            $displayName = $formatDefectName($d['name']);
                            $dotColor = $d['color'] ?? \App\Services\DashboardService::getDefectColor((string) ($d['code'] ?? ''), (string) ($d['name'] ?? ''));
                            $stylesRows = ! empty($d['top_styles']) ? $d['top_styles'] : [['style' => '-', 'is_others' => false, 'count' => 0, 'pct_of_defect' => 0]];
                            $rowspan = count($stylesRows);
                        @endphp
                        @foreach ($stylesRows as $sIdx => $stRow)
                            <tr
                                wire:click="openPanelDrilldown('defect', '{{ $d['code'] }}', 'Defect Code: [{{ $d['code'] }}] {{ $displayName }}')"
                                class="hover:bg-slate-50 dark:hover:bg-slate-800/60 transition cursor-pointer group"
                                title="Click to view PO &amp; Report details for [{{ $d['code'] }}] {{ $displayName }}"
                            >
                                @if ($sIdx === 0)
                                    <td rowspan="{{ $rowspan }}" class="py-1 px-1 text-center font-bold text-slate-700 dark:text-slate-200 align-middle border-r border-slate-100 dark:border-slate-800/80">
                                        {{ $dIdx + 1 }}
                                    </td>
                                    <td rowspan="{{ $rowspan }}" class="py-1 px-1.5 align-middle border-r border-slate-100 dark:border-slate-800/80 break-words">
                                        <div class="flex items-start gap-1.5 leading-tight">
                                            <span class="mt-1 h-2 w-2 rounded-full shrink-0" style="background-color: {{ $dotColor }}"></span>
                                            <span class="font-bold text-slate-900 dark:text-white group-hover:text-blue-700 dark:group-hover:text-blue-400 break-words">[{{ $d['code'] }}] {{ $displayName }}</span>
                                        </div>
                                    </td>
                                    <td rowspan="{{ $rowspan }}" class="py-1 px-1 text-center font-bold text-slate-900 dark:text-white align-middle border-r border-slate-100 dark:border-slate-800/80 tabular-nums">
                                        {{ number_format($d['count']) }}
                                    </td>
                                    <td rowspan="{{ $rowspan }}" class="py-1 px-1 text-center font-semibold text-slate-700 dark:text-slate-200 align-middle border-r border-slate-100 dark:border-slate-800/80 tabular-nums">
                                        {{ number_format($d['percentage'], 1) }}%
                                    </td>
                                @endif
                                <td class="py-1 px-1.5 font-semibold break-words leading-tight {{ $stRow['is_others'] ? 'text-[#475569] dark:text-slate-300 italic' : 'text-slate-800 dark:text-slate-100' }}">
                                    {{ $stRow['style'] }}
                                </td>
                                <td class="py-1 px-1 text-center font-bold text-slate-800 dark:text-slate-100 tabular-nums">
                                    {{ number_format($stRow['count']) }}
                                </td>
                                <td class="py-1 px-1 text-center font-semibold text-[#475569] dark:text-slate-300 tabular-nums">
                                    {{ number_format($stRow['pct_of_defect'], 1) }}%
                                </td>
                                @if ($sIdx === 0)
                                    <td rowspan="{{ $rowspan }}" class="py-1 px-0.5 text-center align-middle text-[#64748B] dark:text-slate-300 group-hover:text-blue-600 dark:group-hover:text-blue-400">
                                        <svg class="w-3 h-3 mx-auto group-hover:translate-x-0.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-[#475569] dark:text-slate-300">No defect types recorded in this period.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if (! empty($allDefectDetail))
                    <tfoot class="sticky bottom-0 z-10 bg-slate-100 dark:bg-slate-800 font-bold text-[10.5px] border-t-2 border-slate-200 dark:border-slate-700 leading-tight">
                        <tr>
                            <td colspan="2" class="py-1 px-2 text-center uppercase tracking-wider text-slate-800 dark:text-slate-100">Total</td>
                            <td class="py-1 px-1 text-center text-slate-900 dark:text-white tabular-nums">{{ number_format($top5Total['defect_count']) }}</td>
                            <td class="py-1 px-1 text-center text-slate-900 dark:text-white tabular-nums">{{ number_format($top5Total['defect_pct'], 0) }}%</td>
                            <td class="py-1 px-1.5 text-[#475569] dark:text-slate-300 font-semibold break-words">Total Style Contribution</td>
                            <td class="py-1 px-1 text-center text-slate-900 dark:text-white tabular-nums">{{ number_format($top5Total['top_style_count']) }}</td>
                            <td class="py-1 px-1 text-center text-slate-900 dark:text-white tabular-nums">{{ number_format($top5Total['top_style_pct'], 1) }}%</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
