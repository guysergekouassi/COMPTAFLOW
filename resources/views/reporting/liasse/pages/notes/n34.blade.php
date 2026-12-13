@php
    $N = $note['n']; $N1 = $note['n1'];
    $L = [
        ['ANALYSE DE L\'ACTIVITE', null, 'g'], ['SOLDES INTERMEDIAIRES DE GESTION', null, 't'],
        ['CHIFFRE D\'AFFAIRES', 'ca', 'p'], ['MARGE COMMERCIALE', 'mc', 'p'], ['VALEUR AJOUTEE', 'va', 'p'], ['EXCEDENT BRUT D\'EXPLOITATION (EBE)', 'ebe', 'p'], ['RESULTAT D\'EXPLOITATION', 're', 'p'],
        ['RESULTAT FINANCIER', 'rf', 'p'], ['RESULTAT DES ACTIVITES ORDINAIRES', 'rao', 'p'], ['RESULTAT HORS ACTIVITES ORDINAIRES', 'hao', 'p'], ['RESULTAT NET', 'rn', 'p'],
        ['DETERMINATION DE LA CAPACITE D\'AUTOFINANCEMENT', null, 't'],
        ['Excédent brut d\'exploitation (EBE)', 'ebe'], ['+ Valeurs comptables des cessions courantes d’immobilisation (compte 654)', 'vc654'], ['- Produits des cessions courantes d’immobilisation (compte 754)', 'pc754'],
        ['= CAPACITE D\'AUTOFINANCEMENT D\'EXPLOITATION', 'cafe', 'b'], ['+ Revenus financiers', 'revfin'], ['+ Gains de change financiers', 'gainch'], ['+ Transferts de charges financières', 'trfin'], ['+ Produits HAO', 'phao'], ['+ Transferts de charges HAO', 'trhao'],
        ['- Frais financiers', 'ffin'], ['- Pertes de change financières', 'perch'], ['- Charges HAO', 'chao'], ['- Participations', 'part'], ['- Impôts sur les résultats', 'impot'],
        ['= CAPACITE D\'AUTOFINANCEMENT GLOBALE (C.A.F.G.)', 'cafg', 'b'], ['- Distributions de dividendes opérées durant l\'exercice', 'dividendes'], ['= AUTOFINANCEMENT', 'autofin', 'b'],
        ['ANALYSE DE LA RENTABILITE', null, 'g'],
        ['Rentabilité économique = Résultat d’exploitation (a)/Capitaux propres + dettes financières', 'rent_eco', 'pt'], ['Rentabilité financière = Résultat net/Capitaux propres', 'rent_fin', 'pt'],
        ['ANALYSE DE LA STRUCTURE FINANCIERE', null, 'g'],
        ['+ Capitaux propres et ressources assimilées', 'cp', 'p'], ['+ Dettes financières* et autres ressources assimilées (b)', 'dfin', 'p'], ['= ressources stables', 'rs', 'bp'], ['- Actif immobilisé (b)', 'ai', 'p'],
        ['= FONDS DE ROULEMENT (1)', 'fr', 'bp'], ['+ Actif circulant d\'exploitation (b)', 'ace', 'p'], ['- Passif circulant d\'exploitation (b)', 'pce', 'p'], ['= BESOIN DE FINANCEMENT D\'EXPLOITATION (2)', 'bfe', 'bp'],
        ['+ Actif circulant HAO (b)', 'achao', 'p'], ['- Passif circulant HAO (b)', 'pchao', 'p'], ['= BESOIN DE FINANCEMENT HAO (3)', 'bfhao', 'bp'], ['BESOIN DE FINANCEMENT GLOBAL (4) = (2) + (3)', 'bfg', 'bp'],
        ['TRESORERIE NETTE (5) = (1) - (4)', 'tn', 'bp'], ['CONTRÔLE : TRESORERIE NETTE = (TRESORERIE - ACTIF) - (TRESORERIE - PASSIF)', 'tn_ctrl', 'bp'],
        ['ANALYSE DE LA VARIATION DE LA TRESORERIE', null, 'g'],
        ['+ Flux de trésorerie des activités opérationnelles', 'fop', 'p'], ['- Flux de trésorerie des activités d\'investissement', 'finv', 'p'], ['+ Flux de trésorerie des activités de financement', 'ffi', 'p'], ['= VARIATION de LA TRESORERIE NETTE de LA PERIODE', 'vtn', 'bp'],
        ['ANALYSE DE LA VARIATION DE L’ENDETTEMENT FINANCIER NET', null, 'g'],
        ['Endettement financier brut (Dettes financières* + Trésorerie – passif)', 'efb', 'p'], ['- Trésorerie - actif', 'tra', 'p'], ['= ENDETTEMENT FINANCIER NET', 'efn', 'bp'],
    ];
    $val = fn ($a, $k) => $a === null || ($a[$k] ?? null) === null ? '' : $n0($a[$k]);
    $wc = [62, 14, 14, 10]; $tw = array_sum($wc);
@endphp
<table class="lf-t" style="font-size:{{ $gfs * 0.78 }}pt">
    <colgroup>@foreach($wc as $w)<col style="width:{{ round($w / $tw * $gw, 2) }}mm">@endforeach</colgroup>
    <thead><tr><th>( EN MILLIERS DE FRANCS)</th><th>Année N</th><th>Année N-1</th><th>Variation<br>en %</th></tr></thead>
    @foreach($L as $l)
        @php $t = $l[2] ?? ''; @endphp
        @if(in_array($t, ['g', 't'], true))
            <tr class="{{ $t }}" style="height:{{ $rh * 0.95 }}mm"><td colspan="4" class="{{ $t === 'g' ? 'c' : '' }}">{{ $l[0] }}</td></tr>
        @else
            @php
                $a = $N[$l[1]] ?? null; $b = $N1[$l[1]] ?? null;
                if ($t === 'pt') { $va = $a === null ? '' : number_format($a, 2, ',', ' ') . '%'; $vb = $b === null ? '' : number_format($b, 2, ',', ' ') . '%'; $pv = ($a !== null && $b !== null) ? round($a - $b) . ' points' : ''; }
                else { $va = $val($N, $l[1]); $vb = $val($N1, $l[1]); $pv = in_array($t, ['p', 'bp', 'b'], true) && $a !== null && $b !== null ? (($x = \App\Services\Liasse\NotesLiasse::pct((float) $a, (float) $b)) === null ? '' : number_format($x, 2, ',', ' ') . '%') : ''; }
            @endphp
            <tr class="{{ str_contains($t, 'b') ? 'b' : '' }}" style="height:{{ $rh * 0.95 }}mm"><td>{{ $l[0] }}</td><td class="m">{{ $va }}</td><td class="m">{{ $vb }}</td><td class="m">{{ $pv }}</td></tr>
        @endif
    @endforeach
</table>
<div class="lf-pied">(a) Résultat d’exploitation après impôt théorique sur le bénéfice. Les variations des taux de rentabilité doivent être exprimées en nombre de points (par exemple de 2% à 5% = 3points)<br>(b) Les écarts de conversion doivent être éliminés afin de ramener les créances et les dettes concernées à leur valeur initiale.<br>Dettes financières* = emprunts et dettes financières diverses + dettes de location acquisition.</div>
