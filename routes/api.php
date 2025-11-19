<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\NfcController;
use App\Http\Controllers\Api\JeepController;
use App\Http\Controllers\Api\FcmController;
use App\Http\Controllers\Api\RouteController;
use App\Http\Controllers\Api\GoogleMapsController;
use App\Http\Controllers\Api\TripController;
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
    Route::post('/user-register-token', [UserController::class, 'registerExpoPushToken']);
    Route::apiResource('user', UserController::class);
    Route::apiResource('announcements', AnnouncementController::class);
    Route::get('activities',[ ActivityController::class, 'index']);
    Route::apiResource('nfc', NfcController::class)->only(['store']);
    
    // FCM Routes
    Route::post('/fcm/register-token', [FcmController::class, 'registerToken']);
    Route::post('/fcm/test-notification', [FcmController::class, 'sendTestNotification']);
    Route::post('/fcm/send-notification', [FcmController::class, 'sendNotification']);
    Route::post('/fcm/broadcast-announcement', [FcmController::class, 'broadcastAnnouncement']);
});

Route::middleware('auth.jeep')->group(function () {
    Route::get('/jeep', function (Request $request) {
        return $request->user();
    });
    Route::post('activities', [ActivityController::class, 'store']);
});

Route::apiResource('jeeps', JeepController::class)->only(['index','store','update']);
Route::put('jeeps/{jeepNumber}', [JeepController::class, 'update']);
Route::post('jeeps/status', [JeepController::class, 'updateStatus']);
Route::post('jeeps/route', [JeepController::class, 'storeRoute']);
Route::get('jeep-data/latest/{jeep_number}', [JeepController::class, 'latestData']);

// Trip management endpoints
Route::apiResource('trips', TripController::class)->only(['index', 'show']);

// Route tracking endpoints
Route::prefix('routes')->group(function () {
    Route::post('/start', [RouteController::class, 'startRoute']);
    Route::post('/waypoint', [RouteController::class, 'addWaypoint']);
    Route::post('/complete', [RouteController::class, 'completeRoute']);
    Route::post('/cancel', [RouteController::class, 'cancelRoute']);
    Route::post('/jeep-route', [RouteController::class, 'jeepRoute']);
    Route::post('/add-stop', [RouteController::class, 'addStop']);
    Route::get('/{routeId}', [RouteController::class, 'getRoute']);
    Route::get('/jeep/{jeepNumber}', [RouteController::class, 'getJeepRoutes']);
    Route::get('/jeep/{jeepNumber}/active', [RouteController::class, 'getActiveRoute']);
    Route::get('/jeep/{jeepNumber}/statistics', [RouteController::class, 'getRouteStatistics']);
});

// Google Maps directions endpoints
Route::prefix('google-maps')->group(function () {
    Route::get('/directions/user-route', [GoogleMapsController::class, 'getDirectionsForUserRoute']);
    Route::post('/directions', [GoogleMapsController::class, 'getDirections']);
    Route::get('/directions', [GoogleMapsController::class, 'getAllDirections']);
    Route::get('/directions/{id}', [GoogleMapsController::class, 'getDirection']);
    Route::get('/directions/{id}/coordinates', [GoogleMapsController::class, 'getRouteCoordinates']);
    Route::get('/directions/{id}/steps', [GoogleMapsController::class, 'getStepByStepDirections']);
    Route::delete('/directions/{id}', [GoogleMapsController::class, 'deleteDirection']);
});
