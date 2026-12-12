<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\Assignment;
use App\Models\Reservation;
use App\Models\Review;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();

        $reservations = [
            [
                'id' => 1,
                'client_id' => 2,
                'trade_id' => 2,
                'nombre_ouvriers' => 1,
                'date_debut' => $today->copy()->subDays(10)->toDateString(),
                'date_fin' => $today->copy()->subDays(9)->toDateString(),
                'adresse' => '12 rue Mohammed V, Casablanca',
                'description' => 'Réparation fuite cuisine et pose mitigeur.',
                'montant' => 1000.00,
                'statut' => 'terminee',
                'paye' => 1,
            ],
            [
                'id' => 2,
                'client_id' => 2,
                'trade_id' => 3,
                'nombre_ouvriers' => 1,
                'date_debut' => $today->toDateString(),
                'date_fin' => $today->copy()->addDay()->toDateString(),
                'adresse' => '12 rue Mohammed V, Casablanca',
                'description' => 'Installation de prises électriques et contrôle tableau.',
                'montant' => 1100.00,
                'statut' => 'affectee',
                'paye' => 0,
            ],
            [
                'id' => 3,
                'client_id' => 2,
                'trade_id' => 1,
                'nombre_ouvriers' => 1,
                'date_debut' => $today->copy()->addDays(5)->toDateString(),
                'date_fin' => $today->copy()->addDays(6)->toDateString(),
                'adresse' => '12 rue Mohammed V, Casablanca',
                'description' => 'Taille de haies et tonte pelouse.',
                'montant' => 700.00,
                'statut' => 'en_attente',
                'paye' => 0,
            ],
            [
                'id' => 4,
                'client_id' => 3,
                'trade_id' => 4,
                'nombre_ouvriers' => 1,
                'date_debut' => $today->copy()->addDays(3)->toDateString(),
                'date_fin' => $today->copy()->addDays(5)->toDateString(),
                'adresse' => '24 bd Zerktouni, Casablanca',
                'description' => 'Peinture salon et couloir.',
                'montant' => 1200.00,
                'statut' => 'acceptee',
                'paye' => 0,
            ],
        ];

        foreach ($reservations as $r) {
            Reservation::updateOrCreate(['id' => $r['id']], $r);
        }

        $assignments = [
            ['id' => 1, 'reservation_id' => 1, 'worker_id' => 2, 'date_mission' => $today->copy()->subDays(10)->toDateString(), 'statut' => 'terminee', 'remplace' => 0],
            ['id' => 2, 'reservation_id' => 1, 'worker_id' => 2, 'date_mission' => $today->copy()->subDays(9)->toDateString(), 'statut' => 'terminee', 'remplace' => 0],
            ['id' => 3, 'reservation_id' => 2, 'worker_id' => 1, 'date_mission' => $today->toDateString(), 'statut' => 'planifiee', 'remplace' => 0],
            ['id' => 4, 'reservation_id' => 2, 'worker_id' => 1, 'date_mission' => $today->copy()->addDay()->toDateString(), 'statut' => 'planifiee', 'remplace' => 0],
        ];

        foreach ($assignments as $a) {
            Assignment::updateOrCreate(['id' => $a['id']], $a);
        }

        Review::updateOrCreate(['id' => 1], [
            'reservation_id' => 1,
            'client_id' => 2,
            'note' => 5,
            'commentaire' => 'Intervention rapide et travail très propre.',
        ]);

        Ad::updateOrCreate(['id' => 1], [
            'titre' => 'Outillage Pro Casablanca -20%',
            'image' => null,
            'emplacement' => 'haut',
            'date_debut' => $today->copy()->subDays(5)->toDateString(),
            'date_fin' => $today->copy()->addDays(25)->toDateString(),
            'affichages' => 142,
            'actif' => true,
        ]);

        Ad::updateOrCreate(['id' => 2], [
            'titre' => 'Matériaux de construction Atlas',
            'image' => null,
            'emplacement' => 'cote',
            'date_debut' => $today->toDateString(),
            'date_fin' => $today->copy()->addDays(30)->toDateString(),
            'affichages' => 87,
            'actif' => false,
        ]);
    }
}
