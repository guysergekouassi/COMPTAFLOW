// Écrit tests/Fixtures/sage/depots-fictifs.json : ce que l'écran envoie pour
// deux dépôts successifs d'un dossier inventé. Lancer : node tests/js/fabrique-fixture.mjs
import { writeFileSync } from 'node:fs';
import '../../public/js/sage-mae/lecteur-mae.js';
import { fabriquer, negoceFictif } from './fabrique-mae.mjs';

const L = globalThis.LecteurMae;
function depot(s) {
    const d = L.lire(fabriquer(s), 'fictif.mae');
    return {
        nom: d.nom,
        exercices: d.exercices.map(({ debut, fin, premier, dernier }) => ({ debut, fin, premier, dernier })),
        comptes: d.comptes.filter((c) => !c.total).map((c) => [c.num, c.lib]),
        tiers: d.tiers.map((t) => [t.num, t.lib, t.type, t.col]),
        journaux: d.journaux.map((j) => [j.num, j.lib, j.cpt, j.type, j.an]),
        sections: d.sections,
        pieces: d.pieces.map((p) => [p[0].x, p.map(L.versServeur)]),
        totaux: L.comparer(d, {}, {}).totaux,
    };
}
const un = negoceFictif(), deux = negoceFictif();
deux.comptes[7][1] = 'Achats de marchandises';                    // compte renommé
deux.tiers[1][1] = 'Awa Modèle et fils';                          // tiers renommé
deux.comptes.push(['602000', 'Achats de fournitures']);           // compte nouveau
deux.ecritures[3].debit = 260000; deux.ecritures[4].credit = 260000; // pièce corrigée
deux.ecritures[0].ventilations = [[1, 'NORD', 100000.25]];        // ventilation corrigée
deux.ecritures.splice(9, 2);                                       // pièce supprimée (n° 10 et 11)
deux.ecritures.push(
    { no: 90, jo: 'ACH', date: '2026-03-01', piece: '2', ref: 'FA10', cpt: '602000', lib: 'Neuve', debit: 1234.56 },
    { no: 91, jo: 'ACH', date: '2026-03-01', piece: '2', ref: 'FA10', cpt: '401000', lib: 'Neuve', credit: 1234.56, tiers: '401001' });
writeFileSync(new URL('../Fixtures/sage/depots-fictifs.json', import.meta.url), JSON.stringify({ un: depot(un), deux: depot(deux) }, null, 1));
