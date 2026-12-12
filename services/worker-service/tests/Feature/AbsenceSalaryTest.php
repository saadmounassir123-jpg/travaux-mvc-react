<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\Trade;
use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AbsenceSalaryTest extends TestCase
{
    use RefreshDatabase;

    private function headers(int $userId, string $role): array
    {
        return [
            'X-Internal-Key' => config('services.internal.key'),
            'X-User-Id' => (string) $userId,
            'X-User-Role' => $role,
        ];
    }

    public function test_worker_can_declare_absence_and_admin_can_refuse_and_generate_salary(): void
    {
        $trade = Trade::create(['nom' => 'Électricien', 'tarif_journalier' => 550]);
        $worker = Worker::create([
            'user_id' => 5,
            'trade_id' => $trade->id,
            'nom' => 'Hassan Benali',
            'email' => 'ouvrier@test.com',
            'salaire_mensuel' => 4500,
            'statut' => 'actif',
        ]);
        $replacement = Worker::create([
            'user_id' => 7,
            'trade_id' => $trade->id,
            'nom' => 'Omar Tahiri',
            'email' => 'omar@test.com',
            'salaire_mensuel' => 4200,
            'statut' => 'actif',
        ]);

        $date = Carbon::today()->addDays(2)->toDateString();

        Http::fake([
            'http://127.0.0.1:8003/api/internal/assignments/mark-for-absence' => Http::response([
                'success' => true,
                'data' => ['assignment_id' => 3],
            ], 200),
            'http://127.0.0.1:8003/api/internal/assignments/statuses' => Http::response([
                'success' => true,
                'data' => ['assignments' => ['3' => ['statut' => 'a_remplacer', 'reservation_id' => 2]]],
            ], 200),
            'http://127.0.0.1:8003/api/internal/assignments/busy-workers*' => Http::response([
                'success' => true,
                'data' => ['worker_ids' => []],
            ], 200),
            'http://127.0.0.1:8003/api/internal/assignments/3/replace' => Http::response([
                'success' => true,
            ], 200),
        ]);

        $declare = $this->withHeaders($this->headers(5, 'ouvrier'))
            ->postJson('/api/worker/absences', [
                'date_absence' => $date,
                'motif' => 'Empêchement urgent',
            ]);

        $declare->assertStatus(201)
            ->assertJsonPath('data.absences.0.assignment_id', 3);

        $absenceId = Absence::first()->id;

        $this->withHeaders($this->headers(1, 'admin'))
            ->postJson("/api/absences/{$absenceId}/refuse")
            ->assertStatus(200)
            ->assertJsonPath('data.absences.0.retenue', 150);

        $this->withHeaders($this->headers(1, 'admin'))
            ->postJson("/api/absences/{$absenceId}/replace", ['remplacant_id' => $replacement->id])
            ->assertStatus(200)
            ->assertJsonPath('data.absences.0.remplacant_id', $replacement->id);

        $targetMonth = (int) Carbon::parse($date)->month;
        $targetYear = (int) Carbon::parse($date)->year;

        $salRes = $this->withHeaders($this->headers(1, 'admin'))
            ->postJson('/api/salaries/generate', ['mois' => $targetMonth, 'annee' => $targetYear]);

        $salRes->assertStatus(200);
        $hassanSalary = collect($salRes->json('data.salaries'))->firstWhere('worker_id', $worker->id);
        $this->assertSame('4350.00', $hassanSalary['salaire_net']);
        $this->assertSame(1, $hassanSalary['jours_absence']);

        $this->withHeaders($this->headers(1, 'admin'))
            ->postJson("/api/salaries/{$hassanSalary['id']}/pay")
            ->assertStatus(200);

        $this->withHeaders($this->headers(5, 'ouvrier'))
            ->getJson('/api/worker/salaries')
            ->assertStatus(200)
            ->assertJsonPath('data.salaries.0.statut', 'paye');
    }
}
