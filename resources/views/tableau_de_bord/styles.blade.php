<style>
.tb { --tb-bleu:#1e40af; --tb-marine:#1e3a8a; --tb-bord:#e5eaf2; --tb-texte:#0f172a; --tb-gris:#64748b; --tb-pos:#047857; --tb-neg:#b91c1c;
      display:flex; flex-direction:column; gap:18px; color:var(--tb-texte); font-variant-numeric: tabular-nums; }
.tb .neg { color:var(--tb-neg) !important; } .tb .pos { color:var(--tb-pos); } .tb .muted { color:#94a3b8; } .tb .fw { font-weight:700; }

.tb-bandeau { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:center; gap:20px;
  background:linear-gradient(120deg,#1e3a8a 0%,#1e40af 55%,#2563eb 100%); color:#fff; border-radius:18px; padding:22px 26px;
  box-shadow:0 10px 30px -12px rgba(30,58,138,.55); position:relative; overflow:hidden; }
.tb-bandeau::after { content:''; position:absolute; right:-60px; top:-80px; width:260px; height:260px; border-radius:50%; background:rgba(255,255,255,.07); }
.tb-sur { font-size:11px; letter-spacing:.14em; text-transform:uppercase; opacity:.75; font-weight:700; }
.tb-titre { font-size:24px; font-weight:800; margin:2px 0; }
.tb-sous { font-size:13px; opacity:.85; }
.tb-resultat-geant { position:relative; z-index:1; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.25); border-radius:14px; padding:12px 20px; text-align:right; backdrop-filter: blur(4px); }
.tb-resultat-geant span { display:block; font-size:11px; text-transform:uppercase; letter-spacing:.1em; opacity:.8; font-weight:700; }
.tb-resultat-geant strong { display:block; color:#fff; font-size:28px; font-weight:800; line-height:1.15; }
.tb-resultat-geant em { font-style:normal; font-size:12px; font-weight:600; padding:2px 8px; border-radius:20px; }
.tb-resultat-geant.r-pos em { background:#d1fae5; color:#065f46; } .tb-resultat-geant.r-neg em { background:#fee2e2; color:#991b1b; }

.tb-grille4 { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:16px; }
.tb-grille6 { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:12px; }
@media (max-width:1200px){ .tb-grille4{grid-template-columns:repeat(2,minmax(0,1fr));} .tb-grille6{grid-template-columns:repeat(3,minmax(0,1fr));} }
@media (max-width:640px){ .tb-grille4,.tb-grille6{grid-template-columns:minmax(0,1fr);} }

.tb-kpi { background:#fff; border:1px solid var(--tb-bord); border-radius:16px; padding:16px 18px 0; position:relative; overflow:hidden;
  box-shadow:0 1px 2px rgba(15,23,42,.04); transition:transform .15s, box-shadow .15s; }
.tb-kpi:hover { transform:translateY(-2px); box-shadow:0 12px 24px -14px rgba(15,23,42,.25); }
.tb-kpi::before { content:''; position:absolute; left:0; top:0; bottom:0; width:4px; background:var(--tb-c); }
.tb-bleu{--tb-c:#1e40af;--tb-f:#eff6ff} .tb-orange{--tb-c:#d97706;--tb-f:#fffbeb} .tb-violet{--tb-c:#7c3aed;--tb-f:#f5f3ff} .tb-vert{--tb-c:#059669;--tb-f:#ecfdf5}
.tb-kpi-haut { display:flex; align-items:center; gap:10px; }
.tb-kpi-ico { width:34px; height:34px; border-radius:10px; display:grid; place-items:center; background:var(--tb-f); color:var(--tb-c); font-size:15px; }
.tb-kpi-lib { font-size:12.5px; font-weight:700; color:var(--tb-gris); }
.tb-kpi-val { font-size:25px; font-weight:800; margin:10px 0 6px; letter-spacing:-.01em; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.tb-kpi-bas { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.tb-aide { font-size:11px; color:#94a3b8; }
.tb-spark { margin:4px -18px 0; height:46px; }
.tb-chip { font-size:11px; font-weight:700; padding:2px 8px; border-radius:20px; white-space:nowrap; }
.tb-chip-bon { background:#d1fae5; color:#065f46; } .tb-chip-mauvais { background:#fee2e2; color:#991b1b; } .tb-chip-neutre { background:#f1f5f9; color:#64748b; }

.tb-mini { background:#fff; border:1px solid var(--tb-bord); border-radius:14px; padding:12px 14px; display:flex; flex-direction:column; gap:2px; }
.tb-mini span { font-size:11.5px; color:var(--tb-gris); font-weight:600; }
.tb-mini strong { font-size:17px; font-weight:800; }
.tb-mini em { font-style:normal; font-size:11px; color:#94a3b8; }

.tb-ligne { display:grid; grid-template-columns:minmax(0,2fr) minmax(0,1fr); gap:18px; }
@media (max-width:1100px){ .tb-ligne{grid-template-columns:minmax(0,1fr);} }
.tb-carte { background:#fff; border:1px solid var(--tb-bord); border-radius:16px; padding:18px 20px; box-shadow:0 1px 2px rgba(15,23,42,.04); }
.tb-carte-tete { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:12px; flex-wrap:wrap; }
.tb .tb-carte-tete h3 { font-size:15px !important; line-height:1.3 !important; font-weight:800 !important; margin:0 !important; color:var(--tb-texte) !important; }
.tb-carte-tete p { font-size:12px; color:var(--tb-gris); margin:2px 0 0; }
.tb-pastille { font-size:11.5px; font-weight:700; background:#eff6ff; color:var(--tb-bleu); padding:4px 10px; border-radius:20px; }
.tb-lien { font-size:12px; font-weight:700; color:var(--tb-bleu); text-decoration:none; }
.tb-graph { min-height:300px; }
.tb-vide { font-size:13px; color:#94a3b8; font-style:italic; margin:8px 0; }

.tb-barre-ligne { margin-bottom:12px; }
.tb-barre-lib { display:flex; justify-content:space-between; gap:8px; font-size:12.5px; }
.tb-barre-lib span { color:#334155; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.tb-barre-lib strong { font-weight:800; white-space:nowrap; }
.tb-barre { height:8px; background:#f1f5f9; border-radius:8px; margin:5px 0 2px; overflow:hidden; }
.tb-barre.fine { height:5px; }
.tb-barre > div { height:100%; border-radius:8px; background:linear-gradient(90deg,#3b82f6,#1e40af); }
.tb-barre-ligne small { font-size:10.5px; color:#94a3b8; }

.tb-podium { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px; }
.tb-podium-carte { border-radius:12px; padding:12px 14px; border:1px solid; }
.tb-podium-carte span { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; display:block; }
.tb-podium-carte strong { display:block; font-size:15px; margin:3px 0 1px; color:var(--tb-texte); }
.tb-podium-carte em { font-style:normal; font-weight:800; font-size:16px; }
.tb-podium-carte.pos { background:#ecfdf5; border-color:#a7f3d0; } .tb-podium-carte.pos span,.tb-podium-carte.pos em { color:#047857; }
.tb-podium-carte.neg { background:#fef2f2; border-color:#fecaca; } .tb-podium-carte.neg span,.tb-podium-carte.neg em { color:#b91c1c; }
.tb-podium-carte.faible { background:#fffbeb; border-color:#fde68a; } .tb-podium-carte.faible span,.tb-podium-carte.faible em { color:#b45309; }

.tb-table { width:100%; border-collapse:collapse; font-size:12.5px; }
.tb-table th { font-size:10.5px; text-transform:uppercase; letter-spacing:.06em; color:var(--tb-gris); font-weight:700; padding:8px 10px; border-bottom:1px solid var(--tb-bord); text-align:left; background:#f8fafc; }
.tb-table td { padding:8px 10px; border-bottom:1px solid #f1f5f9; }
.tb-table .d { text-align:right; white-space:nowrap; }
.tb-table tr:hover td { background:#fafcff; }
.tb-code { font-size:10.5px; font-weight:700; background:#eff6ff; color:var(--tb-bleu); padding:1px 6px; border-radius:5px; margin-right:4px; }
.tb-diverge { display:flex; height:10px; }
.tb-diverge > div { flex:1; display:flex; } .tb-diverge .g { justify-content:flex-end; border-right:1px solid #cbd5e1; }
.tb-diverge i { display:block; height:100%; }
.tb-diverge .g i { background:#f87171; border-radius:4px 0 0 4px; } .tb-diverge .d i { background:#34d399; border-radius:0 4px 4px 0; }
.tb-comparatif tr.fort td { background:#eff6ff; font-weight:800; border-top:1px solid #bfdbfe; border-bottom:1px solid #bfdbfe; }

.tb-stats { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:14px; }
.tb-stats > div { background:#f8fafc; border:1px solid var(--tb-bord); border-radius:12px; padding:10px 12px; }
.tb-stats strong { display:block; font-size:20px; font-weight:800; }
.tb-stats span { font-size:11.5px; color:var(--tb-gris); font-weight:600; }
.tb-stats > div.alerte { background:#fffbeb; border-color:#fde68a; } .tb-stats > div.alerte strong { color:#b45309; }
.tb-equipe { margin-bottom:12px; }
.tb-equipe-ligne { display:grid; grid-template-columns:30px minmax(0,1fr); gap:10px; align-items:center; margin-bottom:8px; }
.tb-avatar { width:30px; height:30px; border-radius:50%; background:#dbeafe; color:var(--tb-bleu); display:grid; place-items:center; font-weight:800; font-size:12px; }
.tb-alertes { display:flex; flex-direction:column; gap:6px; }
.tb-alerte { font-size:12.5px; padding:8px 10px; border-radius:10px; display:flex; gap:8px; align-items:center; }
.tb-alerte.haut { background:#fef2f2; color:#991b1b; } .tb-alerte.moyen { background:#fffbeb; color:#92400e; } .tb-alerte.ok { background:#ecfdf5; color:#065f46; }
</style>
<style>
.tb .tb-bandeau-droite { width:auto !important; }
.tb .tb-resultat-geant { width:auto !important; min-width:240px; }
@media (max-width:640px){ .tb-bandeau{grid-template-columns:minmax(0,1fr);} .tb-resultat-geant{text-align:left;} }
.tb > * { width:auto; }
</style>
