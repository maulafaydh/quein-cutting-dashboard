<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-100 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-100 font-sans transition-colors duration-200">
        <div class="flex min-h-svh flex-col items-center justify-center p-4 sm:p-6 md:p-10">
            <div class="w-full max-w-md">
                {{ $slot }}
            </div>

            <footer class="mt-8 text-center text-xs text-slate-400 dark:text-slate-500">
                <p>Copyright &copy; 2026 <b>PT Pan Brothers Tbk &amp; Group</b>. All rights reserved.</p>
            </footer>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
