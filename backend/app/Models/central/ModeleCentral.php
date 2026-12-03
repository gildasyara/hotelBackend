<?php

namespace App\Models\central;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Classe de base des modeles de la base CENTRALE.
 *
 * - Toujours sur la connexion centrale, meme quand le backend a bascule sur la base d'un hotel.
 * - Colonnes de suivi nommees en camelCase (dateCreation / dateModification).
 */
abstract class ModeleCentral extends Model
{
    use CentralConnection;

    const CREATED_AT = 'dateCreation';

    const UPDATED_AT = 'dateModification';
}
