<?php

namespace App\Models\hotel;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\TenantConnection;

/**
 * Classe de base des modeles de la base d'un HOTEL.
 *
 * - Toujours sur la connexion "tenant" : la base de l'hotel courant.
 *   Utilises sans hotel initialise (middleware InitialiserHotel ou $societe->run()),
 *   ils levent une erreur au lieu d'ecrire par erreur dans la base centrale.
 * - Colonnes de suivi nommees en camelCase (dateCreation / dateModification).
 */
abstract class ModeleHotel extends Model
{
    use TenantConnection;

    const CREATED_AT = 'dateCreation';

    const UPDATED_AT = 'dateModification';
}
