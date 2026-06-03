<?php
namespace App\Controllers;

use App\Core\Request;
use App\Services\OverpassService;
use App\Models\Favorite;

class PlacesController {
    private OverpassService $service;

    public function __construct() {
        $this->service = new OverpassService();
    }

    public function search(Request $request): void {
        $query = $request->get('query');
        $near = $request->get('near', '');

        if (!$query) abort(400, 'Parâmetro query é obrigatório');

        $places = $this->service->search($query, $near);
        jsonResponse(['success' => true, 'places' => $places]);
    }

    public function nearby(Request $request): void {
        $lat = $request->get('lat');
        $lng = $request->get('lng');
        $query = $request->get('query', '');

        if (!$lat || !$lng) abort(400, 'Parâmetros lat e lng são obrigatórios');

        $places = $this->service->searchNearby((float) $lat, (float) $lng, $query);
        jsonResponse(['success' => true, 'places' => $places]);
    }

    public function details(Request $request, string $id): void {
        $parts = explode('_', $id);
        $osmId = (int) ($parts[1] ?? 0);
        $type = $parts[0] === 'osm' ? 'node' : 'node';

        $place = $this->service->getPlaceDetails($osmId, $type);
        jsonResponse(['success' => true, 'place' => $place]);
    }
}
