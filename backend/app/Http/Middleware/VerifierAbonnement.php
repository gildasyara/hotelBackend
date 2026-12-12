<?php

namespace App\Http\Middleware;

use App\Services\AbonnementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Abonnement expire (delai de grace depasse) : consultation seule.
 * Les lectures (GET) restent possibles, y compris les impressions ; toute modification est refusee
 * avec le code 402 et un message clair. Le changement de mot de passe reste permis.
 *
 * A placer apres "hotel".
 */
class VerifierAbonnement
{
    /** Modifications permises meme en consultation seule. */
    private const CHEMINS_TOUJOURS_PERMIS = ['api/moi/*'];

    public function __construct(private readonly AbonnementService $abonnements) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || $request->is(...self::CHEMINS_TOUJOURS_PERMIS)) {
            return $next($request);
        }

        $situation = $this->abonnements->situation($request->user()->societe);

        if ($situation['lectureSeule']) {
            abort(Response::HTTP_PAYMENT_REQUIRED, $situation['message'].' Le gérant peut voir comment payer dans « Abonnement ».');
        }

        return $next($request);
    }
}
