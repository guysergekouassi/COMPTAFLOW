<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">

@include('components.head')
@include('analytique.rapport.partials.styles')

<style>
    .text-gradient { background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .ra-page .ra-barre-outils { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 14px 0 16px; }
    .ra-page .ra-onglets { display: inline-flex; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 4px; gap: 4px; flex-wrap: wrap; }
    .ra-page .ra-onglets a { padding: 7px 14px; border-radius: 9px; font-weight: 700; color: #475569; font-size: 12px; text-decoration: none; white-space: nowrap; }
    .ra-page .ra-onglets a.on { background: #1d4ed8; color: #fff; }
    .ra-page .ra-vues a { display: inline-flex; align-items: center; gap: 6px; }
    .ra-page .ra-vues a b { display: inline-flex; width: 18px; height: 18px; border-radius: 5px; align-items: center; justify-content: center; background: #e2e8f0; color: #1e293b; font-size: 10px; }
    .ra-page .ra-vues a.on { background: #0f172a; }
    .ra-page .ra-vues a.on b { background: #fff; color: #0f172a; }
    .ra-page .ra-seg { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; }
    .ra-page .ra-seg button { border: 0; background: transparent; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; white-space: nowrap; }
    .ra-page .ra-seg button.on { background: #fff; color: #1d4ed8; box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
    .ra-page .ra-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px; }
    .ra-page .ra-kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 18px; }
    .ra-page .ra-kpi small { font-size: 10px; letter-spacing: .08em; text-transform: uppercase; color: #94a3b8; font-weight: 700; }
    .ra-page .ra-kpi div { font-size: 22px; font-weight: 800; margin-top: 4px; }
    .ra-page .ra-kpi em { font-style: normal; font-size: 11px; color: #64748b; }
    .ra-page .ra-carte-page { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
    .ra-page .ra-carte-page > .ra-tete { display: flex; justify-content: space-between; align-items: center; padding: 14px 20px; border-bottom: 1px solid #e2e8f0; gap: 12px; flex-wrap: wrap; }
    .ra-page .ra-carte-page > .ra-tete h3 { margin: 0; font-size: 16px; }
    .ra-page .ra-carte-page > .ra-tete p { margin: 2px 0 0; font-size: 10px; letter-spacing: .08em; text-transform: uppercase; color: #94a3b8; font-weight: 700; }
    .ra-page .ra-defile { overflow-x: auto; }
    .ra-page .ra-dates { display: inline-flex; gap: 6px; align-items: center; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 4px 8px; }
    .ra-page .ra-dates input { border: 0; background: #f1f5f9; border-radius: 8px; padding: 5px 8px; font-size: 12px; }
    .ra-page .ra-vide { padding: 40px; text-align: center; color: #64748b; }
    @media (max-width: 991px) { .ra-page .ra-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Rapport <span class="text-gradient">Analytique</span>'])

            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y">
                <div class="ra-page"><div>
                    @php
                        $params = fn ($plus) => array_merge(request()->only(['vue', 'axe_id', 'date_debut', 'date_fin']), $plus);
                        $libVues = ['a' => 'Grand tableau', 'b' => 'Tous les axes', 'c' => 'Tableau de bord'];
                    @endphp

                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-label-primary px-3 py-2 rounded-pill"><i class="bx bx-calendar me-1"></i> {{ $exercice->intitule ?? 'Aucun exercice' }}</span>
                        <span class="text-muted small">Compte d'exploitation par axe puis par section · montants en FCFA</span>
                    </div>

                    <div class="ra-barre-outils">
                        <div class="ra-onglets ra-vues" role="tablist" aria-label="Affichage">
                            @foreach($libVues as $k => $lib)
                                <a href="{{ route('analytique.rapport', $params(['vue' => $k])) }}" class="{{ $vue === $k ? 'on' : '' }}" data-vue="{{ $k }}"><b>{{ strtoupper($k) }}</b>{{ $lib }}</a>
                            @endforeach
                        </div>

                        <form method="GET" action="{{ route('analytique.rapport') }}" class="ra-dates">
                            <input type="hidden" name="vue" value="{{ $vue }}">
                            @if($axe)<input type="hidden" name="axe_id" value="{{ $axe['id'] }}">@endif
                            <span class="small text-muted fw-bold">Du</span>
                            <input type="date" name="date_debut" value="{{ $filtres['date_debut'] ?? '' }}">
                            <span class="small text-muted fw-bold">au</span>
                            <input type="date" name="date_fin" value="{{ $filtres['date_fin'] ?? '' }}">
                            <button class="btn btn-sm btn-primary fw-bold" type="submit">Calculer</button>
                        </form>

                        <span style="flex: 1"></span>

                        <div class="ra-seg" role="group" aria-label="Impression">
                            <button type="button" data-mode="couleur" class="on"><i class="bx bxs-palette me-1"></i>Couleur</button>
                            <button type="button" data-mode="nb"><i class="bx bx-adjust me-1"></i>Noir &amp; blanc</button>
                        </div>
                        <a id="raPdf" class="btn btn-sm btn-danger fw-bold" href="{{ route('analytique.rapport.pdf', $params(['vue' => $vue, 'axe_id' => $axe['id'] ?? null])) }}">
                            <i class="bx bxs-file-pdf me-1"></i> PDF
                        </a>
                    </div>

                    @if(empty($axes))
                        <div class="ra-carte-page"><div class="ra-vide">
                            <i class="bx bx-sitemap fs-1 d-block mb-2"></i>
                            Aucun axe analytique n'est encore paramétré. Créez vos axes et sections dans « Axes analytiques », ou importez-les.
                        </div></div>
                    @else
                        @if($vue !== 'b' && count($axes) > 1)
                            <div class="ra-onglets mb-3" role="tablist" aria-label="Axe">
                                @foreach($axes as $a)
                                    <a href="{{ route('analytique.rapport', $params(['axe_id' => $a['id']])) }}" class="{{ $axe && $axe['id'] === $a['id'] ? 'on' : '' }}">{{ $a['libelle'] }} ({{ $a['code'] }})</a>
                                @endforeach
                            </div>
                        @endif

                        @php
                            $ref = $vue === 'b' ? null : $axe;
                            $caK = $ref ? $ref['valeurs']['ca']['total'] : ($axes[0]['valeurs']['ca']['total'] ?? 0);
                            $rnK = $ref ? $ref['soldes']['rn']['total'] : ($axes[0]['soldes']['rn']['total'] ?? 0);
                            $chK = $ref ? $ref['charges']['total'] : ($axes[0]['charges']['total'] ?? 0);
                            $nvK = $ref ? $ref['soldes']['rn']['nv'] : null;
                        @endphp
                        <div class="ra-kpis">
                            <div class="ra-kpi"><small>Chiffre d'affaires</small><div>{{ $nf($caK) }}</div><em>Comptabilité générale</em></div>
                            <div class="ra-kpi"><small>Charges</small><div>{{ $nf($chK) }}</div><em>Classes 6 et 8</em></div>
                            <div class="ra-kpi"><small>Résultat net</small><div style="color: {{ $rnK < 0 ? '#dc2626' : '#15803d' }};">{{ $nf($rnK) }}</div><em>Égal au compte de résultat</em></div>
                            <div class="ra-kpi">
                                @if($nvK !== null)
                                    <small>Non ventilé sur l'axe</small><div style="color:#94a3b8;">{{ $nf($nvK) }}</div><em>Résultat sans section</em>
                                @else
                                    <small>Marge nette</small><div>{{ abs($caK) >= 1 ? number_format($rnK / $caK * 100, 1, ',', ' ') . ' %' : '—' }}</div><em>Résultat / CA</em>
                                @endif
                            </div>
                        </div>

                        <div class="ra-carte-page">
                            <div class="ra-tete">
                                <div>
                                    <h3>
                                        @if($vue === 'a') Compte d'exploitation analytique
                                        @elseif($vue === 'b') Rentabilité par axe et par section
                                        @else Tableau de bord des sections @endif
                                    </h3>
                                    <p>{{ $vue === 'b' ? count($axes) . ' axe(s)' : 'Axe : ' . $axe['libelle'] . ' · ' . count($axe['sections']) . ' section(s)' }}</p>
                                </div>
                                <span class="badge bg-label-success px-3 py-2 rounded-pill"><i class="bx bx-check-shield me-1"></i>Total = compte de résultat général</span>
                            </div>
                            <div class="ra-zone {{ $vue === 'c' ? 'p-3' : 'ra-defile' }}" id="raZone">
                                @if($vue === 'a')
                                    @include('analytique.rapport.partials.vue_a', ['axe' => $axe])
                                @elseif($vue === 'b')
                                    <div class="px-2 pb-3">@include('analytique.rapport.partials.vue_b')</div>
                                @else
                                    @include('analytique.rapport.partials.vue_c', ['axe' => $axe, 'parLigne' => 4])
                                @endif
                            </div>
                        </div>
                        @if($vue === 'a')
                            <p class="text-muted small mt-2 mb-0"><i class="bx bx-info-circle"></i> « Non ventilé » : montants de la comptabilité générale sans section sur cet axe. La colonne Total égale toujours le compte de résultat général.</p>
                        @endif
                    @endif
                </div></div>
                </div>
                @include('components.footer')
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    // Le choix d'affichage et le mode couleur sont mémorisés pour la prochaine visite.
    var zone = document.getElementById('raZone');
    var pdf = document.getElementById('raPdf');
    var boutons = document.querySelectorAll('.ra-seg button');
    function appliquer(mode) {
        if (zone) zone.classList.toggle('ra-mono', mode === 'nb');
        boutons.forEach(function (b) { b.classList.toggle('on', b.dataset.mode === mode); });
        if (pdf) {
            var u = new URL(pdf.href);
            u.searchParams.set('couleur', mode);
            pdf.href = u.toString();
        }
        try { localStorage.setItem('cf_etats_impression', mode); } catch (e) {}
    }
    boutons.forEach(function (b) { b.addEventListener('click', function () { appliquer(b.dataset.mode); }); });
    var mode = 'couleur';
    try { mode = localStorage.getItem('cf_etats_impression') || 'couleur'; } catch (e) {}
    appliquer(mode);

    var url = new URL(window.location.href);
    try {
        if (!url.searchParams.get('vue')) {
            var vue = localStorage.getItem('cf_rapport_ana_vue');
            if (vue && vue !== '{{ $vue }}') { url.searchParams.set('vue', vue); window.location.replace(url.toString()); return; }
        } else {
            localStorage.setItem('cf_rapport_ana_vue', url.searchParams.get('vue'));
        }
    } catch (e) {}
})();
</script>
</body>
</html>
