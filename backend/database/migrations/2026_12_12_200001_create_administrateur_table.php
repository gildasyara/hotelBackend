<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M7 : administrateurs de la plateforme (base centrale). Ils ne sont rattaches a aucun hotel ;
 * leurs comptes sont crees par la commande php artisan gestionhotel:admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrateur', function (Blueprint $table) {
            $table->id('idAdministrateur');
            $table->string('nomPrenom', 150);
            $table->string('login', 50)->unique();
            $table->string('motDePasse');
            $table->boolean('actif')->default(true);
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administrateur');
    }
};
