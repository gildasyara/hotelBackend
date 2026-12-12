<?php

namespace App\Http\Resources;

use App\Models\hotel\Chambre;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Chambre telle que renvoyee par l'API.
 *
 * @mixin Chambre
 */
class ChambreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idChambre' => $this->idChambre,
            'numeroChambre' => $this->numeroChambre,
            'nombreLits' => $this->nombreLits,
            'capacite' => $this->capacite,
            'climatisation' => $this->climatisation,
            'television' => $this->television,
            'ventile' => $this->ventile,
            'prix' => (float) $this->prix,
            'etat' => $this->etat->value,
            'etatLibelle' => $this->etat->libelle(),
            'idCategorieChambre' => $this->idCategorieChambre,
            'categorie' => new CategorieChambreResource($this->whenLoaded('categorieChambre')),
        ];
    }
}
