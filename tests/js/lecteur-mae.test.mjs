// Lancer : node --test "tests/js/*.test.mjs"
import test from 'node:test';
import assert from 'node:assert/strict';
import '../../public/js/sage-mae/lecteur-mae.js';
import { fabriquer, negoceFictif } from './fabrique-mae.mjs';

const L = globalThis.LecteurMae;
const lire = (d) => L.lire(fabriquer(d), 'fictif.mae');
const connues = (d) => { const c = {}; d.pieces.flat().forEach((e) => { (c[e.x] ??= {})[e.cle] = e.h; }); return c; };

test('le dossier est lu en entier, le faux enregistrement ne fait rien perdre', () => {
    const s = negoceFictif(), d = lire(s);
    assert.equal(d.nom, 'NEGOCE FICTIF DU LAC');
    assert.equal(d.pieces.flat().length, s.ecritures.length);
    assert.equal(d.comptes.length, 9);
    assert.equal(d.comptes.filter((c) => c.total).length, 1);
    assert.deepEqual(d.tiers.map((t) => t.type), ['Fournisseur', 'Client', 'Salarié']);
    assert.deepEqual(d.journaux.map((j) => [j.num, j.type, j.an]), [['ACH', 'Achats', false], ['BQE-01', 'Trésorerie', false], ['BQE-02', 'Trésorerie', false], ['OD', 'Général', false], ['RAN', 'Général', true], ['VTE', 'Ventes', false]]);
    assert.equal(d.journaux[2].lib, 'Caisse du dépôt', 'les accents MacRoman');
    assert.deepEqual(d.anomalies, []);
    assert.equal(d.ventilations, 4);
    assert.equal(d.ecartees.length, 0);
});

test('les montants restent au centime, négatifs compris', () => {
    const l = lire(negoceFictif()).pieces.flat().map(L.versServeur);
    assert.equal(l.find((x) => x[0] === 'n1')[10], '100000.25');
    assert.equal(l.find((x) => x[0] === 'n3')[10], '118000.30');
    assert.equal(l.find((x) => x[0] === 'n6')[10], '-50000.00');
    assert.deepEqual(l.find((x) => x[0] === 'n1')[12], [[1, 'NORD', '60000.25'], [1, 'SUD', '40000.00'], [2, 'NORD', '100000.25']]);
    assert.equal(L.centimes(0.1 + 0.2), 30);
    assert.equal(L.centimes(12.345), null, 'une 3e décimale est signalée, pas arrondie');
    assert.equal(L.centimes(9876543210.55), 987654321055);
});

test('chaque pièce est équilibrée, même sans numéro ou avec une faute de frappe', () => {
    const d = lire(negoceFictif());
    for (const p of d.pieces) assert.equal(p.reduce((s, e) => s + e.c, 0), 0);
    const cles = d.pieces.map((p) => p.map((e) => e.cle).join('+'));
    assert.ok(cles.includes('n8+n9'), 'réunies par la référence');
    assert.ok(cles.includes('n10+n11') && cles.includes('n12+n13'), 'coupées à solde nul');
});

test('les reports à nouveau ne sont que ceux du premier jour, au journal des à-nouveaux', () => {
    const d = lire(negoceFictif());
    assert.deepEqual(d.pieces.flat().filter((e) => e.r).map((e) => e.cle), ['n14', 'n15']);
    assert.equal(d.exercices[1].reports, 2);
});

test('déposer le même fichier ne change rien ; un fichier modifié ne renvoie que la différence', () => {
    const s = negoceFictif(), d = lire(s), base = connues(d);
    let b = L.comparer(lire(s), base, {});
    assert.deepEqual([b.nouvelles, b.modifiees, b.identiques, b.nbSupprimees, b.pieces.length], [0, 0, 17, 0, 0]);

    s.ecritures[3].debit = 260000; s.ecritures[4].credit = 260000;         // montant corrigé
    s.ecritures.splice(9, 2);                                              // une pièce supprimée
    s.ecritures.push({ no: 90, jo: 'ACH', date: '2026-03-01', piece: '2', ref: 'FA10', cpt: '601000', lib: 'Neuve', debit: 10 }, { no: 91, jo: 'ACH', date: '2026-03-01', piece: '2', ref: 'FA10', cpt: '401000', lib: 'Neuve', credit: 10, tiers: '401001' });
    b = L.comparer(lire(s), base, {});
    assert.deepEqual([b.nouvelles, b.modifiees, b.nbSupprimees], [2, 2, 2]);
    assert.deepEqual(b.supprimees, { 0: ['n10', 'n11'] });
    assert.equal(b.pieces.flat().length, 4, 'seules les pièces touchées repartent');
    assert.deepEqual(b.totaux[1].ACH, [4, '7010.00', '7010.00']);
});

test('une ventilation changée change l\'empreinte', () => {
    const s = negoceFictif(), base = connues(lire(s));
    s.ecritures[0].ventilations[0][1] = 'SUD'; s.ecritures[0].ventilations[1][1] = 'NORD';
    assert.equal(L.comparer(lire(s), base, {}).modifiees, 1);
});

test('exercices et reports laissés de côté ne passent pas pour supprimés', () => {
    const d = lire(negoceFictif()), base = connues(d);
    const b = L.comparer(d, base, { 0: 'tout', 1: 'reports' });
    assert.equal(b.nbSupprimees, 0);
    assert.equal(b.identiques, 2);
    assert.equal(b.ignorees, 15);
});

