@php
    $id = $d['ident'];
    $smt = $d['regime'] === 'smt';
    $docs = [
        ['Fiche d\'identification et renseignements divers', true],
        ['Bilan', true],
        ['Compte de résultat', true],
        ['Tableau des flux de trésorerie', !$smt],
        ['Notes annexes', true],
        ['États supplémentaires DGI', true],
    ];
@endphp
<div style="border:3px double #000; padding:22px 26px; min-height:900px;">
    <table style="width:100%"><tr>
        <td style="width:55%; font-weight:bold; font-size:10px; line-height:1.6;">RÉPUBLIQUE DE CÔTE D'IVOIRE<br>MINISTÈRE EN CHARGE DES FINANCES<br>DIRECTION GÉNÉRALE DES IMPÔTS</td>
        <td style="text-align:right; font-size:10px;">CENTRE DE DÉPÔT DE :<br><b>{{ $id['centre_depot'] ?: '……………………' }}</b></td>
    </tr></table>
    <div class="lf-titre" style="margin-top:50px; font-size:17px;">ÉTATS FINANCIERS NORMALISÉS<br>SYSTÈME COMPTABLE OHADA</div>
    <div class="lf-sous-titre" style="font-size:12px; margin-top:4px;">EXERCICE CLOS LE {{ $id['fin']->format('d/m/Y') }}</div>
    <table class="lf-t lf-garde" style="margin-top:30px;">
        <thead><tr><th colspan="2">DÉSIGNATION DE L'ENTITÉ</th></tr></thead>
        <tr><td style="width:40%">Dénomination sociale</td><td><b>{{ $id['denomination'] }}</b></td></tr>
        <tr><td>Sigle usuel</td><td>{{ $id['sigle'] }}</td></tr>
        <tr><td>Adresse</td><td>{{ $id['adresse'] }}</td></tr>
        <tr><td>N° de compte contribuable (NCC)</td><td>{{ $id['ncc'] }}</td></tr>
        <tr><td>N° de télédéclarant (NTD)</td><td>{{ $id['ntd'] }}</td></tr>
    </table>
    <div class="lf-titre" style="margin-top:26px; font-size:14px;">{{ $d['systeme'] }}</div>
    <table class="lf-t lf-garde">
        <thead><tr><th style="text-align:left">Documents déposés</th><th style="width:60px">Déposé</th></tr></thead>
        @foreach($docs as [$lib, $ok])
            <tr><td>{{ $lib }}</td><td style="text-align:center"><span class="lf-coche">{{ $ok ? '✘' : '' }}</span></td></tr>
        @endforeach
    </table>
    <table style="width:100%; margin-top:16px; font-size:10px;"><tr>
        <td>Nombre de pages déposées : <b>{{ $d['nbPages'] }}</b></td>
        <td style="text-align:right">Nombre d'exemplaires : <b>{{ $id['nb_exemplaires'] ?: '……' }}</b></td>
    </tr></table>
    <table class="lf-t" style="margin-top:40px;">
        <thead><tr><th colspan="3">RÉSERVÉ À LA DIRECTION GÉNÉRALE DES IMPÔTS</th></tr></thead>
        <tr><td style="height:60px; width:33%; vertical-align:top">Date de dépôt :</td><td style="vertical-align:top; width:33%">Agent :</td><td style="vertical-align:top">Signature et cachet :</td></tr>
    </table>
</div>
