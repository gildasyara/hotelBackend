<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mot de passe provisoire : fixe par quelqu'un d'autre (gerant ou administrateur de la plateforme).
 * L'utilisateur doit en choisir un nouveau avant de pouvoir utiliser le logiciel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utilisateur', function (Blueprint $table) {
            $table->boolean('motDePasseProvisoire')->default(false)->after('motDePasse')
                ->comment('Vrai tant que l\'utilisateur n\'a pas choisi son propre mot de passe');
        });
    }

    public function down(): void
    {
        Schema::table('utilisateur', function (Blueprint $table) {
            $table->dropColumn('motDePasseProvisoire');
        });
    }
};
