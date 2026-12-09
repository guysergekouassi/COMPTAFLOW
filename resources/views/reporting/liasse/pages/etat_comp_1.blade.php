@php
    $an = \Carbon\Carbon::parse($d['exercice']->date_fin)->format('Y');
    $totN = $totN1 = 0;
@endphp
<div class="lf-titre">ÉTAT COMPLÉMENTAIRE N°1 : DÉTAIL DES CHARGES EN FCFA</div>
<table class="lf-t">
    <thead><tr><th style="width:70px">N° COMPTE</th><th>LIBELLÉS</th><th style="width:96px">EXERCICE {{ $an }}</th><th style="width:96px">EXERCICE {{ $an - 1 }}</th></tr></thead>
    @foreach($d['charges'] as $g)
        @continue(empty($g['comptes']))
        @foreach($g['comptes'] as $c)
            <tr><td>{{ $c['numero'] }}</td><td>{{ $c['intitule'] }}</td><td class="m">{{ $nf($c['n']) }}</td><td class="m">{{ $nf($c['n1']) }}</td></tr>
        @endforeach
        <tr class="gris"><td>{{ $g['ref'] }}</td><td style="font-style:italic">{{ $g['libelle'] }}</td><td class="m">{{ $nf($g['n']) }}</td><td class="m">{{ $nf($g['n1']) }}</td></tr>
        @php
            if (!in_array($g['ref'], ['RO', 'RP', 'RQ', 'RS'], true)) { $totN += $g['n']; $totN1 += $g['n1']; }
        @endphp
    @endforeach
    <tr class="gris-fonce"><td></td><td>TOTAL DES CHARGES ORDINAIRES</td><td class="m">{{ $nf($totN) }}</td><td class="m">{{ $nf($totN1) }}</td></tr>
</table>
