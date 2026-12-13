<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class ReservationClient
{
    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.reservation.url'), '/'))
            ->acceptJson()
            ->timeout(15)
            ->withHeaders([
                'X-Internal-Key' => (string) config('services.internal.key'),
            ]);
    }

    public function hasActiveAssignments(int $workerId): bool
    {
        try {
            $response = $this->client()->get("/api/internal/workers/{$workerId}/has-active-assignments");

            return $response->successful() && (bool) $response->json('data.has_active', false);
        } catch (\Throwable) {
            return false;
        }
    }

    public function hasReservationsForTrade(int $tradeId): bool
    {
        try {
            $response = $this->client()->get("/api/internal/trades/{$tradeId}/has-reservations");

            return $response->successful() && (bool) $response->json('data.has_reservations', false);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return list<int>
     */
    public function getBusyWorkerIds(string $start, string $end): array
    {
        try {
            $response = $this->client()->get('/api/internal/assignments/busy-workers', [
                'start' => $start,
                'end' => $end,
            ]);

            if (! $response->successful()) {
                return [];
            }

            return array_map('intval', (array) $response->json('data.worker_ids', []));
        } catch (\Throwable) {
            return [];
        }
    }

    public function flagAssignmentForAbsence(int $workerId, string $date): ?int
    {
        try {
            $response = $this->client()->post('/api/internal/assignments/mark-for-absence', [
                'worker_id' => $workerId,
                'date' => $date,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $assignmentId = $response->json('data.assignment_id');

            return $assignmentId !== null ? (int) $assignmentId : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  list<int>  $assignmentIds
     * @return array<int|string, array{statut: string, reservation_id: int}>
     */
    public function getAssignmentsStatuses(array $assignmentIds): array
    {
        if ($assignmentIds === []) {
            return [];
        }

        try {
            $response = $this->client()->post('/api/internal/assignments/statuses', [
                'ids' => $assignmentIds,
            ]);

            if (! $response->successful()) {
                return [];
            }

            return (array) $response->json('data.assignments', []);
        } catch (\Throwable) {
            return [];
        }
    }

    public function replaceAssignmentWorker(int $assignmentId, int $remplacantWorkerId): bool
    {
        try {
            $response = $this->client()->post("/api/internal/assignments/{$assignmentId}/replace", [
                'worker_id' => $remplacantWorkerId,
            ]);

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }
}
