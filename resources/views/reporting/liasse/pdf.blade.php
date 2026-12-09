<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liasse {{ $d['systeme'] }} — {{ $d['ident']['denomination'] }}</title>
    @include('reporting.liasse.styles')
    <style>
        @page { margin: 26px 30px 30px 30px; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; }
        .lf-feuille, .lf-feuille * { font-family: 'DejaVu Sans', sans-serif; }
        .lf-feuille { page-break-after: always; font-size: 8.6px; }
        .lf-feuille.derniere { page-break-after: auto; }
        .lf-t { font-size: 8px; }
        .lf-t th, .lf-t td { padding: 2.6px 4px; }
        .lf-t-compact { font-size: 5.6px; }
        .lf-t-compact th, .lf-t-compact td { padding: 1.6px 2px; }
        .lf-ident { font-size: 8.2px; }
        .lf-titre { font-size: 13px; }
        /* A4 utile ≈ 1066px : la couverture a 30px de marge interne en haut et en bas. */
        .lf-couv { min-height: 0; height: 975px; }
        .lf-inter { min-height: 0; height: 1010px; }
        .lf-couv .support { margin-top: 140px; }
        /* dompdf ne gère pas les dégradés répétés : hachures en gris clair. */
        .lf-t tr.hachure td, .lf-t td.vide { background: #e3e3e3; }
        .lf-input { display: none; }
    </style>
</head>
<body class="lf-pdf {{ $mono ? 'lf-nb' : '' }}">
<div class="lf-zone {{ $mono ? 'lf-nb' : '' }}">
    @foreach($feuilles as $p)
        @php $derniere = $loop->last; @endphp
        <div class="{{ $derniere ? 'derniere-wrap' : '' }}">
            @include('reporting.liasse.feuille', ['p' => $p])
        </div>
    @endforeach
</div>
</body>
</html>
