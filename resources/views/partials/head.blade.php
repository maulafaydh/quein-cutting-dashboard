<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/images/logo.png" type="image/png">
<link rel="apple-touch-icon" href="/images/logo.png">

@fonts

<script>
    (function () {
        function getSavedTheme() {
            return localStorage.getItem('app_theme_v2') || 'light';
        }

        window.applyAppTheme = function (theme) {
            theme = theme || getSavedTheme();

            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }

            try {
                localStorage.setItem('app_theme_v2', theme);
                localStorage.setItem('app_theme', theme);
                localStorage.setItem('flux.appearance', theme);

                if (window.Flux) {
                    if ('appearance' in window.Flux) {
                        window.Flux.appearance = theme;
                    }
                    if (typeof window.Flux.applyAppearance === 'function') {
                        window.Flux.applyAppearance(theme);
                    }
                }
            } catch (e) {}

            window.dispatchEvent(new CustomEvent('theme-changed', { detail: theme }));
        };

        window.toggleAppTheme = function (theme) {
            window.applyAppTheme(theme);
        };

        // 1. Eksekusi instan saat script dimuat (mencegah kedip / flash)
        const initialTheme = getSavedTheme();
        if (initialTheme === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        // 2. Eksekusi setiap kali Livewire menyelesaikan navigasi SPA (wire:navigate)
        document.addEventListener('livewire:navigated', function () {
            window.applyAppTheme();
        });

        // 3. Eksekusi saat DOM selesai dimuat & saat alpine siap
        document.addEventListener('DOMContentLoaded', function () {
            window.applyAppTheme();
        });
        document.addEventListener('alpine:init', function () {
            window.applyAppTheme();
        });
    })();
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
