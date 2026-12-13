<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Reservation;
use App\Models\Review;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternalReservationController extends Controller
{
    public function hasActiveAssignments(int $workerId): JsonResponse
    {
        $hasActive = Assignment::where('worker_id', $workerId)
            ->whereIn('statut', ['planifiee', 'en_cours'])
            ->exists();

        return ApiResponse::success(['has_active' => $hasActive]);
    }

    public function hasReservationsForTrade(int $tradeId): JsonResponse
    {
        $hasReservations = Reservation::where('trade_id', $tradeId)->exists();

        return ApiResponse::success(['has_reservations' => $hasReservations]);
    }

    public function busyWorkers(Request $request): JsonResponse
    {
        $start = (string) $request->query('start', '');
        $end = (string) $request->query('end', '');

        $workerIds = Assignment::whereBetween('date_mission', [$start, $end])
            ->distinct('worker_id')
            ->pluck('worker_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        return ApiResponse::success(['worker_ids' => $workerIds]);
    }

    public function markForAbsence(Request $request): JsonResponse
    {
        $workerId = (int) $request->input('worker_id', 0);
        $date = (string) $request->input('date', '');

        $assignment = Assignment::where('worker_id', $workerId)
            ->whereDate('date_mission', $date)
            ->where('statut', 'planifiee')
            ->first();

        if ($assignment) {
            $assignment->update(['statut' => 'a_remplacer']);
        }

        return ApiResponse::success([
            'assignment_id' => $assignment?->id,
        ]);
    }

    public function assignmentsStatuses(Request $request): JsonResponse
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));

        if ($ids === []) {
            return ApiResponse::success(['assignments' => []]);
        }

        $assignments = Assignment::whereIn('id', $ids)
            ->get()
            ->keyBy('id')
            ->map(fn (Assignment $a) => [
                'statut' => $a->statut,
                'reservation_id' => (int) $a->reservation_id,
            ]);

        return ApiResponse::success(['assignments' => $assignments]);
    }

    public function replaceAssignment(Request $request, int $id): JsonResponse
    {
        $assignment = Assignment::find($id);
        if (! $assignment) {
            return ApiResponse::error('Mission introuvable.', 404);
        }

        $workerId = (int) $request->input('worker_id', 0);
        $assignment->update([
            'worker_id' => $workerId,
            'statut' => 'planifiee',
            'remplace' => 1,
        ]);

        return ApiResponse::success(['assignment_id' => (int) $assignment->id]);
    }

    public function homeStats(): JsonResponse
    {
        $avg = Review::avg('note');
        $satisfaction = $avg ? (int) round(((float) $avg / 5) * 100) : 98;

        return ApiResponse::success([
            'reservations' => Reservation::count(),
            'satisfaction' => $satisfaction,
        ]);
    }

    public function adminStats(): JsonResponse
    {
        $today = Carbon::today()->toDateString();
        $month = (int) Carbon::today()->month;
        $year = (int) Carbon::today()->year;

        $busyTodayIds = Assignment::whereDate('date_mission', $today)
            ->distinct('worker_id')
            ->pluck('worker_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        return ApiResponse::success([
            'total' => Reservation::count(),
            'en_attente' => Reservation::where('statut', 'en_attente')->count(),
            'en_mission' => count($busyTodayIds),
            'a_remplacer' => Assignment::where('statut', 'a_remplacer')->count(),
            'ca_mois' => (float) Reservation::where('paye', 1)
                ->whereMonth('created_at', $month)
                ->whereYear('created_at', $year)
                ->sum('montant'),
            'busy_today_ids' => $busyTodayIds,
        ]);
    }
}
