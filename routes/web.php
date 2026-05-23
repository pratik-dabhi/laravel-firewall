<?php

use Illuminate\Support\Facades\Route;
use PratikDabhi\Firewall\Http\Controllers\DashboardController;

$middlewares = config('firewall.dashboard.middleware', ['web']);

Route::middleware($middlewares)->prefix('firewall')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('firewall.dashboard');
    Route::get('/logs', [DashboardController::class, 'logs'])->name('firewall.logs');
    
    Route::post('/rules', [DashboardController::class, 'storeRule'])->name('firewall.rules.store');
    Route::delete('/rules/{id}', [DashboardController::class, 'destroyRule'])->name('firewall.rules.destroy');
});
