<?php

namespace App\Services;

use App\Enums\ModePaiement;
use App\Enums\StatutReservation;
use App\Etats\Etat;
use App\Models\hotel\Occupation;
use App\Models\hotel\PaiementOccupation;
use App\Models\hotel\Reservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Etats de l'hotel (M6) : recettes, sejours d'une periode, clients presents (registre).
 *
 * Recettes = argent encaisse a sa date :
 * - versements des sejours (dont l'avance d'une reservation convertie, datee du jour de la reservation,
 *   et les remboursements, negatifs) ;
 * - avances des reservations non converties (en attente, confirmees ou annulees : le remboursement
 *   d'une avance annulee se regle hors logiciel).
 * Une avance n'est donc jamais comptee deux fois.
 */
class EtatService
{
    /**
     * Lignes de recettes de la periode, triees par date.
     *
     * @return Collection<int, array{date: string, origine: string, client: ?string, libelle: string, modePaiement: string, montant: float}>
     */
    public function lignesRecettes(Carbon $du, Carbon $au): Collection
    {
        $versements = PaiementOccupation::query()
            ->with('occupation.client')
            ->whereBetween('datePaiement', [$du->copy()->startOfDay(), $au->copy()->endOfDay()])
            ->get()
            ->map(fn (PaiementOccupation $paiement) => [
                'date' => $paiement->datePaiement->format('Y-m-d H:i'),
                'origine' => 'Séjour '.$paiement->occupation->numeroOccupation,
                'client' => $paiement->occupation->client?->nomPrenom,
                'libelle' => $paiement->libelle ?? 'Versement',
                'modePaiement' => $paiement->modePaiement->libelle(),
                'mode' => $paiement->modePaiement,
                'montant' => (float) $paiement->montant,
            ]);

        $avances = Reservation::query()
            ->with('client')
            ->where('statut', '!=', StatutReservation::CONVERTIE->value)
            ->where('avancePayee', '>', 0)
            ->whereBetween('dateReservation', [$du->toDateString(), $au->toDateString()])
            ->get()
            ->map(fn (Reservation $reservation) => [
                'date' => $reservation->dateReservation->toDateString().' '.($reservation->dateCreation?->format('H:i') ?? '00:00'),
                'origine' => 'Réservation '.$reservation->numeroReservation,
                'client' => $reservation->client?->nomPrenom,
                'libelle' => $reservation->statut === StatutReservation::ANNULEE ? 'Avance (réservation annulée)' : 'Avance de réservation',
                'modePaiement' => ($reservation->modePaiement ?? ModePaiement::ESPECES)->libelle(),
                'mode' => $reservation->modePaiement ?? ModePaiement::ESPECES,
                'montant' => (float) $reservation->avancePayee,
            ]);

        return $versements->concat($avances)->sortBy('date')->values();
    }

    /**
     * Total encaisse sur la periode.
     */
    public function totalRecettes(Carbon $du, Carbon $au): float
    {
        return round($this->lignesRecettes($du, $au)->sum('montant'), 2);
    }

    public function recettes(Carbon $du, Carbon $au): Etat
    {
        $lignes = $this->lignesRecettes($du, $au);
        $total = round($lignes->sum('montant'), 2);

        $parMode = collect(ModePaiement::cases())
            ->map(fn (ModePaiement $mode) => [
                'mode' => $mode->libelle(),
                'nombre' => $lignes->where('mode', $mode)->count(),
                'montant' => round($lignes->where('mode', $mode)->sum('montant'), 2),
            ])
            ->filter(fn (array $ligne) => $ligne['nombre'] > 0)
            ->values()
            ->all();

        $parJour = $lignes
            ->groupBy(fn (array $ligne) => substr($ligne['date'], 0, 10))
            ->map(fn (Collection $duJour, string $jour) => [
                'jour' => $jour,
                'nombre' => $duJour->count(),
                'montant' => round($duJour->sum('montant'), 2),
            ])
            ->sortKeys()
            ->values()
            ->all();

        return new Etat(
            code: 'recettes',
            titre: 'Recettes',
            periode: $this->periode($du, $au),
            colonnes: [
                Etat::colonne('date', 'Date', 'dateHeure'),
                Etat::colonne('origine', 'Origine'),
                Etat::colonne('client', 'Client'),
                Etat::colonne('libelle', 'Libellé'),
                Etat::colonne('modePaiement', 'Mode'),
                Etat::colonne('montant', 'Montant', 'montant'),
            ],
            lignes: $lignes->map(fn (array $ligne) => collect($ligne)->except('mode')->all())->all(),
            totaux: [['origine' => 'Total encaissé', 'montant' => $total]],
            tableaux: [
                [
                    'titre' => 'Par mode de paiement',
                    'colonnes' => [
                        Etat::colonne('mode', 'Mode'),
                        Etat::colonne('nombre', 'Opérations', 'nombre'),
                        Etat::colonne('montant', 'Montant', 'montant'),
                    ],
                    'lignes' => $parMode,
                    'totaux' => [['mode' => 'Total', 'nombre' => $lignes->count(), 'montant' => $total]],
                ],
                [
                    'titre' => 'Par jour',
                    'colonnes' => [
                        Etat::colonne('jour', 'Jour', 'date'),
                        Etat::colonne('nombre', 'Opérations', 'nombre'),
                        Etat::colonne('montant', 'Montant', 'montant'),
                    ],
                    'lignes' => $parJour,
                    'totaux' => [],
                ],
            ],
            messageVide: 'Aucun encaissement sur cette période.',
        );
    }

    /**
     * Sejours presents a un moment de la periode (arrives avant la fin, pas partis avant le debut).
     */
    public function sejours(Carbon $du, Carbon $au): Etat
    {
        $occupations = Occupation::query()
            ->with(['client', 'chambre'])
            ->where('dateArrivee', '<=', $au->toDateString())
            ->where(fn ($ou) => $ou->whereNull('dateDepart')->orWhere('dateDepart', '>=', $du->toDateString()))
            ->orderBy('dateArrivee')
            ->orderBy('idOccupation')
            ->get();

        $lignes = $occupations->map(fn (Occupation $o) => [
            'numero' => $o->numeroOccupation,
            'client' => $o->client->nomPrenom,
            'chambre' => $o->chambre->numeroChambre,
            'arrivee' => $o->dateArrivee->toDateString(),
            'depart' => $o->dateDepart?->toDateString(),
            'etat' => $o->estEnCours() ? 'En cours (départ prévu le '.$o->dateDepartPrevue()->format('d/m/Y').')' : 'Terminé',
            'nuitees' => $o->nombreNuitees,
            'montant' => (float) $o->montantTotal,
            'verse' => (float) $o->montantVerse,
            'reste' => $o->resteAPayer(),
        ]);

        return new Etat(
            code: 'sejours',
            titre: 'Séjours',
            periode: $this->periode($du, $au),
            colonnes: [
                Etat::colonne('numero', 'N°'),
                Etat::colonne('client', 'Client'),
                Etat::colonne('chambre', 'Chambre'),
                Etat::colonne('arrivee', 'Arrivée', 'date'),
                Etat::colonne('depart', 'Départ', 'date'),
                Etat::colonne('etat', 'État'),
                Etat::colonne('nuitees', 'Nuitées', 'nombre'),
                Etat::colonne('montant', 'Montant', 'montant'),
                Etat::colonne('verse', 'Versé', 'montant'),
                Etat::colonne('reste', 'Reste', 'montant'),
            ],
            lignes: $lignes->all(),
            totaux: [[
                'numero' => 'Total',
                'client' => $lignes->count().' séjour(s)',
                'nuitees' => $lignes->sum('nuitees'),
                'montant' => round($lignes->sum('montant'), 2),
                'verse' => round($lignes->sum('verse'), 2),
                'reste' => round($lignes->sum('reste'), 2),
            ]],
            orientation: 'landscape',
            messageVide: 'Aucun séjour sur cette période.',
        );
    }

    /**
     * Registre des clients presents a une date (aujourd'hui par defaut), par chambre.
     */
    public function presents(Carbon $date): Etat
    {
        $jour = $date->toDateString();

        $occupations = Occupation::query()
            ->with(['client', 'chambre'])
            ->where('dateArrivee', '<=', $jour)
            // Present la nuit de ce jour : pas encore parti, ou parti apres ce jour-la.
            ->where(fn ($ou) => $ou->whereNull('dateDepart')->orWhere('dateDepart', '>', $jour))
            ->get()
            ->sortBy(fn (Occupation $o) => sprintf('%010d%s', strlen($o->chambre->numeroChambre), $o->chambre->numeroChambre))
            ->values();

        $lignes = $occupations->map(fn (Occupation $o) => [
            'chambre' => $o->chambre->numeroChambre,
            'client' => $o->client->nomPrenom,
            'nationalite' => $o->client->nationalite,
            'piece' => trim(($o->client->typePiece?->libelle() ?? '').' '.$o->client->numeroPiece),
            'arrivee' => $o->dateArrivee->toDateString(),
            'departPrevu' => ($o->dateDepart ?? $o->dateDepartPrevue())->toDateString(),
            'personnes' => $o->nombrePersonnes,
            'provenance' => $o->provenance,
        ]);

        return new Etat(
            code: 'clients-presents',
            titre: 'Registre des clients présents',
            periode: 'Le '.$date->format('d/m/Y'),
            colonnes: [
                Etat::colonne('chambre', 'Chambre'),
                Etat::colonne('client', 'Client'),
                Etat::colonne('nationalite', 'Nationalité'),
                Etat::colonne('piece', 'Pièce d\'identité'),
                Etat::colonne('arrivee', 'Arrivée', 'date'),
                Etat::colonne('departPrevu', 'Départ', 'date'),
                Etat::colonne('personnes', 'Pers.', 'nombre'),
                Etat::colonne('provenance', 'Venant de'),
            ],
            lignes: $lignes->all(),
            totaux: [[
                'chambre' => 'Total',
                'client' => $lignes->count().' chambre(s) occupée(s)',
                'personnes' => $lignes->sum('personnes'),
            ]],
            orientation: 'landscape',
            messageVide: 'Aucun client présent ce jour-là.',
        );
    }

    private function periode(Carbon $du, Carbon $au): string
    {
        return $du->isSameDay($au)
            ? 'Le '.$du->format('d/m/Y')
            : 'Du '.$du->format('d/m/Y').' au '.$au->format('d/m/Y');
    }
}
