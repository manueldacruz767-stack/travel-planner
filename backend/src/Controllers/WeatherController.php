<?php
namespace App\Controllers;

use App\Core\Request;
use App\Services\OpenWeatherService;

class WeatherController {
    private OpenWeatherService $service;

    public function __construct() {
        $this->service = new OpenWeatherService();
    }

    public function current(Request $request): void {
        $city = $request->get('city');
        $country = $request->get('country');

        if (!$city) abort(400, 'Parâmetro city é obrigatório');

        $weather = $this->service->getWeatherByCity($city, $country);
        if (isset($weather['error'])) {
            jsonResponse(['success' => false, 'error' => $weather['message']], 502);
            return;
        }

        jsonResponse(['success' => true, 'weather' => $weather]);
    }

    public function forecast(Request $request): void {
        $city = $request->get('city');
        $country = $request->get('country');

        if (!$city) abort(400, 'Parâmetro city é obrigatório');

        $forecast = $this->service->getForecast($city, $country);
        if (isset($forecast['error'])) {
            jsonResponse(['success' => false, 'error' => $forecast['message']], 502);
            return;
        }

        jsonResponse(['success' => true, 'forecast' => $forecast]);
    }
}
