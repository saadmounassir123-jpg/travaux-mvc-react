<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Services\AuthClient;
use App\Services\WorkerClient;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanningController extends Controller
{
    public function __construct(
        private readonly AuthClient $authClient,
        private readonly WorkerClient $workerClient
    ) {}

    public function adminIndex(Request $request): JsonResponse
    {
        $mois = (int) $request->query('mois', date('n'));
        $annee = (int) $request->query('annee', date('Y'));

        if ($mois < 1 || $mois > 12 || $annee < 2000 || $annee > 2100) {
            return ApiResponse::error('Mois ou année invalide.', 422);
        }

        $assignments = Assignment::with('reservation')
            ->whereMonth('date_mission', $mois)
            ->whereYear('date_mission', $annee)
            ->orderBy('date_mission')
            ->get();

        $workers = $this->workerClient->getWorkersBatch($assignments->pluck('worker_id')->unique()->values()->all());
        $clients = $this->authClient->getUsersBatch(
            $assignments->pluck('reservation.client_id')->filter()->unique()->values()->all()
        );

        $missions = $assignments->map(function (Assignment $a) use ($workers, $clients) {
            $w = $workers[(string) $a->worker_id] ?? $workers[$a->worker_id] ?? null;
            $c = $a->reservation
                ? ($clients[(string) $a->reservation->client_id] ?? $clients[$a->reservation->client_id] ?? null)
                : null;

            return [
                'id' => (int) $a->id,
                'date_mission' => $a->date_mission->toDateString(),
                'reservation_id' => (int) $a->reservation_id,
                'statut' => $a->statut,
                'remplace' => (int) $a->remplace,
                'ouvrier' => $w['nom'] ?? '',
                'metier' => $w['metier'] ?? '',
                'client_nom' => $c['nom'] ?? '',
            ];
        })->sortBy([['date_mission', 'asc'], ['ouvrier', 'asc']])->values();

        return ApiResponse::success(['missions' => $missions]);
    }

    public function workerIndex(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $worker = $this->workerClient->getWorkerByUser((int) ($user['id'] ?? 0));
        if (! $worker) {
            return ApiResponse::error('Profil ouvrier introuvable.', 404);
        }

        return ApiResponse::success([
            'worker' => $worker,
            'missions' => $this->getWorkerMissions((int) $worker['id']),
        ]);
    }

    public function startMission(Request $request, int $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $worker = $this->workerClient->getWorkerByUser((int) ($user['id'] ?? 0));
        if (! $worker) {
            return ApiResponse::error('Profil ouvrier introuvable.', 404);
        }

        $mission = Assignment::with('reservation')
            ->where('id', $id)
            ->where('worker_id', (int) $worker['id'])
            ->first();

        if (! $mission) {
            return ApiResponse::error('Mission introuvable.', 404);
        }

        if ($mission->date_mission->toDateString() !== Carbon::today()->toDateString()) {
            return ApiResponse::error('Vous ne pouvez démarrer une mission que le jour prévu.', 422);
        }

        if ($mission->statut !== 'planifiee') {
            return ApiResponse::error('Cette mission ne peut pas être démarrée.', 422);
        }

        $mission->update(['statut' => 'en_cours']);
        $mission->reservation?->syncStatusFromAssignments();

        return ApiResponse::success(
            ['missions' => $this->getWorkerMissions((int) $worker['id'])],
            'Mission démarrée.'
        );
    }

    public function finishMission(Request $request, int $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $worker = $this->workerClient->getWorkerByUser((int) ($user['id'] ?? 0));
        if (! $worker) {
            return ApiResponse::error('Profil ouvrier introuvable.', 404);
        }

        $mission = Assignment::with('reservation')
            ->where('id', $id)
            ->where('worker_id', (int) $worker['id'])
            ->first();

        if (! $mission) {
            return ApiResponse::error('Mission introuvable.', 404);
        }

        if ($mission->statut !== 'en_cours') {
            return ApiResponse::error('Seule une mission en cours peut être terminée.', 422);
        }

        $mission->update(['statut' => 'terminee']);
        $mission->reservation?->syncStatusFromAssignments();

        return ApiResponse::success(
            ['missions' => $this->getWorkerMissions((int) $worker['id'])],
            'Mission terminée. Bon travail !'
        );
    }

    private function getWorkerMissions(int $workerId): array
    {
        $assignments = Assignment::with('reservation')
            ->where('worker_id', $workerId)
            ->orderByDesc('date_mission')
            ->orderByDesc('id')
            ->get();

        $trades = $this->workerClient->getTradesBatch();
        $clients = $this->authClient->getUsersBatch(
            $assignments->pluck('reservation.client_id')->filter()->unique()->values()->all()
        );

        return $assignments->map(function (Assignment $a) use ($trades, $clients) {
            $res = $a->reservation;
            $client = $res ? ($clients[(string) $res->client_id] ?? $clients[$res->client_id] ?? null) : null;
            $trade = $res ? ($trades[(string) $res->trade_id] ?? $trades[$res->trade_id] ?? null) : null;

            return [
                'id' => (int) $a->id,
                'reservation_id' => (int) $a->reservation_id,
                'date_mission' => $a->date_mission->toDateString(),
                'statut' => $a->statut,
                'remplace' => (int) $a->remplace,
                'adresse' => $res?->adresse ?? '',
                'description' => $res?->description ?? '',
                'client_nom' => $client['nom'] ?? '',
                'client_tel' => $client['telephone'] ?? '',
                'metier' => $trade['nom'] ?? '',
            ];
        })->values()->all();
    }
}
