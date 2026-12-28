@props([
    'wireModel',
    'label',
    'placeholder' => 'Semua',
    'options' => [],
    'selected' => [],
    'disabled' => false,
    'searchPlaceholder' => 'Ketik untuk mencari...',
    'selectAllLabel' => 'Pilih Semua',
    'clearLabel' => 'Hapus Pilihan',
    'emptyLabel' => 'Tidak ada opsi tersedia',
    'clearSearchTitle' => 'Hapus pencarian',
    'live' => true,
    'allowedValuesExpr' => null,
    'compact' => false,
])

@php
    $normalizedOptions = collect($options)->map(function ($opt) {
        if (is_array($opt)) {
            return [
                'value' => $opt['value'],
                'label' => (string) ($opt['label'] ?? $opt['value']),
            ];
        }

        return [
            'value' => $opt,
            'label' => (string) $opt,
        ];
    })->values()->all();

    $selectedCount = count($selected);
    $firstSelectedLabel = null;
    if ($selectedCount === 1) {
        $firstVal = (string) $selected[0];
        $match = collect($normalizedOptions)->first(fn ($o) => (string) $o['value'] === $firstVal);
        $firstSelectedLabel = $match['label'] ?? $firstVal;
    }
@endphp

<div
    x-data="{
        open: false,
        alignRight: false,
        search: '',
        optionsList: @js($normalizedOptions),
        selected: @if ($live) @entangle($wireModel).live @else @entangle($wireModel) @endif,
        get selectedCount() {
            return Array.isArray(this.selected) ? this.selected.length : 0;
        },
        get buttonText() {
            if (this.selectedCount === 0) return @js($placeholder);
            if (this.selectedCount === 1) {
                const firstVal = String(this.selected[0]);
                const match = this.optionsList.find(o => String(o.value) === firstVal);
                return match ? match.label : firstVal;
            }
            return @js($label);
        },
        get hasVisibleOption() {
            const q = this.search.trim().toLowerCase();
            return this.optionsList.some(o => this.isOptionAllowed(o.value) && (!q || String(o.label).toLowerCase().includes(q)));
        },
        isOptionAllowed(val) {
            @if ($allowedValuesExpr)
                const allowed = {{ $allowedValuesExpr }};
                return !Array.isArray(allowed) || allowed.some(v => String(v) === String(val));
            @else
                return true;
            @endif
        },
        togglePopover() {
            this.open = !this.open;
            if (this.open) {
                const rect = this.$refs.triggerBtn?.getBoundingClientRect();
                if (rect) {
                    const spaceRight = window.innerWidth - rect.left;
                    this.alignRight = spaceRight < 296 && rect.right > spaceRight;
                }
                this.$nextTick(() => this.$refs.searchInput?.focus());
            } else {
                this.search = '';
            }
        },
        isSelected(val) {
            return Array.isArray(this.selected) && this.selected.some(v => String(v) === String(val));
        },
        toggle(val) {
            if (!Array.isArray(this.selected)) {
                this.selected = [];
            }
            if (this.isSelected(val)) {
                this.selected = this.selected.filter(v => String(v) !== String(val));
            } else {
                this.selected = [...this.selected, val];
            }
        },
        selectAllVisible() {
            const visibleValues = Array.from($refs.optionsList.querySelectorAll('[data-option-value]'))
                .filter(el => el.style.display !== 'none')
                .map(el => {
                    const raw = el.getAttribute('data-option-value');
                    const isNum = el.getAttribute('data-option-numeric') === '1';
                    return isNum ? Number(raw) : raw;
                });
            const current = Array.isArray(this.selected) ? [...this.selected] : [];
            visibleValues.forEach(val => {
                if (!current.some(v => String(v) === String(val))) {
                    current.push(val);
                }
            });
            this.selected = current;
        },
        clearAll() {
            this.selected = [];
        },
        close() {
            this.open = false;
            this.search = '';
        }
    }"
    @keydown.escape.window="close()"
    class="relative shrink-0"
