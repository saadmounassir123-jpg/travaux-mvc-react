<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlanningAdTest extends TestCase
{
    use RefreshDatabase;

    private function headers(int $userId, string $role): array
    {
        return [
            'X-Internal-Key' => config('services.internal.key'),
            'X-User-Id' => (string) $userId,
            'X-User-Role' => $role,
        ];
    }

    public function test_worker_can_start_and_finish_todays_mission(): void
    {
        $today = Carbon::today()->toDateString();

        $reservation = Reservation::create([
            'client_id' => 2,
            'trade_id' => 3,
            'nombre_ouvriers' => 1,
            'date_debut' => $today,
            'date_fin' => $today,
            'adresse' => 'Casablanca',
            'montant' => 550,
            'statut' => 'affectee',
            'paye' => 0,
        ]);

        $assignment = Assignment::create([
            'reservation_id' => $reservation->id,
            'worker_id' => 1,
            'date_mission' => $today,
            'statut' => 'planifiee',
        ]);

        Http::fake([
            'http://127.0.0.1:8002/api/internal/workers/by-user/5' => Http::response([
                'success' => true,
                'data' => ['worker' => ['id' => 1, 'user_id' => 5, 'nom' => 'Hassan Benali', 'metier' => 'Électricien']],
            ], 200),
            'http://127.0.0.1:8002/api/internal/trades/batch' => Http::response([
                'success' => true,
                'data' => ['trades' => ['3' => ['id' => 3, 'nom' => 'Électricien']]],
            ], 200),
            'http://127.0.0.1:8001/api/internal/users/batch' => Http::response([
                'success' => true,
                'data' => ['users' => ['2' => ['id' => 2, 'nom' => 'Client Test', 'telephone' => '0611111111']]],
            ], 200),
        ]);

        $this->withHeaders($this->headers(5, 'ouvrier'))
            ->getJson('/api/worker/planning')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.missions');

        $this->withHeaders($this->headers(5, 'ouvrier'))
            ->postJson("/api/assignments/{$assignment->id}/start")
            ->assertStatus(200)
            ->assertJsonPath('data.missions.0.statut', 'en_cours');

        $this->assertSame('en_cours', $reservation->fresh()->statut);

        $this->withHeaders($this->headers(5, 'ouvrier'))
            ->postJson("/api/assignments/{$assignment->id}/finish")
            ->assertStatus(200)
            ->assertJsonPath('data.missions.0.statut', 'terminee');

        $this->assertSame('terminee', $reservation->fresh()->statut);
    }

    public function test_admin_can_create_toggle_and_delete_ads(): void
    {
        $create = $this->withHeaders($this->headers(1, 'admin'))
            ->postJson('/api/ads', [
                'titre' => 'Promo Chantier',
                'emplacement' => 'haut',
                'date_debut' => '2026-12-01',
                'date_fin' => '2026-12-31',
            ]);

        $create->assertStatus(201)->assertJsonPath('data.ad.titre', 'Promo Chantier');
        $adId = $create->json('data.ad.id');

        $this->withHeaders($this->headers(1, 'admin'))
            ->putJson("/api/ads/{$adId}/toggle")
            ->assertStatus(200)
            ->assertJsonPath('data.ad.actif', false);

        $this->withHeaders($this->headers(1, 'admin'))
            ->deleteJson("/api/ads/{$adId}")
            ->assertStatus(200);
    }
}
