/*
 * Lecture d'un dossier Sage 100 Comptabilité (.mae, base propriétaire CBASE).
 *
 * Le fichier est lu dans le navigateur, dans un fil à part (Web Worker) : un
 * dossier de plusieurs centaines de Mo ne passe donc pas par la limite d'envoi
 * du serveur, et le fichier d'origine n'est jamais modifié.
 *
 * Point de départ : l'« Extracteur MAE » du cabinet. Ajouts :
 *   - l'en-tête de chaque enregistrement est contrôlé en entier. L'extracteur
 *     prenait quelques octets quelconques pour des enregistrements et pouvait,
 *     avec une taille fausse, sauter les suivants ;
 *   - la comptabilité analytique (sections et ventilations) ;
 *   - les écritures regroupées en pièces équilibrées ;
 *   - une clé et une empreinte par écriture, pour reconnaître au dépôt suivant
 *     ce qui est nouveau, modifié ou supprimé dans Sage ;
 *   - des montants en centimes entiers, transmis en texte : aucun arrondi.
 *
 * Tout est gros-boutiste, le texte est en MacRoman. Un enregistrement :
 *   +0 taille u16, +2 état u8 (1 actif, 2 libre), +3 table u8,
 *   +4 taille des champs u16, +6 zéro u16, +12 date de modification u16,
 *   +18 créateur (4 caractères) puis zéro.
 *   Les champs commencent à : début + taille + 6 - taille des champs.
 *
 * Le même fichier sert de worker, de script de page et, sous Node, aux essais (tests/js).
 */
