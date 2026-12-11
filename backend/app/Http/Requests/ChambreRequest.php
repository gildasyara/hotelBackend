<?php

namespace App\Http\Requests;

use App\Enums\EtatChambre;
use App\Models\hotel\CategorieChambre;
use App\Models\hotel\Chambre;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation (POST) ou modification (PUT) d'une chambre par le gerant.
 *
 * L'etat n'est choisi qu'a la creation (LIBRE par defaut). Ensuite, il change par
 * PATCH /chambres/{id}/etat, ou automatiquement a l'arrivee et au depart du client (M5).
 */
class ChambreRequest extends FormRequest
{
    /** Nombre maximal de lits ou de personnes dans une chambre. */
    public const NOMBRE_MAX_PAR_CHAMBRE = 20;

    /** Prix maximal d'une nuitee (colonne decimal(12,2)). */
    public const PRIX_MAX = 9999999999;

    public function authorize(): bool
    {
        return true; // l'acces est controle par le middleware role:GERANT
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('numeroChambre'))) {
            $this->merge(['numeroChambre' => trim($this->input('numeroChambre'))]);
        }
    }

    public function rules(): array
    {
        $estCreation = $this->route('idChambre') === null;

        return [
            'numeroChambre' => [
                'required', 'string', 'max:20',
                Rule::unique(Chambre::class, 'numeroChambre')->ignore($this->route('idChambre'), 'idChambre'),
            ],
            'idCategorieChambre' => ['required', 'integer', Rule::exists(CategorieChambre::class, 'idCategorieChambre')],
            'nombreLits' => ['required', 'integer', 'min:1', 'max:'.self::NOMBRE_MAX_PAR_CHAMBRE],
            'capacite' => ['required', 'integer', 'min:1', 'max:'.self::NOMBRE_MAX_PAR_CHAMBRE],
            'climatisation' => ['required', 'boolean'],
            'television' => ['required', 'boolean'],
            'ventile' => ['required', 'boolean'],
            'prix' => ['required', 'numeric', 'min:0', 'max:'.self::PRIX_MAX],
            'etat' => $estCreation
                ? ['sometimes', Rule::in(EtatChambre::etatsManuels())]
                : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'numeroChambre.unique' => 'Ce numéro de chambre existe déjà.',
            'idCategorieChambre.exists' => 'Cette catégorie n\'existe pas.',
            'etat.in' => 'Une nouvelle chambre ne peut pas être « Occupée ».',
            'etat.prohibited' => 'L\'état se modifie avec le bouton « Changer l\'état ».',
        ];
    }
}
