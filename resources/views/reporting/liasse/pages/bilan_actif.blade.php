@php
    $A = $d['bilan']['actif'];
    $A1 = $d['bilanN1']['actif'] ?? null;
    $grises = \App\Services\Liasse\LiasseSyscohada::GRISES;
    $an = $d['exercice']->date_fin ? \Carbon\Carbon::parse($d['exercice']->date_fin)->format('Y') : 'N';
@endphp
<div class="lf-titre">BILAN</div>
<table class="lf-t">
    <thead>
        <tr><th rowspan="2" style="width:30px">REF</th><th rowspan="2">ACTIF</th><th rowspan="2" style="width:34px">NOTE</th><th colspan="3">EXERCICE AU 31/12/{{ $an }}</th><th style="width:84px">EXERCICE AU 31/12/{{ $an - 1 }}</th></tr>
        <tr><th style="width:84px">BRUT</th><th style="width:84px">AMORT. et DÉPRÉC.</th><th style="width:84px">NET</th><th>NET</th></tr>
    </thead>
    @foreach($A as $ref => $l)
        <tr class="{{ $ref === 'BZ' ? 'gris-fonce' : (in_array($ref, $grises, true) ? 'gris' : '') }}">
            <td class="ref">{{ $ref }}</td>
            <td class="{{ !$l['total'] && !in_array($ref, ['AP', 'BA', 'BB', 'BU'], true) ? 'lib-retrait' : '' }}">{{ $l['libelle'] }}</td>
            <td class="note">{{ $l['note'] }}</td>
            <td class="m">{{ $nf($l['brut']) }}</td>
            <td class="m">{{ $nf($l['amort']) }}</td>
            <td class="m">{{ $nf($l['net']) }}</td>
            <td class="m">{{ $A1 ? $nf($A1[$ref]['net']) : '' }}</td>
        </tr>
    @endforeach
</table>
