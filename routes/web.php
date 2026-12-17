<?php

use Illuminate\Support\Facades\Route;
use PratikDabhi\Firewall\Http\Controllers\DashboardController;
use PratikDabhi\Firewall\Http\Middleware\AuthorizeDashboard;

// Authorization is appended here so a published config file cannot drop it by accident.
$middlewares = [
    ...(array) config('firewall.dashboard.middleware', ['web']),
    AuthorizeDashboard::class,
];

Route::middleware($middlewares)->prefix('firewall')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('firewall.dashboard');
    Route::get('/logs', [DashboardController::class, 'logs'])->name('firewall.logs');

    Route::post('/rules', [DashboardController::class, 'storeRule'])->name('firewall.rules.store');
    Route::post('/rules/import', [DashboardController::class, 'importRules'])->name('firewall.rules.import');
    Route::get('/rules/{id}/edit', [DashboardController::class, 'editRule'])->name('firewall.rules.edit');
    Route::put('/rules/{id}', [DashboardController::class, 'updateRule'])->name('firewall.rules.update');
    Route::patch('/rules/{id}/toggle', [DashboardController::class, 'toggleRule'])->name('firewall.rules.toggle');
    Route::delete('/rules/{id}', [DashboardController::class, 'destroyRule'])->name('firewall.rules.destroy');
});
