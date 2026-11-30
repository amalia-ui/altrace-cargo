<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodingService
{
    protected string $baseUrl;

    /**
     * Common international reference countries, cities & maritime hubs
     * Guaranteed instant response for global supply chain searches.
     * Supports both Indonesian and International names.
     */
    protected array $knownLocations = [
        // Indonesia & Cities/Ports
        'indonesia' => ['lat' => -0.789275, 'lon' => 113.921327, 'name' => 'Indonesia (Pusat Maritim Asia Tenggara)', 'type' => 'NEGARA', 'zoom' => 5],
        'id' => ['lat' => -0.789275, 'lon' => 113.921327, 'name' => 'Indonesia (ID)', 'type' => 'NEGARA', 'zoom' => 5],
        'jakarta' => ['lat' => -6.208763, 'lon' => 106.845599, 'name' => 'DKI Jakarta, Indonesia', 'type' => 'KOTA', 'zoom' => 11],
        'surabaya' => ['lat' => -7.257472, 'lon' => 112.752090, 'name' => 'Surabaya, Jawa Timur, Indonesia', 'type' => 'KOTA', 'zoom' => 11],
        'medan' => ['lat' => 3.595196, 'lon' => 98.672223, 'name' => 'Medan, Sumatera Utara, Indonesia', 'type' => 'KOTA', 'zoom' => 11],
        'makassar' => ['lat' => -5.147665, 'lon' => 119.432732, 'name' => 'Makassar, Sulawesi Selatan, Indonesia', 'type' => 'KOTA', 'zoom' => 11],
        'batam' => ['lat' => 1.045626, 'lon' => 104.030457, 'name' => 'Batam, Kepulauan Riau, Indonesia', 'type' => 'KOTA', 'zoom' => 11],
        'tanjung priok' => ['lat' => -6.101740, 'lon' => 106.883720, 'name' => 'Pelabuhan Tanjung Priok, Jakarta', 'type' => 'PELABUHAN', 'zoom' => 13],
        'port of tanjung priok' => ['lat' => -6.101740, 'lon' => 106.883720, 'name' => 'Port of Tanjung Priok, Jakarta', 'type' => 'PELABUHAN', 'zoom' => 13],
        'tanjung perak' => ['lat' => -7.199722, 'lon' => 112.730556, 'name' => 'Pelabuhan Tanjung Perak, Surabaya', 'type' => 'PELABUHAN', 'zoom' => 13],

        // Asia & Middle East
        'singapore' => ['lat' => 1.352083, 'lon' => 103.819836, 'name' => 'Singapura (Pintu Gerbang Maritim Asia)', 'type' => 'NEGARA', 'zoom' => 11],
        'singapura' => ['lat' => 1.352083, 'lon' => 103.819836, 'name' => 'Singapura (Pintu Gerbang Maritim Asia)', 'type' => 'NEGARA', 'zoom' => 11],
        'sg' => ['lat' => 1.352083, 'lon' => 103.819836, 'name' => 'Singapore (SG)', 'type' => 'NEGARA', 'zoom' => 11],
        'port of singapore' => ['lat' => 1.2644, 'lon' => 103.8220, 'name' => 'Port of Singapore (PSA Gateway)', 'type' => 'PELABUHAN', 'zoom' => 13],
        'malaysia' => ['lat' => 4.210484, 'lon' => 101.975766, 'name' => 'Malaysia (Asia Tenggara)', 'type' => 'NEGARA', 'zoom' => 6],
        'my' => ['lat' => 4.210484, 'lon' => 101.975766, 'name' => 'Malaysia (MY)', 'type' => 'NEGARA', 'zoom' => 6],
        'port klang' => ['lat' => 2.9999, 'lon' => 101.3928, 'name' => 'Port Klang, Selangor, Malaysia', 'type' => 'PELABUHAN', 'zoom' => 12],
        'japan' => ['lat' => 36.204824, 'lon' => 138.252924, 'name' => 'Jepang (Asia Timur)', 'type' => 'NEGARA', 'zoom' => 5],
        'jepang' => ['lat' => 36.204824, 'lon' => 138.252924, 'name' => 'Jepang (Asia Timur)', 'type' => 'NEGARA', 'zoom' => 5],
        'jp' => ['lat' => 36.204824, 'lon' => 138.252924, 'name' => 'Jepang (JP)', 'type' => 'NEGARA', 'zoom' => 5],
        'tokyo' => ['lat' => 35.6762, 'lon' => 139.6503, 'name' => 'Tokyo, Jepang', 'type' => 'KOTA', 'zoom' => 11],
        'china' => ['lat' => 35.861660, 'lon' => 104.195397, 'name' => 'Tiongkok / China (Asia Timur)', 'type' => 'NEGARA', 'zoom' => 4],
        'tiongkok' => ['lat' => 35.861660, 'lon' => 104.195397, 'name' => 'Tiongkok / China (Asia Timur)', 'type' => 'NEGARA', 'zoom' => 4],
        'cina' => ['lat' => 35.861660, 'lon' => 104.195397, 'name' => 'Tiongkok / China (Asia Timur)', 'type' => 'NEGARA', 'zoom' => 4],
        'cn' => ['lat' => 35.861660, 'lon' => 104.195397, 'name' => 'China (CN)', 'type' => 'NEGARA', 'zoom' => 4],
        'shanghai' => ['lat' => 31.2304, 'lon' => 121.4737, 'name' => 'Shanghai, Tiongkok (Pelabuhan Terbesar Dunia)', 'type' => 'KOTA', 'zoom' => 11],
        'hong kong' => ['lat' => 22.3193, 'lon' => 114.1694, 'name' => 'Hong Kong (Hub Logistik Global)', 'type' => 'KOTA', 'zoom' => 11],
        'iran' => ['lat' => 32.427908, 'lon' => 53.688046, 'name' => 'Republik Islam Iran (Timur Tengah)', 'type' => 'NEGARA', 'zoom' => 5],
        'ir' => ['lat' => 32.427908, 'lon' => 53.688046, 'name' => 'Iran (IR)', 'type' => 'NEGARA', 'zoom' => 5],
        'united arab emirates' => ['lat' => 23.424076, 'lon' => 53.847818, 'name' => 'Uni Emirat Arab (Timur Tengah)', 'type' => 'NEGARA', 'zoom' => 7],
        'uni emirat arab' => ['lat' => 23.424076, 'lon' => 53.847818, 'name' => 'Uni Emirat Arab (Timur Tengah)', 'type' => 'NEGARA', 'zoom' => 7],
        'uae' => ['lat' => 23.424076, 'lon' => 53.847818, 'name' => 'Uni Emirat Arab (UEA)', 'type' => 'NEGARA', 'zoom' => 7],
        'dubai' => ['lat' => 25.2048, 'lon' => 55.2708, 'name' => 'Dubai, Uni Emirat Arab (Jebel Ali Port)', 'type' => 'KOTA', 'zoom' => 11],

        // Europe
        'netherlands' => ['lat' => 52.132633, 'lon' => 5.291266, 'name' => 'Belanda / Netherlands (Eropa Barat)', 'type' => 'NEGARA', 'zoom' => 7],
        'belanda' => ['lat' => 52.132633, 'lon' => 5.291266, 'name' => 'Belanda / Netherlands (Eropa Barat)', 'type' => 'NEGARA', 'zoom' => 7],
        'nl' => ['lat' => 52.132633, 'lon' => 5.291266, 'name' => 'Belanda (NL)', 'type' => 'NEGARA', 'zoom' => 7],
        'rotterdam' => ['lat' => 51.924420, 'lon' => 4.477733, 'name' => 'Rotterdam, Belanda (Pelabuhan Terbesar Eropa)', 'type' => 'KOTA', 'zoom' => 11],
        'port of rotterdam' => ['lat' => 51.95, 'lon' => 4.13, 'name' => 'Port of Rotterdam, Belanda', 'type' => 'PELABUHAN', 'zoom' => 12],
        'germany' => ['lat' => 51.165691, 'lon' => 10.451526, 'name' => 'Jerman / Germany (Eropa Tengah)', 'type' => 'NEGARA', 'zoom' => 6],
        'jerman' => ['lat' => 51.165691, 'lon' => 10.451526, 'name' => 'Jerman / Germany (Eropa Tengah)', 'type' => 'NEGARA', 'zoom' => 6],
        'de' => ['lat' => 51.165691, 'lon' => 10.451526, 'name' => 'Jerman (DE)', 'type' => 'NEGARA', 'zoom' => 6],
        'united kingdom' => ['lat' => 55.378051, 'lon' => -3.435973, 'name' => 'Britania Raya / United Kingdom (UK)', 'type' => 'NEGARA', 'zoom' => 5],
        'inggris' => ['lat' => 55.378051, 'lon' => -3.435973, 'name' => 'Britania Raya / Inggris (UK)', 'type' => 'NEGARA', 'zoom' => 5],
        'uk' => ['lat' => 55.378051, 'lon' => -3.435973, 'name' => 'United Kingdom (UK)', 'type' => 'NEGARA', 'zoom' => 5],

        // Americas & Australia
        'united states' => ['lat' => 37.090240, 'lon' => -95.712891, 'name' => 'Amerika Serikat / United States (USA)', 'type' => 'NEGARA', 'zoom' => 4],
        'amerika' => ['lat' => 37.090240, 'lon' => -95.712891, 'name' => 'Amerika Serikat / USA', 'type' => 'NEGARA', 'zoom' => 4],
        'amerika serikat' => ['lat' => 37.090240, 'lon' => -95.712891, 'name' => 'Amerika Serikat / USA', 'type' => 'NEGARA', 'zoom' => 4],
        'usa' => ['lat' => 37.090240, 'lon' => -95.712891, 'name' => 'United States of America (USA)', 'type' => 'NEGARA', 'zoom' => 4],
        'us' => ['lat' => 37.090240, 'lon' => -95.712891, 'name' => 'United States (US)', 'type' => 'NEGARA', 'zoom' => 4],
        'australia' => ['lat' => -25.274398, 'lon' => 133.775136, 'name' => 'Australia (Oseania)', 'type' => 'NEGARA', 'zoom' => 4],
        'au' => ['lat' => -25.274398, 'lon' => 133.775136, 'name' => 'Australia (AU)', 'type' => 'NEGARA', 'zoom' => 4],
    ];

    public function __construct()
    {
        $this->baseUrl = config('services.nominatim.url', 'https://nominatim.openstreetmap.org/search');
    }

    /**
     * Search coordinates for a location/country/port name with multi-tier caching and fallback.
     */
    public function searchLocation(string $query): array
    {
        $normalized = strtolower(trim($query));
        if (empty($normalized)) {
            return ['success' => false, 'results' => []];
        }

        return Cache::remember('geo_search_' . md5($normalized . '_' . app()->getLocale()), 86400, function () use ($normalized, $query) {
            $results = [];

            // 0. Check coordinate input (e.g. "-6.2088, 106.8456")
            if (preg_match('/^([+-]?\d+(?:\.\d+)?)\s*,\s*([+-]?\d+(?:\.\d+)?)$/', $normalized, $matches)) {
                $cLat = (float) $matches[1];
                $cLon = (float) $matches[2];
                if ($cLat >= -90 && $cLat <= 90 && $cLon >= -180 && $cLon <= 180) {
                    $results[] = [
                        'title' => "Koordinat Geografis: {$cLat}, {$cLon}",
                        'subtitle' => 'Pencarian Titik GPS Langsung',
                        'latitude' => $cLat,
                        'longitude' => $cLon,
                        'zoom' => 12,
                        'category' => 'KOORDINAT',
                        'source' => 'Sistem Koordinat Langsung',
                    ];
                    return [
                        'success' => true,
                        'results' => $results,
                    ];
                }
            }

            // 1. Check known international hubs/countries dictionary
            if (isset($this->knownLocations[$normalized])) {
                $known = $this->knownLocations[$normalized];
                $results[] = [
                    'title' => $known['name'],
                    'subtitle' => 'Basis Data Entitas Geografis Strategis',
                    'latitude' => $known['lat'],
                    'longitude' => $known['lon'],
                    'zoom' => $known['zoom'],
                    'category' => $known['type'],
                    'source' => 'ALTRACE CARGO GeoRegistry',
                ];
            }

            // 2. Query OpenStreetMap Nominatim with dynamic Accept-Language
            try {
                $locale = app()->getLocale();
                $acceptLang = ($locale === 'en') ? 'en,id;q=0.8' : 'id,en;q=0.8';

                $response = Http::withHeaders([
                    'User-Agent' => 'AltraceCargo-Platform/2.0 (UAS-Logistics-Platform)',
                    'Accept-Language' => $acceptLang,
                ])->timeout(4)->get($this->baseUrl, [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 5,
                    'addressdetails' => 1,
                ]);

                if ($response->successful()) {
                    $items = $response->json();
                    if (!empty($items) && is_array($items)) {
                        foreach ($items as $item) {
                            $category = 'GEO';
                            $zoom = 8;
                            if (isset($item['type']) && in_array($item['type'], ['administrative', 'country'])) {
                                $category = 'COUNTRY';
                                $zoom = 5;
                            } elseif (isset($item['type']) && in_array($item['type'], ['city', 'town'])) {
                                $category = 'CITY';
                                $zoom = 10;
                            }

                            $results[] = [
                                'title' => $item['display_name'] ?? $query,
                                'subtitle' => $item['type'] ?? 'Geographical Feature',
                                'latitude' => (float) $item['lat'],
                                'longitude' => (float) $item['lon'],
                                'zoom' => $zoom,
                                'category' => $category,
                                'source' => 'Nominatim OSM',
                            ];
                        }
                    }
                }
            } catch (Exception $e) {
                Log::info("Nominatim search failed for [{$query}]: " . $e->getMessage());
            }

            return [
                'success' => !empty($results),
                'results' => $results,
            ];
        });
    }
}
