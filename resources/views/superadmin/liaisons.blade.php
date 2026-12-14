<!doctype html>
<html lang="fr" class="layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')
<style>
    .lsf { --b:#1e40af; --b2:#2563eb; --bl:#eff4ff; --line:#e5eaf2; --mut:#64748b; --ink:#0f172a; }
    .glass-card { background:#fff; border:1px solid var(--line, #e5eaf2); border-radius:16px; box-shadow:0 1px 2px rgba(15,23,42,.04); }
    .stat-badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:999px; font-weight:700; font-size:11px; white-space:nowrap; }
    .badge-active { background:#ecfdf5; color:#047857; }
    .badge-inactive { background:#f1f5f9; color:#64748b; }
    .lsf-top { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-bottom:18px; }
    .content-wrapper .lsf-top > * { width:auto !important; max-width:none !important; }
    .lsf-top p { flex:1 1 320px; margin:0; color:#64748b; font-size:13.5px; }
    .lsf-btn { border:0; border-radius:10px; padding:8px 14px; font-weight:700; font-size:12.5px; display:inline-flex; align-items:center; gap:7px; text-decoration:none; white-space:nowrap; cursor:pointer; }
    .lsf-btn.pri { background:#2563eb; color:#fff; } .lsf-btn.pri:hover { background:#1e40af; color:#fff; }
    .lsf-btn.sec { background:#fff; color:#1e293b; border:1px solid #e5eaf2; } .lsf-btn.sec:hover { background:#f8fafc; color:#1e293b; }
    .lsf-btn.dan { background:#fff; color:#b91c1c; border:1px solid #fecaca; } .lsf-btn.dan:hover { background:#fef2f2; }
    .lsf-btn.sm { padding:6px 11px; font-size:12px; border-radius:8px; }
    .lsf-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; margin-bottom:18px; }
    @media (max-width:1000px) { .lsf-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    .lsf-kpi { background:#fff; border:1px solid #e5eaf2; border-radius:16px; padding:16px 18px; display:flex; align-items:center; gap:14px; }
    .content-wrapper .lsf-kpi > * { width:auto !important; }
    .lsf-kpi .ic { width:42px; height:42px; border-radius:12px; display:grid; place-items:center; background:#eff4ff; color:#1e40af; font-size:17px; flex:0 0 42px; }
    .lsf-kpi .v { font-size:22px; font-weight:800; color:#0f172a; line-height:1.1; }
    .lsf-kpi .l { font-size:11.5px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.05em; }
    .lsf-id { display:inline-block; font:700 11.5px ui-monospace,monospace; border-radius:7px; padding:2px 8px; background:#eff4ff; color:#1e40af; }
    #corpsLiaisons td { font-size:13px; }
</style>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')

            <div class="layout-page">
                @include('components.header', ['page_title' => 'Liaisons COMPTAFLOW ↔ SELFLOW'])

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y lsf">

                    {{-- Alertes --}}
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show mb-6 rounded-xl" role="alert">
                            <i class="bx bx-check-circle me-2"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show mb-6 rounded-xl" role="alert">
                            <i class="bx bx-error-circle me-2"></i> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="lsf-top">
                        <p>Liaisons historiques entre les dossiers COMPTAFLOW et les entreprises SELFLOW, par clé de dossier générée par COMPTAFLOW. Les autres applications se relient dans « Applications &amp; liaisons ».</p>
                        <button type="button" class="lsf-btn sec" data-bs-toggle="modal" data-bs-target="#modalLierManuellement"><i class="fa-solid fa-plug"></i> Lier manuellement</button>
                        <button type="button" class="lsf-btn sec" data-bs-toggle="modal" data-bs-target="#modalCreerDepuisSelflow"><i class="fa-solid fa-plus"></i> Créer depuis SELFLOW</button>
                        <button type="button" class="lsf-btn pri" data-bs-toggle="modal" data-bs-target="#modalCreerSurSelflow"><i class="fa-solid fa-paper-plane"></i> Créer sur SELFLOW</button>
                    </div>

                    @php
                        $totalComps = count($companies);
                        $linkedComps = $companies->whereNotNull('selflow_company_id')->count();
                        $unlinkedComps = $totalComps - $linkedComps;
                    @endphp

                    <div class="lsf-kpis">
                        <div class="lsf-kpi"><span class="ic"><i class="fa-solid fa-building"></i></span><div><div class="v">{{ $totalComps }}</div><div class="l">Dossiers COMPTAFLOW</div></div></div>
                        <div class="lsf-kpi"><span class="ic" style="background:#ecfdf5;color:#047857"><i class="fa-solid fa-link"></i></span><div><div class="v">{{ $linkedComps }}</div><div class="l">Liés à SELFLOW</div></div></div>
                        <div class="lsf-kpi"><span class="ic" style="background:#fff7ed;color:#c2410c"><i class="fa-solid fa-link-slash"></i></span><div><div class="v">{{ $unlinkedComps }}</div><div class="l">Non liés</div></div></div>
                        <div class="lsf-kpi"><span class="ic"><i class="fa-solid fa-chart-line"></i></span><div><div class="v">{{ $totalComps > 0 ? round(($linkedComps / $totalComps) * 100) : 0 }}%</div><div class="l">Taux de liaison</div></div></div>
                    </div>

                    {{-- Table Card avec Filtres Colonnes --}}
                    <div class="glass-card overflow-hidden mb-4">
                        @include('components.filtre_colonnes', [
                            'corps' => '#corpsLiaisons',
                            'nom' => 'liaisons',
                            'filtres' => [
                                ['cle' => 'compagnie', 'libelle' => 'Entreprise', 'type' => 'texte'],
                                ['cle' => 'statut', 'libelle' => 'Statut Liaison', 'type' => 'liste'],
                            ],
                        ])

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="ps-6">Entreprise COMPTAFLOW</th>
                                        <th>ID COMPTAFLOW</th>
                                        <th>ID Selflow</th>
                                        <th>Statut Liaison</th>
                                        <th>Dernière Sync</th>
                                        <th class="pe-6 text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="corpsLiaisons">
                                    @forelse($companies as $comp)
                                        @php
                                            $isLinked = !empty($comp->selflow_company_id);
                                            $isActiveLink = $isLinked
                                                && !$comp->selflow_sync_key_revoked_at
                                                && !empty($comp->selflow_sync_key_chiffree);
                                        @endphp
                                        <tr data-f-compagnie="{{ $comp->company_name }}"
                                            data-f-statut="{{ $isActiveLink ? 'Active' : 'Non liée' }}">
                                            <td class="ps-6">
                                                <div class="fw-bold text-slate-800">{{ $comp->company_name }}</div>
                                                <div class="text-xs text-muted">{{ $comp->juridique_form ?? 'SARL' }} · {{ $comp->email_adresse }}</div>
                                                @if($comp->rccm) <div class="text-[10px] text-slate-400 font-mono">RCCM: {{ $comp->rccm }}</div> @endif
                                            </td>
                                            <td><span class="lsf-id">#{{ $comp->id }}</span></td>
                                            <td>
                                                @if($isLinked)
                                                    <span class="lsf-id">#{{ $comp->selflow_company_id }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($isActiveLink)
                                                    <span class="stat-badge badge-active"><i class="fa-solid fa-circle-check me-1"></i> Active (selflow ↔ comptaflow)</span>
                                                @else
                                                    <span class="stat-badge badge-inactive"><i class="fa-solid fa-unlink me-1"></i> Non liée</span>
                                                @endif
                                            </td>
                                            <td class="text-xs text-muted">
                                                {{ $comp->selflow_last_sync_at ? \Carbon\Carbon::parse($comp->selflow_last_sync_at)->format('d/m/Y H:i') : '—' }}
                                            </td>
                                            <td class="pe-6 text-end">
                                                @if($isLinked)
                                                    <form method="POST" action="{{ route('superadmin.liaisons.destroy', $comp->id) }}" class="d-inline" data-confirmer="Délier {{ $comp->company_name }} de SELFLOW ? La clé de dossier sera révoquée.">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="lsf-btn dan sm" title="Supprimer la liaison">
                                                            <i class="fa-solid fa-unlink"></i> Délier
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" class="lsf-btn sec sm" onclick="ouvrirCreerSurSelflow({{ $comp->id }})">
                                                        <i class="fa-solid fa-paper-plane me-1"></i> Créer sur Selflow
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-6 text-muted">Aucune entreprise trouvée dans COMPTAFLOW.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    </div>
                    @include('components.footer')
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL 1 : Créer l'entreprise sur SELFLOW depuis une entreprise COMPTAFLOW --}}
    <div class="modal fade" id="modalCreerSurSelflow" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-2xl border-0 shadow-2xl">
                <div class="modal-header border-b border-slate-100 px-6 py-4">
                    <h5 class="modal-title fw-bold text-slate-800"><i class="fa-solid fa-paper-plane text-primary me-2"></i> Créer sur SELFLOW (depuis COMPTAFLOW)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('superadmin.liaisons.creerSurSelflow') }}">
                    @csrf
                    <div class="modal-body p-6">
                        <div class="alert alert-primary rounded-xl text-xs mb-4">
                            <i class="fa-solid fa-info-circle me-1"></i> Sélectionner une entreprise COMPTAFLOW. Ses données (Nom, RCCM, NCC, Admin, Email) seront automatiquement transférées à SELFLOW pour y créer le compte entreprise + admin.
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-xs text-uppercase text-slate-500">Entreprise COMPTAFLOW non liée <span class="text-danger">*</span></label>
                            <select name="comptaflow_company_id" id="select-cptf-sur-sf" class="form-select rounded-xl" required onchange="afficherInfosCptf(this)">
                                <option value="">— Sélectionner une entreprise COMPTAFLOW —</option>
                                @foreach($companies->whereNull('selflow_company_id') as $cptf)
                                    @php $adm = \App\Models\User::where('company_id', $cptf->id)->where('role', 'admin')->first(); @endphp
                                    <option value="{{ $cptf->id }}"
                                        data-nom="{{ $cptf->company_name }}"
                                        data-email="{{ $cptf->email_adresse }}"
                                        data-rccm="{{ $cptf->rccm ?? '—' }}"
                                        data-ncc="{{ $cptf->ncc ?? '—' }}"
                                        data-admin="{{ $adm ? ($adm->name . ' ' . $adm->last_name) : 'Admin' }}">
                                        #{{ $cptf->id }} — {{ $cptf->company_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="box-infos-cptf" style="display:none;" class="bg-slate-50 p-4 rounded-xl mb-4 border border-slate-200 text-xs">
                            <div class="grid grid-cols-2 gap-3">
                                <div><span class="text-slate-400 font-bold uppercase block">Nom entreprise</span><strong id="cptf-nom">—</strong></div>
                                <div><span class="text-slate-400 font-bold uppercase block">Admin</span><strong id="cptf-admin">—</strong></div>
                                <div><span class="text-slate-400 font-bold uppercase block">Email admin</span><strong id="cptf-email">—</strong></div>
                                <div><span class="text-slate-400 font-bold uppercase block">RCCM / NCC</span><span id="cptf-rccm">—</span> / <span id="cptf-ncc">—</span></div>
                            </div>
                        </div>

                        {{-- Plus de mot de passe à définir ici. On en demandait un,
                             choisi par le superadministrateur pour le compte d'un
                             client, et il partait en clair vers Selflow. C'est
                             l'empreinte du compte ComptaFlow existant qui est
                             transmise : le gérant garde les identifiants qu'il a
                             déjà, et personne ne choisit de mot de passe pour lui. --}}
                        <div class="alert alert-info py-2 mb-0 text-xs">
                            <i class="fa-solid fa-info-circle me-2"></i>
                            Le gérant se connectera à SELFLOW avec <strong>les mêmes identifiants que sur
                            ComptaFlow</strong>. Aucun second mot de passe n'est créé, et le mot de passe
                            lui-même ne quitte jamais ce serveur.
                        </div>
                    </div>
                    <div class="modal-footer border-t border-slate-100 px-6 py-3">
                        <button type="button" class="btn btn-light rounded-xl" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary rounded-xl px-4"><i class="fa-solid fa-rocket me-2"></i> Transférer et Créer sur SELFLOW</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL 2 : Créer compte COMPTAFLOW depuis une entreprise SELFLOW --}}
    <div class="modal fade" id="modalCreerDepuisSelflow" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-2xl border-0 shadow-2xl">
                <div class="modal-header border-b border-slate-100 px-6 py-4">
                    <h5 class="modal-title fw-bold text-slate-800"><i class="fa-solid fa-plus-circle text-success me-2"></i> Créer sur COMPTAFLOW (depuis SELFLOW)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('superadmin.liaisons.store') }}">
                    @csrf
                    <div class="modal-body p-6">
                        <div class="alert alert-success rounded-xl text-xs mb-4">
                            <i class="fa-solid fa-info-circle me-1"></i> Sélectionner une entreprise Selflow non encore liée. Ses coordonnées seront automatiquement pré-remplies.
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-xs text-uppercase text-slate-500">Entreprise Selflow <span class="text-danger">*</span></label>
                            <select name="selflow_company_id" class="form-select rounded-xl" required onchange="remplirChampsSelflow(this)">
                                <option value="">— Sélectionner une entreprise Selflow —</option>
                                @foreach($selflowCompanies as $sfComp)
                                    <option value="{{ $sfComp['id'] }}"
                                        data-nom="{{ $sfComp['nom'] }}"
                                        data-email="{{ $sfComp['email'] ?? $sfComp['admin_email'] ?? '' }}"
                                        data-tel="{{ $sfComp['telephone'] ?? '' }}"
                                        data-adresse="{{ $sfComp['adresse'] ?? '' }}"
                                        data-rccm="{{ $sfComp['rccm'] ?? '' }}"
                                        data-ncc="{{ $sfComp['ncc'] ?? '' }}"
                                        data-regime="{{ $sfComp['regime_imposition'] ?? '' }}"
                                        data-gerant-nom="{{ $sfComp['gerant_nom'] ?? '' }}"
                                        data-gerant-prenom="{{ $sfComp['gerant_prenom'] ?? '' }}"
                                        {{ !empty($sfComp['is_linked']) ? 'disabled' : '' }}>
                                        #{{ $sfComp['id'] }} — {{ $sfComp['nom'] }} {{ !empty($sfComp['is_linked']) ? '(Déjà liée)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-xs fw-bold text-slate-500">Nom de l'entreprise COMPTAFLOW</label>
                                <input type="text" name="company_name" id="sf_nom" class="form-control rounded-xl" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs fw-bold text-slate-500">Email administrateur</label>
                                <input type="email" name="email_adresse" id="sf_email" class="form-control rounded-xl" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs fw-bold text-slate-500">RCCM</label>
                                <input type="text" name="rccm" id="sf_rccm" class="form-control rounded-xl">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs fw-bold text-slate-500">NCC</label>
                                <input type="text" name="ncc" id="sf_ncc" class="form-control rounded-xl">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs fw-bold text-slate-500">Nom Admin</label>
                                <input type="text" name="admin_nom" id="sf_gerant_nom" class="form-control rounded-xl">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs fw-bold text-slate-500">Prénom Admin</label>
                                <input type="text" name="admin_prenom" id="sf_gerant_prenom" class="form-control rounded-xl">
                            </div>
                            {{-- Plus de mot de passe à définir ici : le superadministrateur
                                 en choisissait un pour le compte d'un client. Le gérant
                                 choisit le sien depuis un lien envoyé à son adresse. --}}
                            <div class="col-md-12">
                                <div class="alert alert-info py-2 mb-0 text-xs">
                                    <i class="fa-solid fa-envelope me-2"></i>
                                    Aucun mot de passe n'est défini ici : un <strong>lien d'activation</strong>
                                    part à l'adresse ci-dessus, et le gérant y choisit lui-même le sien.
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-warning py-2 mt-3 mb-0 text-xs">
                            <i class="fa-solid fa-triangle-exclamation me-2"></i>
                            SELFLOW ne transmet plus le détail de ses entreprises dans la liste
                            (adresse, NCC, RCCM, gérant) : ces champs peuvent arriver vides et sont
                            à compléter à la main. Le détail redevient consultable une fois la
                            liaison établie.
                        </div>
                    </div>
                    <div class="modal-footer border-t border-slate-100 px-6 py-3">
                        <button type="button" class="btn btn-light rounded-xl" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary rounded-xl px-4"><i class="fa-solid fa-rocket me-2"></i> Créer et Lier sur COMPTAFLOW</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL 3 : Lier manuellement --}}
    <div class="modal fade" id="modalLierManuellement" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-2xl border-0 shadow-2xl">
                <div class="modal-header border-b border-slate-100 px-6 py-4">
                    <h5 class="modal-title fw-bold text-slate-800"><i class="fa-solid fa-plug text-primary me-2"></i> Lier manuellement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('superadmin.liaisons.lier') }}">
                    @csrf
                    <div class="modal-body p-6">
                        <div class="mb-3">
                            <label class="form-label text-xs fw-bold text-slate-500">Entreprise COMPTAFLOW</label>
                            <select name="comptaflow_company_id" class="form-select rounded-xl" required>
                                <option value="">— Sélectionner —</option>
                                @foreach($companies as $c)
                                    <option value="{{ $c->id }}">#{{ $c->id }} — {{ $c->company_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-xs fw-bold text-slate-500">ID Entreprise SELFLOW</label>
                            <input type="number" name="selflow_company_id" class="form-control rounded-xl" required placeholder="Ex: 12">
                        </div>
                        {{-- La clé n'est plus saisie à la main. Ce champ libre était
                             exactement la faille que ce lot ferme de l'autre côté :
                             coller la clé d'une autre entreprise ouvrait la liaison
                             vers ses livres. ComptaFlow la génère et SELFLOW la range. --}}
                        <div class="alert alert-info py-2 mb-0 text-xs">
                            <i class="fa-solid fa-key me-2"></i>
                            La clé de synchronisation est <strong>générée par ComptaFlow</strong> et
                            transmise à SELFLOW automatiquement. Elle n'est ni saisie ni affichée.
                        </div>
                    </div>
                    <div class="modal-footer border-t border-slate-100 px-6 py-3">
                        <button type="button" class="btn btn-light rounded-xl" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary rounded-xl px-4">Enregistrer la liaison</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Confirmation centrée --}}
    <div class="modal fade" id="lsfConfirmer" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content rounded-2xl border-0">
            <div class="modal-body text-center p-4">
                <div class="mx-auto mb-3 d-grid" style="width:44px;height:44px;border-radius:12px;place-items:center;background:#fef2f2;color:#b91c1c"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <h5 class="fw-bold mb-2">Confirmer</h5>
                <p class="text-muted mb-4" id="lsfConfirmerTexte"></p>
                <div class="d-flex gap-2 justify-content-center"><button type="button" class="lsf-btn sec" data-bs-dismiss="modal">Annuler</button><button type="button" class="lsf-btn pri" id="lsfConfirmerOk">Confirmer</button></div>
            </div>
        </div></div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        let aEnvoyer = null;
        document.querySelectorAll('form[data-confirmer]').forEach(function (f) {
            f.addEventListener('submit', function (e) {
                if (f.dataset.confirme === '1' || !window.bootstrap) return;
                e.preventDefault(); aEnvoyer = f;
                document.getElementById('lsfConfirmerTexte').textContent = f.dataset.confirmer;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('lsfConfirmer')).show();
            });
        });
        document.getElementById('lsfConfirmerOk').addEventListener('click', function () {
            if (aEnvoyer) { aEnvoyer.dataset.confirme = '1'; aEnvoyer.requestSubmit ? aEnvoyer.requestSubmit() : aEnvoyer.submit(); }
        });
    });

    function ouvrirCreerSurSelflow(cptfId) {
        const sel = document.getElementById('select-cptf-sur-sf');
        sel.value = cptfId;
        afficherInfosCptf(sel);
        const modal = new bootstrap.Modal(document.getElementById('modalCreerSurSelflow'));
        modal.show();
    }

    function afficherInfosCptf(sel) {
        const opt = sel.selectedOptions[0];
        const box = document.getElementById('box-infos-cptf');
        if (!opt || !opt.value) { box.style.display = 'none'; return; }

        document.getElementById('cptf-nom').textContent   = opt.dataset.nom   || '—';
        document.getElementById('cptf-admin').textContent = opt.dataset.admin || '—';
        document.getElementById('cptf-email').textContent = opt.dataset.email || '—';
        document.getElementById('cptf-rccm').textContent  = opt.dataset.rccm  || '—';
        document.getElementById('cptf-ncc').textContent   = opt.dataset.ncc   || '—';
        box.style.display = 'block';
    }

    function remplirChampsSelflow(selectElem) {
        const opt = selectElem.selectedOptions[0];
        if (!opt || !opt.value) return;

        document.getElementById('sf_nom').value           = opt.dataset.nom || '';
        document.getElementById('sf_email').value         = opt.dataset.email || '';
        document.getElementById('sf_rccm').value          = opt.dataset.rccm || '';
        document.getElementById('sf_ncc').value           = opt.dataset.ncc || '';
        document.getElementById('sf_gerant_nom').value    = opt.dataset.gerantNom || '';
        document.getElementById('sf_gerant_prenom').value = opt.dataset.gerantPrenom || '';
    }
    </script>
</body>
</html>
