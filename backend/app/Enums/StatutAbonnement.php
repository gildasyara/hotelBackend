<?php

namespace App\Enums;

/**
 * Statut d'un abonnement SaaS (base centrale).
 */
enum StatutAbonnement: string
{
    case ESSAI = 'ESSAI';
    case ACTIF = 'ACTIF';
    case EXPIRE = 'EXPIRE';
    case RESILIE = 'RESILIE';

    /**
     * Libelle lisible a afficher dans l'interface.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::ESSAI => 'Essai',
            self::ACTIF => 'Actif',
            self::EXPIRE => 'Expiré',
            self::RESILIE => 'Résilié',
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
