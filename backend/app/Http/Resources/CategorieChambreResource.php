<?php

namespace App\Http\Resources;

use App\Models\hotel\CategorieChambre;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Categorie de chambre, avec son nombre de chambres quand il a ete compte (withCount).
 *
 * @mixin CategorieChambre
 */
class CategorieChambreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idCategorieChambre' => $this->idCategorieChambre,
            'designation' => $this->designation,
            'nombreChambres' => $this->whenCounted('chambres'),
        ];
    }
}
