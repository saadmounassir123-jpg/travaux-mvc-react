<?php
/**
 * Contrôleur des réservations (client & admin).
 */

class ReservationController
{
    public static function index(): void
    {
        $user = Auth::requireRole(['client', 'admin']);
        $model = new Reservation();

        if ($user['role'] === 'client') {
            $reservations = $model->getAll(null, $user['id']);
        } else {
            $statut = Validator::cleanString($_GET['statut'] ?? '', 30);
            $allowedStatuts = ['en_attente', 'acceptee', 'affectee', 'en_cours', 'terminee', 'refusee', 'annulee'];
            if ($statut !== '' && !in_array($statut, $allowedStatuts, true)) {
                Response::error('Filtre de statut invalide.', 422);
            }
            $reservations = $model->getAll($statut !== '' ? $statut : null, null);
        }

        Response::success(['reservations' => $reservations]);
    }

    public static function show(array $params): void
    {
        $user = Auth::requireRole(['client', 'admin']);
        $id = (int)($params['id'] ?? 0);

        $resModel = new Reservation();
        $reservation = $resModel->findById($id);
        if (!$reservation) {
            Response::error('Réservation introuvable.', 404);
        }

        if ($user['role'] === 'client' && (int)$reservation['client_id'] !== $user['id']) {
            Response::error('Accès refusé à cette réservation.', 403);
        }

        $assignModel = new Assignment();
        $missions = $assignModel->getByReservation($id);

        $availableWorkers = [];
        if (
            $user['role'] === 'admin'
            && in_array($reservation['statut'], ['acceptee', 'affectee'], true)
            && (int)$reservation['nb_affectes'] < (int)$reservation['nombre_ouvriers']
        ) {
            $workerModel = new Worker();
            $availableWorkers = $workerModel->getAvailableForPeriod(
                (int)$reservation['trade_id'],
                $reservation['date_debut'],
                $reservation['date_fin']
            );
        }

        Response::success([
            'reservation'       => $reservation,
            'missions'          => $missions,
            'available_workers' => $availableWorkers,
        ]);
    }

    public static function store(): void
    {
        $user = Auth::requireRole('client');
        $body = Validator::getJsonBody();

        $tradeId = (int)($body['trade_id'] ?? 0);
        $nb = (int)($body['nombre_ouvriers'] ?? 1);
        $dateDebut = Validator::cleanString($body['date_debut'] ?? '', 10);
        $dateFin = Validator::cleanString($body['date_fin'] ?? '', 10);
        $adresse = Validator::cleanString($body['adresse'] ?? '', 255);
        $description = Validator::cleanString($body['description'] ?? '', 2000);

        $tradeModel = new Trade();
        $trade = $tradeModel->findById($tradeId);
        $today = date('Y-m-d');

        if (!$trade) {
            Response::error('Veuillez choisir un métier valide.', 422);
        }
        if ($nb < 1 || $nb > 20) {
            Response::error('Le nombre d\'ouvriers doit être compris entre 1 et 20.', 422);
        }
        if ($adresse === '') {
            Response::error('L\'adresse du lieu de travail est obligatoire.', 422);
        }
        if (!Validator::isValidDate($dateDebut) || !Validator::isValidDate($dateFin)) {
            Response::error('Les dates fournies sont invalides.', 422);
        }
        if ($dateDebut < $today) {
            Response::error('La date de début ne peut pas être dans le passé.', 422);
        }
        if ($dateFin < $dateDebut) {
            Response::error('La date de fin doit être postérieure ou égale à la date de début.', 422);
        }

        $dates = Validator::datesBetween($dateDebut, $dateFin);
        $jours = count($dates);
        if ($jours > 31) {
            Response::error('La durée maximale d\'une réservation est de 31 jours.', 422);
        }

        $workerModel = new Worker();
        $libres = count($workerModel->getAvailableForPeriod($tradeId, $dateDebut, $dateFin));
        if ($libres < $nb) {
            Response::error("Seulement $libres ouvrier(s) disponible(s) sur cette période pour ce métier.", 422);
        }

        // Calcul serveur : tarif journalier × nombre de jours × nombre d'ouvriers
        $montant = round((float)$trade['tarif_journalier'] * $jours * $nb, 2);

        $resModel = new Reservation();
        $id = $resModel->create([
            'client_id'       => $user['id'],
            'trade_id'        => $tradeId,
            'nombre_ouvriers' => $nb,
            'date_debut'      => $dateDebut,
            'date_fin'        => $dateFin,
            'adresse'         => $adresse,
            'description'     => $description,
            'montant'         => $montant,
        ]);

        Response::success(
            ['reservation' => $resModel->findById($id)],
            'Réservation envoyée ! L\'administrateur va la traiter.',
            201
        );
    }

