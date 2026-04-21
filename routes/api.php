<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CompanyAuthController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\Auth\WorkOSController as AuthController;
use App\Http\Controllers\Staff\StaffDashboardController;
use App\Http\Controllers\VisiteurController;
use App\Http\Controllers\Api\ClientController;

Route::get('/test', function () {
    return response()->json([
        'message' => 'API works'
    ]);
});

Route::post('/reservations', [ClientController::class, 'reservations']);

Route::get('/accueil', [VisiteurController::class, 'accueil']);

//Client routes
Route::post('/registerClient', [ClientController::class, 'registerClient']);


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/company/dashboard', [CompanyAuthController::class, 'dashboard']);

    //staff

    Route::get('/staff', [CompanyAuthController::class, 'indexstaff']);
    Route::post('/staff', [CompanyAuthController::class, 'storestaff']);
    Route::put('/staff/{id}', [CompanyAuthController::class, 'updatestaff']);
    Route::delete('/staff/{id}', [CompanyAuthController::class, 'destroystaff']);

    // Stations
    Route::get('/stations', [CompanyAuthController::class, 'index']);
    Route::post('/stations', [CompanyAuthController::class, 'store']);
    Route::delete('/stations/{id}', [CompanyAuthController::class, 'destroy']);



    // Trips
    Route::get('/trips', [CompanyAuthController::class, 'gettrip']);
    Route::post('/trips', [CompanyAuthController::class, 'storetrip']);
    Route::delete('/trips/{id}', [CompanyAuthController::class, 'destroytrip']);

    // Vehicles
    Route::apiResource('vehicles', VehicleController::class);
    Route::get('vehicles-stats', [VehicleController::class, 'stats'])->name('vehicles.stats');

    // Staff Dashboard
     Route::get('/staff/dashboard', [StaffDashboardController::class, 'index']);
});



Route::post('/register-company', [CompanyAuthController::class, 'registerCompany']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
