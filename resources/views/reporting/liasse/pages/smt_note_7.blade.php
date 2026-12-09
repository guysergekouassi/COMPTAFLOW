@php
    $J = $d['smt']['journal']; $T = $d['smt']['totaux'];
    $solde = 0;
    // Report à nouveau : trésorerie à l'ouverture (classe 5, à-nouveaux).
    $ouverture = $d['smtN1'] ? ($d['smtN1']['actif']['GD'][2] + $d['smtN1']['actif']['GF'][2]) : 0;
    $solde = $ouverture;
@endphp
<div class="lf-titre">NOTE 7 : JOURNAL DE TRÉSORERIE (CAISSE ET BANQUE)</div>
<table class="lf-t">
    <thead><tr><th style="width:62px">DATES</th><th>LIBELLÉS</th><th style="width:84px">RECETTES</th><th style="width:84px">DÉPENSES</th><th style="width:84px">SOLDE</th></tr></thead>
    <tr class="gris"><td></td><td>REPORT À NOUVEAU</td><td></td><td></td><td class="m">{{ $nf($ouverture) }}</td></tr>
    @foreach($J as $l)
        @php $solde += $l['recette'] - $l['depense']; @endphp
        <tr><td>{{ \Carbon\Carbon::parse($l['date'])->format('d/m/Y') }}</td><td>{{ $l['libelle'] }}</td><td class="m">{{ $nf($l['recette']) }}</td><td class="m">{{ $nf($l['depense']) }}</td><td class="m">{{ $nf($solde) }}</td></tr>
    @endforeach
    <tr class="gris-fonce"><td></td><td>TOTAUX ET SOLDE À REPORTER</td><td class="m">{{ $nf(array_sum(array_column($J, 'recette'))) }}</td><td class="m">{{ $nf(array_sum(array_column($J, 'depense'))) }}</td><td class="m">{{ $nf($solde) }}</td></tr>
</table>
<table class="lf-t" style="margin-top:10px; width:60%;">
    <thead><tr><th colspan="2">VENTILATION</th></tr></thead>
    @foreach(['KA' => 'Recettes : ventes', 'KB' => 'Recettes : autres', 'JA' => 'Dépenses : achats (marchandises, matières, matériel)', 'JB' => 'Dépenses : loyers', 'JC' => 'Dépenses : salaires', 'JD' => 'Dépenses : impôts et taxes', 'JE' => 'Dépenses : intérêts', 'JF' => 'Dépenses : autres'] as $k => $lib)
        <tr><td>{{ $lib }}</td><td class="m">{{ $nf($T[$k]) }}</td></tr>
    @endforeach
</table>
