<?php
namespace App\Services;

class OverpassService {
    private string $baseUrl;
    private CacheService $cache;

    public function __construct() {
        $this->baseUrl = 'https://overpass-api.de/api/interpreter';
        $this->cache = new CacheService();
    }

    public function search(string $query, string $near = '', int $limit = 20): array {
        $cacheKey = 'overpass_search_' . md5($query . $near . $limit);
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        if ($near) {
            $coords = $this->geocodeCity($near);
            if (!$coords) return ['error' => true, 'message' => 'Cidade não encontrada'];
            $results = $this->queryNearby($coords['lat'], $coords['lng'], $query, $limit);
        } else {
            $results = $this->queryGlobal($query, $limit);
        }

        $this->cache->put($cacheKey, $results, 1440);
        return $results;
    }

    public function searchNearby(float $lat, float $lng, string $query = '', int $limit = 20): array {
        $cacheKey = 'overpass_nearby_' . md5("{$lat}_{$lng}_{$query}_{$limit}");
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $results = $this->queryNearby($lat, $lng, $query, $limit);
        $this->cache->put($cacheKey, $results, 1440);
        return $results;
    }

    public function getPlaceDetails(int $osmId, string $type = 'node'): array {
        $cacheKey = 'overpass_place_' . $osmId;
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $query = "[out:json];{$type}({$osmId});out tags;";
        $data = $this->makeRequest($query);

        if (!empty($data['elements'][0])) {
            $el = $data['elements'][0];
            $tags = $el['tags'] ?? [];
            $result = [
                'id' => $el['id'],
                'name' => $tags['name'] ?? $tags['amenity'] ?? 'Sem nome',
                'category' => $tags['amenity'] ?? $tags['tourism'] ?? $tags['shop'] ?? 'outro',
                'latitude' => $el['lat'] ?? null,
                'longitude' => $el['lon'] ?? null,
                'address' => $this->formatAddress($tags),
                'phone' => $tags['phone'] ?? null,
                'website' => $tags['website'] ?? null,
                'opening_hours' => $tags['opening_hours'] ?? null,
                'rating' => null,
                'description' => $tags['description'] ?? $tags['note'] ?? '',
            ];
            $this->cache->put($cacheKey, $result, 1440);
            return $result;
        }

        return ['error' => true, 'message' => 'Local não encontrado'];
    }

    private function queryNearby(float $lat, float $lng, string $query, int $limit): array {
        $tags = $this->buildTagFilters($query);
        $radius = 3000;
        $bbox = $this->calculateBbox($lat, $lng, $radius);

        $ql = "[out:json][timeout:10];(";
        foreach ($tags as $tag) {
            $ql .= "node{$tag}({$bbox});way{$tag}({$bbox});";
        }
        $ql .= ");out center {$limit};";

        $data = $this->makeRequest($ql);
        return $this->parseResults($data);
    }

    private function queryGlobal(string $query, int $limit): array {
        $tags = $this->buildTagFilters($query);
        $ql = "[out:json][timeout:10];(";
        foreach ($tags as $tag) {
            $ql .= "node{$tag}(around:10000000,0,0);";
        }
        $ql .= ");out {$limit};";

        $data = $this->makeRequest($ql);
        return $this->parseResults($data);
    }

