<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class AuthClient
{
    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.auth.url'), '/'))
            ->acceptJson()
            ->timeout(15)
            ->withHeaders([
                'X-Internal-Key' => (string) config('services.internal.key'),
            ]);
    }

    public function verifyToken(string $bearerToken): ?array
    {
        try {
            $response = Http::baseUrl(rtrim((string) config('services.auth.url'), '/'))
                ->acceptJson()
                ->timeout(15)
                ->withToken($bearerToken)
                ->get('/api/auth/me');

            if (! $response->successful()) {
                return null;
            }

            return $response->json('data.user');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{ok: bool, status: int, message?: string, user?: array}
     */
    public function createWorkerUser(array $payload): array
    {
        try {
            $response = $this->client()->post('/api/internal/users/worker', $payload);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'status' => $response->status(),
                    'message' => $response->json('message') ?? 'Impossible de créer le compte utilisateur.',
                ];
            }

            return [
                'ok' => true,
                'status' => $response->status(),
                'user' => $response->json('data.user'),
            ];
        } catch (\Throwable) {
            return [
                'ok' => false,
                'status' => 503,
                'message' => 'Service d\'authentification indisponible.',
            ];
        }
    }

    /**
     * @return array{ok: bool, status: int, message?: string}
     */
    public function updateWorkerUser(int $userId, array $payload): array
    {
        try {
            $response = $this->client()->put("/api/internal/users/{$userId}/worker", $payload);

            return [
                'ok' => $response->successful(),
                'status' => $response->status(),
                'message' => $response->json('message') ?? '',
            ];
        } catch (\Throwable) {
            return [
                'ok' => false,
                'status' => 503,
                'message' => 'Service d\'authentification indisponible.',
            ];
        }
    }

    public function deleteWorkerUser(int $userId): bool
    {
        try {
            $response = $this->client()->delete("/api/internal/users/{$userId}");

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }
}
