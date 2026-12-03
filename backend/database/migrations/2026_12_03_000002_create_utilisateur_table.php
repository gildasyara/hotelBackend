<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base CENTRALE - Utilisateur : compte de connexion, rattache a une Societe.
 * Le login est unique sur toute la plateforme (identification avant de connaitre l'hotel).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utilisateur', function (Blueprint $table) {
            $table->id('idUtilisateur');
            $table->string('nomPrenom', 150);
            $table->string('login', 50)->unique();
            $table->string('motDePasse');
            $table->string('role', 20)->comment('Enum RoleUtilisateur');
            $table->boolean('actif')->default(true);
            $table->foreignId('idSociete')->constrained('societe', 'idSociete')->restrictOnDelete();
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utilisateur');
    }
};
