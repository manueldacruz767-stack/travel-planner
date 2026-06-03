<?php
namespace App\Controllers;

use App\Core\Request;
use App\Services\OsmService;

class LocationController {
    private OsmService $service;

    public function __construct() {
        $this->service = new OsmService();
    }

    public function geocode(Request $request): void {
        $destination = $request->get('destination');
        if (!$destination) abort(400, 'Parâmetro destination é obrigatório');

        $location = $this->service->geocode($destination);
        if (isset($location['error'])) {
            jsonResponse(['success' => false, 'error' => $location['message']], 404);
            return;
        }

        jsonResponse(['success' => true, 'location' => $location]);
    }

    public function reverseGeocode(Request $request): void {
        $lat = $request->get('lat');
        $lng = $request->get('lng');
        if (!$lat || !$lng) abort(400, 'Parâmetros lat e lng são obrigatórios');

        $location = $this->service->reverseGeocode((float) $lat, (float) $lng);
        jsonResponse(['success' => true, 'location' => $location]);
    }

    public function search(Request $request): void {
        $query = $request->get('query');
        if (!$query) abort(400, 'Parâmetro query é obrigatório');

        $results = $this->service->search($query);
        jsonResponse(['success' => true, 'results' => $results]);
    }
}
