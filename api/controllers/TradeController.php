<?php
/**
 * Contrôleur des métiers (trades).
 */

class TradeController
{
    public static function index(): void
    {
        $model = new Trade();
        Response::success(['trades' => $model->getAll()]);
    }

    public static function store(): void
    {
        Auth::requireRole('admin');
        $body = Validator::getJsonBody();
        $nom = Validator::cleanString($body['nom'] ?? '', 100);
        $tarif = (float)($body['tarif_journalier'] ?? 0);

        if ($nom === '' || $tarif <= 0) {
            Response::error('Nom du métier et tarif journalier valide (> 0) obligatoires.', 422);
        }

        $model = new Trade();
        if ($model->nameExists($nom)) {
            Response::error('Ce métier existe déjà.', 422);
        }

        $id = $model->create($nom, round($tarif, 2));
        Response::success(['trade' => $model->findById($id)], 'Métier ajouté avec succès.', 201);
    }

    public static function update(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $model = new Trade();
        $trade = $model->findById($id);
        if (!$trade) {
            Response::error('Métier introuvable.', 404);
        }

        $body = Validator::getJsonBody();
        $nom = Validator::cleanString($body['nom'] ?? '', 100);
        $tarif = (float)($body['tarif_journalier'] ?? 0);

        if ($nom === '' || $tarif <= 0) {
            Response::error('Nom du métier et tarif journalier valide (> 0) obligatoires.', 422);
        }
        if ($model->nameExists($nom, $id)) {
            Response::error('Un autre métier porte déjà ce nom.', 422);
        }

        $model->update($id, $nom, round($tarif, 2));
        Response::success(['trade' => $model->findById($id)], 'Métier mis à jour avec succès.');
    }

    public static function destroy(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $model = new Trade();
        if (!$model->findById($id)) {
            Response::error('Métier introuvable.', 404);
        }

        if ($model->hasDependencies($id)) {
            Response::error('Impossible de supprimer ce métier : des ouvriers ou réservations y sont associés.', 422);
        }

        $model->delete($id);
        Response::success(null, 'Métier supprimé avec succès.');
    }
}