>
    @if ($disabled)
        <div class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 {{ $compact ? 'px-2 py-0.5 min-h-[28px] text-[11px]' : 'px-2.5 py-1.5 min-h-[36px] text-xs' }} font-semibold text-slate-600 dark:border-neutral-700 dark:bg-neutral-800/70 dark:text-slate-300 opacity-80 cursor-not-allowed">
            <span class="truncate max-w-[180px]">{{ $firstSelectedLabel ?? $placeholder }}</span>
        </div>
    @else
        <!-- Trigger Button -->
        <button
            x-ref="triggerBtn"
            type="button"
            @click="togglePopover()"
            class="inline-flex items-center gap-1.5 rounded-lg border {{ $compact ? 'px-2 py-0.5 min-h-[28px] text-[11px]' : 'px-3 py-1.5 min-h-[36px] text-xs' }} font-semibold transition shadow-2xs cursor-pointer"
            :class="selectedCount > 0 ? 'border-blue-400 bg-blue-50/70 text-blue-800 dark:border-blue-600 dark:bg-blue-950/40 dark:text-blue-200' : 'border-slate-200 bg-white text-slate-800 hover:border-blue-400 dark:border-neutral-700 dark:bg-neutral-800 dark:text-slate-200 dark:hover:border-blue-500'"
        >
            <span class="truncate max-w-[160px]" x-text="buttonText">
                @if ($selectedCount === 0)
                    {{ $placeholder }}
                @elseif ($selectedCount === 1)
                    {{ $firstSelectedLabel }}
                @else
                    {{ $label }}
                @endif
            </span>

            <span
                x-show="selectedCount > 1"
                @if ($selectedCount <= 1) x-cloak @endif
                x-text="selectedCount"
                class="inline-flex items-center justify-center px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-600 text-white leading-none"
            >{{ $selectedCount }}</span>

            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150 shrink-0" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <!-- Dropdown Popover -->
        <div
            x-show="open"
            @click.outside="close()"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
            :class="alignRight ? 'right-0' : 'left-0'"
            class="absolute mt-1.5 z-50 w-64 sm:w-72 max-w-[calc(100vw-2rem)] rounded-2xl bg-white dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 shadow-xl overflow-hidden text-xs"
            style="display: none;"
        >
            <!-- Search Input -->
            <div class="p-2 border-b border-slate-100 dark:border-neutral-800 bg-slate-50/70 dark:bg-neutral-800/50">
                <div class="relative flex items-center">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input
                        x-ref="searchInput"
                        type="text"
                        x-model="search"
                        placeholder="{{ $searchPlaceholder }}"
                        class="w-full pl-8 pr-7 py-1.5 rounded-xl border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-xs font-medium text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-hidden focus:ring-2 focus:ring-blue-500"
                    >
                    <button
                        type="button"
                        x-show="search.length > 0"
                        @click="search = ''; $refs.searchInput?.focus()"
                        class="absolute right-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer text-sm leading-none"
                        title="{{ $clearSearchTitle }}"
                    >
                        &times;
                    </button>
                </div>

                <!-- Quick Actions -->
                <div class="flex items-center justify-between mt-1.5 px-0.5 text-[11px]">
                    <button
                        type="button"
                        @click="selectAllVisible()"
                        class="font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 cursor-pointer"
                    >
                        {{ $selectAllLabel }}
                    </button>
                    <button
                        type="button"
                        @click="clearAll()"
                        x-show="Array.isArray(selected) && selected.length > 0"
                        class="font-semibold text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 cursor-pointer"
                    >
                        {{ $clearLabel }} (<span x-text="selected.length"></span>)
                    </button>
                </div>
            </div>

            <!-- Options List -->
            <div x-ref="optionsList" class="max-h-60 overflow-y-auto p-1.5 space-y-0.5">
                @forelse ($normalizedOptions as $opt)
                    @php
                        $valJson = json_encode($opt['value']);
                        $labelLowerJson = json_encode(mb_strtolower($opt['label']));
                        $isNumeric = is_int($opt['value']) || is_float($opt['value']);
                    @endphp
                    <button
                        type="button"
                        data-option-value="{{ $opt['value'] }}"
                        data-option-numeric="{{ $isNumeric ? '1' : '0' }}"
                        x-show="isOptionAllowed({{ $valJson }}) && (!search.trim() || {{ $labelLowerJson }}.includes(search.trim().toLowerCase()))"
                        @click="toggle({{ $valJson }})"
                        :class="isSelected({{ $valJson }}) ? 'bg-blue-50 text-blue-900 dark:bg-blue-950/50 dark:text-blue-100' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-neutral-800'"
                        class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-left transition cursor-pointer min-h-[36px]"
                    >
                        <span
                            class="flex h-4 w-4 shrink-0 items-center justify-center rounded border transition"
                            :class="isSelected({{ $valJson }}) ? 'bg-blue-600 border-blue-600 text-white' : 'border-slate-300 dark:border-neutral-600 bg-white dark:bg-neutral-800'"
                        >
                            <svg x-show="isSelected({{ $valJson }})" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <span class="truncate font-medium">{{ $opt['label'] }}</span>
                    </button>
                @empty
                    <div class="py-4 text-center text-slate-400 dark:text-neutral-500 font-medium">
                        {{ $emptyLabel }}
                    </div>
                @endforelse
                @if (! empty($normalizedOptions))
                    <div x-show="!hasVisibleOption" x-cloak class="py-4 text-center text-slate-400 dark:text-neutral-500 font-medium">
                        {{ $emptyLabel }}
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
