<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/"
  data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')

<style>
    body, .layout-page { background: #f5f7fb !important; }
    .content-wrapper.el-page { padding: 10px 20px 14px !important; min-height: 0 !important; display: block !important; }

    /* Le header impose width:100% aux enfants de .content-wrapper : on rend
       leur largeur naturelle aux éléments en ligne de cette page. */
    .el-page .el-top > *, .el-page .el-kpis > *, .el-page .el-toolbar > *,
    .el-page .el-intro > *, .el-page .el-chips > *, .el-page .el-foot > * { width: auto !important; max-width: none !important; }

    .el-page { --bleu: #1e40af; --bleu2: #2563eb; --bord: #e5eaf2; --gris: #64748b; --encre: #0f172a; }

    /* ── Bandeau : présentation + exercice à gauche, totaux à droite ── */
    .el-top { display: flex; gap: 10px; align-items: stretch; flex-wrap: wrap; margin-bottom: 10px; }
    .el-intro { flex: 1 1 300px; min-width: 260px; background: #fff; border: 1px solid var(--bord); border-radius: 14px;
                padding: 9px 14px; display: flex; flex-direction: column; justify-content: center; gap: 6px; }
    .el-intro p { margin: 0; font-size: 12.5px; color: var(--gris); line-height: 1.35; }
    .el-chips { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
    .el-exo { display: inline-flex; align-items: center; gap: 7px; padding: 3px 10px 3px 4px; border-radius: 999px;
              background: #eff6ff; border: 1px solid #dbeafe; color: var(--bleu); font-size: 12px; font-weight: 800; white-space: nowrap; }
    .el-exo i { width: 22px; height: 22px; border-radius: 50%; background: var(--bleu2); color: #fff; display: grid; place-items: center; font-size: 13px; }
    .el-exo small { font-weight: 500; color: var(--gris); font-size: 11px; }
    .el-exo .on { width: 6px; height: 6px; border-radius: 50%; background: #22c55e; display: inline-block; }
    .el-ctx { display: inline-flex; align-items: center; gap: 5px; padding: 3px 6px 3px 10px; border-radius: 999px; border: 0;
              background: var(--bleu); color: #fff; font-size: 12px; font-weight: 700; cursor: pointer; }
    .el-ctx:hover { background: #1e3a8a; }
    .el-ctx .bx-x { background: rgba(255,255,255,.2); border-radius: 50%; }

    .el-kpis { flex: 2 1 560px; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .el-kpi { background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 9px 14px; display: flex; align-items: center; gap: 11px; min-width: 0; }
    .el-kpi > div { min-width: 0; }
    .el-kpi label { display: block; margin: 0; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #94a3b8; }
    .el-kpi strong { display: block; font-size: 17px; font-weight: 800; color: var(--encre); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-variant-numeric: tabular-nums; line-height: 1.25; }
    .el-kpi strong small { font-size: 10.5px; color: #94a3b8; font-weight: 700; }
    .el-kpi-note { display: block; font-size: 11px; color: var(--gris); }
    .el-kpi-ico { flex: 0 0 34px; width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; font-size: 18px; }
    .el-kpi-ico.debit { background: #eff6ff; color: var(--bleu2); }
    .el-kpi-ico.credit { background: #eef2ff; color: #4f46e5; }
    .el-kpi.ok .el-kpi-ico { background: #ecfdf5; color: #059669; }
    .el-kpi.ok strong { color: #059669; }
    .el-kpi.ecart .el-kpi-ico { background: #fff7ed; color: #ea580c; }
    .el-kpi.ecart strong { color: #c2410c; }

    /* ── Barre d'outils : filtres automatiques + actions ── */
    .el-toolbar { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; background: #fff; border: 1px solid var(--bord);
                  border-radius: 14px; padding: 8px 10px; margin-bottom: 10px; }
    .el-field { position: relative; }
    .el-field > i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 15px; pointer-events: none; }
    .el-in { height: 36px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; padding: 0 10px 0 31px; font-size: 13px;
             color: var(--encre); outline: none; transition: border-color .15s, background .15s; }
    .el-in:focus { border-color: #93c5fd; background: #fff; box-shadow: 0 0 0 3px rgba(37, 99, 235, .1); }
    select.el-in { padding-right: 26px; cursor: pointer; }
    .el-search { flex: 1 1 150px; }
    .el-search .el-in { width: 100%; }
    .el-saisie-f .el-in { width: 125px; }
    .el-mois .el-in { width: 122px; }
    .el-jnl-f .el-in { width: 150px; }
    .el-tiers-f .el-in { width: 160px; }
    .el-seg { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; gap: 2px; }
    .el-seg button { border: 0; background: transparent; padding: 5px 10px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; white-space: nowrap; }
    .el-seg button.on { background: #fff; color: var(--bleu); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
    .el-seg-lbl { font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: .05em; margin-right: 2px; }
    .el-tool-btn { height: 36px; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #475569; padding: 0 12px;
                   font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
    .el-tool-btn:hover { background: #f8fafc; color: var(--encre); }
    .el-tool-btn.danger { color: #dc2626; border-color: #fecaca; background: #fff; }
    .el-tool-btn.danger:hover { background: #fef2f2; }
    .el-spacer { flex: 1 1 0; }
    .el-icon-btn { width: 36px; padding: 0; justify-content: center; font-size: 17px; }
    .el-sync { font-size: 15px; color: #2563eb; display: none; }
    .el-page.is-loading .el-sync { display: inline-flex; }

    /* ── Grille : défile dans son propre cadre, en-tête figé ── */
    .el-grid { background: #fff; border: 1px solid var(--bord); border-radius: 14px; overflow: hidden; box-shadow: 0 10px 30px -22px rgba(15, 23, 42, .4); }
    .el-scroll { overflow: auto; max-height: calc(100vh - 290px); min-height: 320px; transition: opacity .15s; }
    .el-page.is-loading .el-scroll { opacity: .5; pointer-events: none; }
    .el-scroll::-webkit-scrollbar { width: 10px; height: 10px; }
    .el-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 6px; border: 2px solid #fff; }
    table.el-table { width: 100%; min-width: 1380px; border-collapse: separate; border-spacing: 0; font-size: 12.5px; }
    .el-table thead th { position: sticky; top: 0; z-index: 3; background: #f8fafc; color: #64748b; font-size: 10.5px; font-weight: 800;
                         letter-spacing: .06em; text-transform: uppercase; padding: 9px 10px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; text-align: left; }
    .el-table thead th.r { text-align: right; } .el-table thead th.c { text-align: center; }
    .el-table td { padding: 7px 10px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #1e293b; background: #fff; }
    .el-table tbody.el-piece tr:first-child td { border-top: 1px solid #e2e8f0; }
    .el-table tbody.el-piece.alt td { background: #fbfcfe; }
    .el-table tbody.el-piece:hover td { background: #f3f7ff; }
    .el-nowrap { white-space: nowrap; }
    .el-saisie { font-weight: 800; color: var(--encre); }
    .el-sub { font-size: 10.5px; color: #94a3b8; }
    .el-trunc { max-width: 170px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .el-desc { max-width: 280px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .el-compte { font-weight: 700; color: var(--encre); font-variant-numeric: tabular-nums; }
    .el-muted { color: #cbd5e1; font-size: 12px; }
    .el-num { text-align: right; white-space: nowrap; font-weight: 700; font-variant-numeric: tabular-nums; }
    .el-num.debit { color: #1e3a8a; } .el-num.credit { color: #047857; }
    .el-statut { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; white-space: nowrap; }
    .el-statut.ok { background: #ecfdf5; color: #047857; } .el-statut.rejet { background: #fef2f2; color: #b91c1c; } .el-statut.attente { background: #f1f5f9; color: #475569; }
    .el-jnl { display: inline-block; padding: 2px 8px; border-radius: 6px; background: #eff6ff; color: var(--bleu); border: 1px solid #dbeafe; font-size: 11px; font-weight: 800; }
    .el-poste { display: flex; align-items: center; gap: 5px; }
    .el-tag { display: inline-block; padding: 2px 8px; border-radius: 6px; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; font-size: 11px; font-weight: 700; white-space: nowrap; max-width: 200px; overflow: hidden; text-overflow: ellipsis; }
    .el-mini { width: 22px; height: 22px; border-radius: 6px; border: 1px solid #e2e8f0; background: #fff; color: #64748b; display: inline-grid; place-items: center; font-size: 13px; padding: 0; }
    .el-mini:hover { color: var(--bleu); border-color: #bfdbfe; } .el-mini.warn { color: #d97706; border-color: #fde68a; }
    .el-ana { border: 1px solid #bbf7d0; background: #f0fdf4; color: #15803d; border-radius: 6px; font-size: 10.5px; font-weight: 800; padding: 2px 7px; white-space: nowrap; }
    .el-act { width: 28px; height: 28px; border-radius: 8px; border: 0; background: transparent; color: #64748b; display: inline-grid; place-items: center; font-size: 17px; padding: 0; }
    .el-act:hover { background: #eff6ff; color: var(--bleu); } .el-act.edit:hover { background: #fffbeb; color: #b45309; } .el-act.del:hover { background: #fef2f2; color: #dc2626; }
    .el-vide { text-align: center; padding: 48px 16px !important; color: var(--gris); }
    .el-vide i { display: block; font-size: 38px; color: #bfdbfe; margin-bottom: 6px; }
    .el-vide strong { display: block; color: var(--encre); font-size: 14px; }
    .el-vide span { font-size: 12.5px; }

    .el-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; padding: 7px 12px; border-top: 1px solid var(--bord); background: #fbfcfe; font-size: 12.5px; color: var(--gris); }
    .el-foot strong { color: var(--encre); }
    .el-dot { margin: 0 4px; color: #cbd5e1; }
    .el-foot-right { display: flex; align-items: center; gap: 12px; }
    .el-pager { display: flex; align-items: center; gap: 3px; }
    .el-pager a { min-width: 28px; height: 28px; padding: 0 6px; border-radius: 8px; display: inline-grid; place-items: center; color: #475569; font-weight: 700; text-decoration: none; font-size: 12.5px; }
    .el-pager a:hover { background: #eff6ff; color: var(--bleu); }
    .el-pager a.on { background: var(--bleu); color: #fff; }
    .el-pager a.off { pointer-events: none; color: #cbd5e1; }
    .el-pager-of { margin-left: 4px; color: #94a3b8; }
    .el-perpage { height: 28px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12px; padding: 0 6px; background: #fff; color: #475569; }

    @media (max-width: 1200px) { .el-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); flex-basis: 100%; } }
    @media (max-width: 760px) { .el-kpis { grid-template-columns: 1fr; } .el-toolbar .el-in { width: 100% !important; } .el-toolbar > .el-field { flex: 1 1 100%; } }

    /* Modale du détail analytique */
    .premium-modal-content-wide { background: #fff; border-radius: 18px; border: 1px solid var(--bord); box-shadow: 0 20px 30px -10px rgba(0, 0, 0, .12); }
</style>

<body>
  <div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
      @include('components.sidebar')
      <div class="layout-page">
        @include('components.header', ['page_title' => 'Liste des <span class="text-gradient">écritures</span>'])
        <div class="content-wrapper el-page" id="elPage" data-url="{{ route('accounting_entry_list') }}">

          {{-- Bandeau compact --}}
          <div class="el-top">
            <div class="el-intro">
              <p>Consultez, saisissez et gérez vos écritures comptables avec précision.</p>
              <div class="el-chips">
                <span class="el-exo" title="Exercice de travail">
                  <i class="bx bx-calendar"></i>
                  {{ $exerciceActif->intitule ?? 'Aucun exercice' }}
                  @if($exerciceActif && !$exerciceActif->cloturer)<span class="on" title="Exercice actif"></span>@endif
                  @if($exerciceActif)
                    <small>{{ \Carbon\Carbon::parse($exerciceActif->date_debut)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($exerciceActif->date_fin)->format('d/m/Y') }}</small>
                  @endif
                </span>
                <span id="elContexte" class="el-chips">@include('ecritures.liste._contexte')</span>
              </div>
            </div>
            <div class="el-kpis" id="elKpis">@include('ecritures.liste._kpis')</div>
          </div>

          {{-- Filtres (appliqués automatiquement) et actions --}}
          <div class="el-toolbar" id="elFiltres">
            <div class="el-field el-search">
              <i class="bx bx-search"></i>
              <input type="search" class="el-in" data-f="recherche" value="{{ $data['recherche'] ?? '' }}" placeholder="Libellé, référence, n° de compte ou de tiers…" autocomplete="off">
            </div>
            <div class="el-field el-saisie-f">
              <i class="bx bx-hash"></i>
              <input type="search" class="el-in" data-f="numero_saisie" value="{{ $data['numero_saisie'] ?? '' }}" placeholder="N° de saisie" autocomplete="off">
            </div>
            <div class="el-field el-mois">
              <i class="bx bx-calendar-alt"></i>
              <select class="el-in no-search" data-f="mois">
                <option value="">Tous les mois</option>
                @for ($i = 1; $i <= 12; $i++)
                  <option value="{{ $i }}" @selected((string) ($data['mois'] ?? '') === (string) $i)>{{ ucfirst(\Carbon\Carbon::create(2000, $i, 1)->translatedFormat('F')) }}</option>
                @endfor
              </select>
            </div>
            <div class="el-field el-jnl-f">
              <i class="bx bx-book-open"></i>
              <select class="el-in no-search" data-f="journal_id">
                <option value="">Tous les journaux</option>
                @foreach($code_journaux as $j)
                  <option value="{{ $j->id }}" @selected((string) ($data['journal_id'] ?? '') === (string) $j->id)>{{ $j->code_journal }}@if($j->intitule) — {{ $j->intitule }}@endif</option>
                @endforeach
              </select>
            </div>
            <div class="el-field el-tiers-f">
              <i class="bx bx-user"></i>
              <select class="el-in no-search" data-f="plan_tiers_id">
                <option value="">Tous les tiers</option>
                @foreach($plansTiers as $t)
                  <option value="{{ $t->id }}" @selected((string) ($data['plan_tiers_id'] ?? '') === (string) $t->id)>{{ $t->numero_de_tiers }} — {{ $t->intitule }}</option>
                @endforeach
              </select>
            </div>
            <div class="el-seg" role="group" aria-label="Poste de trésorerie" title="Lignes de trésorerie (classe 5) : poste défini ou non">
              @php $etat = $data['etat_poste'] ?? ''; @endphp
              <button type="button" data-poste="" class="{{ !in_array($etat, ['defini', 'non_defini'], true) ? 'on' : '' }}">Tous postes</button>
              <button type="button" data-poste="defini" class="{{ $etat === 'defini' ? 'on' : '' }}">Définis</button>
              <button type="button" data-poste="non_defini" class="{{ $etat === 'non_defini' ? 'on' : '' }}">Non définis</button>
            </div>
            <button type="button" class="el-tool-btn el-icon-btn" id="elReset" title="Réinitialiser les filtres" aria-label="Réinitialiser les filtres"><i class="bx bx-reset"></i></button>
            <span class="el-spacer"></span>
            <span class="el-sync" id="elSync"><i class="bx bx-loader-alt bx-spin"></i></span>
            @if($totalEntries > 0)
              <button type="button" class="el-tool-btn danger" onclick="window.confirmDeleteAll()" title="Supprimer toutes les écritures de l'exercice">
                <i class="bx bx-trash"></i> Tout supprimer
              </button>
            @endif
          </div>

          {{-- Grille des écritures --}}
          <div class="el-grid">
            <div class="el-scroll" id="elScroll">
              <table class="el-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>N° saisie</th>
                    <th class="c">Statut</th>
                    <th>Journal</th>
                    <th>Poste trésorerie</th>
                    <th>Réf. pièce</th>
                    <th>Description</th>
                    <th>Compte général</th>
                    <th>Compte tiers</th>
                    <th class="c">An.</th>
                    <th class="r">Débit</th>
                    <th class="r">Crédit</th>
                    <th class="c">Pièce</th>
                    <th class="c">Actions</th>
                  </tr>
                </thead>
                @include('ecritures.liste._lignes')
              </table>
            </div>
            <div class="el-foot">
              <div id="elPied" class="el-foot-right" style="flex:1;justify-content:space-between;">@include('ecritures.liste._pied')</div>
              <label class="el-foot-right" style="margin:0;">
                <span>Pièces par page</span>
                <select class="el-perpage no-search" data-f="par_page">
                  @foreach([25, 50, 100] as $n)
                    <option value="{{ $n }}" @selected($parPage === $n)>{{ $n }}</option>
                  @endforeach
                </select>
              </label>
            </div>
          </div>

          <!-- Modal Détails Analytique -->
          <div class="modal fade" id="modalDetailsAnalytique" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
              <div class="modal-content premium-modal-content-wide border-0">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                  <div>
                    <h5 class="modal-title fw-bold mb-0">Détail <span class="text-primary">analytique</span></h5>
                    <p class="small text-muted mb-0" id="detail_n_saisie_label">Écriture n° —</p>
                  </div>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body px-4">
                  <div class="table-responsive border rounded-3">
                    <table class="table table-sm mb-0 align-middle">
                      <thead class="table-light">
                        <tr>
                          <th class="small text-uppercase">Axe analytique</th>
                          <th class="small text-uppercase">Section</th>
                          <th class="small text-uppercase text-end">Répartition</th>
                          <th class="small text-uppercase text-end">Montant</th>
                        </tr>
                      </thead>
                      <tbody id="ventilations_details_body"></tbody>
                    </table>
                  </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                  <button type="button" class="btn btn-primary rounded-3 px-4" data-bs-dismiss="modal">Fermer</button>
                </div>
              </div>
            </div>
          </div>
        </div>
        @include('components.footer')
      </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
  </div>
</body>
</html>

<script>
    // =========================================================
    // FILTRES AUTOMATIQUES + PAGINATION SANS RECHARGEMENT
    // =========================================================
    (function () {
        const page = document.getElementById('elPage');
        const base = page.dataset.url;
        const zones = {
            kpis: document.getElementById('elKpis'),
            contexte: document.getElementById('elContexte'),
            pied: document.getElementById('elPied'),
        };
        const scroll = document.getElementById('elScroll');
        const table = scroll.querySelector('table');

        // État des filtres = paramètres de l'URL (lien partageable, retour arrière).
        const etat = new URLSearchParams(window.location.search);
        let enCours = null;
        let minuterie = null;

        function urlCourante() {
            const p = new URLSearchParams();
            etat.forEach((v, k) => { if (v !== '' && v !== null) p.set(k, v); });
            const q = p.toString();
            return base + (q ? '?' + q : '');
        }

        function remplacerLignes(html) {
            table.querySelectorAll('tbody').forEach(tb => tb.remove());
            table.insertAdjacentHTML('beforeend', html);
        }

        function charger(opts = {}) {
            const url = urlCourante();
            if (enCours) enCours.abort();
            enCours = new AbortController();
            page.classList.add('is-loading');
            fetch(url, { headers: { 'X-Liste-Partielle': '1', 'Accept': 'application/json' }, signal: enCours.signal })
                .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                .then(d => {
                    zones.kpis.innerHTML = d.kpis;
                    zones.contexte.innerHTML = d.contexte;
                    zones.pied.innerHTML = d.pied;
                    remplacerLignes(d.lignes);
                    scroll.scrollTop = 0;
                    ajusterHauteur();
                    history[opts.push ? 'pushState' : 'replaceState']({ liste: true }, '', url);
                    page.classList.remove('is-loading');
                })
                .catch(err => {
                    if (err.name === 'AbortError') return;
                    page.classList.remove('is-loading');
                    window.location.href = url; // repli : rechargement complet
                });
        }

        function poser(cle, valeur, delai) {
            etat.set(cle, valeur);
            etat.delete('page');
            clearTimeout(minuterie);
            minuterie = setTimeout(charger, delai);
        }

        // Champs texte : application à la frappe (avec un léger délai).
        page.querySelectorAll('input[data-f]').forEach(el => {
            el.addEventListener('input', () => poser(el.dataset.f, el.value.trim(), 350));
            el.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); poser(el.dataset.f, el.value.trim(), 0); } });
        });
        // Listes : application immédiate.
        page.querySelectorAll('select[data-f]').forEach(el => {
            el.addEventListener('change', () => poser(el.dataset.f, el.value, 0));
        });
        // Poste de trésorerie.
        page.querySelectorAll('.el-seg button').forEach(btn => {
            btn.addEventListener('click', () => {
                page.querySelectorAll('.el-seg button').forEach(b => b.classList.toggle('on', b === btn));
                poser('etat_poste', btn.dataset.poste, 0);
            });
        });
        // Réinitialiser.
        document.getElementById('elReset').addEventListener('click', () => {
            [...etat.keys()].forEach(k => { if (k !== 'par_page') etat.delete(k); });
            page.querySelectorAll('input[data-f]').forEach(el => el.value = '');
            page.querySelectorAll('#elFiltres select[data-f]').forEach(el => el.value = '');
            page.querySelectorAll('.el-seg button').forEach(b => b.classList.toggle('on', b.dataset.poste === ''));
            clearTimeout(minuterie);
            charger();
        });
        // Filtres venus d'un hub : retrait d'un clic.
        zones.contexte.addEventListener('click', e => {
            const b = e.target.closest('[data-retirer]');
            if (!b) return;
            etat.delete(b.dataset.retirer);
            etat.delete('page');
            charger();
        });
        // Pagination.
        zones.pied.addEventListener('click', e => {
            const a = e.target.closest('a[data-page]');
            if (!a) return;
            e.preventDefault();
            if (a.classList.contains('off') || a.classList.contains('on')) return;
            etat.set('page', a.dataset.page);
            charger({ push: true });
        });
        window.addEventListener('popstate', () => window.location.reload());

        // La grille occupe toute la hauteur restante de la fenêtre.
        function ajusterHauteur() {
            // La mise en page applique un zoom sur <html> : on raisonne en pixels CSS.
            const zoom = parseFloat(getComputedStyle(document.documentElement).zoom) || 1;
            const haut = scroll.getBoundingClientRect().top + window.scrollY;
            const pied = scroll.nextElementSibling ? scroll.nextElementSibling.offsetHeight : 0;
            const dispo = (window.innerHeight - haut) / zoom - pied - 14;
            scroll.style.maxHeight = Math.max(320, dispo) + 'px';
        }
        ajusterHauteur();
        window.addEventListener('resize', ajusterHauteur);
        window.addEventListener('load', () => { ajusterHauteur(); setTimeout(ajusterHauteur, 250); });
        if (window.ResizeObserver) new ResizeObserver(ajusterHauteur).observe(document.getElementById('elFiltres'));

        window.rechargerListeEcritures = charger;
    })();

    window.confirmDeleteAll = function () {
        Swal.fire({
            title: 'Suppression totale',
            text: "Toutes les écritures de l'exercice en cours seront supprimées. Cette action est irréversible.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Oui, tout supprimer',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (!result.isConfirmed) return;
            fetch('{{ route("ecriture.delete_all") }}', {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) Swal.fire('Supprimé', data.message, 'success').then(() => window.location.reload());
                    else Swal.fire('Erreur', data.message, 'error');
                });
        });
    };

    window.confirmDeleteBySaisie = function (nSaisie) {
        Swal.fire({
            title: 'Supprimer la pièce ?',
            text: 'Toutes les lignes de la saisie n° ' + nSaisie + ' seront supprimées.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Supprimer',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (!result.isConfirmed) return;
            fetch(`{{ url('ecritures/saisie') }}/${encodeURIComponent(nSaisie)}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        window.FlowToast ? FlowToast.success(data.message) : null;
                        window.rechargerListeEcritures();
                    } else {
                        Swal.fire('Erreur', data.message || 'Suppression impossible.', 'error');
                    }
                })
                .catch(() => Swal.fire('Erreur', 'Une erreur est survenue lors de la suppression.', 'error'));
        });
    };

    window.voirVentilations = function (id, nSaisie) {
        const dataElement = document.getElementById('vent-data-' + id);
        if (!dataElement) return;
        const ventilations = JSON.parse(dataElement.textContent);
        const body = document.getElementById('ventilations_details_body');
        document.getElementById('detail_n_saisie_label').textContent = 'Écriture n° ' + nSaisie;
        const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        body.innerHTML = ventilations.length === 0
            ? '<tr><td colspan="4" class="text-center text-muted py-4">Aucune donnée de ventilation trouvée.</td></tr>'
            : ventilations.map(v => `<tr><td class="fw-semibold">${esc(v.axe)}</td><td>${esc(v.section)}</td><td class="text-end text-primary fw-bold">${esc(v.pourcentage)}</td><td class="text-end fw-bold">${esc(v.montant)}</td></tr>`).join('');
        new bootstrap.Modal(document.getElementById('modalDetailsAnalytique')).show();
    };

    const syscohadaOptions = {
        '': 'Aucun (Non spécifié)',
        'INV_ACQ': 'INV - Acquisition d\'immobilisations',
        'INV_CES': 'INV - Cession d\'immobilisations',
        'FIN_EMP': 'FIN - Emprunt (Encaissement)',
        'FIN_RMB': 'FIN - Remboursement d\'emprunt',
        'FIN_DIV': 'FIN - Dividendes versés',
        'FIN_CAP': 'FIN - Augmentation de capital',
        'FIN_SUB': 'FIN - Subvention d\'investissement'
    };

    function getSyscohadaOptionsHtml(selected = '') {
        return Object.entries(syscohadaOptions).map(([key, label]) => 
            `<option value="${key}" ${key === selected ? 'selected' : ''}>${label}</option>`
        ).join('');
    }

    window.quickEditPoste = function(ecritureId, posteId, currentName = '', currentCategoryId = '', currentSyscohadaId = '') {
        const categories = @json($treasury_categories ?? []);
        const categoryOptions = categories.map(c => `<option value="${c.id}" data-name="${c.name}">${c.name}</option>`).join('');
        const syscohadaOptionsHtml = getSyscohadaOptionsHtml(currentSyscohadaId);
        
        Swal.fire({
            title: 'Modifier le poste de trésorerie',
            html: `
                <div class="mb-3 text-start">
                    <label class="form-label">Nom du poste</label>
                    <input type="text" id="swal_poste_name" class="form-control" placeholder="Ex: Caisse Menue Dépense">
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label">Catégorie</label>
                    <select id="swal_poste_category" class="form-select" onchange="toggleSyscohadaVisibility('swal_poste_category', 'swal_syscohada_container')">
                        <option value="">Sélectionner une catégorie...</option>
                        ${categoryOptions}
                    </select>
                </div>
                <div id="swal_syscohada_container" class="mb-3 text-start" style="display: none;">
                    <label class="form-label">Flux SYSCOHADA (TFT)</label>
                    <div class="form-text text-muted mb-1 text-xs">Obligatoire pour Inv/Fin, ignoré pour Opérationnel</div>
                    <select id="swal_poste_syscohada" class="form-select">
                        ${syscohadaOptionsHtml}
                    </select>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Enregistrer',
            cancelButtonText: 'Annuler',
            didOpen: () => {
                const nameInput = document.getElementById('swal_poste_name');
                const catSelect = document.getElementById('swal_poste_category');
                const sysSelect = document.getElementById('swal_poste_syscohada');
                
                if (nameInput) nameInput.value = currentName;
                if (catSelect) catSelect.value = currentCategoryId;
                if (sysSelect) sysSelect.value = currentSyscohadaId;

                // Trigger visibility check for pre-selected category if editing
                toggleSyscohadaVisibility('swal_poste_category', 'swal_syscohada_container');
            },
            preConfirm: () => {
                const name = document.getElementById('swal_poste_name').value;
                const category_id = document.getElementById('swal_poste_category').value;
                const syscohada_line_id = document.getElementById('swal_poste_syscohada').value;
                if (!name || !category_id) {
                    Swal.showValidationMessage('Veuillez remplir le nom et la catégorie');
                    return false;
                }
                return { name, category_id, syscohada_line_id };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                saveQuickPoste(ecritureId, result.value.name, result.value.category_id, result.value.syscohada_line_id);
            }
        });
    };

    window.quickCreatePoste = function(ecritureId, compteTresorerieId, defaultName = '') {
        const categories = @json($treasury_categories ?? []);
        const categoryOptions = categories.map(c => `<option value="${c.id}" data-name="${c.name}">${c.name}</option>`).join('');
        const syscohadaOptionsHtml = getSyscohadaOptionsHtml();

        Swal.fire({
            title: 'Nouveau poste de trésorerie',
            html: `
                <div class="mb-3 text-start">
                    <label class="form-label">Nom du poste</label>
                    <input type="text" id="swal_poste_name" class="form-control" placeholder="Ex: Caisse Menue Dépense">
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label">Catégorie</label>
                    <select id="swal_poste_category" class="form-select" onchange="toggleSyscohadaVisibility('swal_poste_category', 'swal_syscohada_container')">
                        <option value="">Sélectionner une catégorie...</option>
                        ${categoryOptions}
                    </select>
                </div>
                <div id="swal_syscohada_container" class="mb-3 text-start" style="display: none;">
                    <label class="form-label">Flux SYSCOHADA (TFT)</label>
                     <div class="form-text text-muted mb-1 text-xs">Obligatoire pour Inv/Fin, ignoré pour Opérationnel</div>
                    <select id="swal_poste_syscohada" class="form-select">
                        ${syscohadaOptionsHtml}
                    </select>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Créer et Assigner',
            cancelButtonText: 'Annuler',
            didOpen: () => {
                const nameInput = document.getElementById('swal_poste_name');
                if (nameInput) nameInput.value = defaultName;
            },
            preConfirm: () => {
                const name = document.getElementById('swal_poste_name').value;
                const category_id = document.getElementById('swal_poste_category').value;
                const syscohada_line_id = document.getElementById('swal_poste_syscohada').value;
                if (!name || !category_id) {
                    Swal.showValidationMessage('Veuillez remplir le nom et la catégorie');
                    return false;
                }
                return { name, category_id, syscohada_line_id };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                saveQuickPoste(ecritureId, result.value.name, result.value.category_id, result.value.syscohada_line_id);
            }
        });
    };

    window.toggleSyscohadaVisibility = function(selectId, containerId) {
        const select = document.getElementById(selectId);
        const container = document.getElementById(containerId);
        if (!select || !container) return;
        
        const selectedOption = select.options[select.selectedIndex];
        const categoryName = selectedOption ? selectedOption.getAttribute('data-name') : '';
        
        if (categoryName && (categoryName.includes('II.') || categoryName.includes('III.'))) {
            container.style.display = 'block';
        } else {
            container.style.display = 'none';
            // Optionally clear the syscohada field if not applicable
            const sysSelect = document.getElementById('swal_poste_syscohada');
            if (sysSelect) sysSelect.value = '';
        }
    };

    function saveQuickPoste(ecritureId, name, categoryId, syscohadaLineId) {
        fetch('{{ route("postetresorerie.store_quick") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                ecriture_id: ecritureId,
                name: name,
                category_id: categoryId,
                syscohada_line_id: syscohadaLineId
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire({ icon: 'success', title: 'Succès !', text: data.message, timer: 1500, showConfirmButton: false });
                
                // Mise à jour de la cellule sans recharger la liste
                const td = document.querySelector(`.td-poste-treso[data-ecriture-id="${ecritureId}"]`);
                if (td) {
                    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                    td.innerHTML = `
                        <div class="el-poste">
                            <span class="el-tag">${esc(data.name)} · ${esc(data.category_name)}</span>
                            <button type="button" class="el-mini" title="Modifier le poste">
                                <i class="bx bx-edit-alt"></i>
                            </button>
                        </div>
                    `;
                    td.querySelector('.el-mini').addEventListener('click', () =>
                        window.quickEditPoste(ecritureId, data.id, String(data.name ?? ''), data.category_id ?? '', data.syscohada_line_id || ''));
                }
            } else {
                throw new Error(data.error || 'Erreur lors de la sauvegarde');
            }
        })
        .catch(err => {
            console.error('Erreur:', err);
            Swal.fire({ icon: 'error', title: 'Oups...', text: err.message });
        });
    }

</script>
