<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>État analytique</title>
    @include('analytique.rapport.partials.styles')
    @include('reporting.partials.bilan_styles')
    @include('analytique.etats.partials.styles')
    @include('reporting.partials.pdf_mono')
    <style>
        @page { margin: 96px 24px 30px 24px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #0f172a; margin: 0; }
        header { position: fixed; top: -80px; left: 0; right: 0; height: 70px; }
        .en-tete { width: 100%; border-collapse: collapse; }
        .en-tete td { vertical-align: top; padding: 0; }
        .titre { text-align: center; font-size: 12.5px; font-weight: bold; letter-spacing: .5px; }
        .titre span { color: #1d4ed8; }
        .filet { height: 4px; background: #1d4ed8; margin-top: 6px; border-radius: 2px; }
        .mono-doc .titre span { color: #000; }
        .mono-doc .filet { background: #000; }
        .pied td { font-size: 7px; color: #64748b; padding-top: 3px; }
        .page-counter:before { content: counter(page); }
        .ra-zone, .ra-zone * { font-family: 'DejaVu Sans', sans-serif; }
        .ra-zone .ra-t { font-size: {{ $etat === 'exploitation' ? '7px' : '8.5px' }}; }
        .ra-zone .ra-t th, .ra-zone .ra-t td { padding: {{ $etat === 'exploitation' ? '4px 3px' : '4px 6px' }}; white-space: normal; }
        .ra-zone .ra-t td { white-space: nowrap; }
        .ra-zone .ra-t th { font-size: 7px; }
        .ra-zone .ra-t tr.ra-fin td { font-size: 9px; }
        .ra-zone tr.ra-solde td, .ra-zone tr.ra-fin td, .ra-zone tr.ra-groupe td { font-weight: bold; }
        .ra-zone .ra-t tr.ra-groupe td { font-size: 7.5px; }
        .ra-zone .ra-pill { display: inline; }
        .ra-zone .ra-t .ra-cpt { font-size: 7px; }
        .ra-zone .ra-t tr.ra-detail td { font-size: 7.5px; }
        .ra-zone .ra-t tr.ra-detail td.ra-g { padding-left: 22px; }
        .bl-zone .bl-masse td, .bl-zone .bl-sous-total td, .bl-zone .bl-total td, .bl-zone .bl-fort, .bl-zone .bl-bande th { font-weight: bold; }
        .bl-zone .bl-lettre { display: inline; min-width: 0; }
        .bl-zone .bl-no { display: inline; padding: 0 4px; }
        .bl-zone .bl-table { font-size: 9px; }
        .bl-zone .bl-table th, .bl-zone .bl-table td { padding: 5px 7px; }
        .bl-zone .bl-poste td.bl-lib { padding-left: 22px; }
        .bl-zone .bl-compte td.bl-lib { padding-left: 34px; }
        .bl-zone .bl-compte td { font-size: 8px; }
        .perim { font-size: 10px; margin: 0 0 8px; }
    </style>
</head>
@php
    $mono = $mono ?? false;
    [$titreEtat] = $etats[$etat];
    $periode = ($filtres['date_debut'] ?? null) || ($filtres['date_fin'] ?? null)
        ? 'Du ' . (isset($filtres['date_debut']) ? \Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y') : '…') . ' au ' . (isset($filtres['date_fin']) ? \Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y') : '…')
        : ($exercice ? 'Exercice ' . $exercice->intitule : '');
@endphp
<body class="{{ $mono ? 'mono-doc' : '' }}">
    <header>
        <table class="en-tete">
            <tr>
                <td style="width: 26%;"><b style="font-size: 11px; text-transform: uppercase;">{{ $exercice->company->company_name ?? '' }}</b><br><span style="color:#64748b;">{{ $periode }}</span></td>
                <td style="width: 48%;"><div class="titre">{{ mb_strtoupper($titreEtat) }} <span>ANALYTIQUE</span></div>
                    <div style="text-align:center; color:#475569; margin-top:2px;">@if($axe)Axe {{ $axe->code }} – {{ $axe->libelle }} · {{ $section ? $section->code . ' – ' . $section->libelle : 'Toutes les sections (consolidé)' }}@endif</div></td>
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
    <div class="ra-zone bl-zone {{ $mono ? 'ra-mono bl-mono' : '' }}">
        @if(!$axe)
            <p>Aucun axe analytique paramétré.</p>
        @else
            @include('analytique.etats.partials.' . $etat, ['cote' => false])
        @endif
    </div>
</body>
</html>
