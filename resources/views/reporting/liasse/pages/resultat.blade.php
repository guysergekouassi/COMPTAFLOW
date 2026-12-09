@php
    $C = $d['cr']; $C1 = $d['crN1'];
    $reperes = \App\Services\CompteResultatSyscohada::REPERES;
    $an = \Carbon\Carbon::parse($d['exercice']->date_fin)->format('Y');
@endphp
<div class="lf-titre">COMPTE DE RÉSULTAT</div>
<table class="lf-t">
    <thead><tr><th style="width:30px">REF</th><th>LIBELLÉS</th><th style="width:16px"></th><th style="width:20px">(2)</th><th style="width:34px">NOTE</th><th style="width:92px">EXERCICE AU 31/12/{{ $an }}<br>NET</th><th style="width:92px">EXERCICE AU 31/12/{{ $an - 1 }}<br>NET</th></tr></thead>
    @foreach($C as $ref => $l)
        <tr class="{{ $ref === 'XI' ? 'gris-fonce' : ($l['type'] === 'X' ? 'gris' : '') }}">
            <td class="ref">{{ $ref }}</td>
            <td class="{{ $l['type'] === 'X' ? '' : 'lib-retrait' }}">{{ $l['libelle'] }}</td>
            <td class="sg">{{ $reperes[$ref] ?? '' }}</td>
            <td class="sg">{{ $l['type'] === 'P' ? '+' : ($l['type'] === 'C' ? '-' : '') }}</td>
            <td class="note">{{ $l['note'] }}</td>
            <td class="m">{{ $nf($l['montant']) }}</td>
            <td class="m">{{ $C1 ? $nf($C1[$ref]['montant']) : '' }}</td>
        </tr>
    @endforeach
</table>
<p class="lf-pied">(2) Signe : + produits, - charges ; les charges sont présentées en négatif.</p>
