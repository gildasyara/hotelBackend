<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base HOTEL - Versements d'un sejour (M5).
 *
 * Un sejour peut etre paye en plusieurs fois : chaque versement est une ligne.
 * L'avance de la reservation y est reprise a l'arrivee ; un trop-percu rendu au depart
 * est une ligne de montant negatif. occupation.montantVerse reste la somme des versements.
 * occupation.modePaiement est supprime : le mode est porte par chaque versement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiementoccupation', function (Blueprint $table) {
            $table->id('idPaiementOccupation');
            $table->foreignId('idOccupation')->constrained('occupation', 'idOccupation')->cascadeOnDelete();
            $table->dateTime('datePaiement');
            $table->decimal('montant', 12, 2)->comment('Negatif pour un remboursement');
            $table->string('modePaiement', 20)->comment('Enum ModePaiement');
            $table->string('libelle', 150)->nullable()->comment('Ex. : Avance de la reservation RES-2026-00001');
            $table->unsignedBigInteger('idUtilisateur')->nullable()->comment('Utilisateur (base centrale) ayant encaisse');
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();

            $table->index(['idOccupation', 'datePaiement']);
        });

        Schema::table('occupation', function (Blueprint $table) {
            $table->dropColumn('modePaiement');
        });
    }

    public function down(): void
    {
        Schema::table('occupation', function (Blueprint $table) {
            $table->string('modePaiement', 20)->nullable()->comment('Enum ModePaiement')->after('montantVerse');
        });

        Schema::dropIfExists('paiementoccupation');
    }
};
