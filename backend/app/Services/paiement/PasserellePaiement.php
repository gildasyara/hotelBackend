<?php

namespace App\Services\paiement;

/**
 * Porte vers un operateur de paiement mobile (Orange Money, Moov Money), directement ou par un
 * intermediaire. Le client a genere un code OTP sur son telephone (par exemple *144*4*6*montant#
 * chez Orange) ; la passerelle transmet son numero, ce code et le montant a l'operateur, qui
 * verifie le code, debite le client et repond.
 *
 * Choisie dans config/gestionhotel.php (PAIEMENT_PASSERELLE). Pour brancher un vrai operateur :
 * ecrire une classe qui implemente cette interface, puis l'ajouter dans AppServiceProvider.
 */
interface PasserellePaiement
{
    /** Le paiement en ligne peut-il etre propose aux hotels ? */
    public function estDisponible(): bool;

    /** Passerelle d'essai : aucun argent ne circule. */
    public function estSimulation(): bool;

    /**
     * Envoie le paiement a l'operateur et attend sa reponse.
     * Un refus de l'operateur (code faux, solde insuffisant) est un resultat, pas une exception ;
     * une exception signifie que l'operateur n'a pas pu etre joint ou a repondu de facon inattendue.
     */
    public function payer(DemandePaiement $demande): ResultatPaiement;
}
