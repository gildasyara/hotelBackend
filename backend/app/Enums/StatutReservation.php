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
     * Statuts d'une reservation "en cours" : elle bloque la chambre sur ses dates
     * et peut encore etre modifiee ou annulee.
     *
     * @return list<self>
     */
    public static function actifs(): array
    {
        return [self::EN_ATTENTE, self::CONFIRMEE];
    }

    public function estActif(): bool
    {
        return in_array($this, self::actifs(), true);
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
