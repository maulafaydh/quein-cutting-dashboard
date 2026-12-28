<?php

use App\Livewire\Dashboard\DashboardV2;
use Illuminate\Support\Facades\Route;

// Standalone Dashboard Inspection Cutting V2 Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard.v2'))->name('home');
    Route::get('/home', fn () => redirect()->route('dashboard.v2'));

    Route::middleware(['can:cutting-access'])->group(function () {
        Route::get('/dashboard-v2', DashboardV2::class)->name('dashboard.v2');
    });
});
