<style>
    body, .layout-page { background: #f5f7fb !important; }
    .content-wrapper { padding: 1rem 1.5rem 1.5rem !important; }
    .rb { --bleu:#1e40af; --bleu2:#2563eb; --bord:#e5eaf2; --gris:#64748b; --texte:#0f172a; --vert:#15803d; --rouge:#b91c1c; --ambre:#b45309; color:var(--texte); font-size:13.5px; }
    .rb .rb-carte { background:#fff; border:1px solid var(--bord); border-radius:16px; box-shadow:0 10px 30px -22px rgba(15,23,42,.35); }
    .rb .rb-carte + .rb-carte { margin-top:16px; }
    .rb .rb-carte-tete { display:flex; align-items:center; gap:12px; padding:16px 20px; border-bottom:1px solid var(--bord); }
    .content-wrapper .rb .rb-carte-tete > * { width:auto !important; }
    .rb .rb-carte-tete h2 { font-size:16px !important; font-weight:800 !important; margin:0 !important; color:var(--texte); }
    .rb .rb-carte-tete small { color:var(--gris); font-size:12.5px; display:block; }
    .rb .rb-ico { width:38px; height:38px; flex:0 0 38px; border-radius:11px; display:grid; place-items:center; background:#e8effc; color:var(--bleu); font-size:16px; }
    .rb .rb-corps { padding:18px 20px; }
    .rb .rb-pastille { display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700; background:#eef2f7; color:#334155; white-space:nowrap; }
    .rb .rb-pastille.bleu { background:#e8effc; color:var(--bleu); }
    .rb .rb-pastille.vert { background:#dcfce7; color:var(--vert); }
    .rb .rb-pastille.rouge { background:#fee2e2; color:var(--rouge); }
    .rb .rb-pastille.ambre { background:#fef3c7; color:var(--ambre); }
    .rb .rb-btn { display:inline-flex; align-items:center; justify-content:center; gap:7px; border:1px solid var(--bord); background:#fff; color:#1e293b; font-weight:700; font-size:13px; padding:8px 14px; border-radius:10px; text-decoration:none; cursor:pointer; white-space:nowrap; }
    .rb .rb-btn:hover { background:#f1f5f9; color:var(--bleu); }
    .rb .rb-btn.primaire { background:var(--bleu2); border-color:var(--bleu2); color:#fff; }
    .rb .rb-btn.primaire:hover { background:var(--bleu); }
    .rb .rb-btn.primaire:disabled { background:#93c5fd; border-color:#93c5fd; cursor:not-allowed; }
    .rb .rb-btn.petit { padding:4px 9px; font-size:12px; border-radius:8px; }
    .rb .rb-btn.danger { color:var(--rouge); }
    .rb .rb-champ label { display:block; font-size:11.5px; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:.03em; margin-bottom:5px; }
    .rb .rb-champ input, .rb .rb-champ select { width:100%; border:1px solid #d7deea; border-radius:10px; padding:8px 11px; font-size:13.5px; background:#fff; color:var(--texte); }
    .rb .rb-champ input:focus, .rb .rb-champ select:focus { outline:none; border-color:var(--bleu2); box-shadow:0 0 0 3px rgba(37,99,235,.15); }
    .rb .rb-aide { color:var(--gris); font-size:12px; margin-top:4px; }
    .rb .rb-alerte { border-radius:12px; padding:10px 14px; font-size:13px; margin-bottom:14px; display:flex; gap:10px; align-items:flex-start; }
    .content-wrapper .rb .rb-alerte > * { width:auto !important; }
    .rb .rb-alerte.ok { background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; }
    .rb .rb-alerte.err { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; }
    .rb .rb-alerte.info { background:#eff6ff; color:#1e3a8a; border:1px solid #bfdbfe; }
    .rb table.rb-table { width:100%; border-collapse:separate; border-spacing:0; }
    .rb .rb-table th { background:#f8fafc; color:#475569; font-size:11px; text-transform:uppercase; letter-spacing:.04em; font-weight:800; padding:9px 12px; border-bottom:1px solid var(--bord); text-align:left; white-space:nowrap; }
    .rb .rb-table td { padding:8px 12px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
    .rb .rb-table .num { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .rb .rb-table tr.rb-section td { background:#f1f5fb; font-weight:800; color:var(--bleu); font-size:12.5px; border-top:1px solid var(--bord); cursor:pointer; user-select:none; }
    .rb .rb-table tr.rb-total td { background:#fafbfd; font-weight:800; border-bottom:1px solid var(--bord); }
    .rb .rb-muted { color:var(--gris); }
    .rb .rb-vide { padding:34px 20px; text-align:center; color:var(--gris); }
</style>
