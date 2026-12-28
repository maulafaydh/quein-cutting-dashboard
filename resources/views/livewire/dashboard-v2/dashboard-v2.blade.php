<div
    x-data="{
        handleAutoScrollSpace(e) {
            if (e.ctrlKey || e.metaKey || e.altKey || e.repeat) return;
            const activeEl = document.activeElement;
            const tag = activeEl ? activeEl.tagName.toLowerCase() : '';
            if (['input', 'textarea', 'select', 'button', 'a'].includes(tag) || activeEl?.isContentEditable) return;
            if ($wire.drilldownType || $wire.selectedCutworkScale !== null) return;
            const cards = Array.from(this.$el.querySelectorAll('[data-autoscroll-active]'))
                .filter(el => el.getAttribute('data-autoscroll-overflow') === 'true');
            if (!cards.length) return;
            e.preventDefault();
            const anyActive = cards.some(el => el.getAttribute('data-autoscroll-active') === 'true');
            window.dispatchEvent(new CustomEvent('dashboard-v2-autoscroll-set', { detail: { enabled: !anyActive } }));
        }
    }"
    @keydown.window.space="handleAutoScrollSpace($event)"
    class="min-h-screen lg:h-screen lg:overflow-hidden w-full overflow-x-clip flex flex-col bg-slate-100 text-slate-800 antialiased font-sans dark:bg-[#131314] dark:text-[#e3e3e3]"
