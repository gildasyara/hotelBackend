<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Changement de son propre mot de passe (« Mon compte »).
 */
class ChangementMotDePasseRequest extends FormRequest
{
    use ReglesUtilisateur;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motDePasseActuel' => ['required', 'string', 'current_password:sanctum'],
            'nouveauMotDePasse' => [...$this->reglesMotDePasse(), 'different:motDePasseActuel'],
            'confirmationMotDePasse' => ['required', 'same:nouveauMotDePasse'],
        ];
    }

    public function messages(): array
    {
        return [
            'nouveauMotDePasse.different' => 'Le nouveau mot de passe doit être différent de l\'actuel.',
            'confirmationMotDePasse.same' => 'Les deux mots de passe ne sont pas identiques.',
            'confirmationMotDePasse.required' => 'Veuillez confirmer le nouveau mot de passe.',
        ];
    }
}
