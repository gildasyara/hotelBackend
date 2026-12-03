<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base HOTEL - Client (informations reprises sur la fiche de police).
 * Seul nomPrenom est obligatoire en base : les regles metier seront appliquees par la validation (M3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client', function (Blueprint $table) {
            $table->id('idClient');
            $table->string('nomPrenom', 150)->index();
            $table->date('dateNaissance')->nullable();
            $table->string('lieuNaissance', 100)->nullable();
            $table->string('nationalite', 100)->nullable();
            $table->string('profession', 100)->nullable();
            $table->string('adresse', 255)->nullable();
            $table->string('typePiece', 20)->nullable()->comment('Enum TypePiece');
            $table->string('numeroPiece', 50)->nullable()->index();
            $table->date('dateDelivrancePiece')->nullable();
            $table->string('lieuDelivrancePiece', 100)->nullable();
            $table->string('telephone', 30)->nullable()->index();
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client');
    }
};
