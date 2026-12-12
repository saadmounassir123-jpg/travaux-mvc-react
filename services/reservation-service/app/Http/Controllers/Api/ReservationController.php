<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Reservation;
use App\Services\AuthClient;
use App\Services\WorkerClient;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    private const ALLOWED_STATUTS = [
        'en_attente',
        'acceptee',
        'affectee',
        'en_cours',
        'terminee',
        'refusee',
        'annulee',
    ];

    public function __construct(
        private readonly AuthClient $authClient,
        private readonly WorkerClient $workerClient
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $query = Reservation::withCount([
            'assignments as nb_affectes' => fn ($q) => $q->select(DB::raw('COUNT(DISTINCT worker_id)')),
        ])->orderByDesc('created_at')->orderByDesc('id');

        if ($user['role'] === 'client') {
            $query->where('client_id', (int) $user['id']);
        } else {
            $statut = trim((string) $request->query('statut', ''));
            if ($statut !== '' && ! in_array($statut, self::ALLOWED_STATUTS, true)) {
                return ApiResponse::error('Filtre de statut invalide.', 422);
            }
            if ($statut !== '') {
                $query->where('statut', $statut);
            }
        }

        $rows = $query->get();

        return ApiResponse::success([
            'reservations' => $this->enrichReservations($rows),
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $reservation = Reservation::withCount([
            'assignments as nb_affectes' => fn ($q) => $q->select(DB::raw('COUNT(DISTINCT worker_id)')),
        ])->find($id);

        if (! $reservation) {
            return ApiResponse::error('Réservation introuvable.', 404);
        }

        if ($user['role'] === 'client' && (int) $reservation->client_id !== (int) $user['id']) {
            return ApiResponse::error('Accès refusé à cette réservation.', 403);
        }

        $enriched = $this->enrichReservations(collect([$reservation]))->first();
        $missions = $this->formatReservationMissions($id);

        $availableWorkers = [];
        if (
            $user['role'] === 'admin'
            && in_array($reservation->statut, ['acceptee', 'affectee'], true)
            && (int) $reservation->nb_affectes < (int) $reservation->nombre_ouvriers
        ) {
            $availableWorkers = $this->availableWorkersForReservation($reservation);
        }

        return ApiResponse::success([
            'reservation' => $enriched,
            'missions' => $missions,
            'available_workers' => $availableWorkers,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $validated = $this->validatePayload($request);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $trade = $validated['trade'];
        $dates = $validated['dates'];
        $nb = $validated['nombre_ouvriers'];
        $dateDebut = $validated['date_debut'];
        $dateFin = $validated['date_fin'];

        $busyIds = Assignment::whereBetween('date_mission', [$dateDebut, $dateFin])
            ->pluck('worker_id')
            ->unique()
            ->values()
            ->all();

        $libres = count($this->workerClient->getAvailableWorkers($validated['trade_id'], $dateDebut, $dateFin, $busyIds));
        if ($libres < $nb) {
            return ApiResponse::error("Seulement {$libres} ouvrier(s) disponible(s) sur cette période pour ce métier.", 422);
        }

        $montant = round((float) $trade['tarif_journalier'] * count($dates) * $nb, 2);

        $reservation = Reservation::create([
            'client_id' => (int) $user['id'],
            'trade_id' => $validated['trade_id'],
            'nombre_ouvriers' => $nb,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'adresse' => $validated['adresse'],
            'description' => $validated['description'],
            'montant' => $montant,
        ]);

        return ApiResponse::success(
            ['reservation' => $this->loadEnrichedOne($reservation->id)],
            'Réservation envoyée ! L\'administrateur va la traiter.',
            201
        );
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $existing = Reservation::find($id);
        if (! $existing) {
            return ApiResponse::error('Réservation introuvable.', 404);
        }
        if ((int) $existing->client_id !== (int) $user['id']) {
            return ApiResponse::error('Accès refusé à cette réservation.', 403);
        }
        if ($existing->statut !== 'en_attente') {
            return ApiResponse::error('Seule une réservation en attente peut être modifiée.', 422);
        }

        $validated = $this->validatePayload($request, $existing);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $trade = $validated['trade'];
        $dates = $validated['dates'];
        $nb = $validated['nombre_ouvriers'];
        $dateDebut = $validated['date_debut'];
        $dateFin = $validated['date_fin'];

        $busyIds = Assignment::whereBetween('date_mission', [$dateDebut, $dateFin])
            ->pluck('worker_id')
            ->unique()
            ->values()
            ->all();

        $libres = count($this->workerClient->getAvailableWorkers($validated['trade_id'], $dateDebut, $dateFin, $busyIds));
        if ($libres < $nb) {
            return ApiResponse::error("Seulement {$libres} ouvrier(s) disponible(s) sur cette période.", 422);
        }

        $montant = round((float) $trade['tarif_journalier'] * count($dates) * $nb, 2);

        $existing->update([
            'trade_id' => $validated['trade_id'],
            'nombre_ouvriers' => $nb,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'adresse' => $validated['adresse'],
            'description' => $validated['description'],
            'montant' => $montant,
        ]);

        return ApiResponse::success(
            ['reservation' => $this->loadEnrichedOne($existing->id)],
            'Réservation mise à jour.'
        );
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $reservation = Reservation::find($id);
        if (! $reservation) {
            return ApiResponse::error('Réservation introuvable.', 404);
        }

        if ($user['role'] === 'client' && (int) $reservation->client_id !== (int) $user['id']) {
            return ApiResponse::error('Accès refusé à cette réservation.', 403);
        }

        $hasStarted = Assignment::where('reservation_id', $id)
            ->whereIn('statut', ['en_cours', 'terminee'])
            ->exists();

        if (! in_array($reservation->statut, ['en_attente', 'acceptee', 'affectee'], true) || $hasStarted) {
            return ApiResponse::error('Cette réservation ne peut plus être annulée car la mission a déjà commencé ou est terminée.', 422);
        }

        DB::transaction(function () use ($reservation): void {
            Assignment::where('reservation_id', $reservation->id)->delete();
            $reservation->update(['statut' => 'annulee']);
        });

        return ApiResponse::success(
            ['reservation' => $this->loadEnrichedOne($id)],
            'Réservation annulée.'
        );
    }

    public function accept(int $id): JsonResponse
    {
        $reservation = Reservation::find($id);
        if (! $reservation) {
            return ApiResponse::error('Réservation introuvable.', 404);
        }
        if ($reservation->statut !== 'en_attente') {
            return ApiResponse::error('Seule une réservation en attente peut être acceptée.', 422);
        }

        $reservation->update(['statut' => 'acceptee']);

        return ApiResponse::success(
            ['reservation' => $this->loadEnrichedOne($id)],
            'Réservation acceptée. Vous pouvez affecter un ouvrier.'
        );
    }

    public function refuse(int $id): JsonResponse
    {
        $reservation = Reservation::find($id);
        if (! $reservation) {
            return ApiResponse::error('Réservation introuvable.', 404);
        }
        if ($reservation->statut !== 'en_attente') {
            return ApiResponse::error('Seule une réservation en attente peut être refusée.', 422);
        }

        $reservation->update(['statut' => 'refusee']);

        return ApiResponse::success(
            ['reservation' => $this->loadEnrichedOne($id)],
            'Réservation refusée.'
        );
    }

    public function payment(Request $request, int $id): JsonResponse
    {
        $reservation = Reservation::find($id);
        if (! $reservation) {
            return ApiResponse::error('Réservation introuvable.', 404);
        }

        $paye = $request->has('paye') ? ((bool) $request->input('paye') ? 1 : 0) : ($reservation->paye ? 0 : 1);

        if ($paye === 1 && in_array($reservation->statut, ['refusee', 'annulee'], true)) {
            return ApiResponse::error('Impossible de marquer comme payée une réservation refusée ou annulée.', 422);
        }

        $reservation->update(['paye' => $paye]);

        return ApiResponse::success(
            ['reservation' => $this->loadEnrichedOne($id)],
            $paye ? 'Réservation marquée comme payée.' : 'Paiement retiré.'
        );
    }

    public function assign(Request $request, int $id): JsonResponse
    {
        $reservation = Reservation::find($id);
        if (! $reservation) {
            return ApiResponse::error('Réservation introuvable.', 404);
        }
        if (! in_array($reservation->statut, ['acceptee', 'affectee'], true)) {
            return ApiResponse::error('La réservation doit être acceptée avant d\'affecter un ouvrier.', 422);
        }

        $dejaAffectes = Assignment::where('reservation_id', $id)->distinct('worker_id')->count('worker_id');
        if ($dejaAffectes >= (int) $reservation->nombre_ouvriers) {
            return ApiResponse::error('Tous les ouvriers demandés sont déjà affectés.', 422);
        }

        $workerId = (int) $request->input('worker_id', 0);
        $worker = $this->workerClient->getWorker($workerId);
        if (! $worker || ($worker['statut'] ?? '') !== 'actif') {
            return ApiResponse::error('Ouvrier introuvable ou inactif.', 422);
        }
        if ((int) ($worker['trade_id'] ?? 0) !== (int) $reservation->trade_id) {
            return ApiResponse::error('Cet ouvrier n\'appartient pas au métier demandé.', 422);
        }
        if (Assignment::where('reservation_id', $id)->where('worker_id', $workerId)->exists()) {
            return ApiResponse::error('Cet ouvrier est déjà affecté à cette réservation.', 422);
        }

        $start = $reservation->date_debut->toDateString();
        $end = $reservation->date_fin->toDateString();

        $conflict = Assignment::where('worker_id', $workerId)
            ->whereBetween('date_mission', [$start, $end])
            ->orderBy('date_mission')
            ->first();

        if ($conflict) {
            return ApiResponse::error(
                "Conflit de planning : cet ouvrier a déjà une mission le {$conflict->date_mission->toDateString()}.",
                422
            );
        }

        $absenceDate = $this->workerClient->checkAbsence($workerId, $start, $end);
        if ($absenceDate !== null) {
            return ApiResponse::error(
                "Cet ouvrier a une absence enregistrée le {$absenceDate}.",
                422
            );
        }

        $dates = $this->datesBetween($start, $end);

        DB::transaction(function () use ($reservation, $workerId, $dates): void {
            foreach ($dates as $day) {
                Assignment::create([
                    'reservation_id' => $reservation->id,
                    'worker_id' => $workerId,
                    'date_mission' => $day,
                ]);
            }

            $assignedCount = Assignment::where('reservation_id', $reservation->id)
                ->distinct('worker_id')
                ->count('worker_id');

            if ($assignedCount >= (int) $reservation->nombre_ouvriers) {
                $reservation->update(['statut' => 'affectee']);
            }
        });

        $fresh = $this->loadEnrichedOne($id);

        return ApiResponse::success([
            'reservation' => $fresh,
            'missions' => $this->formatReservationMissions($id),
            'available_workers' => $this->availableWorkersForReservation($reservation->fresh()),
        ], 'Ouvrier affecté avec succès.');
    }

    private function validatePayload(Request $request, ?Reservation $existing = null): array|JsonResponse
    {
        $tradeId = (int) $request->input('trade_id', $existing?->trade_id ?? 0);
        $nb = (int) $request->input('nombre_ouvriers', $existing?->nombre_ouvriers ?? 1);
        $dateDebut = trim((string) $request->input('date_debut', $existing?->date_debut?->toDateString() ?? ''));
        $dateFin = trim((string) $request->input('date_fin', $existing?->date_fin?->toDateString() ?? ''));
        $adresse = mb_substr(trim(strip_tags((string) $request->input('adresse', $existing?->adresse ?? ''))), 0, 255);
        $description = mb_substr(trim(strip_tags((string) $request->input('description', $existing?->description ?? ''))), 0, 2000);

        $trade = $this->workerClient->getTrade($tradeId);
        if (! $trade) {
            return ApiResponse::error('Veuillez choisir un métier valide.', 422);
        }
        if ($nb < 1 || $nb > 20) {
            return ApiResponse::error('Le nombre d\'ouvriers doit être compris entre 1 et 20.', 422);
        }
        if ($adresse === '') {
            return ApiResponse::error('L\'adresse du lieu de travail est obligatoire.', 422);
        }
        if (! $this->isValidDate($dateDebut) || ! $this->isValidDate($dateFin)) {
            return ApiResponse::error('Les dates fournies sont invalides.', 422);
        }
        if ($dateDebut < Carbon::today()->toDateString()) {
            return ApiResponse::error('La date de début ne peut pas être dans le passé.', 422);
        }
        if ($dateFin < $dateDebut) {
            return ApiResponse::error('La date de fin doit être postérieure ou égale à la date de début.', 422);
        }

        $dates = $this->datesBetween($dateDebut, $dateFin);
        if (count($dates) > 31) {
            return ApiResponse::error('La durée maximale d\'une réservation est de 31 jours.', 422);
        }

        return [
            'trade' => $trade,
            'trade_id' => $tradeId,
            'nombre_ouvriers' => $nb,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'adresse' => $adresse,
            'description' => $description,
            'dates' => $dates,
        ];
    }

    private function isValidDate(string $date): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $date);

            return $parsed !== false && $parsed->format('Y-m-d') === $date;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return list<string>
     */
    private function datesBetween(string $start, string $end): array
    {
        $dates = [];
        foreach (CarbonPeriod::create($start, $end) as $day) {
            $dates[] = $day->toDateString();
        }

        return $dates;
    }

    private function loadEnrichedOne(int $id): ?array
    {
        $row = Reservation::withCount([
            'assignments as nb_affectes' => fn ($q) => $q->select(DB::raw('COUNT(DISTINCT worker_id)')),
        ])->find($id);

        return $row ? $this->enrichReservations(collect([$row]))->first() : null;
    }

    private function enrichReservations($rows)
    {
        $trades = $this->workerClient->getTradesBatch();
        $clientIds = $rows->pluck('client_id')->unique()->values()->all();
        $users = $this->authClient->getUsersBatch($clientIds);

        return $rows->map(function (Reservation $r) use ($trades, $users) {
            $trade = $trades[(string) $r->trade_id] ?? $trades[$r->trade_id] ?? null;
            $client = $users[(string) $r->client_id] ?? $users[$r->client_id] ?? null;

            return [
                'id' => (int) $r->id,
                'client_id' => (int) $r->client_id,
                'trade_id' => (int) $r->trade_id,
                'nombre_ouvriers' => (int) $r->nombre_ouvriers,
                'date_debut' => $r->date_debut->toDateString(),
                'date_fin' => $r->date_fin->toDateString(),
                'adresse' => $r->adresse,
                'description' => $r->description ?? '',
                'montant' => number_format((float) $r->montant, 2, '.', ''),
                'statut' => $r->statut,
                'paye' => (int) $r->paye,
                'created_at' => $r->created_at?->toDateTimeString(),
                'metier' => $trade['nom'] ?? '',
                'tarif_journalier' => $trade['tarif_journalier'] ?? '0.00',
                'client_nom' => $client['nom'] ?? '',
                'client_tel' => $client['telephone'] ?? '',
                'nb_affectes' => (int) ($r->nb_affectes ?? 0),
            ];
        })->values();
    }

    private function formatReservationMissions(int $reservationId): array
    {
        $assignments = Assignment::where('reservation_id', $reservationId)
            ->orderBy('date_mission')
            ->get();

        $workers = $this->workerClient->getWorkersBatch($assignments->pluck('worker_id')->unique()->values()->all());

        return $assignments->map(function (Assignment $a) use ($workers) {
            $w = $workers[(string) $a->worker_id] ?? $workers[$a->worker_id] ?? null;

            return [
                'id' => (int) $a->id,
                'reservation_id' => (int) $a->reservation_id,
                'worker_id' => (int) $a->worker_id,
                'date_mission' => $a->date_mission->toDateString(),
                'statut' => $a->statut,
                'remplace' => (int) $a->remplace,
                'ouvrier' => $w['nom'] ?? '',
            ];
        })->sortBy([['date_mission', 'asc'], ['ouvrier', 'asc']])->values()->all();
    }

    private function availableWorkersForReservation(Reservation $reservation): array
    {
        $start = $reservation->date_debut->toDateString();
        $end = $reservation->date_fin->toDateString();

        $busyIds = Assignment::whereBetween('date_mission', [$start, $end])
            ->pluck('worker_id')
            ->unique()
            ->values()
            ->all();

        return $this->workerClient->getAvailableWorkers((int) $reservation->trade_id, $start, $end, $busyIds);
    }
}