test('une pièce déséquilibrée est écartée et montrée', () => {
    const s = negoceFictif();
    s.ecritures[1].debit += 5;
    const d = lire(s);
    assert.equal(d.ecartees.flat().length, 3);
    assert.equal(d.pieces.flat().length, 14);
});

test('des numéros internes répétés : la clé vient du contenu, sans doublon', () => {
    const s = negoceFictif();
    s.ecritures.forEach((e) => { e.no = 5; delete e.ventilations; });
    s.ecritures.push({ ...s.ecritures[15] }, { ...s.ecritures[16] });
    const d = lire(s);
    assert.equal(d.cleParContenu, true);
    assert.equal(new Set(d.pieces.flat().map((e) => e.x + e.cle)).size, 19);
    assert.equal(L.comparer(lire(s), connues(d), {}).identiques, 19);
});

test('les écritures déjà importées autrement sont comptées', () => {
    const d = lire(negoceFictif());
    assert.equal(L.reconnaitre(d, 1, ['2026-02-11|60100000|7000.00|0.00', '2026-02-11|401000|0.00|7000.00', '2026-02-11|401000|0.00|7000.00']), 2);
});

test('les fichiers qui ne sont pas un dossier comptable sont refusés en clair', () => {
    assert.throws(() => L.lire(new ArrayBuffer(9000)), /n'est pas un dossier/);
    const raccourci = new TextEncoder().encode('[CBASE]\nServeurSQL=SRV\nCreateur=CPTA' + ' '.repeat(600));
    assert.throws(() => L.lire(raccourci.buffer), /SQL Server/);
});

test('les lots gardent les pièces entières', () => {
    const d = lire(negoceFictif()), lots = L.enLots(d.pieces, 4);
    assert.equal(lots.flat().length, d.pieces.length);
    assert.ok(lots.every((l) => l.length === 1 || l.flat().length <= 4));
});

/** Une pièce de deux lignes à chaque date. */
function dossierSur(exercices, dates) {
    let no = 0;
    const ligne = (date, cpt, m) => ({ no: ++no, jo: 'OD', date, piece: String(no), ref: 'R' + date, cpt, lib: 'Essai', ...m });
    return { ...negoceFictif(), exercices, ecritures: dates.flatMap((d) => [ligne(d, '571000', { debit: 100.1 }), ligne(d, '521000', { credit: 100.1 })]) };
}
const annee = (a) => [a + '-01-01', a + '-12-31'];
const dates = (d) => d.exercices.map((x) => [x.debut, x.fin, x.lignes]);

test('un dossier de quatre ou cinq exercices est lu en entier', () => {
    for (const annees of [[2023, 2024, 2025, 2026], [2022, 2023, 2024, 2025, 2026]]) {
        const d = lire(dossierSur(annees.map(annee), annees.flatMap((a) => [a + '-01-01', a + '-12-31'])));
        assert.deepEqual(dates(d), annees.map((a) => [...annee(a), 4]));
        assert.deepEqual([d.anomalies, d.ecartees.length], [[], 0]);
    }
});

test('un exercice décalé, ou de plus de douze mois, garde ses dates', () => {
    const ex = [['2023-10-01', '2024-12-31'], ['2025-01-01', '2025-06-30'], ['2025-07-01', '2026-06-30']];
    const d = lire(dossierSur(ex, ['2023-10-01', '2024-12-31', '2025-06-30', '2025-07-01', '2026-06-30']));
    assert.deepEqual(dates(d), [[...ex[0], 4], [...ex[1], 2], [...ex[2], 4]]);
});

test('au-delà des cinq exercices de la fiche, les autres sont déduits et rien ne se perd', () => {
    const d = lire(dossierSur([2022, 2023, 2024, 2025, 2026].map(annee), ['2019-03-01', '2021-12-31', '2022-01-01', '2027-01-15']));
    assert.deepEqual(dates(d).filter((x) => x[2]), [[...annee(2019), 2], [...annee(2021), 2], [...annee(2022), 2], [...annee(2027), 2]]);
    assert.equal(d.anomalies.length, 3);

    // Exercices de juillet à juin : une année civile en mordrait deux.
    const juillet = [2021, 2022, 2023, 2024, 2025].map((a) => [a + '-07-01', a + 1 + '-06-30']);
    const j = lire(dossierSur(juillet, ['2019-06-30', '2020-07-01', '2021-06-30', '2021-07-01', '2026-07-01']));
    assert.deepEqual(dates(j).filter((x) => x[2]), [['2018-07-01', '2019-06-30', 2], ['2020-07-01', '2021-06-30', 4], ['2021-07-01', '2022-06-30', 2], ['2026-07-01', '2027-06-30', 2]]);
    assert.equal(j.pieces.flat().length, 10);

    // Un trou entre deux exercices connus.
    const t = lire(dossierSur([annee(2022), ['2023-04-01', '2024-03-31']], ['2023-02-10']));
    assert.deepEqual(dates(t)[1], ['2023-01-01', '2023-03-31', 2]);
});

test('sans exercice dans la fiche, chaque année civile des écritures en devient un', () => {
    const d = lire(dossierSur([], ['2023-05-01', '2024-05-01', '2025-05-01', '2026-05-01']));
    assert.deepEqual(dates(d), [2023, 2024, 2025, 2026].map((a) => [...annee(a), 2]));
});
