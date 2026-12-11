<?php

namespace App\Http\Requests;

use App\Enums\MoyenTransport;
use App\Services\OccupationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Modification d'un sejour en cours (PUT /api/occupations/{id}) : duree prevue, personnes, prix,
 * informations de la fiche de police. Base des regles de l'arrivee (ArriveeRequest).
 */
class SejourRequest extends FormRequest
{
    protected const CHAMPS_TEXTE = ['provenance', 'destination', 'motif', 'immatriculation'];

    public function authorize(): bool
    {
        return true; // l'acces est controle par le middleware role:GERANT,RECEPTIONNISTE
    }

    protected function prepareForValidation(): void
    {
        $nettoyes = [];

        foreach ([...self::CHAMPS_TEXTE, 'moyenTransport', 'modePaiement', 'prixNuitee', 'montantVerse'] as $champ) {
            if (is_string($this->input($champ))) {
                $valeur = preg_replace('/\s+/u', ' ', trim($this->input($champ)));
                $nettoyes[$champ] = $valeur === '' ? null : $valeur;
            }
        }

        if (isset($nettoyes['immatriculation'])) {
            $nettoyes['immatriculation'] = mb_strtoupper($nettoyes['immatriculation']);
        }

        $this->merge($nettoyes);
    }

    public function rules(): array
    {
        return [
            'nombreNuitees' => ['required', 'integer', 'min:1', 'max:'.OccupationService::NUITEES_MAX],
            'nombrePersonnes' => ['required', 'integer', 'min:1', 'max:20'],
            'prixNuitee' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'provenance' => ['nullable', 'string', 'max:100'],
            'destination' => ['nullable', 'string', 'max:100'],
            'motif' => ['nullable', 'string', 'max:150'],
            'moyenTransport' => ['nullable', Rule::enum(MoyenTransport::class)],
            'immatriculation' => ['nullable', 'string', 'max:30'],
        ];
    }
}
