<div
    x-data="{
        toasts: [],
        add(toast) {
            const id = Date.now() + Math.random();
            const type = toast.type || 'success';
            const m = toast.message || toast;
            const newToast = { id, message: m, type };
            this.toasts.push(newToast);

            setTimeout(() => {
                this.remove(id);
            }, 3500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:toast.window="add($event.detail)"
    class="pointer-events-none fixed inset-x-0 top-20 z-[80] flex flex-col items-center gap-2 px-4"
>
    <template x-for="t in toasts" :key="t.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl border p-3.5 shadow-xl backdrop-blur-sm"
            :class="{
                'border-emerald-200 bg-emerald-50 text-emerald-900': t.type === 'success' || t.type === 'ok',
                'border-amber-200 bg-amber-50 text-amber-900': t.type === 'warning' || t.type === 'warn',
                'border-red-200 bg-red-50 text-red-900': t.type === 'error' || t.type === 'danger',
                'border-blue-200 bg-blue-50 text-blue-900': t.type === 'info'
            }"
        >
            <!-- Icon -->
            <span
                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white shadow-sm"
                :class="{
                    'bg-emerald-600': t.type === 'success' || t.type === 'ok',
                    'bg-amber-500': t.type === 'warning' || t.type === 'warn',
                    'bg-red-600': t.type === 'error' || t.type === 'danger',
                    'bg-blue-600': t.type === 'info'
                }"
            >
                <template x-if="t.type === 'success' || t.type === 'ok'"><span>&#10003;</span></template>
                <template x-if="t.type === 'warning' || t.type === 'warn'"><span>!</span></template>
                <template x-if="t.type === 'error' || t.type === 'danger'"><span>&#10005;</span></template>
                <template x-if="t.type === 'info'"><span>i</span></template>
            </span>

            <!-- Content -->
            <div class="flex-1 pt-0.5 text-sm font-medium leading-tight" x-text="t.message"></div>

            <!-- Close button -->
            <button
                type="button"
                x-on:click="remove(t.id)"
                class="px-1 text-lg leading-none opacity-40 hover:opacity-100"
            >
                &times;
            </button>
        </div>
    </template>
</div>

