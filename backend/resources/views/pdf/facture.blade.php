@extends('pdf.document')

@php
    $francs = fn ($montant) => number_format((float) $montant, 0, ',', ' ').' F';
    $client = $occupation->client;
    $chambre = $occupation->chambre;
    // En cours : facture provisoire, calculee comme si le client partait aujourd'hui.
    $nuitees = $solde['nombreNuitees'] ?? $occupation->nombreNuitees;
    $total = $solde['montantTotal'] ?? (float) $occupation->montantTotal;
    $verse = (float) $occupation->montantVerse;
    $depart = $occupation->dateDepart ?? \Illuminate\Support\Carbon::today();
@endphp

@section('titre', 'Facture '.$occupation->numeroOccupation)

@section('contenu')
    <h1>
        Facture n° {{ $occupation->numeroOccupation }}
        @if ($solde !== null) <span class="provisoire">(provisoire)</span> @endif
    </h1>
    <div class="sous-titre">
        Le {{ $depart->format('d/m/Y') }}
        @if ($occupation->reservation)
            · réservation {{ $occupation->reservation->numeroReservation }}
        @endif
    </div>

    <table class="champs">
        <tr>
            <td style="width: 50%;">
                <h2>Client</h2>
                <strong>{{ $client->nomPrenom }}</strong><br>
                @if ($client->adresse){{ $client->adresse }}<br>@endif
                @if ($client->telephone)Tél. : {{ $client->telephone }}<br>@endif
                {{ $client->typePiece?->libelle() }} n° {{ $client->numeroPiece }}
            </td>
            <td style="width: 50%;">
                <h2>Séjour</h2>
                Chambre {{ $chambre->numeroChambre }}@if ($chambre->categorieChambre) · {{ $chambre->categorieChambre->designation }}@endif<br>
                Arrivée : {{ $occupation->dateArrivee->format('d/m/Y') }} à {{ substr($occupation->heureArrivee, 0, 5) }}<br>
                Départ : {{ $depart->format('d/m/Y') }}@if ($occupation->heureDepart) à {{ substr($occupation->heureDepart, 0, 5) }}@endif<br>
                {{ $occupation->nombrePersonnes }} personne(s)
            </td>
        </tr>
    </table>

    <h2>Détail</h2>
    <table class="grille">
        <tr>
            <th>Désignation</th>
            <th class="droite">Quantité</th>
            <th class="droite">Prix unitaire</th>
            <th class="droite">Montant</th>
        </tr>
        <tr>
            <td>Nuitée, chambre {{ $chambre->numeroChambre }}</td>
            <td class="droite">{{ $nuitees }}</td>
            <td class="droite">{{ $francs($occupation->prixNuitee) }}</td>
            <td class="droite">{{ $francs($total) }}</td>
        </tr>
        <tr class="total">
            <td colspan="3" class="droite">Total à payer</td>
            <td class="droite">{{ $francs($total) }}</td>
        </tr>
    </table>

    <h2>Règlements</h2>
    <table class="grille">
        <tr>
            <th>Date</th>
            <th>Libellé</th>
            <th>Mode</th>
            <th class="droite">Montant</th>
        </tr>
        @forelse ($occupation->paiements as $paiement)
            <tr>
                <td>{{ $paiement->datePaiement->format('d/m/Y') }}</td>
                <td>{{ $paiement->libelle ?? 'Versement' }}</td>
                <td>{{ $paiement->modePaiement->libelle() }}</td>
                <td class="droite">{{ $francs($paiement->montant) }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Aucun règlement.</td></tr>
        @endforelse
        <tr class="total">
            <td colspan="3" class="droite">Total réglé</td>
            <td class="droite">{{ $francs($verse) }}</td>
        </tr>
        @if ($total - $verse < 0)
            {{-- Facture provisoire d'un client qui a paye plus de nuits qu'il n'en a passe a ce jour. --}}
            <tr class="total">
                <td colspan="3" class="droite">À rendre au client s'il part aujourd'hui</td>
                <td class="droite">{{ $francs($verse - $total) }}</td>
            </tr>
        @else
            <tr class="total">
                <td colspan="3" class="droite">Reste à payer</td>
                <td class="droite">{{ $francs($total - $verse) }}</td>
            </tr>
        @endif
    </table>

    @if ($solde !== null)
        <p class="mention provisoire">
            Facture provisoire : le client est encore à l'hôtel. Montant calculé pour un départ aujourd'hui.
        </p>
    @elseif ($total - $verse <= 0)
        <p class="mention">Facture acquittée. Merci de votre séjour.</p>
    @endif

    <table class="signatures">
        <tr>
            <td>Le client</td>
            <td class="droite">Pour l'hôtel</td>
        </tr>
    </table>
@endsection
