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
     * @param  list<int>  $ids
     * @return array<int|string, array<string, mixed>>
     */
    public function getUsersBatch(array $ids): array
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($clean === []) {
            return [];
        }

        try {
            $response = $this->client()->post('/api/internal/users/batch', ['ids' => $clean]);
            if (! $response->successful()) {
                return [];
            }

            return (array) $response->json('data.users', []);
        } catch (\Throwable) {
            return [];
        }
    }
}
