{{-- Tableau d'un etat : $colonnes, $lignes, $totaux, $formater, $aDroite (voir pdf/etat.blade.php). --}}
<table class="grille etat">
    <tr>
        @foreach ($colonnes as $colonne)
            <th class="{{ $aDroite($colonne['type']) }}">{{ $colonne['libelle'] }}</th>
        @endforeach
    </tr>
    @foreach ($lignes as $ligne)
        <tr>
            @foreach ($colonnes as $colonne)
                <td class="{{ $aDroite($colonne['type']) }}">{{ $formater($ligne[$colonne['cle']] ?? null, $colonne['type']) }}</td>
            @endforeach
        </tr>
    @endforeach
    @foreach ($totaux as $total)
        <tr class="total">
            @foreach ($colonnes as $colonne)
                <td class="{{ $aDroite($colonne['type']) }}">{{ $formater($total[$colonne['cle']] ?? null, $colonne['type']) }}</td>
            @endforeach
        </tr>
    @endforeach
</table>
