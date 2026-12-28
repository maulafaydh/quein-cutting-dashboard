<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-100 text-slate-800 antialiased font-sans dark:bg-[#131314] dark:text-[#e3e3e3] transition-colors duration-200">
        <!-- Toast Notification Container -->
        <x-toast />

        <!-- Confirm Dialog Modal -->
        <x-confirm-dialog />

        <!-- Standalone Dashboard Full-Height Root (Sidebar goes full-height to the top) -->
        {{ $slot }}

        <!-- Hidden Logout Form for Dashboard -->
        <form id="dashboardLogoutForm" action="{{ route('logout') }}" method="POST" class="hidden">
            @csrf
        </form>

        @fluxScripts
    </body>
</html>
