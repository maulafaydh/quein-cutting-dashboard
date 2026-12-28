<div
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-slate-950/60 backdrop-blur-xs"
    @keydown.escape.window="$wire.closePanelDrilldown()"
>
    <div
        wire:loading.class="opacity-60 pointer-events-none"
        wire:target="closePanelDrilldown"
        class="relative w-full max-w-4xl max-h-[88vh] flex flex-col bg-white dark:bg-neutral-900 rounded-3xl shadow-2xl border border-slate-200 dark:border-neutral-800 overflow-hidden transition-opacity duration-150"
        @click.outside="$wire.closePanelDrilldown()"
    >
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200/80 dark:border-neutral-800 bg-slate-50/70 dark:bg-neutral-900/80">
            <div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">{{ str_ireplace('Cutting Accuration', 'Cutting Accuracy', $drilldownTitle) }}</h3>
                <p class="text-xs font-medium text-slate-600 dark:text-slate-300 mt-0.5">
                    {{ $panelDrilldown['total_defects'] }} defective panels across {{ $panelDrilldown['total_reports'] }} reports.
                </p>
            </div>
            <button
                type="button"
                wire:click="closePanelDrilldown"
                wire:loading.attr="disabled"
                wire:target="closePanelDrilldown"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-neutral-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-white transition cursor-pointer shrink-0"
            >
                <span wire:loading.remove wire:target="closePanelDrilldown">&times; Close</span>
                <span wire:loading.flex wire:target="closePanelDrilldown" style="display: none;" class="items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Closing...</span>
                </span>
            </button>
        </div>
        <div class="p-5 overflow-y-auto flex-1">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-neutral-800 text-slate-600 dark:text-slate-300 font-bold">
                        <th class="py-2 px-2">Report No.</th>
                        <th class="py-2 px-2">Buyer / Style</th>
                        <th class="py-2 px-2">PO / Item</th>
                        <th class="py-2 px-2 text-right">Defects</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                    @forelse ($panelDrilldown['items'] ?? [] as $item)
                        <tr>
                            <td class="py-2.5 px-2 font-bold text-blue-600 dark:text-blue-400">{{ $item['report_no'] }}</td>
                            <td class="py-2.5 px-2">{{ $item['buyer'] }} &bull; <strong>{{ $item['style'] }}</strong></td>
                            <td class="py-2.5 px-2">{{ $item['pno'] }} / {{ $item['item'] }}</td>
                            <td class="py-2.5 px-2 text-right font-black text-red-600">{{ $item['defect_count'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-600 dark:text-slate-300">No data available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
