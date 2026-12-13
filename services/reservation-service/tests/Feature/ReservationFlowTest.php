<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReservationFlowTest extends TestCase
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

    private function fakeExternalServices(): void
    {
        Http::fake([
            'http://127.0.0.1:8002/api/internal/trades/2' => Http::response([
                'success' => true,
                'data' => ['trade' => ['id' => 2, 'nom' => 'Plombier', 'tarif_journalier' => 500.0]],
            ], 200),
            'http://127.0.0.1:8002/api/internal/trades/batch' => Http::response([
                'success' => true,
                'data' => ['trades' => ['2' => ['id' => 2, 'nom' => 'Plombier', 'tarif_journalier' => '500.00']]],
            ], 200),
            'http://127.0.0.1:8002/api/internal/workers/available*' => Http::response([
                'success' => true,
                'data' => ['workers' => [['id' => 2, 'nom' => 'Youssef Idrissi']]],
            ], 200),
            'http://127.0.0.1:8002/api/internal/workers/2' => Http::response([
                'success' => true,
                'data' => ['worker' => ['id' => 2, 'trade_id' => 2, 'nom' => 'Youssef Idrissi', 'statut' => 'actif']],
            ], 200),
            'http://127.0.0.1:8002/api/internal/workers/batch' => Http::response([
                'success' => true,
                'data' => ['workers' => ['2' => ['id' => 2, 'nom' => 'Youssef Idrissi', 'metier' => 'Plombier']]],
            ], 200),
            'http://127.0.0.1:8002/api/internal/absences/check*' => Http::response([
                'success' => true,
                'data' => ['date_absence' => null],
            ], 200),
            'http://127.0.0.1:8001/api/internal/users/batch' => Http::response([
                'success' => true,
                'data' => ['users' => ['2' => ['id' => 2, 'nom' => 'Client Test', 'telephone' => '0611111111']]],
            ], 200),
        ]);
    }

    public function test_client_creates_reservation_and_admin_accepts_pays_and_assigns(): void
    {
        $this->fakeExternalServices();

        $start = Carbon::today()->addDays(1)->toDateString();
        $end = Carbon::today()->addDays(2)->toDateString();

        $createRes = $this->withHeaders($this->headers(2, 'client'))
            ->postJson('/api/reservations', [
                'trade_id' => 2,
                'nombre_ouvriers' => 1,
                'date_debut' => $start,
                'date_fin' => $end,
                'adresse' => '12 rue Mohammed V',
                'description' => 'Fuite cuisine',
            ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.reservation.montant', '1000.00')
            ->assertJsonPath('data.reservation.statut', 'en_attente');

        $resId = $createRes->json('data.reservation.id');

        $this->withHeaders($this->headers(1, 'admin'))
            ->postJson("/api/reservations/{$resId}/accept")
            ->assertStatus(200)
            ->assertJsonPath('data.reservation.statut', 'acceptee');

        $this->withHeaders($this->headers(1, 'admin'))
            ->postJson("/api/reservations/{$resId}/payment", ['paye' => true])
            ->assertStatus(200)
            ->assertJsonPath('data.reservation.paye', 1);

        $this->withHeaders($this->headers(1, 'admin'))
            ->postJson("/api/reservations/{$resId}/assign", ['worker_id' => 2])
            ->assertStatus(200)
            ->assertJsonPath('data.reservation.statut', 'affectee')
            ->assertJsonCount(2, 'data.missions');
    }

    public function test_client_cannot_view_other_clients_reservation_and_can_cancel_pending(): void
    {
        $this->fakeExternalServices();

        $start = Carbon::today()->addDays(3)->toDateString();
        $createRes = $this->withHeaders($this->headers(2, 'client'))
            ->postJson('/api/reservations', [
                'trade_id' => 2,
                'nombre_ouvriers' => 1,
                'date_debut' => $start,
                'date_fin' => $start,
                'adresse' => 'Casablanca',
            ]);

        $resId = $createRes->json('data.reservation.id');

        $this->withHeaders($this->headers(3, 'client'))
            ->getJson("/api/reservations/{$resId}")
            ->assertStatus(403);

        $this->withHeaders($this->headers(2, 'client'))
            ->postJson("/api/reservations/{$resId}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('data.reservation.statut', 'annulee');
    }
}
