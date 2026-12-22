{{-- Styles du contenu du guide : une page de livre, sobre, avec filets et peu d'encadrés.
     $police : fonction qui donne l'adresse d'un fichier de police. --}}
<style>
@font-face{font-family:'Inter Variable';font-style:normal;font-display:swap;font-weight:100 900;src:url('{{ $police('inter.woff2') }}') format('woff2')}
:root{--navy:#0a1c44;--blue:#1b4fc4;--blue-600:#163f9e;--blue-50:#f0f4fd;--ink:#1e2430;--muted:#5e6675;--line:#dde2ea;--soft:#f7f8fb;--ok:#11875a;--pin:#c81e26;
--font-t:Cambria,Caladea,Georgia,'Times New Roman',serif;--font-b:'Inter Variable',Inter,system-ui,sans-serif}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;font:400 17.5px/1.7 var(--font-t);color:var(--ink);background:#fff}
a{color:var(--blue)}
:focus-visible{outline:3px solid #4c86ff;outline-offset:2px;border-radius:4px}
mark{background:#ffe58a;color:inherit;padding:0 1px}
.ico{width:1em;height:1em;flex:none;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;vertical-align:-.15em}
.intro{margin-bottom:56px}
.intro .sur{margin:0;color:var(--muted);font-size:20px}
.intro h1{font:700 clamp(40px,6vw,64px)/1.05 var(--font-t);letter-spacing:-.02em;color:var(--navy);margin:4px 0 22px;padding-bottom:22px;position:relative}
.intro h1:after{content:'';position:absolute;left:0;bottom:0;width:76px;height:3px;background:var(--pin)}
.intro .chapeau{font-size:20px;line-height:1.6}
.first{margin:12px 0;padding:0;list-style:none;counter-reset:f;border-top:2px solid var(--navy)}
.first li{counter-increment:f;border-bottom:1px solid var(--line)}
.first a{display:flex;gap:16px;padding:10px 4px;color:var(--ink);text-decoration:none}
.first a:before{content:counter(f);font-weight:700;color:var(--blue);min-width:18px}
.first a:hover{background:var(--soft);color:var(--blue)}
.partie{margin:72px 0 0;padding:48px clamp(22px,5vw,48px);background:var(--navy);color:#fff;scroll-margin-top:80px}
.partie small{font:500 15px var(--font-b);color:#b9c6e6}
.partie h2{font:700 clamp(28px,4vw,40px)/1.15 var(--font-t);margin:6px 0 8px}
.partie p{margin:0;color:#dce3f3;font-size:18px}
.chap{padding:40px 0 8px;scroll-margin-top:76px}
.chap.hidden,.partie.hidden,.intro.hidden{display:none}
.ouverture{font-size:19px;padding-bottom:24px;margin-bottom:36px;border-bottom:1px solid var(--line)}
.chap-head{display:flex;gap:20px;align-items:flex-start}
.chap h2{font:700 29px/1.25 var(--font-t);color:var(--navy);margin:0}
.chap-num{margin-right:.3em}
.where{margin:4px 0 0!important;color:var(--muted);font:500 14.5px/1.5 var(--font-b)}
.chap h3,.intro h3{font:700 18.5px/1.35 var(--font-b);color:var(--navy);margin:32px 0 8px}
.chap p{margin:12px 0}
.done-btn{margin-left:auto;flex:none;display:inline-flex;align-items:center;gap:8px;padding:7px 11px;border-radius:6px;border:1px solid var(--line);background:#fff;color:var(--muted);font:500 13px var(--font-b);cursor:pointer}
.done-btn[aria-pressed="true"]{color:var(--ok);border-color:#bfe3cf}
.steps{list-style:none;margin:14px 0 20px;padding:0}
.steps>li{counter-increment:st;position:relative;padding:0 0 0 34px;margin:0 0 9px}
.steps>li:before{content:counter(st);position:absolute;left:0;top:0;color:var(--blue);font-weight:700;font-size:1.08em}
.btn-ui{color:var(--blue);font:700 .93em var(--font-b)}
.note{margin:18px 0;padding:2px 0 2px 16px;border-left:3px solid #9aa6bd}
.note>b:first-child{font:700 .93em var(--font-b);color:#4a5570}
.note.astuce{border-color:#2e8b57}.note.astuce>b:first-child{color:#23714a}
.note.attention{border-color:#c9741a}.note.attention>b:first-child{color:#9c560c}
.note.erreur{border-color:#c81e26}.note.erreur>b:first-child{color:#b3151d}
.t-cadre{overflow-x:auto;margin:14px 0 24px}
table.t{width:100%;border-collapse:collapse;font:400 15px/1.55 var(--font-b);border-top:2px solid var(--navy);border-bottom:2px solid var(--navy)}
table.t th,table.t td{text-align:left;padding:9px 14px 9px 4px;border-bottom:1px solid var(--line);vertical-align:top}
table.t th{color:var(--navy);font-weight:700}
table.t tr:last-child td{border-bottom:0}
table.t td:first-child{min-width:150px}
table.montants th:nth-child(n+3),table.montants td:nth-child(n+3){text-align:right;white-space:nowrap}
.shot{margin:24px 0 30px}
.shot a.zoom{display:block;cursor:zoom-in}
.shot img{display:block;max-width:100%;height:auto;max-height:640px;width:auto;margin:0 auto;border:1px solid #c9d0dc}
.shot.moyen img{max-height:480px}
.shot.petit img{max-height:320px}
.shot figcaption{text-align:center;margin:8px 0 12px;color:var(--muted);font:500 13.5px/1.5 var(--font-b)}
.reperes{list-style:none;margin:0 auto 18px;padding:0;max-width:680px;font:400 15px/1.5 var(--font-b)}
.reperes li{display:flex;gap:12px;margin:5px 0}
.pn{flex:none;min-width:14px;color:var(--pin);font-weight:700}
.empty{display:none;padding:40px;text-align:center;color:var(--muted)}
.empty.show{display:block}
</style>
