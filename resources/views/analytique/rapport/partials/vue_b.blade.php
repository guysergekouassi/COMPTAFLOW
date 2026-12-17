{{--
    Vue B : tous les axes sur une page ; chaque axe puis ses sections, résultat
    dessiné dans la ligne (barre verte à droite du zéro, rouge à gauche).
    $axes, $couleurs, $nf
--}}
@php
    $lignes = [];
    $max = 1;
    foreach ($axes as $a) {
        foreach ($a['sections'] as $s) { $max = max($max, abs($a['soldes']['rn'][$s['id']] ?? 0)); }
        $max = max($max, abs($a['soldes']['rn']['nv']));
    }
    $gauche = 70; $droite = 170;
    $barre = function ($v) use ($max, $gauche, $droite) {
        $w = abs($v) / $max * $droite;
        $neg = $v < 0 ? '<div class="ra-b ra-b-n" style="width:' . round(min($w, $gauche)) . 'px"></div>' : '';
        $pos = $v > 0 ? '<div class="ra-b ra-b-p" style="width:' . round($w) . 'px"></div>' : '';
        return '<table class="ra-barre" style="width:' . ($gauche + $droite + 2) . 'px"><tr><td style="width:' . $gauche . 'px">' . $neg . '</td><td class="ra-zero"></td><td style="width:' . $droite . 'px">' . $pos . '</td></tr></table>';
    };
    $marge = function ($r, $ca) {
        if (abs($ca) < 1) return '—';
        return '<span class="ra-pill ' . ($r < 0 ? 'ra-pill-n' : 'ra-pill-p') . '">' . number_format($r / $ca * 100, 1, ',', ' ') . ' %</span>';
    };
@endphp
<table class="ra-t">
    <thead>
        <tr>
            <th class="ra-g" style="min-width: 240px;">Axe / Section</th>
            <th>Chiffre d'affaires</th>
            <th>Charges</th>
            <th>Résultat</th>
            <th class="ra-g">Résultat (graphique)</th>
            <th>Marge</th>
            <th>Poids CA</th>
        </tr>
    </thead>
    <tbody>
    @foreach($axes as $a)
        @php $caT = $a['valeurs']['ca']['total']; $rnT = $a['soldes']['rn']['total']; @endphp
        <tr class="ra-axe">
            <td class="ra-g"><span class="ra-axe-code">Axe {{ $a['code'] }}</span>{{ $a['libelle'] }}</td>
            <td>{{ $nf($caT) }}</td>
            <td>{{ $nf($a['charges']['total']) }}</td>
            <td class="{{ $rnT < 0 ? 'ra-neg' : '' }}">{{ $nf($rnT) }}</td>
            <td></td>
            <td>{!! $marge($rnT, $caT) !!}</td>
            <td>100 %</td>
        </tr>
        @foreach($a['sections'] as $s)
            @php $id = $s['id']; $ca = $a['valeurs']['ca'][$id] ?? 0; $rn = $a['soldes']['rn'][$id] ?? 0; @endphp
            <tr>
                <td class="ra-g ra-indent"><span class="ra-puce ra-coul" style="background: {{ $couleurs[$id] ?? '#94a3b8' }};"></span>{{ $s['libelle'] }} <span style="color:#94a3b8; font-size:10px;">{{ $s['code'] }}</span></td>
                <td>{{ $nf($ca) }}</td>
                <td>{{ $nf($a['charges'][$id] ?? 0) }}</td>
                <td class="{{ $rn < 0 ? 'ra-neg' : 'ra-pos' }}" style="font-weight:700;">{{ $nf($rn) }}</td>
                <td class="ra-g">{!! $barre($rn) !!}</td>
                <td>{!! $marge($rn, $ca) !!}</td>
                <td>{{ abs($caT) >= 1 ? number_format($ca / $caT * 100, 1, ',', ' ') . ' %' : '—' }}<span class="ra-poids" style="width: {{ abs($caT) >= 1 ? max(0, round($ca / $caT * 60)) : 0 }}px;"></span></td>
            </tr>
        @endforeach
        @php $nvR = $a['soldes']['rn']['nv']; $nvC = $a['valeurs']['ca']['nv']; @endphp
        @if(abs($nvR) >= 1 || abs($nvC) >= 1)
            <tr class="ra-nv">
                <td class="ra-g ra-indent ra-nv">Non ventilé sur cet axe</td>
                <td class="ra-nv">{{ $nf($nvC) }}</td>
                <td class="ra-nv">{{ $nf($a['charges']['nv']) }}</td>
                <td class="ra-nv {{ $nvR < 0 ? 'ra-neg' : '' }}">{{ $nf($nvR) }}</td>
                <td class="ra-g">{!! $barre($nvR) !!}</td>
                <td class="ra-nv">—</td>
                <td class="ra-nv">{{ abs($caT) >= 1 ? number_format($nvC / $caT * 100, 1, ',', ' ') . ' %' : '—' }}</td>
            </tr>
        @endif
    @endforeach
    </tbody>
</table>
<div class="ra-legende">
    <span class="ra-puce" style="background:#15803d;"></span>Résultat positif
    &nbsp;&nbsp;<span class="ra-puce" style="background:#dc2626;"></span>Résultat négatif
    &nbsp;&nbsp;Trait vertical = zéro · Poids = part du chiffre d'affaires de l'axe · Le total de chaque axe égale le résultat général.
</div>
