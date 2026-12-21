<?php

namespace App\Services\paiement;

use LogicException;

/**
 * Paiement en ligne desactive : les hotels paient hors du logiciel et l'administrateur enregistre
 * le paiement (fonctionnement du module M7).
 */
final class PasserelleAucune implements PasserellePaiement
{
    public function estDisponible(): bool
    {
        return false;
    }

    public function estSimulation(): bool
    {
        return false;
    }

    public function payer(DemandePaiement $demande): ResultatPaiement
    {
        throw new LogicException('Le paiement en ligne n\'est pas activé.');
    }
}
