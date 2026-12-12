<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyInternalKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.internal.key');
        $provided = (string) $request->header('X-Internal-Key', '');

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            return ApiResponse::error('Accès inter-services non autorisé.', 403);
        }

        return $next($request);
    }
}
