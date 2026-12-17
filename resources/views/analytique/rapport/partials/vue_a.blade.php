{{--
    Vue A : le compte d'exploitation d'un axe, sections en colonnes (lecture du TFT).
    $axe      un axe de RapportAnalytique::calculer()
    $sections sections à afficher (toutes par défaut ; le PDF les découpe par pages)
    $couleurs section id => couleur
    $avecTotal true : colonnes Non ventilé et Total
--}}
@php
    $sections  = $sections ?? $axe['sections'];
    $avecTotal = $avecTotal ?? true;
    $R = \App\Services\Analytique\RapportAnalytique::RUBRIQUES;
    $S = \App\Services\Analytique\RapportAnalytique::SOLDES;
    $G = \App\Services\Analytique\RapportAnalytique::GROUPES;
    $soldeApres = [];
    foreach ($S as $k => [$lib, $apres]) { $soldeApres[$apres] = [$k, $lib]; }
    $nb = count($sections) + ($avecTotal ? 2 : 0) + 2;
    $cellule = function ($v, $classe = '') use ($nf) {
        return '<td class="' . $classe . (round($v) < 0 ? ' ra-neg' : '') . '">' . $nf($v) . '</td>';
    };
    $ca = $axe['valeurs']['ca'];
    // Une rubrique sans montant est masquée (sauf les principales) ; un bandeau sans rubrique visible aussi.
    $visible = [];
    foreach ($R as $cle => $_) {
        $visible[$cle] = in_array($cle, ['ca', 'achats', 'personnel'], true)
            || collect($axe['valeurs'][$cle])->contains(fn ($x) => abs($x) >= 0.5);
    }
    $groupeVisible = [];
    $courant = null;
    foreach ($R as $cle => $_) {
        if (isset($G[$cle])) { $courant = $cle; $groupeVisible[$cle] = false; }
        if ($courant && $visible[$cle]) { $groupeVisible[$courant] = true; }
    }
@endphp
<table class="ra-t">
    <thead>
        <tr>
            <th class="ra-g" style="min-width: 230px;">Rubrique</th>
            <th class="ra-g">Comptes</th>
            @foreach($sections as $s)
                <th class="ra-sec" style="border-top-color: {{ $couleurs[$s['id']] ?? '#94a3b8' }};">{{ $s['libelle'] }}<small>{{ $s['code'] }}</small></th>
            @endforeach
            @if($avecTotal)
                <th class="ra-nv">Non ventilé</th>
                <th class="ra-tot">Total</th>
            @endif
        </tr>
    </thead>
    <tbody>
    @foreach($R as $cle => [$libelle, , , $comptes])
        @if(isset($G[$cle]) && $groupeVisible[$cle])
            <tr class="ra-groupe"><td colspan="{{ $nb }}">{{ $G[$cle] }}</td></tr>
        @endif
        @php $v = $axe['valeurs'][$cle]; @endphp
        @if($visible[$cle])
        <tr class="ra-rub">
            <td class="ra-g">{{ $libelle }}</td>
            <td class="ra-cpt">{{ $comptes }}</td>
            @foreach($sections as $s){!! $cellule($v[$s['id']] ?? 0) !!}@endforeach
            @if($avecTotal){!! $cellule($v['nv'], 'ra-nv') !!}{!! $cellule($v['total'], 'ra-tot') !!}@endif
        </tr>
        @endif
        @if(isset($soldeApres[$cle]))
            @php [$sk, $slib] = $soldeApres[$cle]; $sv = $axe['soldes'][$sk]; @endphp
            <tr class="{{ $sk === 'rn' ? 'ra-fin' : 'ra-solde' }}">
                <td class="ra-g" colspan="2">{{ $slib }}</td>
                @foreach($sections as $s){!! $cellule($sv[$s['id']] ?? 0) !!}@endforeach
                @if($avecTotal){!! $cellule($sv['nv'], 'ra-nv') !!}{!! $cellule($sv['total'], 'ra-tot') !!}@endif
            </tr>
        @endif
    @endforeach
        @php $rn = $axe['soldes']['rn']; @endphp
        <tr>
            <td class="ra-g" colspan="2" style="font-weight:700;">Marge nette (résultat / chiffre d'affaires)</td>
            @foreach($sections as $s)
                @php $c = $ca[$s['id']] ?? 0; $r = $rn[$s['id']] ?? 0; @endphp
                <td>@if(abs($c) >= 1)<span class="ra-pill {{ $r < 0 ? 'ra-pill-n' : 'ra-pill-p' }}">{{ number_format($r / $c * 100, 1, ',', ' ') }} %</span>@else — @endif</td>
            @endforeach
            @if($avecTotal)
                <td class="ra-nv">—</td>
                <td class="ra-tot">@if(abs($ca['total']) >= 1)<span class="ra-pill {{ $rn['total'] < 0 ? 'ra-pill-n' : 'ra-pill-p' }}">{{ number_format($rn['total'] / $ca['total'] * 100, 1, ',', ' ') }} %</span>@else — @endif</td>
            @endif
        </tr>
    </tbody>
</table>
