<?php

namespace App\Services;

use App\Enums\EtatChambre;
use App\Enums\StatutReservation;
use App\Models\hotel\Chambre;
use App\Models\hotel\Occupation;
use App\Models\hotel\Reservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Chiffres du tableau de bord (M6) : chambres, arrivees et departs du jour, recettes.
 */
class TableauDeBordService
{
    public function __construct(
        private readonly EtatService $etats,
        private readonly OccupationService $occupations,
    ) {}

    /**
     * Chambres par etat et taux d'occupation : chambres occupees / chambres utilisables
     * (hors maintenance), en pourcentage arrondi ; null si aucune chambre utilisable.
     *
     * @return array{total: int, parEtat: array<string, int>, tauxOccupation: int|null}
     */
    public function chambres(): array
    {
        $parEtat = Chambre::query()
            ->selectRaw('etat, COUNT(*) as nombre')
            ->groupBy('etat')
            ->pluck('nombre', 'etat');

        $compte = fn (EtatChambre $etat) => (int) ($parEtat[$etat->value] ?? 0);
        $total = (int) $parEtat->sum();
        $utilisables = $total - $compte(EtatChambre::EN_MAINTENANCE);

        return [
            'total' => $total,
            'parEtat' => collect(EtatChambre::cases())->mapWithKeys(fn (EtatChambre $etat) => [$etat->value => $compte($etat)])->all(),
            'tauxOccupation' => $utilisables > 0 ? (int) round($compte(EtatChambre::OCCUPEE) * 100 / $utilisables) : null,
        ];
    }

    /**
     * Reservations dont le client est attendu (arrivee prevue aujourd'hui ou deja passee, depart a venir).
     *
     * @return Collection<int, Reservation>
     */
    public function arriveesAttendues(): Collection
    {
        $aujourdHui = Carbon::today()->toDateString();

        return Reservation::query()
            ->with(['client', 'chambre.categorieChambre'])
            ->whereIn('statut', array_map(fn (StatutReservation $statut) => $statut->value, StatutReservation::actifs()))
            ->where('dateArriveePrevue', '<=', $aujourdHui)
            ->where('dateDepartPrevue', '>', $aujourdHui)
            ->orderBy('dateArriveePrevue')
            ->orderBy('heureArriveePrevue')
            ->get();
    }

    /**
     * Sejours en cours dont le depart est prevu aujourd'hui ou deja depasse.
     *
     * @return Collection<int, Occupation>
     */
    public function departsPrevus(): Collection
    {
        return Occupation::query()
            ->enCours()
            ->with(['client', 'chambre.categorieChambre', 'reservation', 'paiements'])
            ->orderBy('dateArrivee')
            ->get()
            ->filter(fn (Occupation $o) => $o->dateDepartPrevue()->lte(Carbon::today()))
            ->values();
    }

    /**
     * @return array{clients: int, personnes: int, arrivees: int, departs: int}
     */
    public function activiteDuJour(): array
    {
        $aujourdHui = Carbon::today()->toDateString();
        $enCours = Occupation::query()->enCours();

        return [
            'clients' => (clone $enCours)->count(),
            'personnes' => (int) (clone $enCours)->sum('nombrePersonnes'),
            'arrivees' => Occupation::query()->where('dateArrivee', $aujourdHui)->count(),
            'departs' => Occupation::query()->where('dateDepart', $aujourdHui)->count(),
        ];
    }

    /**
     * Recettes encaissees (gerant, comptable) et soldes restant a encaisser des sejours en cours.
     *
     * @return array{aujourdHui: float, moisEnCours: float, aEncaisser: float}
     */
    public function recettes(): array
    {
        $aujourdHui = Carbon::today();

        $aEncaisser = Occupation::query()
            ->enCours()
            ->get()
            ->sum(fn (Occupation $o) => max(0, $this->occupations->soldeAuDepart($o)['resteAPayer']));

        return [
            'aujourdHui' => $this->etats->totalRecettes($aujourdHui, $aujourdHui),
            'moisEnCours' => $this->etats->totalRecettes($aujourdHui->copy()->startOfMonth(), $aujourdHui),
            'aEncaisser' => round($aEncaisser, 2),
        ];
    }
}
