<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_register_and_receive_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'nom' => 'Sara Bennani',
            'email' => 'sara@test.com',
            'telephone' => '0612345678',
            'adresse' => 'Casablanca',
            'password' => 'secret123',
            'password2' => 'secret123',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'sara@test.com')
            ->assertJsonPath('data.user.role', 'client')
            ->assertJsonStructure(['data' => ['user', 'token']]);

        $this->assertDatabaseHas('users', [
            'email' => 'sara@test.com',
            'role' => 'client',
            'statut' => 'actif',
        ]);
    }

    public function test_register_rejects_duplicate_email_or_mismatched_passwords(): void
    {
        User::factory()->create(['email' => 'dup@test.com']);

        $this->postJson('/api/auth/register', [
            'nom' => 'Dup',
            'email' => 'dup@test.com',
            'password' => 'secret123',
            'password2' => 'secret123',
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->postJson('/api/auth/register', [
            'nom' => 'Other',
            'email' => 'other@test.com',
            'password' => 'secret123',
            'password2' => 'different',
        ])->assertStatus(422)->assertJsonPath('success', false);
    }

    public function test_login_returns_token_for_valid_credentials_and_blocks_suspended(): void
    {
        User::factory()->create([
            'email' => 'actif@test.com',
            'mot_de_passe' => Hash::make('client123'),
            'role' => 'client',
            'statut' => 'actif',
        ]);

        User::factory()->create([
            'email' => 'suspendu@test.com',
            'mot_de_passe' => Hash::make('client123'),
            'role' => 'client',
            'statut' => 'suspendu',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'actif@test.com',
            'password' => 'wrong',
        ])->assertStatus(401)->assertJsonPath('success', false);

        $this->postJson('/api/auth/login', [
            'email' => 'suspendu@test.com',
            'password' => 'client123',
        ])->assertStatus(403)->assertJsonPath('success', false);

        $this->postJson('/api/auth/login', [
            'email' => 'actif@test.com',
            'password' => 'client123',
        ])->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'actif@test.com')
            ->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_me_profile_and_logout_flow(): void
    {
        $user = User::factory()->create([
            'nom' => 'Client Original',
            'email' => 'client@test.com',
            'mot_de_passe' => Hash::make('client123'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'client@test.com',
            'password' => 'client123',
        ]);

        $token = $login->json('data.token');

        $this->getJson('/api/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('success', false);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.user.email', 'client@test.com');

        $this->withToken($token)
            ->putJson('/api/profile', [
                'nom' => 'Client Modifié',
                'telephone' => '0699999999',
                'adresse' => 'Rabat',
                'password' => 'newpass123',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.user.nom', 'Client Modifié')
            ->assertJsonPath('data.user.adresse', 'Rabat');

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->mot_de_passe));

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
