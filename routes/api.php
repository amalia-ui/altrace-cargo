<?php

use App\Http\Controllers\Api\ApiAuthController;
use App\Http\Controllers\Api\ApiCarrierController;
use App\Http\Controllers\Api\ApiExceptionController;
use App\Http\Controllers\Api\ApiLocationController;
use App\Http\Controllers\Api\ApiShipmentController;
use App\Http\Controllers\Api\ExternalApiController;
use Illuminate\Support\Facades\Route;

// Public Endpoints
Route::post('/register', [ApiAuthController::class, 'register']);
Route::post('/login', [ApiAuthController::class, 'login']);

// External Service Endpoints (Weather & Geocoding)
Route::get('/external/weather', [ExternalApiController::class, 'weather']);
Route::get('/external/geocode', [ExternalApiController::class, 'geocode']);

// Live Tracking Telemetry Ingestion (AIS, ADS-B, and IoT GPS Hardware Webhook)
Route::post('/tracking/gps-ping', [ApiShipmentController::class, 'gpsPing']);
Route::post('/tracking/ais-ingest', [ApiShipmentController::class, 'aisIngest']);
Route::post('/tracking/adsb-ingest', [ApiShipmentController::class, 'adsbIngest']);
Route::get('/tracking/adsb-live', [ApiShipmentController::class, 'adsbLive']);

// Authenticated API Endpoints (Laravel Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [ApiAuthController::class, 'logout']);
    Route::get('/user', [ApiAuthController::class, 'user']);

    // Shipments & Tracking Resources
    Route::get('/shipments', [ApiShipmentController::class, 'index']);
    Route::post('/shipments', [ApiShipmentController::class, 'store']);
    Route::get('/shipments/{id}', [ApiShipmentController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{id}', [ApiShipmentController::class, 'update']);
    Route::delete('/shipments/{id}', [ApiShipmentController::class, 'destroy']);
    Route::get('/shipments/{id}/tracking', [ApiShipmentController::class, 'tracking']);
    Route::post('/shipments/{id}/tracking', [ApiShipmentController::class, 'addTracking']);
    Route::post('/shipments/{id}/live-gps', [ApiShipmentController::class, 'liveGps']);

    // Carriers
    Route::get('/carriers', [ApiCarrierController::class, 'index']);
    Route::post('/carriers', [ApiCarrierController::class, 'store']);

    // Locations (Ports, Airports, Land Hubs)
    Route::get('/locations', [ApiLocationController::class, 'index']);
    Route::post('/locations', [ApiLocationController::class, 'store']);

    // Exceptions & Risk Management
    Route::get('/shipments/{id}/exceptions', [ApiExceptionController::class, 'index']);
    Route::post('/shipments/{id}/exceptions', [ApiExceptionController::class, 'store']);
    Route::patch('/exceptions/{id}', [ApiExceptionController::class, 'update']);
});
