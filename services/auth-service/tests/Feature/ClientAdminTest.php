<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ClientAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_list_and_toggle_clients(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = User::factory()->create(['role' => 'client', 'statut' => 'actif']);
        $otherClient = User::factory()->create(['role' => 'client', 'statut' => 'suspendu']);

        $clientToken = $client->createToken('test')->plainTextToken;
        $adminToken = $admin->createToken('test')->plainTextToken;

        $this->withToken($clientToken)
            ->getJson('/api/clients')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        Auth::forgetGuards();

        $this->withToken($adminToken)
            ->getJson('/api/clients')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data.clients');

        $this->withToken($adminToken)
            ->putJson("/api/clients/{$client->id}/toggle-status")
            ->assertStatus(200)
            ->assertJsonPath('data.client.statut', 'suspendu');

        $this->assertSame('suspendu', $client->fresh()->statut);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $client->id]);
        $this->assertSame('suspendu', $otherClient->statut);
    }

    public function test_internal_endpoints_require_internal_key_and_manage_worker_users(): void
    {
        $this->postJson('/api/internal/users/worker', [])
            ->assertStatus(403);

        $headers = ['X-Internal-Key' => config('services.internal.key')];

        $create = $this->withHeaders($headers)->postJson('/api/internal/users/worker', [
            'nom' => 'Ouvrier Test',
            'email' => 'ouvrier.new@test.com',
            'telephone' => '0611112222',
            'password' => 'ouvrier123',
            'statut' => 'actif',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('data.user.role', 'ouvrier');

        $userId = $create->json('data.user.id');

        $this->withHeaders($headers)->putJson("/api/internal/users/{$userId}/worker", [
            'nom' => 'Ouvrier Maj',
            'telephone' => '0699887766',
            'statut' => 'suspendu',
        ])->assertStatus(200)
            ->assertJsonPath('data.user.nom', 'Ouvrier Maj')
            ->assertJsonPath('data.user.statut', 'suspendu');

        $this->withHeaders($headers)->getJson("/api/internal/users/{$userId}")
            ->assertStatus(200)
            ->assertJsonPath('data.user.email', 'ouvrier.new@test.com');

        $this->withHeaders($headers)->deleteJson("/api/internal/users/{$userId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }
}
