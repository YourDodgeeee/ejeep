<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\Auth\JeepController as JeepAuthController;

Route::prefix('auth')->group(function() {
    Route::post('/login', [LoginController::class, 'login']);
    Route::post('/register', [RegisterController::class, 'register']);
    Route::post('/jeep/login', [JeepAuthController::class, 'login']);
});

Route::middleware('auth.token')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/user-upload-photo', [UserController::class, 'uploadPhoto']);
    Route::post('/user-change-password', [UserController::class, 'changePassword']);
    Route::apiResource('user', UserController::class);
    Route::apiResource('announcements', AnnouncementController::class);
    Route::get('activities',[ ActivityController::class, 'index']);
});

Route::middleware('auth.jeep')->group(function () {
    Route::get('/jeep', function (Request $request) {
        return $request->user();
    });
    Route::post('activities', [ActivityController::class, 'store']);
});
