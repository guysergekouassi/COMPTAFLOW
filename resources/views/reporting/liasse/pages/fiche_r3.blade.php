{{-- Fiche R3 : dirigeants et conseil d'administration (px à 150 dpi / 5.906). --}}
@php
    $id = $d['ident'];
    $k = 5.906;
    $mm = fn ($px) => round($px / $k, 2);
    $cols = [82, 364, 504, 644, 784, 919, 1157];
    $nb = \App\Services\Liasse\DossierLiasse::LIGNES_R3;
    $i0 = (($p['suite'] ?? 1) - 1) * $nb;
    $dir = array_pad(array_slice($id['dirigeants'] ?? [], $i0, $nb), $nb, null);
    $cons = array_pad(array_slice($id['conseil'] ?? [], $i0, $nb), $nb, null);
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'FICHE&nbsp; R3 : FICHE D\'IDENTIFICATION ET RENSEIGNEMENTS DIVERS 3' . (($p['suite'] ?? 1) > 1 ? ' (suite)' : '')])
<div class="lf-abs" style="left:0; width:210mm; top:{{ $mm(266) }}mm; text-align:center; font-weight:bold; font-size:7.6pt;">DIRIGEANTS (<sup>1</sup>)</div>
<table class="lf-t lf-abs" style="left:{{ $mm(82) }}mm; top:{{ $mm(309) }}mm; width:{{ $mm(1075) }}mm; font-size:6.4pt;">
    <colgroup>@for($i = 0; $i < 6; $i++)<col style="width:{{ $mm($cols[$i + 1] - $cols[$i]) }}mm">@endfor</colgroup>
    <tr style="height:{{ $mm(67) }}mm"><th class="h">Nom et Prénoms</th><th class="h"></th><th class="h">Autres<br>nationalités<br>(à préciser) (<sup>2</sup>)</th><th class="h">Qualité</th><th class="h">N°<br>d'identification<br>fiscale</th><th class="h">Adresse (BP, ville, pays, adresse<br>géographique et adresse email)</th></tr>
    @foreach($dir as $i => $l)
        @php $c = fn ($col) => $ed('ident.dirigeants.' . ($i0 + $i) . '.' . $col, $l[$col] ?? ''); @endphp
        <tr style="height:{{ $mm(44) }}mm; font-size:7pt">
            <td class="{{ $l ? '' : 's' }}" style="font-weight:bold; padding-left:3.2mm">{{ $c('nom') }}</td><td class="{{ $l ? '' : 's' }}">{{ $c('nationalite') }}</td><td class="s">{{ $c('autre_nationalite') }}</td>
            <td class="{{ $l ? '' : 's' }}">{{ $c('qualite') }}</td><td class="{{ $l ? '' : 's' }}">{{ $c('nif') }}</td><td class="{{ $l ? '' : 's' }}">{{ $c('adresse') }}</td></tr>
    @endforeach
</table>
<div class="lf-abs lf-pied" style="left:{{ $mm(84) }}mm; top:{{ $mm(866) }}mm; font-size:6pt;">(1) Dirigeants = Président Directeur Général, Directeur Général, Administrateur Général, Gérant, Autres.</div>
<div class="lf-abs lf-pied" style="left:{{ $mm(84) }}mm; top:{{ $mm(888) }}mm; font-size:6pt;">(2) En cas de double nationalité</div>
<div class="lf-abs" style="left:0; width:210mm; top:{{ $mm(907) }}mm; text-align:center; font-weight:bold; font-size:7.6pt;">MEMBRES DU CONSEIL D'ADMINISTRATION</div>
<table class="lf-t lf-abs" style="left:{{ $mm(82) }}mm; top:{{ $mm(948) }}mm; width:{{ $mm(1075) }}mm; font-size:7.4pt;">
    <colgroup>@for($i = 0; $i < 6; $i++)<col style="width:{{ $mm($cols[$i + 1] - $cols[$i]) }}mm">@endfor</colgroup>
    <tr style="height:{{ $mm(47) }}mm"><th class="h">Nom et Prénoms</th><th class="h" colspan="2">Structure représentée</th><th class="h">Qualité</th><th class="h" colspan="2">Adresse (BP, ville, pays, adresse<br>géographique et adresse email)</th></tr>
    @foreach($cons as $i => $l)
        @php $c = fn ($col) => $ed('ident.conseil.' . ($i0 + $i) . '.' . $col, $l[$col] ?? ''); @endphp
        <tr style="height:{{ $mm(44) }}mm; font-size:7pt"><td class="s">{{ $c('nom') }}</td><td class="s" colspan="2">{{ $c('structure') }}</td><td class="s">{{ $c('qualite') }}</td><td class="s" colspan="2">{{ $c('adresse') }}</td></tr>
    @endforeach
</table>
