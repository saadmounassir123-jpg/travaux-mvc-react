<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class GatewayAuthMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $token = $request->bearerToken();
        if (! $token) {
            return ApiResponse::error('Authentification requise. Veuillez vous connecter.', 401);
        }

        $authUrl = rtrim((string) config('services.auth.url'), '/');

        try {
            $response = Http::baseUrl($authUrl)
                ->acceptJson()
                ->timeout(15)
                ->withToken($token)
                ->get('/api/auth/me');
        } catch (\Throwable) {
            return ApiResponse::error('Service d\'authentification indisponible.', 503);
        }

        if (! $response->successful()) {
            $message = $response->json('message') ?? 'Authentification requise. Veuillez vous connecter.';

            return ApiResponse::error($message, $response->status());
        }

        $user = $response->json('data.user');
        if (! is_array($user) || empty($user['id'])) {
            return ApiResponse::error('Authentification requise. Veuillez vous connecter.', 401);
        }

        if ($roles !== [] && ! in_array($user['role'] ?? '', $roles, true)) {
            return ApiResponse::error('Accès refusé : vous n\'avez pas les droits nécessaires.', 403);
        }

        $request->attributes->set('auth_user', $user);

        return $next($request);
    }
}
