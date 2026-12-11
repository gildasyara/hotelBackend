<?php

namespace App\Http\Requests;

use App\Enums\TypePiece;
use App\Models\hotel\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation (POST) ou modification (PUT) d'une fiche client (gerant, receptionniste).
 *
 * Obligatoires : nom et prenom, type et numero de piece (exiges par la fiche de police).
 * Le numero de piece est enregistre en majuscules et sans espaces, pour reperer les doublons.
 */
class ClientRequest extends FormRequest
{
    private const CHAMPS_TEXTE = [
        'nomPrenom', 'lieuNaissance', 'nationalite', 'profession', 'adresse', 'lieuDelivrancePiece', 'telephone',
    ];

    public function authorize(): bool
    {
        return true; // l'acces est controle par le middleware role:GERANT,RECEPTIONNISTE
    }

    protected function prepareForValidation(): void
    {
        $nettoyes = [];

        foreach (self::CHAMPS_TEXTE as $champ) {
            if (is_string($this->input($champ))) {
                $valeur = preg_replace('/\s+/u', ' ', trim($this->input($champ)));
                $nettoyes[$champ] = $valeur === '' ? null : $valeur;
            }
        }

        if (is_string($this->input('numeroPiece'))) {
            $numero = mb_strtoupper(preg_replace('/\s+/u', '', $this->input('numeroPiece')));
            $nettoyes['numeroPiece'] = $numero === '' ? null : $numero;
        }

        $this->merge($nettoyes);
    }

    public function rules(): array
    {
        return [
            'nomPrenom' => ['required', 'string', 'max:150'],
            'dateNaissance' => ['nullable', 'date', 'before:today'],
            'lieuNaissance' => ['nullable', 'string', 'max:100'],
            'nationalite' => ['nullable', 'string', 'max:100'],
            'profession' => ['nullable', 'string', 'max:100'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'typePiece' => ['required', Rule::enum(TypePiece::class)],
            'numeroPiece' => [
                'required', 'string', 'max:50',
                Rule::unique(Client::class, 'numeroPiece')
                    ->where('typePiece', $this->input('typePiece'))
                    ->ignore($this->route('idClient'), 'idClient'),
            ],
            'dateDelivrancePiece' => [
                'nullable', 'date', 'before_or_equal:today',
                // Comparee a la date de naissance seulement si celle-ci est renseignee.
                ...($this->filled('dateNaissance') ? ['after:dateNaissance'] : []),
            ],
            'lieuDelivrancePiece' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'numeroPiece.unique' => 'Un client est déjà enregistré avec cette pièce d\'identité.',
            'dateNaissance.before' => 'La date de naissance doit être passée.',
            'dateDelivrancePiece.before_or_equal' => 'La date de délivrance ne peut pas être dans le futur.',
            'dateDelivrancePiece.after' => 'La date de délivrance doit être après la date de naissance.',
        ];
    }
}
