@php
    $P = $d['bilan']['passif'];
    $P1 = $d['bilanN1']['passif'] ?? null;
    $grises = \App\Services\Liasse\LiasseSyscohada::GRISES;
    $an = \Carbon\Carbon::parse($d['exercice']->date_fin)->format('Y');
    $bz = $d['bilan']['actif']['BZ']['net'];
    $ecart = round($bz - $P['DZ']['net']);
@endphp
<div class="lf-titre">BILAN</div>
<table class="lf-t">
    <thead><tr><th style="width:30px">REF</th><th>PASSIF</th><th style="width:34px">NOTE</th><th style="width:96px">EXERCICE AU 31/12/{{ $an }}<br>NET</th><th style="width:96px">EXERCICE AU 31/12/{{ $an - 1 }}<br>NET</th></tr></thead>
    @foreach($P as $ref => $l)
        @if($ref === 'DQ')<tr class="hachure"><td colspan="5"></td></tr>@endif
        <tr class="{{ $ref === 'DZ' ? 'gris-fonce' : (in_array($ref, $grises, true) ? 'gris' : '') }}">
            <td class="ref">{{ $ref }}</td>
            <td class="{{ $l['total'] ? '' : 'lib-retrait' }}">{{ $l['libelle'] }}</td>
            <td class="note">{{ $l['note'] }}</td>
            <td class="m">{{ $nf($l['net']) }}</td>
            <td class="m">{{ $P1 ? $nf($P1[$ref]['net']) : '' }}</td>
        </tr>
    @endforeach
</table>
<div class="lf-controle">
    Contrôle : Total actif (BZ) − Total passif (DZ) =
    <span class="{{ $ecart == 0 ? 'ok' : 'ko' }}">{{ $ecart == 0 ? '0 — bilan équilibré' : $nf($ecart) . ' — écart à analyser' }}</span>
</div>
@if(!empty($d['bilan']['nonRattaches']))
    <div class="lf-controle lf-ecran">
        Comptes non rattachés à une ligne du bilan :
        @foreach($d['bilan']['nonRattaches'] as $c){{ $c['numero'] }} ({{ $nf($c['solde']) }})@if(!$loop->last), @endif @endforeach
    </div>
@endif
