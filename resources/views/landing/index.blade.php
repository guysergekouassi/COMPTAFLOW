<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ComptaFlow · La comptabilité SYSCOHADA, de la pièce à la liasse</title>
<meta name="description" content="ComptaFlow (DC-KNOWING) : saisie et scan IA des pièces, liasse fiscale SN et SMT avec XML DGI, rapprochement bancaire, analytique, états financiers SYSCOHADA, liaisons SELFLOW et cabinets multi-entreprises.">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/manrope@5.0.19/index.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/inter@5.0.18/index.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
:root{
  --navy:#081a42;--navy-2:#0d2a66;--blue:#1f5ae0;--blue-600:#1747c2;--blue-400:#4c86ff;--blue-100:#dfe9ff;--blue-50:#f1f6ff;
  --ink:#0f1e3d;--muted:#5a6a86;--line:#e2e9f5;--bg:#ffffff;--soft:#f5f8fd;
  --liasse:#00602b;--liasse-50:#e8f3ec;--amber:#ffbd16;--ok:#11875a;--warn:#c27c00;--err:#c4322b;
  --r:18px;--shadow:0 24px 60px -24px rgba(12,38,96,.28);--shadow-sm:0 8px 24px -12px rgba(12,38,96,.2);
  --font-t:'Manrope Variable',Manrope,system-ui,sans-serif;--font-b:'Inter Variable',Inter,system-ui,sans-serif;
}
*{box-sizing:border-box}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{margin:0;font:400 16px/1.65 var(--font-b);color:var(--ink);background:var(--bg);overflow-x:hidden}
img,svg,canvas{max-width:100%}
a{color:inherit;text-decoration:none}
h1,h2,h3,h4{font-family:var(--font-t);color:var(--navy);margin:0;letter-spacing:-.02em}
p{margin:0}
.wrap{width:min(1200px,calc(100% - 32px));margin-inline:auto}
.sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
:focus-visible{outline:3px solid var(--blue-400);outline-offset:3px;border-radius:6px}
.skip{position:absolute;left:12px;top:-60px;background:var(--navy);color:#fff;padding:10px 16px;border-radius:10px;z-index:100}
.skip:focus{top:12px}

/* Boutons */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:48px;padding:0 22px;border-radius:12px;font:700 15px var(--font-t);border:1px solid transparent;cursor:pointer;transition:transform .2s,box-shadow .2s,background .2s}
.btn:hover{transform:translateY(-2px)}
.btn-primary{background:var(--blue);color:#fff;box-shadow:0 12px 28px -10px rgba(31,90,224,.6)}
.btn-primary:hover{background:var(--blue-600)}
.btn-ghost{background:#fff;color:var(--navy);border-color:var(--line)}
.btn-white{background:#fff;color:var(--blue)}
.btn-outline-white{color:#fff;border-color:rgba(255,255,255,.4)}

/* En-tête */
.topbar{position:sticky;top:0;z-index:50;background:rgba(255,255,255,.86);backdrop-filter:saturate(1.4) blur(14px);border-bottom:1px solid transparent;transition:border-color .3s,box-shadow .3s}
.topbar.scrolled{border-color:var(--line);box-shadow:0 6px 24px -18px rgba(8,26,66,.4)}
.nav{display:flex;align-items:center;justify-content:space-between;height:74px;gap:20px}
.brand{display:flex;align-items:center;gap:11px;font:800 19px var(--font-t);color:var(--navy);letter-spacing:-.03em}
.brand svg{width:38px;height:38px;flex:none}
.brand small{display:block;font:600 10px var(--font-b);color:var(--muted);letter-spacing:.08em;text-transform:uppercase}
.navlinks{display:flex;gap:26px;font-size:14.5px;font-weight:600;color:#45577a}
.navlinks a:hover{color:var(--blue)}
.navactions{display:flex;gap:10px;align-items:center}
.navactions .btn{min-height:42px;padding:0 16px;font-size:14px}
.burger{display:none;width:44px;height:44px;border-radius:10px;border:1px solid var(--line);background:#fff;color:var(--navy);font-size:18px}
.mobile-menu{display:none}

/* Héros */
.hero{position:relative;overflow:hidden;padding:70px 0 40px;background:radial-gradient(900px 500px at 85% 0%,#dbe7ff 0,transparent 60%),radial-gradient(700px 400px at 0% 100%,#eef4ff 0,transparent 60%),#fff}
.hero-grid{display:grid;grid-template-columns:1.02fr 1fr;gap:40px;align-items:center}
.eyebrow{display:inline-flex;align-items:center;gap:8px;padding:7px 14px;border-radius:99px;background:#fff;border:1px solid var(--blue-100);color:var(--blue);font:700 12px var(--font-b);letter-spacing:.08em;text-transform:uppercase;box-shadow:var(--shadow-sm)}
.eyebrow i{color:var(--ok)}
.hero h1{font-size:clamp(38px,5.4vw,66px);line-height:1.04;font-weight:800;letter-spacing:-.045em;margin:22px 0 20px}
.hero h1 .grad{background:linear-gradient(100deg,var(--blue) 10%,#3d8bff 60%,var(--navy-2));-webkit-background-clip:text;background-clip:text;color:transparent}
.hero .lead{font-size:18px;color:var(--muted);max-width:560px}
.hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin:30px 0 22px}
.hero-trust{display:flex;flex-wrap:wrap;gap:8px 18px;font-size:13px;color:#61708a}
.hero-trust span{display:inline-flex;gap:7px;align-items:center}
.hero-trust i{color:var(--ok)}
.hero-stage{position:relative;height:560px;border-radius:28px;background:radial-gradient(closest-side at 50% 52%,#dbe7ff 0,#eef4ff 55%,rgba(238,244,255,0) 100%)}
#hero3d{position:absolute;inset:0;width:100%;height:100%;display:block;border-radius:28px}
.hero-fallback{position:absolute;inset:0;display:grid;place-items:center}
.hero-stage.has-webgl .hero-fallback{display:none}
.float-chip{position:absolute;display:flex;align-items:center;gap:10px;padding:10px 14px;background:rgba(255,255,255,.92);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);font-size:13px;font-weight:600;color:var(--navy);backdrop-filter:blur(8px);will-change:transform}
.float-chip .ic{width:32px;height:32px;border-radius:9px;display:grid;place-items:center;color:#fff;font-size:14px}
.float-chip small{display:block;font-weight:500;color:var(--muted);font-size:11.5px}
.chip-a{left:-6px;top:70px}.chip-b{right:0;top:28px}.chip-c{right:14px;bottom:70px}.chip-d{left:16px;bottom:30px}

/* Compteurs */
.stats{display:grid;grid-template-columns:repeat(5,1fr);gap:0;margin-top:48px;border:1px solid var(--line);border-radius:22px;background:#fff;box-shadow:var(--shadow-sm);overflow:hidden}
.stat{padding:22px 20px;border-right:1px solid var(--line)}
.stat:last-child{border-right:0}
.stat strong{display:block;font:800 32px/1.1 var(--font-t);color:var(--navy);letter-spacing:-.03em}
.stat>span{font-size:13px;color:var(--muted)}
.stat strong span{font:inherit;color:inherit}

/* Bandeau */
.band{padding:34px 0 10px}
.band p{text-align:center;color:var(--muted);font-size:13px;letter-spacing:.06em;text-transform:uppercase;font-weight:700}
.band-row{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-top:16px}
.band-row span{padding:9px 16px;border-radius:99px;background:var(--soft);border:1px solid var(--line);font-size:13.5px;font-weight:600;color:#33456a}

/* Sections */
section{scroll-margin-top:80px}
.section{padding:110px 0}
.soft{background:var(--soft)}
.sec-head{max-width:760px;margin:0 auto 54px;text-align:center}
.kicker{display:inline-block;font:800 12px var(--font-b);letter-spacing:.14em;text-transform:uppercase;color:var(--blue)}
.sec-head h2,.mod-text h2{font-size:clamp(30px,3.8vw,46px);line-height:1.1;font-weight:800;letter-spacing:-.035em;margin:12px 0 16px}
.sec-head p,.mod-text>p{color:var(--muted);font-size:17px}
.module>*,.hero-grid>*,.flow-cols>*,.liasse-wrap>*,.scan-grid>*,.ana>*{min-width:0}
.module{display:grid;grid-template-columns:.82fr 1.3fr;gap:52px;align-items:center}
.module.rev{grid-template-columns:1.3fr .82fr}
.module.rev .mod-text{order:2}
.mod-num{font:800 13px var(--font-t);color:var(--blue);display:flex;align-items:center;gap:10px;letter-spacing:.06em}
.ticks{list-style:none;padding:0;margin:26px 0 0;display:grid;gap:12px}
.ticks li{display:flex;gap:12px;font-size:15px;color:#2b3b5c}
.ticks li i{flex:none;margin-top:4px;width:20px;height:20px;border-radius:6px;background:var(--blue-50);color:var(--blue);display:grid;place-items:center;font-size:11px}
.path{display:inline-flex;align-items:center;gap:8px;margin-top:22px;padding:8px 12px;border-radius:10px;background:var(--blue-50);color:var(--blue-600);font:600 13px var(--font-b)}
.path i{font-size:10px;opacity:.6}

/* Cadre d'écran simulé */
.screen{position:relative;background:#fff;border:1px solid var(--line);border-radius:20px;box-shadow:var(--shadow);overflow:hidden}
.screen-bar{display:flex;align-items:center;gap:7px;height:40px;padding:0 14px;background:#f6f8fc;border-bottom:1px solid var(--line);font-size:12px;color:var(--muted)}
.screen-bar b{width:10px;height:10px;border-radius:50%;background:#dfe5ef}
.screen-bar em{font-style:normal;margin-left:12px;font-weight:600;color:#40506f}
.screen-body{padding:20px}
.tilt{transform:perspective(1600px) rotateY(-5deg) rotateX(2deg);transition:transform .6s cubic-bezier(.2,.7,.2,1)}
.rev .tilt{transform:perspective(1600px) rotateY(5deg) rotateX(2deg)}

/* Reproduction fidèle de l'interface : menu horizontal, barre latérale blanche, fond clair */
.shot{position:relative;overflow:hidden;margin-inline:auto}
.app{position:absolute;left:0;top:0;transform-origin:0 0;font:400 12.5px/1.45 var(--font-b);color:#1e293b;background:#f5f7fb;text-align:left}
.app-top{display:flex;align-items:center;gap:4px;height:46px;padding:0 14px;background:#fff;border-bottom:1px solid #e6ebf3;overflow:hidden;white-space:nowrap}
.app-top .x{flex:none;width:28px;height:28px;border-radius:50%;border:1px solid #e3e8f0;display:grid;place-items:center;font-size:12px;color:#1e293b;margin-right:12px;box-shadow:0 2px 6px rgba(15,30,61,.08)}
.app-top>span:not(.x){display:inline-flex;align-items:center;gap:7px;padding:6px 11px;border-radius:9px;font-weight:600;font-size:11.5px;color:#334155;position:relative;border:1px solid transparent}
.app-top>span i{font-size:10.5px}
.app-top>span.on{background:#eaf1ff;color:#2350d8;border-color:#cddcfb}
.app-top>span.on:after{content:"";position:absolute;left:50%;bottom:-8px;width:18px;height:3px;margin-left:-9px;background:#2350d8;border-radius:2px}
.app-main{display:grid;grid-template-columns:196px minmax(0,1fr)}
.app-side{background:#fff;border-right:1px solid #e6ebf3;padding:14px 10px 18px}
.app-brand{display:flex;gap:10px;align-items:flex-start;padding:2px 4px 12px;border-bottom:1px solid #eef1f6}
.app-brand svg{width:30px;height:30px;flex:none}
.app-brand b{display:block;font:800 13.5px var(--font-t);color:#0f1e3d}
.app-brand small{display:block;font-size:8.5px;color:#64748b;text-transform:uppercase;margin-top:7px}
.app-brand em{display:inline-block;font-style:normal;font-size:7.5px;font-weight:800;color:#2350d8;background:#eaf1ff;padding:1px 5px;border-radius:3px;margin-top:2px;letter-spacing:.03em}
.app-esp{display:flex;align-items:center;gap:8px;border:1px solid #e3e8f0;border-radius:10px;padding:7px 9px;margin:12px 0 9px}
.app-esp i{width:20px;height:20px;border-radius:6px;background:#eef3fb;display:grid;place-items:center;color:#2350d8;font-size:9px;flex:none}
.app-esp b{display:block;font-size:10.5px;color:#0f1e3d}.app-esp small{display:block;font-size:8px;color:#64748b}
.app-ex{display:flex;align-items:center;gap:7px;border:1px solid #e3e8f0;border-radius:8px;padding:7px 9px;font-size:10.5px;font-weight:800;color:#0f1e3d;margin-bottom:6px}
.app-ex i:first-child{color:#2350d8}.app-ex i:last-child{margin-left:auto;color:#94a3b8;font-size:8px}
.app-sec{font-size:8.5px;font-weight:700;letter-spacing:.08em;color:#64748b;text-transform:uppercase;margin:13px 7px 4px}
.app-link{display:flex;align-items:center;gap:10px;padding:7px 10px;border-radius:7px;font-size:11.5px;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.dash-row .app-card{margin-top:0}
.app-link i{width:13px;text-align:center;font-size:11px;color:#334155}
.app-link.on{background:#1f3fae;color:#fff;box-shadow:0 6px 14px -8px rgba(31,63,174,.8)}.app-link.on i{color:#fff}
.app-body{padding:16px 20px 22px;min-width:0}
.app-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
.app-title{font:800 25px/1.1 var(--font-t);color:#0f1e3d;letter-spacing:-.025em;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.app-title span{color:#2350d8}
.app-title small{font:800 8.5px var(--font-b);letter-spacing:.1em;color:#2350d8;text-transform:uppercase}
.app-title.up{text-transform:uppercase}
.app-title.vert span{color:var(--liasse)}
.app-icons{display:flex;align-items:center;gap:16px}
.app-icons .bell{position:relative;color:#2350d8;font-size:15px}
.app-icons .bell:after{content:"1";position:absolute;right:-7px;top:-7px;width:12px;height:12px;border-radius:50%;background:#ef4444;color:#fff;font:700 7.5px/12px var(--font-b);text-align:center}
.app-icons .av{width:28px;height:28px;border-radius:50%;background:#1f3fae;color:#fff;font:800 9.5px var(--font-b);display:grid;place-items:center;box-shadow:0 0 0 2px #fff,0 0 0 3px #dbe4f3}
.app-info{display:flex;align-items:center;gap:8px;padding:8px 12px;margin-bottom:12px;border-radius:9px;background:#eef4ff;border:1px solid #d4e1fb;color:#1e3a8a;font-size:10.5px}
.app-card{background:#fff;border:1px solid #e6ebf3;border-radius:12px;padding:13px 14px;box-shadow:0 4px 14px -10px rgba(15,30,61,.18)}
.app-card+.app-card,.app-card+.app-tabs,.app-tabs+.app-card{margin-top:10px}
.app-lbl{display:block;font-size:8.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#475569;margin-bottom:4px}
.app-in{display:flex;align-items:center;gap:6px;min-height:28px;white-space:nowrap;overflow:hidden;padding:5px 9px;border:1px solid #dbe2ec;border-radius:7px;background:#fff;font-size:11px;color:#0f1e3d;font-weight:600}
.app-in.lock{background:#eef1f6;color:#334155}
.app-btn{display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:7px;font-size:10.5px;font-weight:700;border:1px solid #dbe2ec;background:#fff;color:#1e293b;white-space:nowrap}
.app-btn.o{border-color:#4f5bd5;color:#4f5bd5}
.app-btn.p{background:#4f5bd5;border-color:#4f5bd5;color:#fff}
.app-btn.g{background:var(--liasse);border-color:var(--liasse);color:#fff}
.app-tabs{display:grid;grid-template-columns:1fr 1fr;border:1px solid #e6ebf3;border-radius:8px;overflow:hidden;background:#fff;font-size:10.5px;font-weight:700;text-align:center}
.app-tabs span{padding:6px}
.app-tabs span.on{background:#4f5bd5;color:#fff}
.app-tabs span:not(.on){color:#4f5bd5}
.app-badge{display:inline-block;padding:1px 7px;border-radius:5px;font-size:9px;font-weight:800;background:#dcfce7;color:#15803d}
.app-tag{display:inline-block;padding:1px 7px;border-radius:4px;font-size:9px;font-weight:700;background:#eef1f6;color:#64748b;border:1px solid #dbe2ec}
.app.compact .app-main{grid-template-columns:minmax(0,1fr)}
.app.compact .app-side{display:none}
.tilt:hover{transform:perspective(1400px) rotateY(0) rotateX(0)}

/* Module 1 : saisie + scan */
.scan-grid{display:grid;grid-template-columns:.9fr 1.3fr;gap:16px}
.invoice{position:relative;border:1px solid var(--line);border-radius:12px;padding:14px;background:linear-gradient(#fff,#fbfcff);font-size:11px;overflow:hidden}
.invoice h5{margin:0 0 2px;font:800 12px var(--font-t);color:var(--navy)}
.invoice .ln{height:7px;border-radius:4px;background:#e8edf6;margin:7px 0}
.invoice .row{display:flex;justify-content:space-between;margin-top:6px;color:#475779}
.invoice .row.tot{font-weight:800;color:var(--navy);border-top:1px dashed var(--line);padding-top:6px}
.laser{position:absolute;left:0;right:0;height:46px;top:-50px;background:linear-gradient(180deg,transparent,rgba(31,90,224,.18) 70%,rgba(31,90,224,.85) 96%,transparent);animation:laser 3.2s ease-in-out infinite}
@keyframes laser{0%{top:-50px}55%{top:100%}100%{top:100%}}
.hl{transition:background .4s,box-shadow .4s;border-radius:4px}
.hl.on{background:rgba(31,90,224,.12);box-shadow:0 0 0 2px rgba(31,90,224,.35)}
.entry-head{display:grid;grid-template-columns:1fr .9fr .9fr 1.1fr auto;gap:8px;align-items:end}
.entry-head .acts{display:flex;gap:6px}
.app-btn.pulse{animation:pulse 2.4s infinite}
@keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(79,91,213,.35)}50%{box-shadow:0 0 0 6px rgba(79,91,213,0)}}
.field{border:1px solid var(--line);border-radius:8px;padding:6px 8px;font-size:11px;color:var(--muted)}
.field b{display:block;color:var(--navy);font-size:12px;min-height:16px}
table.mini{width:100%;border-collapse:collapse;font-size:11.5px}
table.mini th{text-align:left;font-weight:700;color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.05em;padding:6px;border-bottom:1px solid var(--line)}
table.mini td{padding:7px 6px;border-bottom:1px solid #eef2f8;color:#243556;white-space:nowrap}
table.mini td.n,table.mini th.n{text-align:right;font-variant-numeric:tabular-nums}
.erow{opacity:0;transform:translateX(12px);transition:.45s}
.erow.on{opacity:1;transform:none}
.balance-pill{display:flex;justify-content:space-between;align-items:center;margin-top:10px;padding:8px 10px;border-radius:10px;background:#fff5f4;color:var(--err);font-size:12px;font-weight:700;transition:.4s}
.balance-pill.ok{background:#e9f7f0;color:var(--ok)}
.ai-badge{display:inline-flex;align-items:center;gap:6px;padding:3px 9px;border-radius:99px;background:linear-gradient(90deg,#efe9ff,#e5efff);color:#5b3fd6;font-size:10.5px;font-weight:700}

/* Module 2 : liasse (vert) */
.liasse-scope{--accent:var(--liasse)}
.liasse-scope .kicker,.liasse-scope .mod-num{color:var(--liasse)}
.liasse-scope .ticks li i{background:var(--liasse-50);color:var(--liasse)}
.liasse-scope .path{background:var(--liasse-50);color:var(--liasse)}
.liasse-wrap{display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:start}
.sheets{position:relative;height:262px;perspective:1200px}
.sheet{position:absolute;left:50%;top:20px;width:150px;height:212px;margin-left:-75px;background:#fff;border:1px solid #d5e3da;border-radius:6px;box-shadow:0 18px 40px -18px rgba(0,60,27,.45);transform-origin:50% 100%;transition:transform .9s cubic-bezier(.2,.8,.2,1);padding:12px;font-size:8px;color:#30463a;overflow:hidden}
.sheet .sh{background:var(--liasse);color:#fff;font:800 9px var(--font-t);padding:5px 7px;border-radius:3px;margin-bottom:8px;letter-spacing:.02em}
.sheet .grid{display:grid;grid-template-columns:3fr 1fr 1fr;gap:3px}
.sheet .grid i{height:7px;background:#eaf2ec;border-radius:2px}
.sheet .grid i:nth-child(3n+1){background:#dbeadf}
.sheet .code{position:absolute;bottom:8px;right:10px;font:700 8px var(--font-b);color:#7d9686}
.liasse-tabs{display:inline-flex;padding:3px;border-radius:8px;background:#f1f5f9;border:1px solid #e2e8f0}
.liasse-tabs button{border:0;background:transparent;padding:5px 11px;border-radius:6px;font:800 11px var(--font-b);color:#475569;cursor:pointer}
.liasse-tabs button[aria-selected="true"]{background:#fff;color:#0f1e3d;box-shadow:0 1px 4px rgba(15,30,61,.15)}
.lz-head{display:grid;grid-template-columns:1fr;gap:10px;align-items:center}
.lz-head b{font:800 14px var(--font-t);color:#0f1e3d}
.lz-head small{display:block;font-size:9.5px;color:#64748b;margin-top:3px}
.lz-chips{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.chip{display:inline-flex;align-items:center;gap:5px;padding:4px 8px;border-radius:6px;font-size:9.5px;font-weight:700;border:1px solid #e2e8f0;color:#334155;background:#fff;white-space:nowrap}
.chip.g{background:#ecfdf3;border-color:#b7e4c7;color:var(--liasse)}
.chip.r{background:#fff5f5;border-color:#fecaca;color:#b91c1c}
.chip.ok{background:#ecfdf3;border-color:#b7e4c7;color:var(--liasse)}
.lz-actions{display:flex;gap:6px;flex-wrap:wrap;padding-top:10px;border-top:1px solid #eef1f6}
.seg{display:inline-flex;border:1px solid #e2e8f0;border-radius:7px;overflow:hidden;font-size:10px;font-weight:700}
.seg span{padding:5px 9px;color:#64748b}.seg span.on{background:#fff;color:#0f1e3d;box-shadow:inset 0 0 0 1px #cbd5e1}
.lz-body{display:grid;grid-template-columns:170px minmax(0,1fr);gap:0;padding:0;overflow:hidden}
.lz-nav{border-right:1px solid #e6ebf3;padding:10px 8px;background:#fbfcfe}
.lz-nav .app-lbl{margin:0 4px 6px}
.lz-nav ol{list-style:none;margin:0;padding:0;font-size:10px;color:#1e293b}
.lz-nav li{display:flex;gap:8px;padding:4px 6px;border-radius:6px}
.lz-nav li em{font-style:normal;width:12px;text-align:center;color:var(--liasse);font-weight:800}
.lz-nav li.on{background:#fff;box-shadow:inset 2px 0 0 var(--liasse),0 1px 4px rgba(15,30,61,.08)}
.lz-main{padding:10px 12px;min-width:0}
.checks{list-style:none;margin:0;padding:0;display:grid;gap:7px}
.checks li{display:flex;align-items:center;gap:10px;padding:9px 11px;border:1px solid #e1ece5;border-radius:10px;font-size:12.5px;background:#fff}
.checks li .st{margin-left:auto;font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;background:#eef2f6;color:#6b7a90;white-space:nowrap}
.checks li.ok .st{background:#e3f4ea;color:var(--liasse)}
.checks li.warn .st{background:#fff4dc;color:var(--warn)}
.checks li .dot{width:8px;height:8px;border-radius:50%;background:#cfd8e3;flex:none}
.checks li.ok .dot{background:var(--liasse)}
.checks li.warn .dot{background:var(--amber)}
.xml{margin-top:10px;background:#f3faf5;border:1px solid #cfe6d7;color:#1f3a2b;border-radius:10px;padding:12px 14px;font:500 10.5px/1.6 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;min-height:150px;white-space:pre;overflow-x:auto}
.xml .t{color:#00602b}.xml .v{color:#0f1e3d;font-weight:700}.xml .c{color:#6b8f7a}
.caret{display:inline-block;width:7px;height:13px;background:#00602b;vertical-align:-2px;animation:blink 1s steps(2) infinite}
@keyframes blink{50%{opacity:0}}

/* Module 3 : rapprochement */
.recon{display:grid;grid-template-columns:1fr 60px 1fr;gap:0;align-items:start;position:relative}
.recon h6{margin:0 0 8px;font:800 11px var(--font-b);text-transform:uppercase;letter-spacing:.08em;color:var(--muted)}
.rline{display:flex;justify-content:space-between;gap:8px;padding:8px 10px;border:1px solid var(--line);border-radius:9px;margin-bottom:7px;font-size:11.5px;background:#fff;transition:.4s}
.rline b{font-variant-numeric:tabular-nums;color:var(--navy)}
.rline.m{border-color:#bfe3cf;background:#f1faf5}
.rline.x{border-color:#f3d2c4;background:#fff7f3}
#reconSvg{position:absolute;inset:0;pointer-events:none;overflow:visible}
.recon-steps{display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap}
.recon-steps span{display:flex;align-items:center;gap:7px;font-size:12px;font-weight:600;color:#475779;padding:6px 10px;border-radius:99px;background:var(--soft);border:1px solid var(--line);transition:.3s}
.recon-steps span.on{background:var(--blue);color:#fff;border-color:var(--blue)}
.recon-steps span em{font-style:normal;width:18px;height:18px;border-radius:50%;background:rgba(0,0,0,.08);display:grid;place-items:center;font-size:10px}
.recon-sum{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:10px}
.recon-sum div{padding:10px;border-radius:10px;background:var(--soft);font-size:11px;color:var(--muted)}
.recon-sum strong{display:block;font:800 20px var(--font-t);color:var(--navy)}

/* Module 4 : analytique */
.ana{display:grid;grid-template-columns:1.1fr .9fr;gap:16px}
.ana-bar{display:flex;height:34px;border-radius:9px;overflow:hidden;margin:8px 0 6px}
.ana-bar span{display:grid;place-items:center;color:#fff;font-size:11px;font-weight:700;width:0;transition:width 1.2s cubic-bezier(.2,.8,.2,1)}
.legend{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:11.5px;color:var(--muted)}
.legend i{display:inline-block;width:9px;height:9px;border-radius:3px;margin-right:5px}
.axes{display:grid;gap:8px}
.axe{border:1px solid var(--line);border-radius:12px;padding:10px 12px;font-size:12px}
.axe b{font-family:var(--font-t);color:var(--navy)}
.axe .secs{display:flex;flex-wrap:wrap;gap:5px;margin-top:7px}
.axe .secs span{padding:3px 8px;border-radius:7px;background:var(--blue-50);color:var(--blue-600);font-size:11px;font-weight:600}
.donut{display:block;margin:4px auto 0}
.donut circle{transition:stroke-dasharray 1.4s cubic-bezier(.2,.8,.2,1)}

/* Module 5 : états */
.tabs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px;align-items:center}
.tabs button{border:1px solid var(--line);background:#fff;padding:8px 13px;border-radius:10px;font:700 12.5px var(--font-t);color:#475779;cursor:pointer}
.tabs button[aria-selected="true"]{background:#eaf1ff;border-color:#cddcfb;color:#2350d8}
.state-panel{display:none;animation:fade .5s}
.state-panel.on{display:block}
@keyframes fade{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
.bw-toggle{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--muted);margin-left:auto}
.switch{width:38px;height:22px;border-radius:99px;background:#d7deea;border:0;position:relative;cursor:pointer;transition:.3s}
.switch:after{content:"";position:absolute;top:3px;left:3px;width:16px;height:16px;border-radius:50%;background:#fff;transition:.3s;box-shadow:0 1px 3px rgba(0,0,0,.2)}
.switch[aria-checked="true"]{background:var(--blue)}
.switch[aria-checked="true"]:after{left:19px}
.states.bw{filter:grayscale(1) contrast(1.1)}
.st-title{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:8px}
.st-title b{font:800 14px var(--font-t);color:var(--navy)}
.st-title small{color:var(--muted);font-size:11px}
table.mini tr.sub td{font-weight:800;background:var(--blue-50);color:var(--navy)}
.bars{display:flex;align-items:flex-end;gap:6px;height:90px;margin-top:10px}
.bars i{flex:1;border-radius:5px 5px 0 0;background:linear-gradient(var(--blue-400),var(--blue));transform-origin:bottom;transform:scaleY(.05);transition:transform 1s cubic-bezier(.2,.8,.2,1)}
.in .bars i{transform:scaleY(1)}

/* Tableau de bord reproduit (Pilotage Performance) */
.dash-hero{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:16px 20px;border-radius:14px;color:#fff;background:linear-gradient(100deg,#1d3fb0,#2c63e6);box-shadow:0 10px 24px -14px rgba(31,63,174,.8)}
.dash-hero small{display:block;font-size:8.5px;letter-spacing:.12em;font-weight:700;opacity:.85}
.dash-hero b{display:block;font:800 19px var(--font-t);margin:3px 0}
.dash-hero span{font-size:10px;opacity:.9}
.dash-res{padding:9px 16px;border-radius:11px;border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.1);text-align:center}
.dash-res strong{display:block;font:800 21px var(--font-t)}
.dash-res em{font-style:normal;display:inline-block;font-size:9px;font-weight:700;padding:1px 7px;border-radius:5px;background:#dcfce7;color:#15803d}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:10px}
.kpi{position:relative;background:#fff;border:1px solid #e6ebf3;border-radius:12px;padding:11px 12px 0;overflow:hidden;border-left:3px solid var(--c)}
.kpi .h{display:flex;align-items:center;gap:7px;font-size:10px;font-weight:700;color:#334155}
.kpi .h i{width:20px;height:20px;border-radius:6px;display:grid;place-items:center;font-size:9px;color:var(--c);background:color-mix(in srgb,var(--c) 12%,#fff)}
.kpi strong{display:block;font:800 19px var(--font-t);color:#0f1e3d;margin:6px 0 3px;font-variant-numeric:tabular-nums}
.kpi .v{display:inline-block;font-size:8.5px;font-weight:800;padding:1px 6px;border-radius:4px;background:#dcfce7;color:#15803d}
.kpi .v.r{background:#fee2e2;color:#b91c1c}
.kpi svg{display:block;width:calc(100% + 24px);margin:4px -12px 0;height:38px}
.kpi svg path{stroke-dasharray:400;stroke-dashoffset:400;transition:stroke-dashoffset 1.6s ease}
.in .kpi svg path{stroke-dashoffset:0}
.dash-row{display:grid;grid-template-columns:1.6fr 1fr;gap:10px;margin-top:10px}
.dash-row h5{margin:0;font:800 12px var(--font-t);color:#0f1e3d}
.dash-row .sub{font-size:9.5px;color:#64748b}
.mchart{display:flex;align-items:flex-end;gap:9px;height:150px;margin-top:10px;padding:0 4px;border-bottom:1px solid #e6ebf3;position:relative}
.mchart .m{flex:1;display:flex;align-items:flex-end;gap:2px;height:100%}
.mchart .m i{flex:1;border-radius:3px 3px 0 0;transform-origin:bottom;transform:scaleY(.04);transition:transform 1.1s cubic-bezier(.2,.8,.2,1)}
.in .mchart .m i{transform:scaleY(1)}
.mchart .m i:first-child{background:#3b4fc4}.mchart .m i:last-child{background:#f5a524}
.mchart svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible}
.months{display:flex;gap:9px;padding:4px 4px 0;font-size:8.5px;color:#64748b}.months span{flex:1;text-align:center}
.legend2{display:flex;gap:12px;font-size:9.5px;color:#334155;margin-top:8px}.legend2 i{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px}
.spend{display:grid;gap:9px;margin-top:10px}
.spend div{font-size:10px;color:#1e293b}
.spend div b{float:right;font-variant-numeric:tabular-nums}
.spend div i{display:block;height:5px;border-radius:3px;background:#e9eef6;margin-top:4px;overflow:hidden}
.spend div i:after{content:"";display:block;height:100%;width:var(--w);background:#2350d8;border-radius:3px;transform-origin:left;transform:scaleX(0);transition:transform 1.2s cubic-bezier(.2,.8,.2,1)}
.in .spend div i:after{transform:scaleX(1)}
.chapters{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:18px}
.chapters a{display:block;text-align:left;border:1px solid var(--line);background:#fff;border-radius:14px;padding:14px;transition:.2s}
.chapters a:hover{border-color:var(--blue);transform:translateY(-2px)}
.chapters b{display:block;font:700 14px var(--font-t);color:var(--navy)}
.chapters b i{color:var(--blue);margin-right:6px}
.chapters small{color:var(--muted);font-size:12px}

/* Module 6 : IA */
.chat{display:grid;gap:10px}
.msg{max-width:86%;padding:10px 13px;border-radius:14px;font-size:13px;line-height:1.5;opacity:0;transform:translateY(8px);transition:.5s}
.msg.on{opacity:1;transform:none}
.msg.u{justify-self:end;background:var(--blue);color:#fff;border-bottom-right-radius:4px}
.msg.a{background:#f2f5fb;color:#22314f;border-bottom-left-radius:4px}
.tool{display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:700;color:#5b3fd6;background:#f0ebff;padding:3px 8px;border-radius:7px;margin-bottom:6px}
.proposal{margin-top:8px;border:1px solid #d9e2f2;border-radius:10px;background:#fff;padding:8px}
.proposal .act{display:flex;gap:6px;margin-top:8px}
.proposal .act span{padding:5px 10px;border-radius:7px;font-size:11px;font-weight:700;background:var(--soft);color:#475779}
.proposal .act span.v{background:var(--ok);color:#fff}
.typing{display:inline-flex;gap:4px}
.typing i{width:6px;height:6px;border-radius:50%;background:#9aa8c2;animation:typ 1s infinite}
.typing i:nth-child(2){animation-delay:.15s}.typing i:nth-child(3){animation-delay:.3s}
@keyframes typ{0%,60%,100%{transform:none;opacity:.5}30%{transform:translateY(-4px);opacity:1}}
.ia-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:40px}
.ia-card{padding:20px;border-radius:16px;background:#fff;border:1px solid var(--line)}
.ia-card i.fa-solid{width:40px;height:40px;border-radius:11px;display:grid;place-items:center;background:linear-gradient(135deg,#efe9ff,#e3edff);color:#5b3fd6;margin-bottom:12px}
.ia-card h3{font-size:16.5px;margin-bottom:6px}
.ia-card p{font-size:14px;color:var(--muted)}

/* Module 7 : liaisons / flux (fond clair) */
.flow-sec{background:linear-gradient(180deg,#f5f8fd,#fff);position:relative;overflow:hidden}
.flow-box{position:relative;border-radius:24px;border:1px solid var(--line);background:#fff;padding:18px;box-shadow:var(--shadow-sm)}
#flowSvg{display:block;width:100%;height:auto}
.flow-legend{display:flex;flex-wrap:wrap;gap:16px;justify-content:center;margin-top:12px;font-size:13px;color:var(--muted)}
.flow-legend span{display:inline-flex;align-items:center;gap:7px}
.flow-legend i{width:10px;height:10px;border-radius:50%}
.flow-cols{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:40px}
.code-card{background:#fbfcfe;border:1px solid var(--line);border-radius:16px;overflow:hidden}
.code-card .hd{display:flex;align-items:center;gap:8px;padding:10px 14px;border-bottom:1px solid var(--line);background:#fff;font:600 12px ui-monospace,Menlo,Consolas,monospace;color:#33456a}
.code-card .hd b{padding:2px 7px;border-radius:5px;background:#11875a;color:#fff;font-size:11px}
.code-card pre{margin:0;padding:14px;font:12px/1.6 ui-monospace,Menlo,Consolas,monospace;color:#1e293b;overflow:auto;max-height:310px}
.code-card .k{color:#1f5ae0}.code-card .s{color:#0f7a4a}.code-card .n{color:#b45309}.code-card .cm{color:#7c8aa5}
.steps-dark{list-style:none;margin:0;padding:0;display:grid;gap:12px;counter-reset:s}
.steps-dark li{counter-increment:s;display:grid;grid-template-columns:36px 1fr;gap:12px;padding:14px;border-radius:14px;background:#fff;border:1px solid var(--line);font-size:14px;color:#33456a}
.steps-dark li:before{content:counter(s);width:36px;height:36px;border-radius:10px;background:var(--blue-50);color:var(--blue);display:grid;place-items:center;font:800 15px var(--font-t)}
.steps-dark b{color:var(--navy)}
.steps-dark code{background:var(--blue-50);padding:1px 5px;border-radius:5px;font-size:12.5px;color:var(--blue-600)}

/* Module 8 : cabinets */
.deck{position:relative;height:400px;perspective:1600px}
.dossier{position:absolute;width:250px;padding:16px;border-radius:18px;background:#fff;border:1px solid var(--line);box-shadow:var(--shadow);transition:transform 1s cubic-bezier(.2,.8,.2,1);transform-style:preserve-3d}
.dossier .top{display:flex;align-items:center;gap:10px;margin-bottom:12px}
.dossier .av{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;color:#fff;font:800 13px var(--font-t)}
.dossier b{font:800 14px var(--font-t);color:var(--navy);display:block}
.dossier small{font-size:11.5px;color:var(--muted)}
.dossier .kv{display:flex;justify-content:space-between;font-size:12px;padding:5px 0;border-top:1px solid #eef2f8;color:#475779}
.dossier .kv strong{color:var(--navy);font-variant-numeric:tabular-nums}
.tag{display:inline-block;padding:2px 8px;border-radius:99px;font-size:10.5px;font-weight:700}
.tag.g{background:#e3f4ea;color:var(--ok)}.tag.b{background:var(--blue-50);color:var(--blue)}.tag.o{background:#fff4dc;color:var(--warn)}

/* Module 9 : sécurité (panneau clair) */
.vault-panel{position:relative;padding:22px;border-radius:24px;background:#fff;border:1px solid var(--line);box-shadow:var(--shadow);overflow:hidden}
.vault-panel .vh{display:flex;justify-content:space-between;color:#475779;font:600 12px ui-monospace,Menlo,monospace;margin-bottom:14px}
.vault{position:relative;display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.vault .cell{background:#f8faff}
.vault .cell.me{border-color:var(--blue);background:#fff;box-shadow:0 0 0 4px rgba(31,90,224,.12)}
.vault .cell.reject:after{content:"404";position:absolute;right:10px;bottom:8px;font:800 12px ui-monospace,monospace;color:var(--err);opacity:0;animation:nope 3.6s infinite}
@keyframes nope{0%,72%{opacity:0}78%,92%{opacity:1}100%{opacity:0}}
.req{position:absolute;top:50%;left:16%;width:14px;height:14px;margin-top:-7px;border-radius:50%;background:#f59e0b;box-shadow:0 0 12px rgba(245,158,11,.7);animation:req 3.6s infinite cubic-bezier(.5,0,.5,1);z-index:2}
@keyframes req{0%{left:16%;opacity:0}10%{opacity:1}70%{left:44%;opacity:1}76%{left:40%;background:#ef4444;box-shadow:0 0 12px rgba(239,68,68,.7)}90%{left:22%;opacity:.8}100%{left:16%;opacity:0}}
.cell{position:relative;padding:16px;border-radius:16px;border:1.5px solid var(--line);background:#fff;min-height:150px;overflow:hidden}
.cell b{font:800 13.5px var(--font-t);color:var(--navy)}
.cell small{display:block;color:var(--muted);font-size:11.5px}
.cell .lock{position:absolute;right:12px;top:12px;color:var(--blue);font-size:14px}
.cell .rows i{display:block;height:7px;border-radius:4px;background:#edf1f8;margin-top:8px}
.cell.reject{animation:shake 3.6s infinite}
@keyframes shake{0%,70%,100%{transform:none;border-color:var(--line)}74%{transform:translateX(-5px);border-color:var(--err)}78%{transform:translateX(5px)}82%{transform:translateX(-3px)}86%{transform:none;border-color:var(--err)}}
.probe{position:absolute;padding:6px 10px;border-radius:9px;background:#f1f5fb;color:#33456a;border:1px solid var(--line);font:600 11px ui-monospace,Menlo,monospace;white-space:nowrap;box-shadow:var(--shadow-sm)}
.sec-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:14px;margin-top:22px}
.sec-item{display:flex;gap:12px;padding:14px;border-radius:14px;background:var(--soft);font-size:13.5px;color:#33456a}
.sec-item i{color:var(--blue);margin-top:3px}
.sec-item b{display:block;color:var(--navy);font-family:var(--font-t)}

/* Offres (catalogue du super admin) */
.offers{display:grid;grid-template-columns:repeat(2,minmax(0,420px));justify-content:center;gap:22px;align-items:stretch}
.offer{position:relative;display:flex;flex-direction:column;padding:30px;border-radius:24px;background:#fff;border:1px solid var(--line);transition:.3s;text-align:left}
.offer:hover{transform:translateY(-6px);box-shadow:var(--shadow)}
.offer.feat{border:2px solid var(--blue);box-shadow:0 24px 50px -30px rgba(31,90,224,.6)}
.offer .ribbon{position:absolute;top:18px;right:18px;padding:4px 10px;border-radius:99px;background:var(--blue-50);color:var(--blue);font-size:11px;font-weight:800}
.offer .ic{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:var(--blue-50);color:var(--blue);font-size:18px;margin-bottom:14px}
.offer h3{font-size:21px}
.offer .for{font-size:14px;color:var(--muted);margin:6px 0 16px}
.offer ul{list-style:none;padding:0;margin:18px 0 24px;display:grid;gap:9px;font-size:14px;color:#33456a}
.offer ul li{display:flex;gap:10px}
.offer ul i{color:var(--ok);margin-top:4px}
.offer .btn{margin-top:auto}
.lp-offres{display:grid;gap:10px}
.lp-offre{border:1px solid var(--line);border-radius:14px;padding:12px 14px;background:#f8faff}
.lp-offre-nom{font:800 15px var(--font-t);color:var(--navy)}
.lp-offre-prix{font:800 24px var(--font-t);color:var(--blue);letter-spacing:-.02em;margin-top:2px}
.lp-offre-prix small{font-size:13px;color:var(--muted);font-weight:600;margin-left:3px}
.lp-offre-annuel{font-size:13px;color:#475779;font-weight:600}
.lp-offre-desc{font-size:12.5px;color:var(--muted);margin-top:4px}
.offers-empty{max-width:620px;margin:0 auto;padding:22px;border:1px dashed #c6d4ec;border-radius:16px;color:var(--muted)}

/* Témoignages */
.quotes{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
.quote{margin:0;padding:24px;border-radius:20px;background:#fff;border:1px solid var(--line);display:flex;flex-direction:column;gap:18px}
.quote i.fa-quote-left{color:var(--blue-400);font-size:20px}
.quote p{font-size:14.5px;color:#33456a}
.quote .who{display:flex;gap:12px;align-items:center;margin-top:auto;padding-top:14px;border-top:1px solid #eef2f8}
.quote .ini{flex:none;width:44px;height:44px;border-radius:50%;display:grid;place-items:center;font:800 14px var(--font-t);color:var(--blue-600);background:var(--blue-50);border:1px solid var(--blue-100)}
.quote .who b{display:block;font-family:var(--font-t);color:var(--navy);font-size:14px;letter-spacing:.01em}
.quote .who small{color:var(--muted);font-size:12px}

/* FAQ */
.faq{max-width:860px;margin:auto;display:grid;gap:10px}
.faq details{border:1px solid var(--line);border-radius:16px;background:#fff;transition:box-shadow .3s}
.faq details[open]{box-shadow:var(--shadow-sm)}
.faq summary{list-style:none;cursor:pointer;padding:18px 22px;font:700 16px var(--font-t);color:var(--navy);display:flex;justify-content:space-between;gap:16px;align-items:center}
.faq summary::-webkit-details-marker{display:none}
.faq summary:after{content:"+";font-size:22px;color:var(--blue);transition:transform .3s;flex:none}
.faq details[open] summary:after{transform:rotate(45deg)}
.faq .ans{padding:0 22px 20px;color:var(--muted);font-size:15px}

/* CTA (clair, le bleu en accent) */
.cta{position:relative;overflow:hidden;border-radius:32px;padding:64px 40px;text-align:center;background:radial-gradient(520px 260px at 12% 0%,#dfe9ff 0,transparent 70%),radial-gradient(520px 260px at 92% 100%,#e8f3ec 0,transparent 70%),#f5f8fd;border:1px solid var(--line)}
.cta h2{font-size:clamp(30px,4vw,48px);letter-spacing:-.035em}
.cta p{max-width:620px;margin:16px auto 30px;color:var(--muted);font-size:17px}
.cta .actions{display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
.cta small{display:block;margin-top:18px;color:var(--muted);font-size:13px}

/* Pied de page (clair) */
footer{background:#f5f8fd;border-top:1px solid var(--line);color:#4a5b7a;padding:60px 0 26px;margin-top:110px}
.foot-grid{display:grid;grid-template-columns:1.4fr repeat(3,1fr);gap:30px}
footer h4{font-size:14px;margin-bottom:12px}
footer ul{list-style:none;padding:0;margin:0;display:grid;gap:8px;font-size:14px}
footer a:hover{color:var(--blue)}
footer ul i{color:var(--blue);width:16px}
.foot-bottom{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;border-top:1px solid var(--line);margin-top:40px;padding-top:22px;font-size:13px}
.foot-bottom a{color:var(--blue-600);font-weight:600}

/* Apparition au scroll */
.reveal{opacity:0;transform:translateY(28px);transition:opacity .8s cubic-bezier(.2,.7,.2,1),transform .8s cubic-bezier(.2,.7,.2,1)}
.reveal.in{opacity:1;transform:none}
.reveal.d1{transition-delay:.08s}.reveal.d2{transition-delay:.16s}.reveal.d3{transition-delay:.24s}
[data-speed]{will-change:transform}

/* Responsive */
@media (max-width:1080px){
  .navlinks{display:none}
  .burger{display:grid;place-items:center}
  .mobile-menu.open{display:grid;gap:4px;padding:10px 16px 18px;border-top:1px solid var(--line);background:#fff}
  .mobile-menu a{padding:12px 6px;font-weight:600;border-bottom:1px solid #f0f3f9}
  .hero-grid,.module,.flow-cols{grid-template-columns:1fr;gap:40px}
  .module.rev{grid-template-columns:1fr}
  .module.rev .mod-text{order:0}
  .hero-stage{height:440px}
  .stats{grid-template-columns:repeat(3,1fr)}
  .stat:nth-child(3){border-right:0}
  .stat:nth-child(n+4){border-top:1px solid var(--line)}
  .quotes,.ia-cards{grid-template-columns:1fr 1fr}
  .kpis{grid-template-columns:1fr 1fr}
  .dash-row{grid-template-columns:1fr}
  .chapters{grid-template-columns:1fr 1fr}
  .foot-grid{grid-template-columns:1fr 1fr}
  .tilt,.rev .tilt{transform:none}
}
@media (max-width:640px){
  body{font-size:15px}
  .navactions .btn-ghost{display:none}
  .hide-sm{display:none}
  .dossier{width:54%;padding:11px}
  .dossier .av{width:30px;height:30px;font-size:11px}
  .dossier b{font-size:12px}
  .deck .dossier:nth-child(3){left:46%!important}
  .deck .dossier:nth-child(5){left:44%!important}
  .deck .dossier:nth-child(2){left:24%!important}
  .deck .dossier:nth-child(1){left:0!important}
  .deck .dossier:nth-child(4){left:6%!important}
  .vault{grid-template-columns:1fr 1fr 1fr!important}
  .cell{min-height:120px;padding:10px}
  .navactions .btn-primary{padding:0 12px;font-size:13px}
  .brand small{display:none}
  .hero{padding:40px 0 20px}
  .hero .lead{font-size:16px}
  .hero-actions .btn{flex:1 1 100%}
  .hero-stage{height:340px}
  .float-chip{font-size:11.5px;padding:7px 10px}
  .float-chip .ic{width:26px;height:26px;font-size:12px}
  .chip-c,.chip-d{display:none}
  .stats{grid-template-columns:1fr 1fr}
  .stat{border-right:0!important;border-top:1px solid var(--line)}
  .stat:nth-child(-n+2){border-top:0}
  .stat:nth-child(odd){border-right:1px solid var(--line)!important}
  .stat:last-child{grid-column:1/-1;border-right:0!important}
  .stat strong{font-size:26px}
  .section{padding:72px 0}
  .sec-grid{grid-template-columns:1fr}
  .offers,.quotes,.ia-cards,.chapters,.foot-grid{grid-template-columns:1fr}
  .cta .btn{width:100%}
  .deck{height:470px}
  .cta{padding:50px 20px;border-radius:24px}
}
@media (prefers-reduced-motion:reduce){
  *,*:before,*:after{animation-duration:.001ms!important;animation-iteration-count:1!important;transition-duration:.001ms!important;scroll-behavior:auto!important}
  .reveal{opacity:1;transform:none}
  .laser{display:none}
}
</style>
</head>
<body>
<a class="skip" href="#contenu">Aller au contenu</a>

<!-- Logo ComptaFlow redessiné en SVG (à remplacer par le logo officiel fourni) -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <defs>
    <linearGradient id="lg-logo" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#4c91ff"/><stop offset=".5" stop-color="#1760d8"/><stop offset="1" stop-color="#07317e"/></linearGradient>
    <symbol id="logo" viewBox="0 0 386 386">
      <rect width="386" height="386" rx="86" fill="url(#lg-logo)"/>
      <g transform="translate(46 76)" fill="none" stroke="#fff" stroke-linecap="round" stroke-linejoin="round">
        <path d="M182 23a119 119 0 1 0 0 210" stroke-width="31"/>
        <path d="M126 82v103m52-103v103" stroke-width="29"/>
        <path d="M235 81q35 44 0 88M259 57q55 67 0 136" stroke-width="16"/>
      </g>
    </symbol>
  </defs>
</svg>

<header class="topbar" id="topbar">
  <div class="wrap nav">
    <a class="brand" href="#top" aria-label="ComptaFlow, accueil"><svg aria-hidden="true"><use href="#logo"/></svg><span>ComptaFlow<small>par DC-KNOWING</small></span></a>
    <nav class="navlinks" aria-label="Navigation principale">
      <a href="#modules">Modules</a><a href="#liasse">Liasse DGI</a><a href="#liaisons">Liaisons</a><a href="#cabinets">Cabinets</a><a href="#offres">Offres</a><a href="#faq">FAQ</a>
    </nav>
    <div class="navactions">
      <a class="btn btn-ghost" href="{{ route('login') }}">Connexion</a>
      <a class="btn btn-primary" href="{{ route('landing.pricing') }}"><span>Essai gratuit<span class="hide-sm"> 7 jours</span></span></a>
      <button class="burger" id="burger" aria-expanded="false" aria-controls="mmenu" aria-label="Ouvrir le menu"><i class="fa-solid fa-bars"></i></button>
    </div>
  </div>
  <nav class="mobile-menu" id="mmenu" aria-label="Navigation mobile">
    <a href="#modules">Modules</a><a href="#liasse">Liasse DGI</a><a href="#liaisons">Liaisons</a><a href="#cabinets">Cabinets</a><a href="#offres">Offres</a><a href="#faq">FAQ</a><a href="{{ route('guide.index') }}">Guide</a><a href="{{ route('login') }}">Connexion</a><a href="{{ route('landing.pricing') }}">Essai gratuit 7 jours</a>
  </nav>
</header>

<main id="contenu">
<!-- ============ HÉROS ============ -->
<section class="hero" id="top">
  <div class="wrap">
    <div class="hero-grid">
      <div>
        <span class="eyebrow reveal"><i class="fa-solid fa-circle-check"></i> SYSCOHADA révisé · Côte d'Ivoire</span>
        <h1 class="reveal d1">De la pièce<br>à la liasse DGI,<br><span class="grad">sans ressaisie.</span></h1>
        <p class="lead reveal d2">ComptaFlow lit vos factures, propose les écritures, rapproche la banque et produit bilan, compte de résultat, TFT et liasse fiscale SN ou SMT avec son fichier XML pour e-impots. Pour une entreprise ou pour tout un cabinet.</p>
        <div class="hero-actions reveal d3">
          <a class="btn btn-primary" href="{{ route('landing.pricing') }}">Démarrer l'essai gratuit <i class="fa-solid fa-arrow-right"></i></a>
          <a class="btn btn-ghost" href="{{ route('login') }}"><i class="fa-solid fa-right-to-bracket"></i> Se connecter</a>
        </div>
        <div class="hero-trust reveal d3">
          <span><i class="fa-solid fa-check"></i> 7 jours gratuits, sans engagement</span>
          <span><i class="fa-solid fa-check"></i> Données cloisonnées par entreprise</span>
          <span><i class="fa-solid fa-check"></i> Montants en F CFA</span>
        </div>
      </div>
      <div class="hero-stage" id="heroStage" aria-label="Illustration 3D : des pièces comptables (factures, relevés, pages de liasse) convergent vers le registre ComptaFlow" role="img">
        <canvas id="hero3d" aria-hidden="true"></canvas>
        <div class="hero-fallback" aria-hidden="true">
          <svg width="260" height="260" viewBox="0 0 386 386"><use href="#logo"/></svg>
        </div>
        <div class="float-chip chip-a" data-speed="-0.06"><span class="ic" style="background:#5b3fd6"><i class="fa-solid fa-wand-magic-sparkles"></i></span><span>Facture lue par l'IA<small>3 lignes proposées · 601 / 445 / 401</small></span></div>
        <div class="float-chip chip-b" data-speed="0.05"><span class="ic" style="background:var(--liasse)"><i class="fa-solid fa-file-circle-check"></i></span><span>Liasse SN prête<small>12 contrôles satisfaits</small></span></div>
        <div class="float-chip chip-c" data-speed="-0.04"><span class="ic" style="background:var(--blue)"><i class="fa-solid fa-building-columns"></i></span><span>Relevé SGCI rapproché<small>46 / 49 lignes pointées</small></span></div>
        <div class="float-chip chip-d" data-speed="0.07"><span class="ic" style="background:#0e7490"><i class="fa-solid fa-right-left"></i></span><span>SELFLOW → ComptaFlow<small>Opération FA42 reçue, équilibrée</small></span></div>
      </div>
    </div>

    <div class="stats reveal" aria-label="ComptaFlow en chiffres">
      <div class="stat"><strong>40 à 100</strong><span>pages de liasse, selon les données du dossier</span></div>
      <div class="stat"><strong>SN · SMT</strong><span>les deux régimes de la DGI</span></div>
      <div class="stat"><strong><span data-count="4289">0</span></strong><span>champs du XML DGI cartographiés</span></div>
      <div class="stat"><strong><span data-count="250">0</span>/250</strong><span>valeurs identiques au classeur modèle</span></div>
      <div class="stat"><strong><span data-count="7">0</span> j</strong><span>d'essai gratuit</span></div>
    </div>
  </div>
</section>

<div class="band wrap">
  <p>Conçu pour le cadre comptable et fiscal de la zone OHADA</p>
  <div class="band-row">
    <span>SYSCOHADA révisé</span><span>Système normal (SN)</span><span>Système minimal de trésorerie (SMT)</span><span>Télédéclaration e-impots</span><span>Liasse DGI Côte d'Ivoire</span><span>Plan comptable OHADA</span>
  </div>
</div>

<!-- ============ MODULE 1 : SAISIE + SCAN ============ -->
<section class="section" id="modules">
  <div class="wrap module">
    <div class="mod-text reveal">
      <span class="mod-num">SAISIE DES ÉCRITURES</span>
      <h2>Photographiez la facture. L'écriture se propose seule.</h2>
      <p>La Nouvelle saisie accepte une photo ou un PDF : le scan IA lit le fournisseur, la date, le HT, la TVA et le TTC, puis propose le journal, les comptes et la ventilation analytique. Vous relisez, vous corrigez, vous validez : rien n'est enregistré avant.</p>
      <ul class="ticks">
        <li><i class="fa-solid fa-check"></i><span><b>Saisie classique</b> par journal, avec tiers, libellé, débit et crédit, et contrôle d'équilibre en direct.</span></li>
        <li><i class="fa-solid fa-check"></i><span><b>Imputation par lot</b> : une carte par facture, règlement généré seulement si la facture est payée.</span></li>
        <li><i class="fa-solid fa-check"></i><span><b>Brouillons, rejets, doublons</b> : une page à deux onglets et une détection par pièce (date + journal + total).</span></li>
        <li><i class="fa-solid fa-check"></i><span><b>Imports</b> Texte, Excel/CSV, XML et HTML avec correspondance des colonnes, annulables depuis la Gouvernance.</span></li>
      </ul>
      <span class="path"><i class="fa-solid fa-location-dot"></i> Traitement › Saisie › Nouvelle saisie</span>
    </div>
    <div class="reveal d1">
      <x-landing.ecran class="tilt" id="scanDemo" actif="Traitement" adresse="Traitement › Saisie › Nouvelle saisie" titre="Nouvelle <span>écriture</span>" classe-titre="up" :largeur="900"
        :menu="['Traitement' => [], 'Saisie' => [['Nouvelle saisie','fa-circle-plus',true],['Imputation par lot','fa-layer-group'],['Analyse Comptable IA','fa-robot'],['Assistant IA Premium','fa-user-tie']], 'Consultation' => [['Liste des écritures','fa-list-check'],['Hub des Journaux','fa-layer-group'],['Hub des Tiers','fa-address-book'],['Lettrage des Tiers','fa-link']], 'Suivi' => [['Rejets & brouillons','fa-file-pen'],['Exercice comptable','fa-calendar-check']]]">
        <div class="app-card">
          <div class="entry-head">
            <div><span class="app-lbl">Exercice</span><span class="app-in lock"><i class="fa-solid fa-lock"></i> EXERCICE 2026</span></div>
            <div><span class="app-lbl">Journal *</span><span class="app-in" data-f="j"></span></div>
            <div><span class="app-lbl">Jour *</span><span class="app-in" data-f="d"></span></div>
            <div><span class="app-lbl">N° de pièce</span><span class="app-in" data-f="r"></span></div>
            <div class="acts"><span class="app-btn o pulse"><i class="fa-solid fa-expand"></i> Scanner facture</span><span class="app-btn p"><i class="fa-solid fa-plus"></i> Nouvelle saisie</span></div>
          </div>
        </div>
        <div class="app-tabs"><span class="on"><i class="fa-solid fa-table"></i> Écritures du journal</span><span><i class="fa-solid fa-list"></i> Liste des écritures (Consultation)</span></div>
        <div class="app-card">
          <div class="scan-grid">
            <div class="invoice" aria-hidden="true">
              <div class="laser"></div>
              <h5 class="hl" data-k="f">SOCOBAT SARL</h5>
              <div style="color:#7a88a3">Abidjan, Plateau · CC 1234567A</div>
              <div class="ln" style="width:70%"></div>
              <div class="row"><span>Facture</span><b class="hl" data-k="r">FA-2026-1187</b></div>
              <div class="row"><span>Date</span><b class="hl" data-k="d">18/11/2026</b></div>
              <div class="ln"></div><div class="ln" style="width:85%"></div><div class="ln" style="width:60%"></div>
              <div class="row"><span>Total HT</span><b class="hl" data-k="ht">850 000</b></div>
              <div class="row"><span>TVA 18 %</span><b class="hl" data-k="tva">153 000</b></div>
              <div class="row tot"><span>Net à payer</span><b class="hl" data-k="ttc">1 003 000</b></div>
            </div>
            <div>
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px"><b style="font-size:11.5px;color:#0f1e3d">Proposition du scan</b><span class="ai-badge"><i class="fa-solid fa-wand-magic-sparkles"></i> Scan IA</span></div>
              <table class="mini">
                <thead><tr><th>Compte</th><th>Libellé</th><th class="n">Débit</th><th class="n">Crédit</th></tr></thead>
                <tbody>
                  <tr class="erow"><td>601100</td><td>Achats de marchandises</td><td class="n">850 000</td><td class="n"></td></tr>
                  <tr class="erow"><td>445200</td><td>TVA récupérable</td><td class="n">153 000</td><td class="n"></td></tr>
                  <tr class="erow"><td>401100</td><td>SOCOBAT SARL</td><td class="n"></td><td class="n">1 003 000</td></tr>
                </tbody>
              </table>
              <div class="balance-pill" id="balPill"><span>Écart débit / crédit</span><span id="balVal">1 003 000</span></div>
            </div>
          </div>
        </div>
      </x-landing.ecran>
    </div>
  </div>
</section>

<!-- ============ MODULE 2 : LIASSE (vert) ============ -->
<section class="section soft liasse-scope" id="liasse">
  <div class="wrap module rev">
    <div class="mod-text reveal">
      <span class="mod-num">LIASSE FISCALE SN ET SMT</span>
      <h2>La liasse se calcule depuis la balance. Le XML DGI suit.</h2>
      <p>Bilan actif et passif, compte de résultat, TFT et notes annexes sont calculés depuis la balance de l'exercice. Le PDF reproduit page par page les modèles DGI, selon le régime fiscal de l'entreprise (système normal ou système minimal de trésorerie). Le nombre de pages n'est pas fixe : il dépend des données du dossier (notes retenues, tableaux qui débordent sur des pages de suite, états DGI joints) et peut aller de quelques dizaines à une centaine de pages.</p>
      <ul class="ticks">
        <li><i class="fa-solid fa-check"></i><span><b>Contrôles de cohérence</b> recalculés à chaque affichage : pièces équilibrées, bilan BZ = DZ, trésorerie du TFT, notes 3A et 3C, régime et chiffre d'affaires, renseignements obligatoires.</span></li>
        <li><i class="fa-solid fa-check"></i><span><b>Fichier XML de télédéclaration</b> conforme à la carte EDI du classeur DGI, refusé tant qu'un contrôle est en écart, avec historique et empreinte SHA-256.</span></li>
        <li><i class="fa-solid fa-check"></i><span><b>Fiche R4 automatique</b> : les notes sans donnée passent en « N/A » et ne s'impriment pas ; les états 301 et 302 déposés sont insérés à leur place.</span></li>
        <li><i class="fa-solid fa-check"></i><span><b>N-1 absent ?</b> L'ouverture se reconstruit à partir des à-nouveaux, en quatre étapes contrôlées.</span></li>
      </ul>
      <span class="path"><i class="fa-solid fa-location-dot"></i> Rapports › Document comptable › Liasse Fiscale · Fichier XML DGI</span>
    </div>
    <div class="reveal d1">
      <x-landing.ecran class="tilt" actif="Pilotage" adresse="Rapports › Liasse fiscale" titre="Liasse <span>fiscale</span>" classe-titre="vert" :largeur="940"
        :menu="['Rapports' => [['Grand livre','fa-book'],['Balance','fa-scale-balanced']], 'Etats financiers' => [['Bilan Actif/Passif','fa-list-ol'],['Compte de Résultat','fa-file-invoice-dollar'],['Flux de Trésorerie (TFT)','fa-money-bill-transfer']], 'Document comptable' => [['Liasse Fiscale','fa-file-lines',true],['Fichier XML DGI','fa-file-code']]]">
        <div class="app-card lz-head">
          <div><b id="lzTitre">Liasse Système normal</b><small id="lzSous">KADJO DISTRIBUTION · exercice clos le 31/12/2026 · 64 pages</small></div>
          <div class="lz-chips">
            <div class="liasse-tabs" role="tablist" aria-label="Régime de la liasse">
              <button role="tab" aria-selected="true" data-reg="SN">SN</button>
              <button role="tab" aria-selected="false" data-reg="SMT">SMT</button>
            </div>
            <span class="chip" id="lzBilan">Total bilan : 158 340 000</span><span class="chip g" id="lzRes">Résultat : 18 600 000</span><span class="chip r" id="lzCtrl"><i class="fa-solid fa-list-check"></i> Contrôles en cours</span>
          </div>
          <div class="lz-actions" aria-hidden="true">
            <span class="seg"><span class="on">Couleur</span><span>Noir &amp; blanc</span></span>
            <span class="app-btn"><i class="fa-solid fa-id-card"></i> Identification</span>
            <span class="app-btn"><i class="fa-solid fa-pen-to-square"></i> Saisies et notes</span>
            <span class="app-btn"><i class="fa-solid fa-file-code"></i> Fichier XML DGI</span>
            <span class="app-btn g"><i class="fa-solid fa-file-arrow-down"></i> Télécharger la liasse</span>
          </div>
        </div>
        <div class="app-card lz-body">
          <div class="lz-nav" aria-hidden="true">
            <span class="app-lbl">Navigation</span>
            <ol id="lzNav"></ol>
          </div>
          <div class="lz-main">
            <div class="liasse-wrap">
              <div class="sheets" id="sheets" aria-hidden="true"></div>
              <div><ul class="checks" id="checks" aria-live="polite"></ul></div>
            </div>
            <div class="xml" id="xml" aria-label="Extrait du fichier XML DGI généré"></div>
          </div>
        </div>
      </x-landing.ecran>
    </div>
  </div>
</section>

<!-- ============ MODULE 3 : RAPPROCHEMENT ============ -->
<section class="section" id="banque">
  <div class="wrap module">
    <div class="mod-text reveal">
      <span class="mod-num">RAPPROCHEMENT BANCAIRE</span>
      <h2>Déposez le relevé. Le pointage se fait seul.</h2>
      <p>Trois étapes : choisir le journal de banque, déposer le relevé Excel, faire correspondre les colonnes date, libellé, débit et crédit. ComptaFlow pointe automatiquement et sépare ce qui est rapproché de ce qui reste à traiter, côté banque comme côté comptabilité.</p>
      <ul class="ticks">
        <li><i class="fa-solid fa-check"></i><span>Relevés Excel de toutes les banques, colonnes repérées une fois.</span></li>
        <li><i class="fa-solid fa-check"></i><span>Lignes non rapprochées listées des deux côtés pour passer les écritures manquantes (frais, agios).</span></li>
        <li><i class="fa-solid fa-check"></i><span>Postes de trésorerie sur chaque ligne de classe 5 pour alimenter le TFT mensuel.</span></li>
      </ul>
      <span class="path"><i class="fa-solid fa-location-dot"></i> Immo &amp; Banque › Rapprochement bancaire</span>
    </div>
    <div class="reveal d1">
      <x-landing.ecran class="tilt" id="reconDemo" :actif="'Immo & Banque'" adresse="Immo & Banque › Rapprochement bancaire" titre="Rapprochement <span>bancaire</span>" :largeur="880"
        :menu="['Immobilisations' => [['Immobilisations','fa-building'],['Amortissements','fa-chart-area']], 'Banque' => [['Rapprochement bancaire','fa-building-columns',true],['Postes de trésorerie','fa-money-bill-wave']]]">
        <div class="app-card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px"><b style="font:800 13px var(--font-t);color:#0f1e3d"><i class="fa-solid fa-plus" style="color:#2350d8"></i> Nouveau rapprochement · BQ1 Banque SGCI</b><span class="app-tag">Novembre 2026</span></div>
          <div class="recon-steps" aria-hidden="true">
            <span data-s="0"><em>1</em> Journal</span><span data-s="1"><em>2</em> Relevé Excel</span><span data-s="2"><em>3</em> Colonnes</span><span data-s="3"><em><i class="fa-solid fa-check"></i></em> Pointage</span>
          </div>
          <div class="recon" id="recon">
            <svg id="reconSvg" aria-hidden="true"></svg>
            <div>
              <h6>Relevé bancaire</h6>
              <div class="rline" data-l="0"><span>03/11 VIR CLIENT KOFFI</span><b>+1 180 000</b></div>
              <div class="rline" data-l="1"><span>07/11 CHQ 0004512</span><b>−420 000</b></div>
              <div class="rline" data-l="2"><span>12/11 PRLV CIE</span><b>−96 350</b></div>
              <div class="rline" data-l="3"><span>30/11 FRAIS TENUE CPTE</span><b>−12 500</b></div>
            </div>
            <div></div>
            <div>
              <h6>Comptabilité 521100</h6>
              <div class="rline" data-r="1"><span>CHQ 4512 SOCOBAT</span><b>420 000</b></div>
              <div class="rline" data-r="0"><span>Règl. FA-0391 Koffi</span><b>1 180 000</b></div>
              <div class="rline" data-r="2"><span>Facture CIE nov.</span><b>96 350</b></div>
              <div class="rline" data-r="x"><span>Remise espèces 28/11</span><b>250 000</b></div>
            </div>
          </div>
          <div class="recon-sum">
            <div><strong id="rs1">0</strong>rapprochées</div>
            <div><strong id="rs2">0</strong>banque seule</div>
            <div><strong id="rs3">0</strong>compta seule</div>
          </div>
        </div>
      </x-landing.ecran>
    </div>
  </div>
</section>

<!-- ============ MODULE 4 : ANALYTIQUE ============ -->
<section class="section soft" id="analytique">
  <div class="wrap module rev">
    <div class="mod-text reveal">
      <span class="mod-num">COMPTABILITÉ ANALYTIQUE</span>
      <h2>Chaque franc rangé par agence, chantier ou projet.</h2>
      <p>Axes, sections et règles de ventilation : une section porte un N° de plan et un N° de compte, et peut appartenir à plusieurs axes. Pour un compte suivi en analytique, la répartition est proposée d'office à la saisie.</p>
      <ul class="ticks">
        <li><i class="fa-solid fa-check"></i><span>Import des écritures avec analytique : une colonne « N° section » par plan.</span></li>
        <li><i class="fa-solid fa-check"></i><span>Balance et grand livre analytiques, compte d'exploitation mensuel, résultat, bilan et TFT analytiques sur une page à onglets.</span></li>
        <li><i class="fa-solid fa-check"></i><span>Rapport analytique en trois affichages, PDF couleur ou noir et blanc identique à l'écran.</span></li>
      </ul>
      <span class="path"><i class="fa-solid fa-location-dot"></i> Analytique › Règles de ventilation · États analytiques</span>
    </div>
    <div class="reveal d1">
      <x-landing.ecran class="tilt" id="anaDemo" actif="Analytique" adresse="Analytique › Règles de ventilation" titre="Règles de <span>ventilation</span>" :largeur="880"
        :menu="['Analytique' => [['Axes analytiques','fa-diagram-project'],['Sections analytiques','fa-tags'],['Règles de ventilation','fa-sliders',true],['États analytiques','fa-chart-pie']], 'Rapports' => [['Grand livre analytique','fa-book'],['Balance analytique','fa-scale-balanced']]]">
        <div class="app-card">
          <div style="font-size:11px;color:#64748b;margin-bottom:8px"><b style="color:#0f1e3d">622200 Locations de bâtiments</b> · règle proposée d'office à la saisie</div>
          <div class="ana">
            <div>
              <div style="font-size:12px;color:var(--muted)">Montant à ventiler</div>
              <div style="font:800 24px var(--font-t);color:var(--navy)">2 400 000 F</div>
              <div class="ana-bar" aria-hidden="true">
                <span data-w="50" style="background:#1f5ae0">50 %</span><span data-w="30" style="background:#4c86ff">30 %</span><span data-w="20" style="background:#0e7490">20 %</span>
              </div>
              <div class="legend"><span><i style="background:#1f5ae0"></i>Agence Plateau</span><span><i style="background:#4c86ff"></i>Agence Yopougon</span><span><i style="background:#0e7490"></i>Agence San-Pédro</span></div>
              <div class="axes" style="margin-top:14px">
                <div class="axe"><b>Axe 1 · Agences</b><div class="secs"><span>PLAT</span><span>YOP</span><span>SPD</span></div></div>
                <div class="axe"><b>Axe 2 · Chantiers</b><div class="secs"><span>CH-A Cocody</span><span>CH-B Bingerville</span></div></div>
              </div>
            </div>
            <div style="text-align:center">
              <div style="font-size:12px;color:var(--muted);margin-bottom:4px">Résultat analytique par section</div>
              <svg class="donut" width="170" height="170" viewBox="0 0 42 42" aria-hidden="true">
                <circle cx="21" cy="21" r="15.9" fill="none" stroke="#edf1f8" stroke-width="5"/>
                <circle cx="21" cy="21" r="15.9" fill="none" stroke="#1f5ae0" stroke-width="5" stroke-dasharray="0 100" stroke-dashoffset="25" data-d="46"/>
                <circle cx="21" cy="21" r="15.9" fill="none" stroke="#4c86ff" stroke-width="5" stroke-dasharray="0 100" stroke-dashoffset="-21" data-d="32"/>
                <circle cx="21" cy="21" r="15.9" fill="none" stroke="#0e7490" stroke-width="5" stroke-dasharray="0 100" stroke-dashoffset="-53" data-d="22"/>
                <text x="21" y="20" text-anchor="middle" font-size="4" font-weight="800" fill="#081a42" font-family="Manrope Variable,sans-serif">+18,6 M</text>
                <text x="21" y="25" text-anchor="middle" font-size="2.6" fill="#5a6a86">résultat</text>
              </svg>
              <table class="mini" style="margin-top:8px"><tbody>
                <tr><td>PLAT</td><td class="n">8 556 000</td></tr><tr><td>YOP</td><td class="n">5 952 000</td></tr><tr><td>SPD</td><td class="n">4 092 000</td></tr>
              </tbody></table>
            </div>
          </div>
        </div>
      </x-landing.ecran>
    </div>
  </div>
</section>

<!-- ============ MODULE 5 : ÉTATS FINANCIERS ============ -->
<section class="section" id="etats">
  <div class="wrap module">
    <div class="mod-text reveal">
      <span class="mod-num">ÉTATS FINANCIERS ET REPORTING</span>
      <h2>Bilan, résultat, TFT, balance, grand livre. En un clic, et à l'identique en PDF.</h2>
      <p>Chaque état est calculé sur l'exercice sélectionné et se télécharge en PDF, couleur ou noir et blanc, ou en Excel (.xlsx). Grands livres et balances partagent une même page : les critères à gauche, les documents générés à droite.</p>
      <ul class="ticks">
        <li><i class="fa-solid fa-check"></i><span><b>Compte de résultat</b> au format officiel SYSCOHADA révisé, lignes TA à XI, version mensuelle.</span></li>
        <li><i class="fa-solid fa-check"></i><span><b>Quatre TFT</b> : celui de la liasse (méthode indirecte), la matrice mensuelle, le TFT mensuel par la banque et la caisse, et le tableau des postes.</span></li>
        <li><i class="fa-solid fa-check"></i><span><b>Raccourcis T1 à T4</b>, plages de comptes, balance des tiers et grand livre des tiers.</span></li>
      </ul>
      <span class="path"><i class="fa-solid fa-location-dot"></i> Rapports › États financiers › Bilan Actif/Passif</span>
    </div>
    <div class="reveal d1">
      <x-landing.ecran class="tilt" actif="Pilotage" adresse="Pilotage › États financiers" titre="États <span>financiers</span>" :largeur="880"
        :menu="['Rapports' => [['Grand livre','fa-book'],['Balance','fa-scale-balanced']], 'Etats financiers' => [['Bilan Actif/Passif','fa-list-ol',true],['Compte de Résultat','fa-file-invoice-dollar'],['Compte d\'Exp. Mensuel','fa-calendar'],['Flux de Trésorerie (TFT)','fa-money-bill-transfer'],['TFT Mensuel','fa-table']]]">
        <div class="app-card states" id="states">
          <div class="tabs" role="tablist" aria-label="États financiers">
            <button role="tab" aria-selected="true" aria-controls="p-bilan" id="t-bilan">Bilan</button>
            <button role="tab" aria-selected="false" aria-controls="p-cr" id="t-cr">Compte de résultat</button>
            <button role="tab" aria-selected="false" aria-controls="p-tft" id="t-tft">TFT</button>
            <button role="tab" aria-selected="false" aria-controls="p-bal" id="t-bal">Balance</button>
            <button role="tab" aria-selected="false" aria-controls="p-gl" id="t-gl">Grand livre</button>
            <span class="bw-toggle"><span id="bwLabel">Couleur</span><button class="switch" role="switch" aria-checked="false" aria-labelledby="bwLabel" id="bwSwitch"></button></span>
          </div>
          <div class="state-panel on" role="tabpanel" id="p-bilan" aria-labelledby="t-bilan">
            <div class="st-title"><b>Bilan · Actif</b><small>en francs CFA</small></div>
            <table class="mini"><thead><tr><th>Réf.</th><th>Poste</th><th class="n">Net N</th><th class="n">Net N-1</th></tr></thead><tbody>
              <tr><td>AD</td><td>Immobilisations incorporelles</td><td class="n">4 200 000</td><td class="n">5 100 000</td></tr>
              <tr><td>AI</td><td>Immobilisations corporelles</td><td class="n">86 450 000</td><td class="n">79 300 000</td></tr>
              <tr class="sub"><td>AZ</td><td>Total actif immobilisé</td><td class="n">90 650 000</td><td class="n">84 400 000</td></tr>
              <tr><td>BI</td><td>Clients</td><td class="n">31 870 000</td><td class="n">27 640 000</td></tr>
              <tr><td>BS</td><td>Banques, chèques postaux, caisse</td><td class="n">18 920 000</td><td class="n">12 410 000</td></tr>
              <tr class="sub"><td>BZ</td><td>Total général</td><td class="n">158 340 000</td><td class="n">139 780 000</td></tr>
            </tbody></table>
          </div>
          <div class="state-panel" role="tabpanel" id="p-cr" aria-labelledby="t-cr">
            <div class="st-title"><b>Compte de résultat</b><small>SYSCOHADA révisé</small></div>
            <table class="mini"><thead><tr><th>Réf.</th><th>Libellé</th><th class="n">N</th></tr></thead><tbody>
              <tr><td>TA</td><td>Ventes de marchandises</td><td class="n">212 400 000</td></tr>
              <tr><td>RA</td><td>Achats de marchandises</td><td class="n">−138 900 000</td></tr>
              <tr class="sub"><td>XA</td><td>Marge commerciale</td><td class="n">73 500 000</td></tr>
              <tr class="sub"><td>XD</td><td>Excédent brut d'exploitation</td><td class="n">31 260 000</td></tr>
              <tr class="sub"><td>XI</td><td>Résultat net</td><td class="n">18 600 000</td></tr>
            </tbody></table>
          </div>
          <div class="state-panel" role="tabpanel" id="p-tft" aria-labelledby="t-tft">
            <div class="st-title"><b>Tableau des flux de trésorerie</b><small>méthode indirecte</small></div>
            <table class="mini"><tbody>
              <tr><td>ZA</td><td>Trésorerie nette au 1er janvier</td><td class="n">12 410 000</td></tr>
              <tr><td>ZB</td><td>Flux des activités opérationnelles</td><td class="n">14 980 000</td></tr>
              <tr><td>ZC</td><td>Flux des activités d'investissement</td><td class="n">−9 870 000</td></tr>
              <tr><td>ZF</td><td>Flux des activités de financement</td><td class="n">1 400 000</td></tr>
              <tr class="sub"><td>ZH</td><td>Trésorerie nette au 31 décembre</td><td class="n">18 920 000</td></tr>
            </tbody></table>
            <div class="bars" aria-hidden="true"><i style="height:40%"></i><i style="height:55%"></i><i style="height:48%"></i><i style="height:62%"></i><i style="height:58%"></i><i style="height:70%"></i><i style="height:66%"></i><i style="height:78%"></i><i style="height:74%"></i><i style="height:86%"></i><i style="height:80%"></i><i style="height:95%"></i></div>
          </div>
          <div class="state-panel" role="tabpanel" id="p-bal" aria-labelledby="t-bal">
            <div class="st-title"><b>Balance générale</b><small>01/01 → 31/12/2026</small></div>
            <table class="mini"><thead><tr><th>Compte</th><th>Intitulé</th><th class="n">Débit</th><th class="n">Crédit</th></tr></thead><tbody>
              <tr><td>401100</td><td>Fournisseurs</td><td class="n">96 420 000</td><td class="n">104 870 000</td></tr>
              <tr><td>411100</td><td>Clients</td><td class="n">248 300 000</td><td class="n">216 430 000</td></tr>
              <tr><td>521100</td><td>Banque SGCI</td><td class="n">201 640 000</td><td class="n">184 920 000</td></tr>
              <tr><td>601100</td><td>Achats de marchandises</td><td class="n">138 900 000</td><td class="n">0</td></tr>
              <tr class="sub"><td></td><td>Totaux</td><td class="n">1 284 610 000</td><td class="n">1 284 610 000</td></tr>
            </tbody></table>
          </div>
          <div class="state-panel" role="tabpanel" id="p-gl" aria-labelledby="t-gl">
            <div class="st-title"><b>Grand livre · 401100 SOCOBAT SARL</b><small>solde progressif</small></div>
            <table class="mini"><thead><tr><th>Date</th><th>Jnl</th><th>Libellé</th><th class="n">Solde</th></tr></thead><tbody>
              <tr><td>18/11</td><td>ACH</td><td>FA-2026-1187</td><td class="n">−1 003 000</td></tr>
              <tr><td>25/11</td><td>BQ1</td><td>CHQ 4512</td><td class="n">−583 000</td></tr>
              <tr><td>02/12</td><td>BQ1</td><td>VIR solde FA-1187</td><td class="n">0</td></tr>
            </tbody></table>
          </div>
        </div>
      </x-landing.ecran>
    </div>
  </div>
</section>

<!-- ============ TABLEAU DE BORD ============ -->
<section class="section soft" id="demo">
  <div class="wrap">
    <div class="sec-head reveal">
      <span class="kicker">Pilotage</span>
      <h2>Le tableau de bord, dès la connexion</h2>
      <p>Chiffre d'affaires, charges, excédent brut d'exploitation et trésorerie de l'exercice ouvert, mois par mois, avec la répartition des charges par nature.</p>
    </div>
    <div class="reveal" id="dashDemo">
      <x-landing.ecran actif="Pilotage" adresse="Pilotage › Tableau de bord" titre="Pilotage <span>Performance</span>" sous-titre="KADJO DISTRIBUTION · vue globale" :largeur="1180"
        :menu="['Pilotage' => [['Tableau de bord Admin','fa-rocket',true],['Tableau de bord personnel','fa-chart-pie'],['Notifications','fa-bell']], 'Rapports' => [['Grand livre','fa-book'],['Grand livre des tiers','fa-address-book'],['Balance','fa-scale-balanced'],['Balance des tiers','fa-scale-balanced']], 'Etats financiers' => [['Bilan Actif/Passif','fa-list-ol'],['Compte de Résultat','fa-file-invoice-dollar'],['Compte d\'Exp. Mensuel','fa-calendar'],['Flux de Trésorerie (TFT)','fa-money-bill-transfer']]]">
        <div class="dash-hero">
          <div><small>PILOTAGE DE L'ENTREPRISE</small><b>EXERCICE 2026</b><span>Du 01/01/2026 au 31/12/2026 · situation au 30/11/2026</span></div>
          <div class="dash-res"><small>RÉSULTAT DE L'EXERCICE</small><strong>18 600 000</strong><em>Bénéfice · marge nette 8,8 %</em></div>
        </div>
        <div class="kpis">
          <div class="kpi" style="--c:#3b4fc4"><div class="h"><i class="fa-solid fa-chart-line"></i>Chiffre d'affaires</div><strong>212 400 000</strong><span class="v">▲ 12,4 % vs N-1</span><svg viewBox="0 0 200 38" preserveAspectRatio="none" aria-hidden="true"><path d="M0 30 C20 26 30 12 50 18 S80 30 100 20 S140 8 160 14 S190 6 200 8" fill="none" stroke="#3b4fc4" stroke-width="2"/></svg></div>
          <div class="kpi" style="--c:#f59e0b"><div class="h"><i class="fa-solid fa-receipt"></i>Charges</div><strong>193 800 000</strong><span class="v r">▲ 9,1 % vs N-1</span><svg viewBox="0 0 200 38" preserveAspectRatio="none" aria-hidden="true"><path d="M0 26 C20 28 30 18 50 22 S80 14 100 24 S140 10 160 18 S190 16 200 12" fill="none" stroke="#f59e0b" stroke-width="2"/></svg></div>
          <div class="kpi" style="--c:#7c3aed"><div class="h"><i class="fa-solid fa-gauge-high"></i>Excédent brut d'exploitation</div><strong>31 260 000</strong><span class="v">▲ 18,2 % vs N-1</span><svg viewBox="0 0 200 38" preserveAspectRatio="none" aria-hidden="true"><path d="M0 32 C20 22 30 28 50 16 S80 26 100 14 S140 22 160 10 S190 14 200 6" fill="none" stroke="#7c3aed" stroke-width="2"/></svg></div>
          <div class="kpi" style="--c:#16a34a"><div class="h"><i class="fa-solid fa-building-columns"></i>Trésorerie nette</div><strong>18 920 000</strong><span class="v">▲ 52,5 % vs N-1</span><svg viewBox="0 0 200 38" preserveAspectRatio="none" aria-hidden="true"><path d="M0 30 C20 30 30 24 50 26 S80 20 100 22 S140 14 160 16 S190 10 200 8" fill="none" stroke="#16a34a" stroke-width="2"/></svg></div>
        </div>
        <div class="dash-row">
          <div class="app-card">
            <h5>Activité mois par mois</h5><span class="sub">Chiffre d'affaires, charges et résultat de chaque mois de l'exercice.</span>
            <div class="legend2"><span><i style="background:#3b4fc4"></i>Chiffre d'affaires</span><span><i style="background:#f5a524"></i>Charges</span><span><i style="background:#16a34a"></i>Résultat</span></div>
            <div class="mchart"><div class="m"><i style="height:44%"></i><i style="height:28%"></i></div><div class="m"><i style="height:60%"></i><i style="height:36%"></i></div><div class="m"><i style="height:52%"></i><i style="height:40%"></i></div><div class="m"><i style="height:48%"></i><i style="height:32%"></i></div><div class="m"><i style="height:76%"></i><i style="height:44%"></i></div><div class="m"><i style="height:56%"></i><i style="height:48%"></i></div><div class="m"><i style="height:62%"></i><i style="height:38%"></i></div><div class="m"><i style="height:54%"></i><i style="height:52%"></i></div><div class="m"><i style="height:66%"></i><i style="height:42%"></i></div><div class="m"><i style="height:70%"></i><i style="height:46%"></i></div><div class="m"><i style="height:80%"></i><i style="height:50%"></i></div><div class="m"><i style="height:88%"></i><i style="height:54%"></i></div><svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path d="M4.2 44.4 L12.5 31.6 L20.8 50.8 L29.2 44.4 L37.5 18.8 L45.8 57.2 L54.2 31.6 L62.5 66.8 L70.8 31.6 L79.2 31.6 L87.5 22.0 L95.8 15.6" fill="none" stroke="#16a34a" stroke-width="1.4" vector-effect="non-scaling-stroke"/></svg></div>
            <div class="months"><span>Janv.</span><span>Févr.</span><span>Mars</span><span>Avr.</span><span>Mai</span><span>Juin</span><span>Juil.</span><span>Août</span><span>Sept.</span><span>Oct.</span><span>Nov.</span><span>Déc.</span></div>
          </div>
          <div class="app-card">
            <h5>Où part l'argent</h5><span class="sub">Répartition des charges par nature.</span>
            <div class="spend">
              <div>Achats et variations de stocks<b>138,9 M</b><i style="--w:72%"></i></div>
              <div>Charges de personnel<b>21,6 M</b><i style="--w:11%"></i></div>
              <div>Services extérieurs<b>11,4 M</b><i style="--w:6%"></i></div>
              <div>Impôts et taxes<b>4,8 M</b><i style="--w:2.5%"></i></div>
              <div>Dotations aux amortissements<b>4,4 M</b><i style="--w:2.3%"></i></div>
            </div>
          </div>
        </div>
      </x-landing.ecran>
      <div class="chapters">
        <a href="#modules"><b><i class="fa-solid fa-camera"></i>Saisie et scan</b><small>Nouvelle saisie, bouton Scanner facture</small></a>
        <a href="#banque"><b><i class="fa-solid fa-building-columns"></i>Rapprochement</b><small>Relevé Excel de la banque</small></a>
        <a href="#etats"><b><i class="fa-solid fa-scale-balanced"></i>États financiers</b><small>Bilan, résultat, TFT</small></a>
        <a href="#liasse"><b><i class="fa-solid fa-file-lines" style="color:var(--liasse)"></i>Liasse et XML</b><small>Contrôles et dépôt e-impots</small></a>
      </div>
    </div>
  </div>
</section>

<!-- ============ MODULE 6 : IA ============ -->
<section class="section" id="ia">
  <div class="wrap module rev">
    <div class="mod-text reveal">
      <span class="mod-num">INTELLIGENCE ARTIFICIELLE</span>
      <h2>Une IA qui connaît vos comptes, et qui vous laisse valider.</h2>
      <p>L'assistant interroge directement la balance, le grand livre, le bilan, le résultat et le TFT de l'entreprise ouverte. Il peut proposer une écriture à créer, modifier ou supprimer : vous l'ajustez, puis vous cliquez sur « Valider ». Rien n'est enregistré avant.</p>
      <ul class="ticks">
        <li><i class="fa-solid fa-check"></i><span>Analyse Comptable IA en pleine page, envoi avec Entrée et dictée vocale.</span></li>
        <li><i class="fa-solid fa-check"></i><span>Assistant IA Premium : une conversation conservée par expert.</span></li>
        <li><i class="fa-solid fa-check"></i><span>Chaque appel est consigné (durée, coût, lignes proposées et corrigées) et soumis à un quota mensuel.</span></li>
      </ul>
      <span class="path"><i class="fa-solid fa-location-dot"></i> Traitement › Saisie › Analyse Comptable IA · Assistant IA Premium</span>
    </div>
    <div class="reveal d1">
      <x-landing.ecran class="tilt" actif="Traitement" adresse="Traitement › Saisie › Analyse Comptable IA" titre="Analyse <span>Comptable IA</span>" :largeur="860"
        :menu="['Traitement' => [], 'Saisie' => [['Nouvelle saisie','fa-circle-plus'],['Imputation par lot','fa-layer-group'],['Analyse Comptable IA','fa-robot',true],['Assistant IA Premium','fa-user-tie']], 'Consultation' => [['Liste des écritures','fa-list-check'],['Hub des Journaux','fa-layer-group']]]">
        <div class="app-card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;font-size:10.5px;color:#64748b"><span><i class="fa-solid fa-circle" style="color:#16a34a;font-size:7px"></i> Entreprise ouverte : KADJO DISTRIBUTION</span><span class="ai-badge">Quota : 312 / 500</span></div>
          <div class="chat" id="chat" aria-live="polite">
            <div class="msg u">Quel est le solde de la banque SGCI au 30 novembre, et reste-t-il des frais non comptabilisés ?</div>
            <div class="msg a"><span class="tool"><i class="fa-solid fa-gear"></i> outil : balance(521100, 30/11/2026)</span><br>Le compte 521100 présente un solde débiteur de <b>16 720 000 F</b>. Le dernier rapprochement laisse une ligne banque seule : <b>frais de tenue de compte, 12 500 F</b>.</div>
            <div class="msg u">Passe l'écriture des frais.</div>
            <div class="msg a">Voici ma proposition, à vérifier :
              <div class="proposal"><table class="mini"><tbody>
                <tr><td>631800</td><td>Frais bancaires</td><td class="n">12 500</td><td class="n"></td></tr>
                <tr><td>521100</td><td>Banque SGCI</td><td class="n"></td><td class="n">12 500</td></tr>
              </tbody></table><div class="act"><span>Modifier</span><span class="v"><i class="fa-solid fa-check"></i> Valider</span></div></div>
            </div>
          </div>
        </div>
      </x-landing.ecran>
    </div>
  </div>
  <div class="wrap ia-cards">
    <article class="ia-card reveal"><i class="fa-solid fa-camera"></i><h3>Scan des pièces</h3><p>Facture ou reçu en photo ou PDF : journal, comptes, TVA et analytique proposés. La ventilation est conservée à l'enregistrement.</p></article>
    <article class="ia-card reveal d1"><i class="fa-solid fa-layer-group"></i><h3>Imputation par lot</h3><p>Plusieurs factures déposées d'un coup, une carte par facture, contrôle avant validation de l'ensemble.</p></article>
    <article class="ia-card reveal d2"><i class="fa-solid fa-sliders"></i><h3>Pilotée par l'administrateur</h3><p>Modèle, quota mensuel et consignes propres à chaque entreprise. Fournisseurs : OpenAI ou OpenRouter, Anthropic, Gemini.</p></article>
  </div>
</section>

<!-- ============ MODULE 7 : LIAISONS / FLUX ============ -->
<section class="section flow-sec" id="liaisons">
  <div class="wrap">
    <div class="sec-head reveal">
      <span class="kicker">Liaisons et intégrations</span>
      <h2>Vos autres applications écrivent dans ComptaFlow.</h2>
      <p>SELFLOW, les applications maison de la suite et vos logiciels externes envoient leur référentiel, leurs écritures et leurs pièces justificatives. ComptaFlow résout seul le dossier destinataire à partir de la liaison authentifiée : aucune application ne choisit l'entreprise.</p>
    </div>
    <div class="flow-box reveal">
      <svg id="flowSvg" viewBox="0 0 1000 420" role="img" aria-labelledby="flowTitle">
        <title id="flowTitle">Flux de données : SELFLOW, RH-FLOW et une application externe envoient des payloads à ComptaFlow, qui les range dans les journaux, les tiers et les pièces du bon dossier.</title>
        <defs>
          <linearGradient id="hubG" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#3d7bff"/><stop offset="1" stop-color="#1747c2"/></linearGradient>
          <filter id="glow"><feGaussianBlur stdDeviation="6"/></filter>
        </defs>
        <g fill="none" stroke="#cfdbee" stroke-width="2" id="flowPaths">
          <path id="fp0" d="M190 90 C 320 90, 340 210, 430 210"/>
          <path id="fp1" d="M190 210 C 300 210, 340 210, 430 210"/>
          <path id="fp2" d="M190 330 C 320 330, 340 210, 430 210"/>
          <path id="fp3" d="M570 210 C 660 210, 690 90, 800 90"/>
          <path id="fp4" d="M570 210 C 680 210, 700 210, 800 210"/>
          <path id="fp5" d="M570 210 C 660 210, 690 330, 800 330"/>
        </g>
        <g font-family="Inter Variable,Inter,sans-serif">
          <g transform="translate(30 60)"><rect width="160" height="60" rx="14" fill="#fff" stroke="#b9cdf3" stroke-width="1.5"/><text x="16" y="27" fill="#0f1e3d" font-size="15" font-weight="700">SELFLOW</text><text x="16" y="45" fill="#5a6a86" font-size="11">Ventes, caisse, stocks</text></g>
          <g transform="translate(30 180)"><rect width="160" height="60" rx="14" fill="#fff" stroke="#b9cdf3" stroke-width="1.5"/><text x="16" y="27" fill="#0f1e3d" font-size="15" font-weight="700">RH-FLOW</text><text x="16" y="45" fill="#5a6a86" font-size="11">Paie, charges sociales</text></g>
          <g transform="translate(30 300)"><rect width="160" height="60" rx="14" fill="#fff" stroke="#b9cdf3" stroke-width="1.5" stroke-dasharray="5 4"/><text x="16" y="27" fill="#0f1e3d" font-size="15" font-weight="700">App externe</text><text x="16" y="45" fill="#5a6a86" font-size="11">client_id + secret</text></g>
          <circle cx="500" cy="210" r="96" fill="#4c86ff" opacity=".18" filter="url(#glow)"/>
          <g transform="translate(430 140)"><rect width="140" height="140" rx="34" fill="url(#hubG)" stroke="#8fb4ff" stroke-opacity=".7"/>
            <g transform="translate(22 30) scale(.22)" fill="none" stroke="#fff" stroke-linecap="round"><path d="M182 23a119 119 0 1 0 0 210" stroke-width="31"/><path d="M126 82v103m52-103v103" stroke-width="29"/><path d="M235 81q35 44 0 88M259 57q55 67 0 136" stroke-width="16"/></g>
            <text x="70" y="122" text-anchor="middle" fill="#fff" font-size="13" font-weight="800">ComptaFlow</text></g>
          <g transform="translate(800 60)"><rect width="170" height="60" rx="14" fill="#f1f9f4" stroke="#9fd2b4" stroke-width="1.5"/><text x="16" y="27" fill="#0f1e3d" font-size="15" font-weight="700">Journaux</text><text x="16" y="45" fill="#2f6b47" font-size="11">VTE, ACH, PAIE, BQ…</text></g>
          <g transform="translate(800 180)"><rect width="170" height="60" rx="14" fill="#f1f9f4" stroke="#9fd2b4" stroke-width="1.5"/><text x="16" y="27" fill="#0f1e3d" font-size="15" font-weight="700">Tiers et comptes</text><text x="16" y="45" fill="#2f6b47" font-size="11">Référentiel synchronisé</text></g>
          <g transform="translate(800 300)"><rect width="170" height="60" rx="14" fill="#f1f9f4" stroke="#9fd2b4" stroke-width="1.5"/><text x="16" y="27" fill="#0f1e3d" font-size="15" font-weight="700">Pièces jointes</text><text x="16" y="45" fill="#2f6b47" font-size="11">PDF rattachés à la saisie</text></g>
        </g>
        <g id="packets"></g>
      </svg>
      <div class="flow-legend"><span><i style="background:#f59e0b"></i>écritures</span><span><i style="background:#1f5ae0"></i>référentiel</span><span><i style="background:#11875a"></i>pièces justificatives</span></div>
    </div>
    <div class="flow-cols">
      <ol class="steps-dark reveal">
        <li><span><b>Code de liaison.</b> Le super admin déclare l'application dans Applications &amp; liaisons : ComptaFlow affiche un code <code>NOMAPP:cf_link_…</code>, valable 365 jours, dont seule l'empreinte est conservée.</span></li>
        <li><span><b>Échange du code.</b> L'application colle le code et reçoit ses identifiants API. Le secret n'est transmis qu'une fois.</span></li>
        <li><span><b>Liaison des dossiers un à un.</b> Chaque dossier ComptaFlow est associé à un dossier de l'application, avec ses permissions : référentiel, écritures, pièces justificatives.</span></li>
        <li><span><b>Envoi des payloads.</b> Une opération équilibrée par appel, en mode atomique : si une ligne est refusée, rien n'est enregistré. Une ligne déjà reçue (<code>cle_source</code>) n'est jamais dupliquée.</span></li>
      </ol>
      <div class="code-card reveal d1">
        <div class="hd"><b>POST</b> /api/external/ecritures/deverser</div>
<pre><span class="cm">// Facture de vente FA-2026-0042 envoyée par SELFLOW</span>
{
  <span class="k">"atomique"</span>: <span class="n">true</span>,
  <span class="k">"ecritures"</span>: [
    { <span class="k">"date_ecriture"</span>: <span class="s">"2026-11-18"</span>, <span class="k">"code_journal"</span>: <span class="s">"VTE"</span>,
      <span class="k">"compte_debit"</span>: <span class="s">"411100"</span>, <span class="k">"debit"</span>: <span class="n">59000</span>,
      <span class="k">"compte_tiers"</span>: <span class="s">"CLI001"</span>, <span class="k">"cle_source"</span>: <span class="s">"FA42-L1"</span>,
      <span class="k">"operation_source"</span>: <span class="s">"FA42"</span> },
    { <span class="k">"compte_credit"</span>: <span class="s">"701100"</span>, <span class="k">"credit"</span>: <span class="n">50000</span>, <span class="cm">…</span> },
    { <span class="k">"compte_credit"</span>: <span class="s">"443100"</span>, <span class="k">"credit"</span>: <span class="n">9000</span>, <span class="cm">…</span> }
  ]
}
<span class="cm">// Pas de company_id : le dossier vient du jeton.</span></pre>
      </div>
    </div>
  </div>
</section>

<!-- ============ MODULE 8 : CABINETS ============ -->
<section class="section" id="cabinets">
  <div class="wrap module">
    <div class="mod-text reveal">
      <span class="mod-num">CABINETS ET MULTI-ENTREPRISES</span>
      <h2>Tous vos dossiers clients, un seul espace.</h2>
      <p>Le Pack Cabinet regroupe autant de comptabilités que nécessaire. Depuis Mon Espace, vous ouvrez une entreprise, vous affectez vos collaborateurs et vous suivez l'avancement de chaque dossier. Le menu n'affiche jamais que l'entreprise ouverte.</p>
      <ul class="ticks">
        <li><i class="fa-solid fa-check"></i><span>Création de société en quelques secondes, ajout illimité d'entreprises.</span></li>
        <li><i class="fa-solid fa-check"></i><span>Collaborateurs du cabinet affectés dossier par dossier, avec leurs habilitations.</span></li>
        <li><i class="fa-solid fa-check"></i><span>Fusion et déversement de données entre sociétés, corbeille de 30 jours.</span></li>
        <li><i class="fa-solid fa-check"></i><span>Messagerie interne instantanée et tâches de validation partagées.</span></li>
      </ul>
      <span class="path"><i class="fa-solid fa-location-dot"></i> Mon Espace › Mes Sociétés · Collaborateurs</span>
    </div>
    <div class="reveal d1">
      <div class="deck" id="deck" aria-label="Dossiers clients d'un cabinet présentés en éventail" role="img">
        <div class="dossier" style="left:4%;top:40px"><div class="top"><span class="av" style="background:#1f5ae0">KD</span><div><b>KADJO DISTRIBUTION</b><small>SARL · Réel normal · SN</small></div></div><div class="kv"><span>Exercice</span><strong>2026</strong></div><div class="kv"><span>Écritures</span><strong>12 480</strong></div><div class="kv"><span>Liasse</span><span class="tag g">Prête</span></div></div>
        <div class="dossier" style="left:30%;top:10px"><div class="top"><span class="av" style="background:#0e7490">AB</span><div><b>ATELIER BÉDIÉ</b><small>EI · Réel simplifié · SN</small></div></div><div class="kv"><span>Exercice</span><strong>2026</strong></div><div class="kv"><span>Écritures</span><strong>3 214</strong></div><div class="kv"><span>Liasse</span><span class="tag o">2 contrôles</span></div></div>
        <div class="dossier" style="left:54%;top:70px"><div class="top"><span class="av" style="background:#5b3fd6">LS</span><div><b>LAGUNE SERVICES</b><small>SAS · SMT</small></div></div><div class="kv"><span>Exercice</span><strong>2026</strong></div><div class="kv"><span>Écritures</span><strong>842</strong></div><div class="kv"><span>Liasse</span><span class="tag b">En cours</span></div></div>
        <div class="dossier" style="left:18%;top:200px"><div class="top"><span class="av" style="background:#00602b">CT</span><div><b>COOP TIASSALÉ</b><small>SCOOPS · Réel normal</small></div></div><div class="kv"><span>Exercice</span><strong>2026</strong></div><div class="kv"><span>Écritures</span><strong>6 905</strong></div><div class="kv"><span>Rapprochement</span><span class="tag g">À jour</span></div></div>
        <div class="dossier" style="left:46%;top:230px"><div class="top"><span class="av" style="background:#c27c00">GM</span><div><b>GROUPE MÉRIDIEN</b><small>SA · Réel normal · SN</small></div></div><div class="kv"><span>Exercice</span><strong>2026</strong></div><div class="kv"><span>Écritures</span><strong>28 117</strong></div><div class="kv"><span>Validation</span><span class="tag o">14 en attente</span></div></div>
      </div>
    </div>
  </div>
</section>

<!-- ============ MODULE 9 : SÉCURITÉ ============ -->
<section class="section soft" id="securite">
  <div class="wrap module rev">
    <div class="mod-text reveal">
      <span class="mod-num">SÉCURITÉ ET CLOISONNEMENT</span>
      <h2>Chaque entreprise dans son propre compartiment.</h2>
      <p>Chaque page, chaque export et chaque appel d'API ne lit et ne modifie que les données de l'entreprise ouverte. Un identifiant appartenant à une autre entreprise est refusé, même s'il est tapé à la main dans l'adresse.</p>
      <span class="path"><i class="fa-solid fa-location-dot"></i> Gouvernance › Équipe &amp; accès · Contrôle &amp; audit</span>
    </div>
    <div class="reveal d1">
      <div class="vault-panel">
      <div class="vh"><span>session : Entreprise A</span><span>exercice 2026</span></div>
      <div class="vault" id="vault" aria-label="Trois compartiments d'entreprise étanches ; une requête vers l'entreprise B depuis l'entreprise A est refusée" role="img">
        <span class="req" aria-hidden="true"></span>
        <div class="cell me"><i class="fa-solid fa-lock lock"></i><b>Entreprise A</b><small>Session ouverte</small><div class="rows"><i style="width:90%"></i><i style="width:70%"></i><i style="width:80%"></i></div></div>
        <div class="cell reject"><i class="fa-solid fa-lock lock"></i><b>Entreprise B</b><small>Autre dossier</small><div class="rows"><i style="width:80%"></i><i style="width:60%"></i><i style="width:75%"></i></div></div>
        <div class="cell"><i class="fa-solid fa-lock lock"></i><b>Entreprise C</b><small>Autre dossier</small><div class="rows"><i style="width:70%"></i><i style="width:90%"></i><i style="width:55%"></i></div></div>
      </div>
      <div style="margin-top:14px;display:flex;justify-content:center"><span class="probe" style="position:static;max-width:100%;white-space:normal">GET /ecritures/48211 → 404 · hors de l'entreprise ouverte</span></div>
      </div>
      <div class="sec-grid">
        <div class="sec-item"><i class="fa-solid fa-user-shield"></i><span><b>Habilitations fines</b>Page par page, depuis Équipe &amp; accès.</span></div>
        <div class="sec-item"><i class="fa-solid fa-user-lock"></i><span><b>Contrôle d'accès</b>Activer, suspendre avec motif, révoquer.</span></div>
        <div class="sec-item"><i class="fa-solid fa-clock-rotate-left"></i><span><b>Journal d'audit</b>Qui, quoi, quand, lisible sans être développeur.</span></div>
        <div class="sec-item"><i class="fa-solid fa-key"></i><span><b>Secrets protégés</b>Codes de liaison stockés en empreinte SHA-256.</span></div>
        <div class="sec-item"><i class="fa-solid fa-signature"></i><span><b>API signée</b>Jeton, horodatage et nonce sur chaque appel.</span></div>
        <div class="sec-item"><i class="fa-solid fa-trash-arrow-up"></i><span><b>Corbeille 30 jours</b>Sociétés et éléments supprimés restaurables.</span></div>
      </div>
    </div>
  </div>
</section>

<!-- ============ OFFRES ============ -->
{{-- Prix lus dans le catalogue du super admin (table offres_abonnement) : seules les offres actives s'affichent. --}}
@php
    $offres = $offres ?? collect();
    $offresEntreprise = $offres->get('entreprise', collect());
    $offresCabinet = $offres->get('cabinet', collect());
@endphp
<section class="section" id="offres">
  <div class="wrap" style="text-align:center">
    <div class="sec-head reveal">
      <span class="kicker">Offres</span>
      <h2>Une solution, deux façons de travailler</h2>
      <p>Commencez par 7 jours d'essai gratuit, sans engagement. Le prix annuel vaut douze fois le prix mensuel.</p>
    </div>
    @if($offresEntreprise->isNotEmpty() || $offresCabinet->isNotEmpty())
    <div class="offers">
      @if($offresEntreprise->isNotEmpty())
      <article class="offer reveal">
        <span class="ic"><i class="fa-solid fa-building"></i></span>
        <h3>Pack Entreprise</h3>
        <p class="for">Pour une entreprise qui tient sa propre comptabilité : un dossier unique, tous les outils.</p>
        @include('landing.partials.offres', ['liste' => $offresEntreprise])
        <ul><li><i class="fa-solid fa-check"></i>Saisie, lettrage, rapprochement, états financiers</li><li><i class="fa-solid fa-check"></i>Liasse SN / SMT et fichier XML DGI</li><li><i class="fa-solid fa-check"></i>Collaborateurs de l'entreprise et habilitations</li></ul>
        <a class="btn btn-primary" href="{{ route('landing.register_form', 'entreprise') }}">Essayer 7 jours <i class="fa-solid fa-arrow-right"></i></a>
      </article>
      @endif
      @if($offresCabinet->isNotEmpty())
      <article class="offer feat reveal d1">
        <span class="ribbon">Cabinets comptables</span>
        <span class="ic"><i class="fa-solid fa-briefcase"></i></span>
        <h3>Pack Cabinet</h3>
        <p class="for">Pour un cabinet ou un comptable indépendant : autant de comptabilités que nécessaire.</p>
        @include('landing.partials.offres', ['liste' => $offresCabinet])
        <ul><li><i class="fa-solid fa-check"></i>Ajout d'entreprises et gestion centralisée depuis Mon Espace</li><li><i class="fa-solid fa-check"></i>Collaborateurs affectés par dossier</li><li><i class="fa-solid fa-check"></i>Messagerie interne et validations</li></ul>
        <a class="btn btn-primary" href="{{ route('landing.register_form', 'cabinet') }}">Créer mon espace cabinet <i class="fa-solid fa-arrow-right"></i></a>
      </article>
      @endif
    </div>
    @else
    <p class="offers-empty">Les offres sont présentées sur la page d'inscription. <a href="{{ route('landing.pricing') }}" style="color:var(--blue);font-weight:700">Voir les offres et créer un compte</a></p>
    @endif
  </div>
</section>

<!-- ============ TÉMOIGNAGES ============ -->
@php
    $temoignages = [
        ['nom' => 'YOLAKO CALISS', 'role' => 'Assistant comptable', 'texte' => "Je passe l'essentiel de mes journées sur la Nouvelle saisie. Le contrôle d'équilibre en direct m'évite de revenir sur une pièce, et le scan des factures fournisseurs me fait gagner du temps sur les achats."],
        ['nom' => 'VANIE ANGELICA', 'role' => 'Assistante comptable', 'texte' => "Le rapprochement bancaire était la tâche que je repoussais. Aujourd'hui je dépose le relevé Excel, je vérifie les lignes restées seules et je passe les frais manquants."],
        ['nom' => 'YOHOU FULGENCE', 'role' => 'Comptable', 'texte' => "À la clôture, je m'appuie sur les contrôles de la liasse : tant qu'un écart reste ouvert, je sais où chercher. Le PDF et le fichier XML sortent ensuite sans retraitement."],
        ['nom' => 'KOUAME DJISSA', 'role' => 'Comptable', 'texte' => "Je suis plusieurs dossiers depuis Mon Espace. Je passe d'une entreprise à l'autre en un clic, et chacune garde ses journaux, son exercice et ses accès."],
    ];
@endphp
<section class="section soft" id="temoignages">
  <div class="wrap">
    <div class="sec-head reveal"><span class="kicker">Ils utilisent ComptaFlow</span><h2>Témoignages</h2><p>Les membres du cabinet DC-KNOWING tiennent leurs dossiers dans ComptaFlow au quotidien.</p></div>
    <div class="quotes">
      @foreach($temoignages as $i => $t)
      @php $initiales = collect(explode(' ', $t['nom']))->map(fn ($m) => mb_substr($m, 0, 1))->take(2)->implode(''); @endphp
      <figure class="quote reveal {{ $i ? 'd'.min($i, 3) : '' }}">
        <i class="fa-solid fa-quote-left" aria-hidden="true"></i>
        <blockquote style="margin:0"><p>« {{ $t['texte'] }} »</p></blockquote>
        <figcaption class="who"><span class="ini" aria-hidden="true">{{ $initiales }}</span><span><b>{{ $t['nom'] }}</b><small>{{ $t['role'] }}</small></span></figcaption>
      </figure>
      @endforeach
    </div>
  </div>
</section>

<!-- ============ FAQ ============ -->
<section class="section" id="faq">
  <div class="wrap">
    <div class="sec-head reveal"><span class="kicker">Questions fréquentes</span><h2>Tout ce qu'on nous demande</h2></div>
    <div class="faq">
      <details><summary>Comment fonctionne l'essai gratuit de 7 jours ?</summary><div class="ans">Vous créez un compte Entreprise ou Cabinet depuis la page d'inscription. L'essai démarre le jour même, avec toutes les fonctions de l'offre. À l'échéance, l'accès est suspendu tant que l'abonnement n'est pas activé ; vos données restent conservées.</div></details>
      <details><summary>ComptaFlow est-il conforme au SYSCOHADA révisé ?</summary><div class="ans">Oui. Le plan comptable SYSCOHADA est livré par défaut, le compte de résultat suit le format officiel (lignes TA à XI) et la liasse reproduit les modèles DGI du système normal et du système minimal de trésorerie.</div></details>
      <details><summary>Le fichier XML est-il accepté par e-impots ?</summary><div class="ans">Le fichier reprend la carte EDI du classeur DGI (4 289 champs fixes, ordre et codes vérifiés par un test automatique). La génération est refusée tant qu'un contrôle de cohérence est en écart. Nous recommandons de valider un premier dépôt réel avec votre centre des impôts ; le format SMT reste à confirmer auprès de la DGI.</div></details>
      <details><summary>Puis-je reprendre les données de mon ancien logiciel ?</summary><div class="ans">Oui. Plan comptable, tiers, journaux et écritures s'importent en Texte, Excel/CSV, XML ou HTML, y compris les exports de votre ancien logiciel avec analytique. Sans exercice précédent, la liasse reconstruit la colonne N-1 à partir des à-nouveaux.</div></details>
      <details><summary>Que fait l'IA de mes données ?</summary><div class="ans">Elle ne lit que l'entreprise ouverte et n'enregistre rien sans votre validation. Les appels passent par le fournisseur choisi par l'administrateur (OpenAI ou OpenRouter, Anthropic, Gemini) ; chaque appel est consigné pour l'audit et le quota. Le détail figure dans la <a href="{{ route('landing.confidentialite') }}" style="color:var(--blue);font-weight:600">politique de confidentialité</a>.</div></details>
      <details><summary>Mes données sont-elles séparées de celles des autres clients ?</summary><div class="ans">Oui : cloisonnement total par entreprise. Une adresse ou un identifiant appartenant à une autre entreprise renvoie une erreur 404 ou 422, à l'écran comme dans l'API.</div></details>
      <details><summary>Un cabinet peut-il gérer des entreprises qui ont déjà un compte ?</summary><div class="ans">Oui, par affectation. Attention : si l'abonnement du cabinet arrive à échéance, toutes ses entreprises affichent « Abonnement échu · contactez votre cabinet ».</div></details>
    </div>
  </div>
</section>

<!-- ============ CTA ============ -->
<section class="wrap" id="essai">
  <div class="cta reveal">
    <span class="kicker">Sans engagement</span>
    <h2 style="margin-top:10px">Essai gratuit 7 jours</h2>
    <p>Créez votre espace, importez votre balance d'ouverture et passez votre première écriture dès aujourd'hui.</p>
    <div class="actions">
      <a class="btn btn-primary" href="{{ route('landing.register_form', 'entreprise') }}">Créer un compte Entreprise <i class="fa-solid fa-arrow-right"></i></a>
      <a class="btn btn-ghost" href="{{ route('landing.register_form', 'cabinet') }}">Créer un espace Cabinet</a>
    </div>
    <small>Déjà inscrit ? <a href="{{ route('login') }}" style="color:var(--blue);font-weight:700">Se connecter</a> · Assistance DC-KNOWING : 07 67 13 19 93</small>
  </div>
</section>
</main>

<footer>
  <div class="wrap">
    <div class="foot-grid">
      <div><a class="brand" href="{{ route('landing.index') }}"><svg aria-hidden="true"><use href="#logo"/></svg>ComptaFlow</a><p style="margin-top:14px;font-size:14px;max-width:320px">Application de comptabilité SYSCOHADA éditée par DC-KNOWING, Abidjan, Côte d'Ivoire.</p></div>
      <div><h4>Produit</h4><ul><li><a href="#modules">Saisie et scan IA</a></li><li><a href="#liasse">Liasse fiscale</a></li><li><a href="#banque">Rapprochement</a></li><li><a href="#liaisons">Liaisons</a></li></ul></div>
      <div><h4>Compte</h4><ul><li><a href="{{ route('login') }}">Connexion</a></li><li><a href="{{ route('landing.pricing') }}">Inscription et essai 7 jours</a></li><li><a href="#offres">Offres</a></li><li><a href="#faq">FAQ</a></li><li><a href="{{ route('guide.index') }}">Guide d'utilisation</a></li></ul></div>
      <div><h4>Contact</h4><ul><li><i class="fa-solid fa-phone"></i> 07 67 13 19 93</li><li><i class="fa-solid fa-envelope"></i> it.dcknowing@gmail.com</li><li><a href="{{ route('landing.confidentialite') }}">Politique de confidentialité</a></li><li><a href="{{ route('landing.conditions') }}">Conditions d'utilisation</a></li></ul></div>
    </div>
    <div class="foot-bottom"><span>© {{ date('Y') }} ComptaFlow · DC-KNOWING. Tous droits réservés.</span><span><a href="{{ route('landing.confidentialite') }}">Politique de confidentialité</a> · <a href="{{ route('landing.conditions') }}">Conditions d'utilisation</a></span></div>
  </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script>
(function(){
'use strict';
var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
var fmt = function(n){return Math.round(n).toLocaleString('fr-FR').replace(/ | /g,' ');};

/* En-tête et menu mobile */
var topbar=document.getElementById('topbar');
var burger=document.getElementById('burger'), mmenu=document.getElementById('mmenu');
burger.addEventListener('click',function(){var o=mmenu.classList.toggle('open');burger.setAttribute('aria-expanded',o);burger.setAttribute('aria-label',o?'Fermer le menu':'Ouvrir le menu');});
mmenu.addEventListener('click',function(e){if(e.target.tagName==='A'){mmenu.classList.remove('open');burger.setAttribute('aria-expanded','false');}});

/* Apparition au scroll + déclencheurs de démos */
var onceMap = new Map();
function whenVisible(el, fn, th){ if(!el) return; var io=new IntersectionObserver(function(en){en.forEach(function(e){if(e.isIntersecting){fn(e.target);io.unobserve(e.target);}});},{threshold:th||.25}); io.observe(el); }
document.querySelectorAll('.reveal').forEach(function(el){ if(reduce){el.classList.add('in');return;} whenVisible(el,function(t){t.classList.add('in');},.12); });

/* Compteurs */
document.querySelectorAll('[data-count]').forEach(function(el){
  whenVisible(el,function(){
    var end=+el.dataset.count; if(reduce){el.textContent=fmt(end);return;}
    var t0=performance.now(), d=1600;
    (function step(t){var p=Math.min(1,(t-t0)/d); p=1-Math.pow(1-p,3); el.textContent=fmt(end*p); if(p<1) requestAnimationFrame(step);})(t0);
  },.6);
});

/* Écrans reproduits : largeur interne fixe, mise à l'échelle de la colonne */
var shots=[].slice.call(document.querySelectorAll('.shot'));
function fitShots(){
  shots.forEach(function(sh){
    var app=sh.firstElementChild, w=+sh.dataset.w||880, avail=sh.parentNode.clientWidth;
    var compact=avail<560; app.classList.toggle('compact',compact);
    var iw=compact?Math.max(520,Math.round(w*.66)):w;
    app.style.width=iw+'px';
    var sc=Math.min(1,avail/iw);
    app.style.transform='scale('+sc+')';
    sh.style.width=Math.min(avail,iw*sc)+'px';
    sh.style.height=Math.ceil(app.offsetHeight*sc)+'px';
  });
}
fitShots();
window.addEventListener('resize',fitShots);
if(window.ResizeObserver){ var ro=new ResizeObserver(function(){fitShots();}); shots.forEach(function(sh){ro.observe(sh.firstElementChild);}); }
if(document.fonts&&document.fonts.ready){ document.fonts.ready.then(fitShots); }

/* Parallax léger */
var par=[].slice.call(document.querySelectorAll('[data-speed]'));
var ticking=false;
function onScroll(){
  topbar.classList.toggle('scrolled', window.scrollY>8);
  if(reduce||ticking) return; ticking=true;
  requestAnimationFrame(function(){ var y=window.scrollY; par.forEach(function(el){ el.style.transform='translate3d(0,'+(y*+el.dataset.speed)+'px,0)'; }); ticking=false; });
}
window.addEventListener('scroll',onScroll,{passive:true}); onScroll();

/* ---------- Héros 3D (three.js r128) ---------- */
function heroScene(){
  var stage=document.getElementById('heroStage'), canvas=document.getElementById('hero3d');
  if(!window.THREE) return;
  var renderer;
  try{ renderer=new THREE.WebGLRenderer({canvas:canvas,antialias:true,alpha:true}); }catch(e){ return; }
  stage.classList.add('has-webgl');
  renderer.setPixelRatio(Math.min(window.devicePixelRatio||1,2));
  var scene=new THREE.Scene();
  var camera=new THREE.PerspectiveCamera(38,1,.1,100); camera.position.set(0,0.4,12);
  scene.add(new THREE.AmbientLight(0xffffff,.75));
  var dl=new THREE.DirectionalLight(0xffffff,.8); dl.position.set(4,6,8); scene.add(dl);
  var pl=new THREE.PointLight(0x4c86ff,1.6,30); pl.position.set(0,0,3); scene.add(pl);

  /* Textures de documents dessinées sur canvas */
  function docTexture(kind){
    var c=document.createElement('canvas'); c.width=256; c.height=360; var g=c.getContext('2d');
    g.fillStyle='#ffffff'; g.fillRect(0,0,256,360); g.strokeStyle='#b9c9e6'; g.lineWidth=6; g.strokeRect(3,3,250,354);
    var head={facture:'#1f5ae0',releve:'#0e7490',liasse:'#00602b',balance:'#081a42'}[kind];
    g.fillStyle=head; g.fillRect(0,0,256,46);
    g.fillStyle='#fff'; g.font='bold 20px sans-serif';
    g.fillText({facture:'FACTURE',releve:'RELEVÉ BANCAIRE',liasse:'BILAN · ACTIF',balance:'BALANCE'}[kind],16,31);
    g.fillStyle='#c9d5ea';
    for(var i=0;i<11;i++){ var y=70+i*24; g.fillRect(16,y,kind==='facture'&&i<3?120:150,9); g.fillRect(186,y,54,9); }
    if(kind==='liasse'){ g.strokeStyle='#00602b'; g.lineWidth=2; g.strokeRect(10,58,236,280); }
    if(kind==='facture'){ g.fillStyle='#081a42'; g.font='bold 16px sans-serif'; g.fillText('TTC 1 003 000',100,335); }
    if(kind==='balance'){ g.fillStyle='#1f5ae0'; g.fillRect(16,330,224,8); }
    var t=new THREE.CanvasTexture(c); t.anisotropy=4; return t;
  }
  var kinds=['facture','releve','liasse','balance'], tex={}; kinds.forEach(function(k){tex[k]=docTexture(k);});
  var geo=new THREE.PlaneGeometry(1.3,1.83);
  var docs=[], N=14;
  for(var i=0;i<N;i++){
    var k=kinds[i%4];
    var m=new THREE.Mesh(geo,new THREE.MeshBasicMaterial({map:tex[k],side:THREE.DoubleSide,transparent:true}));
    m.userData={a:(i/N)*Math.PI*2, r:3.6+Math.random()*1.6, y:(Math.random()-.5)*4.2, s:.12+Math.random()*.08, spin:(Math.random()-.5)*.6, p:i/N};
    scene.add(m); docs.push(m);
  }
  /* Noyau : registre ComptaFlow */
  var core=new THREE.Group(); scene.add(core);
  var box=new THREE.Mesh(new THREE.BoxGeometry(1.9,1.9,1.9),new THREE.MeshStandardMaterial({color:0x1f5ae0,roughness:.25,metalness:.35,emissive:0x0a2a7a,emissiveIntensity:.5}));
  core.add(box);
  var edges=new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(2.05,2.05,2.05)),new THREE.LineBasicMaterial({color:0x8fb4ff,transparent:true,opacity:.7}));
  core.add(edges);
  var ring=new THREE.Mesh(new THREE.TorusGeometry(2.6,.02,8,120),new THREE.MeshBasicMaterial({color:0x4c86ff,transparent:true,opacity:.5}));
  ring.rotation.x=Math.PI/2.3; core.add(ring);
  var ring2=ring.clone(); ring2.scale.setScalar(1.25); ring2.rotation.x=Math.PI/1.8; ring2.material=ring.material.clone(); ring2.material.color.set(0x00a050); ring2.material.opacity=.35; core.add(ring2);
  /* Logo sur la face avant */
  var lc=document.createElement('canvas'); lc.width=lc.height=256; var lg=lc.getContext('2d');
  lg.strokeStyle='#fff'; lg.lineCap='round'; lg.translate(30,52); lg.scale(.5,.5);
  lg.lineWidth=31; lg.beginPath(); lg.arc(182,128,119,-Math.PI/2.15,Math.PI/2.15,true); lg.stroke();
  lg.lineWidth=29; lg.beginPath(); lg.moveTo(126,82); lg.lineTo(126,185); lg.moveTo(178,82); lg.lineTo(178,185); lg.stroke();
  lg.lineWidth=16; lg.beginPath(); lg.moveTo(235,81); lg.quadraticCurveTo(270,125,235,169); lg.moveTo(259,57); lg.quadraticCurveTo(314,124,259,193); lg.stroke();
  var face=new THREE.Mesh(new THREE.PlaneGeometry(1.6,1.6),new THREE.MeshBasicMaterial({map:new THREE.CanvasTexture(lc),transparent:true}));
  face.position.z=.96; core.add(face);
  /* Particules */
  var pg=new THREE.BufferGeometry(), P=420, pos=new Float32Array(P*3);
  for(var j=0;j<P;j++){ var r=2+Math.random()*6, a=Math.random()*Math.PI*2; pos[j*3]=Math.cos(a)*r; pos[j*3+1]=(Math.random()-.5)*7; pos[j*3+2]=Math.sin(a)*r-1; }
  pg.setAttribute('position',new THREE.BufferAttribute(pos,3));
  var pts=new THREE.Points(pg,new THREE.PointsMaterial({color:0x4c86ff,size:.05,transparent:true,opacity:.7}));
  scene.add(pts);

  var mx=0,my=0,tx=0,ty=0;
  stage.addEventListener('pointermove',function(e){var r=stage.getBoundingClientRect(); tx=((e.clientX-r.left)/r.width-.5); ty=((e.clientY-r.top)/r.height-.5);});
  stage.addEventListener('pointerleave',function(){tx=ty=0;});
  function resize(){ var w=stage.clientWidth,h=stage.clientHeight; renderer.setSize(w,h,false); camera.aspect=w/h; camera.position.z=w<500?13.5:12; camera.updateProjectionMatrix(); }
  window.addEventListener('resize',resize); resize();

  var visible=true, last=performance.now(), time=0;
  new IntersectionObserver(function(e){visible=e[0].isIntersecting; if(visible&&!reduce){last=performance.now();requestAnimationFrame(loop);}}).observe(stage);
  function frame(dt){
    time+=dt;
    docs.forEach(function(m){
      var u=m.userData; u.p=(u.p+dt*u.s*.12)%1;
      /* le document spirale vers le noyau puis réapparaît à l'extérieur */
      var p=u.p, r=u.r*(1-p*.72), a=u.a+p*Math.PI*2.2;
      m.position.set(Math.cos(a)*r, u.y*(1-p*.8)+Math.sin(time*.6+u.a)*.15, Math.sin(a)*r*.55-0.5);
      m.rotation.set(Math.sin(time*.4+u.a)*.25, Math.sin(time*.5+u.a)*.55+u.spin, Math.sin(time*.3+u.a)*.12);
      var sc=p>.86?(1-p)/.14:(p<.08?p/.08:1); m.scale.setScalar(.25+.75*sc); m.material.opacity=Math.min(1,sc*1.2);
    });
    core.rotation.y=Math.sin(time*.35)*.5+.35; core.rotation.x=Math.sin(time*.25)*.12-.12;
    ring.rotation.z+=dt*.3; ring2.rotation.z-=dt*.2; pts.rotation.y+=dt*.03;
    mx+=(tx-mx)*.05; my+=(ty-my)*.05;
    camera.position.x=mx*2.2; camera.position.y=.4-my*1.6; camera.lookAt(0,0,0);
    renderer.render(scene,camera);
  }
  function loop(t){ if(!visible) return; var dt=Math.min(.05,(t-last)/1000); last=t; frame(dt); requestAnimationFrame(loop); }
  if(reduce){ frame(2.5); } else requestAnimationFrame(loop);
}
heroScene();

/* ---------- Module 1 : scan ---------- */
(function(){
  var root=document.getElementById('scanDemo'); if(!root) return;
  var rows=root.querySelectorAll('.erow'), pill=document.getElementById('balPill'), bv=document.getElementById('balVal');
  var F={j:'ACH · Achats',d:'18/11/2026',r:'FA-2026-1187'};
  function setF(k,v){var el=root.querySelector('[data-f="'+k+'"]'); if(el) el.textContent=v;}
  function hl(k,on){var el=root.querySelector('[data-k="'+k+'"]'); if(el) el.classList.toggle('on',on);}
  function run(){
    var seq=[
      [300,function(){hl('f',1);setF('j',F.j);}],[700,function(){hl('d',1);setF('d',F.d);}],[1100,function(){hl('r',1);setF('r',F.r);}],
      [1600,function(){hl('ht',1);rows[0].classList.add('on');bv.textContent=fmt(1003000-850000);}],
      [2100,function(){hl('tva',1);rows[1].classList.add('on');bv.textContent=fmt(1003000-1003000+1003000);}],
      [2600,function(){hl('ttc',1);rows[2].classList.add('on');bv.textContent='0 · équilibrée';pill.classList.add('ok');pill.firstElementChild.textContent='Pièce équilibrée';}],
      [5600,function(){ if(reduce) return; ['f','d','r','ht','tva','ttc'].forEach(function(k){hl(k,0);}); rows.forEach(function(r){r.classList.remove('on');}); ['j','d','r'].forEach(function(k){setF(k,'');}); pill.classList.remove('ok'); pill.firstElementChild.textContent='Écart débit / crédit'; bv.textContent='1 003 000'; }],
      [6200,function(){ if(!reduce) run(); }]
    ];
    if(reduce){ seq.slice(0,6).forEach(function(s){s[1]();}); bv.textContent='0 · équilibrée'; return; }
    seq.forEach(function(s){setTimeout(s[1],s[0]);});
  }
  whenVisible(root,run,.35);
})();

/* ---------- Module 2 : liasse ---------- */
(function(){
  var sheets=document.getElementById('sheets'), checks=document.getElementById('checks'), xml=document.getElementById('xml');
  var data={
    SN:{pages:[['BILAN · ACTIF','AZ · BZ'],['BILAN · PASSIF','CJ · DZ'],['COMPTE DE RÉSULTAT','TA → XI'],['TFT','ZA → ZH'],['NOTE 3A','Immobilisations']],
        checks:[['Pièces équilibrées','ok','satisfait'],['Bilan équilibré BZ = DZ','ok','satisfait'],['Résultat CJ = XI','ok','satisfait'],['Trésorerie du TFT ZH = BT − DT','ok','satisfait'],['Note 3A = actif immobilisé brut','ok','satisfait'],['Renseignements obligatoires','warn','à vérifier']],
        titre:'Liasse Système normal',sous:'KADJO DISTRIBUTION · exercice clos le 31/12/2026 · 64 pages',bilan:'Total bilan : 158 340 000',res:'Résultat : 18 600 000',
        nav:[['•','Couverture'],['1','Fiche R1'],['8','Bilan · Actif'],['9','Bilan · Passif'],['10','Compte de résultat'],['12','Tableau des flux de trésorerie'],['14','Note 3A · Immobilisations'],['17','Note 7 · Clients']],
        file:'NO-2026-1216629H-31122026-101500.xml',type:'NO',codes:[['NO_ACTIF_AZ_1','90650000'],['NO_PASSIF_CJ_1','18600000'],['NO_RESULTAT_XI_1','18600000']]},
    SMT:{pages:[['BILAN SMT','GA → HZ'],['RÉSULTAT SMT','KA → KZC'],['NOTE 7','Journal de trésorerie'],['NOTE 2','Informations'],['FICHE R1','Identification']],
        checks:[['Pièces équilibrées','ok','satisfait'],['Bilan SMT : HA cohérent','ok','satisfait'],['Résultat HB = KZC','ok','satisfait'],['Note 7 = variation 52 à 58','ok','satisfait'],['CA ≤ 30 M (services)','ok','satisfait'],['Résultat SMT = résultat comptable','warn','à vérifier']],
        titre:'Liasse Système minimal de trésorerie',sous:'LAGUNE SERVICES · exercice clos le 31/12/2026 · 31 pages',bilan:'Total bilan : 2 450 000',res:'Résultat : 3 120 000',
        nav:[['•','Couverture'],['1','Fiche R1 · Identification'],['2','Bilan SMT'],['3','Compte de résultat SMT'],['4','Note 2 · Informations'],['5','Note 7 · Journal de trésorerie']],
        file:'SMT-2026-1216629H-31122026-101500.xml',type:'SMT',codes:[['SMT_ACTIF_GA_1','2450000'],['SMT_RESULTAT_KX_1','27800000'],['SMT_RESULTAT_KZC_1','3120000']]}
  };
  var timers=[];
  function clear(){timers.forEach(clearTimeout);timers=[];}
  function render(reg){
    clear(); var d=data[reg];
    document.getElementById('lzTitre').textContent=d.titre; document.getElementById('lzSous').textContent=d.sous;
    document.getElementById('lzBilan').textContent=d.bilan; document.getElementById('lzRes').textContent=d.res;
    var ctl=document.getElementById('lzCtrl'); ctl.className='chip r'; ctl.innerHTML='<i class="fa-solid fa-list-check"></i> Contrôles en cours';
    var nb=document.getElementById('lzNav'); if(nb) nb.innerHTML=d.nav.map(function(n,i){return '<li'+(i===2?' class="on"':'')+'><em>'+n[0]+'</em>'+n[1]+'</li>';}).join('');
    sheets.innerHTML=d.pages.map(function(p,i){return '<div class="sheet" style="transform:translateY(40px) rotateX(55deg) scale(.9);z-index:'+(10-i)+'"><div class="sh">'+p[0]+'</div><div class="grid">'+'<i></i>'.repeat(42)+'</div><span class="code">'+p[1]+'</span></div>';}).join('');
    var els=sheets.querySelectorAll('.sheet');
    timers.push(setTimeout(function(){ els.forEach(function(el,i){ var off=i-2; el.style.transform='translateX('+(off*18)+'px) translateY('+(Math.abs(off)*8)+'px) rotateZ('+(off*5)+'deg) rotateY('+(off*-10)+'deg)'; }); },reduce?0:120));
    checks.innerHTML=d.checks.map(function(c){return '<li><span class="dot"></span>'+c[0]+'<span class="st">contrôle…</span></li>';}).join('');
    var lis=checks.querySelectorAll('li');
    lis.forEach(function(li,i){ timers.push(setTimeout(function(){ var c=d.checks[i]; li.className=c[1]; li.querySelector('.st').textContent=c[2]; }, reduce?0:500+i*380)); });
    timers.push(setTimeout(function(){ var ok=d.checks.filter(function(c){return c[1]==='ok';}).length, w=d.checks.length-ok; ctl.className='chip '+(w?'r':'ok'); ctl.innerHTML='<i class="fa-solid fa-list-check"></i> Contrôles : '+ok+' satisfaits'+(w?', '+w+' à vérifier':''); }, reduce?0:500+d.checks.length*380));
    var lines=['<span class="c">&lt;!-- '+d.file+' --&gt;</span>','<span class="t">&lt;EDI&gt;&lt;informations&gt;</span>','  <span class="t">&lt;type&gt;</span><span class="v">'+d.type+'</span><span class="t">&lt;/type&gt;&lt;ncc&gt;</span><span class="v">1216629H</span><span class="t">&lt;/ncc&gt;&lt;exercice&gt;</span><span class="v">2026</span><span class="t">&lt;/exercice&gt;</span>','<span class="t">&lt;/informations&gt;&lt;champsTableauxFixes&gt;</span>'];
    d.codes.forEach(function(c){lines.push('  <span class="t">&lt;champTableauFixe&gt;&lt;code&gt;</span><span class="v">'+c[0]+'</span><span class="t">&lt;/code&gt;&lt;valeur&gt;</span><span class="v">'+c[1]+'</span><span class="t">&lt;/valeur&gt;&lt;/champTableauFixe&gt;</span>');});
    xml.innerHTML='';
    lines.forEach(function(l,i){ timers.push(setTimeout(function(){ xml.innerHTML=lines.slice(0,i+1).join('\n')+(i<lines.length-1?'':'\n<span class="caret"></span>'); }, reduce?0:2900+i*260)); });
  }
  var tabs=document.querySelectorAll('.liasse-tabs button');
  tabs.forEach(function(b){ b.addEventListener('click',function(){ tabs.forEach(function(x){x.setAttribute('aria-selected',x===b);}); render(b.dataset.reg); }); });
  whenVisible(sheets,function(){render('SN');},.3);
})();

/* ---------- Module 3 : rapprochement ---------- */
(function(){
  var root=document.getElementById('reconDemo'); if(!root) return;
  var svg=document.getElementById('reconSvg'), recon=document.getElementById('recon');
  var steps=root.querySelectorAll('.recon-steps span');
  function link(a,b){
    var r=recon.getBoundingClientRect(), ra=a.getBoundingClientRect(), rb=b.getBoundingClientRect();
    var k=recon.offsetWidth?r.width/recon.offsetWidth:1;
    var x1=(ra.right-r.left)/k, y1=(ra.top+ra.height/2-r.top)/k, x2=(rb.left-r.left)/k, y2=(rb.top+rb.height/2-r.top)/k;
    var p=document.createElementNS('http://www.w3.org/2000/svg','path');
    p.setAttribute('d','M'+x1+' '+y1+' C '+(x1+30)+' '+y1+', '+(x2-30)+' '+y2+', '+x2+' '+y2);
    p.setAttribute('fill','none'); p.setAttribute('stroke','#11875a'); p.setAttribute('stroke-width','2');
    var len=200; p.style.strokeDasharray=len; p.style.strokeDashoffset=reduce?0:len; p.style.transition='stroke-dashoffset .7s ease';
    svg.appendChild(p); requestAnimationFrame(function(){requestAnimationFrame(function(){p.style.strokeDashoffset=0;});});
  }
  function counter(id,v){document.getElementById(id).textContent=v;}
  function run(){
    ['rs1','rs2','rs3'].forEach(function(id){counter(id,0);}); svg.innerHTML=''; root.querySelectorAll('.rline').forEach(function(l){l.classList.remove('m','x');});
    steps.forEach(function(s){s.classList.remove('on');});
    var t=reduce?0:1;
    [0,1,2,3].forEach(function(i){ setTimeout(function(){ steps.forEach(function(s,j){s.classList.toggle('on',j<=i);}); }, t*i*450); });
    [0,1,2].forEach(function(i,k){ setTimeout(function(){ var a=root.querySelector('[data-l="'+i+'"]'), b=root.querySelector('[data-r="'+i+'"]'); a.classList.add('m'); b.classList.add('m'); link(a,b); counter('rs1',k+1); }, t*(2000+k*600)); });
    setTimeout(function(){ root.querySelector('[data-l="3"]').classList.add('x'); root.querySelector('[data-r="x"]').classList.add('x'); counter('rs2',1); counter('rs3',1); }, t*3900);
    if(!reduce) setTimeout(run, 9000);
  }
  whenVisible(root,run,.4);
  var lw=window.innerWidth; window.addEventListener('resize',function(){ if(window.innerWidth!==lw){ lw=window.innerWidth; svg.innerHTML=''; } });
})();

/* ---------- Module 4 : analytique ---------- */
whenVisible(document.getElementById('anaDemo'),function(root){
  root.querySelectorAll('.ana-bar span').forEach(function(s){ s.style.width=s.dataset.w+'%'; });
  root.querySelectorAll('.donut circle[data-d]').forEach(function(c){ c.setAttribute('stroke-dasharray',c.dataset.d+' '+(100-c.dataset.d)); });
},.35);

/* ---------- Module 5 : états ---------- */
(function(){
  var tabs=document.querySelectorAll('#states .tabs button');
  tabs.forEach(function(b,i){
    b.addEventListener('click',function(){ tabs.forEach(function(x){ var on=x===b; x.setAttribute('aria-selected',on); x.tabIndex=on?0:-1; document.getElementById(x.getAttribute('aria-controls')).classList.toggle('on',on); }); });
    b.addEventListener('keydown',function(e){ var n=e.key==='ArrowRight'?1:e.key==='ArrowLeft'?-1:0; if(n){ var t=tabs[(i+n+tabs.length)%tabs.length]; t.focus(); t.click(); } });
  });
  var sw=document.getElementById('bwSwitch'), st=document.getElementById('states'), lab=document.getElementById('bwLabel');
  sw.addEventListener('click',function(){ var on=sw.getAttribute('aria-checked')!=='true'; sw.setAttribute('aria-checked',on); st.classList.toggle('bw',on); lab.textContent=on?'Noir et blanc':'Couleur'; });
  whenVisible(st,function(el){el.classList.add('in');},.3);
})();

/* ---------- Tableau de bord ---------- */
whenVisible(document.getElementById('dashDemo'),function(el){ el.classList.add('in'); },.2);

/* ---------- Module 6 : chat IA ---------- */
whenVisible(document.getElementById('chat'),function(chat){
  var msgs=chat.querySelectorAll('.msg');
  msgs.forEach(function(m,i){ setTimeout(function(){m.classList.add('on');}, reduce?0:i*1100); });
},.35);

/* ---------- Module 7 : flux de données ---------- */
(function(){
  var svg=document.getElementById('flowSvg'), g=document.getElementById('packets'); if(!svg) return;
  var NS='http://www.w3.org/2000/svg';
  var ins=[0,1,2].map(function(i){return document.getElementById('fp'+i);}), outs=[3,4,5].map(function(i){return document.getElementById('fp'+i);});
  var colors=['#f59e0b','#1f5ae0','#11875a'], labels=['écriture','tiers','pièce PDF'];
  var packets=[];
  function spawn(){
    var src=Math.floor(Math.random()*3), kind=Math.floor(Math.random()*3);
    var dst=kind===0?0:kind===1?1:2;
    var grp=document.createElementNS(NS,'g');
    var c=document.createElementNS(NS,'circle'); c.setAttribute('r',6); c.setAttribute('fill',colors[kind]);
    var halo=document.createElementNS(NS,'circle'); halo.setAttribute('r',12); halo.setAttribute('fill',colors[kind]); halo.setAttribute('opacity',.15);
    grp.appendChild(halo); grp.appendChild(c);
    if(Math.random()<.35){ var t=document.createElementNS(NS,'text'); t.textContent=labels[kind]; t.setAttribute('y',-12); t.setAttribute('text-anchor','middle'); t.setAttribute('font-size','11'); t.setAttribute('fill',colors[kind]); t.setAttribute('font-family','Inter Variable,sans-serif'); grp.appendChild(t); }
    g.appendChild(grp);
    packets.push({el:grp,p:0,leg:0,a:ins[src],b:outs[dst],sp:.35+Math.random()*.25});
  }
  var visible=false,last=0,acc=0;
  function tick(t){
    if(!visible) return;
    var dt=Math.min(.05,(t-last)/1000||0); last=t; acc+=dt;
    if(acc>.45){acc=0;spawn();}
    packets=packets.filter(function(k){
      k.p+=dt*k.sp; var path=k.leg?k.b:k.a;
      if(k.p>=1){ if(k.leg){ k.el.remove(); return false; } k.leg=1; k.p=0; path=k.b; }
      var L=path.getTotalLength(), pt=path.getPointAtLength(L*k.p);
      k.el.setAttribute('transform','translate('+pt.x+' '+pt.y+')'); return true;
    });
    requestAnimationFrame(tick);
  }
  if(reduce){ /* image fixe : quelques paquets posés le long des chemins */
    [[0,.5,0],[1,.3,1],[2,.7,2],[3,.5,0],[4,.4,1],[5,.6,2]].forEach(function(a){ var p=document.getElementById('fp'+a[0]),pt=p.getPointAtLength(p.getTotalLength()*a[1]); var c=document.createElementNS(NS,'circle'); c.setAttribute('r',6); c.setAttribute('fill',colors[a[2]]); c.setAttribute('cx',pt.x); c.setAttribute('cy',pt.y); g.appendChild(c); });
    return;
  }
  new IntersectionObserver(function(e){ visible=e[0].isIntersecting; if(visible){last=performance.now();requestAnimationFrame(tick);} },{threshold:.1}).observe(svg);
})();

/* ---------- Module 8 : éventail de dossiers 3D ---------- */
(function(){
  var deck=document.getElementById('deck'); if(!deck) return;
  var cards=[].slice.call(deck.querySelectorAll('.dossier'));
  var base=[[-14,8,-6],[0,-6,4],[14,10,-4],[-8,4,6],[10,-8,-2]];
  cards.forEach(function(c,i){ c.style.transform='rotateX(60deg) rotateZ(0deg) translateY(80px) scale(.85)'; c.style.opacity=reduce?1:0; });
  whenVisible(deck,function(){ cards.forEach(function(c,i){ setTimeout(function(){ c.style.opacity=1; c.style.transition='transform 1s cubic-bezier(.2,.8,.2,1), opacity .6s'; c.style.transform='rotateY('+base[i][0]+'deg) rotateX('+base[i][1]+'deg) rotateZ('+base[i][2]+'deg)'; }, reduce?0:i*140); }); },.3);
  if(reduce) return;
  deck.addEventListener('pointermove',function(e){ var r=deck.getBoundingClientRect(), x=(e.clientX-r.left)/r.width-.5, y=(e.clientY-r.top)/r.height-.5;
    cards.forEach(function(c,i){ c.style.transition='transform .3s ease-out'; c.style.transform='rotateY('+(base[i][0]+x*16)+'deg) rotateX('+(base[i][1]-y*12)+'deg) rotateZ('+base[i][2]+'deg) translateZ('+(i*6)+'px)'; }); });
  deck.addEventListener('pointerleave',function(){ cards.forEach(function(c,i){ c.style.transform='rotateY('+base[i][0]+'deg) rotateX('+base[i][1]+'deg) rotateZ('+base[i][2]+'deg)'; }); });
})();

})();
</script>
</body>
</html>
