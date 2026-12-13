@php
    $wc = [34, 11, 11, 11, 11, 11, 11];
    $tw = array_sum($wc);
@endphp
<table class="lf-t" style="font-size:{{ $gfs * 0.82 }}pt">
    <colgroup>@foreach($wc as $c)<col style="width:{{ round($c / $tw * $gw, 2) }}mm">@endforeach</colgroup>
    <tr><th class="h" rowspan="3" style="text-align:left; vertical-align:top"><div style="text-align:right">SITUATIONS ET MOUVEMENTS</div><div style="margin-top:8mm">RUBRIQUES</div></th>
        <th class="h b">A</th><th class="h b">B</th><th class="h b" colspan="2">C</th><th class="h b">D</th><th class="h b">E = A + B - C - D</th></tr>
    <tr><th class="h" rowspan="2">AMORTISSEMENTS<br>CUMULES<br>A L'OUVERTURE<br>DE L'EXERCICE</th><th class="h">AUGMENTATIONS:</th><th class="h" colspan="2">DIMINUTIONS :</th><th class="h" rowspan="2">Virements<br>de poste à poste</th><th class="h" rowspan="2">CUMUL DES<br>AMORTISSEMENTS<br>A LA CLOTURE<br>DE L'EXERCICE</th></tr>
    <tr style="height:9mm"><th class="h">DOTATIONS<br>DE L'EXERCICE</th><th class="h">Amortissements<br>relatifs aux éléments<br>sortis de l'actif</th><th class="h">Reprises<br>d'amortissements</th></tr>
    @foreach($note['groupes'] as $cle => $gr)
        @foreach($gr['lignes'] as $l)
            <tr style="height:{{ $rh }}mm"><td class="r">{{ $l['lib'] }}</td>
                <td class="m">{{ $l['vide'] ? '' : $n0($l['a']) }}</td><td class="m">{{ $l['vide'] ? '' : $n0($l['b']) }}</td>
                <td class="m s">{{ abs($l['c']) >= 0.5 ? $n0($l['c']) : '' }}</td><td class="s"></td><td class="s"></td>
                <td class="m">{{ $n0($l['d']) }}</td></tr>
        @endforeach
        <tr class="t" style="height:{{ $rh }}mm"><td>{{ $gr['titre'] }}</td><td class="m">{{ $n0($gr['a']) }}</td><td class="m">{{ $n0($gr['b']) }}</td><td class="m">{{ $n0($gr['c']) }}</td><td class="m">0</td><td class="m">0</td><td class="m">{{ $n0($gr['d']) }}</td></tr>
    @endforeach
    <tr class="g" style="height:{{ $rh }}mm"><td>TOTAL GENERAL</td><td class="m">{{ $n0($note['total']['a']) }}</td><td class="m">{{ $n0($note['total']['b']) }}</td><td class="m">{{ $n0($note['total']['c']) }}</td><td class="m">0</td><td class="m">0</td><td class="m">{{ $n0($note['total']['d']) }}</td></tr>
</table>
