<?php

use App\Http\Controllers\Client\StudentController;
use App\Http\Controllers\Client\AnnouncementController;
use App\Http\Controllers\Client\JeepController;
use App\Http\Controllers\Web\MapController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->to('login');
});

Auth::routes();

Route::get('/dashboard', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::prefix('client')->middleware(['auth:web'])->group(function() {
    Route::resource('students', StudentController::class);
    Route::resource('announcements', AnnouncementController::class);
    Route::resource('jeeps', JeepController::class);
});

// Map routes (no authentication required for demo)
Route::get('/map', [MapController::class, 'showMap'])->name('map');
Route::get('/map/{directionId}', [MapController::class, 'showMap'])->name('map.direction');
Route::get('/api/map/directions/{directionId}', [MapController::class, 'getDirectionsData'])->name('map.directions.data');