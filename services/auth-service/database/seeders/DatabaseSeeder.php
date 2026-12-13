<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Jeu de données initiales des utilisateurs (aligné avec database/seed.sql).
     */
    public function run(): void
    {
        $adminPass = Hash::make('admin123');
        $clientPass = Hash::make('client123');
        $workerPass = Hash::make('ouvrier123');

        $users = [
            ['id' => 1, 'nom' => 'Admin LocaOuvriers', 'email' => 'admin@test.com', 'mot_de_passe' => $adminPass, 'telephone' => '0600000000', 'adresse' => 'Siège Casablanca', 'role' => 'admin', 'statut' => 'actif'],
            ['id' => 2, 'nom' => 'Client Test', 'email' => 'client@test.com', 'mot_de_passe' => $clientPass, 'telephone' => '0611111111', 'adresse' => '12 rue Mohammed V, Casablanca', 'role' => 'client', 'statut' => 'actif'],
            ['id' => 3, 'nom' => 'Fatima Zahra', 'email' => 'fatima@test.com', 'mot_de_passe' => $clientPass, 'telephone' => '0698765432', 'adresse' => '24 bd Zerktouni, Casablanca', 'role' => 'client', 'statut' => 'actif'],
            ['id' => 4, 'nom' => 'Karim Alaoui', 'email' => 'karim@test.com', 'mot_de_passe' => $clientPass, 'telephone' => '0611223344', 'adresse' => '5 avenue Hassan II, Rabat', 'role' => 'client', 'statut' => 'suspendu'],
            ['id' => 5, 'nom' => 'Hassan Benali', 'email' => 'ouvrier@test.com', 'mot_de_passe' => $workerPass, 'telephone' => '0622222222', 'adresse' => 'Hay Hassani, Casablanca', 'role' => 'ouvrier', 'statut' => 'actif'],
            ['id' => 6, 'nom' => 'Youssef Idrissi', 'email' => 'youssef@test.com', 'mot_de_passe' => $workerPass, 'telephone' => '0633333333', 'adresse' => 'Maârif, Casablanca', 'role' => 'ouvrier', 'statut' => 'actif'],
            ['id' => 7, 'nom' => 'Omar Tahiri', 'email' => 'omar@test.com', 'mot_de_passe' => $workerPass, 'telephone' => '0644444444', 'adresse' => 'Agdal, Rabat', 'role' => 'ouvrier', 'statut' => 'actif'],
            ['id' => 8, 'nom' => 'Ahmed Jardinier', 'email' => 'ahmed@test.com', 'mot_de_passe' => $workerPass, 'telephone' => '0655555555', 'adresse' => 'Ain Diab, Casablanca', 'role' => 'ouvrier', 'statut' => 'actif'],
            ['id' => 9, 'nom' => 'Rachid Tazi', 'email' => 'rachid@test.com', 'mot_de_passe' => $workerPass, 'telephone' => '0666666666', 'adresse' => 'Sidi Bernoussi, Casablanca', 'role' => 'ouvrier', 'statut' => 'actif'],
            ['id' => 10, 'nom' => 'Nabil Peintre', 'email' => 'nabil@test.com', 'mot_de_passe' => $workerPass, 'telephone' => '0677777777', 'adresse' => 'Derb Sultan, Casablanca', 'role' => 'ouvrier', 'statut' => 'actif'],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(['id' => $data['id']], $data);
        }
    }
}
