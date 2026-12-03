<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base HOTEL - Chambre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chambre', function (Blueprint $table) {
            $table->id('idChambre');
            $table->string('numeroChambre', 20)->unique();
            $table->unsignedTinyInteger('nombreLits')->default(1);
            $table->unsignedTinyInteger('capacite')->default(1)->comment('Nombre maximum de personnes');
            $table->boolean('climatisation')->default(false);
            $table->boolean('television')->default(false);
            $table->boolean('ventile')->default(false);
            $table->decimal('prix', 12, 2)->comment('Prix de la nuitee');
            $table->string('etat', 20)->default('LIBRE')->index()->comment('Enum EtatChambre');
            $table->foreignId('idCategorieChambre')->constrained('categoriechambre', 'idCategorieChambre')->restrictOnDelete();
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chambre');
    }
};
