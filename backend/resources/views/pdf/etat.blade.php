@extends('pdf.document')

{{-- Etat generique (App\Etats\Etat) : tableaux de synthese puis detail. --}}
@php
    $formater = function ($valeur, string $type) {
        if ($valeur === null || $valeur === '') {
            return '';
        }
        return match ($type) {
            'montant' => number_format((float) $valeur, 0, ',', ' ').' F',
            'nombre' => number_format((float) $valeur, 0, ',', ' '),
            'date' => \Illuminate\Support\Carbon::parse($valeur)->format('d/m/Y'),
            'dateHeure' => \Illuminate\Support\Carbon::parse($valeur)->format('d/m/Y H:i'),
            default => $valeur,
        };
    };
    $aDroite = fn (string $type) => in_array($type, ['montant', 'nombre'], true) ? 'droite' : '';
@endphp

@section('titre', $etat->titre)

@section('contenu')
    <h1>{{ $etat->titre }}</h1>
    <div class="sous-titre">{{ $etat->periode }}</div>

    @foreach ($etat->tableaux as $tableau)
        @if (count($tableau['lignes']) > 0)
            <h2>{{ $tableau['titre'] }}</h2>
            @include('pdf.partiels.tableau-etat', ['colonnes' => $tableau['colonnes'], 'lignes' => $tableau['lignes'], 'totaux' => $tableau['totaux']])
        @endif
    @endforeach

    @if (count($etat->tableaux) > 0)
        <h2>Détail</h2>
    @endif
    @if (count($etat->lignes) === 0)
        <p class="mention">{{ $etat->messageVide }}</p>
    @else
        @include('pdf.partiels.tableau-etat', ['colonnes' => $etat->colonnes, 'lignes' => $etat->lignes, 'totaux' => $etat->totaux])
    @endif
@endsection
