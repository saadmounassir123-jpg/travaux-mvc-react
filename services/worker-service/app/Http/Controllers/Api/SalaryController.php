<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Salary;
use App\Models\Worker;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalaryController extends Controller
{
    public function adminIndex(Request $request): JsonResponse
    {
        $mois = (int) $request->query('mois', date('n'));
        $annee = (int) $request->query('annee', date('Y'));

        if (! $this->isValidPeriod($mois, $annee)) {
            return ApiResponse::error('Mois ou année invalide.', 422);
        }

        return ApiResponse::success(['salaries' => $this->getByPeriod($mois, $annee)]);
    }

    public function generate(Request $request): JsonResponse
    {
        $mois = (int) $request->input('mois', date('n'));
        $annee = (int) $request->input('annee', date('Y'));

        if (! $this->isValidPeriod($mois, $annee)) {
            return ApiResponse::error('Mois ou année invalide.', 422);
        }

        $count = DB::transaction(function () use ($mois, $annee) {
            $workers = Worker::where('statut', 'actif')->get();
            $generated = 0;

            foreach ($workers as $worker) {
                $absences = Absence::where('worker_id', $worker->id)
                    ->whereMonth('date_absence', $mois)
                    ->whereYear('date_absence', $annee)
                    ->where('justifiee', false)
                    ->where('statut', 'refusee')
                    ->get();

                $base = (float) $worker->salaire_mensuel;
                $jours = $absences->count();
                $retenues = round((float) $absences->sum('retenue'), 2);
                $net = max(0.0, round($base - $retenues, 2));

                $existing = Salary::where('worker_id', $worker->id)
                    ->where('mois', $mois)
                    ->where('annee', $annee)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'salaire_base' => $base,
                        'jours_absence' => $jours,
                        'retenues' => $retenues,
                        'salaire_net' => $net,
                    ]);
                } else {
                    Salary::create([
                        'worker_id' => $worker->id,
                        'mois' => $mois,
                        'annee' => $annee,
                        'salaire_base' => $base,
                        'jours_absence' => $jours,
                        'retenues' => $retenues,
                        'salaire_net' => $net,
                        'statut' => 'a_payer',
                    ]);
                }
                $generated++;
            }

            return $generated;
        });

        return ApiResponse::success(
            ['salaries' => $this->getByPeriod($mois, $annee)],
            "{$count} fiche(s) de paie générée(s) / recalculée(s)."
        );
    }

    public function markPaid(int $id): JsonResponse
    {
        $salary = Salary::find($id);
        if (! $salary) {
            return ApiResponse::error('Fiche de paie introuvable.', 404);
        }

        $salary->update(['statut' => 'paye']);

        return ApiResponse::success(
            ['salaries' => $this->getByPeriod((int) $salary->mois, (int) $salary->annee)],
            'Fiche de paie marquée comme payée.'
        );
    }

    public function workerIndex(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $worker = Worker::with('trade')->where('user_id', (int) ($user['id'] ?? 0))->first();

        if (! $worker) {
            return ApiResponse::error('Profil ouvrier introuvable.', 404);
        }

        $salaries = Salary::where('worker_id', $worker->id)
            ->orderByDesc('annee')
            ->orderByDesc('mois')
            ->get()
            ->map(fn (Salary $s) => [
                'id' => (int) $s->id,
                'mois' => (int) $s->mois,
                'annee' => (int) $s->annee,
                'salaire_base' => number_format((float) $s->salaire_base, 2, '.', ''),
                'jours_absence' => (int) $s->jours_absence,
                'retenues' => number_format((float) $s->retenues, 2, '.', ''),
                'salaire_net' => number_format((float) $s->salaire_net, 2, '.', ''),
                'statut' => $s->statut,
            ])
            ->values();

        return ApiResponse::success([
            'worker' => $worker->toApiArray(),
            'salaries' => $salaries,
        ]);
    }

    private function isValidPeriod(int $mois, int $annee): bool
    {
        return $mois >= 1 && $mois <= 12 && $annee >= 2000 && $annee <= 2100;
    }

    private function getByPeriod(int $mois, int $annee): array
    {
        return Salary::with('worker.trade')
            ->where('mois', $mois)
            ->where('annee', $annee)
            ->get()
            ->sortBy(fn (Salary $s) => $s->worker?->nom ?? '')
            ->map(fn (Salary $s) => [
                'id' => (int) $s->id,
                'worker_id' => (int) $s->worker_id,
                'mois' => (int) $s->mois,
                'annee' => (int) $s->annee,
                'salaire_base' => number_format((float) $s->salaire_base, 2, '.', ''),
                'jours_absence' => (int) $s->jours_absence,
                'retenues' => number_format((float) $s->retenues, 2, '.', ''),
                'salaire_net' => number_format((float) $s->salaire_net, 2, '.', ''),
                'statut' => $s->statut,
                'ouvrier' => $s->worker?->nom ?? '',
                'metier' => $s->worker?->trade?->nom ?? '',
            ])
            ->values()
            ->all();
    }
}
