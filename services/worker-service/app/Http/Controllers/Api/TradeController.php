<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trade;
use App\Services\ReservationClient;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TradeController extends Controller
{
    public function index(): JsonResponse
    {
        $trades = Trade::withCount(['workers as workers' => fn ($q) => $q->where('statut', 'actif')])
            ->orderBy('nom')
            ->get()
            ->map(fn (Trade $t) => [
                'id' => (int) $t->id,
                'nom' => $t->nom,
                'tarif_journalier' => number_format((float) $t->tarif_journalier, 2, '.', ''),
                'workers' => (int) $t->workers,
            ])
            ->values();

        return ApiResponse::success(['trades' => $trades]);
    }

    public function store(Request $request): JsonResponse
    {
        $nom = trim(strip_tags((string) $request->input('nom', '')));
        $tarif = (float) $request->input('tarif_journalier', 0);

        if ($nom === '' || $tarif <= 0) {
            return ApiResponse::error('Nom du métier et tarif journalier valide (> 0) obligatoires.', 422);
        }

        if (Trade::whereRaw('LOWER(nom) = LOWER(?)', [$nom])->exists()) {
            return ApiResponse::error('Ce métier existe déjà.', 422);
        }

        $trade = Trade::create([
            'nom' => mb_substr($nom, 0, 100),
            'tarif_journalier' => round($tarif, 2),
        ]);

        return ApiResponse::success([
            'trade' => [
                'id' => (int) $trade->id,
                'nom' => $trade->nom,
                'tarif_journalier' => number_format((float) $trade->tarif_journalier, 2, '.', ''),
            ],
        ], 'Métier ajouté avec succès.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $trade = Trade::find($id);
        if (! $trade) {
            return ApiResponse::error('Métier introuvable.', 404);
        }

        $nom = trim(strip_tags((string) $request->input('nom', '')));
        $tarif = (float) $request->input('tarif_journalier', 0);

        if ($nom === '' || $tarif <= 0) {
            return ApiResponse::error('Nom du métier et tarif journalier valide (> 0) obligatoires.', 422);
        }

        $duplicate = Trade::whereRaw('LOWER(nom) = LOWER(?)', [$nom])
            ->where('id', '!=', $id)
            ->exists();

        if ($duplicate) {
            return ApiResponse::error('Un autre métier porte déjà ce nom.', 422);
        }

        $trade->update([
            'nom' => mb_substr($nom, 0, 100),
            'tarif_journalier' => round($tarif, 2),
        ]);

        return ApiResponse::success([
            'trade' => [
                'id' => (int) $trade->id,
                'nom' => $trade->nom,
                'tarif_journalier' => number_format((float) $trade->tarif_journalier, 2, '.', ''),
            ],
        ], 'Métier mis à jour avec succès.');
    }

    public function destroy(int $id, ReservationClient $reservationClient): JsonResponse
    {
        $trade = Trade::find($id);
        if (! $trade) {
            return ApiResponse::error('Métier introuvable.', 404);
        }

        if ($trade->workers()->exists() || $reservationClient->hasReservationsForTrade($id)) {
            return ApiResponse::error('Impossible de supprimer ce métier : des ouvriers ou réservations y sont associés.', 422);
        }

        $trade->delete();

        return ApiResponse::success(null, 'Métier supprimé avec succès.');
    }
}
