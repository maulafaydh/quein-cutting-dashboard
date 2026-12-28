@php
    $sp = $spreadingV2 ?? [];
    $styleBreakdown = $sp['style_breakdown'] ?? [];
    $styleMotionKey = substr(md5(json_encode($styleBreakdown)), 0, 10);
@endphp

<!-- Row 3 Kanan: ACTIVITY SUMMARY BY STYLE (Mode TV Compact + Auto-Scroll) -->
<div
    wire:key="style-summary-card-{{ $styleMotionKey }}"
    class="min-w-0 h-full min-h-[280px] lg:min-h-0 rounded-[12px] border border-[#E2E8F0] dark:border-slate-800 bg-white dark:bg-slate-900 p-2.5 shadow-xs flex flex-col gap-1.5 overflow-hidden"
    :data-autoscroll-overflow="hasStyleOverflow.toString()"
    :data-autoscroll-active="(hasStyleOverflow && autoEnabled).toString()"
    @dashboard-v2-autoscroll-set.window="setAutoScroll($event.detail.enabled)"
    x-data="{
        sortBy: 'layers',
        styles: @js($styleBreakdown),
        autoEnabled: true,
        hoveringStyleTable: false,
        hasStyleOverflow: false,
        virtualTop: 0,
        phase: 'idle',
        timerId: null,
        delayId: null,
        ro: null,
        mo: null,
        get sortedStyles() {
            const key = this.sortBy === 'cuts' ? 'cuts_count' : (this.sortBy === 'rolls' ? 'rolls_count' : 'layers_count');
            return [...this.styles].sort((a, b) => (Number(b[key] || 0) - Number(a[key] || 0)) || (Number(b.layers_count || 0) - Number(a.layers_count || 0)));
        },
        get maxMetricVal() {
            const key = this.sortBy === 'cuts' ? 'cuts_count' : (this.sortBy === 'rolls' ? 'rolls_count' : 'layers_count');
            return Math.max(1, ...this.styles.map(s => Number(s[key] || 0)));
        },
        barWidth(item) {
            const key = this.sortBy === 'cuts' ? 'cuts_count' : (this.sortBy === 'rolls' ? 'rolls_count' : 'layers_count');
            const v = Number(item[key] || 0);
            return Math.min(100, Math.max(4, Math.round((v / this.maxMetricVal) * 100)));
        },
        clearTimers() {
            if (this.timerId) { clearInterval(this.timerId); this.timerId = null; }
            if (this.delayId) { clearTimeout(this.delayId); this.delayId = null; }
        },
        checkOverflow() {
            const el = this.$refs.styleScrollBox;
            if (!el) {
                this.clearTimers();
                this.phase = 'idle';
                return;
            }
            this.hasStyleOverflow = el.scrollHeight > el.clientHeight + 2;
            if (!this.hasStyleOverflow) {
                this.clearTimers();
                this.phase = 'idle';
                el.scrollTop = 0;
                this.virtualTop = 0;
            } else if (this.autoEnabled && !this.hoveringStyleTable && this.phase === 'idle') {
                this.scheduleStart(2500);
            }
        },
        scheduleStart(ms = 2500) {
            this.clearTimers();
            if (!this.autoEnabled || this.hoveringStyleTable || !this.hasStyleOverflow) {
                this.phase = 'idle';
                return;
            }
            this.phase = 'pausing_start';
            this.delayId = setTimeout(() => {
                if (this.autoEnabled && !this.hoveringStyleTable && this.hasStyleOverflow) {
                    this.startScrollLoop();
                } else {
                    this.phase = 'idle';
                }
            }, ms);
        },
        startScrollLoop() {
            this.clearTimers();
            const el = this.$refs.styleScrollBox;
            if (!el || !this.autoEnabled || this.hoveringStyleTable || !this.hasStyleOverflow) {
                this.phase = 'idle';
                return;
            }
            this.phase = 'scrolling';
            this.virtualTop = el.scrollTop;
            this.timerId = setInterval(() => {
                if (!this.autoEnabled || this.hoveringStyleTable || !this.hasStyleOverflow) {
                    this.clearTimers();
                    this.phase = 'idle';
                    return;
                }
                if (el.scrollTop + el.clientHeight >= el.scrollHeight - 1) {
                    this.clearTimers();
                    this.phase = 'pausing_end';
                    this.delayId = setTimeout(() => {
                        if (!this.autoEnabled || this.hoveringStyleTable || !this.hasStyleOverflow) {
                            this.phase = 'idle';
                            return;
                        }
                        this.phase = 'resetting';
                        el.scrollTo({ top: 0, behavior: 'smooth' });
                        this.virtualTop = 0;
                        this.delayId = setTimeout(() => {
                            if (this.autoEnabled && !this.hoveringStyleTable && this.hasStyleOverflow) {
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
            this.hoveringStyleTable = true;
            this.clearTimers();
            this.phase = 'idle';
            if (this.$refs.styleScrollBox) {
                this.virtualTop = this.$refs.styleScrollBox.scrollTop;
            }
        },
        resumeScroll() {
            this.hoveringStyleTable = false;
            if (!this.autoEnabled || !this.hasStyleOverflow) return;
            const el = this.$refs.styleScrollBox;
            if (!el) return;
            this.virtualTop = el.scrollTop;
            if (el.scrollTop + el.clientHeight >= el.scrollHeight - 1) {
                this.scheduleStart(1200);
            } else {
                this.scheduleStart(600);
            }
        },
        onManualScroll() {
            if (this.phase !== 'scrolling' && this.phase !== 'resetting' && this.$refs.styleScrollBox) {
                this.virtualTop = this.$refs.styleScrollBox.scrollTop;
            }
        },
        setAutoScroll(state) {
            this.autoEnabled = Boolean(state);
            if (!this.autoEnabled) {
                this.clearTimers();
                this.phase = 'idle';
            } else if (this.hasStyleOverflow && !this.hoveringStyleTable) {
                this.scheduleStart(500);
            }
        },
        toggleAutoScroll() {
            this.setAutoScroll(!this.autoEnabled);
        },
        resetOnUpdate() {
            this.clearTimers();
            this.phase = 'idle';
            if (this.$refs.styleScrollBox) {
                this.$refs.styleScrollBox.scrollTop = 0;
                this.virtualTop = 0;
            }
            this.$nextTick(() => this.checkOverflow());
        },
        init() {
            this.$watch('sortBy', () => this.resetOnUpdate());
            this.$nextTick(() => {
                this.checkOverflow();
                if (window.ResizeObserver && this.$refs.styleScrollBox) {
                    this.ro = new ResizeObserver(() => this.checkOverflow());
                    this.ro.observe(this.$refs.styleScrollBox);
                    if (this.$refs.styleTbodyRef) {
                        this.ro.observe(this.$refs.styleTbodyRef);
                    }
                }
                if (window.MutationObserver && this.$refs.styleTbodyRef) {
                    this.mo = new MutationObserver(() => this.resetOnUpdate());
                    this.mo.observe(this.$refs.styleTbodyRef, { childList: true, subtree: true, characterData: true });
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
    <div class="flex items-start justify-between gap-2 shrink-0">
        <div class="min-w-0">
            <h3 class="text-[11.5px] font-bold uppercase tracking-wider text-slate-800 dark:text-white flex items-center gap-1.5 leading-none whitespace-nowrap">
                <span class="h-2 w-2 rounded-full bg-indigo-600 shrink-0"></span>
                <span>Summary Spreading by Style</span>
            </h3>
            <p class="text-[10px] font-medium text-[#475569] dark:text-slate-300 mt-0.5 truncate leading-tight">
                Ranked by highest activity volume across Cut, Layer, and Roll.
            </p>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            <button
                type="button"
                x-show="hasStyleOverflow"
                x-cloak
                @click="toggleAutoScroll()"
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[10px] font-bold transition cursor-pointer shrink-0 leading-none"
                :class="autoEnabled
                    ? (hoveringStyleTable ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300' : 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300')
                    : 'border-slate-300 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'"
                :title="autoEnabled ? 'Click or press Space to pause auto-scroll' : 'Click or press Space to resume auto-scroll'"
            >
                <span class="h-1.5 w-1.5 rounded-full" :class="autoEnabled ? (hoveringStyleTable ? 'bg-amber-500' : 'bg-emerald-500 animate-pulse') : 'bg-slate-400'"></span>
                <span x-text="autoEnabled ? (hoveringStyleTable ? 'Auto (Paused)' : 'Auto Scroll') : 'Auto Off'"></span>
            </button>
        </div>
    </div>

    <div class="flex-1 flex flex-col gap-1 min-h-0">
        <div class="flex flex-wrap items-center justify-between gap-1 text-[10px] shrink-0 leading-none">
            <div class="flex items-center gap-1">
                <span class="font-bold text-[#475569] dark:text-slate-400">Sort by:</span>
                <button
                    type="button"
                    @click="sortBy = 'layers'"
                    :class="sortBy === 'layers' ? 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-700' : 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                    class="px-1.5 py-0.5 rounded-md border font-bold cursor-pointer transition"
                >
                    Layer
                </button>
                <button
                    type="button"
                    @click="sortBy = 'cuts'"
                    :class="sortBy === 'cuts' ? 'bg-blue-100 text-blue-800 border-blue-300 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-700' : 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                    class="px-1.5 py-0.5 rounded-md border font-bold cursor-pointer transition"
                >
                    Cut
                </button>
                <button
                    type="button"
                    @click="sortBy = 'rolls'"
                    :class="sortBy === 'rolls' ? 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-700' : 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                    class="px-1.5 py-0.5 rounded-md border font-bold cursor-pointer transition"
                >
                    Roll
                </button>
            </div>
            <span class="font-semibold text-[#475569] dark:text-slate-400" x-text="styles.length + ' Styles'"></span>
        </div>

        <div class="relative flex-1 min-h-0">
            <div
                x-ref="styleScrollBox"
                @mouseenter="pauseScroll()"
                @mouseleave="resumeScroll()"
                @touchstart.passive="pauseScroll()"
                @touchend.passive="resumeScroll()"
                @scroll.passive="onManualScroll()"
                class="lg:absolute lg:inset-0 w-full h-full max-h-[260px] lg:max-h-none overflow-x-auto lg:overflow-x-hidden overflow-y-auto rounded-lg border border-slate-200 dark:border-slate-800"
            >
                <table class="w-full lg:table-fixed text-left text-[10.5px] xl:text-[11px] border-collapse">
                    <thead class="sticky top-0 z-10 bg-slate-100 dark:bg-slate-800 text-[10px] xl:text-[10.5px] font-bold text-slate-700 dark:text-slate-200">
                        <tr>
                            <th class="py-1 px-1.5 text-center w-[10%] whitespace-nowrap">No.</th>
                            <th class="py-1 px-1.5 w-[44%] whitespace-nowrap">Style / Buyer</th>
                            <th class="py-1 px-1.5 w-[14%] text-right whitespace-nowrap">
                                <button type="button" @click="sortBy = 'cuts'" class="inline-flex items-center gap-0.5 cursor-pointer hover:text-blue-600 dark:hover:text-blue-400">
                                    <span>Cut</span>
                                    <span x-show="sortBy === 'cuts'" class="text-blue-600 dark:text-blue-400">&darr;</span>
                                </button>
                            </th>
                            <th class="py-1 px-1.5 w-[16%] text-right whitespace-nowrap">
                                <button type="button" @click="sortBy = 'layers'" class="inline-flex items-center gap-0.5 cursor-pointer hover:text-amber-600 dark:hover:text-amber-400">
                                    <span>Layer</span>
                                    <span x-show="sortBy === 'layers'" class="text-amber-600 dark:text-amber-400">&darr;</span>
                                </button>
                            </th>
                            <th class="py-1 px-1.5 w-[16%] text-right whitespace-nowrap">
                                <button type="button" @click="sortBy = 'rolls'" class="inline-flex items-center gap-0.5 cursor-pointer hover:text-emerald-600 dark:hover:text-emerald-400">
                                    <span>Roll</span>
                                    <span x-show="sortBy === 'rolls'" class="text-emerald-600 dark:text-emerald-400">&darr;</span>
                                </button>
                            </th>
                        </tr>
                    </thead>
                    <tbody x-ref="styleTbodyRef" class="divide-y divide-slate-100 dark:divide-slate-800 motion-fade-in-350">
                        <template x-if="sortedStyles.length === 0">
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-600 dark:text-slate-300">No style data in this period.</td>
                            </tr>
                        </template>
                        <template x-for="(st, idx) in sortedStyles" :key="st.style">
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition">
                                <td class="py-1 px-1.5 text-center font-bold text-[#475569] dark:text-slate-400 whitespace-nowrap" x-text="idx + 1"></td>
                                <td class="py-1 px-1.5 min-w-0">
                                    <div class="flex items-center justify-between gap-1.5 min-w-0 leading-tight">
                                        <span class="font-extrabold text-slate-900 dark:text-white truncate min-w-0" x-text="st.style"></span>
                                        <span class="text-[10px] font-bold text-[#64748B] dark:text-slate-400 shrink-0" x-text="st.reports_count + ' rpt'"></span>
                                    </div>
                                    <div class="flex items-center justify-between gap-1.5 min-w-0 leading-tight">
                                        <span class="text-[10px] font-medium text-[#64748B] dark:text-slate-400 truncate" x-text="st.buyer"></span>
                                    </div>
                                    <div class="mt-1 h-1 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-200 motion-progress-fill"
                                            :class="sortBy === 'cuts' ? 'bg-blue-500' : (sortBy === 'rolls' ? 'bg-emerald-500' : 'bg-amber-500')"
                                            :style="`width: ${barWidth(st)}%; animation-delay: ${Math.min(idx, 12) * 60}ms;`"
                                        ></div>
                                    </div>
                                </td>
                                <td class="py-1 px-1.5 text-right font-bold whitespace-nowrap text-blue-700 dark:text-blue-400 tabular-nums" x-text="Number(st.cuts_count).toLocaleString()"></td>
                                <td class="py-1 px-1.5 text-right font-black whitespace-nowrap text-amber-700 dark:text-amber-300 tabular-nums" x-text="Number(st.layers_count).toLocaleString()"></td>
                                <td class="py-1 px-1.5 text-right whitespace-nowrap tabular-nums leading-tight">
                                    <span class="font-bold text-emerald-700 dark:text-emerald-400" x-text="Number(st.rolls_count).toLocaleString()"></span>
                                    <span class="block text-[10px] text-[#64748B] dark:text-slate-400" x-text="st.lots_count + ' lots'"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
