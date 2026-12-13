@php
    $wc = [31.5, 9.6, 9.6, 9.6, 9.6, 9.6, 9.6, 9.6];
    $tw = array_sum($wc);
    $z = fn ($v) => abs($v) < 0.5 ? '-' : $n0($v);
@endphp
<table class="lf-t" style="font-size:{{ $gfs * 0.98 }}pt">
    <colgroup>@foreach($wc as $c)<col style="width:{{ round($c / $tw * $gw, 2) }}mm">@endforeach</colgroup>
    <tr><th class="h" rowspan="2" style="text-align:left; vertical-align:top; background:#d9e1f2"><div style="text-align:right">SITUATIONS ET MOUVEMENTS</div><div style="margin-top:6mm">RUBRIQUES</div></th>
        <th class="h b">A</th><th class="h" colspan="3">AUGMENTATIONS <b>B</b></th><th class="h" colspan="2">DIMINUTIONS <b>C</b></th><th class="h b">D = A + B - C</th></tr>
    <tr style="height:12mm"><th class="h">MONTANT BRUT<br>A L'OUVERTURE<br>DE L'EXERCICE</th><th class="h">Acquisitions<br>Apports<br>Créations</th><th class="h">Virements<br>de poste à poste</th>
        <th class="h">Suite à une<br>réévaluation<br>pratiquée au cours<br>de l'exercice</th><th class="h">Cessions<br>Scissions Hors<br>service</th><th class="h">Virements<br>de poste à poste</th><th class="h">MONTANT BRUT<br>A LA CLOTURE<br>DE L'EXERCICE</th></tr>
    @foreach($note['groupes'] as $cle => $gr)
        <tr class="t" style="height:{{ $rh }}mm"><td>{{ $gr['titre'] }}</td><td class="m">{{ $n0($gr['a']) }}</td><td class="m">{{ $n0($gr['b']) }}</td><td class="m">0</td><td class="m">0</td><td class="m">{{ $n0($gr['c']) }}</td><td class="m">0</td><td class="m">{{ $n0($gr['d']) }}</td></tr>
        @foreach($gr['lignes'] as $l)
            <tr style="height:{{ $rh }}mm"><td class="r">{{ $l['lib'] }}</td>
                <td class="m">{{ $l['vide'] ? '' : $z($l['a']) }}</td>
                <td class="m s">{{ abs($l['b']) >= 0.5 ? $n0($l['b']) : '' }}</td><td class="s"></td><td class="s"></td>
                <td class="m s">{{ abs($l['c']) >= 0.5 ? $n0($l['c']) : '' }}</td><td class="s"></td>
                <td class="m">{{ $l['vide'] ? '' : $n0($l['d']) }}</td></tr>
        @endforeach
    @endforeach
    <tr class="g" style="height:{{ $rh }}mm"><td>TOTAL GENERAL</td><td class="m">{{ $n0($note['total']['a']) }}</td><td class="m">{{ $n0($note['total']['b']) }}</td><td class="m">-</td><td class="m">-</td><td class="m">{{ $z($note['total']['c']) }}</td><td class="m">-</td><td class="m">{{ $n0($note['total']['d']) }}</td></tr>
</table>
