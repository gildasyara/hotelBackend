<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base HOTEL - Occupation (sejour effectif : check-in / check-out, fiche de police).
 * Peut provenir d'une reservation (idReservation) ou d'un client sans reservation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('occupation', function (Blueprint $table) {
            $table->id('idOccupation');
            $table->string('numeroOccupation', 30)->unique();
            $table->date('dateArrivee');
            $table->time('heureArrivee');
            $table->unsignedSmallInteger('nombreNuitees');
            $table->unsignedTinyInteger('nombrePersonnes')->default(1);
            $table->decimal('prixNuitee', 12, 2);
            $table->decimal('montantTotal', 12, 2);
            $table->decimal('montantVerse', 12, 2)->default(0);
            $table->string('modePaiement', 20)->nullable()->comment('Enum ModePaiement');
            $table->date('dateDepart')->nullable()->comment('Renseignee au check-out');
            $table->time('heureDepart')->nullable();
            $table->string('provenance', 100)->nullable();
            $table->string('destination', 100)->nullable();
            $table->string('motif', 150)->nullable();
            $table->string('moyenTransport', 20)->nullable()->comment('Enum MoyenTransport');
            $table->string('immatriculation', 30)->nullable();
            $table->foreignId('idClient')->constrained('client', 'idClient')->restrictOnDelete();
            $table->foreignId('idChambre')->constrained('chambre', 'idChambre')->restrictOnDelete();
            $table->foreignId('idReservation')->nullable()->constrained('reservation', 'idReservation')->nullOnDelete();
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();

            $table->index(['idChambre', 'dateArrivee']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occupation');
    }
};
