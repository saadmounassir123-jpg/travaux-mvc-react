<?php
/**
 * Contrôleur du planning (admin et ouvrier) + pointage de mission.
 */

class PlanningController
{
    public static function adminIndex(): void
    {
        Auth::requireRole('admin');
        $mois = (int)($_GET['mois'] ?? date('n'));
        $annee = (int)($_GET['annee'] ?? date('Y'));

        if ($mois < 1 || $mois > 12 || $annee < 2000 || $annee > 2100) {
            Response::error('Mois ou année invalide.', 422);
        }

        $model = new Assignment();
        Response::success(['missions' => $model->getPlanningByMonth($mois, $annee)]);
    }

    public static function workerIndex(): void
    {
        $user = Auth::requireRole('ouvrier');
        $workerModel = new Worker();
        $worker = $workerModel->findByUserId($user['id']);
        if (!$worker) {
            Response::error('Profil ouvrier introuvable.', 404);
        }

        $assignModel = new Assignment();
        Response::success([
            'worker'   => $worker,
            'missions' => $assignModel->getByWorker((int)$worker['id']),
        ]);
    }

    public static function startMission(array $params): void
    {
        $user = Auth::requireRole('ouvrier');
        $id = (int)($params['id'] ?? 0);

        $workerModel = new Worker();
        $worker = $workerModel->findByUserId($user['id']);
        if (!$worker) {
            Response::error('Profil ouvrier introuvable.', 404);
        }

        $assignModel = new Assignment();
        $mission = $assignModel->findByIdAndWorker($id, (int)$worker['id']);
        if (!$mission) {
            Response::error('Mission introuvable.', 404);
        }

        $today = date('Y-m-d');
        if ($mission['date_mission'] !== $today) {
            Response::error('Vous ne pouvez démarrer une mission que le jour prévu.', 422);
        }
        if ($mission['statut'] !== 'planifiee') {
            Response::error('Cette mission ne peut pas être démarrée.', 422);
        }

        $assignModel->updateStatus($id, 'en_cours');
        $resModel = new Reservation();
        $resModel->syncStatusFromAssignments((int)$mission['reservation_id']);

        Response::success(['missions' => $assignModel->getByWorker((int)$worker['id'])], 'Mission démarrée.');
    }

    public static function finishMission(array $params): void
    {
        $user = Auth::requireRole('ouvrier');
        $id = (int)($params['id'] ?? 0);

        $workerModel = new Worker();
        $worker = $workerModel->findByUserId($user['id']);
        if (!$worker) {
            Response::error('Profil ouvrier introuvable.', 404);
        }

        $assignModel = new Assignment();
        $mission = $assignModel->findByIdAndWorker($id, (int)$worker['id']);
        if (!$mission) {
            Response::error('Mission introuvable.', 404);
        }

        if ($mission['statut'] !== 'en_cours') {
            Response::error('Seule une mission en cours peut être terminée.', 422);
        }

        $assignModel->updateStatus($id, 'terminee');
        $resModel = new Reservation();
        $resModel->syncStatusFromAssignments((int)$mission['reservation_id']);

        Response::success(['missions' => $assignModel->getByWorker((int)$worker['id'])], 'Mission terminée. Bon travail !');
    }
}
