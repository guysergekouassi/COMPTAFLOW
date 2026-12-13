{{-- Bilan page 1/2 : actif (libellés et cotes du modèle, px à 80 dpi / 3.15). Montant nul = case vide. --}}
@php
    $A = $d['bilan']['actif'];
    $A1 = $d['bilanN1']['actif'] ?? null;
    $mm = fn ($px) => round($px / 3.15, 2);
    $v = fn ($x) => abs(round((float) $x)) < 1 ? '' : (round($x) < 0 ? '-' : '') . number_format(abs(round($x)), 0, ',', ' ');
    $an = \Carbon\Carbon::parse($d['exercice']->date_fin)->format('Y');
    $lib = [
        'AD' => ['IMMOBILISATIONS INCORPORELLES', 3], 'AE' => ['Frais de développement et de prospection'], 'AF' => ['Brevets, licences, logiciels, et  droits similaires'],
        'AG' => ['Fonds commercial et droit au bail'], 'AH' => ['Autres immobilisations incorporelles'], 'AI' => ['IMMOBILISATIONS CORPORELLES', 3],
        'AJ' => ['Terrains<br><i>dont Placement Net:</i>'], 'AK' => ['Bâtiments<br><i>dont Placement Net:</i>'], 'AL' => ['Aménagements, agencements et installations'],
        'AM' => ['Matériel, mobilier et actifs biologiques'], 'AN' => ['Matériel de transport'], 'AP' => ['<b>AVANCES ET ACOMPTES VERSES SUR IMMOBILISATIONS</b>'],
        'AQ' => ['IMMOBILISATIONS FINANCIERES', 4], 'AR' => ['Titres de participation'], 'AS' => ['Autres immobilisations financières'], 'AZ' => ['TOTAL ACTIF IMMOBILISE'],
        'BA' => ['<b>ACTIF CIRCULANT HAO</b>', 5], 'BB' => ['<b>STOCKS ET ENCOURS</b>', 6], 'BG' => ['CREANCES ET EMPLOIS ASSIMILES'], 'BH' => ['Fournisseurs avances versées', 17],
        'BI' => ['Clients', 7], 'BJ' => ['Autres créances', 8], 'BK' => ['TOTAL ACTIF CIRCULANT'], 'BQ' => ['Titres de placement', 9], 'BR' => ['Valeurs à encaisser', 10],
        'BS' => ['Banques, chèques postaux, caisse et assimilés', 11], 'BT' => ['TOTAL TRESORERIE-ACTIF'], 'BU' => ['Ecart de conversion-Actif', 12], 'BZ' => ['TOTAL GENERAL'],
    ];
    $gris = ['AD', 'AI', 'AQ', 'AZ', 'BG', 'BK', 'BT', 'BZ'];
    $rh = $mm(17.9);
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'BILAN'])
<table class="lf-t lf-abs" style="left:{{ $mm(34) }}mm; top:{{ $mm(139) }}mm; width:{{ $mm(599) }}mm; font-size:6.2pt;">
    <colgroup>@foreach([23, 254, 28, 73, 74, 74, 73] as $w)<col style="width:{{ $mm($w) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(24) }}mm"><th class="h" rowspan="2">REF</th><th class="h" rowspan="2">ACTIF (1)</th><th class="h" rowspan="2">NOTE</th><th class="h" colspan="3">EXERCICE au 31/12/ N</th><th class="h">EXERCICE AU<br>31/12/N-1</th></tr>
    <tr style="height:{{ $mm(24) }}mm"><th class="h">BRUT</th><th class="h">AMORT et DEPREC.</th><th class="h">NET</th><th class="h">NET</th></tr>
    @foreach($lib as $ref => $l)
        @php $g = in_array($ref, $gris, true); @endphp
        <tr style="height:{{ $rh }}mm; {{ $g ? 'background:#d9d9d9; font-weight:bold;' : '' }}">
            <td class="c" style="{{ $g ? 'font-weight:bold' : '' }}">{{ $ref }}</td>
            <td style="padding-left:2.6mm">{!! $l[0] !!}</td>
            <td class="c">{{ $l[1] ?? $A[$ref]['note'] }}</td>
            <td class="m">{{ $v($A[$ref]['brut']) }}</td><td class="m">{{ $v($A[$ref]['amort']) }}</td><td class="m">{{ $v($A[$ref]['net']) }}</td>
            <td class="m">{{ $A1 ? $v($A1[$ref]['net']) : '' }}</td>
        </tr>
    @endforeach
</table>
