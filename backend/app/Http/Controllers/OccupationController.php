<?php

namespace App\Http\Controllers;

use App\Enums\ModePaiement;
use App\Http\Requests\ArriveeRequest;
use App\Http\Requests\PaiementRequest;
use App\Http\Requests\SejourRequest;
use App\Http\Resources\OccupationResource;
use App\Models\hotel\Occupation;
use App\Services\DocumentSejourService;
use App\Services\OccupationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Sejours (base de l'hotel : occupation, paiementoccupation).
 *
 * Lecture et documents : tous les roles. Arrivee, modification, versements, depart :
 * gerant et receptionniste. Suppression d'un versement saisi par erreur : gerant.
 */
class OccupationController extends Controller
{
    private const PAR_PAGE_DEFAUT = 25;

    private const PAR_PAGE_MAX = 100;

    /** Statuts du filtre de la liste. */
    private const STATUTS = ['EN_COURS', 'TERMINE'];

    public function __construct(
        private readonly OccupationService $service,
        private readonly DocumentSejourService $documents,
    ) {}

    /**
     * GET /api/occupations?statut=EN_COURS|TERMINE&recherche=&du=&au=&page=&parPage=
     * du / au : sejours dont l'arrivee est dans la periode.
     * En cours : departs prevus les plus proches d'abord ; sinon arrivees les plus recentes d'abord.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtres = $request->validate([
            'statut' => ['nullable', Rule::in(self::STATUTS)],
            'recherche' => ['nullable', 'string', 'max:100'],
            'du' => ['nullable', 'date_format:Y-m-d'],
            'au' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:du'],
            'parPage' => ['nullable', 'integer', 'min:1', 'max:'.self::PAR_PAGE_MAX],
        ]);

        $statut = $filtres['statut'] ?? null;
        $recherche = trim($filtres['recherche'] ?? '');

        $occupations = Occupation::query()
            ->with(['client', 'chambre.categorieChambre', 'reservation'])
            ->when($statut === 'EN_COURS', fn ($requete) => $requete->whereNull('dateDepart'))
            ->when($statut === 'TERMINE', fn ($requete) => $requete->whereNotNull('dateDepart'))
            ->when($filtres['du'] ?? null, fn ($requete, $du) => $requete->where('dateArrivee', '>=', $du))
            ->when($filtres['au'] ?? null, fn ($requete, $au) => $requete->where('dateArrivee', '<=', $au))
            ->when($recherche !== '', function ($requete) use ($recherche) {
                $motif = '%'.addcslashes($recherche, '%_\\').'%';

                $requete->where(fn ($ou) => $ou
                    ->where('numeroOccupation', 'like', $motif)
                    ->orWhereHas('client', fn ($client) => $client->where('nomPrenom', 'like', $motif))
                    ->orWhereHas('chambre', fn ($chambre) => $chambre->where('numeroChambre', 'like', $motif)));
            })
            ->when(
                $statut === 'EN_COURS',
                fn ($requete) => $requete->orderBy('dateArrivee')->orderBy('idOccupation'),
                fn ($requete) => $requete->orderByDesc('dateArrivee')->orderByDesc('idOccupation'),
            )
            ->paginate($filtres['parPage'] ?? self::PAR_PAGE_DEFAUT);

        return OccupationResource::collection($occupations);
    }

    /**
     * GET /api/occupations/{idOccupation} : avec ses versements.
     */
    public function show(int $idOccupation): OccupationResource
    {
        return $this->ressource(Occupation::findOrFail($idOccupation));
    }

    /**
     * POST /api/occupations : arrivee du client (avec ou sans reservation).
     */
    public function store(ArriveeRequest $request): JsonResponse
    {
        $occupation = $this->service->arriver($request->validated(), $request->user());

        return $this->ressource($occupation)->response()->setStatusCode(HttpResponse::HTTP_CREATED);
    }

    /**
     * PUT /api/occupations/{idOccupation} : prolonger, changer le prix ou les informations.
     */
    public function update(SejourRequest $request, int $idOccupation): OccupationResource
    {
        $occupation = $this->service->modifier(Occupation::findOrFail($idOccupation), $request->validated());

        return $this->ressource($occupation);
    }

    /**
     * POST /api/occupations/{idOccupation}/paiements
     */
    public function encaisser(PaiementRequest $request, int $idOccupation): OccupationResource
    {
        $occupation = $this->service->encaisser(
            Occupation::findOrFail($idOccupation),
            (float) $request->validated('montant'),
            ModePaiement::from($request->validated('modePaiement')),
            $request->user(),
        );

        return $this->ressource($occupation);
    }

    /**
     * DELETE /api/occupations/{idOccupation}/paiements/{idPaiementOccupation} (gerant)
     */
    public function supprimerPaiement(int $idOccupation, int $idPaiementOccupation): OccupationResource
    {
        $occupation = $this->service->supprimerPaiement(Occupation::findOrFail($idOccupation), $idPaiementOccupation);

        return $this->ressource($occupation);
    }

    /**
     * POST /api/occupations/{idOccupation}/depart : { montant?, modePaiement? }
     */
    public function depart(PaiementRequest $request, int $idOccupation): OccupationResource
    {
        $mode = $request->validated('modePaiement');

        $occupation = $this->service->partir(
            Occupation::findOrFail($idOccupation),
            (float) ($request->validated('montant') ?? 0),
            $mode === null ? null : ModePaiement::from($mode),
            $request->user(),
        );

        return $this->ressource($occupation);
    }

    /**
     * GET /api/occupations/{idOccupation}/facture : PDF (provisoire tant que le client est la).
     */
    public function facture(Request $request, int $idOccupation): Response
    {
        return $this->documents->facture($this->chargerPourDocument($idOccupation), $request->user()->societe);
    }

    /**
     * GET /api/occupations/{idOccupation}/fiche-police : PDF
     */
    public function fichePolice(Request $request, int $idOccupation): Response
    {
        return $this->documents->fichePolice($this->chargerPourDocument($idOccupation), $request->user()->societe);
    }

    // ------------------------------------------------------------------

    private function chargerPourDocument(int $idOccupation): Occupation
    {
        return Occupation::with(['client', 'chambre.categorieChambre', 'reservation', 'paiements'])->findOrFail($idOccupation);
    }

    private function ressource(Occupation $occupation): OccupationResource
    {
        return new OccupationResource($occupation->fresh(['client', 'chambre.categorieChambre', 'reservation', 'paiements']));
    }
}