(function (racine) {
    'use strict';

    const T = { compte: 1, section: 6, tiers: 10, lien: 11, journal: 20, ecriture: 39, ventilation: 40 };
    // Taille minimale des champs lus ci-dessous, par table.
    const MIN = { 1: 74, 6: 52, 10: 58, 11: 30, 20: 58, 39: 186, 40: 30 };
    const NATURES_TIERS = ['Client', 'Fournisseur', 'Salarié', 'Autre'];
    const TYPES_JOURNAL = ['Achats', 'Ventes', 'Trésorerie', 'Général', 'Situation'];

    const mac = new TextDecoder('macintosh');
    const utf8 = new TextDecoder('utf-8', { fatal: true });
    const OCTET = {};
    { const w = new TextDecoder('windows-1252'); for (let i = 128; i < 256; i++) OCTET[w.decode(Uint8Array.of(i))] = i; }

    /** « SociÃ©tÃ© » redevient « Société » (accents abîmés par une ancienne reprise). */
    function accents(s) {
        if (!/[ÂÃâ]/.test(s)) return s;
        return s.replace(/[ÂÃâ][^\x00-\x7f]{1,2}/g, (m) => {
            for (const n of [m.length, 2]) {
                const o = [...m.slice(0, n)].map((c) => OCTET[c]);
                if (o.every((x) => x)) { try { return utf8.decode(Uint8Array.from(o)) + m.slice(n); } catch (e) { /* laissé tel quel */ } }
            }
            return m;
        }).replace(/Ã$/, '');
    }

    /** Empreinte courte et stable d'un texte (cyrb53), en base 36. */
    function empreinte(s) {
        let a = 0xdeadbeef, b = 0x41c6ce57;
        for (let i = 0; i < s.length; i++) {
            const c = s.charCodeAt(i);
            a = Math.imul(a ^ c, 2654435761); b = Math.imul(b ^ c, 1597334677);
        }
        a = Math.imul(a ^ (a >>> 16), 2246822507) ^ Math.imul(b ^ (b >>> 13), 3266489909);
        b = Math.imul(b ^ (b >>> 16), 2246822507) ^ Math.imul(a ^ (a >>> 13), 3266489909);
        return (4294967296 * (2097151 & b) + (a >>> 0)).toString(36);
    }

    const deux = (n) => String(n).padStart(2, '0');
    /** Centimes entiers -> « -1234.56 ». */
    function texteMontant(c) {
        const a = Math.abs(c), e = Math.trunc(a / 100);
        return (c < 0 ? '-' : '') + e + '.' + deux(a - e * 100);
    }
    /** Centimes entiers, ou null si le montant a plus de 2 décimales. */
    function centimes(x) {
        const c = Math.round(x * 100);
        return Math.abs(x * 100 - c) > Math.max(1e-3, Math.abs(c) * 1e-12) ? null : c;
    }
    function joursDuMois(a, m) { return new Date(Date.UTC(a, m, 0)).getUTCDate(); }

    /** Le journal porte-t-il les à-nouveaux ? */
    function journalDANouveaux(code, intitule) {
        return /^(R?AN\d*|REP\d*|REPORTS?|OUVERTURE|BILAN_OUV)$/i.test(code) || /nouveau|report/i.test(intitule || '');
    }

    function lire(tampon, nomFichier) {
        const o = new Uint8Array(tampon), v = new DataView(tampon), n = o.length;
        const tete = mac.decode(o.subarray(0, 600)).replace(/\0/g, '');
        if (n < 200000 && /\[CBASE\]|ServeurSQL|Createur\s*=/i.test(tete)) {
            throw Error("Ce .mae est un simple raccourci vers une base SQL Server : les écritures sont sur le serveur, pas dans ce fichier. Dans Sage, faites une sauvegarde du dossier au format propriétaire, ou passez par l'import fichier par fichier.");
        }
        const genre = n > 12 ? mac.decode(o.subarray(8, 12)) : '';
        if (n < 4096 || genre !== 'CPTA') {
            throw Error(genre === 'CIAL'
                ? "C'est un fichier de gestion commerciale (.gcm). Déposez le fichier de comptabilité (.mae)."
                : "Ce fichier n'est pas un dossier de comptabilité Sage 100 (.mae).");
        }

        const jour = (x) => ({ a: 1900 + (x >> 9), m: (x >> 5) & 15, d: x & 31 });
        const bon = (d) => d.a > 1950 && d.a < 2080 && d.m > 0 && d.m < 13 && d.d > 0 && d.d <= joursDuMois(d.a, d.m);
        const iso = (d) => d.a + '-' + deux(d.m) + '-' + deux(d.d);
        const texte = (p, max) => {
            const l = o[p];
            if (l > max || p + 1 + l > n) return null;
            return accents(mac.decode(o.subarray(p + 1, p + 1 + l)).replace(/[\x00-\x1f]/g, ' ').trim());
        };

        // ── Les enregistrements actifs, par table ──
        function parcourir(strict) {
            const actifs = {};
            for (let p = 2048; p < n - 40;) {
                const s = v.getUint16(p), etat = o[p + 2], x = v.getUint16(p + 4);
                if (s >= 30 && s % 2 === 0 && (etat === 1 || etat === 2) && p + 8 + s <= n && o[p + 22] === 0) {
                    let c = true;
                    for (let i = 18; i < 22 && c; i++) { const k = o[p + i]; c = (k > 47 && k < 58) || (k > 64 && k < 91); }
                    if (c && etat === 1 && x > 0 && x < s - 20
                        && (!strict || (v.getUint16(p + 6) === 0 && bon(jour(v.getUint16(p + 12)))))) {
                        (actifs[o[p + 3]] ??= []).push([p + s + 6 - x, x, s]);
                        // Un enregistrement jugé sur l'en-tête complet peut être sauté d'un bloc.
                        p += strict ? s + 8 : 2;
                        continue;
                    }
                }
                p += 2;
            }
            return actifs;
        }
        let actifs = parcourir(true);
        if (!actifs[T.ecriture] && !actifs[T.compte]) actifs = parcourir(false);
        // Dans une table, tous les enregistrements ont la même taille : ce qui
        // s'en écarte n'en est pas un.
        const lignes = (t) => {
            const tous = (actifs[t] || []).filter((r) => r[1] >= MIN[t]);
            const nb = {};
            let taille = null;
            for (const r of tous) { const k = r[2] + '/' + r[1]; nb[k] = (nb[k] || 0) + 1; if (taille === null || nb[k] > nb[taille]) taille = k; }
            return tous.filter((r) => r[2] + '/' + r[1] === taille).map((r) => r[0]);
        };

        // ── Référentiels ──
        const anomalies = [];
        const uniques = (a) => {
            const vus = new Map();
            for (const x of a) if (x.num && !vus.has(x.num)) vus.set(x.num, x);
            return [...vus.values()].sort((x, y) => (x.num < y.num ? -1 : 1));
        };
        const comptes = uniques(lignes(T.compte).map((D) => ({
            num: texte(D, 13), total: v.getUint16(D + 14) !== 0, lib: texte(D + 16, 35) || '',
        })));
        const liens = {};
        for (const D of lignes(T.lien)) { const t = texte(D, 17), c = texte(D + 18, 13); if (t && c) (liens[t] ??= []).push(c); }
        const tiers = uniques(lignes(T.tiers).map((D) => ({
            num: texte(D, 17), lib: texte(D + 18, 35) || '', type: NATURES_TIERS[v.getUint16(D + 54)] || 'Autre', col: texte(D + 56, 13) || '',
        })));
        for (const t of tiers) if (!t.col) t.col = (liens[t.num] || [''])[0];
        const journaux = uniques(lignes(T.journal).map((D) => ({
            num: texte(D, 6), lib: texte(D + 8, 35) || '', cpt: texte(D + 44, 13) || '', type: '', D,
        })));
        const largeurJournal = ((actifs[T.journal] || [])[0] || [0, 0])[1];
        for (const j of journaux) {
            j.type = largeurJournal >= 60 ? (TYPES_JOURNAL[v.getUint16(j.D + 58)] || '') : '';
            j.an = journalDANouveaux(j.num, j.lib);
            delete j.D;
        }
        const reports = new Set(journaux.filter((j) => j.an).map((j) => j.num));

        // ── Écritures ──
        const ecritures = [];
        let illisibles = 0, nulles = 0;
        for (const D of lignes(T.ecriture)) {
            const per = jour(v.getUint16(D + 16)), j = v.getUint16(D + 18), sens = v.getUint16(D + 176), mt = v.getFloat64(D + 178);
            const jo = texte(D, 6), cpt = texte(D + 72, 13);
            const d = { a: per.a, m: per.m, d: j || 1 };
            if (!jo || !cpt || !bon(d) || sens > 1 || !Number.isFinite(mt) || Math.abs(mt) > 1e13) { illisibles++; continue; }
            const no = v.getUint32(D + 8), c = centimes(mt);
            if (c === 0) { nulles++; continue; }
            ecritures.push({ no, jo, date: iso(d), mois: per.a + '-' + deux(per.m), piece: texte(D + 22, 13) || '', ref: texte(D + 36, 17) || '', cpt, tiers: texte(D + 100, 17) || '', lib: texte(D + 118, 35) || '', c: sens ? -(c ?? 0) : (c ?? 0), sens, trop: c === null, brut: mt, v: null });
        }
        if (illisibles) anomalies.push(illisibles + ' enregistrement(s) d\'écriture illisible(s) dans le fichier, non repris.');

        // ── Analytique : chaque ventilation porte le n° de son écriture ──
        const sections = [], vuesSections = new Set();
        for (const D of lignes(T.section)) {
            const plan = v.getUint16(D), code = texte(D + 2, 13), lib = texte(D + 16, 35) || '';
            if (!code || plan < 1 || plan > 99 || vuesSections.has(plan + '|' + code)) continue;
            vuesSections.add(plan + '|' + code);
            sections.push([plan, code, lib || code]);
        }
        const lignesV = lignes(T.ventilation), parNo = new Map();
        let doublons = 0;
        for (const e of ecritures) { if (!e.no || parNo.has(e.no)) doublons++; else parNo.set(e.no, e); }
        let ventilations = 0, orphelines = 0, sectionsInconnues = 0;
        if (!doublons) {
            for (const D of lignesV) {
                const e = parNo.get(v.getUint32(D)), plan = v.getUint16(D + 4), code = texte(D + 8, 13), c = centimes(v.getFloat64(D + 22));
                if (!e || !code || c === null) { orphelines++; continue; }
                if (c === 0) continue;
                if (!vuesSections.has(plan + '|' + code)) { sectionsInconnues++; continue; }
                (e.v ??= []).push([plan, code, texteMontant(c)]);
                ventilations++;
            }
        } else if (lignesV.length) {
            orphelines = lignesV.length;
        }
        if (orphelines) anomalies.push(orphelines + ' ventilation(s) analytique(s) sans écriture correspondante, non reprise(s).');
        if (sectionsInconnues) anomalies.push(sectionsInconnues + ' ventilation(s) sur une section absente du plan analytique, non reprise(s).');

        // ── Dossier et exercices ──
        let nom = '', exercices = [];
        const f = v.getUint32(20);
        if (f + 420 < n) {
            nom = texte(f + 8, 35) || '';
            for (let i = 0; i < 5; i++) {
                const a = v.getUint16(f + 380 + 2 * i), z = v.getUint16(f + 390 + 2 * i);
                if (a && z && z > a && bon(jour(a)) && bon(jour(z))) exercices.push({ debut: iso(jour(a)), fin: iso(jour(z)) });
            }
        }
        // La fiche ne donne que cinq exercices. Une écriture plus ancienne ou plus
        // récente reçoit le sien, dans la suite des exercices connus.
        const horsFiche = new Set();
        for (const e of ecritures) if (!exercices.some((x) => e.date >= x.debut && e.date <= x.fin)) horsFiche.add(e.date);
        for (const date of [...horsFiche].sort()) {
            if (exercices.some((x) => date >= x.debut && date <= x.fin)) continue;
            const x = exerciceDeduit(date, exercices);
            exercices.push(x);
            if (f) anomalies.push('Exercice du ' + x.debut.split('-').reverse().join('/') + ' au ' + x.fin.split('-').reverse().join('/') + ' : absent de la fiche du dossier Sage, ses dates sont déduites des écritures. Vérifiez-les.');
        }
        exercices.sort((x, y) => (x.debut < y.debut ? -1 : 1));
        if (!ecritures.length && !comptes.length) {
            throw Error("Aucune table comptable reconnue. La version de Sage qui a créé ce fichier utilise peut-être une structure différente.");
        }

        // ── Clé et empreinte de chaque écriture ──
        const rang = {};
        for (const e of ecritures) {
            e.x = exercices.findIndex((x) => e.date >= x.debut && e.date <= x.fin);
            e.r = reports.has(e.jo) && e.x >= 0 && e.date === exercices[e.x].debut;
            const contenu = [e.jo, e.date, e.piece, e.ref, e.cpt, e.tiers, e.lib, e.sens, e.trop ? e.brut : e.c, (e.v || []).map((a) => a.join(':')).join(',')].join('\u0001');
            e.h = empreinte(contenu);
            if (doublons) {
                // Numéros internes absents ou répétés : la clé vient du contenu.
                const k = e.x + '|' + e.h;
                rang[k] = (rang[k] || 0) + 1;
                e.cle = 'c' + e.h + '-' + rang[k];
            } else {
                e.cle = 'n' + e.no;
            }
        }
        const horsDates = ecritures.filter((e) => e.x < 0).length;
        if (horsDates) anomalies.push(horsDates + ' écriture(s) datée(s) hors de tout exercice, non reprise(s).');

        // ── Pièces équilibrées ──
        const { pieces, ecartees } = enPieces(ecritures.filter((e) => e.x >= 0));

        for (const x of exercices) Object.assign(x, { lignes: 0, debit: 0, credit: 0, premier: null, dernier: null, reports: 0 });
        for (const p of pieces) for (const e of p) {
            const x = exercices[e.x];
            x.lignes++;
            if (e.sens) x.credit -= e.c; else x.debit += e.c;
            if (e.r) x.reports++;
            if (!x.premier || e.date < x.premier) x.premier = e.date;
            if (!x.dernier || e.date > x.dernier) x.dernier = e.date;
        }

        return {
            fichier: nomFichier || '', nom, exercices, comptes, tiers, journaux, sections,
            pieces, ecartees, ventilations, nulles, anomalies, cleParContenu: doublons > 0,
        };
    }

    /** « 2025-06-30 » décalé de tant de mois ou de jours. */
    function decaler(date, mois, jours) {
        const [a, m, d] = date.split('-').map(Number);
        return new Date(Date.UTC(a, m - 1 + mois, d + jours)).toISOString().slice(0, 10);
    }

    /**
     * L'exercice d'une date que la fiche ne couvre pas : douze mois, à la suite
     * des exercices connus et sans en mordre un. Sans repère, l'année civile.
     */
    function exerciceDeduit(date, connus) {
        const avant = connus.filter((x) => x.fin < date).sort((x, y) => (x.fin > y.fin ? -1 : 1))[0];
        const apres = connus.filter((x) => x.debut > date).sort((x, y) => (x.debut < y.debut ? -1 : 1))[0];
        if (avant) {
            let debut = decaler(avant.fin, 0, 1);
            for (let suivant; (suivant = decaler(debut, 12, 0)) <= date;) debut = suivant;
            const fin = decaler(debut, 12, -1);
            return { debut, fin: apres && fin >= apres.debut ? decaler(apres.debut, 0, -1) : fin };
        }
        if (apres) {
            let suite = apres.debut;
            for (let precedent; (precedent = decaler(suite, -12, 0)) > date;) suite = precedent;
            return { debut: decaler(suite, -12, 0), fin: decaler(suite, 0, -1) };
        }
        return { debut: date.slice(0, 4) + '-01-01', fin: date.slice(0, 4) + '-12-31' };
    }

    /**
     * Regroupe les écritures en pièces, dans l'ordre où l'on peut s'y fier :
     *  1. même journal, même mois, même n° de pièce, si le total est nul ;
     *  2. parmi le reste, même référence, si le total est nul ;
     *  3. parmi le reste, dans l'ordre de saisie, une coupe à chaque solde nul.
     * Ce qui ne s'équilibre d'aucune façon est écarté, et montré.
     */
    function enPieces(ecritures) {
        const parMois = new Map();
        for (const e of ecritures) {
            const k = e.x + '|' + e.jo + '|' + e.mois;
            let g = parMois.get(k);
            if (!g) parMois.set(k, g = []);
            g.push(e);
        }
        const pieces = [], ecartees = [];
        const solde = (g) => g.reduce((s, e) => s + e.c, 0);
        const sain = (g) => !g.some((e) => e.trop);
        const trier = (groupe, champ) => {
            const par = new Map(), reste = [];
            for (const e of groupe) {
                if (!e[champ]) { reste.push(e); continue; }
                let g = par.get(e[champ]);
                if (!g) par.set(e[champ], g = []);
                g.push(e);
            }
            for (const g of par.values()) {
                if (solde(g) === 0 && sain(g)) pieces.push(g); else for (const e of g) reste.push(e);
            }
            return reste.sort((a, b) => a.no - b.no);
        };
        for (const groupe of parMois.values()) {
            groupe.sort((a, b) => a.no - b.no);
            let reste = trier(groupe, 'piece');
            if (reste.length) reste = trier(reste, 'ref');
            let g = [], s = 0;
            for (const e of reste) {
                g.push(e); s += e.c;
                if (s === 0 && sain(g)) { pieces.push(g); g = []; }
            }
            if (g.length) ecartees.push(g);
        }
        pieces.sort((a, b) => (a[0].date < b[0].date ? -1 : a[0].date > b[0].date ? 1 : a[0].no - b[0].no));
        return { pieces, ecartees };
    }

    /** Une écriture telle qu'elle part au serveur (tableau court : 100 000 lignes doivent passer). */
    function versServeur(e) {
        const l = [e.cle, e.h, e.jo, e.date, e.piece, e.ref, e.cpt, e.tiers, e.lib, e.sens, texteMontant(e.sens ? -e.c : e.c), e.r ? 1 : 0];
        if (e.v) l.push(e.v);
        return l;
    }

    /**
     * Ce qui a changé depuis le dernier dépôt.
     *
     * connues : { indice d'exercice : { clé : empreinte } }, envoyé par le serveur.
     * ignorees : { indice d'exercice : 'tout' | 'reports' }, ce qui ne se reprend pas.
     */
    function comparer(dossier, connues, ignorees) {
        const bilan = { nouvelles: 0, modifiees: 0, identiques: 0, ignorees: 0, supprimees: {}, nbSupprimees: 0, pieces: [], totaux: {} };
        const vues = {};
        for (const p of dossier.pieces) {
            const x = p[0].x, regle = (ignorees || {})[x];
            const base = (connues || {})[x] || {};
            const garde = regle === 'tout' ? [] : regle === 'reports' ? p.filter((e) => !e.r) : p;
            bilan.ignorees += p.length - garde.length;
            // Laissé de côté par choix n'est pas supprimé dans Sage.
            if (garde.length !== p.length) for (const e of p) (vues[x] ??= new Set()).add(e.cle);
            if (garde.length !== p.length && garde.length) { bilan.ignorees += garde.length; continue; }
            let change = false;
            for (const e of garde) {
                (vues[x] ??= new Set()).add(e.cle);
                const t = ((bilan.totaux[x] ??= {})[e.jo] ??= [0, 0, 0]);
                t[0]++; if (e.sens) t[2] -= e.c; else t[1] += e.c;
                const h = Object.prototype.hasOwnProperty.call(base, e.cle) ? base[e.cle] : null;
                if (h === null) { bilan.nouvelles++; change = true; } else if (h !== e.h) { bilan.modifiees++; change = true; } else bilan.identiques++;
            }
            if (change) bilan.pieces.push(p);
        }
        for (const x of Object.keys(connues || {})) {
            if ((ignorees || {})[x] === 'tout') continue;
            const absentes = Object.keys(connues[x]).filter((k) => !(vues[x] && vues[x].has(k)));
            if (absentes.length) { bilan.supprimees[x] = absentes; bilan.nbSupprimees += absentes.length; }
        }
        for (const x of Object.keys(bilan.totaux)) for (const j of Object.keys(bilan.totaux[x])) {
            const t = bilan.totaux[x][j];
            bilan.totaux[x][j] = [t[0], texteMontant(t[1]), texteMontant(t[2])];
        }
        return bilan;
    }

    /**
     * Combien d'écritures du fichier sont déjà là, saisies ou importées par
     * l'ancienne voie ? presentes : liste de « date|compte|débit|crédit ».
     */
    function reconnaitre(dossier, x, presentes) {
        const sac = new Map();
        const cle = (d, c, m) => d + '|' + c.replace(/0+$/, '') + '|' + m;
        for (const l of presentes) { const [d, c, deb, cre] = l.split('|'); const k = cle(d, c, deb + '|' + cre); sac.set(k, (sac.get(k) || 0) + 1); }
        let trouvees = 0;
        for (const p of dossier.pieces) for (const e of p) {
            if (e.x !== x) continue;
            const m = texteMontant(e.sens ? -e.c : e.c), k = cle(e.date, e.cpt, e.sens ? '0.00|' + m : m + '|0.00');
            const r = sac.get(k);
            if (r) { trouvees++; sac.set(k, r - 1); }
        }
        return trouvees;
    }

    /** Des lots de pièces entières, d'environ « taille » lignes chacun. */
    function enLots(pieces, taille) {
        const lots = [];
        let lot = [], nb = 0;
        for (const p of pieces) {
            if (nb && nb + p.length > taille) { lots.push(lot); lot = []; nb = 0; }
            lot.push(p); nb += p.length;
        }
        if (nb) lots.push(lot);
        return lots;
    }

    const LecteurMae = { lire, comparer, reconnaitre, enLots, versServeur, texteMontant, centimes, empreinte, journalDANouveaux };

    if (typeof WorkerGlobalScope !== 'undefined' && racine instanceof WorkerGlobalScope) {
        racine.onmessage = async (m) => {
            try {
                racine.postMessage({ ok: true, dossier: lire(await m.data.arrayBuffer(), m.data.name) });
            } catch (e) {
                racine.postMessage({ ok: false, erreur: e && e.message ? e.message : 'Lecture impossible.' });
            }
        };
    } else {
        racine.LecteurMae = LecteurMae;
    }
})(globalThis);
