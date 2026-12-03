<?php

namespace App\Http\Requests;

use App\Enums\RoleUtilisateur;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation (POST) ou modification (PUT) d'un utilisateur par le gerant.
 * En modification, le mot de passe est facultatif : s'il est renseigne, il est reinitialise.
 */
class UtilisateurRequest extends FormRequest
{
    use ReglesUtilisateur;

    public function authorize(): bool
    {
        return true; // l'acces est controle par le middleware role:GERANT
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('login')) {
            $this->merge(['login' => $this->normaliserLogin($this->input('login'))]);
        }
    }

    public function rules(): array
    {
        $idUtilisateur = $this->route('idUtilisateur');
        $estCreation = $idUtilisateur === null;

        return [
            'nomPrenom' => ['required', 'string', 'max:150'],
            'login' => $this->reglesLogin($estCreation ? null : (int) $idUtilisateur),
            'role' => ['required', Rule::enum(RoleUtilisateur::class)],
            'actif' => ['sometimes', 'boolean'],
            'motDePasse' => $this->reglesMotDePasse($estCreation),
            'confirmationMotDePasse' => [$estCreation ? 'required' : 'required_with:motDePasse', 'nullable', 'same:motDePasse'],
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->messagesLogin('login'),
            'confirmationMotDePasse.same' => 'Les deux mots de passe ne sont pas identiques.',
            'confirmationMotDePasse.required' => 'Veuillez confirmer le mot de passe.',
            'confirmationMotDePasse.required_with' => 'Veuillez confirmer le mot de passe.',
        ];
    }
}
