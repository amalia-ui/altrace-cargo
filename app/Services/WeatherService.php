<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.openmeteo.url', 'https://api.open-meteo.com/v1/forecast');
    }

    public function getWeather(float $latitude, float $longitude): array
    {
        return $this->getWeatherAtCoordinates($latitude, $longitude);
    }

    /**
     * Fetch current weather at given coordinates using Open-Meteo.
     * Complies with requirements: timeout handling, error response, graceful fallback.
     */
    public function getWeatherAtCoordinates(float $latitude, float $longitude): array
    {
        try {
            $response = Http::timeout(4)
                ->get($this->baseUrl, [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current_weather' => 'true',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $current = $data['current_weather'] ?? null;

                if ($current) {
                    $weatherCode = $current['weathercode'] ?? 0;
                    $condition = $this->interpretWeatherCode($weatherCode);

                    return [
                        'success' => true,
                        'temperature' => (float) ($current['temperature'] ?? 24.0),
                        'wind_speed' => (float) ($current['windspeed'] ?? 10.0),
                        'wind_direction' => (int) ($current['winddirection'] ?? 0),
                        'weather_code' => $weatherCode,
                        'condition' => $condition,
                        'source' => 'Open-Meteo API',
                    ];
                }
            }

            Log::warning("Open-Meteo responded with status {$response->status()} for [{$latitude}, {$longitude}]");
        } catch (Exception $e) {
            Log::info("Open-Meteo weather fetch skipped/fallback: " . $e->getMessage());
        }

        // Deterministic fallback based on coordinates
        $fallbackTemp = round(22.0 + (abs($latitude) < 20 ? 6.0 : -4.0) + (sin($longitude) * 2.5), 1);
        return [
            'success' => false,
            'temperature' => $fallbackTemp,
            'wind_speed' => 14.5,
            'wind_direction' => 90,
            'weather_code' => 1,
            'condition' => 'Clear / Moderate Wind (Fallback)',
            'source' => 'Deterministic Fallback Engine',
        ];
    }

    protected function interpretWeatherCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear Sky',
            in_array($code, [1, 2, 3]) => 'Partly Cloudy',
            in_array($code, [45, 48]) => 'Foggy / Low Visibility',
            in_array($code, [51, 53, 55, 61, 63, 65]) => 'Rain / Maritime Swell',
            in_array($code, [71, 73, 75, 77]) => 'Snow / Icing Conditions',
            in_array($code, [80, 81, 82]) => 'Heavy Rain Showers',
            in_array($code, [95, 96, 99]) => 'Thunderstorm / Gale Warning',
            default => 'Moderate Maritime Conditions',
        };
    }
}
