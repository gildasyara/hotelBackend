<?php

namespace App\Enums;

/**
 * Role d'un utilisateur au sein de son hotel (base centrale).
 */
enum RoleUtilisateur: string
{
    case GERANT = 'GERANT';
    case RECEPTIONNISTE = 'RECEPTIONNISTE';
    case COMPTABLE = 'COMPTABLE';

    /**
     * Libelle lisible a afficher dans l'interface.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::GERANT => 'Gérant',
            self::RECEPTIONNISTE => 'Réceptionniste',
            self::COMPTABLE => 'Comptable',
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
