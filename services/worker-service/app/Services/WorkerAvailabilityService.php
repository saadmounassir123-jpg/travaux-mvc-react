<?php

namespace App\Services;

use App\Models\Absence;
use App\Models\Worker;
use Illuminate\Support\Collection;

class WorkerAvailabilityService
{
    public function __construct(private readonly ReservationClient $reservationClient) {}

    /**
     * Retourne les ouvriers disponibles sur la période [start, end].
     *
     * @param  list<int>|null  $busyWorkerIds
     */
    public function availableForPeriod(
        int $tradeId,
        string $start,
        string $end,
        ?int $excludeWorkerId = null,
        ?array $busyWorkerIds = null
    ): Collection {
        $busyIds = $busyWorkerIds ?? $this->reservationClient->getBusyWorkerIds($start, $end);

        $absentIds = Absence::whereBetween('date_absence', [$start, $end])
            ->pluck('worker_id')
            ->all();

        $excludedIds = array_values(array_unique(array_merge(
            $busyIds,
            $absentIds,
            $excludeWorkerId !== null ? [$excludeWorkerId] : []
        )));

        $query = Worker::where('trade_id', $tradeId)
            ->where('statut', 'actif')
            ->orderBy('nom');

        if ($excludedIds !== []) {
            $query->whereNotIn('id', $excludedIds);
        }

        return $query->get(['id', 'nom'])->map(fn (Worker $w) => [
            'id' => (int) $w->id,
            'nom' => $w->nom,
        ])->values();
    }
}
