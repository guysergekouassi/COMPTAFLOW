{{-- Bilan page 2/2 : passif (libellés et cotes du modèle, px à 80 dpi / 3.15). --}}
@php
    $P = $d['bilan']['passif'];
    $P1 = $d['bilanN1']['passif'] ?? null;
    $mm = fn ($px) => round($px / 3.15, 2);
    $v = fn ($x) => abs(round((float) $x)) < 1 ? '' : (round($x) < 0 ? '-' : '') . number_format(abs(round($x)), 0, ',', ' ');
    $lib = [
        'CA' => ['Capital', 13], 'CB' => ['Apporteurs capital non appelé (-)', 13], 'CD' => ['Primes liées au capital social', 14], 'CE' => ['Ecarts de réévaluation', '3e'],
        'CF' => ['Réserves indisponibles', 14], 'CG' => ['Réserves libres', 14], 'CH' => ['Report à nouveau (+ ou -)', 14], 'CJ' => ['Résultat net de l\'exercice (bénéfice + ou perte -)', ''],
        'CL' => ['Subventions  d\'investissement', 15], 'CM' => ['Provisions  réglementées', 15], 'CP' => ['TOTAL  CAPITAUX PROPRES ET  RESSOURCES ASSIMILEES', ''],
        'DA' => ['Emprunts et dettes financières diverses', 16], 'DB' => ['Dettes de location-acquisition', 16], 'DC' => ['Provisions pour risques et charges', 16],
        'DD' => ['TOTAL  DETTES FINANCIERES ET  RESSOURCES ASSIMILEES', ''], 'DF' => ['TOTAL  RESSOURCES STABLES', ''], 'DH' => ['Dettes circulantes HAO', 5],
        'DI' => ['Clients, avances reçues', 7], 'DJ' => ['Fournisseurs d\'exploitation', 17], 'DK' => ['Dettes fiscales et sociales', 18], 'DM' => ['Autres dettes', 19],
        'DN' => ['Provisions pour risques et charges à court terme', 19], 'DP' => ['TOTAL  PASSIF CIRCULANT', ''], '--' => null, 'DQ' => ['Banques,  crédits d\'escompte', 20],
        'DR' => ['Banques, établissements financiers et crédits de trésorerie', 20], 'DT' => ['TOTAL   TRESORERIE-PASSIF', ''], 'DV' => ['Ecart de conversion-Passif', 12], 'DZ' => ['TOTAL GENERAL', ''],
    ];
    $gris = ['CP', 'DD', 'DF', 'DP', 'DT', 'DZ'];
    $rh = $mm(20.35);
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'BILAN'])
<table class="lf-t lf-abs" style="left:{{ $mm(34) }}mm; top:{{ $mm(152) }}mm; width:{{ $mm(599) }}mm; font-size:6.2pt;">
    <colgroup>@foreach([25, 378, 32, 82, 82] as $w)<col style="width:{{ $mm($w) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(27) }}mm"><th class="h" rowspan="2">REF</th><th class="h" rowspan="2">PASSIF (1)</th><th class="h" rowspan="2">NOTE</th><th class="h">EXERCICE AU<br>31/12/N</th><th class="h">EXERCICE AU<br>31/12/N-1</th></tr>
    <tr style="height:{{ $mm(18) }}mm"><th class="h">NET</th><th class="h">NET</th></tr>
    @foreach($lib as $ref => $l)
        @if($l === null)
            <tr style="height:{{ $rh }}mm"><td colspan="5" class="hach" style="background:#d0cece"></td></tr>
            @continue
        @endif
        @php $g = in_array($ref, $gris, true); @endphp
        <tr style="height:{{ $rh }}mm; {{ $g ? 'background:#d9d9d9; font-weight:bold;' : '' }}">
            <td class="c" style="{{ $g ? 'font-weight:bold' : '' }}">{{ $ref }}</td>
            <td style="padding-left:2.6mm">{{ $l[0] }}</td>
            <td class="c">{{ $l[1] }}</td>
            <td class="m">{{ $v($P[$ref]['net']) }}</td>
            <td class="m">{{ $P1 ? $v($P1[$ref]['net']) : '' }}</td>
        </tr>
    @endforeach
</table>
