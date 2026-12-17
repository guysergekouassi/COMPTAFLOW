{{--
    Contenu commun des tableaux de bord (personnel et administrateur).
    Données : TableauDeBordService::calculer(). $mode = 'perso' | 'admin'.
--}}
@php
    $fmt = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $court = function ($v) {
        $a = abs((float) $v);
        $s = $v < 0 ? '−' : '';
        if ($a >= 1e9) return $s . number_format($a / 1e9, 2, ',', ' ') . ' Md';
        if ($a >= 1e6) return $s . number_format($a / 1e6, 1, ',', ' ') . ' M';
        if ($a >= 1e3) return $s . number_format($a / 1e3, 0, ',', ' ') . ' k';
        return $s . number_format($a, 0, ',', ' ');
    };
    $var = function ($n, $n1) {
        if ($n1 === null || (float) $n1 == 0.0) return null;
        return round(($n - $n1) / abs($n1) * 100, 1);
    };
    $k = $kpi;
    $k1 = $kpiN1;
    $libN = $exercice ? \Carbon\Carbon::parse($exercice->date_fin)->format('Y') : 'N';
    $libN1 = $precedent ? \Carbon\Carbon::parse($precedent->date_fin)->format('Y') : 'N-1';
    $sections = $analytique['sections'] ?? [];
    $meilleure = $sections[0] ?? null;
    $pire = count($sections) > 1 ? $sections[count($sections) - 1] : null;
    $maxAbsSection = collect($sections)->map(fn ($s) => abs($s['marge']))->max() ?: 1;
    $moisActifs = collect($mensuel)->filter(fn ($m) => $m['produits'] != 0 || $m['charges'] != 0);
    $meilleurMois = $moisActifs->sortByDesc('ca')->first();
    $chipVar = function ($v, $inverse = false) {
        if ($v === null) return '<span class="tb-chip tb-chip-neutre">— vs N-1</span>';
        $bon = $inverse ? $v <= 0 : $v >= 0;
        $fl = $v >= 0 ? '▲' : '▼';
        return '<span class="tb-chip ' . ($bon ? 'tb-chip-bon' : 'tb-chip-mauvais') . '">' . $fl . ' ' . number_format(abs($v), 1, ',', ' ') . ' % vs N-1</span>';
    };
@endphp

@include('tableau_de_bord.styles')

