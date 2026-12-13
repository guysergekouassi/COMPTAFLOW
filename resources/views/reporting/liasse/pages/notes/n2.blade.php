@php
    $blocs = [
        'a' => ['A - DECLARATION DE CONFORMITE AU SYSCOHADA ET FAITS MARQUANTS DE L\'EXERCICE', 39.9],
        'b' => ['B - REGLES ET METHODES COMPTABLES', 40.4],
        'c' => ['C- DEROGATION AUX POSTULATS ET CONVENTIONS COMPTABLES', 40],
        'd' => ['D - INFORMATIONS COMPLEMENTAIRES RELATIVES AU BILAN, AU COMPTE DE RESULTAT ET<br>AU TABLEAU DES FLUX DE TRESORERIE', 40.8],
    ];
@endphp
<table class="lf-t" style="font-size:inherit">
    @foreach($blocs as $k => [$tit, $h])
        <tr><th class="h" style="font-weight:bold; height:{{ $k === 'd' ? 10.8 : 6.2 }}mm; font-size:{{ $gfs * 0.82 }}pt">{!! $tit !!}</th></tr>
        <tr><td style="height:{{ $h }}mm; vertical-align:top; font-family:'Times New Roman',Times,serif; font-style:italic; font-size:{{ $gfs * 1.02 }}pt; padding:0.6mm 3mm; {{ $loop->last ? 'border-bottom:0;' : '' }}">{!! nl2br(e($note['textes'][$k])) !!}</td></tr>
    @endforeach
</table>
