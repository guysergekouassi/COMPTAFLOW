<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Guide d'utilisation · ComptaFlow</title>
<meta name="description" content="Guide d'utilisation de ComptaFlow pas à pas : inscription, paramétrage, saisie, états financiers, liasse fiscale SN / SMT et fichier XML DGI.">
<link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}">
@include('guides.partials.styles', ['police' => fn ($f) => asset('assets/guide/fonts/' . $f)])
<style>
/* Page web : barre du haut, sommaire latéral, recherche */
.top{position:sticky;top:0;z-index:30;height:64px;background:rgba(255,255,255,.94);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
.top .in{height:100%;display:flex;align-items:center;gap:14px;padding:0 20px}
.brand{display:flex;align-items:center;gap:10px;font:800 17px var(--font-t);color:var(--navy);text-decoration:none;white-space:nowrap}
.brand svg{width:32px;height:32px}
.brand em{font-style:normal;font-weight:600;color:var(--muted);font-size:14px}
.search{position:relative;flex:1;max-width:520px;margin-left:auto}
.search .ico{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#8a99b5;width:17px;height:17px}
.search input{width:100%;height:42px;border:1.5px solid var(--line);border-radius:12px;padding:0 120px 0 40px;font:500 14.5px var(--font-b);background:var(--soft);color:var(--ink)}
.search input:focus{outline:none;border-color:var(--blue);background:#fff;box-shadow:0 0 0 4px rgba(31,90,224,.12)}
.search kbd{position:absolute;right:10px;top:50%;transform:translateY(-50%);font:600 11px var(--font-b);color:var(--muted);border:1px solid var(--line);border-radius:6px;padding:2px 6px;background:#fff}
.search input::-webkit-search-cancel-button{display:none}
.search .count{position:absolute;right:46px;top:50%;transform:translateY(-50%);font-size:12px;color:var(--muted)}
.tb-btn{display:inline-flex;align-items:center;gap:8px;height:42px;padding:0 14px;border-radius:12px;font:700 14px var(--font-b);text-decoration:none;white-space:nowrap;border:1px solid transparent}
.tb-btn .ico{width:17px;height:17px}
.tb-btn.pdf{background:var(--blue);color:#fff}
.tb-btn.pdf:hover{background:var(--blue-600)}
.tb-btn.clair{background:#fff;color:var(--navy);border-color:var(--line)}
.tb-btn.clair:hover{border-color:var(--blue)}
.tb-btn[aria-disabled="true"]{opacity:.5;pointer-events:none}
.menu-btn{display:none;width:42px;height:42px;border-radius:10px;border:1px solid var(--line);background:#fff;color:var(--navy);place-items:center}
.menu-btn .ico{width:20px;height:20px}
.layout{display:grid;grid-template-columns:300px 1fr;min-height:calc(100vh - 64px)}
.side{position:sticky;top:64px;height:calc(100vh - 64px);overflow:auto;border-right:1px solid var(--line);background:#fbfcfe;padding:20px 14px 40px}
.progress{margin:0 6px 14px;padding:14px;border-radius:14px;background:#fff;border:1px solid var(--line)}
.progress b{font:800 13px var(--font-t);color:var(--navy)}
.progress .bar{height:8px;border-radius:99px;background:#e8edf6;margin:8px 0 4px;overflow:hidden}
.progress .bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--blue),#4c86ff);border-radius:99px;transition:width .5s}
.progress small{color:var(--muted);font-size:12px}
.side h2{font:800 11px var(--font-b);letter-spacing:.12em;text-transform:uppercase;color:#8a99b5;margin:16px 10px 6px}
.side ol{list-style:none;margin:0;padding:0}
.side a{display:flex;gap:10px;align-items:center;padding:7px 10px;border-radius:10px;color:#34456a;text-decoration:none;font-size:14px;line-height:1.35}
.side a:hover{background:var(--blue-50)}
.side a.on{background:var(--blue);color:#fff}
.side a .num{flex:none;width:24px;height:24px;border-radius:7px;display:grid;place-items:center;font:800 11.5px var(--font-t);background:#eaf0fb;color:var(--blue)}
.side a.on .num{background:rgba(255,255,255,.2);color:#fff}
.side a.done .num{background:var(--ok);color:#fff}
.side a.hidden,.side h2.hidden{display:none}
main{min-width:0;padding:36px clamp(16px,4vw,64px) 100px}
.content{max-width:900px}
.backdrop{display:none}
.pied{margin-top:50px;padding-top:20px;border-top:1px solid var(--line);color:var(--muted);font-size:13.5px}
@media (max-width:980px){
  .layout{grid-template-columns:1fr}
  .menu-btn{display:grid}
  .side{position:fixed;left:0;top:64px;bottom:0;width:min(320px,86vw);z-index:40;transform:translateX(-105%);transition:transform .3s;box-shadow:20px 0 40px -20px rgba(8,26,66,.3)}
  .side.open{transform:none}
  .backdrop.show{display:block;position:fixed;inset:64px 0 0;background:rgba(8,26,66,.35);z-index:35}
  .brand em,.search kbd,.tb-btn .txt{display:none}
  .tb-btn{padding:0 11px}
  .search input{padding-right:50px}
  .search .count{right:12px}
  .first{grid-template-columns:1fr}
  .chap-head{flex-wrap:wrap}
  .done-btn{margin-left:64px}
  main{padding-top:24px}
}
@media (max-width:560px){.brand span{display:none}.intro{padding:20px}.steps>li{padding-left:52px}.top .in{gap:8px;padding:0 12px}}
@media (prefers-reduced-motion:reduce){html{scroll-behavior:auto}*{transition:none!important}}
@media print{.top,.side,.done-btn,.backdrop{display:none!important}.layout{display:block}}
</style>
</head>
<body>
@include('guides.partials.icones')

<header class="top"><div class="in">
    <button class="menu-btn" id="menuBtn" type="button" aria-label="Ouvrir le sommaire" aria-expanded="false" aria-controls="side"><svg class="ico"><use href="#i-menu"/></svg></button>
    <a class="brand" href="{{ route('landing.index') }}"><svg aria-hidden="true"><use href="#logo"/></svg><span>ComptaFlow <em>· Guide d'utilisation</em></span></a>
    <div class="search" role="search">
        <svg class="ico"><use href="#i-recherche"/></svg>
        <label for="q" style="position:absolute;left:-9999px">Rechercher dans le guide</label>
        <input id="q" type="search" placeholder="Rechercher : liasse, à-nouveaux, scan, lettrage…" autocomplete="off">
        <span class="count" id="count" aria-live="polite"></span><kbd>/</kbd>
    </div>
    <a class="tb-btn pdf" href="{{ route('guide.telecharger') }}" @unless($pdfDisponible) aria-disabled="true" @endunless download>
        <svg class="ico"><use href="#i-pdf"/></svg><span class="txt">Télécharger en PDF</span>
    </a>
    @auth
        @if(auth()->user()->isSuperAdmin())
            <a class="tb-btn clair" href="{{ route('guide.superadmin') }}" title="Guide du super administrateur"><svg class="ico"><use href="#i-aide"/></svg><span class="txt">Super admin</span></a>
        @endif
        <a class="tb-btn clair" href="{{ route('app.dashboard') }}"><svg class="ico"><use href="#i-retour"/></svg><span class="txt">Retour à l'application</span></a>
    @else
        <a class="tb-btn clair" href="{{ route('login') }}"><svg class="ico"><use href="#i-connexion"/></svg><span class="txt">Se connecter</span></a>
    @endauth
</div></header>

<div class="layout">
    <nav class="side" id="side" aria-label="Sommaire du guide">
        <div class="progress"><b>Ma progression</b><div class="bar"><i id="pbar"></i></div><small id="ptext">0 chapitre terminé sur {{ count($chapitres) }}</small></div>
        @foreach($parties as $partie => $liste)
            <h2 data-partie="{{ $partie }}">{{ $partie }}</h2>
            <ol>
                @foreach($liste as $ancre => $titre)
                    <li><a href="#{{ $ancre }}" data-lien="{{ $ancre }}"><span class="num">{{ $chapitres[$ancre][0] }}</span><span>{{ $titre }}</span></a></li>
                @endforeach
            </ol>
        @endforeach
    </nav>
    <div class="backdrop" id="backdrop"></div>

    <main id="main"><div class="content">
        <p class="empty" id="empty">Aucun chapitre ne contient ce mot. Essayez « exercice », « import », « XML » ou « habilitation ».</p>
        @include('guides.partials.contenu', ['pdf' => false])
        <p class="pied">ComptaFlow · Guide d'utilisation · édition du {{ now()->format('d/m/Y') }} · Assistance DC-KNOWING : 07 67 13 19 93 · it.dcknowing@gmail.com</p>
    </div></main>
</div>

<script>
(function () {
'use strict';
var chaps = [].slice.call(document.querySelectorAll('.chap'));
var parties = [].slice.call(document.querySelectorAll('.partie'));
var store = {
    get: function (k) { try { return JSON.parse(localStorage.getItem(k)); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
};
var done = store.get('cf-guide-fait') || {};
chaps.forEach(function (c) {
    c._link = document.querySelector('[data-lien="' + c.id + '"]');
    var b = document.createElement('button');
    b.className = 'done-btn'; b.type = 'button';
    c.querySelector('.chap-head').appendChild(b); c._btn = b;
    b.addEventListener('click', function () { done[c.id] = !done[c.id]; store.set('cf-guide-fait', done); paint(); });
});
function paint() {
    var n = 0;
    chaps.forEach(function (c) {
        var d = !!done[c.id]; if (d) n++;
        c._btn.setAttribute('aria-pressed', d);
        c._btn.innerHTML = d ? '<svg class="ico"><use href="#i-ok"/></svg> Terminé' : '<svg class="ico"><use href="#i-rond"/></svg> Marquer comme fait';
        if (c._link) c._link.classList.toggle('done', d);
    });
    document.getElementById('pbar').style.width = (n / chaps.length * 100) + '%';
    document.getElementById('ptext').textContent = n + (n > 1 ? ' chapitres terminés' : ' chapitre terminé') + ' sur ' + chaps.length;
}
paint();
/* Chapitre courant dans le sommaire */
if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) {
            if (e.isIntersecting) chaps.forEach(function (c) { if (c._link) c._link.classList.toggle('on', c === e.target); });
        });
    }, { rootMargin: '-20% 0px -70% 0px' });
    chaps.forEach(function (c) { io.observe(c); });
}
/* Sommaire sur mobile */
var side = document.getElementById('side'), btn = document.getElementById('menuBtn'), bd = document.getElementById('backdrop');
function toggle(o) { side.classList.toggle('open', o); bd.classList.toggle('show', o); btn.setAttribute('aria-expanded', o); }
btn.addEventListener('click', function () { toggle(!side.classList.contains('open')); });
bd.addEventListener('click', function () { toggle(false); });
side.addEventListener('click', function (e) { if (e.target.closest('a')) toggle(false); });
/* Recherche (sans accents, surlignage) */
var q = document.getElementById('q'), count = document.getElementById('count'), empty = document.getElementById('empty');
function norm(s) { return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
chaps.forEach(function (c) { c._norm = norm(c.textContent); });
function unmark() {
    document.querySelectorAll('main mark').forEach(function (m) { var t = document.createTextNode(m.textContent), p = m.parentNode; p.replaceChild(t, m); p.normalize(); });
}
function markIn(el, term) {
    var w = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null), nodes = [], n;
    while ((n = w.nextNode())) nodes.push(n);
    nodes.forEach(function (t) {
        var s = norm(t.nodeValue), i = s.indexOf(term);
        if (i < 0 || !t.nodeValue.trim() || t.parentNode.closest('button,svg')) return;
        var frag = document.createDocumentFragment(), last = 0, v = t.nodeValue;
        while (i >= 0) {
            frag.appendChild(document.createTextNode(v.slice(last, i)));
            var m = document.createElement('mark'); m.textContent = v.slice(i, i + term.length); frag.appendChild(m);
            last = i + term.length; i = s.indexOf(term, last);
        }
        frag.appendChild(document.createTextNode(v.slice(last)));
        t.parentNode.replaceChild(frag, t);
    });
}
var timer;
q.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 150); });
function run() {
    unmark();
    var term = norm(q.value.trim()), hits = 0;
    chaps.forEach(function (c) {
        var ok = !term || c._norm.indexOf(term) >= 0;
        c.classList.toggle('hidden', !ok); if (c._link) c._link.classList.toggle('hidden', !ok);
        if (ok && term) { hits++; markIn(c, term); }
    });
    parties.forEach(function (p) {
        var vis = false, el = p.nextElementSibling;
        while (el && !el.classList.contains('partie')) { if (el.classList.contains('chap') && !el.classList.contains('hidden')) vis = true; el = el.nextElementSibling; }
        p.classList.toggle('hidden', !vis);
        var h = side.querySelector('h2[data-partie="' + p.dataset.partie + '"]'); if (h) h.classList.toggle('hidden', !vis);
    });
    document.querySelector('.intro').classList.toggle('hidden', !!term);
    count.textContent = term ? hits + ' chap.' : '';
    empty.classList.toggle('show', !!term && !hits);
}
document.addEventListener('keydown', function (e) {
    if (e.key === '/' && document.activeElement !== q) { e.preventDefault(); q.focus(); }
    if (e.key === 'Escape' && document.activeElement === q) { q.value = ''; run(); q.blur(); }
});
})();
// Ancre dans l'URL : on se recale une fois les polices et images chargées.
window.addEventListener('load', () => { const c = location.hash && document.getElementById(decodeURIComponent(location.hash.slice(1))); if (c) c.scrollIntoView(); });
</script>
</body>
</html>