<div class="tb">

    {{-- Bandeau de l'exercice --}}
    <div class="tb-bandeau">
        <div>
            <div class="tb-sur">{{ $mode === 'admin' ? 'Pilotage de l\'entreprise' : 'Mon tableau de bord' }}</div>
            <div class="tb-titre">{{ $exercice->intitule ?? 'Aucun exercice' }}</div>
            @if($exercice)
                <div class="tb-sous">
                    Du {{ \Carbon\Carbon::parse($exercice->date_debut)->format('d/m/Y') }}
                    au {{ \Carbon\Carbon::parse($exercice->date_fin)->format('d/m/Y') }}
                    @if($activite['derniere']) · Situation au {{ \Carbon\Carbon::parse($activite['derniere'])->format('d/m/Y') }} @endif
                </div>
            @endif
        </div>
        <div class="tb-bandeau-droite">
            <div class="tb-resultat-geant {{ $k['resultat'] >= 0 ? 'r-pos' : 'r-neg' }}">
                <span>Résultat de l'exercice</span>
                <strong>{{ $fmt($k['resultat']) }}</strong>
                <em>{{ $k['resultat'] >= 0 ? 'Bénéfice' : 'Perte' }}@if($k['marge_nette'] !== null) · marge nette {{ number_format($k['marge_nette'], 1, ',', ' ') }} %@endif</em>
            </div>
        </div>
    </div>

    {{-- KPI principaux --}}
    <div class="tb-grille4">
        @foreach([
            ['ca', "Chiffre d'affaires", 'fa-chart-line', 'bleu', false, 'Comptes 70'],
            ['charges', 'Charges', 'fa-receipt', 'orange', true, 'Classes 6 et 8 (charges)'],
            ['ebe', "Excédent brut d'exploitation", 'fa-gauge-high', 'violet', false, 'Valeur ajoutée − personnel'],
            ['tresorerie', 'Trésorerie nette', 'fa-building-columns', 'vert', false, 'Banques, caisses (classe 5)'],
        ] as [$cle, $lib, $ico, $teinte, $inv, $aide])
            <div class="tb-kpi tb-{{ $teinte }}">
                <div class="tb-kpi-haut">
                    <span class="tb-kpi-ico"><i class="fas {{ $ico }}"></i></span>
                    <span class="tb-kpi-lib">{{ $lib }}</span>
                </div>
                <div class="tb-kpi-val {{ $k[$cle] < 0 ? 'neg' : '' }}">{{ $fmt($k[$cle]) }}</div>
                <div class="tb-kpi-bas">
                    {!! $chipVar($var($k[$cle], $k1[$cle] ?? null), $inv) !!}
                    <span class="tb-aide">{{ $aide }}</span>
                </div>
                <div class="tb-spark" id="tb-spark-{{ $cle }}"></div>
            </div>
        @endforeach
    </div>

    {{-- Indicateurs secondaires --}}
    <div class="tb-grille6">
        @foreach([
            ['Produits totaux', $k['produits'], null],
            ['Valeur ajoutée', $k['valeur_ajoutee'], null],
            ['Marge commerciale', $k['marge_commerciale'], 'Ventes − achats de marchandises'],
            ['Charges de personnel', $k['personnel'], $k['poids_personnel'] !== null ? number_format($k['poids_personnel'], 1, ',', ' ') . ' % du CA' : null],
            ['Créances clients', $k['creances'], 'À encaisser'],
            ['Dettes fournisseurs', $k['dettes_fournisseurs'], 'Fiscales et sociales : ' . $court($k['dettes_fiscales'])],
        ] as [$lib, $val, $note])
            <div class="tb-mini">
                <span>{{ $lib }}</span>
                <strong class="{{ $val < 0 ? 'neg' : '' }}">{{ $fmt($val) }}</strong>
                @if($note)<em>{{ $note }}</em>@endif
            </div>
        @endforeach
    </div>

    {{-- Évolution mensuelle + répartition des charges --}}
    <div class="tb-ligne">
        <div class="tb-carte tb-large">
            <div class="tb-carte-tete">
                <div>
                    <h3>Activité mois par mois</h3>
                    <p>Chiffre d'affaires, charges et résultat de chaque mois de l'exercice.</p>
                </div>
                @if($meilleurMois && $meilleurMois['ca'] > 0)
                    <span class="tb-pastille">Meilleur mois : {{ $meilleurMois['libelle'] }} ({{ $court($meilleurMois['ca']) }})</span>
                @endif
            </div>
            <div id="tb-graph-mensuel" class="tb-graph"></div>
        </div>
        <div class="tb-carte tb-etroite">
            <div class="tb-carte-tete">
                <div>
                    <h3>Où part l'argent</h3>
                    <p>Répartition des charges par nature.</p>
                </div>
            </div>
            @forelse(array_slice($postesCharges, 0, 6) as $p)
                <div class="tb-barre-ligne">
                    <div class="tb-barre-lib"><span>{{ $p['libelle'] }}</span><strong>{{ $court($p['montant']) }}</strong></div>
                    <div class="tb-barre"><div style="width: {{ max(2, $p['part']) }}%"></div></div>
                    <small>{{ number_format($p['part'], 1, ',', ' ') }} % des charges</small>
                </div>
            @empty
                <p class="tb-vide">Aucune charge comptabilisée sur l'exercice.</p>
            @endforelse
        </div>
    </div>

    {{-- Analytique + activité --}}
    <div class="tb-ligne">
        <div class="tb-carte tb-large">
            <div class="tb-carte-tete">
                <div>
                    <h3>Rentabilité par section analytique</h3>
                    <p>
                        @if($analytique['axe']) Axe « {{ $analytique['axe'] }} » : produits ventilés − charges ventilées.
                        @else Aucune ventilation analytique sur l'exercice. @endif
                    </p>
                </div>
                @if(Route::has('analytique.rapport'))
                    <a class="tb-lien" href="{{ route('analytique.rapport') }}">Rapport analytique <i class="fas fa-arrow-right"></i></a>
                @endif
            </div>
            @if($sections)
                <div class="tb-podium">
                    @if($meilleure)
                        <div class="tb-podium-carte pos">
                            <span><i class="fas fa-trophy"></i> Section la plus rentable</span>
                            <strong>{{ $meilleure['libelle'] }}</strong>
                            <em>{{ $fmt($meilleure['marge']) }}</em>
                        </div>
                    @endif
                    @if($pire)
                        <div class="tb-podium-carte {{ $pire['marge'] < 0 ? 'neg' : 'faible' }}">
                            <span><i class="fas fa-arrow-trend-down"></i> {{ $pire['marge'] < 0 ? 'Section qui coûte le plus' : 'Section qui rapporte le moins' }}</span>
                            <strong>{{ $pire['libelle'] }}</strong>
                            <em>{{ $fmt($pire['marge']) }}</em>
                        </div>
                    @endif
                </div>
                <table class="tb-table">
                    <thead><tr><th>Section</th><th class="d">Produits</th><th class="d">Charges</th><th class="d">Contribution</th><th style="width:28%"></th></tr></thead>
                    <tbody>
                    @foreach(array_slice($sections, 0, 8) as $s)
                        <tr>
                            <td><span class="tb-code">{{ $s['code'] }}</span> {{ $s['libelle'] }}</td>
                            <td class="d">{{ $fmt($s['produits']) }}</td>
                            <td class="d">{{ $fmt($s['charges']) }}</td>
                            <td class="d fw {{ $s['marge'] < 0 ? 'neg' : 'pos' }}">{{ $fmt($s['marge']) }}</td>
                            <td>
                                <div class="tb-diverge">
                                    <div class="g">@if($s['marge'] < 0)<i style="width: {{ abs($s['marge']) / $maxAbsSection * 100 }}%"></i>@endif</div>
                                    <div class="d">@if($s['marge'] >= 0)<i style="width: {{ $s['marge'] / $maxAbsSection * 100 }}%"></i>@endif</div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @else
                <p class="tb-vide">Ventilez vos charges et produits sur des sections pour voir quelle activité rapporte le plus.</p>
            @endif
        </div>

        <div class="tb-carte tb-etroite">
            <div class="tb-carte-tete">
                <div>
                    <h3>{{ $mode === 'admin' ? 'Activité de saisie' : 'Mon activité' }}</h3>
                    <p>{{ $mode === 'admin' ? 'Toute l\'équipe, sur l\'exercice.' : 'Mes saisies sur l\'exercice.' }}</p>
                </div>
            </div>
            <div class="tb-stats">
                <div><strong>{{ $fmt($activite['pieces']) }}</strong><span>pièces</span></div>
                <div><strong>{{ $fmt($activite['lignes']) }}</strong><span>lignes</span></div>
                <div class="{{ $activite['attente'] ? 'alerte' : '' }}"><strong>{{ $fmt($activite['attente']) }}</strong><span>en attente</span></div>
                <div class="{{ $activite['sans_piece'] ? 'alerte' : '' }}"><strong>{{ $fmt($activite['sans_piece']) }}</strong><span>sans justificatif</span></div>
            </div>
            @if($mode === 'admin' && $activite['par_utilisateur'])
                <div class="tb-equipe">
                    @php $maxP = collect($activite['par_utilisateur'])->max('pieces') ?: 1; @endphp
                    @foreach($activite['par_utilisateur'] as $u)
                        <div class="tb-equipe-ligne">
                            <span class="tb-avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                            <div>
                                <div class="tb-barre-lib"><span>{{ $u->name }}</span><strong>{{ $u->pieces }} pièces</strong></div>
                                <div class="tb-barre fine"><div style="width: {{ $u->pieces / $maxP * 100 }}%"></div></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="tb-alertes">
                @forelse($alertes as $a)
                    <div class="tb-alerte {{ $a['niveau'] }}"><i class="fas fa-circle-exclamation"></i> {{ $a['texte'] }}</div>
                @empty
                    <div class="tb-alerte ok"><i class="fas fa-circle-check"></i> Aucun point d'attention.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Comparatif N-1 / N --}}
    <div class="tb-carte">
        <div class="tb-carte-tete">
            <div>
                <h3>Comparatif {{ $libN1 }} / {{ $libN }}</h3>
                <p>{{ $precedent ? 'Exercice ' . $precedent->intitule . ' face à l\'exercice en cours.' : 'Aucun exercice précédent dans l\'application : la colonne N-1 reste vide.' }}</p>
            </div>
        </div>
        <table class="tb-table tb-comparatif">
            <thead><tr><th>Indicateur</th><th class="d">{{ $libN1 }}</th><th class="d">{{ $libN }}</th><th class="d">Écart</th><th class="d">Variation</th></tr></thead>
            <tbody>
            @foreach($comparatif as $c)
                <tr class="{{ $c['cle'] === 'resultat' ? 'fort' : '' }}">
                    <td>{{ $c['libelle'] }}</td>
                    <td class="d muted">{{ $c['n1'] === null ? '—' : $fmt($c['n1']) }}</td>
                    <td class="d fw">{{ $fmt($c['n']) }}</td>
                    <td class="d">{{ $c['ecart'] === null ? '—' : ($c['ecart'] > 0 ? '+' : '') . $fmt($c['ecart']) }}</td>
                    <td class="d">
                        @if($c['variation'] === null) <span class="muted">—</span>
                        @else {!! str_replace(' vs N-1', '', $chipVar($c['variation'], $c['inverse'])) !!} @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof ApexCharts === 'undefined') return;
    var mois = @json($mensuel);
    var noms = mois.map(function (m) { return m.libelle; });
    var fr = function (v) { return Math.round(v).toLocaleString('fr-FR'); };
    var court = function (v) {
        var a = Math.abs(v), s = v < 0 ? '-' : '';
        if (a >= 1e9) return s + (a / 1e9).toFixed(1) + ' Md';
        if (a >= 1e6) return s + (a / 1e6).toFixed(1) + ' M';
        if (a >= 1e3) return s + Math.round(a / 1e3) + ' k';
        return s + Math.round(a);
    };

    var el = document.getElementById('tb-graph-mensuel');
    if (el) {
        new ApexCharts(el, {
            chart: { type: 'line', height: 300, toolbar: { show: false }, fontFamily: 'inherit', stacked: false },
            series: [
                { name: "Chiffre d'affaires", type: 'column', data: mois.map(function (m) { return Math.round(m.ca); }) },
                { name: 'Charges', type: 'column', data: mois.map(function (m) { return Math.round(m.charges); }) },
                { name: 'Résultat', type: 'line', data: mois.map(function (m) { return Math.round(m.resultat); }) }
            ],
            colors: ['#1e40af', '#f59e0b', '#059669'],
            stroke: { width: [0, 0, 3], curve: 'smooth' },
            markers: { size: [0, 0, 4] },
            plotOptions: { bar: { columnWidth: '58%', borderRadius: 4 } },
            dataLabels: { enabled: false },
            xaxis: { categories: noms, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { labels: { formatter: court } },
            grid: { borderColor: '#eef2f7', strokeDashArray: 4 },
            legend: { position: 'top', horizontalAlign: 'left', markers: { radius: 12 } },
            tooltip: { shared: true, intersect: false, y: { formatter: function (v) { return fr(v) + ' FCFA'; } } }
        }).render();
    }

    var cumul = function (cle) {
        var t = 0; return mois.map(function (m) { t += m[cle]; return Math.round(t); });
    };
    var sparks = {
        ca: { data: mois.map(function (m) { return Math.round(m.ca); }), c: '#1e40af' },
        charges: { data: mois.map(function (m) { return Math.round(m.charges); }), c: '#d97706' },
        ebe: { data: mois.map(function (m) { return Math.round(m.resultat); }), c: '#7c3aed' },
        tresorerie: { data: cumul('resultat'), c: '#059669' }
    };
    Object.keys(sparks).forEach(function (k) {
        var s = document.getElementById('tb-spark-' + k);
        if (!s) return;
        new ApexCharts(s, {
            chart: { type: 'area', height: 46, sparkline: { enabled: true } },
            series: [{ name: k, data: sparks[k].data }],
            colors: [sparks[k].c],
            stroke: { width: 2, curve: 'smooth' },
            fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: 0 } },
            tooltip: { enabled: false }
        }).render();
    });
});
</script>
