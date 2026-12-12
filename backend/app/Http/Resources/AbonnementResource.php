<?php

namespace App\Http\Resources;

use App\Models\central\Abonnement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Periode d'abonnement d'un hotel (essai ou payee), avec ses paiements si charges.
 *
 * @mixin Abonnement
 */
class AbonnementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idAbonnement' => $this->idAbonnement,
            'dateDebut' => $this->dateDebut->toDateString(),
            'dateFin' => $this->dateFin->toDateString(),
            'periodicite' => $this->periodicite,
            'statut' => $this->statut->value,
            'statutLibelle' => $this->statut->libelle(),
            'formule' => $this->whenLoaded('formule', fn () => $this->formule->designation),
            'paiements' => PaiementAbonnementResource::collection($this->whenLoaded('paiements')),
        ];
    }
}
