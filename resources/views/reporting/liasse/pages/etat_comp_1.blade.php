{{-- État complémentaire n°1 : détail des charges (4 pages, découpage du modèle). --}}
@php
    $k = 3.15;
    $mm = fn ($px) => round($px / $k, 2);
    $lignes = $d['charges'][$p['page'] - 1] ?? [];
    $n0 = fn ($v) => (round($v) < 0 ? '-' : '') . number_format(abs(round($v)), 0, ',', ' ');
    $pc = fn ($v) => $v === null ? '' : number_format($v, 2, ',', ' ') . '%';
    $tTop = ($g['titre'][0] ?? 26.7) - 0.6;
    $hTop = $tTop + $mm(13);
    $corpsTop = $hTop + $mm(23);
    $bas = $p['page'] === 1 ? 268.6 : 272;
    $rh = round(($bas - $corpsTop) / max(1, count($lignes)), 3);
    $x0 = 43; $w = 576;
    $wc = [37, 320, 61, 60, 61, 37];
    $dsh = 'border-bottom:0.2mm dashed #a6a6a6;';
@endphp
<div class="lf-abs" style="left:{{ $mm($x0) }}mm; top:{{ ($g['cadre'][1] ?? 8.1) - 1 }}mm; width:{{ $mm(114) }}mm; height:{{ $mm(12) }}mm; border:0.2mm solid #808080; text-align:center; font-size:{{ $g['cadre_fs'] ?? 4.6 }}pt; line-height:{{ $mm(11) }}mm;">{{ $d['systeme'] }}</div>
<div class="lf-abs" style="left:{{ $mm($x0) }}mm; top:{{ $tTop }}mm; width:{{ $mm($w) }}mm; height:{{ $mm(13) }}mm; background:#d9d9d9; border:0.2mm solid #808080; text-align:center; color:#006600; font-weight:bold; font-size:{{ $g['titre'][1] ?? 7.9 }}pt; line-height:{{ $mm(12) }}mm;" class="lf-titre">ETAT COMPLEMENTAIRE DIRECTION GENERALE DES IMPOTS/COMPTABILITE NATIONALE</div>
<table class="lf-t lf-abs" style="left:{{ $mm($x0) }}mm; top:{{ $hTop }}mm; width:{{ $mm($w) }}mm; font-size:4.7pt;">
    <colgroup>@foreach($wc as $c)<col style="width:{{ $mm($c) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(11.5) }}mm"><th class="h" colspan="2" rowspan="2" style="font-weight:bold; font-size:5.6pt">DETAIL DES CHARGES EN FCFA</th><th class="h" rowspan="2" style="font-weight:bold; font-size:5.6pt">Exercice N</th><th class="h" rowspan="2" style="font-weight:bold; font-size:5.6pt">Exercice N-1</th><th class="h" colspan="2" style="font-weight:bold; font-size:5.6pt">Variation N/N-1</th></tr>
    <tr style="height:{{ $mm(11.5) }}mm"><th class="h" style="font-weight:bold; font-size:5.6pt">En valeur</th><th class="h" style="font-weight:bold; font-size:5.6pt">En %</th></tr>
    @foreach($lignes as $l)
        @php $tot = $l['type'] !== 'C'; $stock = str_starts_with($l['code'], '603'); @endphp
        <tr style="height:{{ $rh }}mm; {{ $tot ? 'font-weight:bold' : '' }}">
            <td class="c" style="{{ $tot ? 'font-style:italic;' : '' }} border-top:0; border-bottom:0.2mm dashed #a6a6a6">{{ $l['code'] }}</td>
            <td style="{{ $tot ? 'text-align:center; font-style:italic;' : '' }} border-top:0; {{ $dsh }}">{{ $l['lib'] }}</td>
            <td class="m" style="border-top:0; {{ $dsh }}">{{ $stock && abs($l['n']) < 0.5 ? '-' : $n0($l['n']) }}</td>
            <td class="m" style="border-top:0; {{ $dsh }}">{{ $stock && abs($l['n1']) < 0.5 ? '-' : $n0($l['n1']) }}</td>
            <td class="m" style="border-top:0; {{ $dsh }}">{{ $n0($l['var']) }}</td>
            <td class="m" style="border-top:0; {{ $dsh }}">{{ $pc($l['pct']) }}</td>
        </tr>
    @endforeach
</table>
