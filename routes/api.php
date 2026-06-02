<?php

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationReportController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', static fn () => response()->json([
    'status' => 'ok',
]));

Route::post('/notifications', [NotificationController::class, 'store']);
Route::get('/notifications/{notification}/status', [NotificationController::class, 'status']);
Route::get('/users/{user}/notifications', [NotificationController::class, 'history']);

Route::post('/users/{user}/notification-reports', [NotificationReportController::class, 'store']);
Route::get('/notification-reports/{report}', [NotificationReportController::class, 'show']);
Route::get('/notification-reports/{report}/download', [NotificationReportController::class, 'download'])
    ->name('notification-reports.download');
