<?php
namespace App\Services;

class FoursquareService {
    private string $apiKey;
    private string $baseUrl;
    private CacheService $cache;

    public function __construct() {
        $this->apiKey = config('services.foursquare.key', '');
        $this->baseUrl = config('services.foursquare.url', 'https://api.foursquare.com/v3');
        $this->cache = new CacheService();
    }

    public function searchNearby(float $lat, float $lng, string $query = ''): array {
        $cacheKey = "foursquare_nearby_{$lat}_{$lng}_" . md5($query);
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $params = http_build_query([
            'll' => "{$lat},{$lng}",
            'radius' => 1000,
            'limit' => 20,
            'categories' => '16000,13000,10000',
        ]);
        if ($query) $params .= "&query=" . urlencode($query);

        $url = "{$this->baseUrl}/places/search?{$params}";
        $data = $this->makeRequest($url);
        if (isset($data['error'])) return $data;

        if (isset($data['results'])) {
            $results = array_map(fn($r) => [
                'id' => $r['fsq_id'],
                'name' => $r['name'],
                'category' => $r['categories'][0]['name'] ?? '',
                'latitude' => $r['geocodes']['main']['latitude'],
                'longitude' => $r['geocodes']['main']['longitude'],
                'address' => $r['location']['formatted_address'] ?? '',
                'distance' => $r['distance'] ?? null,
                'rating' => $r['rating'] ?? null,
            ], $data['results']);

            $this->cache->put($cacheKey, $results, 1440);
            return $results;
        }

        return [];
    }

    public function search(string $query, string $near = ''): array {
        $cacheKey = "foursquare_search_" . md5($query . $near);
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $params = http_build_query([
            'query' => $query,
            'limit' => 20,
        ]);
        if ($near) $params .= "&near=" . urlencode($near);

        $url = "{$this->baseUrl}/places/search?{$params}";
        $data = $this->makeRequest($url);
        if (isset($data['error'])) return $data;

        if (isset($data['results'])) {
            $results = array_map(fn($r) => [
                'id' => $r['fsq_id'],
                'name' => $r['name'],
                'category' => $r['categories'][0]['name'] ?? '',
                'latitude' => $r['geocodes']['main']['latitude'],
                'longitude' => $r['geocodes']['main']['longitude'],
                'address' => $r['location']['formatted_address'] ?? '',
                'rating' => $r['rating'] ?? null,
            ], $data['results']);

            $this->cache->put($cacheKey, $results, 1440);
            return $results;
        }

        return [];
    }

    public function getPlaceDetails(string $placeId): array {
        $cacheKey = "foursquare_place_{$placeId}";
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $url = "{$this->baseUrl}/places/{$placeId}";
        $data = $this->makeRequest($url);
        if (isset($data['error'])) return $data;

        $result = [
            'id' => $data['fsq_id'],
            'name' => $data['name'],
            'category' => $data['categories'][0]['name'] ?? '',
            'latitude' => $data['geocodes']['main']['latitude'],
            'longitude' => $data['geocodes']['main']['longitude'],
            'address' => $data['location']['formatted_address'] ?? '',
            'rating' => $data['rating'] ?? null,
            'description' => $data['description'] ?? '',
            'website' => $data['website'] ?? null,
            'phone' => $data['phone'] ?? null,
            'hours' => $data['hours'] ?? null,
        ];

        $this->cache->put($cacheKey, $result, 1440);
        return $result;
    }

    private function makeRequest(string $url): array {
        $opts = [
            'http' => [
                'method' => 'GET',
                'header' => "Authorization: {$this->apiKey}\r\nAccept: application/json\r\n",
                'timeout' => 10,
            ],
        ];
        $ctx = stream_context_create($opts);
        $result = @file_get_contents($url, false, $ctx);
        if ($result === false) {
            return ['error' => true, 'message' => 'Erro ao conectar ao Foursquare'];
        }
        return json_decode($result, true) ?: ['error' => true, 'message' => 'Resposta inválida do Foursquare'];
    }
}