>
    <!-- Single Page Command Center Content (TV / Monitoring Mode) -->
    <div class="flex-1 min-w-0 lg:min-h-0 flex flex-col">
        <header class="shrink-0 sticky top-0 z-30 bg-white/95 dark:bg-[#1e1f20]/95 backdrop-blur border-b border-slate-200/90 dark:border-neutral-800">
            <div class="w-full px-3 py-1.5 space-y-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <img src="{{ asset('logo.png') }}" alt="Quein Logo" class="h-6 w-6 object-contain shrink-0 drop-shadow-xs">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h1 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-white leading-none truncate">
                                Cutting Inspection Dashboard
                            </h1>
                        </div>
                        <p class="text-[10px] font-medium text-slate-600 dark:text-slate-300 leading-tight mt-0.5 truncate">
                            PT Pan Brothers Tbk &amp; Group
                        </p>
                    </div>
                </div>

                <!-- Theme Toggle + User -->
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    <button
                        type="button"
                        x-data="{
                            isDark: (localStorage.getItem('app_theme_v2') || 'light') === 'dark',
                            init() {
                                document.addEventListener('livewire:navigated', () => {
                                    this.isDark = (localStorage.getItem('app_theme_v2') || 'light') === 'dark';
                                });
                            },
                            toggle() {
                                this.isDark = !this.isDark;
                                window.toggleAppTheme(this.isDark ? 'dark' : 'light');
                            }
                        }"
                        x-on:theme-changed.window="isDark = ($event.detail === 'dark')"
                        x-on:click="toggle()"
                        role="switch"
                        :aria-checked="isDark.toString()"
                        :title="isDark ? 'Dark Mode active. Click to switch to Light Mode.' : 'Light Mode active. Click to switch to Dark Mode.'"
                        class="inline-flex min-h-[28px] items-center gap-1 rounded-full px-1 py-0.5 transition cursor-pointer select-none group"
                    >
                    
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="h-4 w-4 transition-colors duration-200"
                            :class="!isDark ? 'stroke-slate-800' : 'stroke-slate-500 group-hover:stroke-slate-400'"
                        >
                            <circle cx="12" cy="12" r="4"/>
                            <path d="M12 2v2"/>
                            <path d="M12 20v2"/>
                            <path d="m4.93 4.93 1.41 1.41"/>
                            <path d="m17.66 17.66 1.41 1.41"/>
                            <path d="M2 12h2"/>
                            <path d="M20 12h2"/>
                            <path d="m6.34 17.66-1.41 1.41"/>
                            <path d="m19.07 4.93-1.41 1.41"/>
                        </svg>

                        <div
                            class="relative h-6 w-10 rounded-full transition-colors duration-200"
                            :class="isDark ? 'bg-slate-600' : 'bg-slate-300'"
                        >
                            <div
                                class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow-md transition-transform duration-200"
                                :class="isDark ? 'translate-x-[18px]' : 'translate-x-0.5'"
                            ></div>
                        </div>
                    
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="h-4 w-4 transition-colors duration-200"
                            :class="isDark ? 'stroke-slate-200' : 'stroke-slate-400 group-hover:stroke-slate-600'"
                        >
                            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                        </svg>
                    </button>
                    <div class="flex items-center gap-2 pl-1.5 pr-2.5 py-0.5 rounded-full bg-slate-50 border border-slate-200/70 dark:bg-neutral-800/80 dark:border-neutral-700/60 text-xs">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-600 to-indigo-600 text-white font-bold text-[11px]">
                            {{ $user?->initials() ?? 'U' }}
                        </span>
                        <div class="text-left leading-tight hidden sm:block">
                            <span class="font-bold text-[11px] text-slate-800 dark:text-slate-200 block truncate max-w-[120px]">{{ $user?->name }}</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 capitalize block leading-none">{{ $user?->role }} @if ($user?->factory) (P{{ $user->factory->code }}) @endif</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            @php
                $factoryOptions = $filterOptions['factories']->map(fn ($fac) => [
                    'value' => $fac->id,
                    'label' => "P{$fac->code} ({$fac->report_prefix}) - {$fac->name}",
                ])->values()->all();
                $isAdminUser = $user->isAdmin();
                $hasActiveFilters = ! empty($buyers) || ! empty($styles) || ! empty($items) || ($isAdminUser && ! empty($factoryIds));
            @endphp
            <div
                x-data="{
                    isAdmin: @js($isAdminUser),
                    matrix: @js($filterMatrix ?? []),
                    norm(arr) {
                        return JSON.stringify([...(Array.isArray(arr) ? arr : [])].map(String).sort());
                    },
                    get availableBuyers() {
                        const fIds = (Array.isArray($wire.pendingFactoryIds) ? $wire.pendingFactoryIds : []).map(String);
                        const set = new Set();
                        for (const row of this.matrix) {
                            if (fIds.length > 0 && !fIds.includes(String(row.f))) continue;
                            if (row.b) set.add(row.b);
                        }
                        return Array.from(set);
                    },
                    get availableStyles() {
                        const fIds = (Array.isArray($wire.pendingFactoryIds) ? $wire.pendingFactoryIds : []).map(String);
                        const bList = Array.isArray($wire.pendingBuyers) ? $wire.pendingBuyers : [];
                        const set = new Set();
                        for (const row of this.matrix) {
                            if (fIds.length > 0 && !fIds.includes(String(row.f))) continue;
                            if (bList.length > 0 && !bList.includes(row.b)) continue;
                            if (row.s) set.add(row.s);
                        }
                        return Array.from(set);
                    },
                    get availableItems() {
                        const fIds = (Array.isArray($wire.pendingFactoryIds) ? $wire.pendingFactoryIds : []).map(String);
                        const bList = Array.isArray($wire.pendingBuyers) ? $wire.pendingBuyers : [];
                        const sList = Array.isArray($wire.pendingStyles) ? $wire.pendingStyles : [];
                        const set = new Set();
                        for (const row of this.matrix) {
                            if (fIds.length > 0 && !fIds.includes(String(row.f))) continue;
                            if (bList.length > 0 && !bList.includes(row.b)) continue;
                            if (sList.length > 0 && !sList.includes(row.s)) continue;
                            if (row.i) set.add(row.i);
                        }
                        return Array.from(set);
                    },
                    init() {
                        this.$watch('$wire.pendingFactoryIds', () => this.pruneDrafts(true));
                        this.$watch('$wire.pendingBuyers', () => this.pruneDrafts(false));
                        this.$watch('$wire.pendingStyles', () => this.pruneItemDrafts());
                    },
                    pruneDrafts(pruneBuyers) {
                        if (pruneBuyers && Array.isArray($wire.pendingBuyers) && $wire.pendingBuyers.length > 0) {
                            const allowedB = new Set(this.availableBuyers);
                            const nextB = $wire.pendingBuyers.filter(v => allowedB.has(v));
                            if (nextB.length !== $wire.pendingBuyers.length) {
                                $wire.pendingBuyers = nextB;
                            }
                        }
                        if (Array.isArray($wire.pendingStyles) && $wire.pendingStyles.length > 0) {
                            const allowedS = new Set(this.availableStyles);
                            const nextS = $wire.pendingStyles.filter(v => allowedS.has(v));
                            if (nextS.length !== $wire.pendingStyles.length) {
                                $wire.pendingStyles = nextS;
                            }
                        }
                        this.pruneItemDrafts();
                    },
                    pruneItemDrafts() {
                        if (Array.isArray($wire.pendingItems) && $wire.pendingItems.length > 0) {
                            const allowedI = new Set(this.availableItems);
                            const nextI = $wire.pendingItems.filter(v => allowedI.has(v));
                            if (nextI.length !== $wire.pendingItems.length) {
                                $wire.pendingItems = nextI;
                            }
                        }
                    },
                    get hasPendingChanges() {
                        return (this.isAdmin && this.norm($wire.pendingFactoryIds) !== this.norm($wire.factoryIds))
                            || this.norm($wire.pendingBuyers) !== this.norm($wire.buyers)
                            || this.norm($wire.pendingStyles) !== this.norm($wire.styles)
                            || this.norm($wire.pendingItems) !== this.norm($wire.items);
                    },
                    get hasAnySelectedFilter() {
                        return (this.isAdmin && (($wire.pendingFactoryIds || []).length > 0 || ($wire.factoryIds || []).length > 0))
                            || ($wire.pendingBuyers || []).length > 0 || ($wire.buyers || []).length > 0
                            || ($wire.pendingStyles || []).length > 0 || ($wire.styles || []).length > 0
                            || ($wire.pendingItems || []).length > 0 || ($wire.items || []).length > 0;
                    }
                }"
                wire:loading.class="opacity-70 pointer-events-none"
                wire:target="applyFilters, resetFilters, setDateRange, applyPreset"
                class="flex flex-wrap items-center gap-2 pt-1.5 border-t border-slate-200/60 dark:border-neutral-800/60 text-xs font-semibold transition-opacity duration-150"
            >
                <div
                    x-data="{
                        open: false,
                        tempFrom: '{{ $dateFrom }}',
                        tempTo: '{{ $dateTo }}',
                        apply() {
                            if (this.tempFrom && this.tempTo && this.tempFrom > this.tempTo) {
                                let t = this.tempFrom; this.tempFrom = this.tempTo; this.tempTo = t;
                            }
                            $wire.setDateRange(this.tempFrom, this.tempTo);
                            this.open = false;
                        },
                        reset30Days() {
                            $wire.applyPreset('30d');
                            this.open = false;
                        }
                    }"
                    class="relative shrink-0"
                >
                    <button
                        type="button"
                        @click="open = !open"
                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-[11px] font-semibold text-slate-800 dark:text-slate-200 hover:border-blue-400 transition shadow-2xs cursor-pointer min-h-[28px]"
                    >
                        <svg class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span class="font-bold text-slate-900 dark:text-white">{{ $periodInfo['label'] }}</span>
                    </button>

                    <div
                        x-show="open"
                        @click.outside="open = false"
                        class="absolute left-0 mt-2 z-50 w-72 max-w-[calc(100vw-2rem)] rounded-2xl bg-white dark:bg-neutral-900 border border-slate-200 dark:border-neutral-800 p-4 shadow-xl text-xs space-y-3"
                        style="display: none;"
                    >
                        <div class="space-y-2.5">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">Start Date:</label>
                                <input type="date" x-model="tempFrom" class="w-full bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 rounded-xl px-2.5 py-1.5 text-xs font-semibold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">End Date:</label>
                                <input type="date" x-model="tempTo" class="w-full bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 rounded-xl px-2.5 py-1.5 text-xs font-semibold">
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-neutral-800">
                            <button type="button" @click="reset30Days()" class="text-[11px] font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">Reset 30 Days</button>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="open = false" class="px-2.5 py-1 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer font-bold">Cancel</button>
                                <button type="button" @click="apply()" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">Apply</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="h-5 w-px bg-slate-200 dark:bg-neutral-700 hidden sm:block"></div>

                <x-dashboard.multi-select wire-model="pendingFactoryIds" :live="false" :compact="true" label="Factory" placeholder="All Factories" search-placeholder="Search factory..." select-all-label="Select All" clear-label="Clear" empty-label="No options available" clear-search-title="Clear search" :options="$factoryOptions" :selected="$pendingFactoryIds" :disabled="! $isAdminUser" />
                <x-dashboard.multi-select wire-model="pendingBuyers" :live="false" :compact="true" allowed-values-expr="availableBuyers" label="Buyer" placeholder="All Buyers" search-placeholder="Search buyer..." select-all-label="Select All" clear-label="Clear" empty-label="No options available" clear-search-title="Clear search" :options="$filterOptions['buyers']" :selected="$pendingBuyers" />
                <x-dashboard.multi-select wire-model="pendingStyles" :live="false" :compact="true" allowed-values-expr="availableStyles" label="Style" placeholder="All Styles" search-placeholder="Search style..." select-all-label="Select All" clear-label="Clear" empty-label="No options available" clear-search-title="Clear search" :options="$filterOptions['styles']" :selected="$pendingStyles" />
                <x-dashboard.multi-select wire-model="pendingItems" :live="false" :compact="true" allowed-values-expr="availableItems" label="Item" placeholder="All Items" search-placeholder="Search item..." select-all-label="Select All" clear-label="Clear" empty-label="No options available" clear-search-title="Clear search" :options="$filterOptions['items']" :selected="$pendingItems" />

                <button
                    type="button"
                    wire:click="applyFilters"
                    wire:loading.attr="disabled"
                    wire:target="applyFilters, resetFilters"
                    :class="hasPendingChanges
                        ? 'bg-blue-600 hover:bg-blue-700 text-white border-blue-600 shadow-sm ring-2 ring-blue-500/25'
                        : 'bg-blue-50 hover:bg-blue-100 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:hover:bg-blue-900/60 dark:border-blue-800/70 dark:text-blue-300'"
                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg border text-[11px] font-bold transition cursor-pointer min-h-[28px] shrink-0"
                >
                    <span wire:loading.remove wire:target="applyFilters" class="inline-flex items-center gap-1.5">
                        <span x-show="hasPendingChanges" x-cloak class="h-1.5 w-1.5 rounded-full bg-amber-300 animate-pulse shrink-0"></span>
                        <span>Apply Filter</span>
                    </span>
                    <span wire:loading.flex wire:target="applyFilters" style="display: none;" class="items-center gap-1.5">
                        <svg class="h-3 w-3 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Applying...</span>
                    </span>
                </button>

                <button
                    type="button"
                    x-show="hasAnySelectedFilter"
                    @if (! $hasActiveFilters) x-cloak @endif
                    wire:click="resetFilters"
                    wire:loading.attr="disabled"
                    wire:target="applyFilters, resetFilters"
                    class="ml-auto inline-flex items-center gap-1 px-2 py-0.5 rounded-lg border border-rose-200 dark:border-rose-800/70 bg-rose-50/80 dark:bg-rose-950/40 text-[11px] font-bold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition cursor-pointer min-h-[28px] shrink-0"
                >
                    <span wire:loading.remove wire:target="resetFilters">&times; Reset Filter</span>
                    <span wire:loading.flex wire:target="resetFilters" style="display: none;" class="items-center gap-1.5">
                        <svg class="h-3 w-3 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Resetting...</span>
                    </span>
                </button>
            </div>
            </div>
        </header>

        <main class="flex-1 min-w-0 lg:min-h-0 w-full px-3 py-2 flex flex-col gap-2">
            {{-- Row 1: KPI Summary (4 Columns Compact TV Header Row) --}}
            <section id="section-kpi" class="shrink-0 scroll-mt-24">
                @include('livewire.dashboard-v2.partials.tab-summary')
            </section>

            {{-- Dynamic 50:50 Container wrapping Row 2 & Row 3 for TV Full-Screen Fit --}}
            <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-rows-[minmax(0,1fr)_minmax(0,1fr)] gap-2.5">
                {{-- Row 2: 100% Panel Inspection (Top 10 Defect | Defect Detail | Defect Monitoring) --}}
                <section id="section-panel-inspection" class="min-h-0 h-full grid grid-cols-1 lg:grid-cols-[minmax(0,0.82fr)_minmax(0,1.09fr)_minmax(0,1.09fr)] gap-2.5 items-stretch scroll-mt-24">
                    @include('livewire.dashboard-v2.partials.panel-top10')
                    @include('livewire.dashboard-v2.partials.panel-defect-detail')
                    @include('livewire.dashboard-v2.partials.panel-monitoring')
                </section>

                {{-- Row 3: Cutting Accuracy & Spreading (Cutting Accuracy | Daily Spreading Trend | Activity Summary by Style) --}}
                <section id="section-cutwork-spreading" class="min-h-0 h-full grid grid-cols-1 lg:grid-cols-[minmax(0,0.82fr)_minmax(0,1.09fr)_minmax(0,1.09fr)] gap-2.5 items-stretch scroll-mt-24">
                    @include('livewire.dashboard-v2.partials.tab-cutwork')
                    @include('livewire.dashboard-v2.partials.spreading-trend')
                    @include('livewire.dashboard-v2.partials.spreading-style-summary')
                </section>
            </div>

            {{-- Modals & Global Loading Overlay --}}
            <div
                wire:loading.flex
                wire:target="applyFilters, resetFilters, setDateRange, applyPreset, openPanelDrilldown, closePanelDrilldown, selectCutworkScale, clearCutworkScale"
                style="display: none;"
                class="fixed inset-0 z-[60] items-center justify-center p-4 bg-slate-950/35 backdrop-blur-[1px]"
                aria-live="polite"
                role="status"
            >
                <div class="inline-flex items-center gap-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white/95 dark:bg-slate-900/95 px-5 py-3.5 shadow-2xl">
                    <svg class="h-5 w-5 animate-spin text-blue-600 dark:text-blue-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100">
                        <span wire:loading wire:target="applyFilters">Applying filters &amp; loading data...</span>
                        <span wire:loading wire:target="resetFilters">Resetting filters &amp; loading data...</span>
                        <span wire:loading wire:target="setDateRange, applyPreset">Updating date range...</span>
                        <span wire:loading wire:target="openPanelDrilldown">Loading report details...</span>
                        <span wire:loading wire:target="closePanelDrilldown">Closing details...</span>
                        <span wire:loading wire:target="selectCutworkScale">Loading deviation impact...</span>
                        <span wire:loading wire:target="clearCutworkScale">Closing deviation impact...</span>
                    </div>
                </div>
            </div>

            @if ($drilldownType && $drilldownKey && !empty($panelDrilldown))
                @include('livewire.dashboard-v2.partials.panel-drilldown-modal')
            @endif

            @if (! empty($cutworkDeviationImpact))
                @include('livewire.dashboard-v2.partials.cutwork-impact-panel')
            @endif
        </main>

        <footer class="shrink-0 py-1 text-center text-[10px] text-slate-600 dark:text-neutral-300 border-t border-slate-200/70 dark:border-neutral-800/80">
            <p>Copyright &copy; 2026 <b>PT Pan Brothers Tbk &amp; Group</b>. All rights reserved.</p>
        </footer>
    </div>
</div>
