<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomenclature : la cle primaire suit la regle idNomClasse (classe PaiementAbonnement).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiementabonnement', function (Blueprint $table) {
            $table->renameColumn('idPaiement', 'idPaiementAbonnement');
        });
    }

    public function down(): void
    {
        Schema::table('paiementabonnement', function (Blueprint $table) {
            $table->renameColumn('idPaiementAbonnement', 'idPaiement');
        });
    }
};
