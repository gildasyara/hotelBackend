{{-- Mise en page commune des documents PDF : en-tete de l'hotel, titre, pied de page. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>@yield('titre')</title>
    <style>
        @page { margin: 18mm 15mm 20mm 15mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #222; }
        .entete { width: 100%; border-bottom: 2px solid #1f4e79; padding-bottom: 8px; margin-bottom: 14px; }
        .entete td { vertical-align: top; }
        .logo { max-height: 70px; max-width: 160px; }
        .hotel-nom { font-size: 15pt; font-weight: bold; color: #1f4e79; }
        .hotel-infos { font-size: 9pt; color: #555; }
        .entete-libre { font-size: 8.5pt; color: #555; white-space: pre-line; }
        h1 { font-size: 14pt; margin: 0 0 4px 0; color: #1f4e79; }
        .sous-titre { color: #555; margin-bottom: 12px; }
        h2 { font-size: 10.5pt; margin: 14px 0 6px 0; padding-bottom: 2px; border-bottom: 1px solid #ccc; color: #1f4e79; }
        table.grille { width: 100%; border-collapse: collapse; }
        table.grille th, table.grille td { border: 1px solid #bbb; padding: 5px 6px; }
        table.grille th { background: #eef3f8; text-align: left; font-weight: bold; }
        table.champs { width: 100%; border-collapse: collapse; }
        table.champs td { padding: 3px 4px; vertical-align: top; }
        table.champs td.libelle { width: 32%; color: #555; }
        .droite, table.grille .droite { text-align: right; white-space: nowrap; }
        table.etat th, table.etat td { font-size: 8.5pt; padding: 4px 5px; }
        .total td { font-weight: bold; background: #eef3f8; }
        .mention { margin-top: 10px; font-size: 9pt; color: #555; }
        .signatures { width: 100%; margin-top: 30px; }
        .signatures td { width: 50%; vertical-align: top; height: 70px; }
        .pied { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 8pt; color: #888; text-align: center; }
        .provisoire { color: #b71c1c; font-weight: bold; }
    </style>
</head>
<body>
    <table class="entete">
        <tr>
            @if ($logo)
                <td style="width: 170px;"><img class="logo" src="{{ $logo }}" alt=""></td>
            @endif
            <td>
                <div class="hotel-nom">{{ $hotel->designation }}</div>
                <div class="hotel-infos">
                    @if ($hotel->adresse){{ $hotel->adresse }}<br>@endif
                    Tél. : {{ $hotel->telephone }}@if ($hotel->email) · {{ $hotel->email }}@endif
                </div>
                @if ($hotel->entete)
                    <div class="entete-libre">{{ $hotel->entete }}</div>
                @endif
            </td>
        </tr>
    </table>

    @yield('contenu')

    <div class="pied">{{ $hotel->designation }} · document imprimé le {{ $imprimeLe->format('d/m/Y à H:i') }}</div>
</body>
</html>
