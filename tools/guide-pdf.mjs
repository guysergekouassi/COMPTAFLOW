#!/usr/bin/env node
// Rend le guide d'utilisation en PDF avec Chromium (Playwright).
//
//   node tools/guide-pdf.mjs <page.html> <sortie.pdf>
//
// Normalement appelé par `php artisan guide:pdf` (ou `npm run guide:pdf`), qui produit
// la page HTML à partir de la vue guides.guide_pdf puis écrit public/assets/guide/guide-comptaflow.pdf.
//
// Deux passes : la première sert à lire, dans le PDF, la page où commence chaque chapitre
// (destinations nommées créées par les liens du sommaire) ; ces numéros sont ensuite posés
// dans le sommaire ([data-page-de]) et la seconde passe écrit le PDF définitif.
// Playwright est cherché dans le projet, puis dans les modules globaux de npm.

import { createRequire } from 'node:module';
import { execSync } from 'node:child_process';
import { existsSync, writeFileSync, statSync } from 'node:fs';
import { resolve, join } from 'node:path';
import { pathToFileURL } from 'node:url';

const [, , entree, sortie] = process.argv;
if (!entree || !sortie) {
    console.error('Usage : node tools/guide-pdf.mjs <page.html> <sortie.pdf>');
    process.exit(2);
}
if (!existsSync(entree)) {
    console.error(`Page introuvable : ${entree}`);
    process.exit(2);
}

function chargerPlaywright() {
    const bases = [join(process.cwd(), 'package.json')];
    try {
        bases.push(join(execSync('npm root -g', { encoding: 'utf8' }).trim(), 'noop.js'));
    } catch { /* npm absent : on s'en tient au projet et à NODE_PATH */ }
    for (const dossier of (process.env.NODE_PATH || '').split(':').filter(Boolean)) {
        bases.push(join(dossier, 'noop.js'));
    }
    for (const base of bases) {
        try {
            return createRequire(base)('playwright');
        } catch { /* essai suivant */ }
    }
    console.error("Playwright est introuvable. Installez-le dans le projet (npm i -D playwright) ou globalement, avec son navigateur Chromium.");
    process.exit(3);
}

const PDF = {
    preferCSSPageSize: true,
    printBackground: true,
    outline: true,
    tagged: true,
};

// Lit dans le PDF la page (1, 2…) de chaque destination nommée (= ancre d'un chapitre).
function pagesDesAncres(tampon) {
    const texte = tampon.toString('latin1');
    const objets = new Map();
    const re = /(\d+) 0 obj\b([\s\S]*?)endobj/g;
    let m;
    while ((m = re.exec(texte))) objets.set(Number(m[1]), m[2]);

    // Ordre des pages : arbre /Pages à partir du catalogue.
    const catalogue = [...objets.values()].find((o) => /\/Type\s*\/Catalog\b/.test(o)) || '';
    const racine = Number((catalogue.match(/\/Pages\s+(\d+) 0 R/) || [])[1]);
    const ordre = [];
    const parcourir = (num) => {
        const o = objets.get(num) || '';
        if (/\/Type\s*\/Pages\b/.test(o)) {
            const kids = (o.match(/\/Kids\s*\[([^\]]*)\]/) || [])[1] || '';
            for (const k of kids.matchAll(/(\d+) 0 R/g)) parcourir(Number(k[1]));
        } else {
            ordre.push(num);
        }
    };
    if (racine) parcourir(racine);
    const indexPage = new Map(ordre.map((num, i) => [num, i + 1]));

    // Destinations nommées : une par ancre de chapitre (liens du sommaire).
    const pages = {};
    const lireNoms = (corps) => {
        const noms = (corps.match(/\/Names\s*\[([\s\S]*)\]/) || [])[1];
        if (noms) {
            const paire = /\(((?:\\.|[^\\)])*)\)\s*(?:\[\s*(\d+) 0 R|(\d+) 0 R)/g;
            let p;
            while ((p = paire.exec(noms))) {
                let pageRef = p[2] ? Number(p[2]) : null;
                if (!pageRef && p[3]) {
                    const dest = objets.get(Number(p[3])) || '';
                    pageRef = Number((dest.match(/\[\s*(\d+) 0 R/) || [])[1]);
                }
                if (pageRef && indexPage.has(pageRef)) pages[p[1]] = indexPage.get(pageRef);
            }
        }
        const kids = (corps.match(/\/Kids\s*\[([^\]]*)\]/) || [])[1];
        if (kids) for (const k of kids.matchAll(/(\d+) 0 R/g)) lireNoms(objets.get(Number(k[1])) || '');
    };
    // Forme « dictionnaire » (celle de Chromium) : /Dests N 0 R dans le catalogue, << /ancre [page /XYZ …] … >>.
    const dests = objets.get(Number((catalogue.match(/\/Dests\s+(\d+) 0 R/) || [])[1])) || '';
    for (const d of dests.matchAll(/\/([^\s\/\[\]<>()]+)\s*\[\s*(\d+) 0 R/g)) {
        const nom = d[1].replace(/#([0-9a-fA-F]{2})/g, (_, h) => String.fromCharCode(parseInt(h, 16)));
        if (indexPage.has(Number(d[2]))) pages[nom] = indexPage.get(Number(d[2]));
    }
    // Forme « arbre de noms » : /Names [(ancre) [page …] …], éventuellement en /Kids.
    for (const o of objets.values()) {
        if (/\/Names\s*\[/.test(o) && !/\/Type\s*\/Catalog\b/.test(o)) lireNoms(o);
    }
    return { pages, total: ordre.length };
}

const { chromium } = chargerPlaywright();
const navigateur = await chromium.launch();
try {
    const page = await navigateur.newPage();
    await page.goto(pathToFileURL(resolve(entree)).href, { waitUntil: 'load' });
    await page.evaluate(async () => {
        await document.fonts.ready;
        await Promise.all([...document.images].map((img) => (img.complete ? null : img.decode().catch(() => null))));
    });

    // Passe 1 : où tombe chaque chapitre ?
    const brouillon = await page.pdf(PDF);
    if (process.env.GUIDE_PDF_BROUILLON) writeFileSync(process.env.GUIDE_PDF_BROUILLON, brouillon);
    const { pages, total } = pagesDesAncres(brouillon);
    const attendues = await page.$$eval('[data-page-de]', (els) => els.map((e) => e.dataset.pageDe));
    const manquantes = attendues.filter((a) => !pages[a]);
    if (manquantes.length) {
        console.error(`Pages introuvables pour : ${manquantes.join(', ')}`);
        process.exit(4);
    }
    await page.evaluate((p) => {
        document.querySelectorAll('[data-page-de]').forEach((e) => { e.textContent = p[e.dataset.pageDe]; });
    }, pages);

    // Passe 2 : le PDF définitif, avec signets et liens du sommaire.
    const tampon = await page.pdf(PDF);
    const verif = pagesDesAncres(tampon);
    const decales = attendues.filter((a) => verif.pages[a] !== pages[a]);
    if (decales.length) {
        console.error(`La mise en page a bougé entre les deux passes (${decales.join(', ')}).`);
        process.exit(5);
    }
    writeFileSync(sortie, tampon);
    console.log(`${sortie} : ${verif.total} pages, ${Math.round(statSync(sortie).size / 1024)} Ko, ${attendues.length} chapitres au sommaire.`);
    if (total !== verif.total) console.log(`(passe 1 : ${total} pages)`);
} finally {
    await navigateur.close();
}
