<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id')->index();
            $table->unsignedBigInteger('trade_id')->index();
            $table->unsignedInteger('nombre_ouvriers')->default(1);
            $table->date('date_debut');
            $table->date('date_fin');
            $table->string('adresse', 255);
            $table->text('description')->nullable();
            $table->decimal('montant', 10, 2);
            $table->enum('statut', [
                'en_attente',
                'acceptee',
                'affectee',
                'en_cours',
                'terminee',
                'refusee',
                'annulee',
            ])->default('en_attente')->index();
            $table->boolean('paye')->default(false);
            $table->timestamps();

            $table->index(['date_debut', 'date_fin'], 'idx_reservations_dates');
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->unsignedBigInteger('worker_id');
            $table->date('date_mission')->index();
            $table->enum('statut', ['planifiee', 'en_cours', 'terminee', 'a_remplacer'])
                ->default('planifiee')
                ->index();
            $table->boolean('remplace')->default(false);
            $table->timestamps();

            $table->unique(['worker_id', 'date_mission'], 'un_ouvrier_par_jour');
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained('reservations')->cascadeOnDelete();
            $table->unsignedBigInteger('client_id')->index();
            $table->unsignedTinyInteger('note');
            $table->text('commentaire')->nullable();
            $table->timestamps();
        });

        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->string('titre', 150);
            $table->string('image', 255)->nullable();
            $table->enum('emplacement', ['haut', 'cote', 'bas'])->default('haut');
            $table->date('date_debut');
            $table->date('date_fin');
            $table->unsignedInteger('affichages')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->index(['actif', 'date_debut', 'date_fin'], 'idx_ads_actif_dates');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ads');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('reservations');
    }
};
