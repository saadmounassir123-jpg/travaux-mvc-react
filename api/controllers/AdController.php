<?php
/**
 * Contrôleur des publicités (admin).
 */

class AdController
{
    public static function index(): void
    {
        Auth::requireRole('admin');
        $model = new Ad();
        Response::success(['ads' => $model->getAll()]);
    }

    public static function store(): void
    {
        Auth::requireRole('admin');

        // Supporte multipart/form-data (upload image) ou JSON
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $isMultipart = str_contains($contentType, 'multipart/form-data');
        $body = $isMultipart ? $_POST : Validator::getJsonBody();

        $titre = Validator::cleanString($body['titre'] ?? '', 150);
        $emplacement = Validator::cleanString($body['emplacement'] ?? 'haut', 10);
        $dateDebut = Validator::cleanString($body['date_debut'] ?? '', 10);
        $dateFin = Validator::cleanString($body['date_fin'] ?? '', 10);

        if ($titre === '') {
            Response::error('Le titre de la publicité est obligatoire.', 422);
        }
        if (!in_array($emplacement, ['haut', 'cote', 'bas'], true)) {
            Response::error('Emplacement invalide.', 422);
        }
        if (!Validator::isValidDate($dateDebut) || !Validator::isValidDate($dateFin)) {
            Response::error('Dates invalides.', 422);
        }
        if ($dateFin < $dateDebut) {
            Response::error('La date de fin doit être postérieure ou égale à la date de début.', 422);
        }

        $imagePath = null;
        if (!empty($_FILES['image']['tmp_name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $maxSize = 2 * 1024 * 1024;
            if ($_FILES['image']['size'] > $maxSize) {
                Response::error('L\'image ne doit pas dépasser 2 Mo.', 422);
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['image']['tmp_name']);
            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($allowedMimes[$mime])) {
                Response::error('Format d\'image non supporté (JPG, PNG ou WEBP uniquement).', 422);
            }

            $uploadDir = __DIR__ . '/../uploads';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $filename = bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
            $target = $uploadDir . '/' . $filename;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                Response::error('Impossible d\'enregistrer l\'image.', 500);
            }
            $imagePath = '/api/uploads/' . $filename;
        }

        $model = new Ad();
        $id = $model->create([
            'titre'       => $titre,
            'image'       => $imagePath,
            'emplacement' => $emplacement,
            'date_debut'  => $dateDebut,
            'date_fin'    => $dateFin,
        ]);

        Response::success(['ad' => $model->findById($id)], 'Publicité ajoutée avec succès.', 201);
    }

    public static function toggle(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $model = new Ad();
        $updated = $model->toggle($id);
        if (!$updated) {
            Response::error('Publicité introuvable.', 404);
        }

        $msg = $updated['actif'] ? 'Publicité activée.' : 'Publicité désactivée.';
        Response::success(['ad' => $updated], $msg);
    }

    public static function destroy(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $model = new Ad();
        $ad = $model->findById($id);
        if (!$ad) {
            Response::error('Publicité introuvable.', 404);
        }

        if (!empty($ad['image'])) {
            $localFile = __DIR__ . '/../uploads/' . basename($ad['image']);
            if (is_file($localFile)) {
                @unlink($localFile);
            }
        }

        $model->delete($id);
        Response::success(null, 'Publicité supprimée avec succès.');
    }
}
