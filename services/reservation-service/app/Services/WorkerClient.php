<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class WorkerClient
{
    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.worker.url'), '/'))
            ->acceptJson()
            ->timeout(15)
            ->withHeaders([
                'X-Internal-Key' => (string) config('services.internal.key'),
            ]);
    }

    public function getTrade(int $tradeId): ?array
    {
        try {
            $response = $this->client()->get("/api/internal/trades/{$tradeId}");

            return $response->successful() ? $response->json('data.trade') : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function getTradesBatch(): array
    {
        try {
            $response = $this->client()->post('/api/internal/trades/batch');

            return $response->successful() ? (array) $response->json('data.trades', []) : [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function getWorker(int $workerId): ?array
    {
        try {
            $response = $this->client()->get("/api/internal/workers/{$workerId}");

            return $response->successful() ? $response->json('data.worker') : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function getWorkerByUser(int $userId): ?array
    {
        try {
            $response = $this->client()->get("/api/internal/workers/by-user/{$userId}");

            return $response->successful() ? $response->json('data.worker') : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  list<int>  $ids
     * @return array<int|string, array<string, mixed>>
     */
    public function getWorkersBatch(array $ids): array
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($clean === []) {
            return [];
        }

        try {
            $response = $this->client()->post('/api/internal/workers/batch', ['ids' => $clean]);

            return $response->successful() ? (array) $response->json('data.workers', []) : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  list<int>  $busyWorkerIds
     * @return list<array{id: int, nom: string}>
     */
    public function getAvailableWorkers(int $tradeId, string $start, string $end, array $busyWorkerIds = []): array
    {
        try {
            $response = $this->client()->get('/api/internal/workers/available', [
                'trade_id' => $tradeId,
                'start' => $start,
                'end' => $end,
                'busy_worker_ids' => implode(',', $busyWorkerIds),
            ]);

            return $response->successful() ? (array) $response->json('data.workers', []) : [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function checkAbsence(int $workerId, string $start, string $end): ?string
    {
        try {
            $response = $this->client()->get('/api/internal/absences/check', [
                'worker_id' => $workerId,
                'start' => $start,
                'end' => $end,
            ]);

            return $response->successful() ? $response->json('data.date_absence') : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
