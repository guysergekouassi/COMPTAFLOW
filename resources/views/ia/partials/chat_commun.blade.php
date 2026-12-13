{{--
    Éléments communs aux pages de chat IA (« Analyse IA Comptable » et « Assistant IA Premium ») :
    rendu Markdown, messages, propositions d'écritures à valider, dictée vocale, envoi par Entrée.
--}}
<style>
    .iac-msg { display:flex; gap:12px; margin:0 0 18px; align-items:flex-start; }
    .iac-msg.iac-user { flex-direction:row-reverse; }
    .iac-avatar { width:34px; height:34px; border-radius:11px; flex:0 0 34px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:14px; font-weight:700; }
    .iac-bulle { max-width:min(820px, 86%); padding:12px 16px; border-radius:16px; font-size:14px; line-height:1.6; color:#1e293b; word-wrap:break-word; }
    .iac-user .iac-bulle { background:#2563eb; color:#fff; border-bottom-right-radius:5px; }
    .iac-assistant .iac-bulle { background:#fff; border:1px solid #e5eaf3; border-bottom-left-radius:5px; box-shadow:0 1px 2px rgba(15,23,42,.04); }
    .iac-assistant .iac-bulle.iac-large { max-width:100%; flex:1; }
    .iac-bulle p { margin:0 0 8px; } .iac-bulle p:last-child { margin-bottom:0; }
    .iac-bulle h3, .iac-bulle h4 { font-size:15px; font-weight:700; margin:10px 0 6px; color:#0f172a; }
    .iac-bulle ul, .iac-bulle ol { margin:4px 0 8px 18px; padding:0; }
    .iac-bulle code { background:#eef2ff; color:#1e40af; padding:1px 5px; border-radius:5px; font-size:12.5px; }
    .iac-user .iac-bulle code { background:rgba(255,255,255,.2); color:#fff; }
    .iac-bulle table.iac-md { border-collapse:collapse; margin:8px 0; font-size:13px; width:auto; }
    .iac-bulle table.iac-md th, .iac-bulle table.iac-md td { border:1px solid #e2e8f0; padding:5px 9px; text-align:left; }
    .iac-bulle table.iac-md th { background:#f1f5f9; font-weight:700; }
    .iac-fichiers { display:flex; flex-wrap:wrap; gap:6px; margin-top:8px; }
    .iac-fichier { display:inline-flex; align-items:center; gap:6px; font-size:12px; padding:3px 9px; border-radius:999px; background:rgba(255,255,255,.18); }
    .iac-assistant .iac-fichier { background:#f1f5f9; color:#475569; }
    .iac-outils { margin-top:8px; font-size:11.5px; color:#64748b; display:flex; flex-wrap:wrap; gap:6px; }
    .iac-outils span { background:#f1f5f9; border-radius:999px; padding:2px 8px; }
    .iac-erreur { display:flex; gap:12px; padding:12px 14px; border-radius:14px; border:1px solid #fecaca; background:#fef2f2; color:#991b1b; font-size:13.5px; max-width:820px; }
    .iac-erreur.iac-avert { border-color:#fde68a; background:#fffbeb; color:#92400e; }
    .iac-erreur strong { display:block; margin-bottom:2px; }
    .iac-erreur i.iac-ico { font-size:18px; margin-top:2px; }
    .iac-saisie-encours { display:inline-flex; gap:4px; padding:6px 2px; }
    .iac-saisie-encours span { width:7px; height:7px; border-radius:50%; background:#94a3b8; animation:iacPulse 1.2s infinite ease-in-out; }
    .iac-saisie-encours span:nth-child(2) { animation-delay:.15s; } .iac-saisie-encours span:nth-child(3) { animation-delay:.3s; }
    @keyframes iacPulse { 0%,80%,100% { opacity:.3; transform:scale(.8);} 40% { opacity:1; transform:scale(1);} }

    /* Propositions */
    .iac-prop { margin-top:12px; border:1px solid #dbe4f3; border-radius:14px; overflow:hidden; background:#fff; }
    .iac-prop-tete { display:flex; align-items:center; gap:10px; padding:10px 14px; background:#eff6ff; border-bottom:1px solid #dbe4f3; font-size:13px; }
    .iac-prop-tete .iac-prop-titre { font-weight:700; color:#1e3a8a; }
    .iac-prop-tete .iac-badge { margin-left:auto; }
    .iac-badge { font-size:11px; font-weight:700; padding:3px 9px; border-radius:999px; }
    .iac-badge.attente { background:#fef3c7; color:#92400e; } .iac-badge.validee { background:#dcfce7; color:#166534; } .iac-badge.rejetee { background:#f1f5f9; color:#64748b; }
    .iac-prop-corps { overflow-x:auto; }
    .iac-prop table { width:100%; border-collapse:collapse; font-size:12.5px; min-width:860px; }
    .iac-prop th { background:#f8fafc; color:#475569; font-weight:700; text-transform:uppercase; font-size:10.5px; letter-spacing:.03em; padding:7px 8px; text-align:left; border-bottom:1px solid #e2e8f0; white-space:nowrap; }
    .iac-prop td { padding:4px 6px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    .iac-prop tr.iac-piece td { background:#f8fafc; font-weight:600; color:#334155; }
    .iac-prop td.num, .iac-prop th.num { text-align:right; }
    .iac-prop input { width:100%; border:1px solid transparent; border-radius:7px; padding:4px 6px; font-size:12.5px; background:transparent; color:#0f172a; }
    .iac-prop input:hover { border-color:#e2e8f0; background:#fff; }
    .iac-prop input:focus { outline:none; border-color:#93c5fd; background:#fff; box-shadow:0 0 0 3px rgba(37,99,235,.12); }
    .iac-prop input.num { text-align:right; }
    .iac-prop input[disabled] { color:#475569; }
    .iac-prop input.iac-modifie { background:#fffbeb; border-color:#fcd34d; }
    .iac-chip { display:inline-block; font-size:11px; background:#ede9fe; color:#5b21b6; border-radius:6px; padding:1px 6px; margin:1px 2px 1px 0; white-space:nowrap; }
    .iac-prop tfoot td { font-weight:700; background:#f8fafc; padding:7px 8px; }
    .iac-prop-pied { display:flex; flex-wrap:wrap; align-items:center; gap:10px; padding:10px 14px; background:#fff; }
    .iac-prop-pied .iac-note { font-size:12px; color:#64748b; flex:1; min-width:200px; }
    .iac-prop-pied .iac-ok { color:#166534; } .iac-prop-pied .iac-ko { color:#b91c1c; }
    .iac-btn { display:inline-flex; align-items:center; gap:7px; border:none; border-radius:10px; padding:8px 14px; font-size:13px; font-weight:700; cursor:pointer; transition:.15s; white-space:nowrap; }
    .iac-btn-valider { background:#16a34a; color:#fff; } .iac-btn-valider:hover { background:#15803d; }
    .iac-btn-danger { background:#dc2626; color:#fff; } .iac-btn-danger:hover { background:#b91c1c; }
    .iac-btn-neutre { background:#f1f5f9; color:#334155; } .iac-btn-neutre:hover { background:#e2e8f0; }
    .iac-btn[disabled] { opacity:.55; cursor:not-allowed; }
    .iac-prop-msg { padding:0 14px 12px; font-size:12.5px; }
    .iac-prop-msg ul { margin:4px 0 0 16px; padding:0; }
    .iac-prop-msg.ko { color:#b91c1c; } .iac-prop-msg.ok { color:#166534; }

    /* Micro (dictée) */
    .iac-micro { position:relative; }
    .iac-micro.iac-ecoute { background:#fee2e2 !important; color:#dc2626 !important; }
    .iac-micro.iac-ecoute::after { content:''; position:absolute; inset:-4px; border-radius:inherit; border:2px solid #f87171; animation:iacOnde 1.3s infinite; }
    @keyframes iacOnde { from { opacity:.9; transform:scale(.95);} to { opacity:0; transform:scale(1.25);} }
</style>

<script>
window.IaChat = (function () {
    const CSRF = '{{ csrf_token() }}';
    const URL_VALIDER = '{{ url('/ia/propositions') }}';
    const URL_ECRITURES = '{{ route('accounting_entry_list') }}';

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const nombre = v => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(v) || 0);
    const lireNombre = s => parseFloat(String(s ?? '').replace(/\s| | /g, '').replace(',', '.')) || 0;

    /** Markdown minimal et sûr (le texte est échappé avant mise en forme). */
    function markdown(texte) {
        const lignes = esc(texte).split('\n');
        let html = '', liste = null, tableau = [];
        const inline = s => s
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
            .replace(/(^|[\s(])\*([^*\n]+)\*/g, '$1<em>$2</em>');
        const fermerListe = () => { if (liste) { html += `</${liste}>`; liste = null; } };
        const fermerTableau = () => {
            if (!tableau.length) return;
            const lignesT = tableau.filter(l => !/^\|?\s*:?-{2,}/.test(l.replace(/\|/g, '|').trim()));
            html += '<div style="overflow-x:auto"><table class="iac-md">';
            lignesT.forEach((l, i) => {
                const cells = l.trim().replace(/^\||\|$/g, '').split('|');
                html += '<tr>' + cells.map(c => i === 0 ? `<th>${inline(c.trim())}</th>` : `<td>${inline(c.trim())}</td>`).join('') + '</tr>';
            });
            html += '</table></div>';
            tableau = [];
        };
        for (const brut of lignes) {
            const l = brut.trimEnd();
            if (/^\s*\|.*\|\s*$/.test(l)) { fermerListe(); tableau.push(l); continue; }
            fermerTableau();
            let m;
            if ((m = l.match(/^#{1,6}\s+(.*)$/))) { fermerListe(); html += `<h4>${inline(m[1])}</h4>`; }
            else if ((m = l.match(/^\s*[-*•]\s+(.*)$/))) { if (liste !== 'ul') { fermerListe(); html += '<ul>'; liste = 'ul'; } html += `<li>${inline(m[1])}</li>`; }
            else if ((m = l.match(/^\s*\d+[.)]\s+(.*)$/))) { if (liste !== 'ol') { fermerListe(); html += '<ol>'; liste = 'ol'; } html += `<li>${inline(m[1])}</li>`; }
            else if (l.trim() === '') { fermerListe(); }
            else { fermerListe(); html += `<p>${inline(l)}</p>`; }
        }
        fermerListe(); fermerTableau();
        return html;
    }

    const ERREURS = {
        non_configuree: ['fa-plug-circle-xmark', 'IA non configurée', true],
        quota: ['fa-gauge-high', 'Quota atteint', true],
        quota_fournisseur: ['fa-hourglass-half', 'Fournisseur saturé', true],
        cle_invalide: ['fa-key', 'Clé d\'accès refusée', false],
        reseau: ['fa-wifi', 'Connexion impossible', false],
        fournisseur: ['fa-server', 'Erreur du fournisseur IA', false],
        reponse_illisible: ['fa-file-circle-question', 'Réponse illisible', true],
        navigateur: ['fa-wifi', 'Connexion perdue', false],
        interne: ['fa-triangle-exclamation', 'Erreur interne', false],
        formulaire: ['fa-circle-exclamation', 'Envoi refusé', true],
    };

    function erreur(message, type) {
        const [icone, titre, avert] = ERREURS[type] || ['fa-triangle-exclamation', 'Erreur', false];
        const div = document.createElement('div');
        div.className = 'iac-msg iac-assistant';
        div.innerHTML = `<div class="iac-erreur ${avert ? 'iac-avert' : ''}"><i class="fas ${icone} iac-ico"></i><div><strong>${titre}</strong>${esc(message)}</div></div>`;
        return div;
    }

    /** Un message (utilisateur, assistant ou erreur) en élément DOM. */
    function message(m, opts = {}) {
        if (m.role === 'erreur') return erreur(m.contenu, m.type);
        const estUser = m.role === 'user';
        const div = document.createElement('div');
        div.className = 'iac-msg ' + (estUser ? 'iac-user' : 'iac-assistant');
        const avatar = estUser
            ? `<div class="iac-avatar" style="background:#1e40af">${esc(opts.initiales || 'MOI')}</div>`
            : `<div class="iac-avatar" style="background:${opts.couleur || '#2563eb'}"><i class="fas ${opts.icone || 'fa-robot'}"></i></div>`;
        const fichiers = (m.fichiers || []).length
            ? `<div class="iac-fichiers">${m.fichiers.map(f => `<span class="iac-fichier"><i class="fas fa-paperclip"></i>${esc(f)}</span>`).join('')}</div>` : '';
        const outils = (!estUser && (m.outils || []).length)
            ? `<div class="iac-outils">${m.outils.map(o => `<span><i class="fas fa-database me-1"></i>${esc(LIBELLES_OUTILS[o] || o)}</span>`).join('')}</div>` : '';
        const large = (m.propositions || []).length ? ' iac-large' : '';
        div.innerHTML = `${avatar}<div class="iac-bulle${large}">${estUser ? esc(m.contenu).replace(/\n/g, '<br>') : markdown(m.contenu || '')}${fichiers}${outils}</div>`;
        (m.propositions || []).forEach(p => div.querySelector('.iac-bulle').appendChild(proposition(p)));
        return div;
    }

    const LIBELLES_OUTILS = {
        lire_balance: 'Balance consultée', lire_grand_livre: 'Grand livre consulté', lire_bilan: 'Bilan consulté',
        lire_compte_resultat: 'Compte de résultat consulté', lire_tft: 'TFT consulté', rechercher_comptes: 'Plan comptable',
        rechercher_tiers: 'Plan des tiers', lister_journaux: 'Journaux', lister_sections_analytiques: 'Analytique',
        lire_ecritures: 'Écritures consultées', proposer_ecriture: 'Écriture proposée',
        proposer_modification: 'Modification proposée', proposer_suppression: 'Suppression proposée',
    };

    function enAttente(opts = {}) {
        const div = document.createElement('div');
        div.className = 'iac-msg iac-assistant';
        div.innerHTML = `<div class="iac-avatar" style="background:${opts.couleur || '#2563eb'}"><i class="fas ${opts.icone || 'fa-robot'}"></i></div>
            <div class="iac-bulle"><div class="iac-saisie-encours"><span></span><span></span><span></span></div></div>`;
        return div;
    }

    // ── Propositions d'écritures ──────────────────────────────────────────

    function badge(statut) {
        return statut === 'validee' ? '<span class="iac-badge validee"><i class="fas fa-check me-1"></i>Validée</span>'
            : statut === 'rejetee' ? '<span class="iac-badge rejetee">Ignorée</span>'
            : '<span class="iac-badge attente">En attente de validation</span>';
    }

    function lignesAvant(lignes) {
        return `<table><thead><tr><th>Date</th><th>Journal</th><th>Compte</th><th>Tiers</th><th>Libellé</th><th class="num">Débit</th><th class="num">Crédit</th></tr></thead><tbody>
            ${lignes.map(l => `<tr><td>${esc(l.date)}</td><td>${esc(l.journal)}</td><td>${esc(l.compte)}</td><td>${esc(l.tiers || '')}</td><td>${esc(l.libelle)}</td><td class="num">${nombre(l.debit)}</td><td class="num">${nombre(l.credit)}</td></tr>`).join('')}
        </tbody></table>`;
    }

    function tableauPieces(pieces, actif) {
        const dis = actif ? '' : 'disabled';
        let html = `<table><thead><tr><th style="width:80px">Journal</th><th style="width:118px">Date</th><th style="width:120px">Référence</th><th style="width:110px">Compte</th><th style="width:110px">Tiers</th><th>Libellé</th><th class="num" style="width:120px">Débit</th><th class="num" style="width:120px">Crédit</th><th style="width:150px">Analytique</th></tr></thead><tbody>`;
        pieces.forEach((p, i) => {
            html += `<tr class="iac-piece" data-piece="${i}">
                <td><input ${dis} data-champ="journal" value="${esc(p.journal?.code)}" title="${esc(p.journal?.intitule)}"></td>
                <td><input ${dis} data-champ="date" type="date" value="${esc(p.date)}"></td>
                <td><input ${dis} data-champ="reference" value="${esc(p.reference)}"></td>
                <td colspan="6"><input ${dis} data-champ="libelle" value="${esc(p.libelle)}" placeholder="Libellé de l'opération"></td></tr>`;
            (p.lignes || []).forEach((l, j) => {
                const ventil = (l.ventilations || []).map(v => `<span class="iac-chip" title="${esc(v.axe)} · ${esc(v.libelle)}">${esc(v.code)} ${nombre(v.pourcentage)}%</span>`).join('');
                html += `<tr data-piece="${i}" data-ligne="${j}" data-ventilations='${esc(JSON.stringify((l.ventilations || []).map(v => ({ section: v.code, pourcentage: v.pourcentage }))))}'>
                    <td colspan="3"></td>
                    <td><input ${dis} data-champ="compte" value="${esc(l.compte?.numero)}" title="${esc(l.compte?.intitule)}"></td>
                    <td><input ${dis} data-champ="tiers" value="${esc(l.tiers?.numero || '')}" title="${esc(l.tiers?.intitule || '')}"></td>
                    <td><input ${dis} data-champ="libelle" value="${esc(l.libelle)}"></td>
                    <td><input ${dis} class="num" data-champ="debit" value="${l.debit ? nombre(l.debit) : ''}"></td>
                    <td><input ${dis} class="num" data-champ="credit" value="${l.credit ? nombre(l.credit) : ''}"></td>
                    <td>${ventil || '<span style="color:#94a3b8">—</span>'}</td></tr>`;
            });
        });
        html += `</tbody><tfoot><tr><td colspan="6" style="text-align:right">Totaux</td><td class="num" data-total="debit"></td><td class="num" data-total="credit"></td><td data-total="equilibre"></td></tr></tfoot></table>`;
        return html;
    }

    function proposition(p) {
        const carte = document.createElement('div');
        carte.className = 'iac-prop';
        carte.dataset.id = p.id;
        const d = p.donnees || {};
        const actif = p.statut === 'proposee';
        const titres = { ecriture: 'Écriture proposée', modification: 'Modification proposée', suppression: 'Suppression proposée' };
        const icones = { ecriture: 'fa-file-signature', modification: 'fa-pen-to-square', suppression: 'fa-trash-can' };
        let corps = '';
        if (p.type === 'suppression') {
            corps = `<div class="iac-prop-corps">${lignesAvant(d.avant || [])}</div>`;
        } else {
            corps = (p.type === 'modification' ? `<div style="padding:8px 14px;font-size:12px;color:#64748b">Version actuelle de la pièce ${esc(d.n_saisie)} :</div><div class="iac-prop-corps">${lignesAvant(d.avant || [])}</div><div style="padding:8px 14px;font-size:12px;color:#64748b">Version proposée :</div>` : '')
                + `<div class="iac-prop-corps">${tableauPieces(d.pieces || [], actif)}</div>`;
        }
        const note = d.commentaire || d.motif || '';
        const resultat = p.statut === 'validee' && p.resultat?.n_saisie?.length
            ? `<div class="iac-prop-msg ok"><i class="fas fa-circle-check me-1"></i>Enregistrée : ${p.resultat.n_saisie.map(esc).join(', ')} — <a href="${URL_ECRITURES}">voir la liste des écritures</a></div>` : '';
        const libelleValider = p.type === 'suppression' ? 'Confirmer la suppression' : (p.type === 'modification' ? 'Valider la modification' : 'Valider et enregistrer');
        carte.innerHTML = `
            <div class="iac-prop-tete"><i class="fas ${icones[p.type] || 'fa-file'}" style="color:#2563eb"></i><span class="iac-prop-titre">${titres[p.type] || 'Proposition'}${d.n_saisie ? ' · ' + esc(d.n_saisie) : ''}</span>${badge(p.statut)}</div>
            ${corps}
            <div class="iac-prop-pied">
                <div class="iac-note">${note ? '<i class="fas fa-lightbulb me-1" style="color:#f59e0b"></i>' + esc(note) : (actif && p.type !== 'suppression' ? 'Vous pouvez corriger les cellules avant de valider.' : '')}</div>
                ${actif ? `<button class="iac-btn iac-btn-neutre" data-action="rejeter"><i class="fas fa-xmark"></i>Ignorer</button>
                <button class="iac-btn ${p.type === 'suppression' ? 'iac-btn-danger' : 'iac-btn-valider'}" data-action="valider"><i class="fas fa-check"></i>${libelleValider}</button>` : ''}
            </div>
            <div class="iac-prop-msg"></div>${resultat}`;

        if (p.type !== 'suppression') totaux(carte);
        carte.querySelectorAll('input').forEach(inp => {
            inp.dataset.initial = inp.value;
            inp.addEventListener('input', () => { inp.classList.toggle('iac-modifie', inp.value !== inp.dataset.initial); totaux(carte); });
        });
        carte.querySelector('[data-action="valider"]')?.addEventListener('click', () => valider(carte, p));
        carte.querySelector('[data-action="rejeter"]')?.addEventListener('click', () => rejeter(carte, p));
        return carte;
    }

    function totaux(carte) {
        let d = 0, c = 0;
        carte.querySelectorAll('[data-champ="debit"]').forEach(i => d += lireNombre(i.value));
        carte.querySelectorAll('[data-champ="credit"]').forEach(i => c += lireNombre(i.value));
        const td = carte.querySelector('[data-total="debit"]'), tc = carte.querySelector('[data-total="credit"]'), te = carte.querySelector('[data-total="equilibre"]');
        if (!td) return;
        td.textContent = nombre(d); tc.textContent = nombre(c);
        te.innerHTML = Math.abs(d - c) < 0.01 ? '<span class="iac-ok" style="color:#166534"><i class="fas fa-scale-balanced me-1"></i>Équilibrée</span>' : `<span style="color:#b91c1c">Écart ${nombre(d - c)}</span>`;
    }

    /** Relit le tableau (éventuellement corrigé) au format d'entrée du serveur. */
    function piecesSaisies(carte) {
        const pieces = [];
        carte.querySelectorAll('tr.iac-piece').forEach(tr => {
            const i = +tr.dataset.piece;
            const v = ch => tr.querySelector(`[data-champ="${ch}"]`)?.value ?? '';
            pieces[i] = { journal: v('journal'), date: v('date'), reference: v('reference'), libelle: v('libelle'), lignes: [] };
        });
        carte.querySelectorAll('tr[data-ligne]').forEach(tr => {
            const v = ch => tr.querySelector(`[data-champ="${ch}"]`)?.value ?? '';
            pieces[+tr.dataset.piece].lignes.push({
                compte: v('compte'), tiers: v('tiers') || null, libelle: v('libelle'),
                debit: lireNombre(v('debit')), credit: lireNombre(v('credit')),
                ventilations: JSON.parse(tr.dataset.ventilations || '[]'),
            });
        });
        return pieces;
    }

    async function poster(url, corps) {
        const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify(corps || {}) });
        let data = {};
        try { data = await r.json(); } catch (e) { data = { success: false, message: 'Réponse inattendue du serveur (' + r.status + ').' }; }
        return data;
    }

    async function valider(carte, p) {
        if (p.type === 'suppression' && !confirm('Supprimer définitivement la pièce ' + (p.donnees?.n_saisie || '') + ' ?')) return;
        const boutons = carte.querySelectorAll('.iac-btn');
        boutons.forEach(b => b.disabled = true);
        const zone = carte.querySelector('.iac-prop-msg');
        zone.className = 'iac-prop-msg'; zone.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Enregistrement…';
        const modifie = !!carte.querySelector('input.iac-modifie');
        try {
            const data = await poster(`${URL_VALIDER}/${p.id}/valider`, modifie ? { pieces: piecesSaisies(carte) } : {});
            if (data.success) {
                carte.replaceWith(proposition(data.proposition));
            } else {
                zone.className = 'iac-prop-msg ko';
                zone.innerHTML = '<i class="fas fa-circle-exclamation me-1"></i>' + esc(data.message || data.error || 'Échec.') + (data.erreurs ? '<ul>' + data.erreurs.map(e => `<li>${esc(e)}</li>`).join('') + '</ul>' : '');
                boutons.forEach(b => b.disabled = false);
            }
        } catch (e) {
            zone.className = 'iac-prop-msg ko'; zone.textContent = 'Connexion perdue : rien n\'a été enregistré. Réessayez.';
            boutons.forEach(b => b.disabled = false);
        }
    }

    async function rejeter(carte, p) {
        const data = await poster(`${URL_VALIDER}/${p.id}/rejeter`);
        if (data.success) carte.replaceWith(proposition(data.proposition));
    }

    // ── Saisie : Entrée envoie, Maj+Entrée = nouvelle ligne ───────────────

    function brancherSaisie(zone, envoyer) {
        const ajuster = () => { zone.style.height = 'auto'; zone.style.height = Math.min(zone.scrollHeight, 220) + 'px'; };
        zone.addEventListener('input', ajuster);
        zone.addEventListener('keydown', e => {
            if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); envoyer(); }
        });
        return ajuster;
    }

    // ── Dictée vocale (Web Speech API) ───────────────────────────────────

    function brancherDictee(bouton, zone, ajuster, onMessage) {
        const Reco = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!Reco) {
            bouton.title = 'Dictée vocale indisponible dans ce navigateur (utilisez Chrome ou Edge).';
            bouton.style.opacity = '.45';
            bouton.addEventListener('click', () => onMessage && onMessage('La dictée vocale n\'est pas prise en charge par ce navigateur. Utilisez Google Chrome ou Microsoft Edge.'));
            return { arreter() {} };
        }
        const reco = new Reco();
        reco.lang = 'fr-FR'; reco.continuous = true; reco.interimResults = true;
        let actif = false, base = '';
        reco.onresult = ev => {
            let final = '', provisoire = '';
            for (let i = 0; i < ev.results.length; i++) {
                const t = ev.results[i][0].transcript;
                if (ev.results[i].isFinal) final += t; else provisoire += t;
            }
            zone.value = (base ? base + ' ' : '') + (final + provisoire).trim();
            ajuster && ajuster();
        };
        reco.onend = () => { actif = false; bouton.classList.remove('iac-ecoute'); bouton.title = 'Dicter (micro)'; };
        reco.onerror = ev => {
            const msgs = { 'not-allowed': 'Accès au micro refusé : autorisez le micro pour ce site.', 'no-speech': 'Aucune parole détectée.', 'audio-capture': 'Aucun micro détecté.', 'network': 'La dictée nécessite une connexion internet.' };
            if (msgs[ev.error] && onMessage) onMessage(msgs[ev.error]);
        };
        bouton.title = 'Dicter (micro)';
        bouton.addEventListener('click', () => {
            if (actif) { reco.stop(); return; }
            base = zone.value.trim();
            try { reco.start(); actif = true; bouton.classList.add('iac-ecoute'); bouton.title = 'Arrêter la dictée'; zone.focus(); } catch (e) {}
        });
        return { arreter() { if (actif) reco.stop(); } };
    }

    /** Envoi d'un message ; renvoie { ok, data } avec une erreur typée en cas d'échec. */
    async function envoyer(formData) {
        formData.append('_token', CSRF);
        try {
            const r = await fetch('{{ route('ia.messages') }}', { method: 'POST', headers: { 'Accept': 'application/json' }, body: formData });
            let data;
            try { data = await r.json(); } catch (e) { data = { success: false, error_type: 'interne', error: 'Réponse inattendue du serveur (' + r.status + ').' }; }
            if (r.status === 422 && data.errors) {
                data = { success: false, error_type: 'formulaire', error: Object.values(data.errors).flat().join(' ') };
            }
            return data;
        } catch (e) {
            return { success: false, error_type: 'navigateur', error: 'Le serveur ComptaFlow est injoignable : vérifiez votre connexion internet puis réessayez.' };
        }
    }

    return { markdown, message, erreur, enAttente, proposition, brancherSaisie, brancherDictee, envoyer, esc };
})();
</script>
