<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAndRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Authentification requise. Veuillez vous connecter.', 401);
        }

        if ($user->statut !== 'actif') {
            $user->tokens()->delete();

            return ApiResponse::error('Votre compte est suspendu. Contactez l\'administrateur.', 403);
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            return ApiResponse::error('Accès refusé : vous n\'avez pas les droits nécessaires.', 403);
        }

        return $next($request);
    }
}
