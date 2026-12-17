<style>
/* ── Super Admin : composants communs (préfixe sa-) ───────────────────── */
body, .layout-page { background:#f4f7fb !important; }
.content-wrapper { padding:1.1rem 1.5rem 2rem !important; }
.text-gradient { background:linear-gradient(135deg,#1e40af 0%,#1e3a8a 100%); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }

.sa { --sa-bleu:#1e40af; --sa-bleu2:#2563eb; --sa-marine:#1e3a8a; --sa-bord:#e5eaf2; --sa-texte:#0f172a; --sa-gris:#64748b; --sa-pale:#f8fafc;
      display:flex; flex-direction:column; gap:18px; color:var(--sa-texte); font-variant-numeric:tabular-nums; }
.content-wrapper .sa > * { width:auto !important; max-width:100% !important; }
.content-wrapper .sa .sa-ligne > *, .content-wrapper .sa .sa-grille > *, .content-wrapper .sa .sa-kpis > * { width:auto !important; }
.sa-sous-titre { margin:-6px 0 0; font-size:13px; color:var(--sa-gris); }

/* Alertes */
.sa-alerte { text-align:left; display:flex; gap:10px; align-items:flex-start; border-radius:12px; padding:11px 14px; font-size:13px; font-weight:600; }
.content-wrapper .sa .sa-alerte > * { width:auto !important; } /* l'icône ne s'étire plus sur toute la largeur */
.sa-alerte.ok { background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; }
.sa-alerte.ko { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; }
.sa-alerte.info { background:#eff6ff; color:#1e3a8a; border:1px solid #bfdbfe; }

/* Bandeau de contexte (ne répète pas le titre de la page) */
.sa-bandeau { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:20px; align-items:center; position:relative; overflow:hidden;
  background:linear-gradient(120deg,#1e3a8a 0%,#1e40af 55%,#2563eb 100%); color:#fff; border-radius:18px; padding:20px 24px;
  box-shadow:0 10px 30px -12px rgba(30,58,138,.55); }
.sa-bandeau::after { content:''; position:absolute; right:-60px; top:-90px; width:260px; height:260px; border-radius:50%; background:rgba(255,255,255,.07); }
.sa-bandeau-sur { font-size:11px; letter-spacing:.14em; text-transform:uppercase; opacity:.75; font-weight:700; }
.sa-bandeau-texte { font-size:20px; font-weight:800; margin:3px 0 2px; }
.sa-bandeau-sous { font-size:13px; opacity:.85; }
.sa-bandeau-chiffres { position:relative; z-index:1; display:flex; gap:10px; flex-wrap:wrap; }
.content-wrapper .sa-bandeau-chiffres > * { width:auto !important; }
.sa-bandeau-chiffre { background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.25); border-radius:14px; padding:10px 16px; text-align:right; min-width:120px; }
.sa-bandeau-chiffre span { display:block; font-size:10.5px; text-transform:uppercase; letter-spacing:.1em; opacity:.8; font-weight:700; }
.sa-bandeau-chiffre strong { display:block; font-size:24px; font-weight:800; line-height:1.15; color:#fff; }
@media (max-width:900px){ .sa-bandeau { grid-template-columns:minmax(0,1fr); } }

/* Cartes KPI */
.sa-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; }
.sa-kpis.cinq { grid-template-columns:repeat(5,minmax(0,1fr)); }
@media (max-width:1200px){ .sa-kpis, .sa-kpis.cinq { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media (max-width:600px){ .sa-kpis, .sa-kpis.cinq { grid-template-columns:minmax(0,1fr); } }
.sa-kpi { background:#fff; border:1px solid var(--sa-bord); border-radius:16px; padding:15px 17px; position:relative; overflow:hidden; box-shadow:0 1px 2px rgba(15,23,42,.04); text-decoration:none; color:inherit; display:block; }
a.sa-kpi:hover { box-shadow:0 12px 24px -14px rgba(15,23,42,.25); transform:translateY(-1px); color:inherit; }
.sa-kpi::before { content:''; position:absolute; left:0; top:0; bottom:0; width:4px; background:var(--sa-c,#1e40af); }
.sa-c-bleu{--sa-c:#1e40af;--sa-f:#eff6ff} .sa-c-vert{--sa-c:#059669;--sa-f:#ecfdf5} .sa-c-orange{--sa-c:#d97706;--sa-f:#fffbeb}
.sa-c-violet{--sa-c:#7c3aed;--sa-f:#f5f3ff} .sa-c-rouge{--sa-c:#dc2626;--sa-f:#fef2f2} .sa-c-gris{--sa-c:#64748b;--sa-f:#f1f5f9}
.sa-kpi-haut { display:flex; align-items:center; gap:10px; }
.sa-kpi-ico { width:34px; height:34px; border-radius:10px; display:grid; place-items:center; background:var(--sa-f,#eff6ff); color:var(--sa-c,#1e40af); font-size:15px; flex:0 0 34px; }
.sa-kpi-lib { font-size:12.5px; font-weight:700; color:var(--sa-gris); }
.sa-kpi-val { font-size:26px; font-weight:800; margin:8px 0 2px; letter-spacing:-.01em; line-height:1.15; }
.sa-kpi-val small { font-size:13px; font-weight:700; color:var(--sa-gris); }
.sa-kpi-bas { font-size:11.5px; color:#64748b; display:flex; flex-wrap:wrap; gap:4px 10px; }
.sa-kpi-bas b { color:#0f172a; }

/* Grilles et cartes */
.sa-ligne { display:grid; grid-template-columns:minmax(0,1.6fr) minmax(0,1fr); gap:18px; align-items:start; }
.sa-ligne.egale { grid-template-columns:minmax(0,1fr) minmax(0,1fr); }
.sa-ligne.trois { grid-template-columns:repeat(3,minmax(0,1fr)); }
@media (max-width:1150px){ .sa-ligne, .sa-ligne.egale, .sa-ligne.trois { grid-template-columns:minmax(0,1fr); } }
.sa-carte { background:#fff; border:1px solid var(--sa-bord); border-radius:16px; padding:18px 20px; box-shadow:0 1px 2px rgba(15,23,42,.04); min-width:0; }
.sa-carte.flush { padding:0; overflow:hidden; }
.sa-carte.flush .sa-carte-tete { padding:16px 20px 0; }
.sa-carte-tete { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:12px; flex-wrap:wrap; }
.content-wrapper .sa-carte-tete > * { width:auto !important; }
.sa .sa-carte-tete h3 { font-size:15px !important; line-height:1.3 !important; font-weight:800 !important; margin:0 !important; color:var(--sa-texte) !important; }
.sa-carte-tete p { font-size:12px; color:var(--sa-gris); margin:2px 0 0; }
.sa-lien { font-size:12px; font-weight:700; color:var(--sa-bleu); text-decoration:none; white-space:nowrap; }
.sa-lien:hover { text-decoration:underline; color:var(--sa-marine); }

/* Pastilles */
.sa-badge { display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:700; padding:3px 9px; border-radius:20px; white-space:nowrap; background:#f1f5f9; color:#475569; }
.sa-badge.vert { background:#d1fae5; color:#065f46; } .sa-badge.rouge { background:#fee2e2; color:#991b1b; }
.sa-badge.orange { background:#fef3c7; color:#92400e; } .sa-badge.bleu { background:#dbeafe; color:#1e40af; }
.sa-badge.violet { background:#ede9fe; color:#5b21b6; }

/* Tableaux */
.sa-table-zone { overflow-x:auto; }
.sa-table { width:100%; border-collapse:collapse; font-size:12.8px; }
.sa-table th { font-size:10.5px; text-transform:uppercase; letter-spacing:.06em; color:var(--sa-gris); font-weight:700; padding:9px 12px; border-bottom:1px solid var(--sa-bord); text-align:left; background:var(--sa-pale); white-space:nowrap; }
.sa-table td { padding:9px 12px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.sa-table .d { text-align:right; white-space:nowrap; }
.sa-table tr:hover td { background:#fafcff; }
.sa-table tr:last-child td { border-bottom:0; }
.sa-nom { font-weight:700; color:var(--sa-texte); }
.sa-nom small, .sa-table small { display:block; font-weight:500; color:#94a3b8; font-size:11px; }
.sa-table a.sa-nom { text-decoration:none; } .sa-table a.sa-nom:hover { color:var(--sa-bleu); }

/* Barres horizontales */
.sa-barre-ligne { margin-bottom:11px; }
.sa-barre-lib { display:flex; justify-content:space-between; gap:8px; font-size:12.5px; }
.sa-barre-lib span { color:#334155; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sa-barre-lib strong { font-weight:800; white-space:nowrap; }
.sa-barre { height:8px; background:#f1f5f9; border-radius:8px; margin-top:5px; overflow:hidden; }
.sa-barre > div { height:100%; border-radius:8px; background:linear-gradient(90deg,#3b82f6,#1e40af); }
.sa-barre.vert > div { background:linear-gradient(90deg,#34d399,#059669); }
.sa-barre.orange > div { background:linear-gradient(90deg,#fbbf24,#d97706); }
.sa-barre.rouge > div { background:linear-gradient(90deg,#f87171,#dc2626); }

/* Onglets (sections d'une page) */
.sa-onglets { display:flex; gap:4px; background:#e9eef6; border-radius:12px; padding:4px; align-self:flex-start; flex-wrap:wrap; }
.content-wrapper .sa .sa-onglets { width:auto !important; }
.content-wrapper .sa-onglets > * { width:auto !important; }
.sa-onglets a, .sa-onglets button { border:0; background:transparent; padding:8px 16px; border-radius:9px; font-size:13px; font-weight:700; color:#475569; text-decoration:none; display:inline-flex; align-items:center; gap:7px; }
.sa-onglets a:hover, .sa-onglets button:hover { color:var(--sa-bleu); }
.sa-onglets .on { background:#fff; color:var(--sa-bleu); box-shadow:0 1px 3px rgba(15,23,42,.12); }
.sa-onglets .compte { font-size:10.5px; background:#dbeafe; color:#1e40af; border-radius:10px; padding:0 7px; }

/* Barre de filtres */
.sa-filtres { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; background:#fff; border:1px solid var(--sa-bord); border-radius:14px; padding:12px 14px; }
.content-wrapper .sa-filtres > * { width:auto !important; }
.sa-filtres label { display:block; font-size:10.5px; text-transform:uppercase; letter-spacing:.06em; font-weight:700; color:var(--sa-gris); margin-bottom:4px; }
.sa-filtres select, .sa-filtres input { border:1px solid #dbe3ee; border-radius:10px; padding:7px 10px; font-size:13px; background:#fff; min-width:170px; }
.sa-btn { display:inline-flex; align-items:center; justify-content:center; gap:7px; border-radius:10px; font-weight:700; font-size:13px; padding:8px 14px; border:1px solid var(--sa-bleu,#1e40af); background:var(--sa-bleu,#1e40af); color:#fff; cursor:pointer; text-decoration:none; white-space:nowrap; }
.sa-btn:hover { background:#1e3a8a; color:#fff; }
.sa-btn.vide { background:#fff; color:#1e40af; }
.sa-btn.vide:hover { background:#eff4ff; }
.sa-btn.danger { background:#dc2626; border-color:#dc2626; color:#fff; }
.sa-btn.danger:hover { background:#b91c1c; }
.sa-btn.petit { padding:5px 10px; font-size:12px; }
.sa-btn.gris { background:#fff; color:#475569; border-color:#dbe3ee; }

/* États vides */
.sa-vide { text-align:center; color:var(--sa-gris); padding:26px 18px; font-size:13px; }
.sa-vide i { font-size:30px; color:#bfdbfe; display:block; margin-bottom:8px; }
.sa-vide strong { display:block; color:#0f172a; font-size:14px; margin-bottom:3px; }

/* Fil d'activité */
.sa-jour { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:#94a3b8; margin:14px 0 6px; }
.sa-jour:first-child { margin-top:0; }
.sa-evt { display:grid; grid-template-columns:34px minmax(0,1fr) auto; gap:10px; align-items:start; padding:9px 0; border-bottom:1px solid #f1f5f9; }
.sa-evt:last-child { border-bottom:0; }
.sa-evt-av { width:34px; height:34px; border-radius:50%; display:grid; place-items:center; font-size:12px; font-weight:800; color:#fff; background:linear-gradient(135deg,#3b82f6,#1e3a8a); }
.sa-evt-av.vert { background:linear-gradient(135deg,#34d399,#047857); } .sa-evt-av.rouge { background:linear-gradient(135deg,#f87171,#b91c1c); }
.sa-evt-av.violet { background:linear-gradient(135deg,#a78bfa,#6d28d9); } .sa-evt-av.orange { background:linear-gradient(135deg,#fbbf24,#b45309); }
.sa-evt-av.gris { background:linear-gradient(135deg,#94a3b8,#475569); }
.sa-evt-texte { font-size:13px; color:#334155; line-height:1.4; }
.sa-evt-texte b { color:#0f172a; }
.sa-evt-texte small { display:block; font-size:11.5px; color:#94a3b8; margin-top:1px; }
.sa-evt-heure { font-size:11.5px; color:#94a3b8; white-space:nowrap; }

/* Petite frise en barres verticales */
.sa-frise { display:flex; align-items:flex-end; gap:3px; height:120px; padding-top:6px; }
.content-wrapper .sa-frise > * { width:auto !important; }
.sa-frise-col { flex:1 1 0; display:flex; flex-direction:column; justify-content:flex-end; align-items:stretch; height:100%; min-width:0; }
.sa-frise-col > div { background:linear-gradient(180deg,#60a5fa,#1e40af); border-radius:4px 4px 1px 1px; min-height:2px; }
.sa-frise-col.vide > div { background:#e2e8f0; }
.sa-frise-axe { display:flex; justify-content:space-between; font-size:10.5px; color:#94a3b8; margin-top:6px; }

/* Fenêtre (confirmation, édition) */
.sa-modal-fond { position:fixed; inset:0; background:rgba(15,23,42,.45); z-index:2000; display:none; align-items:center; justify-content:center; padding:20px; }
.sa-modal-fond.ouvert { display:flex; }
.sa-modal { background:#fff; border-radius:18px; width:100%; max-width:460px; box-shadow:0 30px 60px -20px rgba(15,23,42,.5); overflow:hidden; animation:saModal .16s ease-out; }
.sa-modal.large { max-width:760px; }
@keyframes saModal { from { transform:translateY(8px); opacity:0; } to { transform:none; opacity:1; } }
.sa-modal-tete { display:flex; gap:12px; align-items:center; padding:18px 20px 6px; }
.sa-modal-tete .ico { width:40px; height:40px; border-radius:12px; display:grid; place-items:center; background:#eff6ff; color:#1e40af; font-size:17px; flex:0 0 40px; }
.sa-modal-tete .ico.danger { background:#fef2f2; color:#dc2626; }
.sa-modal-tete h4 { margin:0; font-size:16px; font-weight:800; color:#0f172a; }
.sa-modal-corps { padding:8px 20px 16px; font-size:13.5px; color:#475569; max-height:70vh; overflow:auto; }
.sa-modal-corps label { display:block; font-size:12px; font-weight:700; color:#475569; margin:10px 0 4px; }
.sa-modal-corps input[type=text], .sa-modal-corps textarea, .sa-modal-corps select { width:100%; border:1px solid #dbe3ee; border-radius:10px; padding:8px 11px; font-size:13px; }
.sa-modal-pied { display:flex; justify-content:flex-end; gap:8px; padding:12px 20px 18px; background:#fbfcfe; border-top:1px solid #f1f5f9; }
</style>
