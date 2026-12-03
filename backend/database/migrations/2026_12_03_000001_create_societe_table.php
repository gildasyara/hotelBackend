<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base CENTRALE - Societe : un hotel abonne a la plateforme.
 * C'est le "tenant" de stancl/tenancy : chaque Societe possede sa propre base (nomBase).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('societe', function (Blueprint $table) {
            $table->id('idSociete');
            $table->string('designation', 150);
            $table->string('telephone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('adresse', 255)->nullable();
            $table->string('logo', 255)->nullable()->comment('Chemin du fichier logo');
            $table->text('entete')->nullable()->comment('En-tete des documents imprimes');
            $table->string('nomBase', 64)->nullable()->unique()->comment('Nom de la base MySQL de l hotel');
            $table->date('dateInscription');
            $table->string('statut', 20)->default('ACTIVE')->index()->comment('Enum StatutSociete');
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('societe');
    }
};
