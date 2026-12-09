<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Compte de résultat - {{ $exercice->intitule }}</title>
    @include('reporting.partials.bilan_styles')
    @include('reporting.partials.pdf_mono')
    <style>
        @page { margin: 118px 26px 40px 26px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #0f172a; margin: 0; }
        header { position: fixed; top: -100px; left: 0; right: 0; height: 88px; }
        .en-tete { width: 100%; border-collapse: collapse; }
        .en-tete td { vertical-align: top; padding: 0; }
        .en-tete .societe { font-size: 12px; font-weight: bold; text-transform: uppercase; }
        .en-tete .titre { text-align: center; font-size: 17px; font-weight: bold; letter-spacing: 1px; }
        .en-tete .titre span { color: #1d4ed8; }
        .en-tete .sous-titre { text-align: center; font-size: 9px; color: #475569; margin-top: 3px; }
        .en-tete .periode { text-align: right; font-size: 8.5px; color: #334155; line-height: 1.5; }
        .filet { height: 4px; background: #1d4ed8; margin-top: 8px; border-radius: 2px; }
        .pied td { font-size: 7.5px; color: #64748b; padding-top: 4px; }
        .page-counter:before { content: counter(page); }
        .mono-doc .en-tete .titre span { color: #000; }
        .mono-doc .filet { background: #000; }
        /* dompdf : une seule police (DejaVu) et des graisses qu'elle possède */
        .bl-zone, .bl-zone * { font-family: 'DejaVu Sans', sans-serif; }
        .bl-zone .bl-masse td, .bl-zone .bl-sous-total td, .bl-zone .bl-total td,
        .bl-zone .bl-synthese .bl-v, .bl-zone .bl-fort, .bl-zone .bl-bande th, .bl-zone .cr-ref { font-weight: bold; }
        .bl-zone .bl-lettre { display: inline; min-width: 0; }
        .bl-zone .bl-no { display: inline; padding: 0 4px; }
        /* dompdf : tailles adaptées au A4 portrait */
        .bl-zone .bl-table { font-size: 9.5px; }
        .bl-zone .bl-table th, .bl-zone .bl-table td { padding: 5px 7px; }
        .bl-zone .bl-total td { font-size: 10.5px; padding: 8px 7px; }
        .bl-zone .bl-synthese .bl-v { font-size: 13px; }
        .bl-zone .bl-poste td.bl-lib { padding-left: 22px; }
        .bl-zone .bl-compte td.bl-lib { padding-left: 34px; }
        .bl-zone .bl-compte td { font-size: 8.5px; }
        /* Compte de résultat : une page A4 comme le modèle officiel */
        .bl-zone .cr-table { font-size: 8.6px; }
        .bl-zone .cr-table th, .bl-zone .cr-table td { padding: 3.2px 6px; }
        .bl-zone .cr-table .bl-total td { font-size: 9.5px; padding: 6px; }
        .bl-zone .cr-table td.cr-ref, .bl-zone .cr-table td.cr-signe, .bl-zone .cr-table td.cr-note { font-size: 8.6px; }
        .bl-zone .cr-table td { line-height: 1.15; }
        .bl-zone .cr-table .bl-bande th { padding: 6px; }
        .bl-zone .cr-table .bl-bande th.bl-lib { font-size: 10px; }
        .bl-zone .bl-synthese td { padding: 7px 12px; }
        .bl-zone .bl-synthese { margin-bottom: 10px; }
    </style>
</head>
@php
    $mono       = $mono ?? false;
    $crN1       = $crN1 ?? null;
    $exerciceN1 = $exerciceN1 ?? null;
@endphp
<body class="{{ $mono ? 'mono-doc' : '' }}">
    <header>
        <table class="en-tete">
            <tr>
                <td style="width:32%;">
                    <div class="societe">{{ $exercice->company->company_name ?? 'Entreprise' }}</div>
                    <div style="font-size:8px; color:#64748b; margin-top:2px;">Système comptable OHADA</div>
                </td>
                <td style="width:36%;">
                    <div class="titre">COMPTE DE <span>RÉSULTAT</span></div>
                    <div class="sous-titre">SYSCOHADA révisé · {{ $periode['is_month'] ? $periode['label'] : 'Comptes annuels' }}</div>
                </td>
                <td style="width:32%;">
                    <div class="periode">
                        Du {{ $periode['debut']->format('d/m/Y') }} au {{ $periode['fin']->format('d/m/Y') }}<br>
                        Montants en {{ $exercice->company->currency ?? 'FCFA' }}
                    </div>
                </td>
            </tr>
        </table>
        <div class="filet"></div>
        <table class="en-tete pied">
            <tr>
                <td style="width:32%;">© ComptaFlow · logiciel de comptabilité</td>
                <td style="width:36%; text-align:center;">Date de tirage : {{ date('d/m/Y à H:i') }}</td>
                <td style="width:32%; text-align:right;">Page <span class="page-counter"></span></td>
            </tr>
        </table>
    </header>

    <div class="filigrane">COMPTAFLOW</div>
    <div class="bl-zone {{ $mono ? 'bl-mono' : '' }}">
        @include('reporting.partials.resultat_tableau', [
            'cr'     => $cr,
            'crN1'   => $crN1,
            'detail' => $detail ?? false,
            'libN'   => 'Exercice ' . \Carbon\Carbon::parse($exercice->date_fin)->format('Y'),
            'libN1'  => 'Exercice ' . ($exerciceN1 ? \Carbon\Carbon::parse($exerciceN1->date_fin)->format('Y') : 'N-1'),
        ])
    </div>
</body>
</html>
