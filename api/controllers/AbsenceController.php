<?php
/**
 * Contrôleur des absences et remplacements (admin & ouvrier).
 */

class AbsenceController
{
    public static function adminIndex(): void
    {
        Auth::requireRole('admin');
        $model = new Absence();
        Response::success(['absences' => $model->getAllAdmin()]);
    }

    public static function validateAbsence(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $model = new Absence();
        if (!$model->findById($id)) {
            Response::error('Absence introuvable.', 404);
        }

        $model->validate($id);
        Response::success(['absences' => $model->getAllAdmin()], 'Absence validée (justifiée, aucune retenue).');
    }

    public static function refuseAbsence(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $model = new Absence();
        $absence = $model->findById($id);
        if (!$absence) {
            Response::error('Absence introuvable.', 404);
        }

        $retenue = round((float)$absence['salaire_mensuel'] / 30, 2);
        $model->refuse($id, $retenue);
        Response::success(['absences' => $model->getAllAdmin()], 'Absence refusée (non justifiée, retenue appliquée).');
    }

    public static function replace(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $body = Validator::getJsonBody();
        $remplacantId = (int)($body['remplacant_id'] ?? 0);

        $absModel = new Absence();
        $absence = $absModel->findById($id);
        if (!$absence) {
            Response::error('Absence introuvable.', 404);
        }
        if (empty($absence['assignment_id']) || $absence['mission_statut'] !== 'a_remplacer') {
            Response::error('Cette absence n\'a pas de mission à remplacer.', 422);
        }
        if (!empty($absence['remplacant_id'])) {
            Response::error('Un remplaçant a déjà été affecté.', 422);
        }

        $workerModel = new Worker();
        $candidats = $workerModel->getAvailableReplacement(
            (int)$absence['trade_id'],
            $absence['date_absence'],
            (int)$absence['worker_id']
        );
        $candidatIds = array_map(static fn($c) => (int)$c['id'], $candidats);

        if (!in_array($remplacantId, $candidatIds, true)) {
            Response::error('Cet ouvrier n\'est pas disponible pour effectuer ce remplacement.', 422);
        }

        $absModel->replaceMission($id, (int)$absence['assignment_id'], $remplacantId);
        Response::success(['absences' => $absModel->getAllAdmin()], 'Ouvrier remplaçant affecté avec succès.');
    }

    public static function workerIndex(): void
    {
        $user = Auth::requireRole('ouvrier');
        $workerModel = new Worker();
        $worker = $workerModel->findByUserId($user['id']);
        if (!$worker) {
            Response::error('Profil ouvrier introuvable.', 404);
        }

        $absModel = new Absence();
        Response::success(['absences' => $absModel->getByWorker((int)$worker['id'])]);
    }

    public static function workerStore(): void
    {
        $user = Auth::requireRole('ouvrier');
        $workerModel = new Worker();
        $worker = $workerModel->findByUserId($user['id']);
        if (!$worker) {
            Response::error('Profil ouvrier introuvable.', 404);
        }

        $body = Validator::getJsonBody();
        $date = Validator::cleanString($body['date_absence'] ?? '', 10);
        $motif = Validator::cleanString($body['motif'] ?? '', 255);

        if (!Validator::isValidDate($date)) {
            Response::error('Date d\'absence invalide.', 422);
        }
        if ($date < date('Y-m-d')) {
            Response::error('Vous ne pouvez pas déclarer une absence pour une date passée.', 422);
        }

        $absModel = new Absence();
        if ($absModel->existsForWorkerDate((int)$worker['id'], $date)) {
            Response::error('Une absence est déjà déclarée pour cette date.', 422);
        }

        $absModel->createByWorker((int)$worker['id'], $date, $motif);
        Response::success(
            ['absences' => $absModel->getByWorker((int)$worker['id'])],
            'Absence déclarée. Elle est en attente de validation par l\'administrateur.',
            201
        );
    }
}
