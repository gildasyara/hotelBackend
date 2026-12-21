<?php

namespace App\Services\paiement;

use Illuminate\Support\Str;

/**
 * Passerelle d'essai, en attendant l'acces a l'API d'Orange Money / Moov Money : aucun argent ne
 * circule. Jamais utilisee sur un serveur de production (voir AppServiceProvider).
 *
 * - code CODE_ACCEPTE : paiement accepte ;
 * - code CODE_SOLDE_INSUFFISANT : refus de l'operateur pour solde insuffisant ;
 * - tout autre code : refus, code invalide ou expire.
 */
final class PasserelleSimulation implements PasserellePaiement
{
    public const CODE_ACCEPTE = '123456';

    public const CODE_SOLDE_INSUFFISANT = '000000';

    public function estDisponible(): bool
    {
        return true;
    }

    public function estSimulation(): bool
    {
        return true;
    }

    public function payer(DemandePaiement $demande): ResultatPaiement
    {
        return match ($demande->codeOtp) {
            self::CODE_ACCEPTE => ResultatPaiement::accepte('SIM-'.Str::upper(Str::random(10))),
            self::CODE_SOLDE_INSUFFISANT => ResultatPaiement::refuse('Solde insuffisant sur le compte '.$demande->operateur->libelle().'.'),
            default => ResultatPaiement::refuse('Code de paiement invalide ou expiré. Générez un nouveau code et réessayez.'),
        };
    }
}
