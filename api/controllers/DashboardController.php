<?php
/**
 * Contrôleur des statistiques d'accueil (public) et tableau de bord (admin).
 */

class DashboardController
{
    public static function home(): void
    {
        $pdo = Database::getConnection();
        $tradeModel = new Trade($pdo);
        $trades = $tradeModel->getAll();

        $totalReservations = (int)$pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
        $ouvriersActifs = (int)$pdo->query("SELECT COUNT(*) FROM workers WHERE statut = 'actif'")->fetchColumn();
        $metiersCount = count($trades);

        $avgNote = $pdo->query('SELECT AVG(note) FROM reviews')->fetchColumn();
        $satisfaction = $avgNote ? (int)round(((float)$avgNote / 5) * 100) : 98;

        Response::success([
            'trades' => $trades,
            'stats'  => [
                'reservations' => $totalReservations,
                'ouvriers'     => $ouvriersActifs,
                'metiers'      => $metiersCount,
                'satisfaction' => $satisfaction,
            ],
        ]);
    }

    public static function adminDashboard(): void
    {
        Auth::requireRole('admin');
        $pdo = Database::getConnection();

        $total = (int)$pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
        $enAttente = (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE statut = 'en_attente'")->fetchColumn();
        $enMission = (int)$pdo->query('SELECT COUNT(DISTINCT worker_id) FROM assignments WHERE date_mission = CURDATE()')->fetchColumn();
        $dispo = (int)$pdo->query(
            "SELECT COUNT(*) FROM workers w
             JOIN users u ON u.id = w.user_id
             WHERE w.statut = 'actif' AND u.statut = 'actif'
               AND w.id NOT IN (SELECT worker_id FROM assignments WHERE date_mission = CURDATE())
               AND w.id NOT IN (SELECT worker_id FROM absences WHERE date_absence = CURDATE())"
        )->fetchColumn();
        $absJour = (int)$pdo->query('SELECT COUNT(*) FROM absences WHERE date_absence = CURDATE()')->fetchColumn();
        $aRemplacer = (int)$pdo->query("SELECT COUNT(*) FROM assignments WHERE statut = 'a_remplacer'")->fetchColumn();
        $clients = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();

        $caMois = (float)$pdo->query(
            'SELECT COALESCE(SUM(montant), 0) FROM reservations
             WHERE paye = 1 AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())'
        )->fetchColumn();

        $salNet = (float)$pdo->query(
            'SELECT COALESCE(SUM(salaire_net), 0) FROM salaries
             WHERE mois = MONTH(CURDATE()) AND annee = YEAR(CURDATE())'
        )->fetchColumn();

        $salRet = (float)$pdo->query(
            'SELECT COALESCE(SUM(retenues), 0) FROM salaries
             WHERE mois = MONTH(CURDATE()) AND annee = YEAR(CURDATE())'
        )->fetchColumn();

        Response::success([
            'stats' => [
                'total'       => $total,
                'en_attente'  => $enAttente,
                'en_mission'  => $enMission,
                'dispo'       => $dispo,
                'abs_jour'    => $absJour,
                'a_remplacer' => $aRemplacer,
                'clients'     => $clients,
                'ca_mois'     => $caMois,
                'sal_net'     => $salNet,
                'sal_ret'     => $salRet,
            ],
        ]);
    }
}
