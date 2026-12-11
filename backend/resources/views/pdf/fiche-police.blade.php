@extends('pdf.document')

@php
    $client = $occupation->client;
    $chambre = $occupation->chambre;
    $date = fn ($valeur) => $valeur ? $valeur->format('d/m/Y') : '';
@endphp

@section('titre', 'Fiche de police '.$occupation->numeroOccupation)

@section('contenu')
    <h1>Fiche de police</h1>
    <div class="sous-titre">Séjour n° {{ $occupation->numeroOccupation }} · chambre {{ $chambre->numeroChambre }}</div>

    <h2>Identité du voyageur</h2>
    <table class="champs">
        <tr><td class="libelle">Nom et prénom</td><td><strong>{{ $client->nomPrenom }}</strong></td></tr>
        <tr><td class="libelle">Né(e) le</td><td>{{ $date($client->dateNaissance) }}@if ($client->lieuNaissance) à {{ $client->lieuNaissance }}@endif</td></tr>
        <tr><td class="libelle">Nationalité</td><td>{{ $client->nationalite }}</td></tr>
        <tr><td class="libelle">Profession</td><td>{{ $client->profession }}</td></tr>
        <tr><td class="libelle">Adresse</td><td>{{ $client->adresse }}</td></tr>
        <tr><td class="libelle">Téléphone</td><td>{{ $client->telephone }}</td></tr>
    </table>

    <h2>Pièce d'identité</h2>
    <table class="champs">
        <tr><td class="libelle">Type</td><td>{{ $client->typePiece?->libelle() }}</td></tr>
        <tr><td class="libelle">Numéro</td><td><strong>{{ $client->numeroPiece }}</strong></td></tr>
        <tr><td class="libelle">Délivrée le</td><td>{{ $date($client->dateDelivrancePiece) }}@if ($client->lieuDelivrancePiece) à {{ $client->lieuDelivrancePiece }}@endif</td></tr>
    </table>

    <h2>Séjour</h2>
    <table class="champs">
        <tr><td class="libelle">Arrivée</td><td>{{ $occupation->dateArrivee->format('d/m/Y') }} à {{ substr($occupation->heureArrivee, 0, 5) }}</td></tr>
        <tr>
            <td class="libelle">Départ</td>
            <td>
                @if ($occupation->dateDepart)
                    {{ $occupation->dateDepart->format('d/m/Y') }}@if ($occupation->heureDepart) à {{ substr($occupation->heureDepart, 0, 5) }}@endif
                @else
                    prévu le {{ $occupation->dateDepartPrevue()->format('d/m/Y') }}
                @endif
            </td>
        </tr>
        <tr><td class="libelle">Nombre de personnes</td><td>{{ $occupation->nombrePersonnes }}</td></tr>
        <tr><td class="libelle">Venant de</td><td>{{ $occupation->provenance }}</td></tr>
        <tr><td class="libelle">Allant à</td><td>{{ $occupation->destination }}</td></tr>
        <tr><td class="libelle">Motif du séjour</td><td>{{ $occupation->motif }}</td></tr>
        <tr>
            <td class="libelle">Moyen de transport</td>
            <td>{{ $occupation->moyenTransport?->libelle() }}@if ($occupation->immatriculation) · immatriculation {{ $occupation->immatriculation }}@endif</td>
        </tr>
    </table>

    <p class="mention">Je certifie l'exactitude des renseignements ci-dessus.</p>

    <table class="signatures">
        <tr>
            <td>Signature du voyageur</td>
            <td class="droite">Visa de l'hôtel</td>
        </tr>
    </table>
@endsection
