<?php

namespace App\Enums;

/**
 * Type de piece d'identite d'un client (base hotel).
 */
enum TypePiece: string
{
    case CNIB = 'CNIB';
    case PASSEPORT = 'PASSEPORT';
    case PERMIS_CONDUIRE = 'PERMIS_CONDUIRE';
    case CARTE_CONSULAIRE = 'CARTE_CONSULAIRE';

    /**
     * Libelle lisible a afficher dans l'interface.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::CNIB => 'CNIB',
            self::PASSEPORT => 'Passeport',
            self::PERMIS_CONDUIRE => 'Permis de conduire',
            self::CARTE_CONSULAIRE => 'Carte consulaire',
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
