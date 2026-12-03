<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base CENTRALE - PaiementAbonnement : reglement d'un abonnement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiementabonnement', function (Blueprint $table) {
            $table->id('idPaiement');
            $table->dateTime('datePaiement');
            $table->decimal('montant', 12, 2);
            $table->string('modePaiement', 20)->comment('Enum ModePaiement');
            $table->string('reference', 100)->nullable()->comment('Reference de transaction (Orange Money, recu...)');
            $table->foreignId('idAbonnement')->constrained('abonnement', 'idAbonnement')->restrictOnDelete();
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiementabonnement');
    }
};
