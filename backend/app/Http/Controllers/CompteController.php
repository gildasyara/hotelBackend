<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangementMotDePasseRequest;
use App\Models\central\Utilisateur;
use Illuminate\Http\JsonResponse;

/**
 * « Mon compte » : actions de l'utilisateur connecte sur son propre compte.
 */
class CompteController extends Controller
{
    /**
     * PUT /api/moi/mot-de-passe
     * Les autres sessions de l'utilisateur sont fermees ; la session courante reste ouverte.
     */
    public function changerMotDePasse(ChangementMotDePasseRequest $request): JsonResponse
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $request->user();

        // Choisi par l'utilisateur lui-meme : il n'est plus provisoire.
        $utilisateur->update([
            'motDePasse' => $request->validated('nouveauMotDePasse'),
            'motDePasseProvisoire' => false,
        ]);

        $utilisateur->tokens()
            ->whereKeyNot($utilisateur->currentAccessToken()->getKey())
            ->delete();

        return response()->json(['message' => 'Votre mot de passe a été modifié.']);
    }
}
