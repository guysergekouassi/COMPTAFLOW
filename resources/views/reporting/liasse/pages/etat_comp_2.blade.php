{{-- État complémentaire n°2 : état TVA (mouvements de la période). --}}
@php
    $k = 3.15;
    $mm = fn ($px) => round($px / $k, 2);
    $n0 = fn ($v) => $v === null ? '' : (round($v) < 0 ? '-' : '') . number_format(abs(round($v)), 0, ',', ' ');
    $ys = [165, 179, 193, 207, 221, 236, 252, 267, 281, 296, 310, 324, 338, 353, 369, 384, 399, 413, 428, 443];
@endphp
<div class="lf-abs" style="left:{{ $mm(32) }}mm; top:{{ $mm(28) }}mm; width:{{ $mm(155) }}mm; height:{{ $mm(19) }}mm; border:0.2mm solid #808080; border-right-width:.4mm; border-bottom-width:.4mm; text-align:center; font-size:5.6pt; line-height:{{ $mm(17) }}mm;">{{ $d['systeme'] }}</div>
<div class="lf-abs lf-titre" style="left:{{ $mm(32) }}mm; top:{{ $mm(117) }}mm; width:{{ $mm(596) }}mm; height:{{ $mm(14) }}mm; background:#d9d9d9; border:0.2mm solid #808080; font-size:9.6pt; line-height:{{ $mm(13) }}mm;">ETAT COMPLEMENTAIRE DIRECTION GENERALE DES IMPOTS/COMPTABILITE NATIONALE</div>
<table class="lf-t lf-abs" style="left:{{ $mm(32) }}mm; top:{{ $mm(137) }}mm; width:{{ $mm(596) }}mm; font-size:7.9pt;">
    <colgroup><col style="width:{{ $mm(50) }}mm"><col style="width:{{ $mm(365) }}mm"><col style="width:{{ $mm(90) }}mm"><col style="width:{{ $mm(91) }}mm"></colgroup>
    <tr style="height:{{ $mm(28) }}mm"><th class="h" colspan="2" style="font-weight:bold; font-size:8.4pt">ETAT TVA<br><i>(Inscrire les mouvements de la période et non les soldes des comptes)</i></th><th class="h" style="font-weight:bold; font-size:7pt">Exercice N</th><th class="h" style="font-weight:bold; font-size:7pt">Exercice N-1</th></tr>
    @foreach($d['tva'] as $i => $l)
        @php $tot = in_array($l['type'], ['A', 'B', 'X'], true); $it = $l['type'] !== 'C' && $l['type'] !== 'D'; @endphp
        <tr style="height:{{ $mm($ys[$i + 1] - $ys[$i]) }}mm">
            @if($i === 0)<td rowspan="{{ count($d['tva']) }}"></td>@endif
            <td style="border-top:0; border-bottom:0; {{ $it ? 'padding-left:' . $mm(115) . 'mm; font-weight:bold; font-style:italic;' : 'padding-left:' . $mm(10) . 'mm;' }}">{{ $l['lib'] }}</td>
            @foreach([$l['n'], $l['n1']] as $v)
                <td class="m {{ $tot || $l['type'] === 'P' ? '' : 's' }}" style="{{ $tot ? 'font-weight:bold; border:0.3mm solid #000;' : 'border-bottom:0.2mm dashed #808080;' }} font-size:5.6pt">{{ $l['type'] === 'P' ? '100%' : (in_array($l['type'], ['C'], true) && abs((float) $v) < 0.5 ? '' : $n0($v)) }}</td>
            @endforeach
        </tr>
    @endforeach
</table>
