<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
@include('reporting.partials.bilan_styles')

<style>
    body { font-family: 'Plus Jakarta Sans', sans-serif !important; background-color: #f4f7fe; }
    .bl-page-carte { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; box-shadow: 0 10px 30px rgba(15, 23, 42, .04); padding: 22px; }
    .bl-outils { display: flex; flex-wrap: nowrap; gap: 10px; align-items: center; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 8px 10px; }
    .bl-outils .form-select { border: 0; background-color: #f1f5f9; font-weight: 600; }
    .bl-seg { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; }
    .bl-seg button { border: 0; background: transparent; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; }
    .bl-seg button.on { background: #fff; color: #1d4ed8; box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
    .bl-seg button.on[data-mode="nb"] { color: #111; }
    .bl-outils label, .bl-seg button, .bl-outils .btn { white-space: nowrap; }
    .bl-zone .bl-synthese { width: calc(100% + 20px) !important; }
    .bl-zone .bl-table { font-size: 13px; }
    .bl-zone .bl-table tbody tr.bl-poste:hover td { background: #f8fafc; }
    @media (max-width: 1199px) {
        .bl-zone .bl-grille, .bl-zone .bl-grille > tbody > tr, .bl-zone .bl-grille > tbody > tr > td { display: block; width: 100% !important; padding: 0 !important; }
        .bl-zone .bl-cell-passif { margin-top: 16px; }
    }
</style>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')

            <div class="layout-page">
                @include('components.header', ['page_title' => 'Bilan <span class="text-gradient">Actif/Passif</span>'])

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">

                        @php
                            $periode = app(\App\Services\AccountingReportingService::class)->resolvePeriode($exercice, request('month'));
                        @endphp

                        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4 gap-3">
                            <div>
                                <h3 class="fw-extrabold mb-1" style="color:#0f172a;">Situation patrimoniale</h3>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge bg-label-primary px-3 py-2 rounded-pill"><i class="bx bx-calendar me-1"></i> {{ $exercice->intitule }}</span>
                                    <span class="text-muted small">Arrêté au {{ $periode['fin']->format('d/m/Y') }} · montants en {{ $exercice->company->currency ?? 'FCFA' }}</span>
                                </div>
                            </div>

                            <form action="{{ route('reporting.bilan') }}" method="GET" class="bl-outils" id="bilanFiltres" style="width: auto !important;">
                                <div style="flex: 0 0 170px; width: 170px !important;">
                                <select name="month" class="form-select form-select-sm" onchange="this.form.submit()" title="Arrêté du bilan">
                                    <option value="all" {{ in_array(request('month'), [null, '', 'all'], true) ? 'selected' : '' }}>Tout l'exercice</option>
                                    @foreach(range(1, 12) as $m)
                                        <option value="{{ $m }}" {{ (string) request('month') === (string) $m ? 'selected' : '' }}>
                                            Fin {{ \Carbon\Carbon::create()->month($m)->locale('fr')->monthName }}
                                        </option>
                                    @endforeach
                                </select>
                                </div>

                                <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="checkbox" id="detailSwitch" name="detail" value="1" {{ request('detail') ? 'checked' : '' }} onchange="this.form.submit()">
                                    <label class="form-check-label small fw-bold" for="detailSwitch">Comptes</label>
                                </div>
                                <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="checkbox" id="n1Switch" name="comparatif" value="1" {{ request('comparatif') ? 'checked' : '' }} onchange="this.form.submit()">
                                    <label class="form-check-label small fw-bold" for="n1Switch">N-1</label>
                                </div>

                                <div class="bl-seg" role="group" aria-label="Impression">
                                    <button type="button" data-mode="couleur" class="on"><i class="bx bxs-palette me-1"></i>Couleur</button>
                                    <button type="button" data-mode="nb"><i class="bx bx-adjust me-1"></i>Noir &amp; blanc</button>
                                </div>

                                <button type="button" class="btn btn-sm btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#reportDownloadModal">
                                    <i class="bx bx-download me-1"></i> Télécharger
                                </button>
                            </form>
                        </div>

                        <div class="bl-page-carte">
                            <div class="bl-zone" id="blZone">
                                @include('reporting.partials.bilan_tableaux', [
                                    'data'   => $data,
                                    'dataN1' => $dataN1 ?? null,
                                    'detail' => request('detail'),
                                    'libN'   => isset($dataN1) && $dataN1 ? 'Net ' . $exercice->intitule : 'Net',
                                    'libN1'  => 'Net ' . ($exerciceN1->intitule ?? 'N-1'),
                                    'cote'   => true,
                                ])
                            </div>
                            @if(request('comparatif') && empty($dataN1))
                                <p class="text-muted small mt-3 mb-0"><i class="bx bx-info-circle"></i> Aucun exercice précédent : la colonne N-1 n'est pas affichée.</p>
                            @endif
                        </div>

                    </div>
                    @include('components.footer')
                </div>
            </div>
        </div>
    </div>

    @include('reporting.partials.download_modal', [
        'route'          => 'reporting.bilan.export',
        'titre'          => 'Bilan Actif/Passif',
        'withMonth'      => true,
        'withMonthRange' => false,
        'withExcel'      => true,
        'withCouleur'    => true,
    ])

    <script>
    (function () {
        // L'aperçu et le téléchargement suivent le même choix couleur / noir et blanc.
        var zone = document.getElementById('blZone');
        var boutons = document.querySelectorAll('.bl-seg button');
        function appliquer(mode) {
            zone.classList.toggle('bl-mono', mode === 'nb');
            boutons.forEach(function (b) { b.classList.toggle('on', b.dataset.mode === mode); });
            document.querySelectorAll('input[name="couleur"]').forEach(function (r) { r.checked = (r.value === mode); });
            try { localStorage.setItem('cf_etats_impression', mode); } catch (e) {}
        }
        boutons.forEach(function (b) { b.addEventListener('click', function () { appliquer(b.dataset.mode); }); });
        document.querySelectorAll('input[name="couleur"]').forEach(function (r) {
            r.addEventListener('change', function () { if (r.checked) appliquer(r.value); });
        });
        var mode = 'couleur';
        try { mode = localStorage.getItem('cf_etats_impression') || 'couleur'; } catch (e) {}
        appliquer(mode);
    })();
    </script>
</body>
</html>
