<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConnexionRequest;
use App\Models\central\Administrateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Connexion de l'administrateur de la plateforme (M7).
 * La deconnexion passe par POST /api/deconnexion, commune a tous les comptes.
 */
class AdministrateurController extends Controller
{
    private const NOM_JETON = 'administration';

    /**
     * POST /api/admin/connexion : { login, motDePasse } -> { jeton, expiration, administrateur }
     */
    public function connecter(ConnexionRequest $request): JsonResponse
    {
        $administrateur = Administrateur::query()->where('login', $request->validated('login'))->first();

        if ($administrateur === null || ! $administrateur->actif
            || ! Hash::check($request->validated('motDePasse'), $administrateur->motDePasse)) {
            throw ValidationException::withMessages([
                'login' => 'Identifiant ou mot de passe incorrect.',
            ]);
        }

        $jeton = $administrateur->createToken(self::NOM_JETON);

        return response()->json([
            'jeton' => $jeton->plainTextToken,
            'expiration' => $jeton->accessToken->expires_at?->toIso8601String()
                ?? now()->addMinutes((int) config('sanctum.expiration'))->toIso8601String(),
            'administrateur' => $this->enTableau($administrateur),
        ]);
    }

    /**
     * GET /api/admin/moi
     */
    public function moi(Request $request): JsonResponse
    {
        return response()->json(['administrateur' => $this->enTableau($request->user())]);
    }

    private function enTableau(Administrateur $administrateur): array
    {
        return [
            'idAdministrateur' => $administrateur->idAdministrateur,
            'nomPrenom' => $administrateur->nomPrenom,
            'login' => $administrateur->login,
        ];
    }
}
