{{--
    Tableau par rubriques (compte d'exploitation mensuel, compte de résultat).
    $colonnes  [['lib' => …, 'cls' => …], …] dans l'ordre des valeurs
    $valeurs   rubrique => [v0, v1, …]
    $soldes    va|ebe|rex|rn => [v0, v1, …]
    $details   (facultatif) rubrique => [numero => montant] : comptes sous la rubrique (1re colonne)
    $intitules (facultatif) numero => intitulé
--}}
@php
    $R = \App\Services\Analytique\RapportAnalytique::RUBRIQUES;
    $S = \App\Services\Analytique\RapportAnalytique::SOLDES;
    $G = \App\Services\Analytique\RapportAnalytique::GROUPES;
    $details = $details ?? [];
    $intitules = $intitules ?? [];
    $soldeApres = [];
    foreach ($S as $k => [$lib, $apres]) { $soldeApres[$apres] = [$k, $lib]; }
    $nb = count($colonnes) + 2;
    $cel = fn ($v, $cls = '') => '<td class="' . $cls . (round($v) < 0 ? ' ra-neg' : '') . '">' . $nf($v) . '</td>';
    $visible = [];
    foreach ($R as $cle => $_) {
        $visible[$cle] = in_array($cle, ['ca', 'achats', 'personnel'], true)
            || collect($valeurs[$cle])->contains(fn ($x) => abs($x) >= 0.5);
    }
    $groupeVisible = []; $courant = null;
    foreach ($R as $cle => $_) {
        if (isset($G[$cle])) { $courant = $cle; $groupeVisible[$cle] = false; }
        if ($courant && $visible[$cle]) { $groupeVisible[$courant] = true; }
    }
@endphp
<table class="ra-t">
    <thead>
        <tr>
            <th class="ra-g" style="min-width: 220px;">Rubrique</th>
            <th class="ra-g">Comptes</th>
            @foreach($colonnes as $c)<th class="{{ $c['cls'] ?? '' }}">{{ $c['lib'] }}</th>@endforeach
        </tr>
    </thead>
    <tbody>
    @foreach($R as $cle => [$libelle, , , $comptes])
        @if(isset($G[$cle]) && $groupeVisible[$cle])
            <tr class="ra-groupe"><td colspan="{{ $nb }}">{{ $G[$cle] }}</td></tr>
        @endif
        @if($visible[$cle])
            <tr class="ra-rub">
                <td class="ra-g">{{ $libelle }}</td>
                <td class="ra-cpt">{{ $comptes }}</td>
                @foreach($colonnes as $i => $c){!! $cel($valeurs[$cle][$i] ?? 0, $c['cls'] ?? '') !!}@endforeach
            </tr>
            @foreach($details[$cle] ?? [] as $numero => $montant)
                <tr class="ra-detail">
                    <td class="ra-g">{{ $numero }} · {{ \Illuminate\Support\Str::limit($intitules[$numero] ?? '', 38) }}</td>
                    <td></td>
                    @foreach($colonnes as $i => $c)
                        @if($i === 0){!! $cel($montant) !!}@else<td></td>@endif
                    @endforeach
                </tr>
            @endforeach
        @endif
        @if(isset($soldeApres[$cle]))
            @php [$sk, $slib] = $soldeApres[$cle]; @endphp
            <tr class="{{ $sk === 'rn' ? 'ra-fin' : 'ra-solde' }}">
                <td class="ra-g" colspan="2">{{ $slib }}</td>
                @foreach($colonnes as $i => $c){!! $cel($soldes[$sk][$i] ?? 0, $c['cls'] ?? '') !!}@endforeach
            </tr>
        @endif
    @endforeach
    </tbody>
</table>
