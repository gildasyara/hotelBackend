<?php

namespace App\Http\Resources;

use App\Models\central\Societe;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Societe (hotel) telle que renvoyee a ses utilisateurs.
 * Ni le nom de la base (nomBase) ni le chemin du logo ne sont exposes :
 * le logo s'obtient par GET /api/hotel/logo.
 *
 * @mixin Societe
 */
class HotelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idSociete' => $this->idSociete,
            'designation' => $this->designation,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'adresse' => $this->adresse,
            'entete' => $this->entete,
            'possedeLogo' => $this->logo !== null,
            'statut' => $this->statut->value,
            'dateInscription' => $this->dateInscription?->toDateString(),
        ];
    }
}
