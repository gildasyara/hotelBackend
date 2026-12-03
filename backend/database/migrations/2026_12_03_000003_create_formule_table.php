<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base CENTRALE - Formule : offre d'abonnement (Basique, Standard, Premium...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formule', function (Blueprint $table) {
            $table->id('idFormule');
            $table->string('designation', 50)->unique();
            $table->decimal('prixMensuel', 12, 2);
            $table->unsignedInteger('nombreChambresMax')->nullable()->comment('NULL = illimite');
            $table->unsignedInteger('nombreUtilisateursMax');
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formule');
    }
};
