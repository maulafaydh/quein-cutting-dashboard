<x-layouts::auth :title="__('Masuk')">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xl dark:border-slate-800 dark:bg-slate-900 transition-colors">
        
        <div class="text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white p-2 shadow-sm border border-slate-200 dark:border-slate-800 dark:bg-slate-800">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-12 w-12 object-contain">
            </span>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Access Quien</h1>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mt-1">PT PAN Brother TBK</p>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">Masuk untuk melanjutkan</p>
        </div>

        <!-- Session Status / Alert -->
        <x-auth-session-status class="text-center mt-3" :status="session('status')" />

        @if ($errors->any())
            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-400">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="loginForm" method="POST" action="{{ route('login.store') }}" class="mt-5 flex flex-col gap-4">
            @csrf

            <!-- NIK -->
            <flux:input
                id="nikInput"
                name="nik"
                label="NIK"
                :value="old('nik')"
                type="text"
                required
                autofocus
                autocomplete="username"
                placeholder="mis. 061901247"
            />

            <!-- Password -->
            <flux:input
                id="passwordInput"
                name="password"
                label="Password"
                type="password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                viewable
            />

            <!-- Remember Me -->
            <flux:checkbox name="remember" label="Ingat saya" :checked="old('remember')" />

            <div class="flex items-center justify-end pt-2">
                <flux:button variant="primary" type="submit" class="w-full h-12 text-base font-semibold bg-blue-600 hover:bg-blue-700 text-white shadow-sm" data-test="login-button">
                    Masuk
                </flux:button>
            </div>
        </form>

        @if (app()->environment('local'))
            <div class="mt-6 border-t border-slate-200 dark:border-slate-800 pt-5">
                <p class="text-center text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Masuk cepat (demo)</p>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        onclick="demoLogin('061800123', 'password')"
                        class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700 transition"
                    >
                        Supervisor QC (P1)
                    </button>
                    <button
                        type="button"
                        onclick="demoLogin('060000001', 'password')"
                        class="h-11 rounded-xl border border-blue-200 bg-blue-50/70 px-2 text-xs font-semibold text-blue-800 hover:bg-blue-100 hover:border-blue-300 dark:border-blue-800/70 dark:bg-blue-950/40 dark:text-blue-300 dark:hover:bg-blue-900/50 transition"
                    >
                        Admin (Semua Factory)
                    </button>
                </div>
            </div>

            <script>
                function demoLogin(nik, password) {
                    const nikEl = document.getElementById('nikInput');
                    const pwEl = document.getElementById('passwordInput');
                    const form = document.getElementById('loginForm');
                    if (nikEl && pwEl && form) {
                        nikEl.value = nik;
                        pwEl.value = password;
                        form.submit();
                    }
                }
            </script>
        @endif
    </div>
</x-layouts::auth>
