{{-- Compte de résultat SMT : recettes et dépenses issues du journal de trésorerie (note 7). --}}
@php
    $R = $d['smt']['resultat']; $R1 = $d['smtN1']['resultat'] ?? null;
    $mm = fn ($px) => round($px / 4.33, 2);
    $fs = $g['fs'] ?? 7.8;
    $nb = fn ($x) => round((float) $x) == 0 ? '' : (round((float) $x) < 0 ? '-' : '') . number_format(abs(round((float) $x)), 0, ',', ' ');
    // [libellé, note, style (t = total grisé, b = gras), hauteur px]
    $L = [
        'KA' => ['Recettes sur ventes ou prestations de services', '7'],
        'KB' => ['Autres recettes sur activités', '7'],
        'KX' => ['TOTAL DES RECETTES SUR PRODUITS (A)<br>(non compris recettes non encaissées)', '', 't', 39],
        'JA' => ['Dépenses sur achats', '7'], 'JB' => ['Dépenses sur loyers', '7'], 'JC' => ['Dépenses sur salaires', '7'],
        'JD' => ['Dépenses sur impôts et taxes', '7'], 'JE' => ['Charges d\'intérêts', '7'], 'JF' => ['Autres dépenses sur activités', '7'],
        'JX' => ['TOTAL DEPENSES SUR CHARGES &nbsp; (B)<br>( non compris charges non décaissées)', '', 't', 36],
        'KZ' => ['SOLDE (C): Excédent (+) ou insuffisance (-) de recettes (C= A - B)', '', 't'],
        'VA' => ['+ Variations des stocks sur les achats [N - (N-1)] &nbsp;(D)', ''],
        'VB' => ['+Variation des créances [N - (N-1)]', ''],
        'VC' => ['- Variation des dettes d\'exploitation [N - (N-1)] &nbsp;(F)', ''],
        'JG' => ['DOTATIONS AUX AMORTISSEMENTS &nbsp;(1) &nbsp;(G)', '', 'b'],
        'KZC' => ['RESULTAT DE L\'EXERCICE &nbsp;( H = &nbsp;C + &nbsp;D + E - F - G)', '', 't'],
    ];
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'COMPTE DE RESULTAT'])
<table class="lf-t lf-abs" style="left:{{ $mm(44) }}mm; top:{{ $mm(213) }}mm; width:{{ $mm(828) }}mm; font-size:{{ $fs * 0.98 }}pt;">
    <colgroup>@foreach([34, 471, 90, 117, 116] as $w)<col style="width:{{ $mm($w) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(49) }}mm"><th class="h" rowspan="2">REF</th><th class="h" rowspan="2">LIBELLES</th><th class="h" rowspan="2">NOTE</th><th class="h">EXERCICE AU<br>31/12/N</th><th class="h">EXERCICE AU<br>31/12/N-1</th></tr>
    <tr style="height:{{ $mm(24) }}mm"><th class="h">NET</th><th class="h">NET</th></tr>
    @foreach($L as $ref => $l)
        @php $t = $l[2] ?? ''; $st = $t === 't' ? 'background:#d9d9d9;font-weight:bold;' : ($t === 'b' ? 'font-weight:bold;' : ''); @endphp
        <tr style="height:{{ $mm($l[3] ?? 23) }}mm">
            <td class="c" style="{{ $t ? 'font-weight:bold;' : '' }}">{{ $ref }}</td>
            <td style="padding-left:{{ $ref === 'JG' ? '0.5mm' : '3mm' }}; {{ $st }}">{!! $l[0] !!}</td>
            <td class="c" style="{{ $st }}">{{ $l[1] }}</td>
            <td class="m" style="{{ $st }}">{{ $nb($R[$ref] ?? 0) }}</td><td class="m" style="{{ $st }}">{{ $R1 ? $nb($R1[$ref] ?? 0) : '' }}</td>
        </tr>
    @endforeach
</table>
