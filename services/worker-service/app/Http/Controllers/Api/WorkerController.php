<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trade;
use App\Models\Worker;
use App\Services\AuthClient;
use App\Services\ReservationClient;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkerController extends Controller
{
    public function __construct(
        private readonly AuthClient $authClient,
        private readonly ReservationClient $reservationClient
    ) {}

    public function index(): JsonResponse
    {
        $workers = Worker::with('trade')
            ->orderBy('nom')
            ->get()
            ->map(fn (Worker $w) => $w->toApiArray())
            ->values();

        return ApiResponse::success(['workers' => $workers]);
    }

    public function show(int $id): JsonResponse
    {
        $worker = Worker::with('trade')->find($id);
        if (! $worker) {
            return ApiResponse::error('Ouvrier introuvable.', 404);
        }

        return ApiResponse::success(['worker' => $worker->toApiArray()]);
    }

    public function store(Request $request): JsonResponse
    {
        $nom = trim(strip_tags((string) $request->input('nom', '')));
        $email = trim((string) $request->input('email', ''));
        $telephone = trim(strip_tags((string) $request->input('telephone', '')));
        $password = (string) $request->input('password', '');
        $tradeId = (int) $request->input('trade_id', 0);
        $salaire = (float) $request->input('salaire_mensuel', 0);
        $specialites = trim(strip_tags((string) $request->input('specialites', '')));
        $statut = in_array($request->input('statut', 'actif'), ['actif', 'inactif'], true)
            ? (string) $request->input('statut', 'actif')
            : 'actif';

        if ($nom === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ApiResponse::error('Nom complet et adresse email valide obligatoires.', 422);
        }
        if (mb_strlen($password) < 6) {
            return ApiResponse::error('Le mot de passe doit contenir au moins 6 caractères.', 422);
        }
        if ($salaire <= 0) {
            return ApiResponse::error('Le salaire mensuel doit être supérieur à 0.', 422);
        }
        if (! Trade::find($tradeId)) {
            return ApiResponse::error('Métier sélectionné invalide.', 422);
        }

        $authResult = $this->authClient->createWorkerUser([
            'nom' => mb_substr($nom, 0, 100),
            'email' => mb_substr($email, 0, 150),
            'telephone' => mb_substr($telephone, 0, 30),
            'password' => $password,
            'statut' => $statut === 'inactif' ? 'suspendu' : 'actif',
        ]);

        if (! $authResult['ok']) {
            return ApiResponse::error(
                $authResult['message'] ?? 'Impossible de créer le compte utilisateur.',
                $authResult['status'] >= 400 ? $authResult['status'] : 422
            );
        }

        $userId = (int) ($authResult['user']['id'] ?? 0);

        try {
            $worker = Worker::create([
                'user_id' => $userId,
                'trade_id' => $tradeId,
                'nom' => mb_substr($nom, 0, 100),
                'email' => mb_substr($email, 0, 150),
                'telephone' => mb_substr($telephone, 0, 30),
                'specialites' => mb_substr($specialites, 0, 255),
                'salaire_mensuel' => round($salaire, 2),
                'statut' => $statut,
            ]);
            $worker->load('trade');
        } catch (\Throwable $e) {
            $this->authClient->deleteWorkerUser($userId);
            throw $e;
        }

        return ApiResponse::success(['worker' => $worker->toApiArray()], 'Ouvrier ajouté avec succès.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $worker = Worker::with('trade')->find($id);
        if (! $worker) {
            return ApiResponse::error('Ouvrier introuvable.', 404);
        }

        $nom = trim(strip_tags((string) $request->input('nom', '')));
        $telephone = trim(strip_tags((string) $request->input('telephone', '')));
        $password = (string) $request->input('password', '');
        $tradeId = (int) $request->input('trade_id', 0);
        $salaire = (float) $request->input('salaire_mensuel', 0);
        $specialites = trim(strip_tags((string) $request->input('specialites', '')));
        $statut = in_array($request->input('statut', $worker->statut), ['actif', 'inactif'], true)
            ? (string) $request->input('statut', $worker->statut)
            : $worker->statut;

        if ($nom === '' || $salaire <= 0) {
            return ApiResponse::error('Nom complet et salaire mensuel valide obligatoires.', 422);
        }
        if ($password !== '' && mb_strlen($password) < 6) {
            return ApiResponse::error('Le nouveau mot de passe doit contenir au moins 6 caractères.', 422);
        }
        if (! Trade::find($tradeId)) {
            return ApiResponse::error('Métier sélectionné invalide.', 422);
        }

        $userPayload = [
            'nom' => mb_substr($nom, 0, 100),
            'telephone' => mb_substr($telephone, 0, 30),
            'statut' => $statut === 'inactif' ? 'suspendu' : 'actif',
        ];
        if ($password !== '') {
            $userPayload['password'] = $password;
        }

        $authResult = $this->authClient->updateWorkerUser((int) $worker->user_id, $userPayload);
        if (! $authResult['ok']) {
            return ApiResponse::error(
                $authResult['message'] ?: 'Impossible de synchroniser le compte ouvrier.',
                $authResult['status'] >= 400 ? $authResult['status'] : 502
            );
        }

        $worker->update([
            'nom' => mb_substr($nom, 0, 100),
            'telephone' => mb_substr($telephone, 0, 30),
            'trade_id' => $tradeId,
            'specialites' => mb_substr($specialites, 0, 255),
            'salaire_mensuel' => round($salaire, 2),
            'statut' => $statut,
        ]);
        $worker->load('trade');

        return ApiResponse::success(['worker' => $worker->toApiArray()], 'Ouvrier mis à jour avec succès.');
    }

    public function destroy(int $id): JsonResponse
    {
        $worker = Worker::find($id);
        if (! $worker) {
            return ApiResponse::error('Ouvrier introuvable.', 404);
        }

        if ($this->reservationClient->hasActiveAssignments($id)) {
            return ApiResponse::error('Impossible de supprimer cet ouvrier : il a des missions planifiées ou en cours.', 422);
        }

        $userId = (int) $worker->user_id;
        $worker->delete();
        $this->authClient->deleteWorkerUser($userId);

        return ApiResponse::success(null, 'Ouvrier supprimé avec succès.');
    }
}
