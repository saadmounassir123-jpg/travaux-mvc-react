<?php

namespace Database\Seeders;

use App\Models\Absence;
use App\Models\Salary;
use App\Models\Trade;
use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $trades = [
            ['id' => 1, 'nom' => 'Jardinier', 'tarif_journalier' => 350.00],
            ['id' => 2, 'nom' => 'Plombier', 'tarif_journalier' => 500.00],
            ['id' => 3, 'nom' => 'Électricien', 'tarif_journalier' => 550.00],
            ['id' => 4, 'nom' => 'Peintre', 'tarif_journalier' => 400.00],
            ['id' => 5, 'nom' => 'Agent de sécurité', 'tarif_journalier' => 300.00],
        ];

        foreach ($trades as $trade) {
            Trade::updateOrCreate(['id' => $trade['id']], $trade);
        }

        $workers = [
            ['id' => 1, 'user_id' => 5, 'trade_id' => 3, 'nom' => 'Hassan Benali', 'email' => 'ouvrier@test.com', 'telephone' => '0622222222', 'specialites' => 'Tableaux électriques, câblage industriel', 'salaire_mensuel' => 4500.00, 'statut' => 'actif'],
            ['id' => 2, 'user_id' => 6, 'trade_id' => 2, 'nom' => 'Youssef Idrissi', 'email' => 'youssef@test.com', 'telephone' => '0633333333', 'specialites' => 'Fuites urgentes, installation sanitaire', 'salaire_mensuel' => 4200.00, 'statut' => 'actif'],
            ['id' => 3, 'user_id' => 7, 'trade_id' => 3, 'nom' => 'Omar Tahiri', 'email' => 'omar@test.com', 'telephone' => '0644444444', 'specialites' => 'Dépannage domestique, éclairage LED', 'salaire_mensuel' => 4200.00, 'statut' => 'actif'],
            ['id' => 4, 'user_id' => 8, 'trade_id' => 1, 'nom' => 'Ahmed Jardinier', 'email' => 'ahmed@test.com', 'telephone' => '0655555555', 'specialites' => 'Taille de haies, tonte, entretien complet', 'salaire_mensuel' => 3600.00, 'statut' => 'actif'],
            ['id' => 5, 'user_id' => 9, 'trade_id' => 1, 'nom' => 'Rachid Tazi', 'email' => 'rachid@test.com', 'telephone' => '0666666666', 'specialites' => 'Arrosage automatique, plantation', 'salaire_mensuel' => 3400.00, 'statut' => 'inactif'],
            ['id' => 6, 'user_id' => 10, 'trade_id' => 4, 'nom' => 'Nabil Peintre', 'email' => 'nabil@test.com', 'telephone' => '0677777777', 'specialites' => 'Peinture intérieure/extérieure, enduit', 'salaire_mensuel' => 3900.00, 'statut' => 'actif'],
        ];

        foreach ($workers as $worker) {
            Worker::updateOrCreate(['id' => $worker['id']], $worker);
        }

        $today = Carbon::today();

        Absence::updateOrCreate(['id' => 1], [
            'worker_id' => 1,
            'date_absence' => $today->copy()->subDays(5)->toDateString(),
            'motif' => 'Rendez-vous médical',
            'justifiee' => true,
            'statut' => 'validee',
            'retenue' => 0.00,
            'assignment_id' => null,
            'remplacant_id' => null,
        ]);

        Absence::updateOrCreate(['id' => 2], [
            'worker_id' => 2,
            'date_absence' => $today->copy()->addDays(4)->toDateString(),
            'motif' => 'Raison personnelle',
            'justifiee' => false,
            'statut' => 'en_attente',
            'retenue' => 0.00,
            'assignment_id' => null,
            'remplacant_id' => null,
        ]);

        $prevMonth = $today->copy()->subMonthNoOverflow();

        Salary::updateOrCreate(['id' => 1], [
            'worker_id' => 1,
            'mois' => (int) $prevMonth->month,
            'annee' => (int) $prevMonth->year,
            'salaire_base' => 4500.00,
            'jours_absence' => 0,
            'retenues' => 0.00,
            'salaire_net' => 4500.00,
            'statut' => 'paye',
        ]);

        Salary::updateOrCreate(['id' => 2], [
            'worker_id' => 2,
            'mois' => (int) $prevMonth->month,
            'annee' => (int) $prevMonth->year,
            'salaire_base' => 4200.00,
            'jours_absence' => 1,
            'retenues' => 140.00,
            'salaire_net' => 4060.00,
            'statut' => 'paye',
        ]);
    }
}
