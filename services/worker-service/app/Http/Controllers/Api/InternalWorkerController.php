<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Salary;
use App\Models\Trade;
use App\Models\Worker;
use App\Services\WorkerAvailabilityService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternalWorkerController extends Controller
{
    public function __construct(private readonly WorkerAvailabilityService $availabilityService) {}

    public function showTrade(int $id): JsonResponse
    {
        $trade = Trade::find($id);
        if (! $trade) {
            return ApiResponse::error('Métier introuvable.', 404);
        }

        return ApiResponse::success([
            'trade' => [
                'id' => (int) $trade->id,
                'nom' => $trade->nom,
                'tarif_journalier' => (float) $trade->tarif_journalier,
            ],
        ]);
    }

    public function tradesBatch(): JsonResponse
    {
        $trades = Trade::all()->keyBy('id')->map(fn (Trade $t) => [
            'id' => (int) $t->id,
            'nom' => $t->nom,
            'tarif_journalier' => number_format((float) $t->tarif_journalier, 2, '.', ''),
        ]);

        return ApiResponse::success(['trades' => $trades]);
    }

    public function showWorker(int $id): JsonResponse
    {
        $worker = Worker::with('trade')->find($id);
        if (! $worker) {
            return ApiResponse::error('Ouvrier introuvable.', 404);
        }

        return ApiResponse::success(['worker' => $worker->toApiArray()]);
    }

    public function byUser(int $userId): JsonResponse
    {
        $worker = Worker::with('trade')->where('user_id', $userId)->first();
        if (! $worker) {
            return ApiResponse::error('Profil ouvrier introuvable.', 404);
        }

        return ApiResponse::success(['worker' => $worker->toApiArray()]);
    }

    public function workersBatch(Request $request): JsonResponse
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));

        $query = Worker::with('trade');
        if ($ids !== []) {
            $query->whereIn('id', $ids);
        }

        $workers = $query->get()->keyBy('id')->map(fn (Worker $w) => $w->toApiArray());

        return ApiResponse::success(['workers' => $workers]);
    }

    public function available(Request $request): JsonResponse
    {
        $tradeId = (int) $request->query('trade_id', 0);
        $start = (string) $request->query('start', '');
        $end = (string) $request->query('end', '');
        $excludeId = $request->filled('exclude_worker_id') ? (int) $request->query('exclude_worker_id') : null;

        if ($tradeId <= 0 || $start === '' || $end === '') {
            return ApiResponse::error('Paramètres trade_id, start et end obligatoires.', 422);
        }

        $busyParam = $request->query('busy_worker_ids');
        $busyIds = $request->has('busy_worker_ids')
            ? array_values(array_filter(array_map('intval', is_array($busyParam) ? $busyParam : explode(',', (string) $busyParam))))
            : null;

        $workers = $this->availabilityService->availableForPeriod(
            $tradeId,
            $start,
            $end,
            $excludeId,
            $busyIds
        );

        return ApiResponse::success(['workers' => $workers]);
    }

    public function checkAbsence(Request $request): JsonResponse
    {
        $workerId = (int) $request->query('worker_id', 0);
        $start = (string) $request->query('start', '');
        $end = (string) $request->query('end', '');

        $absence = Absence::where('worker_id', $workerId)
            ->whereBetween('date_absence', [$start, $end])
            ->orderBy('date_absence')
            ->first();

        return ApiResponse::success([
            'date_absence' => $absence?->date_absence?->toDateString(),
        ]);
    }

    public function homeStats(): JsonResponse
    {
        $trades = Trade::withCount(['workers as workers' => fn ($q) => $q->where('statut', 'actif')])
            ->orderBy('nom')
            ->get()
            ->map(fn (Trade $t) => [
                'id' => (int) $t->id,
                'nom' => $t->nom,
                'tarif_journalier' => number_format((float) $t->tarif_journalier, 2, '.', ''),
                'workers' => (int) $t->workers,
            ])
            ->values();

        return ApiResponse::success([
            'trades' => $trades,
            'ouvriers' => Worker::where('statut', 'actif')->count(),
            'metiers' => $trades->count(),
        ]);
    }

    public function adminStats(Request $request): JsonResponse
    {
        $today = Carbon::today()->toDateString();
        $month = (int) Carbon::today()->month;
        $year = (int) Carbon::today()->year;

        $busyIds = array_map('intval', array_filter(explode(',', (string) $request->query('busy_today_ids', ''))));
        $absentIds = Absence::whereDate('date_absence', $today)->pluck('worker_id')->all();
        $unavailable = array_values(array_unique(array_merge($busyIds, $absentIds)));

        $dispoQuery = Worker::where('statut', 'actif');
        if ($unavailable !== []) {
            $dispoQuery->whereNotIn('id', $unavailable);
        }

        return ApiResponse::success([
            'dispo' => $dispoQuery->count(),
            'abs_jour' => Absence::whereDate('date_absence', $today)->count(),
            'sal_net' => (float) Salary::where('mois', $month)->where('annee', $year)->sum('salaire_net'),
            'sal_ret' => (float) Salary::where('mois', $month)->where('annee', $year)->sum('retenues'),
        ]);
    }
}
