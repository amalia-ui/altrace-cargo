<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExternalApiController extends Controller
{
    public function __construct(
        protected WeatherService $weatherService,
        protected GeocodingService $geocodingService
    ) {}

    /**
     * Weather endpoint with timeout handling & fallback
     */
    public function weather(Request $request): JsonResponse
    {
        $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lon' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $weather = $this->weatherService->getWeatherAtCoordinates(
            (float) $request->lat,
            (float) $request->lon
        );

        return response()->json([
            'success' => true,
            'query' => [
                'latitude' => (float) $request->lat,
                'longitude' => (float) $request->lon,
            ],
            'weather' => $weather,
            'disclaimer' => 'Weather conditions are provided for maritime and flight situational awareness and do not constitute deterministic delay proof.',
        ], 200);
    }

    /**
     * Geocoding endpoint with timeout handling & fallback
     */
    public function geocode(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $result = $this->geocodingService->searchLocation($request->q);

        return response()->json([
            'success' => true,
            'query' => $request->q,
            'result' => $result,
        ], 200);
    }
}
