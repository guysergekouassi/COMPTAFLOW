{{--
    Tableaux du bilan, communs à l'écran et au PDF : ce qui est affiché est
    ce qui est téléchargé.

    Paramètres :
      $data        données de getBilanData (exercice N)
      $dataN1      données N-1 ou null
      $detail      true → détail des comptes sous chaque poste
      $libN, $libN1 libellés des colonnes
      $cote        true → actif et passif côte à côte (écran large) ; false → l'un sous l'autre (PDF)
      $nonVentile  (analytique) tableau facultatif ['actif' => x, 'passif' => y] affiché sur une ligne à part
      $libNonVentile libellé de cette ligne
--}}
@php
    $dataN1 = $dataN1 ?? null;
    $cmp    = !is_null($dataN1);
    $detail = !empty($detail);
    $cote   = $cote ?? true;
    $libN   = $libN ?? 'Net N';
    $libN1  = $libN1 ?? 'Net N-1';
    // Montants au centime (règle : aucun arrondi, les montants de fin sont ceux de départ).
    $nf = function ($v) {
        $v = round((float) $v, 2);
        return $v == 0 ? '—' : ($v < 0 ? '-' : '') . number_format(abs($v), 2, ',', ' ');
    };
    $neg = fn ($v) => round((float) $v, 2) < 0 ? ' bl-neg' : '';

    $massesActif = [
        'immobilise' => ['A', 'Actif immobilisé'],
        'circulant'  => ['B', 'Actif circulant'],
        'tresorerie' => ['C', 'Trésorerie – Actif'],
    ];
    $massesPassif = [
        'capitaux'    => ['A', 'Capitaux propres et ressources assimilées'],
        'dettes_fin'  => ['B', 'Dettes financières et ressources assimilées'],
        'passif_circ' => ['C', 'Passif circulant'],
        'tresorerie'  => ['D', 'Trésorerie – Passif'],
    ];
    $colsActif  = 4 + ($cmp ? 1 : 0);
    $colsPassif = 2 + ($cmp ? 1 : 0);
@endphp

@if($synthese ?? true)
@php
    $capitaux = $data['passif']['capitaux']['total'] ?? 0;
    $resultat = $data['passif']['capitaux']['subcategories']['resultat']['total'] ?? 0;
    // Contrôle d'équilibre au centime (et non plus à 1 FCFA près).
    $ecart    = round(($data['actif']['total_net'] ?? 0) - ($data['passif']['total'] ?? 0), 2);
@endphp
<table class="bl-synthese">
    <tr>
        <td><div class="bl-k">Total du bilan</div><div class="bl-v">{{ $nf($data['actif']['total_net']) }}</div></td>
        <td><div class="bl-k">Capitaux propres</div><div class="bl-v{{ $neg($capitaux) }}">{{ $nf($capitaux) }}</div></td>
        <td><div class="bl-k">Résultat de l'exercice</div><div class="bl-v {{ $resultat < 0 ? 'bl-ko' : 'bl-ok' }}">{{ $nf($resultat) }}</div></td>
        <td><div class="bl-k">Équilibre actif / passif</div>
            <div class="bl-v {{ $ecart == 0 ? 'bl-ok' : 'bl-ko' }}">{{ $ecart == 0 ? '✓ Équilibré' : 'Écart ' . $nf($ecart) }}</div></td>
    </tr>
</table>
@endif

<table class="bl-grille" style="width:100%; border-collapse:separate; border-spacing:0;">
<tr>
<td class="bl-cell-actif" style="vertical-align:top; padding:0; {{ $cote ? 'width:56%; padding-right:10px;' : 'width:100%;' }}">

