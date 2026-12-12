<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M7 : administrateur qui a enregistre le paiement d'un abonnement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiementabonnement', function (Blueprint $table) {
            $table->foreignId('idAdministrateur')->nullable()->after('idAbonnement')
                ->constrained('administrateur', 'idAdministrateur')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('paiementabonnement', function (Blueprint $table) {
            $table->dropConstrainedForeignId('idAdministrateur');
        });
    }
};
