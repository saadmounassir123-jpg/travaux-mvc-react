<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ClientController extends Controller
{
    public function index(): JsonResponse
    {
        $clients = User::where('role', 'client')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (User $u) => [
                'id' => (int) $u->id,
                'nom' => $u->nom,
                'email' => $u->email,
                'telephone' => $u->telephone ?? '',
                'adresse' => $u->adresse ?? '',
                'statut' => $u->statut,
                'created_at' => $u->created_at?->toDateTimeString(),
            ])
            ->values();

        return ApiResponse::success(['clients' => $clients]);
    }

    public function toggleStatus(int $id): JsonResponse
    {
        $client = User::where('id', $id)->where('role', 'client')->first();

        if (! $client) {
            return ApiResponse::error('Client introuvable.', 404);
        }

        $client->statut = $client->statut === 'actif' ? 'suspendu' : 'actif';
        $client->save();

        if ($client->statut === 'suspendu') {
            $client->tokens()->delete();
        }

        $msg = $client->statut === 'suspendu'
            ? 'Compte client suspendu.'
            : 'Compte client réactivé.';

        return ApiResponse::success([
            'client' => [
                'id' => (int) $client->id,
                'nom' => $client->nom,
                'email' => $client->email,
                'telephone' => $client->telephone ?? '',
                'adresse' => $client->adresse ?? '',
                'statut' => $client->statut,
                'created_at' => $client->created_at?->toDateTimeString(),
            ],
        ], $msg);
    }
}
