@php
    $a301 = $d['annexes']['301'] !== null;
    $a302 = $d['annexes']['302'] !== null;
    $smt = $d['regime'] === 'smt';
    $lignes = [
        ['COMP-CHARGES', 'État complémentaire n°1 : détail des charges', true],
    ];
    if (!$smt) {
        $lignes[] = ['COMP-TVA', 'État complémentaire n°2 : état de la TVA', false];
        $lignes[] = ['COMP-TVA (2)', 'État complémentaire n°3 : TVA non déductible (INS)', false];
    }
    foreach ([1 => 'Tableau des provisions inscrites au bilan', 2 => 'Tableau des frais généraux', 3 => 'Tableau des immobilisations acquises ou cédées', 4 => 'Tableau des amortissements et inventaire des immobilisations', 5 => 'Tableau de détermination du résultat fiscal', 6 => 'Tableau des rémunérations', 7 => 'Tableau des honoraires, commissions et courtages'] as $i => $lib) {
        $lignes[] = ['SUPPL' . $i, 'État supplémentaire n°' . $i . ' : ' . $lib, false];
    }
    $lignes[] = ['BIC', 'Détermination des bénéfices industriels et commerciaux', false];
    $lignes[] = ['BNC', 'Détermination des bénéfices non commerciaux', false];
    $lignes[] = ['BA', 'Détermination des bénéfices agricoles', false];
    $lignes[] = ['301', 'Déclaration des rémunérations versées aux salariés de l\'entreprise', $a301];
    $lignes[] = ['302', 'Déclaration des rémunérations versées à des contribuables n\'ayant pas la qualité de salariés de l\'entreprise', $a302];
    $lignes[] = ['', 'Autres (à préciser) (2)', false];
@endphp
<div class="lf-titre">NOTES DGI : FICHE RÉCAPITULATIVE DES ÉTATS SUPPLÉMENTAIRES DGI ET INS</div>
<table class="lf-t">
    <thead><tr><th style="width:80px">ÉTATS</th><th>INTITULÉS</th><th style="width:44px">A</th><th style="width:44px">N/A</th></tr></thead>
    @foreach($lignes as [$code, $lib, $joint])
        <tr>
            <td class="ref">{{ $code }}</td>
            <td>{{ $lib }}</td>
            <td style="text-align:center"><span class="lf-coche">{{ $joint ? 'X' : '' }}</span></td>
            <td style="text-align:center"><span class="lf-coche">{{ $joint ? '' : 'X' }}</span></td>
        </tr>
    @endforeach
</table>
<p class="lf-pied">A : joint à la liasse — N/A : non joint. (2) Le contribuable peut insérer autant de déclarations fiscales supplémentaires qu'il le souhaite.</p>
