@php $R = $d['smt']['resultat']; $R1 = $d['smtN1']['resultat'] ?? null; $an = \Carbon\Carbon::parse($d['exercice']->date_fin)->format('Y'); @endphp
<div class="lf-titre">COMPTE DE RÉSULTAT</div>
<table class="lf-t">
    <thead><tr><th style="width:34px">REF</th><th>LIBELLÉS</th><th style="width:40px">NOTE</th><th style="width:100px">EXERCICE {{ $an }}</th><th style="width:100px">EXERCICE {{ $an - 1 }}</th></tr></thead>
    @foreach(\App\Services\Liasse\LiasseSyscohada::SMT_RESULTAT as $ref => [$lib, $note])
        <tr class="{{ $ref === 'KZC' ? 'gris-fonce' : (in_array($ref, ['KX', 'JX', 'KZ'], true) ? 'gris' : '') }}">
            <td class="ref">{{ $ref }}</td><td class="{{ in_array($ref, ['KX', 'JX', 'KZ', 'KZC'], true) ? '' : 'lib-retrait' }}">{{ $lib }}</td><td class="note">{{ $note }}</td>
            <td class="m">{{ $nf($R[$ref]) }}</td><td class="m">{{ $R1 ? $nf($R1[$ref]) : '' }}</td>
        </tr>
    @endforeach
</table>
<p class="lf-pied">Recettes et dépenses issues du journal de trésorerie (note 7) : chaque encaissement ou décaissement est classé selon la nature de sa contrepartie.</p>
