<?php
namespace App\Services;

class OpenWeatherService {
    private string $apiKey;
    private string $baseUrl;
    private CacheService $cache;

    public function __construct() {
        $this->apiKey = config('services.openweather.key', '');
        $this->baseUrl = config('services.openweather.url', 'https://api.openweathermap.org/data/2.5');
        $this->cache = new CacheService();
    }

    public function getWeatherByCity(string $city, ?string $countryCode = null): array {
        $cacheKey = "weather_{$city}_{$countryCode}";
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $query = $city . ($countryCode ? ",{$countryCode}" : "");
        $url = "{$this->baseUrl}/weather?q={$query}&appid={$this->apiKey}&units=metric";

        $response = $this->makeRequest($url);
        if (isset($response['error'])) return $response;

        $formatted = [
            'city' => $response['name'],
            'country' => $response['sys']['country'],
            'temperature' => $response['main']['temp'],
            'feels_like' => $response['main']['feels_like'],
            'humidity' => $response['main']['humidity'],
            'pressure' => $response['main']['pressure'],
            'description' => $response['weather'][0]['description'],
            'icon' => $response['weather'][0]['icon'],
            'wind_speed' => $response['wind']['speed'],
            'clouds' => $response['clouds']['all'],
            'timestamp' => $response['dt'],
        ];

        $this->cache->put($cacheKey, $formatted, 60);
        return $formatted;
    }

    public function getForecast(string $city, ?string $countryCode = null): array {
        $cacheKey = "forecast_{$city}_{$countryCode}";
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $query = $city . ($countryCode ? ",{$countryCode}" : "");
        $url = "{$this->baseUrl}/forecast?q={$query}&appid={$this->apiKey}&units=metric";

        $response = $this->makeRequest($url);
        if (isset($response['error'])) return $response;

        $forecast = array_map(fn($item) => [
            'date' => $item['dt_txt'],
            'temp' => $item['main']['temp'],
            'description' => $item['weather'][0]['description'],
            'icon' => $item['weather'][0]['icon'],
            'humidity' => $item['main']['humidity'],
            'wind_speed' => $item['wind']['speed'],
        ], $response['list']);

        $this->cache->put($cacheKey, $forecast, 360);
        return $forecast;
    }

    private function makeRequest(string $url): array {
        $ctx = stream_context_create(['http' => ['timeout' => 10]]);
        $result = @file_get_contents($url, false, $ctx);
        if ($result === false) {
            return ['error' => true, 'message' => 'Erro ao conectar ao serviço OpenWeather'];
        }
        $data = json_decode($result, true);
        if (isset($data['cod']) && $data['cod'] !== 200) {
            return ['error' => true, 'message' => $data['message'] ?? 'Erro na API OpenWeather'];
        }
        return $data;
    }
}
