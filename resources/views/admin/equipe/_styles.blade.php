<style>
    body, .layout-page { background:#f5f7fb !important; }
    .content-wrapper { padding: 1rem 1.5rem 1.5rem !important; }
    .eq { --bleu:#1e40af; --bleu2:#2563eb; --bord:#e2e8f0; --gris:#64748b; --encre:#0f172a; color:var(--encre); font-size:13.5px; }
    .eq * { box-sizing:border-box; }
    .eq-carte { background:#fff; border:1px solid var(--bord); border-radius:16px; padding:20px; margin-bottom:16px; box-shadow:0 8px 24px -20px rgba(15,23,42,.35); }
    .eq-tete { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; flex-wrap:wrap; margin-bottom:16px; }
    .eq-tete h2 { font-size:20px !important; font-weight:800 !important; margin:0 0 2px !important; color:var(--encre); }
    .eq-tete p { margin:0; color:var(--gris); }
    .eq-entreprise { display:inline-flex; align-items:center; gap:6px; background:#eff6ff; color:var(--bleu); border-radius:999px; padding:3px 10px; font-weight:700; font-size:12px; }
    .eq-onglets { display:inline-flex; gap:4px; background:#eef2f7; border-radius:12px; padding:4px; }
    .eq-onglets button, .eq-onglets a { border:0; background:transparent; padding:8px 14px; border-radius:9px; font-weight:700; font-size:13px; color:#475569; display:inline-flex; align-items:center; gap:7px; text-decoration:none; white-space:nowrap; }
    .eq-onglets button.on, .eq-onglets a.on { background:#fff; color:var(--bleu); box-shadow:0 1px 3px rgba(15,23,42,.12); }
    .eq-onglets .eq-pastille { background:#dbeafe; color:var(--bleu); border-radius:999px; padding:0 7px; font-size:11px; }
    .eq-alerte { border-radius:12px; padding:11px 14px; margin-bottom:14px; font-weight:600; display:flex; gap:9px; align-items:flex-start; }
    .eq-alerte.ok { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; }
    .eq-alerte.ko { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
    .eq-alerte ul { margin:0; padding-left:18px; }
    .eq-btn { border:1px solid transparent; border-radius:10px; padding:8px 14px; font-weight:700; font-size:13px; display:inline-flex; align-items:center; gap:7px; cursor:pointer; text-decoration:none; line-height:1.2; white-space:nowrap; }
    .eq-btn-bleu { background:var(--bleu); color:#fff; } .eq-btn-bleu:hover { background:#1e3a8a; color:#fff; }
    .eq-btn-clair { background:#fff; color:#334155; border-color:var(--bord); } .eq-btn-clair:hover { border-color:#93c5fd; color:var(--bleu); }
    .eq-btn-rouge { background:#fff; color:#b91c1c; border-color:#fecaca; } .eq-btn-rouge:hover { background:#fef2f2; }
    .eq-btn-vert { background:#fff; color:#047857; border-color:#a7f3d0; } .eq-btn-vert:hover { background:#ecfdf5; }
    .eq-btn-orange { background:#fff; color:#b45309; border-color:#fde68a; } .eq-btn-orange:hover { background:#fffbeb; }
    .eq-btn:disabled { opacity:.5; cursor:not-allowed; }
    .eq-ico { width:34px; height:34px; padding:0; justify-content:center; }
    .eq-recherche { position:relative; flex:1; min-width:200px; max-width:360px; }
    .eq-recherche i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:13px; }
    .eq-recherche input { width:100%; border:1px solid var(--bord); border-radius:10px; padding:8px 12px 8px 34px; font-size:13px; background:#fff; outline:none; }
    .eq-recherche input:focus { border-color:#93c5fd; box-shadow:0 0 0 3px rgba(37,99,235,.12); }
    .eq-avatar { width:38px; height:38px; border-radius:50%; display:grid; place-items:center; font-weight:800; font-size:13px; color:#fff; background:linear-gradient(135deg,#3b82f6,#1e3a8a); flex:0 0 38px; position:relative; }
    .eq-avatar .eq-enligne { position:absolute; right:0; bottom:0; width:10px; height:10px; border-radius:50%; background:#22c55e; border:2px solid #fff; }
    .eq-badge { display:inline-flex; align-items:center; gap:5px; border-radius:999px; padding:3px 9px; font-size:11.5px; font-weight:700; white-space:nowrap; }
    .eq-b-proprietaire { background:#1e40af; color:#fff; }
    .eq-b-administrateur { background:#dbeafe; color:#1e40af; }
    .eq-b-admin_secondaire { background:#e0e7ff; color:#4338ca; }
    .eq-b-collaborateur { background:#f1f5f9; color:#334155; }
    .eq-b-actif { background:#ecfdf5; color:#047857; }
    .eq-b-suspendu { background:#fff7ed; color:#c2410c; }
    .eq-b-desactive { background:#f1f5f9; color:#64748b; }
    .eq-point { width:7px; height:7px; border-radius:50%; background:currentColor; }
    .eq-muted { color:var(--gris); }
    .eq-petit { font-size:12px; }

    /* Grille d'habilitations */
    .eq-grille-outils { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:12px; }
    .eq-grille-compteur { color:var(--gris); font-size:12.5px; margin-left:auto; }
    .eq-grille-compteur b { color:var(--bleu); }
    .eq-groupes { display:grid; grid-template-columns:repeat(auto-fill,minmax(290px,1fr)); gap:12px; }
    .eq-groupe { border:1px solid var(--bord); border-radius:14px; padding:12px 14px; background:#fbfcfe; }
    .eq-groupe header { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px; padding-bottom:8px; border-bottom:1px solid #edf1f7; }
    .eq-groupe h4 { font-size:12px !important; letter-spacing:.05em; text-transform:uppercase; font-weight:800 !important; color:#334155; margin:0 !important; }
    .eq-groupe-tout { white-space:nowrap; flex:0 0 auto; display:inline-flex; align-items:center; gap:6px; font-size:12px; color:var(--gris); cursor:pointer; margin:0; }
    .eq-droit { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:7px 2px; cursor:pointer; margin:0; border-bottom:1px dashed #eef2f7; }
    .eq-droit:last-child { border-bottom:0; }
    .eq-droit-texte { display:flex; flex-direction:column; min-width:0; }
    .eq-droit-nom { font-weight:600; color:var(--encre); font-size:13px; }
    .eq-droit-ouvre { font-size:11.5px; color:#94a3b8; }
    .eq-droit.eq-bloquee { opacity:.45; cursor:not-allowed; }
    .eq-interrupteur { position:relative; width:36px; height:20px; flex:0 0 36px; }
    .eq-interrupteur input { position:absolute; inset:0; opacity:0; margin:0; cursor:inherit; z-index:1; }
    .eq-interrupteur span { position:absolute; inset:0; background:#cbd5e1; border-radius:999px; transition:.15s; }
    .eq-interrupteur span::after { content:""; position:absolute; top:2px; left:2px; width:16px; height:16px; background:#fff; border-radius:50%; transition:.15s; box-shadow:0 1px 2px rgba(0,0,0,.2); }
    .eq-interrupteur input:checked + span { background:var(--bleu2); }
    .eq-interrupteur input:checked + span::after { transform:translateX(16px); }
    .eq-interrupteur input:focus-visible + span { outline:3px solid rgba(37,99,235,.35); outline-offset:2px; }
    .eq-grille-vide { color:var(--gris); text-align:center; padding:16px; margin:0; }
</style>
