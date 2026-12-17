<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liasse {{ $d['systeme'] }} — {{ $d['ident']['denomination'] }}</title>
    @include('reporting.liasse.styles')
    <style>
        @page { margin: 0; size: A4 portrait; }
        html, body { margin: 0; padding: 0; }
        .lf-saut { page-break-after: always; }
        .lf-input { display: none; }
    </style>
</head>
<body class="lf-pdf {{ $mono ? 'lf-nb' : '' }}">
@foreach($feuilles as $p)
    <div class="{{ $loop->last ? '' : 'lf-saut' }}">@include('reporting.liasse.feuille', ['p' => $p])</div>
@endforeach
</body>
</html>
