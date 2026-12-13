{{-- Bilan page 1/1 : actif et passif côte à côte (cotes du modèle, px à 80 dpi / 3.15). Montant nul = « - ». --}}
@php
    $A = $d['bilan']['actif']; $A1 = $d['bilanN1']['actif'] ?? null;
    $P = $d['bilan']['passif']; $P1 = $d['bilanN1']['passif'] ?? null;
    $mm = fn ($px) => round($px / 3.15, 2);
    $v = fn ($x) => abs(round((float) $x)) < 1 ? '-' : (round($x) < 0 ? '-' : '') . number_format(abs(round($x)), 0, ',', ' ');
    $libA = ['AD' => 'IMMOBILISATIONS  INCORPORELLES', 'AE' => 'Frais de développement et de prospection', 'AF' => 'Brevets, licences, logiciels et droits similaires', 'AG' => 'Fonds commercial et droit au bail',
        'AH' => 'Autres  immobilisations incorporelles', 'AI' => 'IMMOBILISATIONS  CORPORELLES', 'AJ' => '<i>Terrains (1)<br>Dont Placement Net :</i>', 'AK' => '<i>Bâtiments (1)<br>Dont Placement Net :</i>',
        'AL' => 'Aménagements,  agencements  et installations', 'AM' => 'Matériel, mobilier et actifs biologiques', 'AN' => 'Matériel  de transport', 'AP' => '<b>AVANCES ET ACOMPTES VERSES SUR IMMOBILISATIONS</b>',
        'AQ' => 'IMMOBILISATIONS  FINANCIERES', 'AR' => 'Titres de participation', 'AS' => 'Autres  immobilisations financières', 'AZ' => 'TOTAL  ACTIF IMMOBILISE', 'BA' => '<b>ACTIF  CIRCULANT HAO</b>',
        'BB' => '<b>STOCKS ET ENCOURS</b>', 'BG' => 'CREANCES ET  EMPLOIS ASSIMILES', 'BH' => 'Fournisseurs  avances versées', 'BI' => 'Clients', 'BJ' => 'Autres  créances', 'BK' => 'TOTAL  ACTIF CIRCULANT',
        'BQ' => 'Titres de placement', 'BR' => 'Valeurs à encaisser', 'BS' => 'Banques, chèques postaux, caisse et assimilés', 'BT' => 'TOTAL  TRESORERIE-ACTIF', 'BU' => 'Ecart de conversion-Actif', 'BZ' => 'TOTAL  GENERAL'];
    $notesA = ['AD' => 3, 'AI' => 3, 'AP' => 3, 'AQ' => 4, 'BA' => 5, 'BB' => 6, 'BH' => 17, 'BI' => 7, 'BJ' => 8, 'BQ' => 9, 'BR' => 10, 'BS' => 11, 'BU' => 12];
    $pas = [['CA', 'Capital', 13], ['CB', 'Apporteurs capital non appelé (-)', 13], ['CD', 'Primes liées au capital social', 14], ['CE', 'Ecarts de réévaluation', '3e'], ['CF', 'Réserves indisponibles', 14],
        ['CG', 'Réserves libres', 14], ['CH', 'Report à nouveau (+ ou -)', 14], ['CJ', 'Résultat net de l\'exercice (bénéfice + ou perte -)', ''], ['CL', 'Subventions  d\'investissement', 15], ['CM', 'Provisions  réglementées', 15],
        ['CP', 'TOTAL  CAPITAUX PROPRES ET RESSOURCES ASSIMILEES', ''], ['DA', 'Emprunts et dettes financières diverses', 16], ['DB', 'Dettes de location acquisition', 16], ['DC', 'Provisions pour risques et charges', 16],
        ['DD', 'TOTAL  DETTES FINANCIERES ET RESSOURCES ASSIMILEES', ''], ['DF', 'TOTAL  RESSOURCES STABLES', ''], ['DH', 'Dettes circulantes H.A.O', 5], ['DI', 'Clients, avances reçues', 7], ['DJ', 'Fournisseurs d\'exploitation', 17],
        ['DK', 'Dettes fiscales et sociales', 18], ['DM', 'Autres dettes', 19], ['DN', 'Provisions pour risques et charges à court terme', 19], ['DP', 'TOTAL  PASSIF CIRCULANT', ''], null,
        ['DQ', 'Banques,  crédits d\'escompte', 20], ['DR', 'Banques, établissements financiers et crédits de trésorerie', 20], ['DT', 'TOTAL  TRESORERIE-PASSIF', ''], ['DV', 'Ecart de conversion-Passif', 12], ['DZ', 'TOTAL  GENERAL', '']];
    $grisA = ['AD', 'AI', 'AQ', 'AZ', 'BG', 'BK', 'BT', 'BZ']; $grisP = ['CP', 'DD', 'DF', 'DP', 'DT', 'DZ'];
    $hauts = ['AJ' => 15, 'AK' => 15, 'AN' => 16, 'AP' => 12, 'BS' => 15, 'BQ' => 9];
    $refs = array_keys($libA);
    $th = 'font-size:3.6pt';
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'BILAN'])
<table class="lf-t lf-abs" style="left:{{ $mm(28) }}mm; top:{{ $mm(96) }}mm; width:{{ $mm(605) }}mm; font-size:3.7pt;">
    <colgroup>@foreach([14, 151, 17, 45, 45, 45, 50, 14, 117, 16, 45, 46] as $w)<col style="width:{{ $mm($w) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(14) }}mm"><th class="h" rowspan="2" style="{{ $th }}">REF</th><th class="h" rowspan="2" style="{{ $th }}">ACTIF</th><th class="h" rowspan="2" style="{{ $th }}">NOTE</th><th class="h" colspan="3" style="{{ $th }}">EXERCICE au 31/12/N</th><th class="h" style="{{ $th }}">EXERCICE AU<br>31/12/N-1</th>
        <th class="h" rowspan="2" style="{{ $th }}">REF</th><th class="h" rowspan="2" style="{{ $th }}">PASSIF</th><th class="h" rowspan="2" style="{{ $th }}">NOTE</th><th class="h" style="{{ $th }}">EXERCICE AU<br>31/12/N</th><th class="h" style="{{ $th }}">EXERCICE AU<br>31/12/N-1</th></tr>
    <tr style="height:{{ $mm(15) }}mm"><th class="h" style="{{ $th }}">BRUT</th><th class="h" style="{{ $th }}">AMORT et<br>DEPREC.</th><th class="h" style="{{ $th }}">NET</th><th class="h" style="{{ $th }}">NET</th><th class="h" style="{{ $th }}">NET</th><th class="h" style="{{ $th }}">NET</th></tr>
    @foreach($refs as $i => $ref)
        @php $p = $pas[$i] ?? null; $ga = in_array($ref, $grisA, true); $gp = $p && in_array($p[0], $grisP, true); $sa = $ga ? 'background:#d9d9d9;font-weight:bold;' : ''; $sp = $gp ? 'background:#d9d9d9;font-weight:bold;' : ''; @endphp
        <tr style="height:{{ $mm($hauts[$ref] ?? 9.3) }}mm">
            <td class="c" style="{{ $sa }}">{{ $ref }}</td><td style="{{ $sa }}">{!! $libA[$ref] !!}</td><td class="c" style="{{ $sa }}">{{ $notesA[$ref] ?? '' }}</td>
            <td class="m" style="{{ $sa }}">{{ $v($A[$ref]['brut']) }}</td><td class="m" style="{{ $sa }}">{{ $v($A[$ref]['amort']) }}</td><td class="m" style="{{ $sa }}">{{ $v($A[$ref]['net']) }}</td><td class="m" style="{{ $sa }}">{{ $A1 ? $v($A1[$ref]['net']) : '-' }}</td>
            @if($p)
                <td class="c" style="{{ $sp }}">{{ $p[0] }}</td><td style="{{ $sp }}">{{ $p[1] }}</td><td class="c" style="{{ $sp }}">{{ $p[2] }}</td>
                <td class="m" style="{{ $sp }}">{{ $v($P[$p[0]]['net']) }}</td><td class="m" style="{{ $sp }}">{{ $P1 ? $v($P1[$p[0]]['net']) : '-' }}</td>
            @else
                <td></td><td></td><td></td><td></td><td></td>
            @endif
        </tr>
    @endforeach
</table>
