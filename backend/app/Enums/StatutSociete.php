<?php

namespace App\Enums;

/**
 * Statut d'une societe / hotel sur la plateforme (base centrale).
 */
enum StatutSociete: string
{
    case ACTIVE = 'ACTIVE';
    case SUSPENDUE = 'SUSPENDUE';

    /**
     * Libelle lisible a afficher dans l'interface.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::SUSPENDUE => 'Suspendue',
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