    public static function update(array $params): void
    {
        $user = Auth::requireRole('client');
        $id = (int)($params['id'] ?? 0);

        $resModel = new Reservation();
        $existing = $resModel->findById($id);
        if (!$existing) {
            Response::error('Réservation introuvable.', 404);
        }
        if ((int)$existing['client_id'] !== $user['id']) {
            Response::error('Accès refusé à cette réservation.', 403);
        }
        if ($existing['statut'] !== 'en_attente') {
            Response::error('Seule une réservation en attente peut être modifiée.', 422);
        }

        $body = Validator::getJsonBody();
        $tradeId = (int)($body['trade_id'] ?? $existing['trade_id']);
        $nb = (int)($body['nombre_ouvriers'] ?? $existing['nombre_ouvriers']);
        $dateDebut = Validator::cleanString($body['date_debut'] ?? $existing['date_debut'], 10);
        $dateFin = Validator::cleanString($body['date_fin'] ?? $existing['date_fin'], 10);
        $adresse = Validator::cleanString($body['adresse'] ?? $existing['adresse'], 255);
        $description = Validator::cleanString($body['description'] ?? ($existing['description'] ?? ''), 2000);

        $tradeModel = new Trade();
        $trade = $tradeModel->findById($tradeId);
        if (!$trade || $nb < 1 || $nb > 20 || $adresse === '' || !Validator::isValidDate($dateDebut) || !Validator::isValidDate($dateFin)) {
            Response::error('Données de réservation invalides.', 422);
        }
        if ($dateDebut < date('Y-m-d') || $dateFin < $dateDebut) {
            Response::error('Période de dates incohérente.', 422);
        }

        $dates = Validator::datesBetween($dateDebut, $dateFin);
        $jours = count($dates);
        if ($jours > 31) {
            Response::error('La durée maximale d\'une réservation est de 31 jours.', 422);
        }

        $workerModel = new Worker();
        $libres = count($workerModel->getAvailableForPeriod($tradeId, $dateDebut, $dateFin));
        if ($libres < $nb) {
            Response::error("Seulement $libres ouvrier(s) disponible(s) sur cette période.", 422);
        }

        $montant = round((float)$trade['tarif_journalier'] * $jours * $nb, 2);
        $resModel->updatePending($id, [
            'trade_id'        => $tradeId,
            'nombre_ouvriers' => $nb,
            'date_debut'      => $dateDebut,
            'date_fin'        => $dateFin,
            'adresse'         => $adresse,
            'description'     => $description,
            'montant'         => $montant,
        ]);

        Response::success(['reservation' => $resModel->findById($id)], 'Réservation mise à jour.');
    }

