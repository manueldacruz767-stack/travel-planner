<?php
namespace App\Controllers;

use App\Core\Request;
use App\Models\Travel;
use App\Models\AuditLog;
use App\Models\ItineraryItem;
use App\Models\TravelExpense;
use App\Models\TravelPhoto;
use App\Services\OpenWeatherService;
use App\Services\OsmService;
use App\Services\ExchangeRateService;
use App\Middleware\AuthMiddleware;

class TravelController {
    private OpenWeatherService $weatherService;
    private MapboxService $mapboxService;
    private ExchangeRateService $exchangeService;

    public function __construct() {
        $this->weatherService = new OpenWeatherService();
        $this->mapboxService = new MapboxService();
        $this->exchangeService = new ExchangeRateService();
    }

    public function index(Request $request): void {
        $userId = AuthMiddleware::id();
        $travels = Travel::findByUser($userId);
        jsonResponse(['success' => true, 'travels' => $travels]);
    }

    public function upcoming(Request $request): void {
        $userId = AuthMiddleware::id();
        $travels = Travel::upcomingByUser($userId);
        $totalDays = Travel::totalDaysByUser($userId);
        jsonResponse(['success' => true, 'upcoming' => $travels, 'total_days' => $totalDays]);
    }

    public function topDestinations(Request $request): void {
        $userId = AuthMiddleware::id();
        $destinations = Travel::topDestinationsByUser($userId, 5);
        $stats = Travel::budgetStatsByUser($userId);
        $statusBreakdown = Travel::statusBreakdownByUser($userId);
        jsonResponse([
            'success' => true,
            'destinations' => $destinations,
            'stats' => $stats,
            'status_breakdown' => $statusBreakdown,
        ]);
    }

    public function store(Request $request): void {
        $userId = AuthMiddleware::id();
        $data = $request->validate([
            'destination' => 'required|min:3|max:255',
            'country' => 'required|max:2',
            'start_date' => 'required|after_or_equal:' . date('Y-m-d'),
            'end_date' => 'required|after:start_date',
            'budget' => 'required|numeric|min:0',
            'currency' => 'required|size:3',
            'reason' => 'sometimes|in:lazer,trabalho,estudo,familia,saude,aventura,cultura,romance,outro',
            'rating' => 'sometimes|numeric|min:1|max:5',
            'review' => 'sometimes|max:2000',
            'highlights' => 'sometimes|max:500',
            'companion' => 'sometimes|in:sozinho,casal,familia,amigos,grupo',
        ]);

        $data['user_id'] = $userId;
        $travelId = Travel::create($data);

        AuditLog::create([
            'user_id' => $userId,
            'action' => 'CREATE_TRAVEL',
            'model_type' => 'Travel',
            'model_id' => $travelId,
        ]);

        $travel = Travel::find($travelId);
        jsonResponse(['success' => true, 'travel' => $travel, 'message' => 'Viagem criada com sucesso'], 201);
    }

    public function show(Request $request, int $id): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($id);

        if (!$travel) abort(404, 'Viagem não encontrada');
        if ($travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $weather = $this->weatherService->getWeatherByCity($travel['destination'], $travel['country']);
        $location = $this->mapboxService->geocode($travel['destination']);
        $exchange = $this->exchangeService->convert('USD', $travel['currency'], (float) $travel['budget']);
        $stops = Travel::getStops($id);

        jsonResponse([
            'success' => true,
            'travel' => $travel,
            'weather' => $weather,
            'location' => $location,
            'budget_converted' => $exchange,
            'stops' => $stops,
        ]);
    }

    public function update(Request $request, int $id): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($id);
        if (!$travel) abort(404, 'Viagem não encontrada');
        if ($travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $data = $request->validate([
            'destination' => 'sometimes|min:3|max:255',
            'start_date' => 'sometimes|after_or_equal:' . date('Y-m-d'),
            'end_date' => 'sometimes',
            'budget' => 'sometimes|numeric|min:0',
        ]);

        Travel::update($id, $data);

        AuditLog::create([
            'user_id' => $userId,
            'action' => 'UPDATE_TRAVEL',
            'model_type' => 'Travel',
            'model_id' => $id,
        ]);

        jsonResponse(['success' => true, 'travel' => Travel::find($id)]);
    }

    public function destroy(Request $request, int $id): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($id);
        if (!$travel) abort(404, 'Viagem não encontrada');
        if ($travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        Travel::delete($id);

        AuditLog::create([
            'user_id' => $userId,
            'action' => 'DELETE_TRAVEL',
            'model_type' => 'Travel',
            'model_id' => $id,
        ]);

        jsonResponse(['success' => true, 'message' => 'Viagem eliminada']);
    }

    public function duplicate(Request $request, int $id): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($id);
        if (!$travel) abort(404, 'Viagem não encontrada');
        if ($travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $newId = Travel::create([
            'user_id' => $userId,
            'destination' => $travel['destination'],
            'country' => $travel['country'],
            'start_date' => $travel['start_date'],
            'end_date' => $travel['end_date'],
            'budget' => $travel['budget'],
            'currency' => $travel['currency'],
        ]);

        jsonResponse(['success' => true, 'travel' => Travel::find($newId), 'message' => 'Viagem duplicada'], 201);
    }

