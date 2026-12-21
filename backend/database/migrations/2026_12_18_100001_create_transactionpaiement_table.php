<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base CENTRALE - TransactionPaiement : paiement en ligne d'un abonnement par le gerant
 * (Orange Money ou Moov Money, avec un code OTP). Chaque tentative est gardee, reussie ou non.
 * Le code OTP n'est jamais enregistre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactionpaiement', function (Blueprint $table) {
            $table->id('idTransactionPaiement');
            $table->string('reference', 40)->unique()->comment('Reference de la plateforme, envoyee a l\'operateur');
            $table->foreignId('idSociete')->constrained('societe', 'idSociete')->restrictOnDelete();
            $table->foreignId('idUtilisateur')->nullable()->constrained('utilisateur', 'idUtilisateur')->nullOnDelete();
            $table->foreignId('idFormule')->constrained('formule', 'idFormule')->restrictOnDelete();
            $table->unsignedSmallInteger('nombreMois');
            $table->decimal('montant', 12, 2);
            $table->string('operateur', 20)->comment('Enum ModePaiement : ORANGE_MONEY ou MOOV_MONEY');
            $table->string('numeroTelephone', 20);
            $table->string('statut', 20)->comment('Enum StatutTransaction');
            $table->string('referenceOperateur', 100)->nullable()->comment('Numero de transaction donne par l\'operateur');
            $table->string('message', 255)->nullable()->comment('Motif du refus');
            $table->foreignId('idPaiementAbonnement')->nullable()
                ->constrained('paiementabonnement', 'idPaiementAbonnement')->nullOnDelete();
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();

            $table->index(['idSociete', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactionpaiement');
    }
};
