<?php

namespace App\Http\Resources;

use App\Models\central\Societe;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Societe (hotel) telle que renvoyee a ses utilisateurs.
 * Le nom de la base (nomBase) n'est jamais expose.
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
            'logo' => $this->logo,
            'statut' => $this->statut->value,
            'dateInscription' => $this->dateInscription?->toDateString(),
        ];
    }
}
