<?php
namespace App\Controllers;

use App\Core\Request;
use App\Services\ExchangeRateService;

class ExchangeController {
    private ExchangeRateService $service;

    public function __construct() {
        $this->service = new ExchangeRateService();
    }

    public function rates(Request $request): void {
        $base = $request->get('base', 'USD');
        $rates = $this->service->getRates($base);

        if (isset($rates['error'])) {
            jsonResponse(['success' => false, 'error' => $rates['message']], 502);
            return;
        }

        jsonResponse(['success' => true, 'rates' => $rates]);
    }

    public function convert(Request $request): void {
        $from = $request->get('from', 'USD');
        $to = $request->get('to', 'EUR');
        $amount = (float) $request->get('amount', 1);

        $result = $this->service->convert($from, $to, $amount);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'error' => $result['message']], 502);
            return;
        }

        jsonResponse(['success' => true, 'conversion' => $result]);
    }
}
