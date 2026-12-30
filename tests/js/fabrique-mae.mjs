/*
 * Fabrique un dossier Sage .mae FICTIF, au format lu par
 * public/js/sage-mae/lecteur-mae.js. Aucune donnée réelle : les essais du
 * dépôt n'en contiennent jamais.
 */
const MAC = { 'é': 0x8e, 'è': 0x8f, 'ê': 0x90, 'à': 0x88, 'ç': 0x8d, 'ô': 0x99, '°': 0xa1 };

export function fabriquer({ nom, exercices, comptes = [], tiers = [], journaux = [], sections = [], ecritures = [], bruit = true }) {
    const morceaux = [];
    let place = 2048;
    const jour = (iso) => { const [a, m, d] = iso.split('-').map(Number); return ((a - 1900) << 9) | (m << 5) | d; };
    const texte = (b, p, s, max) => {
        const o = [...String(s ?? '')].map((c) => MAC[c] ?? c.charCodeAt(0));
        if (o.length > max) throw Error('trop long : ' + s);
        b[p] = o.length; o.forEach((c, i) => { b[p + 1 + i] = c; });
    };
    const poser = (octets) => { morceaux.push([place, octets]); place += octets.length; return place - octets.length; };
    const enregistrement = (table, champs, marge, remplir, etat = 1) => {
        const taille = champs + marge, b = Buffer.alloc(taille + 8);
        b.writeUInt16BE(taille, 0); b[2] = etat; b[3] = table; b.writeUInt16BE(champs, 4);
        b.writeUInt16BE(jour('2026-01-02'), 12); b.write('MA30', 18, 'latin1');
        const D = taille + 6 - champs;
        remplir(b, D);
        return poser(b);
    };

    // Fiche du dossier : nom et exercices.
    const fiche = Buffer.alloc(460);
    texte(fiche, 8, nom, 35);
    exercices.forEach(([a, z], i) => { fiche.writeUInt16BE(jour(a), 380 + 2 * i); fiche.writeUInt16BE(jour(z), 390 + 2 * i); });
    const ficheEn = poser(fiche);

    comptes.forEach(([num, lib, total]) => enregistrement(1, 126, 66, (b, D) => { texte(b, D, num, 13); b.writeUInt16BE(total ? 1 : 0, D + 14); texte(b, D + 16, lib, 35); }));
    sections.forEach(([plan, code, lib]) => enregistrement(6, 124, 82, (b, D) => { b.writeUInt16BE(plan, D); texte(b, D + 2, code, 13); texte(b, D + 16, lib, 35); }));
    tiers.forEach(([num, lib, type, col]) => {
        enregistrement(10, 1302, 106, (b, D) => { texte(b, D, num, 17); texte(b, D + 18, lib, 35); b.writeUInt16BE(type, D + 54); texte(b, D + 56, col, 13); });
        enregistrement(11, 32, 30, (b, D) => { texte(b, D, num, 17); texte(b, D + 18, col, 13); });
    });
    journaux.forEach(([num, lib, cpt, type]) => enregistrement(20, 78, 50, (b, D) => { texte(b, D, num, 6); texte(b, D + 8, lib, 35); texte(b, D + 44, cpt, 13); b.writeUInt16BE(type, D + 58); }));
    ecritures.forEach((e) => {
        const [a, m, d] = e.date.split('-');
        enregistrement(39, 324, 78, (b, D) => {
            texte(b, D, e.jo, 6); b.writeUInt32BE(e.no, D + 8);
            b.writeUInt16BE(jour(a + '-' + m + '-01'), D + 16); b.writeUInt16BE(Number(d), D + 18);
            texte(b, D + 22, e.piece, 13); texte(b, D + 36, e.ref, 17); texte(b, D + 72, e.cpt, 13); texte(b, D + 100, e.tiers, 17); texte(b, D + 118, e.lib, 35);
            b.writeUInt16BE(e.credit !== undefined ? 1 : 0, D + 176); b.writeDoubleBE(e.credit ?? e.debit, D + 178);
        });
        (e.ventilations || []).forEach(([plan, code, montant], i) => enregistrement(40, 38, 30, (b, D) => {
            b.writeUInt32BE(e.no, D); b.writeUInt16BE(plan, D + 4); b.writeUInt16BE(i + 1, D + 6); texte(b, D + 8, code, 13); b.writeDoubleBE(montant, D + 22);
        }));
    });
    if (bruit) {
        // Des octets qui ressemblent à un enregistrement sans en être un, avec
        // une taille assez grande pour avaler tout ce qui suit.
        const faux = Buffer.alloc(64);
        faux.writeUInt16BE(64000, 0); faux[2] = 1; faux[3] = 39; faux.writeUInt16BE(11776, 4); faux.writeUInt16BE(7, 6); faux.write('AB12', 18, 'latin1');
        poser(faux);
    }
    poser(Buffer.alloc(4096));

    const fichier = Buffer.alloc(place);
    fichier.write('CPTA', 8, 'latin1'); fichier.writeUInt32BE(ficheEn, 20);
    for (const [p, b] of morceaux) b.copy(fichier, p);
    return fichier.buffer.slice(fichier.byteOffset, fichier.byteOffset + fichier.length);
}

