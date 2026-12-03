<?php

namespace App\Enums;

/**
 * Mode de paiement (reservations, occupations et paiements d'abonnement).
 */
enum ModePaiement: string
{
    case ESPECES = 'ESPECES';
    case ORANGE_MONEY = 'ORANGE_MONEY';
    case MOOV_MONEY = 'MOOV_MONEY';
    case CARTE_BANCAIRE = 'CARTE_BANCAIRE';

    /**
     * Libelle lisible a afficher dans l'interface.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::ESPECES => 'Espèces',
            self::ORANGE_MONEY => 'Orange Money',
            self::MOOV_MONEY => 'Moov Money',
            self::CARTE_BANCAIRE => 'Carte bancaire',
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
