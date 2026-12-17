{{-- Bilan SMT page 2/2 : passif. HA (capitaux propres hors résultat) équilibre le bilan : HA = GZ - HB - HC - HD. --}}
@php
    $S = $d['smt']; $S1 = $d['smtN1'];
    $mm = fn ($px) => round($px / 4.33, 2);
    $fs = $g['fs'] ?? 7.4;
    $nb = fn ($x) => round((float) $x) == 0 ? '' : (round((float) $x) < 0 ? '-' : '') . number_format(abs(round((float) $x)), 0, ',', ' ');
    $libelles = ['HA' => 'Capital'];
    $sansTrait = 'border-top:0; border-bottom:0;';
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'BILAN'])
<table class="lf-t lf-abs" style="left:{{ $mm(48) }}mm; top:{{ $mm(209) }}mm; width:{{ $mm(820) }}mm; font-size:{{ $fs * 1.05 }}pt;">
    <colgroup>@foreach([33, 519, 46, 111, 111] as $w)<col style="width:{{ $mm($w) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(38) }}mm"><th class="h" rowspan="2">REF</th><th class="h" rowspan="2">PASSIF (1)</th><th class="h" rowspan="2">NOTE</th><th class="h">EXERCICE AU<br>31/12/N</th><th class="h">EXERCICE AU<br>31/12/N-1</th></tr>
    <tr style="height:{{ $mm(24) }}mm"><th class="h">NET</th><th class="h">NET</th></tr>
    @foreach($S['passif'] as $ref => [$lib, $note, $val])
        @if($ref === 'HZ')
            <tr style="height:{{ $mm(28) }}mm">@for($i = 0; $i < 5; $i++)<td class="hach"></td>@endfor</tr>
        @endif
        @php $t = $ref === 'HZ'; $st = $t ? 'background:#d9d9d9;font-weight:bold;' : ''; $bt = $t ? '' : $sansTrait; @endphp
        <tr style="height:{{ $mm(28.4) }}mm">
            <td class="c" style="{{ $bt }} {{ $t ? 'font-weight:bold' : '' }}">{{ $ref }}</td>
            <td style="padding-left:3mm; vertical-align:top; {{ $bt }} {{ $st }}">{{ $libelles[$ref] ?? $lib }}</td>
            <td class="c">{{ $note }}</td>
            <td class="m" style="{{ $st }}">{{ $nb($val) }}</td><td class="m" style="{{ $st }}">{{ $S1 ? $nb($S1['passif'][$ref][2]) : '' }}</td>
        </tr>
    @endforeach
</table>
