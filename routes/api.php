<?php

use App\Presentation\Http\Controllers\Api\V1\HealthController;
use App\Presentation\Http\Controllers\Api\V1\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class);

    Route::post('/notifications/send', [NotificationController::class, 'send'])
        ->middleware('throttle:notifications-send');

    Route::get('/notifications/{id}', [NotificationController::class, 'show'])
        ->whereUuid('id');

    Route::get('/users/{id}/notifications', [NotificationController::class, 'indexForUser']);
});
