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
        <tr style="height:{{ $k === 'd' ? 10.8 : 6.2 }}mm"><th class="h" style="font-weight:bold; padding:0 1mm; font-size:{{ $gfs * 1.0 }}pt">{!! $tit !!}</th></tr>
        <tr style="height:{{ $h }}mm"><td style="vertical-align:top; font-family:'Times New Roman',Times,serif; font-style:italic; font-size:{{ $gfs * 1.12 }}pt; line-height:1.3; padding:0.6mm 3mm; {{ $loop->last ? 'border-bottom:0;' : '' }}">{{ $ed('saisie.n2_' . $k, $note['textes'][$k], '', ['type' => 'multi']) }}</td></tr>
    @endforeach
</table>
