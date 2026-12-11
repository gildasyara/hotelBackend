<?php

namespace App\Services;

use App\Enums\StatutReservation;
use App\Models\hotel\Chambre;
use App\Models\hotel\Occupation;
use App\Models\hotel\Reservation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Regles metier des reservations : calcul des montants, disponibilite des chambres,
 * numerotation.
 *
 * Une reservation couvre les nuits de dateArriveePrevue (incluse) a dateDepartPrevue (exclue) :
 * un client peut donc arriver le jour ou le precedent part.
 */
class ReservationService
{
    /** Prefixe des numeros : RES-2026-00001. */
    public const PREFIXE_NUMERO = 'RES';

    /** Nombre d'essais si deux reservations recoivent le meme numero au meme instant. */
    private const ESSAIS_NUMERO = 3;

    /**
     * Cree (sans $reservation) ou modifie une reservation.
     * La chambre est verrouillee pendant la verification : deux receptionnistes ne peuvent pas
     * reserver la meme chambre sur les memes dates au meme moment.
     *
     * @param  array<string, mixed>  $donnees  donnees validees par ReservationRequest
     */
    public function enregistrer(array $donnees, ?Reservation $reservation = null): Reservation
    {
        for ($essai = 1; ; $essai++) {
            try {
                return DB::connection('tenant')->transaction(
                    fn () => $this->enregistrerDansTransaction($donnees, $reservation)
                );
            } catch (UniqueConstraintViolationException $e) {
                if ($reservation !== null || $essai >= self::ESSAIS_NUMERO) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Chambres pouvant accueillir $nombrePersonnes sur la periode, triees par numero.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Chambre>
     */
    public function chambresDisponibles(Carbon $arrivee, Carbon $depart, int $nombrePersonnes, ?int $idReservationIgnoree = null)
    {
        $indisponibles = $this->idsChambresIndisponibles($arrivee, $depart, $idReservationIgnoree);

        return Chambre::query()
            ->with('categorieChambre')
            ->where('capacite', '>=', $nombrePersonnes)
            ->whereNotIn('idChambre', $indisponibles)
            ->orderByRaw('LENGTH(numeroChambre), numeroChambre')
            ->get();
    }

    /**
     * Identifiants des chambres deja prises (reservation en cours ou sejour) sur la periode.
     *
     * @return list<int>
     */
    public function idsChambresIndisponibles(Carbon $arrivee, Carbon $depart, ?int $idReservationIgnoree = null): array
    {
        $parReservation = $this->reservationsQuiChevauchent($arrivee, $depart, $idReservationIgnoree)
            ->pluck('idChambre');

        $parOccupation = $this->occupationsQuiChevauchent($arrivee, $depart)
            ->pluck('idChambre');

        return $parReservation->merge($parOccupation)->unique()->values()->all();
    }

    /**
     * Nombre de nuitees entre deux dates.
     */
    public function nombreNuitees(Carbon $arrivee, Carbon $depart): int
    {
        return (int) $arrivee->copy()->startOfDay()->diffInDays($depart->copy()->startOfDay());
    }

    // ------------------------------------------------------------------

    private function enregistrerDansTransaction(array $donnees, ?Reservation $reservation): Reservation
    {
        /** @var Chambre $chambre */
        $chambre = Chambre::query()->lockForUpdate()->findOrFail($donnees['idChambre']);

        $arrivee = Carbon::parse($donnees['dateArriveePrevue']);
        $depart = Carbon::parse($donnees['dateDepartPrevue']);

        $this->verifierCapacite($chambre, (int) $donnees['nombrePersonnes']);
        $this->verifierDisponibilite($chambre, $arrivee, $depart, $reservation?->idReservation);

        $nombreNuitees = $this->nombreNuitees($arrivee, $depart);
        $prixNuitee = round((float) ($donnees['prixNuitee'] ?? $chambre->prix), 2);
        $montantTotal = round($nombreNuitees * $prixNuitee, 2);
        $avancePayee = round((float) ($donnees['avancePayee'] ?? 0), 2);

        if ($avancePayee > $montantTotal) {
            throw ValidationException::withMessages([
                'avancePayee' => 'L\'avance ne peut pas dépasser le montant total ('
                    .number_format($montantTotal, 0, ',', ' ').' F).',
            ]);
        }

        $valeurs = [
            'idClient' => $donnees['idClient'],
            'idChambre' => $chambre->idChambre,
            'dateArriveePrevue' => $arrivee->toDateString(),
            'heureArriveePrevue' => $donnees['heureArriveePrevue'] ?? null,
            'dateDepartPrevue' => $depart->toDateString(),
            'heureDepartPrevue' => $donnees['heureDepartPrevue'] ?? null,
            'nombrePersonnes' => $donnees['nombrePersonnes'],
            'nombreNuitees' => $nombreNuitees,
            'prixNuitee' => $prixNuitee,
            'montantTotal' => $montantTotal,
            'avancePayee' => $avancePayee,
            'resteAPayer' => round($montantTotal - $avancePayee, 2),
            // Sans avance, pas de mode de paiement.
            'modePaiement' => $avancePayee > 0 ? $donnees['modePaiement'] : null,
        ];

        if ($reservation === null) {
            $reservation = Reservation::create([
                ...$valeurs,
                'numeroReservation' => $this->prochainNumero(),
                'dateReservation' => Carbon::today()->toDateString(),
                'statut' => StatutReservation::EN_ATTENTE,
            ]);
        } else {
            $reservation->update($valeurs);
        }

        return $reservation;
    }

    private function verifierCapacite(Chambre $chambre, int $nombrePersonnes): void
    {
        if ($nombrePersonnes > $chambre->capacite) {
            throw ValidationException::withMessages([
                'nombrePersonnes' => "La chambre {$chambre->numeroChambre} accueille au plus "
                    ."{$chambre->capacite} personne(s).",
            ]);
        }
    }

    private function verifierDisponibilite(Chambre $chambre, Carbon $arrivee, Carbon $depart, ?int $idReservationIgnoree): void
    {
        $conflit = $this->reservationsQuiChevauchent($arrivee, $depart, $idReservationIgnoree)
            ->where('idChambre', $chambre->idChambre)
            ->orderBy('dateArriveePrevue')
            ->first();

        if ($conflit !== null) {
            throw ValidationException::withMessages([
                'idChambre' => "La chambre {$chambre->numeroChambre} est déjà réservée du "
                    .$conflit->dateArriveePrevue->format('d/m/Y').' au '.$conflit->dateDepartPrevue->format('d/m/Y')
                    ." (réservation {$conflit->numeroReservation}).",
            ]);
        }

        $sejour = $this->occupationsQuiChevauchent($arrivee, $depart)
            ->firstWhere('idChambre', $chambre->idChambre);

        if ($sejour !== null) {
            throw ValidationException::withMessages([
                'idChambre' => "La chambre {$chambre->numeroChambre} est occupée sur ces dates "
                    ."(séjour {$sejour->numeroOccupation}).",
            ]);
        }
    }

    /**
     * Reservations en cours (en attente ou confirmees) dont la periode chevauche [arrivee, depart[.
     */
    private function reservationsQuiChevauchent(Carbon $arrivee, Carbon $depart, ?int $idReservationIgnoree)
    {
        return Reservation::query()
            ->whereIn('statut', array_map(fn (StatutReservation $statut) => $statut->value, StatutReservation::actifs()))
            ->where('dateArriveePrevue', '<', $depart->toDateString())
            ->where('dateDepartPrevue', '>', $arrivee->toDateString())
            ->when($idReservationIgnoree, fn ($requete, $id) => $requete->where('idReservation', '!=', $id));
    }

    /**
     * Sejours (module M5) qui chevauchent [arrivee, depart[.
     * Fin d'un sejour : sa date de depart s'il est termine ; sinon la fin prevue,
     * et au moins demain tant que le client n'est pas parti.
     *
     * @return Collection<int, Occupation>
     */
    private function occupationsQuiChevauchent(Carbon $arrivee, Carbon $depart)
    {
        $demain = Carbon::tomorrow();

        return Occupation::query()
            ->where('dateArrivee', '<', $depart->toDateString())
            ->where(fn ($ou) => $ou->whereNull('dateDepart')->orWhere('dateDepart', '>', $arrivee->toDateString()))
            ->get()
            ->filter(function (Occupation $occupation) use ($arrivee, $demain) {
                if ($occupation->dateDepart !== null) {
                    return true; // deja filtre par la requete
                }

                $fin = $occupation->dateArrivee->copy()->addDays($occupation->nombreNuitees);

                return $fin->max($demain)->gt($arrivee);
            })
            ->values();
    }

    /**
     * Numero suivant de l'annee : RES-2026-00001, RES-2026-00002...
     */
    private function prochainNumero(): string
    {
        $prefixe = self::PREFIXE_NUMERO.'-'.Carbon::today()->year.'-';

        $dernier = Reservation::query()
            ->where('numeroReservation', 'like', $prefixe.'%')
            ->orderByDesc('numeroReservation')
            ->value('numeroReservation');

        $suivant = $dernier === null ? 1 : ((int) substr($dernier, strlen($prefixe))) + 1;

        return $prefixe.str_pad((string) $suivant, 5, '0', STR_PAD_LEFT);
    }
}
