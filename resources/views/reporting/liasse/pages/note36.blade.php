{{-- Note 36 : table des codes (forme juridique, régime fiscal, pays). Cotes relevées sur le modèle (px à 80 dpi / 3.15). --}}
@php
    $mm = fn ($px) => round($px / 3.15, 2);
    $gauche = [
        [233, 'Société Anonyme (SA) à participation publique', '0', '0'], [265, 'Société Anonyme (SA)', '0', '1'], [297, 'Société par Actions Simplifiée (SAS)', '0', '2', 29],
        [329, 'Société à Responsabilité Limitée (SARL)', '0', '3'], [362, 'Société en Commandite Simple (SCS)', '0', '4'], [394, 'Société en Nom Collectif (SNC)', '0', '5'],
        [426, 'Société en Participation (SP)', '0', '6'], [459, 'Groupement d\'Intérêt Economique (GIE)', '0', '7'], [491, 'Association', '0', '8'], [523, 'Autre forme juridique (à préciser)', '0', '9'],
        [555, '2 - Code régime fiscal', null, null, null, true],
        [588, 'Réel normal', '', '1'], [620, 'Réel simplifié', '', '2'], [652, 'Synthétique', '', '3'], [685, 'Forfait', '', '4'],
    ];
    $droite = [
        [249, 'Pays UEMOA (<sup>2</sup>)', '', ''], [282, 'Pays CEMAC (<sup>3</sup>)', '', ''], [314, 'Autres pays OHADA (<sup>4</sup>)', '', ''], [330, 'Afrique du Sud', '2', '0'],
        [346, 'Autres pays africains', '2', '1'], [378, 'Suisse', '2', '2'], [410, 'France', '2', '3'], [443, 'Autres pays de l\'Union Européenne', '3', '9'],
        [475, 'U.S.A.', '4', '0'], [507, 'Canada', '4', '1'], [523, 'Brésil', '4', '3'], [539, 'Autres pays américains', '4', '9'], [571, 'Chine', '5', '0'],
        [588, 'Inde', '5', '2'], [604, 'Liban', '5', '3'], [620, 'Autres pays asiatiques', '5', '9'], [636, 'Russie', '6', '0'], [668, 'Autres pays', '9', '9'],
        [701, '(Zone monétaire = Zone franc CFA)', null, null],
    ];
    $fs = 6.9;
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'NOTE 36 : TABLE DES CODES'])
<div class="lf-abs" style="left:{{ $mm(29) }}mm; top:{{ $mm(184) }}mm; width:{{ $mm(604) }}mm; height:{{ $mm(622) }}mm; border:0.2mm solid #808080;"></div>
<div class="lf-abs" style="left:{{ $mm(29) }}mm; top:{{ $mm(184) }}mm; width:{{ $mm(604) }}mm; height:{{ $mm(25) }}mm; background:#d9e1f2; border:0.2mm solid #808080;"></div>
<div class="lf-abs b" style="left:{{ $mm(29) }}mm; top:{{ $mm(191) }}mm; width:{{ $mm(304) }}mm; text-align:center; font-weight:bold; font-size:7.8pt;">1- Code forme juridique <sup style="font-size:5pt">(1)</sup></div>
<div class="lf-abs b" style="left:{{ $mm(333) }}mm; top:{{ $mm(191) }}mm; width:{{ $mm(300) }}mm; text-align:center; font-weight:bold; font-size:7.8pt;">3- Code pays du siège social</div>
@foreach([[277, 28], [305, 28], [577, 28], [605, 28]] as [$x, $w])
    <div class="lf-abs" style="left:{{ $mm($x) }}mm; top:{{ $mm(209) }}mm; width:{{ $mm($w) }}mm; height:{{ $mm(500) }}mm; background:#f2f2f2; border:0.2mm solid #808080;"></div>
@endforeach
<div class="lf-abs" style="left:{{ $mm(333) }}mm; top:{{ $mm(184) }}mm; height:{{ $mm(525) }}mm; border-left:0.2mm solid #808080;"></div>
<div class="lf-abs" style="left:{{ $mm(29) }}mm; top:{{ $mm(709) }}mm; width:{{ $mm(604) }}mm; border-top:0.2mm solid #808080;"></div>
@foreach($gauche as $r)
    <div class="lf-abs" style="left:{{ $mm($r[4] ?? 32) }}mm; top:{{ $mm($r[0] - 5) }}mm; font-size:{{ $fs }}pt; {{ !empty($r[5]) ? 'font-weight:bold' : '' }}">{{ $r[1] }}</div>
    @if($r[2] !== null)
        <div class="lf-abs" style="left:{{ $mm(277) }}mm; width:{{ $mm(28) }}mm; text-align:center; top:{{ $mm($r[0] - 5) }}mm; font-size:{{ $fs }}pt;">{{ $r[2] }}</div>
        <div class="lf-abs" style="left:{{ $mm(305) }}mm; width:{{ $mm(28) }}mm; text-align:center; top:{{ $mm($r[0] - 5) }}mm; font-size:{{ $fs }}pt;">{{ $r[3] }}</div>
    @endif
@endforeach
@foreach($droite as $r)
    <div class="lf-abs" style="left:{{ $mm(339) }}mm; top:{{ $mm($r[0] - 5) }}mm; font-size:{{ $fs }}pt;">{!! $r[1] !!}</div>
    @if($r[2] !== null)
        <div class="lf-abs" style="left:{{ $mm(577) }}mm; width:{{ $mm(28) }}mm; text-align:center; top:{{ $mm($r[0] - 5) }}mm; font-size:{{ $fs }}pt;">{{ $r[2] }}</div>
        <div class="lf-abs" style="left:{{ $mm(605) }}mm; width:{{ $mm(28) }}mm; text-align:center; top:{{ $mm($r[0] - 5) }}mm; font-size:{{ $fs }}pt;">{{ $r[3] }}</div>
    @endif
@endforeach
@foreach([
    [731, '(<sup>1</sup>) Remplacer le premier 0 par 1 si l\'entreprise bénéficie d\'un agrément prioritaire'],
    [747, '(<sup>2</sup>) Bénin = 01 ; Burkina = 02 ; Côte d\'Ivoire = 03 ; Guinée Bissau = 04 ; Mali = 05 ; Niger = 06 ; Sénégal = 07 ; Togo = 08'],
    [764, '(<sup>3</sup>) Cameroun = 09 ; Centrafrique = 10 ; Congo = 11 ; Gabon = 12 ; Guinée Equatoriale = 13 ; Tchad = 14'],
    [780, '(<sup>4</sup>) Comores = 15 ; Guinée Conakry = 16'],
] as [$y, $t])
    <div class="lf-abs" style="left:{{ $mm(30) }}mm; top:{{ $mm($y - 5) }}mm; font-size:{{ $fs }}pt;">{!! $t !!}</div>
@endforeach
