<?php

namespace Tests\Feature;

use App\Models\Trade;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TradeWorkerTest extends TestCase
{
    use RefreshDatabase;

    private function adminHeaders(): array
    {
        return [
            'X-Internal-Key' => config('services.internal.key'),
            'X-User-Id' => '1',
            'X-User-Role' => 'admin',
            'X-User-Email' => 'admin@test.com',
            'X-User-Nom' => 'Admin',
        ];
    }

    public function test_public_can_list_trades_with_active_worker_count(): void
    {
        $trade = Trade::create(['nom' => 'Plombier', 'tarif_journalier' => 500]);
        Worker::create([
            'user_id' => 10,
            'trade_id' => $trade->id,
            'nom' => 'Youssef',
            'email' => 'youssef@test.com',
            'salaire_mensuel' => 4200,
            'statut' => 'actif',
        ]);
        Worker::create([
            'user_id' => 11,
            'trade_id' => $trade->id,
            'nom' => 'Rachid',
            'email' => 'rachid@test.com',
            'salaire_mensuel' => 3800,
            'statut' => 'inactif',
        ]);

        $this->getJson('/api/trades')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.trades.0.nom', 'Plombier')
            ->assertJsonPath('data.trades.0.workers', 1);
    }

    public function test_admin_can_crud_trades_and_workers_with_interservice_sync(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/api/internal/users/worker' => Http::response([
                'success' => true,
                'data' => ['user' => ['id' => 99, 'nom' => 'Ali', 'email' => 'ali@test.com', 'role' => 'ouvrier']],
            ], 201),
            'http://127.0.0.1:8001/api/internal/users/99/worker' => Http::response(['success' => true], 200),
            'http://127.0.0.1:8001/api/internal/users/99' => Http::response(['success' => true], 200),
            'http://127.0.0.1:8003/api/internal/workers/*/has-active-assignments' => Http::response([
                'success' => true,
                'data' => ['has_active' => false],
            ], 200),
            'http://127.0.0.1:8003/api/internal/trades/*/has-reservations' => Http::response([
                'success' => true,
                'data' => ['has_reservations' => false],
            ], 200),
        ]);

        $tradeRes = $this->withHeaders($this->adminHeaders())
            ->postJson('/api/trades', ['nom' => 'Menuisier', 'tarif_journalier' => 450]);

        $tradeRes->assertStatus(201)->assertJsonPath('data.trade.nom', 'Menuisier');
        $tradeId = $tradeRes->json('data.trade.id');

        $workerRes = $this->withHeaders($this->adminHeaders())
            ->postJson('/api/workers', [
                'nom' => 'Ali',
                'email' => 'ali@test.com',
                'telephone' => '0612345678',
                'password' => 'ouvrier123',
                'trade_id' => $tradeId,
                'salaire_mensuel' => 4000,
                'specialites' => 'Portes et fenêtres',
                'statut' => 'actif',
            ]);

        $workerRes->assertStatus(201)
            ->assertJsonPath('data.worker.user_id', 99)
            ->assertJsonPath('data.worker.metier', 'Menuisier');

        $workerId = $workerRes->json('data.worker.id');

        $this->withHeaders($this->adminHeaders())
            ->putJson("/api/workers/{$workerId}", [
                'nom' => 'Ali Modifié',
                'telephone' => '0699999999',
                'trade_id' => $tradeId,
                'salaire_mensuel' => 4500,
                'statut' => 'actif',
            ])->assertStatus(200)
            ->assertJsonPath('data.worker.nom', 'Ali Modifié');

        $this->withHeaders($this->adminHeaders())
            ->deleteJson("/api/workers/{$workerId}")
            ->assertStatus(200);

        $this->withHeaders($this->adminHeaders())
            ->deleteJson("/api/trades/{$tradeId}")
            ->assertStatus(200);
    }

    public function test_non_admin_cannot_create_worker(): void
    {
        $this->withHeaders([
            'X-Internal-Key' => config('services.internal.key'),
            'X-User-Id' => '2',
            'X-User-Role' => 'client',
        ])->postJson('/api/workers', [])->assertStatus(403);
    }
}
