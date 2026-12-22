import { createRequire } from 'module';
const { chromium } = createRequire('/tmp/pw/')('playwright-core');
const b = await chromium.launch({ channel: 'chrome' });
const p = await b.newPage({ viewport: { width: 1400, height: 900 } });
const erreurs = []; p.on('pageerror', e => erreurs.push(String(e)));
await p.goto('http://127.0.0.1:8000/guide', { waitUntil: 'networkidle' });
await p.screenshot({ path: 'sorties/guide-haut.png' });
for (const a of ['partie-3', 'creer-l-exercice-comptable', 'choisir-le-nombre-de-caracteres', 'saisir-une-ecriture', 'quatre-exemples-a-recopier']) {
  await p.evaluate(a => { document.documentElement.style.scrollBehavior = 'auto'; document.getElementById(a).scrollIntoView(); }, a);
  await p.waitForTimeout(900); await p.screenshot({ path: `sorties/guide-${a}.png` });
}
await p.fill('#q', 'lettrage'); await p.waitForTimeout(600); await p.evaluate(() => scrollTo(0, 0)); await p.screenshot({ path: 'sorties/guide-recherche.png' });
console.log('recherche :', await p.textContent('#count'));
const m = await b.newPage({ viewport: { width: 390, height: 844 } });
await m.goto('http://127.0.0.1:8000/guide', { waitUntil: 'networkidle' }); await m.screenshot({ path: 'sorties/guide-mobile.png' });
await m.evaluate(() => { document.documentElement.style.scrollBehavior = 'auto'; document.getElementById('choisir-le-nombre-de-caracteres').scrollIntoView(); }); await m.waitForTimeout(600); await m.screenshot({ path: 'sorties/guide-mobile-chapitre.png' });
console.log('largeur mobile', await m.evaluate(() => [document.documentElement.scrollWidth, innerWidth]));
console.log('images cassées', await p.evaluate(async () => { const r = []; for (const i of document.images) { i.loading = 'eager'; try { await i.decode(); } catch { r.push(i.src); } } return r; }));
console.log('erreurs', erreurs); await b.close();
