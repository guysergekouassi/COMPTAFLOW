/*
 * Importation de données › Dossier Sage complet (.mae) : l'écran de dépôt.
 *
 * Déposer le fichier suffit. L'écran le lit, demande à ComptaFlow où il en est,
 * puis importe tout seul. Il ne s'arrête pour une réponse que si continuer
 * pourrait faire du tort : autre entreprise, écritures supprimées dans Sage,
 * dossier déjà rempli autrement, numéros raccourcis, exercice en désaccord.
 */
(function () {
    'use strict';
    const zone = document.getElementById('sage-mae');
    if (!zone) return;
    const L = globalThis.LecteurMae;
    const cfg = JSON.parse(zone.dataset.config);
    const $ = (r) => zone.querySelector('[data-r="' + r + '"]');
    const nb = (x) => Number(x).toLocaleString('fr-FR').replace(/[\u202f\u00a0]/g, ' ');
    const pluriel = (n, un, plusieurs) => nb(n) + ' ' + (n > 1 ? plusieurs : un);
    /** « 1234567.50 » -> « 1 234 567,50 », sans passer par un nombre. */
    const montant = (t) => {
        const [e, d] = String(t).replace('-', '').split('.');
        return (String(t)[0] === '-' ? '-' : '') + e.replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + (d && d !== '00' ? ',' + d : '');
    };
    const jour = (d) => d.split('-').reverse().join('/');
    const el = (nom, texte, classe) => {
        const x = document.createElement(nom);
        if (texte !== undefined && texte !== null) x.textContent = texte;
        if (classe) x.className = classe;
        return x;
    };
    const TAILLE_LOT = 1000;
    let occupe = false;

    async function envoyer(chemin, corps) {
        for (let essai = 1; ; essai++) {
            let r;
            try {
                r = await fetch(cfg.base + '/' + chemin, {
                    method: 'POST', credentials: 'same-origin', body: JSON.stringify(corps),
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': cfg.jeton },
                });
            } catch (e) {
                // Coupure de réseau : renvoyer un lot déjà reçu ne crée rien deux fois.
                if (essai < 4) { await new Promise((f) => setTimeout(f, essai * 2000)); continue; }
                throw Error("La connexion est coupée. Déposez le même fichier à nouveau : l'import reprendra où il s'est arrêté.");
            }
            if (r.ok) return r.json();
            if ((r.status === 502 || r.status === 503 || r.status === 504 || r.status === 429) && essai < 4 && !(r.headers.get('Content-Type') || '').includes('json')) {
                await new Promise((f) => setTimeout(f, essai * 3000)); continue;
            }
            const j = await r.json().catch(() => ({}));
            throw Object.assign(Error(r.status === 419 || r.status === 401
                ? 'Votre session a expiré. Rechargez la page et déposez le fichier à nouveau.'
                : j.message || 'Le serveur a répondu avec une erreur (' + r.status + '). Déposez le fichier à nouveau.'), { statut: r.status });
        }
    }

    function lire(fichier) {
        return new Promise((ok, non) => {
            const w = new Worker(cfg.lecteur);
            w.onmessage = (m) => { w.terminate(); m.data.ok ? ok(m.data.dossier) : non(Error(m.data.erreur)); };
            w.onerror = () => { w.terminate(); non(Error('La lecture du fichier a échoué dans ce navigateur. Essayez avec une version récente de Chrome, Edge ou Firefox.')); };
            w.postMessage(fichier);
        });
    }

    // ── Affichage ──
    function etape(texte, part) {
        $('progres').hidden = false;
        $('etape').textContent = texte;
        $('barre').style.width = Math.round(part * 100) + '%';
        $('barre').parentNode.setAttribute('aria-valuenow', Math.round(part * 100));
    }
    function erreur(message) {
        $('progres').hidden = true;
        const e = $('erreur');
        e.textContent = message; e.hidden = false;
    }
    function vider() {
        for (const r of ['erreur', 'progres', 'recap', 'questions', 'rapport']) $(r).hidden = true;
        for (const r of ['chiffres', 'exercices', 'remarques', 'listeQuestions', 'rapportCorps']) $(r).replaceChildren();
    }
    function chiffre(parent, valeur, libelle) {
        const d = el('div');
        d.append(el('b', valeur), el('span', libelle));
        parent.append(d);
    }

    const STATUTS = {
        ouvert: 'Ouvert dans ComptaFlow', a_creer: 'Sera créé', cloture: 'Clôturé : non modifié', chevauche: "Dates différentes d'un exercice existant : non repris",
        trop_loin: "Trop loin dans l'avenir : non repris", non_autorise: "À créer, mais votre compte ne peut pas ouvrir d'exercice : non repris",
    };

    function recapituler(d, etat, regles) {
        $('nom').textContent = d.nom || d.fichier;
        const c = $('chiffres');
        chiffre(c, nb(d.exercices.reduce((s, x) => s + x.lignes, 0)), 'écritures');
        chiffre(c, nb(d.comptes.filter((x) => !x.total).length), 'comptes');
        chiffre(c, nb(d.tiers.length), 'tiers');
        chiffre(c, nb(d.journaux.length), 'journaux');
        if (d.sections.length) chiffre(c, nb(d.sections.length), 'sections analytiques');
        d.exercices.forEach((x, i) => {
            const tr = el('tr');
            const total = (v) => montant(L.texteMontant(v));
            tr.append(el('td', jour(x.debut) + ' au ' + jour(x.fin)), el('td', nb(x.lignes), 'n'), el('td', total(x.debit), 'n'), el('td', total(x.credit), 'n'),
                el('td', x.lignes ? (STATUTS[etat.exercices[i].statut] || '') + (regles[i] === 'reports' ? '. Ses reports à nouveau viennent de votre clôture : ceux de Sage sont laissés.' : '') : 'Aucune écriture'));
            $('exercices').append(tr);
        });
        $('recap').hidden = false;
    }

    /** Les seules situations où l'on demande avant de continuer. */
    function questions(d, etat, diff, regles) {
        const q = [];
        if (!etat.nom_proche) {
            q.push({ texte: 'Ce dossier s\'appelle « ' + (d.nom || 'sans nom') + ' » dans Sage, et vous êtes dans l\'entreprise « ' + etat.entreprise + ' ». Est-ce bien la même ?' });
        }
        d.exercices.forEach((x, i) => {
            const e = etat.exercices[i];
            if (!x.lignes) return;
            if (['chevauche', 'trop_loin', 'non_autorise'].includes(e.statut)) {
                q.push({ texte: 'L\'exercice du ' + jour(x.debut) + ' au ' + jour(x.fin) + ' ne sera pas repris (' + nb(x.lignes) + ' écritures). ' + (e.statut === 'chevauche'
                    ? 'ComptaFlow a déjà « ' + e.intitule + ' » avec d\'autres dates : corrigez-les dans Exercices comptables pour le reprendre.' : STATUTS[e.statut] + '.') });
            }
            if (e.presentes.length && !Object.keys(e.connues).length && regles[i] !== 'tout') {
                const la = L.reconnaitre(d, i, e.presentes);
                if (la < e.presentes.length * 0.9) {
                    q.push({ texte: '« ' + e.intitule + ' » contient déjà ' + pluriel(e.presentes.length, 'écriture', 'écritures') + ', dont ' + nb(la) + ' retrouvée(s) dans ce fichier. Les ' + nb(e.presentes.length - la) + ' autres resteront, et celles de Sage s\'y ajouteront. S\'il s\'agit de la même comptabilité importée autrement, annulez d\'abord l\'ancien import (Gouvernance, Annulation d\'imports).' });
                }
            }
        });
        const connues = diff.modifiees + diff.identiques;
        if (diff.modifiees >= 20 && diff.modifiees > connues / 2) {
            q.push({ texte: nb(diff.modifiees) + ' écritures sur ' + nb(connues) + ' déjà importées seraient remplacées par un autre contenu. Vérifiez que c\'est bien le même dossier Sage que la dernière fois.' });
        }
        if (etat.premier_depot) {
            const longs = d.comptes.filter((x) => !x.total && x.num.replace(/0+$/, '').length > etat.chiffres_compte).length;
            if (longs) {
                q.push({ texte: pluriel(longs, 'compte a', 'comptes ont') + ' plus de ' + etat.chiffres_compte + ' chiffres dans Sage, la longueur réglée dans ComptaFlow : ils seraient raccourcis et renumérotés. Mieux vaut régler d\'abord la longueur dans Plan comptable, puis redéposer le fichier.' });
            }
        }
        if (diff.nbSupprimees) {
            q.push({ choix: 'supprimees', texte: pluriel(diff.nbSupprimees, 'écriture importée la dernière fois n\'existe plus', 'écritures importées la dernière fois n\'existent plus') + ' dans Sage. Que faire dans ComptaFlow ?' });
        }
        return q;
    }

    function demander(liste) {
        return new Promise((ok) => {
            const boite = $('listeQuestions');
            liste.forEach((q) => {
                const li = el('li', q.texte);
                if (q.choix === 'supprimees') {
                    const choix = el('div', null, 'sm-choix');
                    [['oui', 'Les retirer aussi (elles restent 30 jours dans les éléments supprimés)', true], ['non', 'Les garder dans ComptaFlow (leurs pièces peuvent alors ne plus être équilibrées)', false]].forEach(([v, t, coche]) => {
                        const lab = el('label'), r = el('input');
                        r.type = 'radio'; r.name = 'sm-supprimees'; r.value = v; r.checked = coche;
                        lab.append(r, document.createTextNode(' ' + t));
                        choix.append(lab);
                    });
                    li.append(choix);
                }
                boite.append(li);
            });
            $('questions').hidden = false;
            $('progres').hidden = true;
            $('questions').scrollIntoView({ block: 'nearest' });
            const fin = (rep) => {
                const c = zone.querySelector('input[name="sm-supprimees"]:checked');
                $('questions').hidden = true; $('continuer').onclick = $('arreter').onclick = null;
                ok({ continuer: rep, retirer: !!c && c.value === 'oui' });
            };
            $('continuer').onclick = () => fin(true);
            $('arreter').onclick = () => fin(false);
            $('continuer').focus();
        });
    }

    function rapporter(r, d, diff, crees) {
        const c = r.sage.compte, corps = $('rapportCorps'), ref = r.sage.referentiel;
        const refus = c.refusees || r.sage.nb_ecarts || r.errors.length;
        $('rapport').classList.toggle('sm-attention', !!refus);
        $('rapportTitre').textContent = refus ? 'Import terminé, avec des points à vérifier' : (c.creees || c.modifiees || c.reconnues || r.sage.retirees) ? 'Import terminé' : 'Déjà à jour : rien n\'a changé dans Sage';
        const liste = el('ul');
        const ligne = (t) => liste.append(el('li', t));
        if (crees.length) ligne('Exercices créés : ' + crees.join(', ') + '.');
        const deja = c.reconnues + diff.identiques;
        ligne('Écritures : ' + [nb(c.creees) + ' créée(s)', c.modifiees && nb(c.modifiees) + ' mise(s) à jour', deja && nb(deja) + ' déjà là, ignorée(s)', r.sage.retirees && nb(r.sage.retirees) + ' retirée(s)'].filter(Boolean).join(', ') + '.');
        const mots = { comptes: 'Comptes', tiers: 'Tiers', journaux: 'Journaux', sections: 'Sections analytiques' };
        for (const k of Object.keys(mots)) {
            const b = ref[k];
            if (b) ligne(mots[k] + ' : ' + [nb(b.crees) + ' créé(s)', b.modifies && nb(b.modifies) + ' mis à jour', b.existants && nb(b.existants) + ' déjà là'].filter(Boolean).join(', ') + '.');
        }
        if (c.ventilations) ligne('Ventilations analytiques : ' + nb(c.ventilations) + '.');
        if (!r.sage.nb_ecarts) ligne('Contrôle : mêmes nombres d\'écritures, mêmes débits et mêmes crédits que dans Sage, pour chaque exercice et chaque journal.');
        corps.append(liste);
        const ana = r.comptes_analytiques || [];
        if (ana.length) {
            const x = r.sage.analytiques_sans_regle;
            ligne('Comptes analytiques : ' + pluriel(ana.length, 'repéré', 'repérés') + ' dans les écritures. '
                + (x ? pluriel(x, 'n\'a pas', 'n\'ont pas') + ' encore de règle de ventilation.' : 'Tous ont leur règle de ventilation.'));
            const d2 = el('details');
            d2.append(el('summary', 'Voir les comptes analytiques et leurs sections'));
            const t = el('table', null, 'ie-tableau'), h = el('tr');
            ['Compte', 'Intitulé', 'Lignes ventilées', 'Sections (nombre de lignes)'].forEach((c) => h.append(el('th', c)));
            t.append(h);
            ana.forEach(([num, lib, ventilees, lignes, sections]) => {
                const tr = el('tr');
                [num, lib, nb(ventilees) + ' sur ' + nb(lignes), sections.map(([code, axe, n]) => code + ' (' + axe + ') ' + nb(n)).join(', ')].forEach((c) => tr.append(el('td', c)));
                t.append(tr);
            });
            const s = el('div', null, 'table-responsive'); s.append(t); d2.append(s); corps.append(d2);
            if (cfg.regles) { const a = el('a', 'Compléter les règles de ventilation', 'ie-lien'); a.href = cfg.regles; const p = el('p'); p.append(a); corps.append(p); }
        }
        if (r.sage.nb_ecarts) {
            corps.append(el('p', 'Différences avec Sage (écritures refusées, gardées, ou retouchées dans ComptaFlow) :'));
            const t = el('table', null, 'ie-tableau'), h = el('tr');
            ['Exercice', 'Journal', 'Sage : lignes', 'Débit', 'Crédit', 'ComptaFlow : lignes', 'Débit', 'Crédit'].forEach((x) => h.append(el('th', x)));
            t.append(h);
            r.sage.ecarts.forEach((e) => {
                const tr = el('tr');
                [e.exercice, e.journal, nb(e.sage[0]), montant(e.sage[1]), montant(e.sage[2]), nb(e.comptaflow[0]), montant(e.comptaflow[1]), montant(e.comptaflow[2])].forEach((x) => tr.append(el('td', x)));
                t.append(tr);
            });
            const s = el('div', null, 'table-responsive'); s.append(t); corps.append(s);
        }
        const notes = [...r.errors, ...r.warnings];
        if (notes.length) {
            corps.append(el('p', 'À savoir :'));
            const u = el('ul'); notes.forEach((n) => u.append(el('li', n))); corps.append(u);
        }
        $('progres').hidden = true;
        $('rapport').hidden = false;
        $('rapport').scrollIntoView({ block: 'nearest' });
    }

    // ── Déroulé ──
    async function traiter(fichier) {
        if (!fichier || occupe) return;
        occupe = true;
        zone.classList.add('sm-occupe');
        vider();
        try {
            if (!/\.mae$/i.test(fichier.name)) {
                throw Error(/\.(zip|rar|7z)$/i.test(fichier.name)
                    ? 'Sortez d\'abord le fichier .mae de cette archive, puis déposez-le ici.'
                    : 'Déposez le fichier de comptabilité Sage, dont le nom se termine par .mae.');
            }
            etape('Lecture de ' + fichier.name + '…', 0.05);
            const d = await lire(fichier);

            etape('Comparaison avec ComptaFlow…', 0.15);
            const exos = d.exercices.map(({ debut, fin, premier, dernier }) => ({ debut, fin, premier, dernier }));
            const etat = await envoyer('etat', { nom: d.nom, exercices: exos });
            const regles = {}, connues = {};
            etat.exercices.forEach((e, i) => {
                if (!d.exercices[i].lignes || !['ouvert', 'a_creer'].includes(e.statut)) regles[i] = 'tout';
                else {
                    connues[i] = e.connues;
                    // La clôture faite dans ComptaFlow a déjà reporté les soldes.
                    if (e.reports && d.exercices[i].reports) regles[i] = 'reports';
                }
            });
            const diff = L.comparer(d, connues, regles);
            recapituler(d, etat, regles);

            const remarques = d.anomalies.slice();
            const lignesEcartees = d.ecartees.flat().length;
            if (lignesEcartees) {
                remarques.push(pluriel(lignesEcartees, 'écriture ne s\'équilibre', 'écritures ne s\'équilibrent') + ' avec aucune autre dans son journal et son mois (ou porte plus de 2 décimales), et n\'est pas reprise : '
                    + d.ecartees.slice(0, 5).map((g) => 'journal ' + g[0].jo + ', ' + jour(g[0].date)).join(' ; ') + (d.ecartees.length > 5 ? '…' : '') + '.');
            }
            if (d.nulles) remarques.push(pluriel(d.nulles, 'écriture à zéro ignorée', 'écritures à zéro ignorées') + '.');
            if (remarques.length) { const u = el('ul'); remarques.forEach((r) => u.append(el('li', r))); $('remarques').append(u); }

            if (d.exercices.every((x, i) => regles[i] === 'tout') && d.exercices.some((x) => x.lignes)) {
                throw Error('Aucun exercice de ce dossier ne peut recevoir d\'écritures : voyez la colonne « Dans ComptaFlow ».');
            }

            let retirer = false;
            const q = questions(d, etat, diff, regles);
            if (q.length) {
                const rep = await demander(q);
                if (!rep.continuer) { $('erreur').textContent = 'Import arrêté : rien n\'a été enregistré.'; $('erreur').hidden = false; return; }
                retirer = rep.retirer;
            }

            etape('Ouverture de l\'import…', 0.2);
            const ouvert = await envoyer('ouvrir', { nom: d.nom, fichier: fichier.name, entreprise_id: cfg.entreprise, exercices: exos.map((x, i) => ({ ...x, regle: regles[i] || null })) });
            const base = ouvert.import;

            // Référentiel complet : c'est lui qui donne les numéros aux écritures.
            const utilises = new Set();
            d.pieces.forEach((p) => p.forEach((e) => utilises.add(e.cpt)));
            const lots = {
                comptes: [d.comptes.filter((c) => !c.total || utilises.has(c.num)).map((c) => [c.num, c.lib])],
                tiers: [],
                journaux: [d.journaux.map((j) => [j.num, j.lib, j.cpt, j.type, j.an])],
                sections: [d.sections],
            };
            for (let i = 0; i < d.tiers.length; i += 3000) lots.tiers.push(d.tiers.slice(i, i + 3000).map((t) => [t.num, t.lib, t.type, t.col]));
            const textes = { comptes: 'Plan comptable', tiers: 'Plan tiers', journaux: 'Codes journaux', sections: 'Plan analytique' };
            const referentiel = {};
            let k = 0;
            for (const nature of Object.keys(lots)) {
                etape(textes[nature] + '…', 0.22 + 0.03 * k++);
                for (const lignes of lots[nature]) {
                    if (!lignes.length) continue;
                    const b = await envoyer(base + '/' + nature, { lignes });
                    const t = (referentiel[nature] ??= {});
                    for (const c of Object.keys(b)) t[c] = (t[c] || 0) + b[c];
                }
            }

            const paquets = L.enLots(diff.pieces, TAILLE_LOT);
            const total = diff.pieces.reduce((s, p) => s + p.length, 0);
            let faites = 0;
            while (paquets.length) {
                const lot = paquets.shift();
                etape('Écritures : ' + nb(faites) + ' sur ' + nb(total), 0.35 + 0.6 * (total ? faites / total : 1));
                try {
                    await envoyer(base + '/ecritures', {
                        pieces: lot.map((p) => [p[0].x, p.filter((e) => regles[e.x] !== 'reports' || !e.r).map(L.versServeur)]),
                    });
                } catch (e) {
                    // Envoi trop lourd pour ce serveur : le même lot, en deux fois.
                    if (e.statut !== 413 || lot.length < 2) throw e;
                    const milieu = lot.length >> 1;
                    paquets.unshift(lot.slice(0, milieu), lot.slice(milieu));
                    continue;
                }
                faites += lot.reduce((s, p) => s + p.length, 0);
            }

            etape('Contrôle des totaux avec Sage…', 0.97);
            const rapport = await envoyer(base + '/terminer', { disparues: diff.supprimees, retirer, totaux: diff.totaux, remarques, referentiel });
            rapporter(rapport, d, diff, ouvert.exercices_crees);
        } catch (e) {
            erreur(e.message || 'L\'import a échoué.');
        } finally {
            occupe = false;
            zone.classList.remove('sm-occupe');
            $('fichier').value = '';
        }
    }

    const depot = $('depot');
    $('fichier').addEventListener('change', (e) => traiter(e.target.files[0]));
    ['dragenter', 'dragover'].forEach((t) => depot.addEventListener(t, (e) => { e.preventDefault(); depot.classList.add('sur'); }));
    ['dragleave', 'drop'].forEach((t) => depot.addEventListener(t, (e) => { e.preventDefault(); depot.classList.remove('sur'); }));
    depot.addEventListener('drop', (e) => traiter(e.dataTransfer.files[0]));
    window.addEventListener('beforeunload', (e) => { if (occupe) e.preventDefault(); });
})();
