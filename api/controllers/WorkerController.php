<?php
/**
 * Contrôleur des ouvriers (admin).
 */

class WorkerController
{
    public static function index(): void
    {
        Auth::requireRole('admin');
        $model = new Worker();
        Response::success(['workers' => $model->getAll()]);
    }

    public static function show(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $model = new Worker();
        $worker = $model->findById($id);
        if (!$worker) {
            Response::error('Ouvrier introuvable.', 404);
        }
        Response::success(['worker' => $worker]);
    }

    public static function store(): void
    {
        Auth::requireRole('admin');
        $body = Validator::getJsonBody();

        $nom = Validator::cleanString($body['nom'] ?? '', 100);
        $email = Validator::cleanString($body['email'] ?? '', 150);
        $telephone = Validator::cleanString($body['telephone'] ?? '', 30);
        $password = (string)($body['password'] ?? '');
        $tradeId = (int)($body['trade_id'] ?? 0);
        $salaire = (float)($body['salaire_mensuel'] ?? 0);
        $specialites = Validator::cleanString($body['specialites'] ?? '', 255);
        $statut = in_array(($body['statut'] ?? 'actif'), ['actif', 'inactif'], true) ? $body['statut'] : 'actif';

        if ($nom === '' || !Validator::isValidEmail($email)) {
            Response::error('Nom complet et adresse email valide obligatoires.', 422);
        }
        if (mb_strlen($password) < 6) {
            Response::error('Le mot de passe doit contenir au moins 6 caractères.', 422);
        }
        if ($salaire <= 0) {
            Response::error('Le salaire mensuel doit être supérieur à 0.', 422);
        }

        $tradeModel = new Trade();
        if (!$tradeModel->findById($tradeId)) {
            Response::error('Métier sélectionné invalide.', 422);
        }

        $userModel = new User();
        if ($userModel->emailExists($email)) {
            Response::error('Cet email est déjà utilisé.', 422);
        }

        $workerModel = new Worker();
        $id = $workerModel->create([
            'nom'             => $nom,
            'email'           => $email,
            'telephone'       => $telephone,
            'password'        => $password,
            'trade_id'        => $tradeId,
            'salaire_mensuel' => round($salaire, 2),
            'specialites'     => $specialites,
            'statut'          => $statut,
        ]);

        Response::success(['worker' => $workerModel->findById($id)], 'Ouvrier ajouté avec succès.', 201);
    }

    public static function update(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $workerModel = new Worker();
        $existing = $workerModel->findById($id);
        if (!$existing) {
            Response::error('Ouvrier introuvable.', 404);
        }

        $body = Validator::getJsonBody();
        $nom = Validator::cleanString($body['nom'] ?? '', 100);
        $telephone = Validator::cleanString($body['telephone'] ?? '', 30);
        $password = (string)($body['password'] ?? '');
        $tradeId = (int)($body['trade_id'] ?? 0);
        $salaire = (float)($body['salaire_mensuel'] ?? 0);
        $specialites = Validator::cleanString($body['specialites'] ?? '', 255);
        $statut = in_array(($body['statut'] ?? $existing['statut']), ['actif', 'inactif'], true)
            ? ($body['statut'] ?? $existing['statut'])
            : $existing['statut'];

        if ($nom === '' || $salaire <= 0) {
            Response::error('Nom complet et salaire mensuel valide obligatoires.', 422);
        }
        if ($password !== '' && mb_strlen($password) < 6) {
            Response::error('Le nouveau mot de passe doit contenir au moins 6 caractères.', 422);
        }

        $tradeModel = new Trade();
        if (!$tradeModel->findById($tradeId)) {
            Response::error('Métier sélectionné invalide.', 422);
        }

        $workerModel->update($id, (int)$existing['user_id'], [
            'nom'             => $nom,
            'telephone'       => $telephone,
            'password'        => $password,
            'trade_id'        => $tradeId,
            'salaire_mensuel' => round($salaire, 2),
            'specialites'     => $specialites,
            'statut'          => $statut,
        ]);

        Response::success(['worker' => $workerModel->findById($id)], 'Ouvrier mis à jour avec succès.');
    }

    public static function destroy(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $workerModel = new Worker();
        $existing = $workerModel->findById($id);
        if (!$existing) {
            Response::error('Ouvrier introuvable.', 404);
        }

        if ($workerModel->hasActiveAssignments($id)) {
            Response::error('Impossible de supprimer cet ouvrier : il a des missions planifiées ou en cours.', 422);
        }

        $workerModel->deleteByUserId((int)$existing['user_id']);
        Response::success(null, 'Ouvrier supprimé avec succès.');
    }
}
