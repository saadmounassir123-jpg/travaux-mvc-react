<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GatewayTest extends TestCase
{
    public function test_home_aggregates_worker_and_reservation_stats(): void
    {
        Http::fake([
            'http://127.0.0.1:8002/api/internal/stats/home' => Http::response([
                'success' => true,
                'data' => [
                    'trades' => [['id' => 1, 'nom' => 'Jardinier', 'tarif_journalier' => '350.00', 'workers' => 1]],
                    'ouvriers' => 5,
                    'metiers' => 5,
                ],
            ], 200),
            'http://127.0.0.1:8003/api/internal/stats/home' => Http::response([
                'success' => true,
                'data' => [
                    'reservations' => 4,
                    'satisfaction' => 100,
                ],
            ], 200),
        ]);

        $this->getJson('/api/home')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.stats.ouvriers', 5)
            ->assertJsonPath('data.stats.reservations', 4)
            ->assertJsonPath('data.stats.satisfaction', 100)
            ->assertJsonPath('data.trades.0.nom', 'Jardinier');
    }

    public function test_gateway_enforces_token_and_role_before_proxying(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/api/auth/me' => Http::response([
                'success' => true,
                'data' => [
                    'user' => ['id' => 2, 'nom' => 'Client Test', 'email' => 'client@test.com', 'role' => 'client', 'statut' => 'actif'],
                ],
            ], 200),
            'http://127.0.0.1:8003/api/reservations' => Http::response([
                'success' => true,
                'data' => ['reservations' => [['id' => 1, 'statut' => 'en_attente']]],
            ], 200),
        ]);

        $this->getJson('/api/reservations')
            ->assertStatus(401)
            ->assertJsonPath('success', false);

        $this->withToken('valid-client-token')
            ->getJson('/api/admin/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withToken('valid-client-token')
            ->getJson('/api/reservations')
            ->assertStatus(200)
            ->assertJsonPath('data.reservations.0.id', 1);
    }

    public function test_admin_dashboard_aggregates_all_three_services(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/api/auth/me' => Http::response([
                'success' => true,
                'data' => ['user' => ['id' => 1, 'nom' => 'Admin', 'email' => 'admin@test.com', 'role' => 'admin', 'statut' => 'actif']],
            ], 200),
            'http://127.0.0.1:8001/api/internal/stats/clients' => Http::response([
                'success' => true,
                'data' => ['clients' => 3],
            ], 200),
            'http://127.0.0.1:8003/api/internal/stats/admin' => Http::response([
                'success' => true,
                'data' => [
                    'total' => 4,
                    'en_attente' => 1,
                    'en_mission' => 1,
                    'a_remplacer' => 0,
                    'ca_mois' => 1000.0,
                    'busy_today_ids' => [1],
                ],
            ], 200),
            'http://127.0.0.1:8002/api/internal/stats/admin*' => Http::response([
                'success' => true,
                'data' => [
                    'dispo' => 4,
                    'abs_jour' => 0,
                    'sal_net' => 8560.0,
                    'sal_ret' => 140.0,
                ],
            ], 200),
        ]);

        $this->withToken('admin-token')
            ->getJson('/api/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.stats.total', 4)
            ->assertJsonPath('data.stats.clients', 3)
            ->assertJsonPath('data.stats.dispo', 4)
            ->assertJsonPath('data.stats.ca_mois', 1000);
    }
}
