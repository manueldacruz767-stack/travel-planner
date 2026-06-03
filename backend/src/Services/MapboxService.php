<?php
namespace App\Services;

class MapboxService {
    private string $token;
    private string $baseUrl;
    private CacheService $cache;

    public function __construct() {
        $this->token = config('services.mapbox.token', '');
        $this->baseUrl = config('services.mapbox.url', 'https://api.mapbox.com/geocoding/v5');
        $this->cache = new CacheService();
    }

    public function geocode(string $location): array {
        $cacheKey = "geocode_" . md5($location);
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $url = "{$this->baseUrl}/mapbox.places/" . urlencode($location) . ".json?access_token={$this->token}&limit=1";

        $data = $this->makeRequest($url);
        if (isset($data['error'])) return $data;

        if (empty($data['features'])) {
            return ['error' => true, 'message' => 'Localização não encontrada'];
        }

        $feature = $data['features'][0];
        $result = [
            'latitude' => $feature['center'][1],
            'longitude' => $feature['center'][0],
            'place_name' => $feature['place_name'],
            'address' => $feature['properties']['address'] ?? null,
        ];

        $this->cache->put($cacheKey, $result, 1440);
        return $result;
    }

    public function reverseGeocode(float $lat, float $lng): array {
        $cacheKey = "reverse_{$lat}_{$lng}";
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $url = "{$this->baseUrl}/mapbox.places/{$lng},{$lat}.json?access_token={$this->token}&limit=1";

        $data = $this->makeRequest($url);
        if (isset($data['error'])) return $data;

        if (empty($data['features'])) {
            return ['error' => true, 'message' => 'Coordenadas não encontradas'];
        }

        $result = [
            'place_name' => $data['features'][0]['place_name'],
            'latitude' => $lat,
            'longitude' => $lng,
        ];

        $this->cache->put($cacheKey, $result, 1440);
        return $result;
    }

    public function search(string $query): array {
        $cacheKey = "search_" . md5($query);
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $url = "{$this->baseUrl}/mapbox.places/" . urlencode($query) . ".json?access_token={$this->token}&limit=10";

        $data = $this->makeRequest($url);
        if (isset($data['error'])) return $data;

        $results = array_map(fn($f) => [
            'name' => $f['place_name'],
            'latitude' => $f['center'][1],
            'longitude' => $f['center'][0],
            'type' => $f['place_type'][0] ?? null,
        ], $data['features']);

        $this->cache->put($cacheKey, $results, 1440);
        return $results;
    }

    private function makeRequest(string $url): array {
        $ctx = stream_context_create(['http' => ['timeout' => 10]]);
        $result = @file_get_contents($url, false, $ctx);
        if ($result === false) {
            return ['error' => true, 'message' => 'Erro ao conectar ao Mapbox'];
        }
        return json_decode($result, true) ?: ['error' => true, 'message' => 'Resposta inválida do Mapbox'];
    }
}
