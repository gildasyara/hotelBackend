<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaiementEnLigneRequest;
use App\Http\Resources\AbonnementResource;
use App\Http\Resources\PaiementAbonnementResource;
use App\Models\central\Formule;
use App\Services\AbonnementService;
use App\Services\PaiementEnLigneService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Abonnement de l'hotel, vu par son gerant (M7).
 */
class AbonnementController extends Controller
{
    public function __construct(
        private readonly AbonnementService $abonnements,
        private readonly PaiementEnLigneService $paiementsEnLigne,
    ) {}

    /**
     * GET /api/abonnement : situation, utilisation des limites, historique, formules, comment payer
     * (coordonnees de la plateforme et paiement en ligne).
     */
    public function show(Request $request): JsonResponse
    {
        $societe = $request->user()->societe;

        return response()->json([
            'situation' => $this->abonnements->situation($societe),
            'utilisation' => $this->abonnements->utilisation($societe),
            'historique' => AbonnementResource::collection(
                $societe->abonnements()->with(['formule', 'paiements.transaction'])->orderByDesc('dateFin')->get()
            ),
            'formules' => Formule::query()->orderBy('prixMensuel')->get()
                ->map(fn (Formule $formule) => $this->abonnements->formuleEnTableau($formule)),
            'contact' => config('gestionhotel.plateforme'),
            'paiementEnLigne' => $this->paiementsEnLigne->informations(),
        ]);
    }

    /**
     * POST /api/abonnement/paiement-en-ligne : { idFormule, nombreMois, operateur, numeroTelephone, codeOtp }.
     * Possible meme en consultation seule (c'est justement pour en sortir).
     */
    public function payerEnLigne(PaiementEnLigneRequest $request): JsonResponse
    {
        $societe = $request->user()->societe;
        $transaction = $this->paiementsEnLigne->payer($societe, $request->user(), $request->validated());

        return response()->json([
            'reference' => $transaction->reference,
            'referenceOperateur' => $transaction->referenceOperateur,
            'paiement' => new PaiementAbonnementResource($transaction->paiement),
            'situation' => $this->abonnements->situation($societe),
        ], Response::HTTP_CREATED);
    }
}
