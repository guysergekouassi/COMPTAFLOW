{{-- Bilan SMT page 1/2 : actif. Cotes relevées sur le modèle (px à 110 dpi / 4.33). --}}
@php
    $S = $d['smt']; $S1 = $d['smtN1'];
    $mm = fn ($px) => round($px / 4.33, 2);
    $fs = $g['fs'] ?? 8.8;
    $nb = fn ($x) => round((float) $x) == 0 ? '' : (round((float) $x) < 0 ? '-' : '') . number_format(abs(round((float) $x)), 0, ',', ' ');
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'BILAN'])
<table class="lf-t lf-abs" style="left:{{ $mm(46) }}mm; top:{{ $mm(242) }}mm; width:{{ $mm(824) }}mm; font-size:{{ $fs * 0.97 }}pt;">
    <colgroup>@foreach([39, 472, 47, 133, 133] as $w)<col style="width:{{ $mm($w) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(46) }}mm"><th class="h" rowspan="2">REF</th><th class="h" rowspan="2">ACTIF (1)</th><th class="h" rowspan="2">NOTE</th><th class="h">EXERCICE au<br>31/12/ N</th><th class="h">EXERCICE AU<br>31/12/N-1</th></tr>
    <tr style="height:{{ $mm(42) }}mm"><th class="h">NET</th><th class="h">NET</th></tr>
    @foreach($S['actif'] as $ref => [$lib, $note, $val])
        @php $t = $ref === 'GZ'; $st = $t ? 'background:#d9d9d9;font-weight:bold;' : ''; @endphp
        <tr style="height:{{ $mm(34) }}mm">
            <td class="c" style="{{ $st }}">{{ $ref }}</td><td style="padding-left:3mm; {{ $st }}">{{ $lib }}</td><td class="c" style="{{ $st }}">{{ $note }}</td>
            <td class="m" style="{{ $st }}">{{ $nb($val) }}</td><td class="m" style="{{ $st }}">{{ $S1 ? $nb($S1['actif'][$ref][2]) : '' }}</td>
        </tr>
    @endforeach
</table>
