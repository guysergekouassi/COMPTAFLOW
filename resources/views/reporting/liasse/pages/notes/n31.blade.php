@php
    $c = $note['cols'];
    $f = fn ($i, $k) => isset($c[$i]) && $c[$i] !== null && ($c[$i][$k] ?? null) !== null && $c[$i][$k] !== '' ? (is_numeric($c[$i][$k]) ? $n0($c[$i][$k]) : $c[$i][$k]) : '';
    $lignes = [
        ['STRUCTURE DU CAPITAL A LA CLOTURE DE L\'EXERCICE (2)', null, 'h'],
        ['Capital social', 'capital'], ['Actions ordinaires', null], ['Actions à dividendes prioritaires (A.D.P) sans droit de vote', null], ['Actions nouvelles à émettre :', null], ['- par conversion d\'obligations', null], ['- par exercice de droits de souscription', null],
        ['OPERATIONS ET RESULTATS DE L\'EXERCICE (3)', null, 'h'],
        ['Chiffre d\'affaires hors taxes', 'ca'], ['Résultat des activités ordinaires (R.A.O) hors dotations et reprises (exploitation et financières)', 'rao'], ['Participation des travailleurs aux bénéfices', 'participation'], ['Impôt sur le résultat', 'impot'], ['Résultat net (4)', 'resultat'],
        ['RESULTAT ET DIVIDENDE DISTRIBUES', null, 'h'],
        ['Résultat distribué (5)', 'distribue'], ['Dividende attribué à chaque action', null],
        ['PERSONNEL ET POLITIQUE SALARIALE', null, 'h'],
        ['Effectif moyen des travailleurs au cours de l\'exercice (6)', 'effectif'], ['Effectif moyen de personnel extérieur', null], ['Masse salariale distribuée au cours de l\'exercice (7)', 'masse'], ['Avantages sociaux versés au cours de l\'exercice (8) [Sécurité sociale, œuvres sociales]', 'avantages'], ['Personnel extérieur facturé à l\'entité (9)', 'exterieur'],
    ];
    $wc = [52, 9.6, 9.6, 9.6, 9.6, 9.6]; $tw = array_sum($wc);
@endphp
<table class="lf-t" style="font-size:{{ $gfs * 0.86 }}pt">
    <colgroup>@foreach($wc as $w)<col style="width:{{ round($w / $tw * $gw, 2) }}mm">@endforeach</colgroup>
    <thead><tr><th rowspan="2">NATURE DES INDICATIONS</th><th colspan="5">EXERCICES CONCERNES (1)</th></tr><tr><th>N</th><th>N-1</th><th>N-2</th><th>N-3</th><th>N-4</th></tr></thead>
    @foreach($lignes as $l)
        @if(($l[2] ?? '') === 'h')
            <tr class="t" style="height:{{ $rh }}mm"><td colspan="6">{{ $l[0] }}</td></tr>
        @else
            <tr style="height:{{ $rh }}mm"><td class="r">{{ $l[0] }}</td>@for($i = 0; $i < 5; $i++)<td class="m {{ $i >= 2 ? 's' : '' }}">{{ $l[1] ? $f($i, $l[1]) : '' }}</td>@endfor</tr>
        @endif
    @endforeach
</table>
<table style="width:100%; margin-top:1mm" class="lf-pied"><tr><td style="vertical-align:top">(1) Y compris l'exercice dont les états financiers sont soumis à l'approbation de l'Assemblée<br>(2) Indication, en cas de libération partielle du capital, du montant du capital non appelé<br>(3) Les éléments de cette rubrique sont ceux figurant au compte de résultat<br>(4) Le résultat, lorsqu'il est négatif, doit être mis entre parenthèses<br>(5) L'exercice N correspond au dividende proposé du dernier exercice</td>
<td style="vertical-align:top">(6) Personnel propre<br>(7) Total des comptes 661, 662, 663<br>(8) Total des comptes 664, 668<br>(9) Compte 667</td></tr></table>
