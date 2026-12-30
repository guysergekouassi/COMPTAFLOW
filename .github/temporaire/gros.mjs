// Dossier FICTIF de la taille d'un vrai : 46 000 écritures, 3 exercices, analytique.
import { writeFileSync } from 'node:fs';
import { fabriquer } from '../../tests/js/fabrique-mae.mjs';
const comptes = [], tiers = [], journaux = [['ACH', 'Achats', '', 0], ['VTE', 'Ventes', '', 1], ['BQE-01', 'Banque', '521000', 2], ['BQE-02', 'Caisse', '571000', 2], ['OD', 'Opérations diverses', '', 3], ['RAN', 'Report à nouveau', '', 3]];
comptes.push(['401000', 'Fournisseurs'], ['411000', 'Clients'], ['445000', 'TVA'], ['521000', 'Banque'], ['571000', 'Caisse']);
for (let i = 0; i < 120; i++) comptes.push([String(601000 + i), 'Charge ' + i], [String(701000 + i), 'Produit ' + i]);
for (let i = 1; i <= 280; i++) tiers.push(i % 2 ? [String(401000 + i), 'Fournisseur ' + i, 1, '401000'] : ['CL' + i, 'Client ' + i, 0, '411000']);
const sections = []; for (let p = 1; p <= 3; p++) for (const s of ['NORD', 'SUD', 'EST']) sections.push([p, s, s + ' ' + p]);
let no = 0; const e = []; let g = 7; const h = (n) => (g = (g * 1103515245 + 12345) % 2147483648) % n;
for (let k = 0; k < 15400; k++) {
    const a = 2024 + (k % 3), m = 1 + h(12), d = 1 + h(28), date = `${a}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`, piece = String(k), ref = 'R' + k, mt = 1000 + h(9000000) + h(100) / 100, tva = h(5000), lib = 'Facture fictive ' + k;
    const t = tiers[2 * h(140)], c = String(601000 + h(120));
    e.push({ no: ++no, jo: 'ACH', date, piece, ref, cpt: c, lib, debit: mt, ventilations: k % 3 ? [] : [[1 + h(3), ['NORD', 'SUD', 'EST'][h(3)], mt]] },
        { no: ++no, jo: 'ACH', date, piece, ref, cpt: '445000', lib, debit: tva || 1 },
        { no: ++no, jo: 'ACH', date, piece, ref, cpt: '401000', tiers: t[0], lib, credit: Math.round((mt + (tva || 1)) * 100) / 100 });
}
writeFileSync(process.argv[2], Buffer.from(fabriquer({ nom: 'NEGOCE FICTIF DU LAC', exercices: [['2024-01-01', '2024-12-31'], ['2025-01-01', '2025-12-31'], ['2026-01-01', '2026-12-31']], comptes, tiers, journaux, sections, ecritures: e })));
console.log(e.length, 'écritures');
