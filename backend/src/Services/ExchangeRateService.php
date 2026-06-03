<?php
namespace App\Services;

class ExchangeRateService {
    private string $apiKey;
    private string $baseUrl;
    private CacheService $cache;

    public function __construct() {
        $this->apiKey = config('services.exchangerate.key', '');
        $this->baseUrl = config('services.exchangerate.url', 'https://v6.exchangerate-api.com/v6');
        $this->cache = new CacheService();
    }

    public function getRates(string $baseCurrency = 'USD'): array {
        $cacheKey = "exchangerates_{$baseCurrency}";
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $url = "{$this->baseUrl}/{$this->apiKey}/latest/{$baseCurrency}";
        $data = $this->makeRequest($url);
        if (isset($data['error'])) return $data;

        if ($data['result'] !== 'success') {
            return ['error' => true, 'message' => 'Erro ao obter taxas de câmbio'];
        }

        $result = [
            'base' => $data['base_code'],
            'rates' => $data['conversion_rates'],
            'updated' => $data['time_last_update_utc'],
        ];

        $this->cache->put($cacheKey, $result, 60);
        return $result;
    }

    public function convert(string $from, string $to, float $amount): array {
        $cacheKey = "convert_{$from}_{$to}_{$amount}";
        $cached = $this->cache->get($cacheKey);
        if ($cached) return $cached;

        $url = "{$this->baseUrl}/{$this->apiKey}/pair/{$from}/{$to}";
        $data = $this->makeRequest($url);
        if (isset($data['error'])) return $data;

        if ($data['result'] !== 'success') {
            return ['error' => true, 'message' => 'Erro na conversão'];
        }

        $result = [
            'from' => $from,
            'to' => $to,
            'amount' => $amount,
            'rate' => $data['conversion_rate'],
            'result' => $amount * $data['conversion_rate'],
            'updated' => $data['time_last_update_utc'],
        ];

        $this->cache->put($cacheKey, $result, 60);
        return $result;
    }

    private function makeRequest(string $url): array {
        $ctx = stream_context_create(['http' => ['timeout' => 10]]);
        $result = @file_get_contents($url, false, $ctx);
        if ($result === false) {
            return ['error' => true, 'message' => 'Erro ao conectar ao ExchangeRate-API'];
        }
        return json_decode($result, true) ?: ['error' => true, 'message' => 'Resposta inválida do ExchangeRate'];
    }
}