/** Un petit négoce inventé, sur deux exercices, avec analytique. */
export function negoceFictif() {
    let no = 0;
    const l = (jo, date, piece, ref, cpt, montants, plus = {}) => ({ no: ++no, jo, date, piece, ref, cpt, lib: 'Ligne ' + piece, ...montants, ...plus });
    return {
        nom: 'NEGOCE FICTIF DU LAC',
        exercices: [['2025-01-01', '2025-12-31'], ['2026-01-01', '2026-12-31']],
        comptes: [['40', 'Total fournisseurs', true], ['101000', 'Capital'], ['401000', 'Fournisseurs'], ['411000', 'Clients'], ['445000', 'TVA'], ['521000', 'Banque du Lac'], ['571000', 'Caisse'], ['601000', 'Achats'], ['701000', 'Ventes']],
        sections: [[1, 'NORD', 'Dépôt nord'], [1, 'SUD', 'Dépôt sud'], [2, 'NORD', 'Équipe nord'.replace('É', 'E')]],
        tiers: [['401001', 'Grossiste Exemple', 1, '401000'], ['CLAWA', 'Awa Modèle', 0, '411000'], ['PAUL', 'Paul Essai', 2, '421000']],
        journaux: [['ACH', 'Achats', '', 0], ['VTE', 'Ventes', '', 1], ['BQE-01', 'Banque du Lac', '521000', 2], ['BQE-02', 'Caisse du dépôt', '571000', 2], ['OD', 'Opérations diverses', '', 3], ['RAN', 'Report à nouveau', '', 3]],
        ecritures: [
            l('ACH', '2025-03-10', '1', 'FA1', '601000', { debit: 100000.25 }, { ventilations: [[1, 'NORD', 60000.25], [1, 'SUD', 40000], [2, 'NORD', 100000.25]] }),
            l('ACH', '2025-03-10', '1', 'FA1', '445000', { debit: 18000.05 }),
            l('ACH', '2025-03-10', '1', 'FA1', '401000', { credit: 118000.30 }, { tiers: '401001' }),
            l('VTE', '2025-04-02', '7', 'V7', '411000', { debit: 250000 }, { tiers: 'CLAWA', lib: 'Vente réglée à terme' }),
            l('VTE', '2025-04-02', '7', 'V7', '701000', { credit: 250000 }),
            // Avoir saisi en négatif, comme Sage le permet.
            l('VTE', '2025-04-20', '8', 'AV8', '411000', { debit: -50000 }, { tiers: 'CLAWA' }),
            l('VTE', '2025-04-20', '8', 'AV8', '701000', { credit: -50000 }, { ventilations: [[1, 'SUD', -50000]] }),
            // N° de pièce mal saisi sur une ligne : la référence les réunit.
            l('BQE-01', '2025-05-05', '20', 'CHQ1', '521000', { debit: 200000 }),
            l('BQE-01', '2025-05-05', '21', 'CHQ1', '411000', { credit: 200000 }, { tiers: 'CLAWA' }),
            // Ni pièce ni référence : une coupe à chaque solde nul.
            l('OD', '2025-06-30', '', '', '571000', { debit: 300 }), l('OD', '2025-06-30', '', '', '521000', { credit: 300 }),
            l('OD', '2025-06-30', '', '', '571000', { debit: 450 }), l('OD', '2025-06-30', '', '', '521000', { credit: 450 }),
            l('RAN', '2026-01-01', '1', '', '521000', { debit: 199250 }), l('RAN', '2026-01-01', '1', '', '101000', { credit: 199250 }),
            l('ACH', '2026-02-11', '1', 'FA9', '601000', { debit: 7000 }), l('ACH', '2026-02-11', '1', 'FA9', '401000', { credit: 7000 }, { tiers: '401001' }),
        ],
    };
}
