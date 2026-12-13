{{-- Bilan SMT page 1/1 : actif et passif côte à côte (cotes du modèle, px à 80 dpi / 3.15). --}}
@php
    $S = $d['smt']; $S1 = $d['smtN1'];
    $mm = fn ($px) => round($px / 3.15, 2);
    $fs = $g['fs'] ?? 4.7;
    $nb = fn ($x) => round((float) $x) == 0 ? '' : (round((float) $x) < 0 ? '-' : '') . number_format(abs(round((float) $x)), 0, ',', ' ');
    $ra = array_keys($S['actif']); $rp = array_keys($S['passif']);
    array_splice($rp, 4, 0, [null]);
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'BILAN'])
<table class="lf-t lf-abs" style="left:{{ $mm(25) }}mm; top:{{ $mm(109) }}mm; width:{{ $mm(609) }}mm; font-size:{{ $fs * 1.12 }}pt;">
    <colgroup>@foreach([16, 183, 23, 53, 52, 15, 140, 22, 53, 52] as $w)<col style="width:{{ $mm($w) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(18) }}mm"><th class="h" rowspan="2">REF</th><th class="h" rowspan="2">ACTIF (1)</th><th class="h" rowspan="2">NOTE</th><th class="h">EXERCICE au<br>31/12/ N</th><th class="h">EXERCICE AU<br>31/12/N-1</th>
        <th class="h" rowspan="2">REF</th><th class="h" rowspan="2">PASSIF (1)</th><th class="h" rowspan="2">NOTE</th><th class="h">EXERCICE AU<br>31/12/N</th><th class="h">EXERCICE AU<br>31/12/N-1</th></tr>
    <tr style="height:{{ $mm(18) }}mm"><th class="h">NET</th><th class="h">NET</th><th class="h">NET</th><th class="h">NET</th></tr>
    @foreach($ra as $i => $ka)
        @php
            $kp = $rp[$i] ?? null;
            $ta = $ka === 'GZ' ? 'background:#d9d9d9;font-weight:bold;' : '';
            $tp = $kp === 'HZ' ? 'background:#d9d9d9;font-weight:bold;' : '';
            [$la, $na, $va] = $S['actif'][$ka];
        @endphp
        <tr style="height:{{ $mm(11) }}mm">
            <td class="c" style="{{ $ta }}">{{ $ka }}</td><td style="padding-left:2.4mm; {{ $ta }}">{{ $la }}</td><td class="c" style="{{ $ta }}">{{ $na }}</td>
            <td class="m" style="{{ $ta }}">{{ $nb($va) }}</td><td class="m" style="{{ $ta }}">{{ $S1 ? $nb($S1['actif'][$ka][2]) : '' }}</td>
            @if($kp === null)
                @for($c = 0; $c < 5; $c++)<td class="hach"></td>@endfor
            @else
                @php [$lp, $np, $vp] = $S['passif'][$kp]; @endphp
                <td class="c" style="{{ $tp }}">{{ $kp }}</td><td style="padding-left:2.4mm; {{ $tp }}">{{ $kp === 'HA' ? 'Capitaux propres hors résultat' : $lp }}</td><td class="c" style="{{ $tp }}">{{ $np }}</td>
                <td class="m" style="{{ $tp }}">{{ $nb($vp) }}</td><td class="m" style="{{ $tp }}">{{ $S1 ? $nb($S1['passif'][$kp][2]) : '' }}</td>
            @endif
        </tr>
    @endforeach
</table>
