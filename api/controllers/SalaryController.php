<?php
/**
 * Contrôleur des salaires (admin & ouvrier).
 */

class SalaryController
{
    public static function adminIndex(): void
    {
        Auth::requireRole('admin');
        $mois = (int)($_GET['mois'] ?? date('n'));
        $annee = (int)($_GET['annee'] ?? date('Y'));

        if ($mois < 1 || $mois > 12 || $annee < 2000 || $annee > 2100) {
            Response::error('Mois ou année invalide.', 422);
        }

        $model = new Salary();
        Response::success(['salaries' => $model->getByPeriod($mois, $annee)]);
    }

    public static function generate(): void
    {
        Auth::requireRole('admin');
        $body = Validator::getJsonBody();
        $mois = (int)($body['mois'] ?? date('n'));
        $annee = (int)($body['annee'] ?? date('Y'));

        if ($mois < 1 || $mois > 12 || $annee < 2000 || $annee > 2100) {
            Response::error('Mois ou année invalide.', 422);
        }

        $model = new Salary();
        $count = $model->generateForPeriod($mois, $annee);
        Response::success(
            ['salaries' => $model->getByPeriod($mois, $annee)],
            "$count fiche(s) de paie générée(s) / recalculée(s)."
        );
    }

    public static function markPaid(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $model = new Salary();
        $salary = $model->findById($id);
        if (!$salary) {
            Response::error('Fiche de paie introuvable.', 404);
        }

        $model->markPaid($id);
        Response::success(
            ['salaries' => $model->getByPeriod((int)$salary['mois'], (int)$salary['annee'])],
            'Fiche de paie marquée comme payée.'
        );
    }

    public static function workerIndex(): void
    {
        $user = Auth::requireRole('ouvrier');
        $workerModel = new Worker();
        $worker = $workerModel->findByUserId($user['id']);
        if (!$worker) {
            Response::error('Profil ouvrier introuvable.', 404);
        }

        $salaryModel = new Salary();
        Response::success([
            'worker'   => $worker,
            'salaries' => $salaryModel->getByWorker((int)$worker['id']),
        ]);
    }
}
