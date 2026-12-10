{{-- Styles communs à « Mon profil » et « Paramètres » (préfixe cpt-). --}}
<style>
    body, .layout-page { background: #f5f7fb !important; }
    .content-wrapper { padding: 1.25rem 1.75rem 2rem !important; }
    .cpt { --bleu: #1e40af; --bleu2: #2563eb; --bord: #e5eaf2; --gris: #64748b; --encre: #0f172a; color: var(--encre); }

    .cpt-flash { display: flex; gap: 10px; align-items: flex-start; padding: 12px 16px; border-radius: 12px; font-size: 13.5px; margin-bottom: 16px; border: 1px solid; }
    .cpt-flash.ok { background: #f0fdf4; border-color: #bbf7d0; color: #166534; }
    .cpt-flash.ko { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .cpt-flash ul { margin: 4px 0 0; padding-left: 18px; }

    .cpt-grille { display: grid; grid-template-columns: 250px minmax(0, 1fr); gap: 22px; align-items: start; }
    @media (max-width: 992px) { .cpt-grille { grid-template-columns: minmax(0, 1fr); } }

    .cpt-nav { background: #fff; border: 1px solid var(--bord); border-radius: 16px; padding: 10px; position: sticky; top: 90px; box-shadow: 0 6px 20px -16px rgba(15,23,42,.4); }
    .cpt-nav a { display: flex; align-items: center; gap: 11px; padding: 10px 12px; border-radius: 10px; color: #334155; font-weight: 600; font-size: 13.5px; text-decoration: none; }
    .cpt-nav a i { width: 18px; text-align: center; color: #94a3b8; }
    .cpt-nav a:hover { background: #f1f5f9; color: var(--bleu); }
    .cpt-nav a.on { background: #eff6ff; color: var(--bleu); }
    .cpt-nav a.on i { color: var(--bleu2); }
    .cpt-nav hr { margin: 8px 6px; border-color: #eef2f7; opacity: 1; }
    .cpt-nav small { display: block; padding: 4px 12px 2px; font-size: 10.5px; font-weight: 700; color: #94a3b8; letter-spacing: .06em; text-transform: uppercase; }

    .cpt-carte { background: #fff; border: 1px solid var(--bord); border-radius: 16px; padding: 22px 24px; box-shadow: 0 6px 20px -16px rgba(15,23,42,.4); margin-bottom: 18px; }
    .cpt-carte-tete { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 18px; }
    .cpt-carte-tete .ico { width: 40px; height: 40px; flex: 0 0 40px; border-radius: 11px; display: grid; place-items: center; background: #eff6ff; color: var(--bleu2); font-size: 16px; }
    .cpt-carte-tete h2 { font-size: 16.5px !important; font-weight: 800 !important; margin: 0 !important; color: var(--encre) !important; }
    .cpt-carte-tete p { margin: 2px 0 0 !important; font-size: 13px; color: var(--gris); }
    .cpt-carte-tete > div:last-child { min-width: 0; padding-top: 1px; }
    .cpt-sous-titre { font-size: 11px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; color: #94a3b8; margin: 18px 0 10px; }

    .cpt-champs { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 18px; }
    .cpt-champs .large { grid-column: 1 / -1; }
    @media (max-width: 720px) { .cpt-champs { grid-template-columns: minmax(0, 1fr); } }
    .cpt label { display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 5px; }
    .cpt input[type=text], .cpt input[type=email], .cpt input[type=password], .cpt input[type=number], .cpt select {
        width: 100%; border: 1px solid #dbe3ef; border-radius: 10px; padding: 9px 12px; font-size: 13.5px; background: #fbfcfe; color: var(--encre); outline: none;
    }
    .cpt input:focus, .cpt select:focus { border-color: #93c5fd; background: #fff; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
    .cpt input[readonly] { background: #f1f5f9; color: var(--gris); }
    .cpt .aide { font-size: 11.5px; color: #94a3b8; margin-top: 4px; }

    .cpt-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; padding-top: 16px; border-top: 1px solid #eef2f7; }
    .cpt-btn { display: inline-flex; align-items: center; gap: 8px; border: 1px solid transparent; border-radius: 10px; padding: 9px 16px; font-size: 13.5px; font-weight: 700; cursor: pointer; text-decoration: none; }
    .cpt-btn.primaire { background: var(--bleu2); color: #fff; }
    .cpt-btn.primaire:hover { background: var(--bleu); color: #fff; }
    .cpt-btn.secondaire { background: #fff; border-color: #dbe3ef; color: #334155; }
    .cpt-btn.secondaire:hover { border-color: var(--bleu2); color: var(--bleu); }
    .cpt-btn.danger { background: #fff; border-color: #fecaca; color: #b91c1c; }
    .cpt-btn.danger:hover { background: #fef2f2; }
    .cpt-btn:disabled { opacity: .55; cursor: not-allowed; }

    .cpt-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .cpt-badge.vert { background: #dcfce7; color: #166534; }
    .cpt-badge.gris { background: #f1f5f9; color: #475569; }
    .cpt-badge.rouge { background: #fee2e2; color: #991b1b; }
    .cpt-badge.bleu { background: #eff6ff; color: var(--bleu); }

    .cpt-lignes { border: 1px solid #eef2f7; border-radius: 12px; overflow: hidden; }
    .cpt-ligne { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 12px; padding: 11px 14px; font-size: 13.5px; border-bottom: 1px solid #eef2f7; }
    .cpt-ligne:last-child { border-bottom: 0; }
    .cpt-ligne:nth-child(odd) { background: #fbfcfe; }
    .cpt-ligne > span:first-child { color: var(--gris); font-weight: 600; }
    .cpt-ligne > span:last-child { color: var(--encre); font-weight: 600; min-width: 0; overflow-wrap: anywhere; }
    @media (max-width: 720px) { .cpt-ligne { grid-template-columns: minmax(0, 1fr); gap: 2px; } }

    .cpt-mention { display: flex; align-items: center; gap: 10px; padding: 11px 14px; border-radius: 12px; background: #f8fbff; border: 1px solid #dbeafe; color: #1e3a8a; font-size: 13px; }
    .cpt-mention i { color: var(--bleu2); }
    .cpt-vide { text-align: center; padding: 26px 16px; color: var(--gris); font-size: 13.5px; border: 1px dashed #dbe3ef; border-radius: 12px; background: #fbfcfe; }
    .cpt-vide i { display: block; font-size: 26px; color: #bfdbfe; margin-bottom: 8px; }
</style>
