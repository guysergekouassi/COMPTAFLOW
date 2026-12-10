{{-- Styles communs aux pages « Contrôle & audit » et « Tâches & validations » (préfixe gv-). --}}
<style>
    body, .layout-page { background: #f5f7fb !important; }
    .content-wrapper { padding: 1rem 1.5rem 2rem !important; }
    .gv { --bleu: #1e40af; --bleu2: #2563eb; --bord: #e5eaf2; --gris: #64748b; --encre: #0f172a; font-size: 13.5px; color: var(--encre); }
    .gv * { box-sizing: border-box; }
    .content-wrapper .gv-flex > *, .content-wrapper .gv-flex > * > * { width: auto !important; max-width: none !important; }

    /* Onglets */
    .gv-onglets { display: flex; gap: 4px; background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 5px; margin-bottom: 16px; flex-wrap: wrap; box-shadow: 0 6px 20px -16px rgba(15,23,42,.35); }
    .gv-onglets a { display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 10px; font-weight: 700; font-size: 13px; color: #475569; text-decoration: none; }
    .gv-onglets a:hover { background: #f1f5f9; color: var(--encre); }
    .gv-onglets a.on { background: var(--bleu); color: #fff; box-shadow: 0 6px 14px -8px rgba(30,64,175,.8); }
    .gv-onglets .compte { background: #e2e8f0; color: #334155; border-radius: 999px; padding: 1px 8px; font-size: 11px; font-weight: 800; }
    .gv-onglets a.on .compte { background: rgba(255,255,255,.22); color: #fff; }
    .gv-onglets .compte.alerte { background: #fee2e2; color: #b91c1c; }

    .gv-intro { color: var(--gris); font-size: 13px; margin: -4px 0 14px 4px; }

    /* Cartes */
    .gv-carte { background: #fff; border: 1px solid var(--bord); border-radius: 16px; box-shadow: 0 10px 30px -22px rgba(15,23,42,.35); }
    .gv-carte + .gv-carte { margin-top: 14px; }
    .gv-carte-tete { display: flex; align-items: center; gap: 10px; padding: 14px 18px; border-bottom: 1px solid var(--bord); flex-wrap: wrap; }
    .gv-carte-tete h2 { font-size: 14.5px !important; font-weight: 800 !important; margin: 0 !important; line-height: 1.35 !important; height: auto !important; color: var(--encre); }
    .gv-carte-tete small { display: block; margin-top: 2px; }
    .gv h2, .gv h3 { line-height: 1.35 !important; }
    .gv-carte-tete small { color: var(--gris); font-size: 12px; }
    .gv-carte-corps { padding: 16px 18px; }

    /* Chiffres clés */
    .gv-chiffres { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
    .gv-chiffres.trois { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    @media (max-width: 900px) { .gv-chiffres, .gv-chiffres.trois { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .gv-chiffre { background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 12px 16px; display: flex; align-items: center; gap: 12px; text-decoration: none; color: inherit; }
    a.gv-chiffre:hover { border-color: #bfdbfe; box-shadow: 0 6px 18px -14px rgba(30,64,175,.6); }
    .gv-chiffre.on { border-color: var(--bleu2); box-shadow: 0 0 0 2px #dbeafe; }
    .gv-chiffre .ico { width: 38px; height: 38px; border-radius: 11px; display: grid; place-items: center; font-size: 15px; flex: 0 0 38px; }
    .gv-chiffre b { display: block; font-size: 20px; font-weight: 800; line-height: 1.1; }
    .gv-chiffre span { font-size: 12px; color: var(--gris); font-weight: 600; }

    /* Couleurs d'action */
    .c-vert { background: #dcfce7; color: #15803d; } .c-bleu { background: #dbeafe; color: #1d4ed8; }
    .c-rouge { background: #fee2e2; color: #b91c1c; } .c-violet { background: #ede9fe; color: #6d28d9; }
    .c-orange { background: #ffedd5; color: #c2410c; } .c-gris { background: #f1f5f9; color: #475569; }
    .c-jaune { background: #fef3c7; color: #b45309; }

    /* Barre de filtres */
    .gv-filtres { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; padding: 14px 18px; }
    .gv-champ { display: flex; flex-direction: column; gap: 4px; }
    .gv-champ label { font-size: 11px; font-weight: 700; color: var(--gris); text-transform: uppercase; letter-spacing: .04em; margin: 0; }
    .gv-champ input, .gv-champ select, .gv-champ textarea { border: 1px solid #dbe3ee; border-radius: 10px; padding: 7px 10px; font-size: 13px; background: #fff; color: var(--encre); min-height: 36px; }
    .gv-champ input:focus, .gv-champ select:focus, .gv-champ textarea:focus { outline: none; border-color: #93c5fd; box-shadow: 0 0 0 3px #dbeafe; }
    .gv-champ.large { flex: 1 1 220px; }
    .gv-champ.large input { width: 100%; }
    .gv-raccourcis { display: flex; gap: 6px; flex-wrap: wrap; padding: 0 18px 12px; }
    .gv-raccourcis a { font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 999px; background: #f1f5f9; color: #334155; text-decoration: none; }
    .gv-raccourcis a.on { background: #dbeafe; color: var(--bleu); }

    /* Boutons */
    .gv-btn { border: 0; border-radius: 10px; padding: 8px 14px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 7px; text-decoration: none; cursor: pointer; line-height: 1.2; white-space: nowrap; }
    .gv-btn.bleu { background: var(--bleu); color: #fff; } .gv-btn.bleu:hover { background: #1e3a8a; color: #fff; }
    .gv-btn.clair { background: #f1f5f9; color: var(--encre); } .gv-btn.clair:hover { background: #e2e8f0; }
    .gv-btn.vert { background: #16a34a; color: #fff; } .gv-btn.vert:hover { background: #15803d; }
    .gv-btn.rouge { background: #fff; color: #b91c1c; border: 1px solid #fecaca; } .gv-btn.rouge:hover { background: #fef2f2; }
    .gv-btn.petit { padding: 5px 10px; font-size: 12px; border-radius: 8px; }
    .gv-btn.icone { padding: 6px 8px; }

    /* Pastilles */
    .gv-pastille { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 700; padding: 3px 9px; border-radius: 999px; white-space: nowrap; }
    .gv-avatar { width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; font-weight: 800; font-size: 11.5px; color: #fff; background: linear-gradient(135deg, #3b82f6, #1e3a8a); flex: 0 0 32px; }
    .gv-avatar.petit { width: 26px; height: 26px; font-size: 10px; flex-basis: 26px; }

    /* Tableaux */
    .gv-table { width: 100%; border-collapse: collapse; }
    .gv-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--gris); font-weight: 700; text-align: left; padding: 10px 14px; background: #f8fafc; border-bottom: 1px solid var(--bord); white-space: nowrap; }
    .gv-table td { padding: 11px 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .gv-table tr:last-child td { border-bottom: 0; }
    .gv-table .droite { text-align: right; }
    .gv-table .muet { color: var(--gris); font-size: 12px; }
    .gv-defile { overflow-x: auto; }

    /* Détail dépliable */
    .gv-detail summary { list-style: none; cursor: pointer; font-size: 12px; font-weight: 700; color: var(--bleu2); display: inline-flex; align-items: center; gap: 5px; user-select: none; }
    .gv-detail summary::-webkit-details-marker { display: none; }
    .gv-detail summary i { transition: transform .15s; font-size: 10px; }
    .gv-detail[open] summary i { transform: rotate(90deg); }
    .gv-diff { margin-top: 8px; border: 1px solid var(--bord); border-radius: 10px; overflow: hidden; font-size: 12.5px; max-width: 760px; }
    .gv-diff div { display: grid; grid-template-columns: 180px minmax(0, 1fr) 18px minmax(0, 1fr); gap: 8px; padding: 7px 12px; border-bottom: 1px solid #f1f5f9; align-items: start; }
    .gv-diff div:last-child { border-bottom: 0; }
    .gv-diff .ch { color: var(--gris); font-weight: 600; }
    .gv-diff .av { color: #b91c1c; text-decoration: line-through; text-decoration-color: rgba(185,28,28,.35); word-break: break-word; }
    .gv-diff .ap { color: #15803d; font-weight: 600; word-break: break-word; }
    .gv-diff .fl { color: #94a3b8; }
    .gv-diff.contenu div { grid-template-columns: 180px minmax(0, 1fr); }
    .gv-diff.contenu .va { word-break: break-word; }

    /* Vide */
    .gv-vide { text-align: center; padding: 46px 20px; color: var(--gris); }
    .gv-vide i { font-size: 40px; color: #bfdbfe; }
    .gv-vide h3 { font-size: 16px !important; font-weight: 800 !important; color: var(--encre); margin: 12px 0 4px !important; }
    .gv-vide p { margin: 0 auto; max-width: 460px; font-size: 13px; }

    /* Pagination */
    .gv-pages { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 18px; border-top: 1px solid var(--bord); font-size: 12.5px; color: var(--gris); flex-wrap: wrap; }
    .gv-pages .nav { display: flex; gap: 6px; }

    .gv-alerte { border-radius: 12px; padding: 10px 14px; font-size: 13px; margin-bottom: 14px; display: flex; gap: 10px; align-items: center; }
    .gv-alerte.ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .gv-alerte.ko { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    .gv-note { font-size: 12.5px; color: #475569; background: #f8fafc; border: 1px solid var(--bord); border-radius: 12px; padding: 10px 14px; display: flex; gap: 10px; align-items: flex-start; }
    .gv-note i { color: var(--bleu2); margin-top: 2px; }
</style>
