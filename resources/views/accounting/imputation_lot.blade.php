<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">
@include('components.head')
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Imputation des <span class="text-blue-600">factures par lot</span>'])
            <div class="content-wrapper">
<style>
    .content-wrapper .ilot { margin:0 20px 24px; width:auto !important; max-width:none !important; }
    .content-wrapper .ilot * { box-sizing:border-box; }
    .ilot-carte { background:#fff; border:1px solid #e5eaf3; border-radius:16px; box-shadow:0 6px 20px rgba(20,48,90,.05); padding:20px; margin-bottom:16px; }
    .ilot-entete { display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end; justify-content:space-between; }
    .ilot-entete h2 { margin:0; font-size:18px; font-weight:700; color:#0f172a; }
    .ilot-entete p { margin:4px 0 0; color:#64748b; font-size:13px; }
    .ilot-reglages { display:flex; flex-wrap:wrap; gap:12px; }
    .content-wrapper .ilot-reglages > * { width:auto !important; }
    .ilot-champ label { display:block; font-size:11px; font-weight:600; color:#475569; text-transform:uppercase; letter-spacing:.03em; margin-bottom:4px; }
    .ilot-champ select { min-width:190px; height:38px; border:1px solid #cbd5e1; border-radius:10px; padding:0 10px; font-size:13px; background:#fff; }
    .ilot-depot { margin-top:16px; border:2px dashed #bfdbfe; background:#f5f9ff; border-radius:14px; padding:26px; text-align:center; cursor:pointer; transition:.15s; }
    .ilot-depot:hover, .ilot-depot.survol { border-color:#2563eb; background:#eef4ff; }
    .ilot-depot i { font-size:28px; color:#2563eb; }
    .ilot-depot strong { display:block; margin-top:8px; color:#1e3a8a; }
    .ilot-depot span { font-size:12px; color:#64748b; }
    .ilot-barre { display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; margin:4px 0 12px; }
    .content-wrapper .ilot-barre > * { width:auto !important; }
    .ilot-compteurs { display:flex; gap:8px; flex-wrap:wrap; font-size:12px; }
    .ilot-compteurs b { padding:4px 10px; border-radius:999px; background:#eef2ff; color:#1e40af; font-weight:600; }
    .ilot-btn { border:0; border-radius:10px; padding:9px 16px; font-size:13px; font-weight:600; cursor:pointer; display:inline-flex; gap:6px; align-items:center; }
    .ilot-btn:disabled { opacity:.5; cursor:not-allowed; }
    .ilot-btn-p { background:#1e40af; color:#fff; } .ilot-btn-p:hover:not(:disabled) { background:#2563eb; }
    .ilot-btn-s { background:#fff; color:#334155; border:1px solid #cbd5e1; }
    .ilot-btn-v { background:#16a34a; color:#fff; }
    .ilot-facture { padding:0; overflow:hidden; }
    .ilot-facture-tete { display:flex; gap:12px; align-items:center; padding:14px 18px; border-bottom:1px solid #eef2f7; background:#fafcff; }
    .content-wrapper .ilot-facture-tete > * { width:auto !important; }
    .ilot-facture-tete .nom { font-weight:600; color:#0f172a; flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .ilot-statut { font-size:11px; font-weight:700; padding:4px 10px; border-radius:999px; white-space:nowrap; }
    .s-attente { background:#f1f5f9; color:#475569; } .s-lecture { background:#e0ecff; color:#1d4ed8; }
    .s-verifier { background:#fef3c7; color:#92400e; } .s-erreur { background:#fee2e2; color:#b91c1c; }
    .s-ok { background:#dcfce7; color:#166534; } .s-ecartee { background:#f1f5f9; color:#94a3b8; }
    .ilot-corps { padding:14px 18px; }
    .ilot-resume { font-size:13px; color:#475569; margin-bottom:10px; display:flex; flex-wrap:wrap; gap:14px; }
    .ilot-paye { color:#166534; font-weight:600; }
    .ilot-piece { border:1px solid #e5eaf3; border-radius:12px; margin-bottom:12px; overflow:hidden; }
    .ilot-piece-tete { display:flex; flex-wrap:wrap; gap:10px; align-items:center; padding:10px 12px; background:#f5f7fb; font-size:12px; }
    .content-wrapper .ilot-piece-tete > * { width:auto !important; }
    .ilot-piece-tete .titre { font-weight:700; color:#1e40af; margin-right:auto; }
    .ilot-piece input, .ilot-piece select { border:1px solid #d6dde8; border-radius:8px; padding:5px 8px; font-size:12px; background:#fff; width:100%; }
    .ilot-piece-tete input, .ilot-piece-tete select { width:auto; }
    .ilot-piece table { width:100%; border-collapse:collapse; font-size:12px; }
    .ilot-piece th { text-align:left; font-size:10.5px; text-transform:uppercase; color:#64748b; padding:8px 8px; border-bottom:1px solid #eef2f7; }
    .ilot-piece td { padding:5px 8px; border-bottom:1px solid #f1f5f9; }
    .ilot-piece td.num input { text-align:right; }
    .ilot-piece tfoot td { font-weight:700; background:#fafcff; }
    .ilot-piece .ecart { color:#b91c1c; }
    .ilot-erreurs { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:10px; padding:10px 14px; font-size:12.5px; margin-bottom:10px; }
    .ilot-erreurs ul { margin:4px 0 0 16px; padding:0; }
    .ilot-actions { display:flex; gap:8px; justify-content:flex-end; }
    .content-wrapper .ilot-actions > * { width:auto !important; }
    .ilot-vide { text-align:center; color:#94a3b8; padding:30px; font-size:13px; }
</style>

<div class="ilot">
    <div class="ilot-carte">
        <div class="ilot-entete">
            <div>
                <h2><i class="fa-solid fa-layer-group text-primary"></i> Imputation des factures par lot</h2>
                <p>Déposez plusieurs factures : l'IA propose l'écriture de chaque facture et, si elle est payée, l'écriture de règlement. Vérifiez puis validez : rien n'est enregistré sans vous.</p>
                <p>Exercice : <b>{{ $exercice ? ($exercice->intitule ?: \Carbon\Carbon::parse($exercice->date_debut)->format('Y')) : 'aucun exercice ouvert' }}</b></p>
            </div>
            <div class="ilot-reglages">
                <div class="ilot-champ">
                    <label for="ilotJournal">Journal des factures</label>
                    <select id="ilotJournal">
                        <option value="">Choisi par l'IA</option>
                        @foreach($journaux as $j)<option value="{{ $j->code_journal }}">{{ $j->code_journal }} — {{ $j->intitule }}</option>@endforeach
                    </select>
                </div>
                <div class="ilot-champ">
                    <label for="ilotJournalReg">Journal de règlement</label>
                    <select id="ilotJournalReg">
                        <option value="">— À choisir —</option>
                        @foreach($journaux as $j)<option value="{{ $j->code_journal }}" @selected($j->code_journal === $journalReglement)>{{ $j->code_journal }} — {{ $j->intitule }}</option>@endforeach
                    </select>
                </div>
                <div class="ilot-champ">
                    <label for="ilotCompteReg">Compte de trésorerie</label>
                    <select id="ilotCompteReg">
                        <option value="">— À choisir —</option>
                        @foreach($comptesTresorerie as $c)<option value="{{ $c->numero_de_compte }}">{{ $c->numero_de_compte }} — {{ $c->intitule }}</option>@endforeach
                    </select>
                </div>
            </div>
        </div>
        <label class="ilot-depot" id="ilotDepot">
            <i class="fa-solid fa-cloud-arrow-up"></i>
            <strong>Cliquer ou glisser les factures ici</strong>
            <span>PDF, JPG ou PNG — 10 Mo maximum par fichier</span>
            <input type="file" id="ilotFichiers" accept=".pdf,.jpg,.jpeg,.png" multiple hidden>
        </label>
    </div>

    <div class="ilot-barre">
        <div class="ilot-compteurs" id="ilotCompteurs"></div>
        <button type="button" class="ilot-btn ilot-btn-v" id="ilotToutValider" disabled><i class="fa-solid fa-check-double"></i> Valider toutes les factures prêtes</button>
    </div>
    <div id="ilotListe"><div class="ilot-carte ilot-vide">Aucune facture déposée pour le moment.</div></div>
</div>

<script>
(function () {
    const CSRF = '{{ csrf_token() }}';
    const URL_LECTURE = @json(route('ia.traiter'));
    const URL_PREPARER = @json(route('ecriture.bulk-scan.preparer'));
    const URL_ENREGISTRER = @json(route('ecriture.bulk-scan.enregistrer'));
    const LIBELLES = { attente: 'En attente', lecture: 'Lecture IA…', verifier: 'À vérifier', erreur: 'Erreur', ok: 'Enregistrée', ecartee: 'Écartée' };
    const factures = [];
    let enCours = false;
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (n) => (Number(n) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 2 });

    const depot = $('ilotDepot');
    $('ilotFichiers').addEventListener('change', e => { ajouter(e.target.files); e.target.value = ''; });
    depot.addEventListener('dragover', e => { e.preventDefault(); depot.classList.add('survol'); });
    depot.addEventListener('dragleave', () => depot.classList.remove('survol'));
    depot.addEventListener('drop', e => { e.preventDefault(); depot.classList.remove('survol'); ajouter(e.dataTransfer.files); });
    $('ilotToutValider').addEventListener('click', async () => {
        for (const f of factures.filter(f => f.statut === 'verifier' && !f.erreurs.length)) { await valider(f); }
    });

    function ajouter(fichiers) {
        [...fichiers].forEach(fichier => {
            if (!/\.(pdf|jpe?g|png)$/i.test(fichier.name)) return;
            factures.push({ id: factures.length, fichier, statut: fichier.size > 10 * 1024 * 1024 ? 'erreur' : 'attente',
                message: fichier.size > 10 * 1024 * 1024 ? 'Fichier trop volumineux (10 Mo maximum).' : '', pieces: [], proposees: [], erreurs: [], donnees: null });
        });
        rendre();
        traiterFile();
    }

    async function traiterFile() {
        if (enCours) return;
        enCours = true;
        let f;
        while ((f = factures.find(x => x.statut === 'attente'))) {
            f.statut = 'lecture'; rendre();
            await lire(f);
            rendre();
        }
        enCours = false;
    }

    async function lire(f) {
        const fd = new FormData();
        fd.append('facture', f.fichier);
        fd.append('usage', 'scan_lot');
        if ($('ilotJournal').value) fd.append('journal_code', $('ilotJournal').value);
        try {
            const r = await fetch(URL_LECTURE, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, body: fd });
            const j = await r.json().catch(() => ({}));
            if (!r.ok || !j.success) { f.statut = 'erreur'; f.message = j.error || j.message || 'Lecture impossible.'; return; }
            f.donnees = j.data; f.iaLogId = j.ia_log_id || null;
            await preparer(f);
        } catch (e) {
            f.statut = 'erreur'; f.message = 'Connexion interrompue. Vérifiez votre réseau puis redéposez la facture.';
        }
    }

    async function preparer(f) {
        const r = await fetch(URL_PREPARER, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ donnees: f.donnees, journal: $('ilotJournal').value, journal_reglement: $('ilotJournalReg').value, compte_reglement: $('ilotCompteReg').value }) });
        const j = await r.json().catch(() => ({}));
        if (!r.ok || !j.success) { f.statut = 'erreur'; f.message = j.message || 'Préparation impossible.'; return; }
        f.pieces = j.pieces; f.proposees = JSON.parse(JSON.stringify(j.pieces)); f.erreurs = j.erreurs || []; f.statut = 'verifier';
    }

    async function valider(f) {
        lireSaisie(f);
        const r = await fetch(URL_ENREGISTRER, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ pieces: f.pieces, proposees: f.proposees, ia_log_id: f.iaLogId }) });
        const j = await r.json().catch(() => ({}));
        if (r.ok && j.success) { f.statut = 'ok'; f.message = 'Enregistrée : ' + (j.n_saisie || []).join(', '); f.erreurs = []; }
        else { f.erreurs = j.erreurs || [j.message || "L'enregistrement a échoué."]; }
        rendre();
    }

    function lireSaisie(f) {
        const carte = document.querySelector(`[data-facture="${f.id}"]`);
        if (!carte) return;
        carte.querySelectorAll('[data-champ]').forEach(el => {
            const [p, l, champ] = el.dataset.champ.split('.');
            const cible = l === 'x' ? f.pieces[p] : f.pieces[p].lignes[l];
            cible[champ] = (champ === 'debit' || champ === 'credit') ? (parseFloat(String(el.value).replace(/\s/g, '').replace(',', '.')) || 0) : el.value;
        });
    }

    function totaux(piece) {
        return piece.lignes.reduce((t, l) => ({ d: t.d + (+l.debit || 0), c: t.c + (+l.credit || 0) }), { d: 0, c: 0 });
    }

    function rendrePiece(f, piece, p) {
        const t = totaux(piece);
        const verrou = f.statut === 'ok' ? 'disabled' : '';
        const lignes = piece.lignes.map((l, i) => `<tr>
            <td><input ${verrou} data-champ="${p}.${i}.compte" value="${esc(l.compte)}"></td>
            <td><input ${verrou} data-champ="${p}.${i}.tiers" value="${esc(l.tiers || '')}" placeholder="—"></td>
            <td><input ${verrou} data-champ="${p}.${i}.libelle" value="${esc(l.libelle)}"></td>
            <td class="num"><input ${verrou} data-champ="${p}.${i}.debit" value="${l.debit || ''}"></td>
            <td class="num"><input ${verrou} data-champ="${p}.${i}.credit" value="${l.credit || ''}"></td></tr>`).join('');
        const ecart = Math.abs(t.d - t.c) > 0.01;
        return `<div class="ilot-piece">
            <div class="ilot-piece-tete">
                <span class="titre">${piece.type === 'reglement' ? '<i class="fa-solid fa-money-bill-wave"></i> Écriture de règlement' : '<i class="fa-solid fa-file-invoice"></i> Écriture de facture'}</span>
                Journal <input ${verrou} data-champ="${p}.x.journal" value="${esc(piece.journal)}" size="6">
                Date <input ${verrou} type="date" data-champ="${p}.x.date" value="${esc(piece.date)}">
                Réf. <input ${verrou} data-champ="${p}.x.reference" value="${esc(piece.reference)}" size="14">
            </div>
            <table><thead><tr><th style="width:14%">Compte</th><th style="width:14%">Tiers</th><th>Libellé</th><th style="width:13%;text-align:right">Débit</th><th style="width:13%;text-align:right">Crédit</th></tr></thead>
            <tbody>${lignes}</tbody>
            <tfoot><tr><td colspan="3" class="${ecart ? 'ecart' : ''}">${ecart ? 'Écart : ' + fmt(t.d - t.c) : 'Équilibrée'}</td><td style="text-align:right">${fmt(t.d)}</td><td style="text-align:right">${fmt(t.c)}</td></tr></tfoot></table>
        </div>`;
    }

    function rendreFacture(f) {
        const d = f.donnees || {};
        let corps = '';
        if (f.statut === 'erreur') corps = `<div class="ilot-erreurs">${esc(f.message)}</div>`;
        else if (f.statut === 'lecture' || f.statut === 'attente') corps = `<div class="ilot-vide"><i class="fa-solid fa-spinner fa-spin"></i> ${f.statut === 'lecture' ? "Lecture de la facture par l'IA…" : 'En file d\'attente'}</div>`;
        else if (f.statut !== 'ecartee') {
            const paye = d.paiement && d.paiement.paye;
            corps = `<div class="ilot-resume"><span><b>${esc(d.tiers || 'Tiers inconnu')}</b></span><span>${esc(d.reference || '')}</span>
                <span>TTC : <b>${fmt(d.montant_ttc)}</b> ${esc(d.devise || '')}</span>
                ${paye ? `<span class="ilot-paye"><i class="fa-solid fa-circle-check"></i> Payée${d.paiement.mode ? ' (' + esc(d.paiement.mode) + ')' : ''}</span>` : '<span>Non payée</span>'}
                ${d.analyse ? `<span style="flex-basis:100%;color:#64748b">${esc(d.analyse)}</span>` : ''}</div>`
                + (f.erreurs.length ? `<div class="ilot-erreurs"><b>À corriger avant validation :</b><ul>${f.erreurs.map(e => `<li>${esc(e)}</li>`).join('')}</ul></div>` : '')
                + f.pieces.map((p, i) => rendrePiece(f, p, i)).join('')
                + (f.statut === 'ok' ? `<div class="ilot-actions" style="color:#166534;font-weight:600">${esc(f.message)}</div>`
                    : `<div class="ilot-actions"><button class="ilot-btn ilot-btn-s" data-action="ecarter">Écarter</button>
                       <button class="ilot-btn ilot-btn-s" data-action="controler">Recontrôler</button>
                       <button class="ilot-btn ilot-btn-p" data-action="valider"><i class="fa-solid fa-check"></i> Valider et enregistrer</button></div>`);
        }
        return `<div class="ilot-carte ilot-facture" data-facture="${f.id}">
            <div class="ilot-facture-tete"><i class="fa-regular fa-file-lines text-primary"></i><span class="nom">${esc(f.fichier.name)}</span>
            <span class="ilot-statut s-${f.statut}">${LIBELLES[f.statut]}</span></div>
            ${corps ? `<div class="ilot-corps">${corps}</div>` : ''}</div>`;
    }

    function rendre() {
        const liste = $('ilotListe');
        liste.innerHTML = factures.length ? factures.map(rendreFacture).join('') : '<div class="ilot-carte ilot-vide">Aucune facture déposée pour le moment.</div>';
        const n = (s) => factures.filter(f => f.statut === s).length;
        $('ilotCompteurs').innerHTML = factures.length ? `<b>${factures.length} facture(s)</b><b>${n('verifier')} à vérifier</b><b>${n('ok')} enregistrée(s)</b>${n('erreur') ? `<b style="background:#fee2e2;color:#b91c1c">${n('erreur')} en erreur</b>` : ''}` : '';
        $('ilotToutValider').disabled = !factures.some(f => f.statut === 'verifier' && !f.erreurs.length);
    }

    $('ilotListe').addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        const f = factures[+btn.closest('[data-facture]').dataset.facture];
        if (btn.dataset.action === 'ecarter') { f.statut = 'ecartee'; rendre(); return; }
        btn.disabled = true;
        if (btn.dataset.action === 'valider') { await valider(f); return; }
        // Recontrôler : renvoie la saisie corrigée au contrôle serveur sans enregistrer.
        lireSaisie(f);
        const r = await fetch(URL_PREPARER, { method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ donnees: f.donnees, journal: f.pieces[0].journal, journal_reglement: $('ilotJournalReg').value, compte_reglement: $('ilotCompteReg').value, pieces: f.pieces }) });
        const j = await r.json().catch(() => ({}));
        if (j.pieces) f.pieces = j.pieces;
        f.erreurs = j.erreurs || (j.message ? [j.message] : []); rendre();
    });
})();
</script>
            </div>
        </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
</div>
@include('components.footer')
</body>
</html>
