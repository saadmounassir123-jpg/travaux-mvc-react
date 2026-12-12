<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class DashboardController extends Controller
{
    public function home(): JsonResponse
    {
        $headers = ['X-Internal-Key' => (string) config('services.internal.key')];

        try {
            $workerRes = Http::baseUrl(rtrim((string) config('services.worker.url'), '/'))
                ->acceptJson()
                ->timeout(15)
                ->withHeaders($headers)
                ->get('/api/internal/stats/home');

            $resRes = Http::baseUrl(rtrim((string) config('services.reservation.url'), '/'))
                ->acceptJson()
                ->timeout(15)
                ->withHeaders($headers)
                ->get('/api/internal/stats/home');
        } catch (\Throwable) {
            return ApiResponse::error('Impossible de charger les statistiques d\'accueil.', 503);
        }

        if (! $workerRes->successful() || ! $resRes->successful()) {
            return ApiResponse::error('Erreur lors de l\'agrégation des données d\'accueil.', 502);
        }

        return ApiResponse::success([
            'trades' => $workerRes->json('data.trades', []),
            'stats' => [
                'reservations' => (int) $resRes->json('data.reservations', 0),
                'ouvriers' => (int) $workerRes->json('data.ouvriers', 0),
                'metiers' => (int) $workerRes->json('data.metiers', 0),
                'satisfaction' => (int) $resRes->json('data.satisfaction', 98),
            ],
        ]);
    }

    public function adminDashboard(): JsonResponse
    {
        $headers = ['X-Internal-Key' => (string) config('services.internal.key')];

        try {
            $resRes = Http::baseUrl(rtrim((string) config('services.reservation.url'), '/'))
                ->acceptJson()
                ->timeout(15)
                ->withHeaders($headers)
                ->get('/api/internal/stats/admin');

            $busyIds = (array) $resRes->json('data.busy_today_ids', []);

            $workerRes = Http::baseUrl(rtrim((string) config('services.worker.url'), '/'))
                ->acceptJson()
                ->timeout(15)
                ->withHeaders($headers)
                ->get('/api/internal/stats/admin', [
                    'busy_today_ids' => implode(',', $busyIds),
                ]);

            $authRes = Http::baseUrl(rtrim((string) config('services.auth.url'), '/'))
                ->acceptJson()
                ->timeout(15)
                ->withHeaders($headers)
                ->get('/api/internal/stats/clients');
        } catch (\Throwable) {
            return ApiResponse::error('Impossible de joindre un ou plusieurs microservices.', 503);
        }

        if (! $resRes->successful() || ! $workerRes->successful() || ! $authRes->successful()) {
            return ApiResponse::error('Erreur lors de l\'agrégation du tableau de bord.', 502);
        }

        return ApiResponse::success([
            'stats' => [
                'total' => (int) $resRes->json('data.total', 0),
                'en_attente' => (int) $resRes->json('data.en_attente', 0),
                'en_mission' => (int) $resRes->json('data.en_mission', 0),
                'dispo' => (int) $workerRes->json('data.dispo', 0),
                'abs_jour' => (int) $workerRes->json('data.abs_jour', 0),
                'a_remplacer' => (int) $resRes->json('data.a_remplacer', 0),
                'clients' => (int) $authRes->json('data.clients', 0),
                'ca_mois' => (float) $resRes->json('data.ca_mois', 0),
                'sal_net' => (float) $workerRes->json('data.sal_net', 0),
                'sal_ret' => (float) $workerRes->json('data.sal_ret', 0),
            ],
        ]);
    }
}
