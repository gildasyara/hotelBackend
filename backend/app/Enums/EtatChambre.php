<?php

namespace App\Enums;

/**
 * Etat d'une chambre (base hotel).
 */
enum EtatChambre: string
{
    case LIBRE = 'LIBRE';
    case OCCUPEE = 'OCCUPEE';
    case A_NETTOYER = 'A_NETTOYER';
    case EN_MAINTENANCE = 'EN_MAINTENANCE';

    /**
     * Libelle lisible a afficher dans l'interface.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::LIBRE => 'Libre',
            self::OCCUPEE => 'Occupée',
            self::A_NETTOYER => 'À nettoyer',
            self::EN_MAINTENANCE => 'En maintenance',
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
