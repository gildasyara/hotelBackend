<?php

namespace App\Services;

use App\Enums\EtatChambre;
use App\Enums\ModePaiement;
use App\Enums\StatutReservation;
use App\Models\central\Utilisateur;
use App\Models\hotel\Chambre;
use App\Models\hotel\Occupation;
use App\Models\hotel\PaiementOccupation;
use App\Models\hotel\Reservation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Regles metier des sejours (M5) : arrivee, prolongation, versements, depart.
 *
 * - A l'arrivee la chambre doit etre Libre ; elle passe a Occupee, puis a A nettoyer au depart.
 * - Une arrivee peut convertir une reservation : son avance devient le premier versement.
 * - Au depart, on facture les nuits reellement passees (au moins une) ; tout doit etre regle.
 *   Un trop-percu (client parti plus tot) est rendu : ligne de versement negative.
 */
class OccupationService
{
    public const PREFIXE_NUMERO = 'SEJ';

    public const NUITEES_MAX = 365;

    private const ESSAIS_NUMERO = 3;

    public function __construct(private readonly ReservationService $reservations) {}

    /**
     * Arrivee d'un client (check-in).
     *
     * @param  array<string, mixed>  $donnees  donnees validees par ArriveeRequest
     */
    public function arriver(array $donnees, Utilisateur $utilisateur): Occupation
    {
        for ($essai = 1; ; $essai++) {
            try {
                return DB::connection('tenant')->transaction(fn () => $this->arriverDansTransaction($donnees, $utilisateur));
            } catch (UniqueConstraintViolationException $e) {
                if ($essai >= self::ESSAIS_NUMERO) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Modification d'un sejour en cours : duree prevue (prolongation), personnes, prix, informations.
     *
     * @param  array<string, mixed>  $donnees  donnees validees par SejourRequest
     */
    public function modifier(Occupation $occupation, array $donnees): Occupation
    {
        return DB::connection('tenant')->transaction(function () use ($occupation, $donnees) {
            $occupation = $this->verrouillerEnCours($occupation);
            $chambre = Chambre::query()->lockForUpdate()->findOrFail($occupation->idChambre);

            $nuitees = (int) $donnees['nombreNuitees'];
            $dejaPassees = $this->nuitsPassees($occupation->dateArrivee, Carbon::today());
            if ($nuitees < $dejaPassees) {
                throw ValidationException::withMessages([
                    'nombreNuitees' => "Le client est arrivé il y a {$dejaPassees} nuit(s) : la durée ne peut pas être inférieure.",
                ]);
            }

            $this->verifierCapacite($chambre, (int) $donnees['nombrePersonnes']);
            $this->verifierChambreLibreSurLaDuree($chambre, $occupation->dateArrivee, $nuitees, null, $occupation->idOccupation);

            $prix = round((float) $donnees['prixNuitee'], 2);

            $occupation->update([
                ...$this->informationsSejour($donnees),
                'nombreNuitees' => $nuitees,
                'nombrePersonnes' => $donnees['nombrePersonnes'],
                'prixNuitee' => $prix,
                'montantTotal' => round($nuitees * $prix, 2),
            ]);

            return $occupation;
        });
    }

    /**
     * Versement pendant le sejour (au plus le reste a payer sur la duree prevue).
     */
    public function encaisser(Occupation $occupation, float $montant, ModePaiement $mode, Utilisateur $utilisateur): Occupation
    {
        return DB::connection('tenant')->transaction(function () use ($occupation, $montant, $mode, $utilisateur) {
            $occupation = $this->verrouillerEnCours($occupation);
            $this->verifierPlafond($occupation, $montant, 'montant');
            $this->ajouterPaiement($occupation, $montant, $mode, null, $utilisateur);

            return $this->recalculerVerse($occupation);
        });
    }

    /**
     * Suppression d'un versement saisi par erreur (gerant, sejour en cours).
     */
    public function supprimerPaiement(Occupation $occupation, int $idPaiementOccupation): Occupation
    {
        return DB::connection('tenant')->transaction(function () use ($occupation, $idPaiementOccupation) {
            $occupation = $this->verrouillerEnCours($occupation);

            PaiementOccupation::query()
                ->where('idOccupation', $occupation->idOccupation)
                ->findOrFail($idPaiementOccupation)
                ->delete();

            return $this->recalculerVerse($occupation);
        });
    }

    /**
     * Ce que coute le sejour si le client part aujourd'hui.
     *
     * @return array{nombreNuitees: int, montantTotal: float, montantVerse: float, resteAPayer: float}
     */
    public function soldeAuDepart(Occupation $occupation): array
    {
        $nuits = $this->nuitsFacturees($occupation->dateArrivee, Carbon::today());
        $total = round($nuits * (float) $occupation->prixNuitee, 2);
        $verse = round((float) $occupation->montantVerse, 2);

        return [
            'nombreNuitees' => $nuits,
            'montantTotal' => $total,
            'montantVerse' => $verse,
            'resteAPayer' => round($total - $verse, 2),
        ];
    }

    /**
     * Depart du client (check-out). Un dernier versement peut etre encaisse dans la meme operation.
     */
    public function partir(Occupation $occupation, float $montant, ?ModePaiement $mode, Utilisateur $utilisateur): Occupation
    {
        return DB::connection('tenant')->transaction(function () use ($occupation, $montant, $mode, $utilisateur) {
            $occupation = $this->verrouillerEnCours($occupation);
            $solde = $this->soldeAuDepart($occupation);

            if ($montant > 0) {
                if ($montant > $solde['resteAPayer']) {
                    throw ValidationException::withMessages([
                        'montant' => 'Le reste à payer est de '.$this->francs(max(0, $solde['resteAPayer'])).'.',
                    ]);
                }
                $this->ajouterPaiement($occupation, $montant, $mode, 'Solde au départ', $utilisateur);
                $occupation = $this->recalculerVerse($occupation);
                $solde = $this->soldeAuDepart($occupation);
            }

            if ($solde['resteAPayer'] > 0) {
                throw ValidationException::withMessages([
                    'montant' => 'Il reste '.$this->francs($solde['resteAPayer']).' à payer : encaissez le solde avant le départ.',
                ]);
            }

            if ($solde['resteAPayer'] < 0) {
                // Client parti plus tot que prevu : le trop-percu lui est rendu.
                $this->ajouterPaiement($occupation, $solde['resteAPayer'], $mode ?? ModePaiement::ESPECES, 'Remboursement du trop-perçu', $utilisateur);
                $occupation = $this->recalculerVerse($occupation);
            }

            $occupation->update([
                'dateDepart' => Carbon::today()->toDateString(),
                'heureDepart' => Carbon::now()->format('H:i'),
                'nombreNuitees' => $solde['nombreNuitees'],
                'montantTotal' => $solde['montantTotal'],
            ]);

            Chambre::query()->whereKey($occupation->idChambre)->update(['etat' => EtatChambre::A_NETTOYER->value]);

            return $occupation;
        });
    }

    /**
     * Nuits facturees pour un sejour de $arrivee a $depart : au moins une.
     */
    public function nuitsFacturees(Carbon $arrivee, Carbon $depart): int
    {
        return max(1, $this->nuitsPassees($arrivee, $depart));
    }

    // ------------------------------------------------------------------

    private function arriverDansTransaction(array $donnees, Utilisateur $utilisateur): Occupation
    {
        $aujourdHui = Carbon::today();
        $reservation = null;

        if (! empty($donnees['idReservation'])) {
            /** @var Reservation $reservation */
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($donnees['idReservation']);
            $this->verifierReservationArrivable($reservation, $aujourdHui);
        }

        /** @var Chambre $chambre */
        $chambre = Chambre::query()->lockForUpdate()->findOrFail($donnees['idChambre']);

        if ($chambre->etat !== EtatChambre::LIBRE) {
            throw ValidationException::withMessages([
                'idChambre' => "La chambre {$chambre->numeroChambre} n'est pas libre (".mb_strtolower($chambre->etat->libelle()).').',
            ]);
        }

        $nuitees = (int) $donnees['nombreNuitees'];
        $this->verifierCapacite($chambre, (int) $donnees['nombrePersonnes']);
        $this->verifierChambreLibreSurLaDuree($chambre, $aujourdHui, $nuitees, $reservation?->idReservation, null);

        $prix = round((float) ($donnees['prixNuitee'] ?? $reservation?->prixNuitee ?? $chambre->prix), 2);
        $montantTotal = round($nuitees * $prix, 2);
        $versement = round((float) ($donnees['montantVerse'] ?? 0), 2);
        $avance = round((float) ($reservation?->avancePayee ?? 0), 2);

        if ($versement > 0 && $avance + $versement > $montantTotal) {
            throw ValidationException::withMessages([
                'montantVerse' => 'Le versement dépasse le montant du séjour ('.$this->francs($montantTotal)
                    .($avance > 0 ? ', avance de '.$this->francs($avance).' déduite' : '').').',
            ]);
        }

        $occupation = Occupation::create([
            ...$this->informationsSejour($donnees),
            'numeroOccupation' => Numerotation::prochain(Occupation::class, 'numeroOccupation', self::PREFIXE_NUMERO),
            'dateArrivee' => $aujourdHui->toDateString(),
            'heureArrivee' => Carbon::now()->format('H:i'),
            'nombreNuitees' => $nuitees,
            'nombrePersonnes' => $donnees['nombrePersonnes'],
            'prixNuitee' => $prix,
            'montantTotal' => $montantTotal,
            'montantVerse' => 0,
            'idClient' => $reservation?->idClient ?? $donnees['idClient'],
            'idChambre' => $chambre->idChambre,
            'idReservation' => $reservation?->idReservation,
        ]);

        if ($reservation !== null) {
            if ($avance > 0) {
                $this->ajouterPaiement(
                    $occupation,
                    $avance,
                    $reservation->modePaiement ?? ModePaiement::ESPECES,
                    "Avance de la réservation {$reservation->numeroReservation}",
                    null,
                    $reservation->dateCreation ?? Carbon::now(),
                );
            }
            $reservation->update(['statut' => StatutReservation::CONVERTIE]);
        }

        if ($versement > 0) {
            $this->ajouterPaiement($occupation, $versement, ModePaiement::from($donnees['modePaiement']), 'Versement à l\'arrivée', $utilisateur);
        }

        $chambre->update(['etat' => EtatChambre::OCCUPEE]);

        return $this->recalculerVerse($occupation);
    }

    private function verifierReservationArrivable(Reservation $reservation, Carbon $aujourdHui): void
    {
        if (! $reservation->statut->estActif()) {
            abort(Response::HTTP_CONFLICT, "La réservation {$reservation->numeroReservation} est "
                .mb_strtolower($reservation->statut->libelle()).' : l\'arrivée ne peut pas être enregistrée.');
        }

        if ($aujourdHui->lt($reservation->dateArriveePrevue) || $aujourdHui->gte($reservation->dateDepartPrevue)) {
            throw ValidationException::withMessages([
                'idReservation' => "La réservation {$reservation->numeroReservation} est prévue du "
                    .$reservation->dateArriveePrevue->format('d/m/Y').' au '.$reservation->dateDepartPrevue->format('d/m/Y')
                    .' : modifiez d\'abord ses dates.',
            ]);
        }
    }

    private function verifierCapacite(Chambre $chambre, int $nombrePersonnes): void
    {
        if ($nombrePersonnes > $chambre->capacite) {
            throw ValidationException::withMessages([
                'nombrePersonnes' => "La chambre {$chambre->numeroChambre} accueille au plus {$chambre->capacite} personne(s).",
            ]);
        }
    }

    /**
     * Aucune autre reservation en cours ni autre sejour sur les nuits du sejour.
     */
    private function verifierChambreLibreSurLaDuree(Chambre $chambre, Carbon $arrivee, int $nuitees, ?int $idReservationIgnoree, ?int $idOccupationIgnoree): void
    {
        $depart = $arrivee->copy()->addDays($nuitees);

        $reservation = $this->reservations->reservationsQuiChevauchent($arrivee, $depart, $idReservationIgnoree)
            ->where('idChambre', $chambre->idChambre)
            ->orderBy('dateArriveePrevue')
            ->first();

        if ($reservation !== null) {
            throw ValidationException::withMessages([
                'nombreNuitees' => "La chambre {$chambre->numeroChambre} est réservée à partir du "
                    .$reservation->dateArriveePrevue->format('d/m/Y')." (réservation {$reservation->numeroReservation}) : "
                    .'réduisez la durée ou choisissez une autre chambre.',
            ]);
        }

        $sejour = $this->reservations->occupationsQuiChevauchent($arrivee, $depart, $idOccupationIgnoree)
            ->firstWhere('idChambre', $chambre->idChambre);

        if ($sejour !== null) {
            throw ValidationException::withMessages([
                'idChambre' => "La chambre {$chambre->numeroChambre} est déjà occupée (séjour {$sejour->numeroOccupation}).",
            ]);
        }
    }

    private function verifierPlafond(Occupation $occupation, float $montant, string $champ): void
    {
        $reste = $occupation->resteAPayer();

        if ($montant > $reste) {
            throw ValidationException::withMessages([
                $champ => $reste > 0
                    ? 'Le reste à payer est de '.$this->francs($reste).' : prolongez d\'abord le séjour si le client reste plus longtemps.'
                    : 'Le séjour est déjà entièrement payé.',
            ]);
        }
    }

    private function verrouillerEnCours(Occupation $occupation): Occupation
    {
        /** @var Occupation $verrouillee */
        $verrouillee = Occupation::query()->lockForUpdate()->findOrFail($occupation->idOccupation);

        if (! $verrouillee->estEnCours()) {
            abort(Response::HTTP_CONFLICT, "Le séjour {$verrouillee->numeroOccupation} est terminé : il ne peut plus être modifié.");
        }

        return $verrouillee;
    }

    private function ajouterPaiement(Occupation $occupation, float $montant, ?ModePaiement $mode, ?string $libelle, ?Utilisateur $utilisateur, ?Carbon $date = null): void
    {
        PaiementOccupation::create([
            'idOccupation' => $occupation->idOccupation,
            'datePaiement' => $date ?? Carbon::now(),
            'montant' => round($montant, 2),
            'modePaiement' => $mode ?? ModePaiement::ESPECES,
            'libelle' => $libelle,
            'idUtilisateur' => $utilisateur?->idUtilisateur,
        ]);
    }

    private function recalculerVerse(Occupation $occupation): Occupation
    {
        $occupation->update([
            'montantVerse' => round((float) PaiementOccupation::query()->where('idOccupation', $occupation->idOccupation)->sum('montant'), 2),
        ]);

        return $occupation;
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @return array<string, mixed>
     */
    private function informationsSejour(array $donnees): array
    {
        return [
            'provenance' => $donnees['provenance'] ?? null,
            'destination' => $donnees['destination'] ?? null,
            'motif' => $donnees['motif'] ?? null,
            'moyenTransport' => $donnees['moyenTransport'] ?? null,
            'immatriculation' => $donnees['immatriculation'] ?? null,
        ];
    }

    private function nuitsPassees(Carbon $arrivee, Carbon $depart): int
    {
        return max(0, (int) $arrivee->copy()->startOfDay()->diffInDays($depart->copy()->startOfDay(), false));
    }

    private function francs(float $montant): string
    {
        return number_format($montant, 0, ',', ' ').' F';
    }
}
