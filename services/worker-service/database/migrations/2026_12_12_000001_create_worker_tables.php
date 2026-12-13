<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trades', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100)->unique();
            $table->decimal('tarif_journalier', 10, 2);
            $table->timestamps();
        });

        Schema::create('workers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->foreignId('trade_id')->constrained('trades')->restrictOnDelete();
            $table->string('nom', 100);
            $table->string('email', 150);
            $table->string('telephone', 30)->nullable();
            $table->string('specialites', 255)->nullable();
            $table->decimal('salaire_mensuel', 10, 2);
            $table->enum('statut', ['actif', 'inactif'])->default('actif')->index();
            $table->timestamps();
        });

        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained('workers')->cascadeOnDelete();
            $table->date('date_absence')->index();
            $table->string('motif', 255)->nullable();
            $table->boolean('justifiee')->default(false);
            $table->enum('statut', ['en_attente', 'validee', 'refusee'])->default('en_attente')->index();
            $table->decimal('retenue', 10, 2)->default(0.00);
            $table->unsignedBigInteger('assignment_id')->nullable()->index();
            $table->foreignId('remplacant_id')->nullable()->constrained('workers')->nullOnDelete();
            $table->timestamps();

            $table->unique(['worker_id', 'date_absence'], 'une_absence_par_jour');
        });

        Schema::create('salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained('workers')->cascadeOnDelete();
            $table->unsignedTinyInteger('mois');
            $table->unsignedSmallInteger('annee');
            $table->decimal('salaire_base', 10, 2);
            $table->unsignedInteger('jours_absence')->default(0);
            $table->decimal('retenues', 10, 2)->default(0.00);
            $table->decimal('salaire_net', 10, 2);
            $table->enum('statut', ['a_payer', 'paye'])->default('a_payer');
            $table->timestamps();

            $table->unique(['worker_id', 'mois', 'annee'], 'une_fiche_par_mois');
            $table->index(['annee', 'mois'], 'idx_salaries_periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salaries');
        Schema::dropIfExists('absences');
        Schema::dropIfExists('workers');
        Schema::dropIfExists('trades');
    }
};
