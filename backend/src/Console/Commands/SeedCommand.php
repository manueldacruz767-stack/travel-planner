<?php
namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Database;

class SeedCommand extends Command {
    protected string $name = 'seed';
    protected string $description = 'Seed database with realistic demo data';

    public function execute(array $args): int {
        $this->info('Seeding database...');

        $db = Database::getInstance();
        $count = 0;

        try {
            $db->beginTransaction();

            if ($this->promptConfirm()) {
                $db->query('DELETE FROM audit_logs');
                $db->query('DELETE FROM favorites');
                $db->query('DELETE FROM travel_stops');
                $db->query('DELETE FROM travels');
                $db->query('DELETE FROM admin_notifications');
                $db->query('DELETE FROM password_resets');
                $db->query("DELETE FROM users WHERE email != 'admin@travelplanner.com'");
            }

            $this->line("\nCreating users...");
            $users = [
                ['Maria Silva', 'maria@email.com', bcrypt('123456'), 'user', 'active', '1992-03-15', 'female'],
                ['João Santos', 'joao@email.com', bcrypt('123456'), 'user', 'active', '1988-07-22', 'male'],
                ['Ana Oliveira', 'ana@email.com', bcrypt('123456'), 'user', 'active', '1995-11-02', 'female'],
                ['Pedro Costa', 'pedro@email.com', bcrypt('123456'), 'user', 'active', '2000-05-18', 'male'],
                ['Lucia Pereira', 'lucia@email.com', bcrypt('123456'), 'user', 'active', '1985-09-30', 'female'],
                ['Carlos moderador', 'moderador@email.com', bcrypt('123456'), 'moderator', 'active', '1990-01-10', 'male'],
                ['Sofia Lima', 'sofia@email.com', bcrypt('123456'), 'user', 'blocked', '1998-12-25', 'female'],
            ];

            $userIds = [];
            foreach ($users as $u) {
                $data = [
                    'name' => $u[0], 'email' => $u[1], 'password' => $u[2],
                    'role' => $u[3], 'status' => $u[4],
                    'created_at' => $this->randomDate('-60 days'),
                ];
                if (!empty($u[5])) $data['birth_date'] = $u[5];
                if (!empty($u[6])) $data['gender'] = $u[6];
                $id = $db->insert('users', $data);
                $userIds[] = $id;
                $this->progressBar(count($userIds), count($users), 'Users');
            }

            $this->info("\nCreating travels...");
            $destinations = [
                ['Paris', 'FR', '2026-07-01', '2026-07-10', 3000, 'EUR'],
                ['Lisboa', 'PT', '2026-08-15', '2026-08-22', 1500, 'EUR'],
                ['Tóquio', 'JP', '2026-09-10', '2026-09-25', 5000, 'JPY'],
                ['Nova York', 'US', '2026-10-05', '2026-10-12', 4000, 'USD'],
                ['Rio de Janeiro', 'BR', '2026-11-20', '2026-11-30', 2500, 'BRL'],
                ['Londres', 'GB', '2026-12-01', '2026-12-08', 3500, 'GBP'],
                ['Roma', 'IT', '2027-01-15', '2027-01-22', 2800, 'EUR'],
                ['Barcelona', 'ES', '2027-02-10', '2027-02-17', 2200, 'EUR'],
                ['Berlim', 'DE', '2027-03-05', '2027-03-12', 2600, 'EUR'],
                ['Bangkok', 'TH', '2027-04-01', '2027-04-15', 1800, 'THB'],
            ];

            $travelIds = [];
            foreach ($destinations as $i => $d) {
                $userId = $userIds[array_rand($userIds)];
                $id = $db->insert('travels', [
                    'user_id' => $userId,
                    'destination' => $d[0],
                    'country' => $d[1],
                    'start_date' => $d[2],
                    'end_date' => $d[3],
                    'budget' => $d[4],
                    'currency' => $d[5],
                    'status' => ['planned', 'confirmed', 'completed'][array_rand(['planned', 'confirmed', 'completed'])],
                    'reason' => ['lazer', 'trabalho', 'estudo', 'familia', 'aventura', 'cultura'][array_rand(['lazer', 'trabalho', 'estudo', 'familia', 'aventura', 'cultura'])],
                    'rating' => rand(2, 5),
                    'notes' => $this->randomNotes($d[0]),
                    'created_at' => $this->randomDate('-30 days'),
                ]);
                $travelIds[] = $id;
                $this->progressBar($i + 1, count($destinations), 'Travels');
            }

            $this->info("\nCreating travel stops...");
            $stopCount = 0;
            $stopsData = [
                ['Torre Eiffel', 'Champ de Mars, Paris', 48.8584, 2.2945],
                ['Museu do Louvre', 'Rue de Rivoli, Paris', 48.8606, 2.3376],
                ['Torre de Belém', 'Av. Brasília, Lisboa', 38.6916, -9.2160],
                ['Mosteiro dos Jerónimos', 'Praça do Império, Lisboa', 38.6979, -9.2068],
                ['Senso-ji Temple', '2 Chome Asakusa, Tóquio', 35.7148, 139.7967],
                ['Shibuya Crossing', 'Shibuya, Tóquio', 35.6595, 139.7004],
                ['Statue of Liberty', 'Liberty Island, NY', 40.6892, -74.0445],
                ['Central Park', 'New York, NY', 40.7829, -73.9654],
                ['Cristo Redentor', 'Parque da Tijuca, RJ', -22.9519, -43.2105],
                ['Pão de Açúcar', 'Urca, Rio de Janeiro', -22.9491, -43.1549],
            ];

            foreach ($travelIds as $travelId) {
                $numStops = rand(2, 4);
                for ($j = 0; $j < $numStops; $j++) {
                    $s = $stopsData[array_rand($stopsData)];
                    $db->insert('travel_stops', [
                        'travel_id' => $travelId,
                        'name' => $s[0],
                        'address' => $s[1],
                        'latitude' => $s[2],
                        'longitude' => $s[3],
                        'stop_order' => $j + 1,
                    ]);
                    $stopCount++;
                }
            }
            $this->line("  ✅ Created {$stopCount} stops");

            $this->info("\nCreating audit logs...");
            $actions = ['login', 'logout', 'create_travel', 'update_travel', 'delete_travel', 'register'];
            for ($i = 0; $i < 50; $i++) {
                $db->insert('audit_logs', [
                    'user_id' => $userIds[array_rand($userIds)],
                    'action' => $actions[array_rand($actions)],
                    'changes' => json_encode(['ip' => '192.168.1.' . rand(1, 255), 'user_agent' => 'Mozilla/5.0']),
                    'ip_address' => '192.168.1.' . rand(1, 255),
                    'created_at' => $this->randomDate('-15 days'),
                ]);
            }
            $this->line('  ✅ Created 50 audit logs');

            $this->info("\nCreating notifications...");
            $notifTypes = ['info', 'warning', 'success', 'error'];
            $notifMessages = [
                'Bem-vindo ao Travel Planner!', 'Sua viagem foi confirmada.',
                'Lembrete: sua viagem começa em 7 dias.', 'Nova funcionalidade disponível!',
                'Oferta especial para seu próximo destino.', 'Manutenção programada para domingo.',
            ];
            foreach ($notifMessages as $i => $msg) {
                $db->insert('admin_notifications', [
                    'title' => 'Notificação ' . ($i + 1),
                    'message' => $msg,
                    'type' => $notifTypes[$i % count($notifTypes)],
                    'user_id' => 1,
                    'created_at' => $this->randomDate('-7 days'),
                ]);
            }
            $this->line('  ✅ Created ' . count($notifMessages) . ' notifications');

            $db->commit();
            $this->info("\n✅ Database seeded successfully!");

        } catch (\Exception $e) {
            $db->rollback();
            $this->error("Seed failed: {$e->getMessage()}");
            return 1;
        }

        return 0;
    }

    private function promptConfirm(): bool {
        return $this->confirm('Clear existing data before seeding?');
    }

    private function randomDate(string $maxDaysAgo): string {
        $timestamp = strtotime($maxDaysAgo) + rand(0, abs(strtotime($maxDaysAgo) - time()));
        return date('Y-m-d H:i:s', $timestamp);
    }

    private function randomNotes(string $destination): string {
        $notes = [
            "{$destination} é um destino incrível! Pesquisar pontos turísticos antes de ir.",
            "Levar protetor solar e roupas leves. Reservar hotel com antecedência.",
            "Verificar visto e passaporte. Moeda local: comprar antes da viagem.",
            "Fazer seguro viagem. Baixar mapa offline do Google Maps.",
            "Experimentar a culinária local. Evitar áreas turísticas para comer.",
        ];
        return $notes[array_rand($notes)];
    }
}
