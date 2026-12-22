import { createRequire } from 'module';
const { chromium } = createRequire('/tmp/pw/')('playwright-core');
const b = await chromium.launch({ channel: 'chrome' });
for (const [nom, w, h] of [['ordinateur', 1400, 900], ['tablette', 820, 1100], ['telephone', 390, 844]]) {
  const p = await b.newPage({ viewport: { width: w, height: h } });
  const err = []; p.on('pageerror', e => err.push(String(e))); p.on('response', r => { if (r.status() >= 400) err.push(r.status() + ' ' + r.url()); });
  await p.goto('http://127.0.0.1:8000/guide', { waitUntil: 'networkidle' });
  const r = await p.evaluate(async () => {
    const casses = []; for (const i of document.images) { i.loading = 'eager'; try { await i.decode(); } catch { casses.push(i.src); } }
    const L = innerWidth, deborde = [], serre = [];
    for (const e of document.querySelectorAll('main *, .contenu *')) {
      const c = e.getBoundingClientRect(); if (!c.width) continue;
      let q = e, defile = false; while (q = q.parentElement) if (/auto|scroll|hidden/.test(getComputedStyle(q).overflowX)) defile = true;
      if (c.right > L + 1 && !defile) deborde.push(e.tagName + '.' + e.className + ' ' + Math.round(c.right));
      if (e.scrollWidth > e.clientWidth + 2 && e.clientWidth && getComputedStyle(e).display !== 'inline') serre.push(e.tagName + '.' + e.className);
    }
    const boite = s => { const e = document.querySelector(s); if (!e) return null; const c = e.getBoundingClientRect(), g = getComputedStyle(e); return [Math.round(c.x), Math.round(c.width), g.fontSize, g.fontFamily.slice(0, 30), g.color, g.backgroundColor]; };
    const imgs = [...document.querySelectorAll('section.chap img')].map(i => i.getBoundingClientRect().width);
    return { page: [document.documentElement.scrollWidth, L, document.documentElement.scrollHeight], images: document.images.length, imgMin: Math.min(...imgs), imgMax: Math.max(...imgs), casses,
      deborde: deborde.slice(0, 8), serre: [...new Set(serre)].slice(0, 8), partie: boite('.partie'), titre: boite('section.chap h2'), texte: boite('section.chap p'), figure: boite('section.chap figure'), chap: boite('section.chap'),
      liensMorts: [...document.querySelectorAll('a[href^="#"]')].filter(a => a.hash.length > 1 && !document.getElementById(decodeURIComponent(a.hash.slice(1)))).map(a => a.hash) };
  });
  console.log(nom, JSON.stringify(r, null, 1)); console.log('erreurs', nom, err);
  if (nom === 'ordinateur') {
    const vis = () => p.evaluate(() => [...document.querySelectorAll('section.chap')].filter(e => e.offsetParent !== null).length);
    console.log('chapitres visibles', await vis()); await p.fill('#q', 'lettrage'); await p.waitForTimeout(700);
    console.log('recherche lettrage :', await vis(), await p.textContent('#count'));
    await p.fill('#q', ''); await p.waitForTimeout(500); console.log('après effacement', await vis());
    const d = await p.request.get('http://127.0.0.1:8000/guide/telecharger'); console.log('pdf', d.status(), d.headers()['content-type'], (await d.body()).length);
  }
}
await b.close();