    private function buildTagFilters(string $query): array {
        $query = strtolower(trim($query));
        $amenityMap = [
            'restaurant' => '["amenity"="restaurant"]',
            'cafe' => '["amenity"="cafe"]',
            'bar' => '["amenity"="bar"]',
            'hotel' => '["tourism"="hotel"]',
            'hostel' => '["tourism"="hostel"]',
            'museum' => '["tourism"="museum"]',
            'park' => '["leisure"="park"]',
            'shopping' => '["shop"]',
            'supermarket' => '["shop"="supermarket"]',
            'hospital' => '["amenity"="hospital"]',
            'pharmacy' => '["amenity"="pharmacy"]',
            'bank' => '["amenity"="bank"]',
            'atm' => '["amenity"="atm"]',
            'fuel' => '["amenity"="fuel"]',
            'parking' => '["amenity"="parking"]',
            'school' => '["amenity"="school"]',
            'university' => '["amenity"="university"]',
            'library' => '["amenity"="library"]',
            'place_of_worship' => '["amenity"="place_of_worship"]',
            'theatre' => '["amenity"="theatre"]',
            'cinema' => '["amenity"="cinema"]',
            'nightclub' => '["amenity"="nightclub"]',
            'gym' => '["leisure"="fitness_centre"]',
            'sports' => '["leisure"="sports_centre"]',
            'tourist' => '["tourism"="attraction"]',
        ];

        if (isset($amenityMap[$query])) {
            return [$amenityMap[$query]];
        }

        return [
            "[\"amenity\"~\"{$query}\",i]",
            "[\"tourism\"~\"{$query}\",i]",
            "[\"shop\"~\"{$query}\",i]",
            "[\"leisure\"~\"{$query}\",i]",
            "[\"name\"~\"{$query}\",i]",
        ];
    }

    private function calculateBbox(float $lat, float $lng, float $radiusMeters): string {
        $latDelta = $radiusMeters / 111320;
        $lngDelta = $radiusMeters / (111320 * cos(deg2rad($lat)));
        $south = $lat - $latDelta;
        $north = $lat + $latDelta;
        $west = $lng - $lngDelta;
        $east = $lng + $lngDelta;
        return "{$south},{$west},{$north},{$east}";
    }

    private function parseResults(array $data): array {
        if (empty($data['elements'])) return [];

        return array_map(function ($el) {
            $tags = $el['tags'] ?? [];
            return [
                'id' => 'osm_' . $el['id'],
                'name' => $tags['name'] ?? $tags['amenity'] ?? $tags['tourism'] ?? $tags['shop'] ?? 'Sem nome',
                'category' => $tags['amenity'] ?? $tags['tourism'] ?? $tags['shop'] ?? $tags['leisure'] ?? 'outro',
                'latitude' => $el['lat'] ?? ($el['center']['lat'] ?? null),
                'longitude' => $el['lon'] ?? ($el['center']['lon'] ?? null),
                'address' => $this->formatAddress($tags),
                'distance' => null,
                'rating' => null,
            ];
        }, array_slice($data['elements'], 0, 20));
    }

    private function formatAddress(array $tags): string {
        $parts = array_filter([
            $tags['addr:street'] ?? null,
            $tags['addr:housenumber'] ?? null,
            $tags['addr:city'] ?? null,
            $tags['addr:postcode'] ?? null,
        ]);
        return !empty($parts) ? implode(', ', $parts) : ($tags['address'] ?? '');
    }

    private function geocodeCity(string $city): ?array {
        $url = "https://nominatim.openstreetmap.org/search?q=" . urlencode($city) . "&format=json&limit=1";
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 10,
                'header' => "User-Agent: TravelPlanner/2.0\r\n",
            ],
        ]);
        $result = @file_get_contents($url, false, $ctx);
        if (!$result) return null;
        $data = json_decode($result, true);
        if (empty($data)) return null;
        return ['lat' => (float) $data[0]['lat'], 'lng' => (float) $data[0]['lon']];
    }

    private function makeRequest(string $query): array {
        $url = $this->baseUrl . '?data=' . urlencode($query);
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 15,
                'header' => "User-Agent: TravelPlanner/2.0\r\n",
            ],
        ]);
        $result = @file_get_contents($url, false, $ctx);
        if ($result === false) {
            return ['error' => true, 'message' => 'Erro ao conectar ao Overpass API'];
        }
        return json_decode($result, true) ?: ['error' => true, 'message' => 'Resposta inválida do Overpass'];
    }
}
