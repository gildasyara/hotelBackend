<?php

namespace App\Enums;

/**
 * Statut d'un paiement en ligne (TransactionPaiement).
 */
enum StatutTransaction: string
{
    /** Demande envoyee a l'operateur, reponse pas encore recue (ou paiement a enregistrer). */
    case EN_ATTENTE = 'EN_ATTENTE';
    case REUSSIE = 'REUSSIE';
    case ECHOUEE = 'ECHOUEE';

    /**
     * Libelle lisible a afficher dans l'interface.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::REUSSIE => 'Réussie',
            self::ECHOUEE => 'Échouée',
        };
    }

    /**
     * Liste des valeurs (utile pour la validation : Rule::in(...)).
     *
     * @return list<string>
     */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
