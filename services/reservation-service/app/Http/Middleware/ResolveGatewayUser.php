<?php

namespace App\Http\Middleware;

use App\Services\AuthClient;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveGatewayUser
{
    public function __construct(private readonly AuthClient $authClient) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $this->extractUser($request);

        if (! $user) {
            return ApiResponse::error('Authentification requise. Veuillez vous connecter.', 401);
        }

        if ($roles !== [] && ! in_array($user['role'], $roles, true)) {
            return ApiResponse::error('Accès refusé : vous n\'avez pas les droits nécessaires.', 403);
        }

        $request->attributes->set('auth_user', $user);

        return $next($request);
    }

    private function extractUser(Request $request): ?array
    {
        $internalKey = (string) config('services.internal.key');
        $providedKey = (string) $request->header('X-Internal-Key', '');

        if ($internalKey !== '' && hash_equals($internalKey, $providedKey) && $request->hasHeader('X-User-Id')) {
            return [
                'id' => (int) $request->header('X-User-Id'),
                'role' => (string) $request->header('X-User-Role', ''),
                'email' => (string) $request->header('X-User-Email', ''),
                'nom' => (string) $request->header('X-User-Nom', ''),
                'statut' => (string) $request->header('X-User-Statut', 'actif'),
            ];
        }

        $token = $request->bearerToken();
        if (! $token) {
            return null;
        }

        return $this->authClient->verifyToken($token);
    }
}
