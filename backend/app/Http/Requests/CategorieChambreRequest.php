<?php

namespace App\Http\Requests;

use App\Models\hotel\CategorieChambre;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation (POST) ou modification (PUT) d'une categorie de chambre.
 * Le controle d'unicite porte sur la base de l'hotel courant.
 */
class CategorieChambreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // l'acces est controle par le middleware role:GERANT
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('designation'))) {
            $this->merge(['designation' => trim($this->input('designation'))]);
        }
    }

    public function rules(): array
    {
        return [
            'designation' => [
                'required', 'string', 'max:100',
                Rule::unique(CategorieChambre::class, 'designation')
                    ->ignore($this->route('idCategorieChambre'), 'idCategorieChambre'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'designation.unique' => 'Cette catégorie existe déjà.',
        ];
    }
}
