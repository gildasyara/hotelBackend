<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Modification des informations de l'hotel par le gerant (le logo a sa propre requete).
 */
class HotelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // l'acces est controle par le middleware role:GERANT
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->only(['designation', 'telephone', 'email', 'adresse', 'entete']))
            ->map(fn ($valeur) => is_string($valeur) ? (trim($valeur) === '' ? null : trim($valeur)) : $valeur)
            ->all());
    }

    public function rules(): array
    {
        return [
            'designation' => ['required', 'string', 'max:150'],
            'telephone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'entete' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
