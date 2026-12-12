<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class ProxyController extends Controller
{
    public function auth(Request $request): Response
    {
        return $this->forward($request, 'auth');
    }

    public function worker(Request $request): Response
    {
        return $this->forward($request, 'worker');
    }

    public function reservation(Request $request): Response
    {
        return $this->forward($request, 'reservation');
    }

    private function forward(Request $request, string $serviceKey): Response
    {
        $baseUrl = rtrim((string) config("services.{$serviceKey}.url"), '/');
        $targetPath = '/'.ltrim($request->path(), '/');
        $queryString = $request->getQueryString();
        if ($queryString !== null && $queryString !== '') {
            $targetPath .= '?'.$queryString;
        }

        $headers = [
            'Accept' => 'application/json',
            'X-Internal-Key' => (string) config('services.internal.key'),
        ];

        $user = $request->attributes->get('auth_user');
        if (is_array($user)) {
            $headers['X-User-Id'] = (string) ($user['id'] ?? '');
            $headers['X-User-Role'] = (string) ($user['role'] ?? '');
            $headers['X-User-Email'] = (string) ($user['email'] ?? '');
            $headers['X-User-Nom'] = (string) ($user['nom'] ?? '');
            $headers['X-User-Statut'] = (string) ($user['statut'] ?? 'actif');
        }

        if ($token = $request->bearerToken()) {
            $headers['Authorization'] = 'Bearer '.$token;
        }

        try {
            $pending = Http::baseUrl($baseUrl)->timeout(10)->withHeaders($headers);
            $method = strtoupper($request->method());

            if ($request->allFiles() !== []) {
                foreach ($request->allFiles() as $field => $file) {
                    if ($file && $file->isValid()) {
                        $pending = $pending->attach(
                            $field,
                            file_get_contents($file->getRealPath()),
                            $file->getClientOriginalName()
                        );
                    }
                }
                $downstream = $pending->post($targetPath, $request->except(array_keys($request->allFiles())));
            } elseif (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                $downstream = $pending->send($method, $targetPath, ['json' => $request->all()]);
            } else {
                $downstream = $pending->get($targetPath);
            }
        } catch (\Throwable) {
            return ApiResponse::error("Service {$serviceKey} temporairement indisponible.", 503);
        }

        $contentType = (string) ($downstream->header('Content-Type') ?: 'application/json');

        return response($downstream->body(), $downstream->status())
            ->header('Content-Type', $contentType);
    }
}
