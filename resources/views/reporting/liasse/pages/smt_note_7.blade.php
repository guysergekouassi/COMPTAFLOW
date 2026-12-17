{{-- Note 7 SMT : journal de trésorerie, totaux par nature et ventilation (cotes du modèle, px à 110 dpi / 4.33). --}}
@php
    $V = $d['smt']['ventilation'];
    $mm = fn ($px) => round($px / 4.33, 2);
    $fs = $g['fs'] ?? 3.8;
    $n0 = fn ($x) => round((float) $x) == 0 ? '' : (round((float) $x) < 0 ? '-' : '') . number_format(abs(round((float) $x)), 0, ',', ' ');
    $cols = ['ventes', 'autres_recettes', 'materiel', 'marchandises', 'matieres', 'loyers', 'salaires', 'impots', 'prelevements', 'autres_depenses'];
    // Trésorerie à l'ouverture : caisse et banque de l'exercice précédent.
    $ouverture = $d['smtN1'] ? ($d['smtN1']['actif']['GD'][2] + $d['smtN1']['actif']['GF'][2]) : 0;
    $lignes = [
        ['REPORT A NOUVEAU', $ouverture, 0, null],
        ['TOTAL VENTES', $V['ventes'], 0, 'ventes'],
        ['TOTAL AUTRES', $V['autres_recettes'], 0, 'autres_recettes'],
        ['TOTAL MATERIEL ET MOBILIER', 0, $V['materiel'], 'materiel'],
        ['TOTAL ACHATS DE MARCHANDISES', 0, $V['marchandises'], 'marchandises'],
        ['TOTAL ACHATS DE MATIERES ET FOURNITURES', 0, $V['matieres'], 'matieres'],
        ['TOTAL LOYERS', 0, $V['loyers'], 'loyers'],
        ['TOTAL SALAIRES', 0, $V['salaires'], 'salaires'],
        ['TOTAL IMPÔTS ET TAXES', 0, $V['impots'], 'impots'],
        ['TOTAL PRELEVEMENT EXPLOITANTS', 0, $V['prelevements'], 'prelevements'],
        ['TOTAL AUTRES', 0, $V['autres_depenses'], 'autres_depenses'],
    ];
    $solde = 0; $totR = 0; $totD = 0;
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'NOTE 7 : JOURNAL DE TRESORERIE CAISSE'])
<table class="lf-t lf-abs" style="left:{{ $mm(40) }}mm; top:{{ $mm(129) }}mm; width:{{ $mm(828) }}mm; font-size:{{ $fs * 0.82 }}pt; white-space:nowrap;">
    <colgroup>@foreach([58, 134, 33, 35, 50, 50, 51, 50, 50, 65, 50, 50, 51, 50, 51] as $w)<col style="width:{{ $mm($w) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(9) }}mm">
        <th class="h" rowspan="2">DATES (JJ/MM/AAAA)</th><th class="h" rowspan="2">LIBELLES</th><th class="h" rowspan="2">Recettes</th><th class="h" rowspan="2">Dépenses</th><th class="h" rowspan="2">Solde</th>
        <th class="h" colspan="2">VENTILATION RECETTES</th><th class="h" colspan="8">VENTILATION DEPENSES</th>
    </tr>
    <tr style="height:{{ $mm(17) }}mm">
        <th class="h">VENTES</th><th class="h">AUTRES</th><th class="h">MATERIEL ET<br>MOBILIER</th><th class="h">ACHATS<br>MARCHANDISES</th><th class="h">ACHATS MATIERES<br>ET FOURNITURES</th>
        <th class="h">LOYERS</th><th class="h">SALAIRES</th><th class="h">IMPÔTS ET<br>TAXES</th><th class="h">PRELEVEMENTS<br>EXPLOITANT</th><th class="h">AUTRES</th>
    </tr>
    @for($i = 0; $i < 32; $i++)
        @php $l = $lignes[$i] ?? null; if ($l) { $solde += $l[1] - $l[2]; $totR += $l[1]; $totD += $l[2]; } @endphp
        <tr style="height:{{ $mm(9.3) }}mm">
            <td></td><td>{{ $l[0] ?? '' }}</td>
            <td class="m">{{ $l ? $n0($l[1]) : '' }}</td><td class="m">{{ $l ? $n0($l[2]) : '' }}</td><td class="m">{{ $l ? $n0($solde) : '' }}</td>
            @foreach($cols as $c)<td class="m">{{ $l && $l[3] === $c ? $n0($V[$c]) : '' }}</td>@endforeach
        </tr>
    @endfor
    <tr style="height:{{ $mm(9.3) }}mm; background:#f2f2f2; font-weight:bold;">
        <td style="border-right:0"></td><td class="m" style="border-left:0">SOLDE A REPORTER</td>
        <td class="m">{{ number_format(round($totR), 0, ',', ' ') }}</td><td class="m">{{ number_format(round($totD), 0, ',', ' ') }}</td><td class="m">{{ number_format(round($solde), 0, ',', ' ') }}</td>
        @foreach($cols as $c)<td class="m">{{ number_format(round($V[$c]), 0, ',', ' ') }}</td>@endforeach
    </tr>
</table>