<table class="bl-table">
    <thead>
        <tr class="bl-bande bl-bande-actif">
            <th class="bl-lib">ACTIF</th>
            <th class="bl-num">Brut</th>
            <th class="bl-num">Amort. &amp; dépréc.</th>
            <th class="bl-num">{{ $libN }}</th>
            @if($cmp)<th class="bl-num">{{ $libN1 }}</th>@endif
        </tr>
    </thead>
    <tbody>
    @foreach($massesActif as $key => [$lettre, $titre])
        @php $m = $data['actif'][$key]; $m1 = $dataN1['actif'][$key] ?? null; @endphp
        <tr class="bl-masse">
            <td class="bl-lib" colspan="{{ $colsActif }}"><span class="bl-lettre">{{ $lettre }}</span> {{ $titre }}</td>
        </tr>
        @foreach($m['subcategories'] as $sk => $s)
            @if(round($s['net'], 2) != 0 || round($s['brut'], 2) != 0 || ($cmp && round($m1['subcategories'][$sk]['net'] ?? 0, 2) != 0))
            <tr class="bl-poste">
                <td class="bl-lib">{{ $s['label'] }}</td>
                <td class="bl-num{{ $neg($s['brut']) }}">{{ $nf($s['brut']) }}</td>
                <td class="bl-num">{{ $nf($s['amort']) }}</td>
                <td class="bl-num bl-fort{{ $neg($s['net']) }}">{{ $nf($s['net']) }}</td>
                @if($cmp)<td class="bl-num bl-n1">{{ $nf($m1['subcategories'][$sk]['net'] ?? 0) }}</td>@endif
            </tr>
            @if($detail)
                @foreach($s['details'] as $d)
                <tr class="bl-compte">
                    <td class="bl-lib"><span class="bl-no">{{ $d['numero'] }}</span> {{ $d['intitule'] }}</td>
                    <td class="bl-num">{{ $d['solde'] > 0 ? $nf($d['solde']) : '' }}</td>
                    <td class="bl-num">{{ $d['solde'] < 0 ? $nf(-$d['solde']) : '' }}</td>
                    <td class="bl-num"></td>
                    @if($cmp)<td class="bl-num"></td>@endif
                </tr>
                @endforeach
            @endif
            @endif
        @endforeach
        <tr class="bl-sous-total">
            <td class="bl-lib">Total {{ mb_strtolower($titre) }}</td>
            <td class="bl-num">{{ $nf($m['total_brut']) }}</td>
            <td class="bl-num">{{ $nf($m['total_amort']) }}</td>
            <td class="bl-num{{ $neg($m['total_net']) }}">{{ $nf($m['total_net']) }}</td>
            @if($cmp)<td class="bl-num">{{ $nf($m1['total_net'] ?? 0) }}</td>@endif
        </tr>
    @endforeach
    @if(!empty($nonVentile))
        <tr class="bl-non-ventile">
            <td class="bl-lib" colspan="3">{{ $libNonVentile ?? 'Non ventilé sur la section' }}</td>
            <td class="bl-num">{{ $nf($nonVentile['actif'] ?? 0) }}</td>
            @if($cmp)<td class="bl-num"></td>@endif
        </tr>
    @endif
    </tbody>
    <tfoot>
        <tr class="bl-total">
            <td class="bl-lib">TOTAL GÉNÉRAL ACTIF</td>
            <td class="bl-num">{{ $nf($data['actif']['total_brut']) }}</td>
            <td class="bl-num">{{ $nf($data['actif']['total_amort']) }}</td>
            <td class="bl-num">{{ $nf($data['actif']['total_net']) }}</td>
            @if($cmp)<td class="bl-num">{{ $nf($dataN1['actif']['total_net'] ?? 0) }}</td>@endif
        </tr>
    </tfoot>
</table>

@if(!$cote)
</td></tr><tr><td style="padding:14px 0 0 0;">
@else
</td><td class="bl-cell-passif" style="vertical-align:top; padding:0; padding-left:10px; width:44%;">
@endif

<table class="bl-table">
    <thead>
        <tr class="bl-bande bl-bande-passif">
            <th class="bl-lib">PASSIF</th>
            <th class="bl-num">{{ $libN }}</th>
            @if($cmp)<th class="bl-num">{{ $libN1 }}</th>@endif
        </tr>
    </thead>
    <tbody>
    @foreach($massesPassif as $key => [$lettre, $titre])
        @php $m = $data['passif'][$key]; $m1 = $dataN1['passif'][$key] ?? null; @endphp
        <tr class="bl-masse">
            <td class="bl-lib" colspan="{{ $colsPassif }}"><span class="bl-lettre">{{ $lettre }}</span> {{ $titre }}</td>
        </tr>
        @foreach($m['subcategories'] as $sk => $s)
            @if(round($s['total'], 2) != 0 || ($cmp && round($m1['subcategories'][$sk]['total'] ?? 0, 2) != 0))
            <tr class="bl-poste">
                <td class="bl-lib">{{ $sk === 'resultat' ? 'Résultat net de l\'exercice' : $s['label'] }}</td>
                <td class="bl-num bl-fort{{ $neg($s['total']) }}">{{ $nf($s['total']) }}</td>
                @if($cmp)<td class="bl-num bl-n1">{{ $nf($m1['subcategories'][$sk]['total'] ?? 0) }}</td>@endif
            </tr>
            @if($detail)
                @foreach($s['details'] as $d)
                <tr class="bl-compte">
                    <td class="bl-lib"><span class="bl-no">{{ $d['numero'] }}</span> {{ $d['intitule'] }}</td>
                    <td class="bl-num">{{ $nf($d['solde']) }}</td>
                    @if($cmp)<td class="bl-num"></td>@endif
                </tr>
                @endforeach
            @endif
            @endif
        @endforeach
        <tr class="bl-sous-total">
            <td class="bl-lib">Total {{ mb_strtolower(explode(' et ', $titre)[0]) }}</td>
            <td class="bl-num{{ $neg($m['total']) }}">{{ $nf($m['total']) }}</td>
            @if($cmp)<td class="bl-num">{{ $nf($m1['total'] ?? 0) }}</td>@endif
        </tr>
    @endforeach
    @if(!empty($nonVentile))
        <tr class="bl-non-ventile">
            <td class="bl-lib">{{ $libNonVentile ?? 'Non ventilé sur la section' }}</td>
            <td class="bl-num">{{ $nf($nonVentile['passif'] ?? 0) }}</td>
            @if($cmp)<td class="bl-num"></td>@endif
        </tr>
    @endif
    </tbody>
    <tfoot>
        <tr class="bl-total">
            <td class="bl-lib">TOTAL GÉNÉRAL PASSIF</td>
            <td class="bl-num">{{ $nf($data['passif']['total']) }}</td>
            @if($cmp)<td class="bl-num">{{ $nf($dataN1['passif']['total'] ?? 0) }}</td>@endif
        </tr>
    </tfoot>
</table>

</td>
</tr>
</table>
