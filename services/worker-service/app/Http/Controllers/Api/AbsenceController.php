<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Worker;
use App\Services\ReservationClient;
use App\Services\WorkerAvailabilityService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AbsenceController extends Controller
{
    public function __construct(
        private readonly ReservationClient $reservationClient,
        private readonly WorkerAvailabilityService $availabilityService
    ) {}

    public function adminIndex(): JsonResponse
    {
        return ApiResponse::success(['absences' => $this->formatAdminAbsences()]);
    }

    public function validateAbsence(int $id): JsonResponse
    {
        $absence = Absence::find($id);
        if (! $absence) {
            return ApiResponse::error('Absence introuvable.', 404);
        }

        $absence->update([
            'justifiee' => true,
            'statut' => 'validee',
            'retenue' => 0.00,
        ]);

        return ApiResponse::success(
            ['absences' => $this->formatAdminAbsences()],
            'Absence validée (justifiée, aucune retenue).'
        );
    }

    public function refuseAbsence(int $id): JsonResponse
    {
        $absence = Absence::with('worker')->find($id);
        if (! $absence) {
            return ApiResponse::error('Absence introuvable.', 404);
        }

        $retenue = round(((float) $absence->worker->salaire_mensuel) / 30, 2);

        $absence->update([
            'justifiee' => false,
            'statut' => 'refusee',
            'retenue' => $retenue,
        ]);

        return ApiResponse::success(
            ['absences' => $this->formatAdminAbsences()],
            'Absence refusée (non justifiée, retenue appliquée).'
        );
    }

    public function replace(Request $request, int $id): JsonResponse
    {
        $absence = Absence::with('worker')->find($id);
        if (! $absence) {
            return ApiResponse::error('Absence introuvable.', 404);
        }

        if ($absence->assignment_id === null) {
            return ApiResponse::error('Cette absence n\'a pas de mission à remplacer.', 422);
        }

        $statuses = $this->reservationClient->getAssignmentsStatuses([(int) $absence->assignment_id]);
        $missionInfo = $statuses[(string) $absence->assignment_id] ?? $statuses[$absence->assignment_id] ?? null;

        if (($missionInfo['statut'] ?? null) !== 'a_remplacer') {
            return ApiResponse::error('Cette absence n\'a pas de mission à remplacer.', 422);
        }

        if ($absence->remplacant_id !== null) {
            return ApiResponse::error('Un remplaçant a déjà été affecté.', 422);
        }

        $remplacantId = (int) $request->input('remplacant_id', 0);
        $date = $absence->date_absence->toDateString();

        $candidats = $this->availabilityService->availableForPeriod(
            (int) $absence->worker->trade_id,
            $date,
            $date,
            (int) $absence->worker_id
        );

        $candidatIds = $candidats->pluck('id')->all();
        if (! in_array($remplacantId, $candidatIds, true)) {
            return ApiResponse::error('Cet ouvrier n\'est pas disponible pour effectuer ce remplacement.', 422);
        }

        if (! $this->reservationClient->replaceAssignmentWorker((int) $absence->assignment_id, $remplacantId)) {
            return ApiResponse::error('Impossible de mettre à jour la mission dans le service réservations.', 502);
        }

        $absence->update(['remplacant_id' => $remplacantId]);

        return ApiResponse::success(
            ['absences' => $this->formatAdminAbsences()],
            'Ouvrier remplaçant affecté avec succès.'
        );
    }

    public function workerIndex(Request $request): JsonResponse
    {
        $worker = $this->resolveCurrentWorker($request);
        if (! $worker) {
            return ApiResponse::error('Profil ouvrier introuvable.', 404);
        }

        return ApiResponse::success([
            'absences' => $this->formatWorkerAbsences((int) $worker->id),
        ]);
    }

    public function workerStore(Request $request): JsonResponse
    {
        $worker = $this->resolveCurrentWorker($request);
        if (! $worker) {
            return ApiResponse::error('Profil ouvrier introuvable.', 404);
        }

        $date = trim((string) $request->input('date_absence', ''));
        $motif = trim(strip_tags((string) $request->input('motif', '')));

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return ApiResponse::error('Date d\'absence invalide.', 422);
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $date);
        } catch (\Throwable) {
            $parsed = false;
        }

        if (! $parsed || $parsed->format('Y-m-d') !== $date) {
            return ApiResponse::error('Date d\'absence invalide.', 422);
        }

        if ($date < Carbon::today()->toDateString()) {
            return ApiResponse::error('Vous ne pouvez pas déclarer une absence pour une date passée.', 422);
        }

        if (Absence::where('worker_id', $worker->id)->whereDate('date_absence', $date)->exists()) {
            return ApiResponse::error('Une absence est déjà déclarée pour cette date.', 422);
        }

        $assignmentId = $this->reservationClient->flagAssignmentForAbsence((int) $worker->id, $date);

        Absence::create([
            'worker_id' => $worker->id,
            'date_absence' => $date,
            'motif' => mb_substr($motif, 0, 255),
            'justifiee' => false,
            'statut' => 'en_attente',
            'retenue' => 0.00,
            'assignment_id' => $assignmentId,
        ]);

        return ApiResponse::success(
            ['absences' => $this->formatWorkerAbsences((int) $worker->id)],
            'Absence déclarée. Elle est en attente de validation par l\'administrateur.',
            201
        );
    }

    private function resolveCurrentWorker(Request $request): ?Worker
    {
        $user = $request->attributes->get('auth_user');
        if (! $user || empty($user['id'])) {
            return null;
        }

        return Worker::with('trade')->where('user_id', (int) $user['id'])->first();
    }

    private function formatWorkerAbsences(int $workerId): array
    {
        return Absence::where('worker_id', $workerId)
            ->orderByDesc('date_absence')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Absence $ab) => [
                'id' => (int) $ab->id,
                'date_absence' => $ab->date_absence->toDateString(),
                'motif' => $ab->motif ?? '',
                'justifiee' => (bool) $ab->justifiee,
                'statut' => $ab->statut,
                'retenue' => (float) $ab->retenue,
                'assignment_id' => $ab->assignment_id,
            ])
            ->values()
            ->all();
    }

    private function formatAdminAbsences(): array
    {
        $absences = Absence::with(['worker.trade', 'remplacant'])
            ->orderByDesc('date_absence')
            ->orderByDesc('id')
            ->get();

        $assignmentIds = $absences->pluck('assignment_id')->filter()->unique()->values()->all();
        $assignmentsInfo = $this->reservationClient->getAssignmentsStatuses($assignmentIds);

        return $absences->map(function (Absence $ab) use ($assignmentsInfo) {
            $missionInfo = $ab->assignment_id
                ? ($assignmentsInfo[(string) $ab->assignment_id] ?? $assignmentsInfo[$ab->assignment_id] ?? null)
                : null;
            $missionStatut = $missionInfo['statut'] ?? null;
            $reservationId = $missionInfo['reservation_id'] ?? null;
            $remplacantNom = $ab->remplacant?->nom;

            $candidats = [];
            if ($missionStatut === 'a_remplacer' && empty($remplacantNom)) {
                $date = $ab->date_absence->toDateString();
                $candidats = $this->availabilityService->availableForPeriod(
                    (int) $ab->worker->trade_id,
                    $date,
                    $date,
                    (int) $ab->worker_id
                )->all();
            }

            return [
                'id' => (int) $ab->id,
                'worker_id' => (int) $ab->worker_id,
                'date_absence' => $ab->date_absence->toDateString(),
                'motif' => $ab->motif ?? '',
                'justifiee' => (bool) $ab->justifiee,
                'statut' => $ab->statut,
                'retenue' => (float) $ab->retenue,
                'mission_id' => $ab->assignment_id,
                'remplacant_id' => $ab->remplacant_id,
                'ouvrier' => $ab->worker?->nom ?? '',
                'metier' => $ab->worker?->trade?->nom ?? '',
                'trade_id' => (int) ($ab->worker?->trade_id ?? 0),
                'reservation_id' => $reservationId,
                'mission_statut' => $missionStatut,
                'remplacant' => $remplacantNom,
                'candidats' => $candidats,
            ];
        })->values()->all();
    }
}
