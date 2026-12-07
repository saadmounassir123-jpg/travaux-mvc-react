<?php
/**
 * Point d'entrée unique de l'API REST PHP natif (/api/...).
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Response.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Validator.php';
require_once __DIR__ . '/core/Router.php';

// Modèles
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/Trade.php';
require_once __DIR__ . '/models/Worker.php';
require_once __DIR__ . '/models/Reservation.php';
require_once __DIR__ . '/models/Assignment.php';
require_once __DIR__ . '/models/Absence.php';
require_once __DIR__ . '/models/Salary.php';
require_once __DIR__ . '/models/Ad.php';

// Contrôleurs
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/TradeController.php';
require_once __DIR__ . '/controllers/WorkerController.php';
require_once __DIR__ . '/controllers/ClientController.php';
require_once __DIR__ . '/controllers/ReservationController.php';
require_once __DIR__ . '/controllers/PlanningController.php';
require_once __DIR__ . '/controllers/AbsenceController.php';
require_once __DIR__ . '/controllers/SalaryController.php';
require_once __DIR__ . '/controllers/AdController.php';

Response::sendCorsHeaders();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

set_exception_handler(function (Throwable $e): void {
    error_log('[LocaOuvriers API] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    Response::error('Une erreur interne est survenue côté serveur.', 500);
});

$router = new Router();

// Authentification & Profil
$router->post('/auth/login', [AuthController::class, 'login']);
$router->post('/auth/register', [AuthController::class, 'register']);
$router->post('/auth/logout', [AuthController::class, 'logout']);
$router->get('/auth/me', [AuthController::class, 'me']);
$router->put('/auth/profile', [AuthController::class, 'updateProfile']);

// Accueil & Tableau de bord admin
$router->get('/home', [DashboardController::class, 'home']);
$router->get('/admin/dashboard', [DashboardController::class, 'adminDashboard']);

// Métiers
$router->get('/trades', [TradeController::class, 'index']);
$router->post('/trades', [TradeController::class, 'store']);
$router->put('/trades/{id}', [TradeController::class, 'update']);
$router->delete('/trades/{id}', [TradeController::class, 'destroy']);

// Ouvriers
$router->get('/workers', [WorkerController::class, 'index']);
$router->get('/workers/{id}', [WorkerController::class, 'show']);
$router->post('/workers', [WorkerController::class, 'store']);
$router->put('/workers/{id}', [WorkerController::class, 'update']);
$router->delete('/workers/{id}', [WorkerController::class, 'destroy']);

// Clients
$router->get('/clients', [ClientController::class, 'index']);
$router->put('/clients/{id}/toggle-status', [ClientController::class, 'toggleStatus']);

// Réservations
$router->get('/reservations', [ReservationController::class, 'index']);
$router->get('/reservations/{id}', [ReservationController::class, 'show']);
$router->post('/reservations', [ReservationController::class, 'store']);
$router->put('/reservations/{id}', [ReservationController::class, 'update']);
$router->post('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);
$router->post('/reservations/{id}/accept', [ReservationController::class, 'accept']);
$router->post('/reservations/{id}/refuse', [ReservationController::class, 'refuse']);
$router->post('/reservations/{id}/payment', [ReservationController::class, 'payment']);
$router->post('/reservations/{id}/assign', [ReservationController::class, 'assign']);

// Planning & Missions ouvrier
$router->get('/planning', [PlanningController::class, 'adminIndex']);
$router->get('/worker/planning', [PlanningController::class, 'workerIndex']);
$router->post('/assignments/{id}/start', [PlanningController::class, 'startMission']);
$router->post('/assignments/{id}/finish', [PlanningController::class, 'finishMission']);

// Absences & Remplacements
$router->get('/absences', [AbsenceController::class, 'adminIndex']);
$router->post('/absences/{id}/validate', [AbsenceController::class, 'validateAbsence']);
$router->post('/absences/{id}/refuse', [AbsenceController::class, 'refuseAbsence']);
$router->post('/absences/{id}/replace', [AbsenceController::class, 'replace']);
$router->get('/worker/absences', [AbsenceController::class, 'workerIndex']);
$router->post('/worker/absences', [AbsenceController::class, 'workerStore']);

// Salaires
$router->get('/salaries', [SalaryController::class, 'adminIndex']);
$router->post('/salaries/generate', [SalaryController::class, 'generate']);
$router->post('/salaries/{id}/pay', [SalaryController::class, 'markPaid']);
$router->get('/worker/salaries', [SalaryController::class, 'workerIndex']);

// Publicités
$router->get('/ads', [AdController::class, 'index']);
$router->post('/ads', [AdController::class, 'store']);
$router->put('/ads/{id}/toggle', [AdController::class, 'toggle']);
$router->delete('/ads/{id}', [AdController::class, 'destroy']);

$router->dispatch();
