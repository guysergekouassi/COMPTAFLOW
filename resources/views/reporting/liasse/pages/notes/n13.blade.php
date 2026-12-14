@php $wc = [24, 12, 11, 12, 11, 12, 8, 11, 10]; $tw = array_sum($wc); $nbA = \App\Services\Liasse\DossierLiasse::LIGNES_ASSOCIES; $lignes = array_pad(array_slice($note['associes'], (($p['suite'] ?? 1) - 1) * $nbA, $nbA), $nbA, []); $dernier = ($p['suite'] ?? 1) >= ($p['suites'] ?? 1); @endphp
<div style="margin-bottom:2mm">Valeur nominale des actions ou parts : <span style="display:inline-block; width:30mm; border-bottom:0.2mm dashed #7f7f7f; text-align:right; font-weight:bold">{{ $ed('ident.valeur_nominale', $note['nominal'] ?: '', '', ['type' => 'montant', 'affiche' => $note['nominal'] ? $n0($note['nominal']) : '']) }}</span></div>
<table class="lf-t" style="font-size:{{ $gfs * 0.86 }}pt">
    <colgroup>@foreach($wc as $c)<col style="width:{{ round($c / $tw * $gw, 2) }}mm">@endforeach</colgroup>
    <thead><tr style="height:11mm"><th>Nom et prénoms ou raison sociale</th><th>N° de compte<br>contribuable</th><th>Nationalité</th><th>Autres nationalités à préciser</th><th>Pays de résidence</th>
        <th>Nature des<br>actions ou parts<br>(Ordinaires ou<br>préférences)</th><th>Nombre</th><th>Montant total</th><th>Cessions ou<br>remboursements<br>en cours<br>d'exercice</th></tr></thead>
    @foreach($lignes as $i => $a)
        @php $c = fn ($col, $o = []) => $ed('ident.associes.' . ((($p['suite'] ?? 1) - 1) * $nbA + $i) . '.' . $col, $a[$col] ?? '', '', $o); @endphp
        <tr style="height:{{ $rh }}mm"><td>{{ $c('nom') }}</td><td class="c">{{ $c('ncc') }}</td><td class="c">{{ $c('nationalite') }}</td><td class="c">{{ $c('autre_nationalite') }}</td>
            <td class="c">{{ $c('pays') }}</td><td class="c">{{ $c('nature') }}</td><td class="m">{{ $c('nombre', ['type' => 'nombre']) }}</td><td class="m">{{ isset($a['montant']) ? $n0($a['montant']) : '0' }}</td><td class="m"></td></tr>
    @endforeach
    @if($dernier)
    <tr style="height:{{ $rh }}mm"><td colspan="7">Apporteurs, capital non appelé</td><td class="m"></td><td></td></tr>
    <tr class="t" style="height:{{ $rh }}mm"><td colspan="7">TOTAL</td><td class="m">{{ $n0($note['total']) }}</td><td></td></tr>
    @endif
</table>
