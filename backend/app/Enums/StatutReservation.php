<?php

namespace App\Enums;

/**
 * Statut d'une reservation (base hotel).
 */
enum StatutReservation: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case CONFIRMEE = 'CONFIRMEE';
    case ANNULEE = 'ANNULEE';
    case CONVERTIE = 'CONVERTIE';

    /**
     * Libelle lisible a afficher dans l'interface.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::CONFIRMEE => 'Confirmée',
            self::ANNULEE => 'Annulée',
            self::CONVERTIE => 'Convertie en occupation',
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
