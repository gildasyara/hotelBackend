<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base CENTRALE - Abonnement d'une Societe a une Formule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abonnement', function (Blueprint $table) {
            $table->id('idAbonnement');
            $table->date('dateDebut');
            $table->date('dateFin');
            $table->unsignedTinyInteger('periodicite')->comment('Duree en mois (1, 3, 6, 12...)');
            $table->string('statut', 20)->default('ESSAI')->comment('Enum StatutAbonnement');
            $table->foreignId('idSociete')->constrained('societe', 'idSociete')->restrictOnDelete();
            $table->foreignId('idFormule')->constrained('formule', 'idFormule')->restrictOnDelete();
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();

            $table->index(['idSociete', 'statut', 'dateFin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abonnement');
    }
};
