<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConnexionRequest;
use App\Http\Requests\InscriptionRequest;
use App\Http\Resources\HotelResource;
use App\Http\Resources\UtilisateurResource;
use App\Models\central\Utilisateur;
use App\Services\AbonnementService;
use App\Services\InscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inscription d'un hotel, connexion, deconnexion, utilisateur connecte.
 */
class AuthentificationController extends Controller
{
    /** Nom donne aux jetons Sanctum crees a la connexion. */
    private const NOM_JETON = 'session';

    /**
     * POST /api/inscription : cree l'hotel, sa base et son gerant, puis connecte le gerant.
     */
    public function inscrire(InscriptionRequest $request, InscriptionService $inscriptionService): JsonResponse
    {
        $gerant = $inscriptionService->inscrire(
            $request->validated('hotel'),
            $request->validated('gerant'),
        );

        return $this->reponseSession($gerant, Response::HTTP_CREATED);
    }

    /**
     * POST /api/connexion : { login, motDePasse } -> { jeton, utilisateur, hotel }
     */
    public function connecter(ConnexionRequest $request): JsonResponse
    {
        $utilisateur = Utilisateur::with('societe')->where('login', $request->validated('login'))->first();

        // Meme message que le login soit inconnu ou le mot de passe faux (ne pas reveler les logins existants).
        if ($utilisateur === null || ! Hash::check($request->validated('motDePasse'), $utilisateur->motDePasse)) {
            throw ValidationException::withMessages([
                'login' => 'Identifiant ou mot de passe incorrect.',
            ]);
        }

        if (! $utilisateur->actif) {
            abort(Response::HTTP_FORBIDDEN, 'Ce compte est désactivé. Contactez le gérant de votre hôtel.');
        }

        if (! $utilisateur->societe->estActive()) {
            abort(Response::HTTP_FORBIDDEN, 'Cet hôtel est suspendu. Contactez le support.');
        }

        return $this->reponseSession($utilisateur);
    }

    /**
     * POST /api/deconnexion : revoque le jeton utilise pour cette requete.
     */
    public function deconnecter(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Vous êtes déconnecté.']);
    }

    /**
     * GET /api/moi : utilisateur connecte et son hotel (rechargement de l'application).
     */
    public function moi(Request $request): JsonResponse
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $request->user();

        return response()->json([
            'utilisateur' => new UtilisateurResource($utilisateur),
            'hotel' => new HotelResource($utilisateur->societe),
            'abonnement' => app(AbonnementService::class)->situation($utilisateur->societe),
        ]);
    }

    private function reponseSession(Utilisateur $utilisateur, int $statut = Response::HTTP_OK): JsonResponse
    {
        $jeton = $utilisateur->createToken(self::NOM_JETON);

        return response()->json([
            'jeton' => $jeton->plainTextToken,
            'expiration' => $jeton->accessToken->expires_at?->toIso8601String()
                ?? now()->addMinutes((int) config('sanctum.expiration'))->toIso8601String(),
            'utilisateur' => new UtilisateurResource($utilisateur),
            'hotel' => new HotelResource($utilisateur->societe),
            // M7 : etat de l'abonnement (bandeau d'avertissement, consultation seule).
            'abonnement' => app(AbonnementService::class)->situation($utilisateur->societe),
        ], $statut);
    }
}
