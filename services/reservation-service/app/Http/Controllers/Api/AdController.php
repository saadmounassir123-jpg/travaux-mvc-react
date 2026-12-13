<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdController extends Controller
{
    public function index(): JsonResponse
    {
        $ads = Ad::orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Ad $ad) => $ad->toApiArray())
            ->values();

        return ApiResponse::success(['ads' => $ads]);
    }

    public function store(Request $request): JsonResponse
    {
        $titre = mb_substr(trim(strip_tags((string) $request->input('titre', ''))), 0, 150);
        $emplacement = trim((string) $request->input('emplacement', 'haut'));
        $dateDebut = trim((string) $request->input('date_debut', ''));
        $dateFin = trim((string) $request->input('date_fin', ''));

        if ($titre === '') {
            return ApiResponse::error('Le titre de la publicité est obligatoire.', 422);
        }
        if (! in_array($emplacement, ['haut', 'cote', 'bas'], true)) {
            return ApiResponse::error('Emplacement invalide.', 422);
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateDebut) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFin)) {
            return ApiResponse::error('Dates invalides.', 422);
        }
        if ($dateFin < $dateDebut) {
            return ApiResponse::error('La date de fin doit être postérieure ou égale à la date de début.', 422);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            if (! $file->isValid()) {
                return ApiResponse::error('Impossible d\'enregistrer l\'image.', 422);
            }
            if ($file->getSize() > 2 * 1024 * 1024) {
                return ApiResponse::error('L\'image ne doit pas dépasser 2 Mo.', 422);
            }

            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = $file->getMimeType();
            if (! isset($allowed[$mime])) {
                return ApiResponse::error('Format d\'image non supporté (JPG, PNG ou WEBP uniquement).', 422);
            }

            $uploadDir = public_path('uploads');
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $filename = bin2hex(random_bytes(8)).'.'.$allowed[$mime];
            $file->move($uploadDir, $filename);
            $imagePath = '/api/uploads/'.$filename;
        }

        $ad = Ad::create([
            'titre' => $titre,
            'image' => $imagePath,
            'emplacement' => $emplacement,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'affichages' => 0,
            'actif' => true,
        ]);

        return ApiResponse::success(['ad' => $ad->toApiArray()], 'Publicité ajoutée avec succès.', 201);
    }

    public function toggle(int $id): JsonResponse
    {
        $ad = Ad::find($id);
        if (! $ad) {
            return ApiResponse::error('Publicité introuvable.', 404);
        }

        $ad->update(['actif' => ! $ad->actif]);

        return ApiResponse::success(
            ['ad' => $ad->fresh()->toApiArray()],
            $ad->actif ? 'Publicité activée.' : 'Publicité désactivée.'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $ad = Ad::find($id);
        if (! $ad) {
            return ApiResponse::error('Publicité introuvable.', 404);
        }

        if (! empty($ad->image)) {
            $localFile = public_path('uploads/'.basename($ad->image));
            if (is_file($localFile)) {
                @unlink($localFile);
            }
        }

        $ad->delete();

        return ApiResponse::success(null, 'Publicité supprimée avec succès.');
    }

    public function serveUpload(string $filename): BinaryFileResponse|JsonResponse
    {
        $safe = basename($filename);
        $path = public_path('uploads/'.$safe);
        if (! is_file($path)) {
            return ApiResponse::error('Fichier introuvable.', 404);
        }

        return response()->file($path);
    }
}
