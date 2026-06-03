<?php
namespace App\Services;

class OsmService {
    private string $baseUrl;
    private CacheService $cache;

    public function __construct() {
        $this->baseUrl = 'https://nominatim.openstreetmap.org';
        $this->cache = new CacheService();
    }

    public function geocode(string $location): array {
        $cacheKey = 'osm_geocode_' . md5($location);
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $url = $this->baseUrl . '/search?q=' . urlencode($location) . '&format=json&limit=1&addressdetails=1';
        $data = $this->makeRequest($url);

        if (empty($data)) {
            return ['error' => true, 'message' => 'Localização não encontrada'];
        }

        $result = [
            'latitude' => (float) $data[0]['lat'],
            'longitude' => (float) $data[0]['lon'],
            'place_name' => $data[0]['display_name'],
            'address' => $data[0]['address'] ?? null,
            'city' => $data[0]['address']['city'] ?? $data[0]['address']['town'] ?? $data[0]['address']['village'] ?? null,
            'country' => $data[0]['address']['country'] ?? null,
        ];

        $this->cache->put($cacheKey, $result, 1440);
        return $result;
    }

    public function reverseGeocode(float $lat, float $lng): array {
        $cacheKey = 'osm_reverse_' . md5("{$lat}_{$lng}");
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $url = $this->baseUrl . '/reverse?lat=' . $lat . '&lon=' . $lng . '&format=json&addressdetails=1';
        $data = $this->makeRequest($url);

        if (empty($data) || isset($data['error'])) {
            return ['error' => true, 'message' => 'Coordenadas não encontradas'];
        }

        $result = [
            'place_name' => $data['display_name'],
            'latitude' => (float) $data['lat'],
            'longitude' => (float) $data['lon'],
            'address' => $data['address'] ?? null,
            'city' => $data['address']['city'] ?? $data['address']['town'] ?? $data['address']['village'] ?? null,
            'country' => $data['address']['country'] ?? null,
        ];

        $this->cache->put($cacheKey, $result, 1440);
        return $result;
    }

    public function search(string $query, int $limit = 10): array {
        $cacheKey = 'osm_search_' . md5($query . $limit);
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $url = $this->baseUrl . '/search?q=' . urlencode($query) . '&format=json&limit=' . $limit;
        $data = $this->makeRequest($url);

        if (empty($data)) return [];

        $results = array_map(fn($r) => [
            'name' => $r['display_name'],
            'latitude' => (float) $r['lat'],
            'longitude' => (float) $r['lon'],
            'type' => $r['type'] ?? null,
            'category' => $r['category'] ?? null,
        ], $data);

        $this->cache->put($cacheKey, $results, 1440);
        return $results;
    }

    private function makeRequest(string $url): array {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 10,
                'header' => "User-Agent: TravelPlanner/2.0\r\n",
            ],
        ]);
        $result = @file_get_contents($url, false, $ctx);
        if ($result === false) {
            return ['error' => true, 'message' => 'Erro ao conectar ao Nominatim'];
        }
        return json_decode($result, true) ?: ['error' => true, 'message' => 'Resposta inválida do Nominatim'];
    }
}