    public static function cancel(array $params): void
    {
        $user = Auth::requireRole(['client', 'admin']);
        $id = (int)($params['id'] ?? 0);

        $resModel = new Reservation();
        $r = $resModel->findById($id);
        if (!$r) {
            Response::error('Réservation introuvable.', 404);
        }

        if ($user['role'] === 'client' && (int)$r['client_id'] !== $user['id']) {
            Response::error('Accès refusé à cette réservation.', 403);
        }

        $assignModel = new Assignment();
        $allowedStatuts = ['en_attente', 'acceptee', 'affectee'];
        if (!in_array($r['statut'], $allowedStatuts, true) || $assignModel->hasStartedForReservation($id)) {
            Response::error('Cette réservation ne peut plus être annulée car la mission a déjà commencé ou est terminée.', 422);
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $assignModel->deleteByReservation($id);
            $resModel->updateStatus($id, 'annulee');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        Response::success(['reservation' => $resModel->findById($id)], 'Réservation annulée.');
    }

    public static function accept(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $resModel = new Reservation();
        $r = $resModel->findById($id);
        if (!$r) {
            Response::error('Réservation introuvable.', 404);
        }
        if ($r['statut'] !== 'en_attente') {
            Response::error('Seule une réservation en attente peut être acceptée.', 422);
        }

        $resModel->updateStatus($id, 'acceptee');
        Response::success(['reservation' => $resModel->findById($id)], 'Réservation acceptée. Vous pouvez affecter un ouvrier.');
    }

    public static function refuse(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $resModel = new Reservation();
        $r = $resModel->findById($id);
        if (!$r) {
            Response::error('Réservation introuvable.', 404);
        }
        if ($r['statut'] !== 'en_attente') {
            Response::error('Seule une réservation en attente peut être refusée.', 422);
        }

        $resModel->updateStatus($id, 'refusee');
        Response::success(['reservation' => $resModel->findById($id)], 'Réservation refusée.');
    }

    public static function payment(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $resModel = new Reservation();
        $r = $resModel->findById($id);
        if (!$r) {
            Response::error('Réservation introuvable.', 404);
        }

        $body = Validator::getJsonBody();
        $paye = isset($body['paye']) ? (int)(bool)$body['paye'] : ($r['paye'] ? 0 : 1);

        if ($paye === 1 && in_array($r['statut'], ['refusee', 'annulee'], true)) {
            Response::error('Impossible de marquer comme payée une réservation refusée ou annulée.', 422);
        }

        $resModel->updatePayment($id, $paye);
        Response::success(
            ['reservation' => $resModel->findById($id)],
            $paye ? 'Réservation marquée comme payée.' : 'Paiement retiré.'
        );
    }

    public static function assign(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $body = Validator::getJsonBody();
        $workerId = (int)($body['worker_id'] ?? 0);

        $resModel = new Reservation();
        $r = $resModel->findById($id);
        if (!$r) {
            Response::error('Réservation introuvable.', 404);
        }
        if (!in_array($r['statut'], ['acceptee', 'affectee'], true)) {
            Response::error('La réservation doit être acceptée avant d\'affecter un ouvrier.', 422);
        }

        $assignModel = new Assignment();
        $dejaAffectes = $assignModel->countDistinctWorkersForReservation($id);
        if ($dejaAffectes >= (int)$r['nombre_ouvriers']) {
            Response::error('Tous les ouvriers demandés sont déjà affectés.', 422);
        }

        $workerModel = new Worker();
        $worker = $workerModel->findById($workerId);
        if (!$worker || $worker['statut'] !== 'actif') {
            Response::error('Ouvrier introuvable ou inactif.', 422);
        }
        if ((int)$worker['trade_id'] !== (int)$r['trade_id']) {
            Response::error('Cet ouvrier n\'appartient pas au métier demandé.', 422);
        }
        if ($assignModel->isWorkerAlreadyAssignedInReservation($id, $workerId)) {
            Response::error('Cet ouvrier est déjà affecté à cette réservation.', 422);
        }

        // Règle métier : 1 mission max par jour pour un ouvrier
        $conflictDate = $assignModel->findConflictDate($workerId, $r['date_debut'], $r['date_fin']);
        if ($conflictDate !== null) {
            Response::error(
                "Conflit de planning : cet ouvrier a déjà une mission le $conflictDate.",
                422
            );
        }

        $absenceDate = $assignModel->findAbsenceDate($workerId, $r['date_debut'], $r['date_fin']);
        if ($absenceDate !== null) {
            Response::error(
                "Cet ouvrier a une absence enregistrée le $absenceDate.",
                422
            );
        }

        $dates = Validator::datesBetween($r['date_debut'], $r['date_fin']);
        $assignModel->assignWorkerToPeriod($id, $workerId, $dates, (int)$r['nombre_ouvriers']);

        Response::success(
            [
                'reservation'       => $resModel->findById($id),
                'missions'          => $assignModel->getByReservation($id),
                'available_workers' => $workerModel->getAvailableForPeriod((int)$r['trade_id'], $r['date_debut'], $r['date_fin']),
            ],
            'Ouvrier affecté avec succès.'
        );
    }
}
