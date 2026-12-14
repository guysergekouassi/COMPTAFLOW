<style>
    /* Abonnements & Offres (super admin) — préfixe ab- */
    .ab-page { color: #0f172a; }
    .ab-tete { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; background: #fff; border: 1px solid #e6ebf3; border-radius: 16px; padding: 16px 20px; margin-bottom: 18px; box-shadow: 0 1px 3px rgba(15,23,42,.05); }
    .content-wrapper .ab-tete > * { width: auto !important; max-width: none !important; }
    .content-wrapper .ab-tete > .ab-tete-texte { flex: 1 1 320px; min-width: 0; }
    .ab-tete-texte p { margin: 0; color: #64748b; font-size: 13px; }
    .ab-tete-texte strong { color: #1e40af; }
    .ab-btn { border: 0; border-radius: 10px; padding: 9px 15px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 7px; text-decoration: none; cursor: pointer; line-height: 1.2; white-space: nowrap; }
    .ab-btn.bleu { background: #1e40af; color: #fff; }
    .ab-btn.bleu:hover { background: #1d4ed8; color: #fff; }
    .ab-btn.clair { background: #eef3fd; color: #1e40af; }
    .ab-btn.clair:hover { background: #e0e9fb; }
    .ab-btn.rouge { background: #fef2f2; color: #b91c1c; }
    .ab-btn.rouge:hover { background: #fee2e2; }
    .ab-btn.vert { background: #ecfdf5; color: #047857; }
    .ab-btn.petit { padding: 6px 10px; font-size: 12px; border-radius: 8px; }

    .ab-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
    .ab-kpi { background: #fff; border: 1px solid #e6ebf3; border-radius: 14px; padding: 16px 18px; box-shadow: 0 1px 3px rgba(15,23,42,.05); position: relative; min-width: 0; }
    .ab-kpi .lib { font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #64748b; display: flex; align-items: center; gap: 8px; }
    .ab-kpi .lib i { width: 28px; height: 28px; border-radius: 9px; display: grid; place-items: center; font-size: 13px; background: #eef3fd; color: #1e40af; }
    .ab-kpi .val { font-size: 26px; font-weight: 800; margin-top: 8px; line-height: 1.1; color: #0f172a; }
    .ab-kpi .val small { font-size: 13px; font-weight: 700; color: #64748b; }
    .ab-kpi .sous { font-size: 12px; color: #64748b; margin-top: 6px; line-height: 1.45; }
    .ab-kpi .sous b { color: #0f172a; }
    .ab-kpi.alerte .lib i { background: #fff7ed; color: #c2410c; }
    .ab-kpi.danger .lib i { background: #fef2f2; color: #b91c1c; }
    .ab-kpi.ok .lib i { background: #ecfdf5; color: #047857; }
    .ab-kpi.large { grid-column: span 2; }
    @media (max-width: 1100px) { .ab-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .ab-kpis { grid-template-columns: minmax(0, 1fr); } .ab-kpi.large { grid-column: span 1; } }
    .ab-split { display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap; }
    .content-wrapper .ab-split > * { width: auto !important; }
    .ab-split div { flex: 1 1 120px; background: #f5f7fb; border-radius: 10px; padding: 8px 10px; }
    .ab-split span { display: block; font-size: 11px; color: #64748b; font-weight: 700; }
    .ab-split strong { font-size: 15px; color: #0f172a; }

    .ab-carte { background: #fff; border: 1px solid #e6ebf3; border-radius: 16px; box-shadow: 0 1px 3px rgba(15,23,42,.05); margin-bottom: 18px; overflow: hidden; }
    .ab-carte-tete { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 14px 18px; border-bottom: 1px solid #eef2f7; }
    .content-wrapper .ab-carte-tete > * { width: auto !important; max-width: none !important; }
    .ab-carte-tete h2 { font-size: 15px !important; font-weight: 800 !important; margin: 0 !important; color: #0f172a; }
    .ab-carte-tete p { margin: 0; font-size: 12px; color: #64748b; }
    .ab-carte-tete .ab-droite { margin-left: auto; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }

    .ab-onglets { display: flex; gap: 4px; flex-wrap: wrap; background: #f1f5f9; border-radius: 11px; padding: 4px; }
    .ab-onglets a { padding: 6px 11px; border-radius: 8px; font-size: 12.5px; font-weight: 700; color: #475569; text-decoration: none; white-space: nowrap; }
    .ab-onglets a span { font-size: 11px; background: #e2e8f0; color: #475569; border-radius: 999px; padding: 1px 7px; margin-left: 4px; }
    .ab-onglets a.on { background: #fff; color: #1e40af; box-shadow: 0 1px 3px rgba(15,23,42,.12); }
    .ab-onglets a.on span { background: #dbe6fb; color: #1e40af; }
    .ab-recherche { display: flex; gap: 6px; }
    .ab-recherche input { border: 1px solid #dfe5ee; border-radius: 10px; padding: 7px 11px; font-size: 13px; width: 220px; max-width: 100%; }

    .ab-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .ab-table th { text-align: left; font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #64748b; background: #f8fafc; padding: 10px 14px; border-bottom: 1px solid #e6ebf3; white-space: nowrap; }
    .ab-table td { padding: 11px 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .ab-table tr:hover td { background: #fafcff; }
    .ab-table .nom { font-weight: 700; color: #0f172a; }
    .ab-table .detail { font-size: 11.5px; color: #94a3b8; max-width: 320px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ab-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .ab-table .actions { text-align: right; white-space: nowrap; }
    .ab-table .actions form { display: inline; }
    .ab-vide { text-align: center; color: #94a3b8; padding: 40px 10px !important; }

    .ab-badge { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 700; border-radius: 999px; padding: 3px 10px; white-space: nowrap; }
    .ab-badge.cabinet { background: #eef3fd; color: #1e40af; }
    .ab-badge.entreprise { background: #f0fdf4; color: #15803d; }
    .ab-badge.actif { background: #ecfdf5; color: #047857; }
    .ab-badge.proche { background: #fff7ed; color: #c2410c; }
    .ab-badge.echu, .ab-badge.bloque { background: #fef2f2; color: #b91c1c; }
    .ab-badge.aucun { background: #f1f5f9; color: #64748b; }
    .ab-badge.essai_indetermine { background: #f5f3ff; color: #6d28d9; }
    .ab-badge.essai { background: #ecfeff; color: #0e7490; }
    .ab-kpi.essai .lib i { background: #f5f3ff; color: #6d28d9; }
    .ab-kpis.cinq { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    .ab-kpis.deux { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ab-kpis.deux .ab-kpi.large { grid-column: auto; }
    @media (max-width: 1200px) { .ab-kpis.cinq { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 760px) { .ab-kpis.cinq, .ab-kpis.deux { grid-template-columns: minmax(0, 1fr); } }

    /* Bandeau « essais indéterminés » et modale de bascule */
    .ab-essais { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; background: #f5f3ff; border: 1px solid #ddd6fe; color: #4c1d95; border-radius: 14px; padding: 12px 16px; margin-bottom: 18px; font-size: 13px; }
    .content-wrapper .ab-essais > * { width: auto !important; max-width: none !important; }
    .ab-essais .txt { flex: 1 1 300px; min-width: 0; }
    .ab-essais i.ico { font-size: 18px; color: #6d28d9; }
    .ab-btn.violet { background: #6d28d9; color: #fff; }
    .ab-btn.violet:hover { background: #5b21b6; color: #fff; }
    .ab-bas-outils { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 10px; }
    .content-wrapper .ab-bas-outils > * { width: auto !important; }
    .ab-bas-outils input[type=search] { flex: 1 1 220px; border: 1px solid #dfe5ee; border-radius: 10px; padding: 8px 12px; font-size: 13px; min-width: 0; }
    .ab-bas-liste { border: 1px solid #e6ebf3; border-radius: 12px; max-height: 300px; overflow-y: auto; }
    #abModalBasculer .modal-dialog { max-width: min(980px, calc(100vw - 32px)) !important; width: 100% !important; }
    #abModalBasculer .modal-content { max-width: none !important; width: 100% !important; }
    .ab-modal label.ab-bas-ligne { text-transform: none; letter-spacing: 0; font-size: 13px; font-weight: 500; color: #0f172a; display: flex; margin: 0; }
    .ab-modal label.ab-option { text-transform: none; letter-spacing: 0; font-size: 13px; color: #0f172a; margin: 0; }
    .ab-bas-ligne { display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-bottom: 1px solid #f1f5f9; cursor: pointer; margin: 0; font-size: 13px; }
    .ab-bas-ligne:last-child { border-bottom: 0; }
    .ab-bas-ligne:hover { background: #fafcff; }
    .ab-bas-ligne input { width: 16px; height: 16px; flex: 0 0 auto; }
    .ab-bas-ligne .n { font-weight: 700; color: #0f172a; flex: 1 1 auto; min-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ab-bas-ligne .o { font-size: 11.5px; color: #64748b; white-space: nowrap; }
    .ab-bas-compte { font-size: 12.5px; color: #475569; font-weight: 700; margin-left: auto; }
    .ab-bas-grille { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 14px; }
    @media (max-width: 640px) { .ab-bas-grille { grid-template-columns: minmax(0, 1fr); } }
    .ab-bas-grille label { font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 4px; display: block; }
    .ab-jours { font-size: 11.5px; color: #64748b; display: block; }
    .ab-jours.retard { color: #b91c1c; font-weight: 700; }

    .ab-pied { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; padding: 12px 18px; font-size: 12.5px; color: #64748b; }
    .content-wrapper .ab-pied > * { width: auto !important; }
    .ab-pied nav { margin: 0; }
    .ab-pied .pagination { margin: 0; }

    /* Modales */
    .ab-modal .modal-content { border: 0; border-radius: 18px; box-shadow: 0 30px 80px -20px rgba(15,23,42,.35); }
    .ab-modal .modal-header { border: 0; padding: 20px 24px 6px; }
    .ab-modal .modal-title { font-weight: 800; font-size: 17px; color: #0f172a; }
    .ab-modal .modal-body { padding: 10px 24px 6px; }
    .ab-modal .modal-footer { border: 0; padding: 12px 24px 20px; gap: 8px; }
    .ab-modal label { font-size: 11.5px; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 5px; display: block; }
    .ab-modal .form-control, .ab-modal .form-select { border-radius: 10px; border-color: #dfe5ee; font-size: 14px; }
    .ab-modal .ab-aide { font-size: 12px; color: #64748b; margin-top: 4px; }
    .ab-modal .ab-encart { background: #f5f8ff; border: 1px solid #dbe6fb; border-radius: 12px; padding: 12px 14px; font-size: 13px; color: #1e293b; }
    .ab-modal .ab-encart.alerte { background: #fff7ed; border-color: #fed7aa; color: #9a3412; }

    /* Choix d'offre (partiel partagé avec la création d'entreprise) */
    .ab-choix-periode { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .content-wrapper .ab-choix-periode > * { width: auto !important; }
    .ab-choix-periode label.ab-option { text-transform: none; letter-spacing: 0; font-size: 13px; font-weight: 600; color: #0f172a; border: 1.5px solid #dfe5ee; border-radius: 12px; padding: 10px 12px; cursor: pointer; display: flex; gap: 10px; align-items: flex-start; margin: 0; background: #fff; }
    .ab-choix-periode label.ab-option:has(input:checked) { border-color: #2563eb; background: #f5f8ff; }
    .ab-choix-periode .ab-option b { display: block; font-size: 13.5px; }
    .ab-choix-periode .ab-option small { color: #64748b; font-size: 12px; font-weight: 600; }
    .ab-choix-periode input { margin-top: 3px; }

    /* Catalogue des offres */
    .ab-offres { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 14px; padding: 16px 18px 18px; }
    .ab-offre { border: 1px solid #e6ebf3; border-radius: 14px; padding: 16px; display: flex; flex-direction: column; gap: 8px; background: #fff; min-width: 0; }
    .ab-offre.inactive { opacity: .6; background: #f8fafc; }
    .ab-offre-tete { display: flex; align-items: center; gap: 8px; }
    .content-wrapper .ab-offre-tete > * { width: auto !important; }
    .ab-offre h3 { font-size: 16px !important; font-weight: 800 !important; margin: 0 !important; color: #0f172a; }
    .ab-offre .niveau { margin-left: auto; font-size: 11px; font-weight: 800; color: #64748b; background: #f1f5f9; border-radius: 999px; padding: 2px 8px; }
    .ab-offre .prix { font-size: 22px; font-weight: 800; color: #1e40af; line-height: 1.1; }
    .ab-offre .prix small { font-size: 12px; color: #64748b; font-weight: 700; }
    .ab-offre .annuel { font-size: 12.5px; color: #334155; background: #f5f7fb; border-radius: 9px; padding: 7px 10px; }
    .ab-offre .annuel b { color: #0f172a; }
    .ab-offre ul { list-style: none; padding: 0; margin: 0; font-size: 12.5px; color: #475569; }
    .ab-offre li { padding: 2px 0; }
    .ab-offre li i { color: #2563eb; width: 16px; }
    .ab-offre .desc { font-size: 12.5px; color: #64748b; margin: 0; }
    .ab-offre .bas { margin-top: auto; display: flex; justify-content: space-between; align-items: center; gap: 8px; padding-top: 6px; border-top: 1px solid #f1f5f9; font-size: 12px; color: #64748b; }
    .content-wrapper .ab-offre .bas > * { width: auto !important; }
</style>
