{{--
    Ce que partagent la balance et le grand livre analytiques : les styles de
    la page (ceux de la balance générale), la fenêtre d'aperçu et son script.

    Variables : $apercuUrl (route d'aperçu), $titreApercu
--}}
<style>
    .premium-modal-content{background:rgba(255,255,255,.98);border-radius:20px;box-shadow:0 20px 30px -10px rgba(0,0,0,.1);font-family:'Plus Jakarta Sans',sans-serif!important;max-width:400px;margin:auto;padding:1.25rem!important}
    .premium-modal-content-wide{background:rgba(255,255,255,.98);border-radius:20px;box-shadow:0 20px 30px -10px rgba(0,0,0,.1);font-family:'Plus Jakarta Sans',sans-serif!important;max-width:90%;margin:auto}
    .input-field-premium{transition:all .2s ease;border:2px solid #f1f5f9!important;background-color:#f8fafc!important;border-radius:12px!important;padding:.75rem 1rem!important;font-size:.8rem!important;font-weight:600!important;color:#0f172a!important;width:100%}
    .input-field-premium:focus{border-color:#1e40af!important;background-color:#fff!important;outline:none!important}
    .input-field-premium:disabled{opacity:.45}
    .text-blue-gradient-premium{background:linear-gradient(to right,#1e40af,#3b82f6);-webkit-background-clip:text;-webkit-text-fill-color:transparent;font-weight:800}
    .input-label-premium{font-size:.7rem!important;font-weight:800!important;color:#64748b!important;text-transform:uppercase!important;letter-spacing:.05em!important;margin-bottom:.35rem!important;display:block!important}
    .btn-save-premium{padding:.75rem 1rem!important;border-radius:12px!important;background-color:#1e40af!important;color:#fff!important;font-weight:800!important;font-size:.7rem!important;text-transform:uppercase!important;letter-spacing:.05em!important;border:none!important;width:100%}
    .btn-save-premium:hover{background-color:#1e3a8a!important}
    .btn-cancel-premium{padding:.75rem 1rem!important;border-radius:12px!important;color:#94a3b8!important;font-weight:700!important;font-size:.7rem!important;text-transform:uppercase!important;border:none!important;background:transparent!important;width:100%}
    .glass-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 10px 25px -5px rgba(0,0,0,.05)}
    .btn-action{transition:all .2s cubic-bezier(.4,0,.2,1)}
    .btn-action:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(30,64,175,.2)}
    .table-row:hover{background-color:#f1f5f9}
    .table-premium thead th{background:#f8fafc;border-bottom:1px solid #e2e8f0;padding:1.25rem 2rem!important;font-size:.8rem!important;font-weight:700!important;color:#64748b!important;text-transform:uppercase!important;letter-spacing:.05em!important;position:sticky;top:0;z-index:2}
    .table-premium tbody td{padding:1.1rem 2rem!important;vertical-align:middle!important}
    .scrollable-table-wrap{overflow:auto;max-height:65vh;border-radius:0 0 16px 16px}
    .bloc-param{border-radius:16px;background:#f8fafc}
    .bloc-ic{width:40px;height:40px;background:linear-gradient(135deg,#3b82f6 0%,#60a5fa 100%);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px}
    .bascule{display:inline-flex;align-items:center;gap:.45rem;font-size:.68rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.06em;cursor:pointer;margin:0}
    .bascule input{width:2.1em;height:1.1em}

    /* ── Aperçu à l'écran ── */
    #modalApercu .modal-dialog{max-width:min(1280px,96vw)!important;width:min(1280px,96vw)!important}
    #modalApercu .modal-content{border-radius:20px;border:0;font-family:'Plus Jakarta Sans',sans-serif;max-width:none!important;width:100%!important}
    .ab-table td,.ab-table th{white-space:nowrap}
    .ab-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem;margin-bottom:1rem}
    .ab-kpi{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:.85rem 1rem;display:flex;flex-direction:column}
    .ab-kpi span{font-size:.68rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em}
    .ab-kpi strong{font-size:1.35rem;font-weight:800;color:#0f172a;margin-top:.2rem;font-variant-numeric:tabular-nums}
    .ab-kpi em{font-style:normal;font-size:.72rem;color:#94a3b8}
    .ab-pos{color:#047857!important}.ab-neg{color:#b91c1c!important}
    .ab-outils{display:flex;gap:.5rem;align-items:center;margin-bottom:.6rem}
    .ab-lien{border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:.4rem .75rem;font-size:.75rem;font-weight:700;color:#334155}
    .ab-recherche{margin-left:auto;border:2px solid #f1f5f9;background:#f8fafc;border-radius:10px;padding:.45rem .8rem;font-size:.8rem;width:300px}
    .ab-table-wrap{max-height:58vh;overflow:auto;border:1px solid #e2e8f0;border-radius:14px}
    .ab-table{width:100%;border-collapse:collapse;font-size:.8rem}
    .ab-table thead th{position:sticky;top:0;z-index:2;background:#1e40af;color:#fff;font-weight:700;padding:.55rem .75rem;border:1px solid #2747b8;text-align:right;font-size:.72rem;text-transform:uppercase;letter-spacing:.04em}
    .ab-table thead tr.ab-sous th{top:31px;background:#eef2ff;color:#1e40af}
    .ab-table td{padding:.5rem .75rem;border:1px solid #eef1f6;text-align:right;font-variant-numeric:tabular-nums;color:#334155}
    .ab-table .ab-l{text-align:left}
    .ab-axe td{background:#eef2ff;color:#1e3a8a;font-weight:800;text-align:left;text-transform:uppercase;font-size:.72rem;letter-spacing:.05em}
    .ab-section{cursor:pointer}
    .ab-section td{background:#f8faff;font-weight:700;color:#1e3a8a}
    .ab-section:hover td{background:#eef2ff}
    .ab-chev{transition:transform .15s;margin-right:.25rem;vertical-align:-2px}
    .ab-section.ouvert .ab-chev{transform:rotate(90deg)}
    .ab-compte{display:none}.ab-compte.visible{display:table-row}
    .ab-compte td:first-child{padding-left:2.1rem}
    .ab-mvt td{font-size:.72rem;font-style:italic;color:#64748b;background:#fbfcfe}.ab-mvt td:first-child{padding-left:3.4rem}
    .ab-code{font-family:ui-monospace,Menlo,monospace;font-weight:800}
    .ab-num{font-family:ui-monospace,Menlo,monospace;color:#1e40af;font-weight:600}
    .ab-pastille{display:inline-block;margin-left:.4rem;padding:1px 8px;border-radius:999px;background:#e0e7ff;color:#3730a3;font-size:.65rem;font-weight:700}
    .ab-sous-total td{background:#f1f5f9;font-weight:800}
    .ab-total td{background:#0f172a;color:#fff;font-weight:800;position:sticky;bottom:0}
    .ab-barre{display:inline-block;width:80px;height:7px;border-radius:4px;background:#e2e8f0;position:relative;vertical-align:middle}
    .ab-barre i{position:absolute;left:0;top:0;bottom:0;border-radius:4px;background:#2563eb}
    .ab-vide{text-align:center!important;color:#94a3b8;padding:2.5rem!important}
</style>

<div class="modal fade" id="modalApercu" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="d-flex align-items-center gap-3 px-4 pt-4 pb-2">
                <div class="bloc-ic" style="width:44px;height:44px;background:linear-gradient(135deg,#1e40af 0%,#3b82f6 100%)"><i class="bx bx-table"></i></div>
                <div>
                    <h5 class="mb-0" style="font-weight:800;color:#0f172a">{!! $titreApercu !!}</h5>
                    <small class="text-slate-500" id="apercuSousTitre">Aperçu à l'écran — rien n'est encore enregistré</small>
                </div>
                <div class="ms-auto d-flex gap-2">
                    <button type="button" class="btn-action px-4 py-2 bg-white border border-slate-200 rounded-xl text-slate-700 font-semibold text-sm" id="apercuRetour"><i class="bx bx-slider-alt me-1"></i>Modifier la sélection</button>
                    <button type="button" class="btn-action px-4 py-2 bg-blue-700 text-white rounded-xl font-semibold text-sm border-0" id="apercuGenerer"><i class="bx bx-download me-1"></i>Générer le fichier</button>
                    <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
            </div>
            <div class="modal-body px-4 pb-4" id="apercuCorps"></div>
        </div>
    </div>
</div>

<script>
(function () {
    const URL_APERCU = @json($apercuUrl);
    const jeton = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

    window.abBasculer = function (ligne) {
        ligne.classList.toggle('ouvert');
        document.querySelectorAll('.' + ligne.dataset.cible)
            .forEach(l => l.classList.toggle('visible', ligne.classList.contains('ouvert')));
    };
    window.abToutDeplier = function (ouvrir) {
        document.querySelectorAll('#apercuCorps .ab-section').forEach(l => {
            l.classList.toggle('ouvert', ouvrir);
            document.querySelectorAll('.' + l.dataset.cible).forEach(c => c.classList.toggle('visible', ouvrir));
        });
    };
    window.abRechercher = function (texte) {
        texte = texte.trim().toLowerCase();
        document.querySelectorAll('#apercuCorps .ab-section').forEach(sec => {
            const comptes = document.querySelectorAll('.' + sec.dataset.cible);
            let trouve = !texte || sec.dataset.texte.includes(texte);
            comptes.forEach(c => {
                const ok = !texte || c.dataset.texte.includes(texte) || sec.dataset.texte.includes(texte);
                c.classList.toggle('visible', !!texte && ok || (!texte && sec.classList.contains('ouvert')));
                if (ok) trouve = true;
            });
            sec.style.display = trouve ? '' : 'none';
        });
    };

    let formulaireCourant = null;

    /** Ouvre l'aperçu pour les paramètres donnés (FormData). */
    window.abOuvrirApercu = function (donnees, formulaire) {
        formulaireCourant = formulaire || null;
        document.getElementById('apercuRetour').style.display = formulaire ? '' : 'none';
        document.getElementById('apercuGenerer').style.display = formulaire ? '' : 'none';
        const corps = document.getElementById('apercuCorps');
        corps.innerHTML = '<div class="text-center py-5 text-slate-400"><span class="spinner-border spinner-border-sm me-2"></span>Calcul en cours…</div>';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalApercu')).show();

        fetch(URL_APERCU, { method: 'POST', headers: { 'X-CSRF-TOKEN': jeton, 'Accept': 'text/html' }, body: donnees })
            .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
            .then(html => { corps.innerHTML = html; abToutDeplier(document.querySelectorAll('#apercuCorps .ab-section').length <= 3); })
            .catch(e => { corps.innerHTML = '<div class="alert alert-danger">Impossible de calculer l\'aperçu (' + e.message + ').</div>'; });
    };

    document.getElementById('apercuRetour').addEventListener('click', function () {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalApercu')).hide();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCenterCreate')).show();
    });
    document.getElementById('apercuGenerer').addEventListener('click', function () {
        if (formulaireCourant) formulaireCourant.requestSubmit ? formulaireCourant.requestSubmit() : formulaireCourant.submit();
    });

    /** Consulter un rapport déjà enregistré : on recalcule avec ses paramètres. */
    document.addEventListener('click', function (e) {
        const bouton = e.target.closest('[data-consulter]');
        if (!bouton) return;
        const donnees = new FormData();
        Object.entries(JSON.parse(bouton.dataset.consulter)).forEach(([k, v]) => { if (v !== null && v !== false) donnees.append(k, v === true ? 1 : v); });
        abOuvrirApercu(donnees, null);
    });

    /** Les bascules « Tous / Toutes / Toute la période » désactivent leurs champs. */
    window.abLierBascule = function (idCase, idsChamps) {
        const c = document.getElementById(idCase);
        if (!c) return;
        const appliquer = () => idsChamps.forEach(id => { const f = document.getElementById(id); if (f) f.disabled = c.checked; });
        c.addEventListener('change', appliquer);
        appliquer();
    };
})();
</script>
