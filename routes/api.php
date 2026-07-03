<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BrandApiController;
use App\Http\Controllers\Api\CategoryApiController;
use App\Http\Controllers\Api\ContractApiController;
use App\Http\Controllers\Api\LabPayCallbackController;
use App\Http\Controllers\Api\NotificationApiController;
use App\Http\Controllers\Api\PaymentApiController;
use App\Http\Controllers\Api\ReservationApiController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\Api\VehicleApiController;
use Illuminate\Support\Facades\Route;

Route::post('/labpay/webhook', LabPayCallbackController::class)
    ->middleware(['labpay.webhook', 'throttle:30,1'])
    ->name('labpay.webhook');

Route::prefix('v1')->name('api.')->group(function () {
    Route::post('/login', [AuthApiController::class, 'login'])
        ->middleware('throttle:10,1');
    Route::post('/verify-otp', [AuthApiController::class, 'verifyOtp'])
        ->middleware('throttle:10,1');
    Route::post('/resend-otp', [AuthApiController::class, 'resendOtp'])
        ->middleware('throttle:5,1');
    Route::post('/register', [AuthApiController::class, 'register'])
        ->middleware('throttle:10,1');
    Route::post('/labpay/callback', LabPayCallbackController::class)
        ->middleware(['labpay.webhook', 'throttle:30,1'])
        ->name('labpay.callback');

    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
        Route::post('/logout', [AuthApiController::class, 'logout']);
        Route::get('/me', [AuthApiController::class, 'me']);

        Route::apiResource('users', UserApiController::class);
        Route::apiResource('vehicles', VehicleApiController::class);
        Route::apiResource('reservations', ReservationApiController::class);
        Route::apiResource('payments', PaymentApiController::class);
        Route::apiResource('contracts', ContractApiController::class);

        Route::apiResource('brands', BrandApiController::class);
        Route::apiResource('categories', CategoryApiController::class);

        Route::get('notifications', [NotificationApiController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationApiController::class, 'unreadCount']);
        Route::post('notifications/{id}/read', [NotificationApiController::class, 'markAsRead']);
    });
});
