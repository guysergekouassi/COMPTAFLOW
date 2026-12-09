{{-- Tableau des flux de trésorerie analytique (méthode indirecte sur les mouvements ventilés). --}}
@php
    $f = $r['flux'];
    $ligne = fn ($lib, $v, $cls = 'ra-rub', $ref = '') => '<tr class="' . $cls . '"><td class="ra-g">' . e($lib) . '</td><td class="ra-cpt">' . e($ref) . '</td><td class="' . (round($v) < 0 ? 'ra-neg' : '') . '">' . $nf($v) . '</td></tr>';
@endphp
<table class="ra-t">
    <thead><tr><th class="ra-g" style="min-width: 320px;">Flux</th><th class="ra-g">Comptes</th><th>{{ $section ? $section->libelle : 'Toutes les sections' }}</th></tr></thead>
    <tbody>
        <tr class="ra-groupe"><td colspan="3">Flux de trésorerie des activités opérationnelles</td></tr>
        {!! $ligne('Résultat net ventilé', $f['resultat'], 'ra-rub', '6-8') !!}
        {!! $ligne('+ Dotations aux amortissements et provisions', $f['dotations'], 'ra-rub', '68-69 / 85') !!}
        {!! $ligne('− Reprises', -$f['reprises'], 'ra-rub', '79 / 86') !!}
        {!! $ligne("Capacité d'autofinancement (CAF)", $f['caf'], 'ra-solde') !!}
        {!! $ligne('Variation du besoin en fonds de roulement', $f['bfr'], 'ra-rub', '3-4') !!}
        {!! $ligne('Flux des activités opérationnelles', $f['operationnel'], 'ra-solde') !!}
        <tr class="ra-groupe"><td colspan="3">Flux de trésorerie des activités d'investissement</td></tr>
        {!! $ligne('Acquisitions nettes des cessions d\'immobilisations', $f['invest'], 'ra-rub', '2 hors 28-29') !!}
        <tr class="ra-groupe"><td colspan="3">Flux de trésorerie des activités de financement</td></tr>
        {!! $ligne('Capital, emprunts et ressources assimilées', $f['financement'], 'ra-rub', '10-19 hors 13') !!}
        {!! $ligne('Variation de trésorerie de ' . ($section ? 'la section' : "l'axe"), $f['variation'], 'ra-fin') !!}
        <tr><td class="ra-g ra-nv">Part non ventilée sur l'axe</td><td></td><td class="ra-nv">{{ $nf($r['non_ventile']) }}</td></tr>
        <tr><td class="ra-g ra-nv">Variation de trésorerie de la comptabilité générale (même méthode)</td><td></td><td class="ra-nv">{{ $nf($r['general']) }}</td></tr>
    </tbody>
</table>
