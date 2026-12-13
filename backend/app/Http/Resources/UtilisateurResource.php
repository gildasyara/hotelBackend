<?php

namespace App\Http\Resources;

use App\Models\central\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Utilisateur tel que renvoye par l'API (jamais le mot de passe).
 *
 * @mixin Utilisateur
 */
class UtilisateurResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idUtilisateur' => $this->idUtilisateur,
            'nomPrenom' => $this->nomPrenom,
            'login' => $this->login,
            'role' => $this->role->value,
            'roleLibelle' => $this->role->libelle(),
            'actif' => $this->actif,
            // Vrai : l'utilisateur doit choisir son propre mot de passe avant de continuer.
            'motDePasseProvisoire' => $this->motDePasseProvisoire,
            'dateCreation' => $this->dateCreation?->toIso8601String(),
        ];
    }
}
