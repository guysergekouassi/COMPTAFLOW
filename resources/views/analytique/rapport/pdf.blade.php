<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport analytique</title>
    @include('analytique.rapport.partials.styles')
    @include('reporting.partials.pdf_mono')
    <style>
        @page { margin: 96px 22px 30px 22px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #0f172a; margin: 0; }
        header { position: fixed; top: -80px; left: 0; right: 0; height: 70px; }
        .en-tete { width: 100%; border-collapse: collapse; }
        .en-tete td { vertical-align: top; padding: 0; }
        .titre { text-align: center; font-size: 16px; font-weight: bold; letter-spacing: 1px; }
        .titre span { color: #1d4ed8; }
        .filet { height: 4px; background: #1d4ed8; margin-top: 6px; border-radius: 2px; }
        .mono-doc .titre span { color: #000; }
        .mono-doc .filet { background: #000; }
        .pied td { font-size: 7px; color: #64748b; padding-top: 3px; }
        .page-counter:before { content: counter(page); }
        .ra-zone, .ra-zone * { font-family: 'DejaVu Sans', sans-serif; }
        .ra-zone .ra-t { font-size: 8px; }
        .ra-zone .ra-t th, .ra-zone .ra-t td { padding: 4px 5px; }
        .ra-zone .ra-t th { font-size: 7px; }
        .ra-zone .ra-t tr.ra-fin td { font-size: 9px; }
        .ra-zone tr.ra-solde td, .ra-zone tr.ra-fin td, .ra-zone tr.ra-groupe td, .ra-zone tr.ra-axe td, .ra-zone .ra-gros { font-weight: bold; }
        .ra-zone .ra-carte .ra-gros { font-size: 15px; }
        .ra-zone .ra-carte h4 { font-size: 11px; }
        .ra-zone .ra-ligne { font-size: 9px; }
        .ra-zone .ra-puce { display: inline; padding: 0 4px; margin-right: 4px; font-size: 7px; }
        .ra-zone .ra-pill { display: inline; }
        .ra-zone .ra-poids { display: none; }
        .saut { page-break-before: always; }
        .ra-zone .ra-carte { border-radius: 4px; }
        .ra-zone .ra-t .ra-cpt { font-size: 7px; }
        h2 { font-size: 12px; margin: 0 0 8px; }
    </style>
</head>
@php
    $mono = $mono ?? false;
    $libVues = ['a' => 'Compte d\'exploitation analytique', 'b' => 'Rentabilité par axe et par section', 'c' => 'Tableau de bord des sections'];
    $periode = ($filtres['date_debut'] ?? null) || ($filtres['date_fin'] ?? null)
        ? 'Du ' . (isset($filtres['date_debut']) ? \Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y') : '…') . ' au ' . (isset($filtres['date_fin']) ? \Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y') : '…')
        : ($exercice ? 'Exercice ' . $exercice->intitule : '');
@endphp
<body class="{{ $mono ? 'mono-doc' : '' }}">
    <header>
        <table class="en-tete">
            <tr>
                <td style="width: 26%;"><b style="font-size: 11px; text-transform: uppercase;">{{ $exercice->company->company_name ?? '' }}</b><br><span style="color:#64748b;">{{ $periode }}</span></td>
                <td style="width: 48%;"><div class="titre">RAPPORT <span>ANALYTIQUE</span></div><div style="text-align:center; color:#475569; margin-top:2px;">{{ $libVues[$vue] }}</div></td>
                <td style="width: 26%; text-align: right; color: #475569;">Montants en FCFA</td>
            </tr>
        </table>
        <div class="filet"></div>
        <table class="en-tete pied">
            <tr>
                <td style="width: 26%;">© ComptaFlow · logiciel de comptabilité</td>
                <td style="width: 48%; text-align: center;">Date de tirage : {{ date('d/m/Y à H:i') }}</td>
                <td style="width: 26%; text-align: right;">Page <span class="page-counter"></span></td>
            </tr>
        </table>
    </header>

    <div class="filigrane">COMPTAFLOW</div>
    <div class="ra-zone {{ $mono ? 'ra-mono' : '' }}">
        @if(empty($axes))
            <p>Aucun axe analytique paramétré.</p>
        @elseif($vue === 'a')
            {{-- Les sections nombreuses sont réparties sur plusieurs pages ; Non ventilé et Total sur la dernière. --}}
            @php $paquets = array_chunk($axe['sections'], 7); if (!$paquets) { $paquets = [[]]; } @endphp
            @foreach($paquets as $i => $paquet)
                <div class="{{ $i > 0 ? 'saut' : '' }}">
                    <h2>Axe : {{ $axe['libelle'] }} ({{ $axe['code'] }}){{ count($paquets) > 1 ? ' — partie ' . ($i + 1) . '/' . count($paquets) : '' }}</h2>
                    @include('analytique.rapport.partials.vue_a', ['axe' => $axe, 'sections' => $paquet, 'avecTotal' => $i === count($paquets) - 1])
                </div>
            @endforeach
            <p style="color:#64748b; margin-top:8px;">« Non ventilé » : montants de la comptabilité générale sans section sur cet axe. La colonne Total égale le compte de résultat général.</p>
        @elseif($vue === 'b')
            @include('analytique.rapport.partials.vue_b')
        @else
            <h2>Axe : {{ $axe['libelle'] }} ({{ $axe['code'] }})</h2>
            @include('analytique.rapport.partials.vue_c', ['axe' => $axe, 'parLigne' => 4])
        @endif
    </div>
</body>
</html>
