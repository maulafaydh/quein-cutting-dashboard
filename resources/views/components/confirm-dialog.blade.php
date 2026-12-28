<div
    x-data="{
        open: false,
        title: 'Konfirmasi',
        message: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
        confirmText: 'Ya, lanjutkan',
        cancelText: 'Batal',
        isDanger: false,
        icon: '&#9888;',
        callback: null,
        livewireEvent: null,
        livewireParams: null,

        show(data) {
            let d = data || {};
            // Handle Livewire 3 event parameter wrapping
            if (Array.isArray(d)) d = d[0] || {};
            else if (typeof d === 'object' && d.detail !== undefined) d = d.detail;
            else if (typeof d === 'object' && d[0] !== undefined) d = d[0];

            this.title = d.title || 'Konfirmasi';
            this.message = d.message || '';
            this.isDanger = !!d.isDanger;
            this.confirmText = d.confirmText || (this.isDanger ? 'Ya, Hapus' : 'Lanjutkan');
            this.cancelText = d.cancelText || 'Batal';
            this.icon = d.icon || (this.isDanger ? '&#128465;' : '&#9888;');
            this.callback = d.onConfirm || null;
            this.livewireEvent = d.livewireEvent || null;
            this.livewireParams = d.livewireParams !== undefined ? d.livewireParams : null;
            this.open = true;
        },

        confirm() {
            this.open = false;
            if (typeof this.callback === 'function') {
                this.callback();
            } else if (this.livewireEvent) {
                if (window.Livewire) {
                    if (this.livewireParams !== null && this.livewireParams !== undefined) {
                        window.Livewire.dispatch(this.livewireEvent, this.livewireParams);
                    } else {
                        window.Livewire.dispatch(this.livewireEvent);
                    }
                }
            }
        },

        cancel() {
            this.open = false;
        }
    }"
    x-on:show-confirm.window="show($event.detail)"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
    style="display: none;"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-slate-100 dark:bg-slate-800 dark:border-slate-700"
        x-on:click.outside="cancel()"
    >
        <div class="flex items-start gap-4">
            <span
                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl text-2xl font-bold shadow-xs transition"
                :class="isDanger
                    ? 'bg-red-100 text-red-600 border border-red-200 dark:bg-red-950/60 dark:text-red-400 dark:border-red-900/50'
                    : 'bg-blue-100 text-blue-600 border border-blue-200 dark:bg-blue-950/60 dark:text-blue-400 dark:border-blue-900/50'"
                x-html="icon"
            ></span>
            <div class="min-w-0 flex-1 pt-1">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white leading-snug" x-text="title"></h3>
                <div class="mt-2 text-sm text-slate-600 dark:text-slate-300 leading-relaxed" x-html="message"></div>
            </div>
        </div>

        <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-700/60 flex items-center justify-end gap-3">
            <button
                type="button"
                x-on:click="cancel()"
                class="min-h-[44px] rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-5 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-600 transition shadow-xs"
                x-text="cancelText"
            ></button>
            <button
                type="button"
                x-on:click="confirm()"
                class="min-h-[44px] rounded-xl px-6 text-sm font-semibold text-white shadow-md hover:shadow-lg transition"
                :class="isDanger
                    ? 'bg-red-600 hover:bg-red-700 focus:ring-4 focus:ring-red-200 dark:focus:ring-red-900/40'
                    : 'bg-blue-600 hover:bg-blue-700 focus:ring-4 focus:ring-blue-200 dark:focus:ring-blue-900/40'"
                x-text="confirmText"
            ></button>
        </div>
    </div>
</div>

