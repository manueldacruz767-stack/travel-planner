<?php
namespace App\Controllers;

use App\Core\Request;
use App\Models\Travel;
use App\Middleware\AuthMiddleware;

class PromotionController {
    public function forUser(Request $request): void {
        $userId = AuthMiddleware::id();
        $topDestinations = Travel::topDestinationsByUser($userId, 5);

        $promotions = [];
        $seen = [];

        foreach ($topDestinations as $dest) {
            $city = $dest['destination'];
            $country = $dest['country'];

            if (isset($seen[$city])) continue;
            $seen[$city] = true;

            $promotions[] = $this->generatePromotion($city, $country);
        }

        jsonResponse([
            'success' => true,
            'promotions' => $promotions,
        ]);
    }

    private function generatePromotion(string $city, string $country): array {
        $currency = $this->getCurrency($country);

        $offers = [
            'hotel' => [
                'title' => "🏨 Hotel com desconto em {$city}",
                'description' => "Reserve agora e ganhe 20% off em hotéis selecionados em {$city}. Válido até ao final do mês.",
                'discount' => '20%',
                'provider' => 'BookingPartner',
                'valid_until' => date('Y-m-d', strtotime('+30 days')),
                'url' => "#",
            ],
            'flight' => [
                'title' => "✈ Voos para {$city} com promoção",
                'description' => "Passagens aéreas para {$city} a partir de " . rand(50, 300) . " {$currency} só ida. Oferta limitada.",
                'discount' => 'Até 35%',
                'provider' => 'SkyPartner',
                'valid_until' => date('Y-m-d', strtotime('+15 days')),
                'url' => "#",
            ],
            'experience' => [
                'title' => "🎟 Experiências únicas em {$city}",
                'description' => "Tours, museus e atividades com até 50% de desconto. Mais de 100 experiências disponíveis.",
                'discount' => 'Até 50%',
                'provider' => 'TourPartner',
                'valid_until' => date('Y-m-d', strtotime('+60 days')),
                'url' => "#",
            ],
        ];

        $offer = $offers[array_rand($offers)];
        $offer['destination'] = $city;
        $offer['country'] = $country;
        $offer['currency'] = $currency;

        return $offer;
    }

    private function getCurrency(?string $countryCode): string {
        $map = [
            'PT' => '€', 'ES' => '€', 'FR' => '€', 'IT' => '€', 'DE' => '€',
            'GB' => '£', 'US' => '$', 'BR' => 'R$', 'JP' => '¥', 'CH' => 'CHF',
        ];
        return $map[strtoupper($countryCode ?? '')] ?? '€';
    }
}
