<?php

use Illuminate\Support\Facades\Route;
use IndieSystems\ActivityMonitor\Http\Controllers\ActivityMonitorController;

Route::group([
    'prefix' => config('activity-monitor.routes.prefix', 'activity-monitor'),
    'middleware' => config('activity-monitor.routes.middleware', ['web', 'auth']),
    'as' => config('activity-monitor.routes.name_prefix', 'activity-monitor.'),
], function () {
    Route::get('/', [ActivityMonitorController::class, 'index'])->name('index');
    Route::get('/{id}', [ActivityMonitorController::class, 'show'])->name('show');
});
