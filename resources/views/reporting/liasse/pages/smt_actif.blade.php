@php $S = $d['smt']; $S1 = $d['smtN1']; $an = \Carbon\Carbon::parse($d['exercice']->date_fin)->format('Y'); @endphp
<div class="lf-titre">BILAN</div>
<table class="lf-t">
    <thead><tr><th style="width:30px">REF</th><th>ACTIF</th><th style="width:44px">NOTE</th><th style="width:100px">EXERCICE {{ $an }}<br>NET</th><th style="width:100px">EXERCICE {{ $an - 1 }}<br>NET</th></tr></thead>
    @foreach($S['actif'] as $ref => [$lib, $note, $val])
        <tr class="{{ $ref === 'GZ' ? 'gris-fonce' : '' }}">
            <td class="ref">{{ $ref }}</td><td>{{ $lib }}</td><td class="note">{{ $note }}</td>
            <td class="m">{{ $nf($val) }}</td><td class="m">{{ $S1 ? $nf($S1['actif'][$ref][2]) : '' }}</td>
        </tr>
    @endforeach
</table>
