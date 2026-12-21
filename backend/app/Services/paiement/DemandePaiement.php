<?php

namespace App\Services\paiement;

use App\Enums\ModePaiement;

/**
 * Ce qui est envoye a l'operateur pour un paiement par code OTP.
 */
final readonly class DemandePaiement
{
    public function __construct(
        /** Reference unique de la plateforme (TransactionPaiement.reference). */
        public string $reference,
        public ModePaiement $operateur,
        /** Numero du client, 8 chiffres sans indicatif. */
        public string $numeroTelephone,
        public string $codeOtp,
        /** Montant en francs CFA, sans decimales. */
        public int $montant,
    ) {}
}
