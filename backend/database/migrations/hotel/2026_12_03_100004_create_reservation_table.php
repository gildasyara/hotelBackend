<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base HOTEL - Reservation d'une chambre par un client.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation', function (Blueprint $table) {
            $table->id('idReservation');
            $table->string('numeroReservation', 30)->unique();
            $table->date('dateReservation');
            $table->date('dateArriveePrevue');
            $table->time('heureArriveePrevue')->nullable();
            $table->unsignedSmallInteger('nombreNuitees');
            $table->unsignedTinyInteger('nombrePersonnes')->default(1);
            $table->decimal('prixNuitee', 12, 2);
            $table->decimal('montantTotal', 12, 2);
            $table->decimal('avancePayee', 12, 2)->default(0);
            $table->decimal('resteAPayer', 12, 2)->default(0);
            $table->string('modePaiement', 20)->nullable()->comment('Enum ModePaiement (mode de l avance)');
            $table->string('statut', 20)->default('EN_ATTENTE')->index()->comment('Enum StatutReservation');
            $table->date('dateDepartPrevue');
            $table->time('heureDepartPrevue')->nullable();
            $table->foreignId('idClient')->constrained('client', 'idClient')->restrictOnDelete();
            $table->foreignId('idChambre')->constrained('chambre', 'idChambre')->restrictOnDelete();
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();

            // Recherche de disponibilite d'une chambre sur une periode
            $table->index(['idChambre', 'dateArriveePrevue', 'dateDepartPrevue']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation');
    }
};
