{{-- Compte de résultat (cotes du modèle, px à 80 dpi / 3.15). Montant nul = « - », charges précédées de « - ». --}}
@php
    $C = $d['cr']; $C1 = $d['crN1'];
    $mm = fn ($px) => round($px / 3.15, 2);
    $L = [
        ['TA', 'Ventes de marchandises', 'A', '+', '21'], ['RA', 'Achats de marchandises', '', '-', '22'], ['RB', 'Variation de stocks de marchandises', '', '-/+', '6'],
        ['XA', 'MARGE  COMMERCIALE  (Somme TA à RB)'], ['TB', 'Ventes de produits fabriqués', 'B', '+', '21'], ['TC', 'Travaux, services vendus', 'C', '+', '21'], ['TD', 'Produits accessoires', 'D', '+', '21'],
        ['XB', 'CHIFFRE D\'AFFAIRES (A + B + C + D)'], ['TE', 'Production stockée (ou déstockage)', '', '-/+', '6'], ['TF', 'Production immobilisée', '', '+', '21'], ['TG', 'Subventions d\'exploitation', '', '+', '21'],
        ['TH', 'Autres produits', '', '+', '21'], ['TI', 'Transferts de charges d\'exploitation', '', '+', '12'], ['RC', 'Achats de matières premières et fournitures liées', '', '-', '22'],
        ['RD', 'Variation de stocks de matières premières et fournitures liées', '', '-/+', '6'], ['RE', 'Autres achats', '', '-', '22'], ['RF', 'Variation de stocks d\'autres approvisionnements', '', '-/+', '6'],
        ['RG', 'Transports', '', '-', '23'], ['RH', 'Services extérieurs', '', '-', '24'], ['RI', 'Impôts et taxes', '', '-', '25'], ['RJ', 'Autres charges', '', '-', '26'],
        ['XC', 'VALEUR AJOUTEE (XB +RA+RB) + (somme TE à RJ)'], ['RK', 'Charges de personnel', '', '-', '27'], ['XD', 'EXCEDENT BRUT D\'EXPLOITATION (XC+RK)'],
        ['TJ', 'Reprises d\'amortissements, provisions et dépréciations', '', '+', '28'], ['RL', 'Dotations aux amortissements, aux provisions et dépréciations', '', '-', '3C&28'],
        ['XE', 'RESULTAT D\'EXPLOITATION (XD+TJ+ RL)'], ['TK', 'Revenus financiers et assimilés', '', '+', '29'], ['TL', 'Reprises de provisions  et dépréciations financières', '', '+', '28'],
        ['TM', 'Transferts de charges financières', '', '+', '12'], ['RM', 'Frais financiers et charges assimilées', '', '-', '29'], ['RN', 'Dotations aux provisions et aux dépréciations financières', '', '-', '3C&28'],
        ['XF', 'RESULTAT  FINANCIER  (somme TK à RN)'], ['XG', 'RESULTAT  DES ACTIVITES ORDINAIRES (XE+XF)'], ['TN', 'Produits des cessions d\'immobilisations', '', '+', '3D'],
        ['TO', 'Autres Produits HAO', '', '+', '30'], ['RO', 'Valeurs comptables des cessions d\'immobilisations', '', '-', '3D'], ['RP', 'Autres Charges HAO', '', '-', '30'],
        ['XH', 'RESULTAT HORS ACTIVITES ORDINAIRES (somme TN à RP)'], ['RQ', 'Participation des travailleurs', '', '-', '30'], ['RS', 'Impôts sur le résultat', '', '-', '37'], ['XI', 'RESULTAT NET (XG+XH+RQ+RS)'],
    ];
    // Montant sur deux cellules : signe « - » à gauche, nombre à droite (format comptable du modèle).
    $cell = function ($x, $st = '') {
        $r = round((float) $x);
        $sg = $r < 0 ? '-' : '';
        $s = $r == 0 ? '-' : number_format(abs($r), 0, ',', ' ');

        return '<td style="border-right:0;padding:0 0 0 .5mm;' . $st . '">' . $sg . '</td><td class="m" style="border-left:0;' . $st . '">' . $s . '</td>';
    };
    $rh = $mm(16.9);
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'COMPTE DE RESULTAT'])
<table class="lf-t lf-abs" style="left:{{ $mm(33) }}mm; top:{{ $mm(150) }}mm; width:{{ $mm(601) }}mm; font-size:7.8pt;">
    <colgroup>@foreach([27, 320, 17, 24, 42, 7, 78, 7, 79] as $w)<col style="width:{{ $mm($w) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(29) }}mm"><th class="h" rowspan="2">REF</th><th class="h" rowspan="2" colspan="2">LIBELLES</th><th class="h" rowspan="2">(2)</th><th class="h" rowspan="2">NOTE</th><th class="h" colspan="2">EXERCICE AU<br>31/12/N</th><th class="h" colspan="2">EXERCICE AU<br>31/12/N-1</th></tr>
    <tr style="height:{{ $mm(17) }}mm"><th class="h" colspan="2">NET (1)</th><th class="h" colspan="2">NET (1)</th></tr>
    @foreach($L as $l)
        @php $x = str_starts_with($l[0], 'X'); $st = $x ? 'background:#d9d9d9;font-weight:bold;' : ''; @endphp
        <tr style="height:{{ $rh }}mm">
            <td class="c" style="{{ $st }}">{{ $l[0] }}</td><td style="padding-left:2.6mm; {{ $st }} {{ $x ? '' : 'border-right:0;' }}">{{ $l[1] }}</td><td class="c" style="font-weight:bold; {{ $st }} {{ $x ? '' : 'border-left:0;' }}">{{ $l[2] ?? '' }}</td>
            <td class="c" style="font-weight:bold; {{ $st }}">{{ $l[3] ?? '' }}</td><td class="c" style="{{ $st }}">{{ $l[4] ?? '' }}</td>
            {!! $cell($C[$l[0]]['montant'] ?? 0, $st) !!}{!! $C1 ? $cell($C1[$l[0]]['montant'] ?? 0, $st) : '<td style="border-right:0;' . $st . '"></td><td class="m" style="border-left:0;' . $st . '"></td>' !!}
        </tr>
    @endforeach
</table>