    public function addStop(Request $request, int $travelId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $data = $request->validate([
            'name' => 'required|min:2|max:255',
            'address' => 'sometimes|max:255',
            'latitude' => 'sometimes|numeric',
            'longitude' => 'sometimes|numeric',
            'notes' => 'sometimes|max:1000',
        ]);

        $stops = Travel::getStops($travelId);
        $data['order'] = count($stops) + 1;

        $stopId = Travel::addStop($travelId, $data);
        jsonResponse(['success' => true, 'stop_id' => $stopId, 'message' => 'Parada adicionada'], 201);
    }

    public function updateStop(Request $request, int $travelId, int $stopId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $data = $request->validate([
            'name' => 'sometimes|min:2|max:255',
            'notes' => 'sometimes|max:1000',
            'order' => 'sometimes|numeric',
        ]);

        Travel::updateStop($stopId, $data);
        jsonResponse(['success' => true, 'message' => 'Parada atualizada']);
    }

    public function deleteStop(Request $request, int $travelId, int $stopId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        Travel::deleteStop($stopId);
        jsonResponse(['success' => true, 'message' => 'Parada eliminada']);
    }

    // ---- Itinerary ----

    public function getItinerary(Request $request, int $travelId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $items = ItineraryItem::findByTravel($travelId);
        jsonResponse(['success' => true, 'itinerary' => $items]);
    }

    public function addItineraryItem(Request $request, int $travelId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $data = $request->validate([
            'day_number' => 'required|numeric|min:1',
            'date' => 'sometimes',
            'title' => 'required|max:255',
            'description' => 'sometimes|max:2000',
            'location' => 'sometimes|max:255',
            'category' => 'sometimes|in:sightseeing,food,transport,accommodation,activity,other',
            'budget' => 'sometimes|numeric|min:0',
            'start_time' => 'sometimes',
            'end_time' => 'sometimes',
            'notes' => 'sometimes|max:1000',
        ]);
        $data['travel_id'] = $travelId;
        $id = ItineraryItem::create($data);
        AuditLog::log($userId, 'create_itinerary_item', "Item de itinerário #{$id} adicionado à viagem #{$travelId}");
        jsonResponse(['success' => true, 'message' => 'Item adicionado', 'id' => $id]);
    }

    public function updateItineraryItem(Request $request, int $travelId, int $itemId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        ItineraryItem::update($itemId, $request->all());
        jsonResponse(['success' => true, 'message' => 'Item atualizado']);
    }

    public function deleteItineraryItem(Request $request, int $travelId, int $itemId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        ItineraryItem::delete($itemId);
        jsonResponse(['success' => true, 'message' => 'Item eliminado']);
    }

    // ---- Expenses ----

    public function getExpenses(Request $request, int $travelId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $expenses = TravelExpense::findByTravel($travelId);
        $summary = TravelExpense::getSummary($travelId);
        $remaining = ($travel['budget'] ?? 0) - $summary['total'];
        jsonResponse(['success' => true, 'expenses' => $expenses, 'summary' => $summary, 'remaining' => $remaining]);
    }

    public function addExpense(Request $request, int $travelId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $data = $request->validate([
            'category' => 'required|in:flight,accommodation,food,transport,activities,shopping,insurance,visa,other',
            'description' => 'required|max:255',
            'amount' => 'required|numeric|min:0',
            'currency' => 'sometimes|size:3',
            'paid' => 'sometimes|boolean',
            'date' => 'sometimes',
            'notes' => 'sometimes|max:1000',
        ]);
        $data['travel_id'] = $travelId;
        $id = TravelExpense::create($data);
        jsonResponse(['success' => true, 'message' => 'Despesa registada', 'id' => $id]);
    }

    public function updateExpense(Request $request, int $travelId, int $expenseId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        TravelExpense::update($expenseId, $request->all());
        jsonResponse(['success' => true, 'message' => 'Despesa atualizada']);
    }

    public function deleteExpense(Request $request, int $travelId, int $expenseId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        TravelExpense::delete($expenseId);
        jsonResponse(['success' => true, 'message' => 'Despesa eliminada']);
    }

    // ---- Photos ----

    public function getPhotos(Request $request, int $travelId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $photos = TravelPhoto::findByTravel($travelId);
        jsonResponse(['success' => true, 'photos' => $photos]);
    }

    public function addPhoto(Request $request, int $travelId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        $data = $request->validate([
            'caption' => 'sometimes|max:500',
            'url' => 'required|max:500',
        ]);
        $data['travel_id'] = $travelId;
        $id = TravelPhoto::create($data);
        jsonResponse(['success' => true, 'message' => 'Foto adicionada', 'id' => $id]);
    }

    public function deletePhoto(Request $request, int $travelId, int $photoId): void {
        $userId = AuthMiddleware::id();
        $travel = Travel::find($travelId);
        if (!$travel || $travel['user_id'] !== $userId) abort(403, 'Não autorizado');

        TravelPhoto::delete($photoId);
        jsonResponse(['success' => true, 'message' => 'Foto eliminada']);
    }
}
