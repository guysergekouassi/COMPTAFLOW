{{-- Styles communs à la page du guide et à sa version PDF (guides.guide / guides.guide_pdf).
     $police : fonction qui donne l'adresse d'un fichier de police (asset() à l'écran, file:// pour le PDF). --}}
<style>
@font-face{font-family:'Inter Variable';font-style:normal;font-display:swap;font-weight:100 900;src:url('{{ $police('inter.woff2') }}') format('woff2')}
@font-face{font-family:'Manrope Variable';font-style:normal;font-display:swap;font-weight:200 800;src:url('{{ $police('manrope.woff2') }}') format('woff2')}
:root{--navy:#081a42;--blue:#1f5ae0;--blue-600:#1747c2;--blue-100:#dfe9ff;--blue-50:#f1f6ff;--ink:#1b2a48;--muted:#5a6a86;--line:#e2e9f5;--soft:#f6f8fc;
--ok:#11875a;--ok-50:#e9f7f0;--warn:#8a5a00;--warn-50:#fff6e0;--err:#b42318;--err-50:#fdeceb;--liasse:#00602b;--liasse-50:#e8f3ec;--pin:#ff5a36;
--font-t:'Manrope Variable',Manrope,system-ui,sans-serif;--font-b:'Inter Variable',Inter,system-ui,sans-serif}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;font:400 16px/1.7 var(--font-b);color:var(--ink);background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact}
a{color:var(--blue)}
:focus-visible{outline:3px solid #4c86ff;outline-offset:2px;border-radius:6px}
mark{background:#ffe58a;color:inherit;border-radius:3px;padding:0 1px}
.ico{width:1em;height:1em;flex:none;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;vertical-align:-.15em}
/* En-tête d'introduction */
.intro{padding:30px;border-radius:24px;background:radial-gradient(500px 240px at 90% 0,#dbe7ff 0,transparent 70%),linear-gradient(180deg,#f3f7ff,#fff);border:1px solid var(--line);margin-bottom:28px}
.intro h1{font:800 clamp(28px,3.6vw,42px)/1.1 var(--font-t);letter-spacing:-.035em;color:var(--navy);margin:0 0 10px}
.intro p{color:var(--muted);margin:0 0 16px}
.intro .lead-b{font-family:var(--font-t);color:var(--navy);font-weight:800}
.first{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-top:12px}
.first a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid var(--line);color:var(--ink);text-decoration:none;font-size:14px}
.first a:hover{border-color:var(--blue)}
.first a span{flex:none;width:26px;height:26px;border-radius:8px;display:grid;place-items:center;background:var(--blue);color:#fff;font:800 12px var(--font-t)}
/* Parties et chapitres */
.partie{margin:40px 0 0;padding:16px 20px;border-radius:16px;background:linear-gradient(90deg,var(--navy),#123a8f);color:#fff;font:800 13px var(--font-b);letter-spacing:.14em;text-transform:uppercase}
.partie small{display:block;font:600 13.5px/1.5 var(--font-b);letter-spacing:0;text-transform:none;color:#c7d6f6;margin-top:2px}
.chap{padding:34px 0;border-top:1px solid var(--line);scroll-margin-top:80px}
.partie+.chap{border-top:0}
.chap.hidden,.partie.hidden,.intro.hidden{display:none}
.chap-head{display:flex;gap:16px;align-items:flex-start;margin-bottom:12px}
.chap-num{flex:none;width:48px;height:48px;border-radius:14px;display:grid;place-items:center;background:var(--navy);color:#fff;font:800 18px var(--font-t)}
.chap.vert .chap-num{background:var(--liasse)}
.chap h2{font:800 26px/1.2 var(--font-t);letter-spacing:-.03em;color:var(--navy);margin:4px 0 4px}
.chap .why{color:var(--muted);margin:0}
.chap h3{font:800 18px/1.3 var(--font-t);color:var(--navy);margin:26px 0 6px;letter-spacing:-.01em}
.chap p{margin:10px 0}
.done-btn{margin-left:auto;flex:none;display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:10px;border:1px solid var(--line);background:#fff;color:#4a5b7c;font:600 13px var(--font-b);cursor:pointer}
.done-btn[aria-pressed="true"]{background:var(--ok-50);border-color:#bfe3cf;color:var(--ok)}
.where{display:inline-flex;flex-wrap:wrap;align-items:center;gap:6px;margin:10px 0 6px;padding:8px 12px;border-radius:10px;background:var(--blue-50);color:var(--blue-600);font:600 13.5px/1.5 var(--font-b)}
.where .sep{opacity:.55;font-size:11px}
.chap.vert .where{background:var(--liasse-50);color:var(--liasse)}
.steps{list-style:none;margin:16px 0;padding:0;counter-reset:st;display:grid;gap:10px}
.steps>li{counter-increment:st;position:relative;padding:12px 16px 12px 58px;border-radius:14px;border:1px solid var(--line);background:#fff}
.steps>li:before{content:counter(st);position:absolute;left:14px;top:11px;width:30px;height:30px;border-radius:50%;background:var(--blue-50);color:var(--blue);display:grid;place-items:center;font:800 14px var(--font-t)}
.steps>li .voir{display:block;color:var(--muted);font-size:14.5px;margin-top:2px}
.steps b,.chap td b{color:var(--navy)}
ul.liste{margin:8px 0;padding-left:22px}
ul.liste li{margin:4px 0}
.tip,.warn,.note,.err{display:flex;gap:12px;padding:13px 16px;border-radius:14px;margin:14px 0;font-size:15px;line-height:1.6}
.tip>.ico,.warn>.ico,.note>.ico,.err>.ico{width:20px;height:20px;margin-top:2px}
.tip{background:var(--ok-50);border:1px solid #c6e7d6}.tip>.ico{color:var(--ok)}
.warn{background:var(--warn-50);border:1px solid #f1d491}.warn>.ico{color:var(--warn)}
.note{background:var(--soft);border:1px solid var(--line)}.note>.ico{color:var(--blue)}
.err{background:var(--err-50);border:1px solid #f5c2bd}.err>.ico{color:var(--err)}
.tip b:first-child,.warn b:first-child,.note b:first-child,.err b:first-child{color:var(--navy)}
table.t{width:100%;border-collapse:collapse;font-size:14px;margin:12px 0}
table.t th,table.t td{text-align:left;padding:8px 11px;border-bottom:1px solid var(--line);vertical-align:top}
table.t th{background:var(--soft);font:700 12px var(--font-b);text-transform:uppercase;letter-spacing:.04em;color:#3b4b6b}
code,kbd{font:500 13px ui-monospace,Menlo,Consolas,monospace;background:#eef2f9;padding:1px 6px;border-radius:5px}
.btn-ui{display:inline-block;padding:0 7px;border-radius:6px;background:var(--blue);color:#fff;font:700 13px/1.65 var(--font-b);white-space:nowrap}
.btn-ui.g{background:#fff;color:#34456a;border:1px solid #cfd9ea}
.pn{display:inline-grid;place-items:center;width:20px;height:20px;border-radius:50%;background:var(--pin);color:#fff;font:800 11px/1 var(--font-t);vertical-align:1px;margin-right:3px}
/* Captures réelles */
.shot{margin:18px 0;border-radius:16px;border:1px solid var(--line);overflow:hidden;box-shadow:0 18px 40px -26px rgba(8,26,66,.45);background:#fff}
.shot .bar{display:flex;align-items:center;gap:6px;height:32px;padding:0 12px;background:#f3f6fb;border-bottom:1px solid var(--line);font-size:12px;color:var(--muted)}
.shot .bar b{width:9px;height:9px;border-radius:50%;background:#dbe2ee}
.shot .bar span{margin-left:10px;font-weight:600;color:#4a5b7c;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.shot a.zoom{display:block;cursor:zoom-in}
.shot img{display:block;width:100%;height:auto}
.shot.etroit{max-width:520px}
.shot.moyen{max-width:700px}
.shot figcaption{padding:10px 14px;border-top:1px solid var(--line);font-size:13.5px;line-height:1.6;color:var(--muted);background:#fbfcfe}
.duo{display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start}
.duo .shot{margin:10px 0}
.empty{display:none;padding:40px;text-align:center;color:var(--muted)}
.empty.show{display:block}
dl.gloss{display:grid;grid-template-columns:200px 1fr;gap:0;margin:12px 0;font-size:15px}
dl.gloss dt,dl.gloss dd{margin:0;padding:9px 10px;border-bottom:1px solid var(--line)}
dl.gloss dt{font-weight:700;color:var(--navy)}
.faq{border:1px solid var(--line);border-radius:14px;margin:10px 0;background:#fff}
.faq h4{margin:0;padding:12px 16px 4px;font:800 15.5px/1.4 var(--font-t);color:var(--navy)}
.faq div{padding:0 16px 12px;font-size:15px}
.faq div p{margin:6px 0}
@media (max-width:700px){table.t{display:block;overflow-x:auto}.duo{grid-template-columns:1fr}dl.gloss{grid-template-columns:1fr}dl.gloss dt{border-bottom:0;padding-bottom:0}}
</style>
