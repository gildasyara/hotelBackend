<?php

namespace App\Http\Controllers;

use App\Enums\StatutReservation;
use App\Http\Requests\ReservationRequest;
use App\Http\Resources\ChambreResource;
use App\Http\Resources\ReservationResource;
use App\Models\hotel\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reservations de chambres (base de l'hotel : reservation).
 *
 * Lecture : tous les roles. Creation, modification, confirmation, annulation :
 * gerant et receptionniste. Une reservation n'est jamais supprimee : annulee, elle reste
 * dans l'historique et libere la chambre.
 */
class ReservationController extends Controller
{
    private const PAR_PAGE_DEFAUT = 25;

    private const PAR_PAGE_MAX = 100;

    /** Periode maximale affichee par le planning, en jours. */
    public const PLANNING_JOURS_MAX = 62;

    public function __construct(private readonly ReservationService $service) {}

    /**
     * GET /api/reservations?recherche=&statut=&du=&au=&idClient=&aArriver=&page=&parPage=
     * du / au : reservations dont le sejour prevu touche cette periode.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtres = $request->validate([
            'recherche' => ['nullable', 'string', 'max:100'],
            'statut' => ['nullable', Rule::enum(StatutReservation::class)],
            'du' => ['nullable', 'date_format:Y-m-d'],
            'au' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:du'],
            'idClient' => ['nullable', 'integer'],
            // Reservations dont le client peut arriver aujourd'hui (arrivee prevue passee, depart a venir).
            'aArriver' => ['nullable', 'boolean'],
            'parPage' => ['nullable', 'integer', 'min:1', 'max:'.self::PAR_PAGE_MAX],
        ]);

        $recherche = trim($filtres['recherche'] ?? '');

        $reservations = Reservation::query()
            ->with(['client', 'chambre.categorieChambre'])
            ->when($filtres['statut'] ?? null, fn ($requete, $statut) => $requete->where('statut', $statut))
            ->when($filtres['idClient'] ?? null, fn ($requete, $id) => $requete->where('idClient', $id))
            ->when($filtres['aArriver'] ?? false, fn ($requete) => $requete
                ->whereIn('statut', array_map(fn (StatutReservation $statut) => $statut->value, StatutReservation::actifs()))
                ->where('dateArriveePrevue', '<=', Carbon::today()->toDateString())
                ->where('dateDepartPrevue', '>', Carbon::today()->toDateString()))
            // Le depart est exclu : un client parti le 10 n'apparait pas "au 10".
            ->when($filtres['du'] ?? null, fn ($requete, $du) => $requete->where('dateDepartPrevue', '>', $du))
            ->when($filtres['au'] ?? null, fn ($requete, $au) => $requete->where('dateArriveePrevue', '<=', $au))
            ->when($recherche !== '', function ($requete) use ($recherche) {
                $motif = '%'.addcslashes($recherche, '%_\\').'%';

                $requete->where(fn ($ou) => $ou
                    ->where('numeroReservation', 'like', $motif)
                    ->orWhereHas('client', fn ($client) => $client->where('nomPrenom', 'like', $motif))
                    ->orWhereHas('chambre', fn ($chambre) => $chambre->where('numeroChambre', 'like', $motif)));
            })
            ->orderByDesc('dateArriveePrevue')
            ->orderByDesc('idReservation')
            ->paginate($filtres['parPage'] ?? self::PAR_PAGE_DEFAUT);

        return ReservationResource::collection($reservations);
    }

    /**
     * GET /api/reservations/planning?du=&au=
     * Reservations en cours ou converties qui touchent la periode (au plus 62 jours), sans pagination.
     */
    public function planning(Request $request): AnonymousResourceCollection
    {
        $filtres = $request->validate([
            'du' => ['required', 'date_format:Y-m-d'],
            'au' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:du',
                function (string $attribut, mixed $valeur, \Closure $echec) use ($request) {
                    $jours = Carbon::parse($request->input('du'))->diffInDays(Carbon::parse($valeur));
                    if ($jours >= self::PLANNING_JOURS_MAX) {
                        $echec('Le planning couvre au plus '.self::PLANNING_JOURS_MAX.' jours.');
                    }
                },
            ],
        ]);

        $reservations = Reservation::query()
            ->with('client')
            ->where('statut', '!=', StatutReservation::ANNULEE->value)
            ->where('dateDepartPrevue', '>', $filtres['du'])
            ->where('dateArriveePrevue', '<=', $filtres['au'])
            ->orderBy('dateArriveePrevue')
            ->get();

        return ReservationResource::collection($reservations);
    }

    /**
     * GET /api/reservations/chambres-disponibles?dateArriveePrevue=&dateDepartPrevue=&nombrePersonnes=&idReservation=
     * idReservation : en modification, la reservation elle-meme ne bloque pas sa chambre.
     */
    public function chambresDisponibles(Request $request): AnonymousResourceCollection
    {
        $filtres = $request->validate([
            'dateArriveePrevue' => ['required', 'date_format:Y-m-d'],
            'dateDepartPrevue' => ['required', 'date_format:Y-m-d', 'after:dateArriveePrevue'],
            'nombrePersonnes' => ['nullable', 'integer', 'min:1', 'max:20'],
            'idReservation' => ['nullable', 'integer'],
        ], [
            'dateDepartPrevue.after' => 'La date de départ doit être après la date d\'arrivée.',
        ]);

        $chambres = $this->service->chambresDisponibles(
            Carbon::parse($filtres['dateArriveePrevue']),
            Carbon::parse($filtres['dateDepartPrevue']),
            (int) ($filtres['nombrePersonnes'] ?? 1),
            isset($filtres['idReservation']) ? (int) $filtres['idReservation'] : null,
        );

        return ChambreResource::collection($chambres);
    }

    /**
     * GET /api/reservations/{idReservation}
     */
    public function show(int $idReservation): ReservationResource
    {
        return $this->ressource($this->trouver($idReservation));
    }

    /**
     * POST /api/reservations : statut En attente, numero attribue automatiquement.
     */
    public function store(ReservationRequest $request): ReservationResource
    {
        return $this->ressource($this->service->enregistrer($request->validated()));
    }

    /**
     * PUT /api/reservations/{idReservation} : seulement en attente ou confirmee.
     */
    public function update(ReservationRequest $request, int $idReservation): ReservationResource
    {
        $reservation = $this->trouver($idReservation);
        $this->exigerActive($reservation, 'modifiée');

        return $this->ressource($this->service->enregistrer($request->validated(), $reservation));
    }

    /**
     * PATCH /api/reservations/{idReservation}/confirmer : En attente -> Confirmee.
     */
    public function confirmer(int $idReservation): ReservationResource
    {
        $reservation = $this->trouver($idReservation);

        if ($reservation->statut !== StatutReservation::EN_ATTENTE) {
            abort(Response::HTTP_CONFLICT, 'Seule une réservation en attente peut être confirmée '
                ."(statut actuel : {$reservation->statut->libelle()}).");
        }

        $reservation->update(['statut' => StatutReservation::CONFIRMEE]);

        return $this->ressource($reservation);
    }

    /**
     * PATCH /api/reservations/{idReservation}/annuler : la chambre redevient disponible.
     * L'avance eventuelle reste enregistree (le remboursement se regle hors logiciel).
     */
    public function annuler(int $idReservation): ReservationResource
    {
        $reservation = $this->trouver($idReservation);
        $this->exigerActive($reservation, 'annulée');

        $reservation->update(['statut' => StatutReservation::ANNULEE]);

        return $this->ressource($reservation);
    }

    // ------------------------------------------------------------------

    private function trouver(int $idReservation): Reservation
    {
        return Reservation::findOrFail($idReservation);
    }

    private function exigerActive(Reservation $reservation, string $action): void
    {
        if (! $reservation->statut->estActif()) {
            abort(Response::HTTP_CONFLICT, "La réservation {$reservation->numeroReservation} est "
                .mb_strtolower($reservation->statut->libelle())." : elle ne peut plus être {$action}.");
        }
    }

    private function ressource(Reservation $reservation): ReservationResource
    {
        return new ReservationResource($reservation->load(['client', 'chambre.categorieChambre']));
    }
}
