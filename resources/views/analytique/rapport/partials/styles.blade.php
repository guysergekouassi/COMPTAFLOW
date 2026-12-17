{{-- Styles du rapport analytique, communs à l'écran et au PDF (dompdf : tableaux, pas de flex ni de variables CSS). --}}
<style>
    .ra-zone { color: #0f172a; }
    .ra-zone table { border-collapse: collapse; }
    .ra-zone .ra-t { width: 100%; font-size: 12px; }
    .ra-zone .ra-t th, .ra-zone .ra-t td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
    .ra-zone .ra-t th { font-size: 10px; letter-spacing: .05em; text-transform: uppercase; color: #475569; font-weight: 700; background: #f8fafc; text-align: right; }
    .ra-zone .ra-t th.ra-g, .ra-zone .ra-t td.ra-g { text-align: left; }
    .ra-zone .ra-t td { text-align: right; font-variant-numeric: tabular-nums; }
    .ra-zone .ra-t th.ra-sec { background: #fff; color: #0f172a; border-top: 4px solid #94a3b8; }
    .ra-zone .ra-t th.ra-sec small { display: block; color: #94a3b8; font-size: 9px; font-weight: 600; letter-spacing: .04em; }
    .ra-zone .ra-t .ra-nv { color: #94a3b8; font-style: italic; }
    .ra-zone .ra-t .ra-tot { background: #f8fafc; font-weight: 700; }
    .ra-zone .ra-t .ra-cpt { color: #94a3b8; font-size: 10.5px; text-align: left; padding-left: 0; }
    .ra-zone .ra-t tr.ra-groupe td { background: #f1f5f9; color: #475569; font-weight: 700; font-size: 10.5px; letter-spacing: .05em; text-transform: uppercase; text-align: left; }
    .ra-zone .ra-t tr.ra-rub td.ra-g { padding-left: 24px; color: #334155; }
    .ra-zone .ra-t tr.ra-solde td { background: #eef2ff; color: #1d4ed8; font-weight: 700; }
    .ra-zone .ra-t tr.ra-solde td.ra-tot { background: #e0e7ff; }
    .ra-zone .ra-t tr.ra-fin td { background: #0f172a; color: #fff; font-weight: 700; font-size: 13px; padding-top: 11px; padding-bottom: 11px; }
    .ra-zone .ra-t tr.ra-fin td.ra-tot { background: #020617; }
    .ra-zone .ra-neg { color: #dc2626; }
    .ra-zone .ra-pos { color: #15803d; }
    .ra-zone tr.ra-fin .ra-neg { color: #fca5a5; }
    .ra-zone tr.ra-solde .ra-neg { color: #dc2626; }
    .ra-zone .ra-pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-weight: 700; font-size: 10.5px; }
    .ra-zone .ra-pill-p { background: #dcfce7; color: #166534; }
    .ra-zone .ra-pill-n { background: #fee2e2; color: #991b1b; }
    .ra-zone .ra-puce { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; }

    /* Vue B : barres intégrées */
    .ra-zone tr.ra-axe td { background: #f1f5f9; font-weight: 700; border-top: 2px solid #cbd5e1; }
    .ra-zone tr.ra-axe .ra-axe-code { font-size: 9.5px; letter-spacing: .08em; text-transform: uppercase; color: #1d4ed8; display: block; }
    .ra-zone td.ra-indent { padding-left: 28px; }
    .ra-zone .ra-barre { width: 100%; border-collapse: collapse; }
    .ra-zone .ra-barre td { padding: 0; border: 0; height: 14px; }
    .ra-zone .ra-barre td.ra-zero { width: 2px; background: #334155; }
    .ra-zone .ra-b { height: 12px; }
    .ra-zone .ra-b-p { background: #15803d; border-radius: 0 4px 4px 0; }
    .ra-zone .ra-b-n { background: #dc2626; border-radius: 4px 0 0 4px; float: right; }
    .ra-zone .ra-poids { display: inline-block; height: 8px; background: #94a3b8; border-radius: 0 4px 4px 0; vertical-align: middle; margin-left: 8px; }
    .ra-zone .ra-legende { color: #475569; font-size: 11px; padding: 10px 4px 0; }

    /* Vue C : cartes et classement */
    .ra-zone .ra-cartes { width: 100%; border-collapse: separate; border-spacing: 12px; margin: -12px; }
    .ra-zone .ra-carte { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 16px; vertical-align: top; border-top: 5px solid #94a3b8; }
    .ra-zone .ra-carte h4 { margin: 0 0 6px; font-size: 14px; }
    .ra-zone .ra-carte h4 small { color: #94a3b8; font-size: 10px; margin-left: 4px; }
    .ra-zone .ra-carte .ra-gros { font-size: 22px; font-weight: 700; margin: 4px 0; white-space: nowrap; }
    .ra-zone .ra-ligne { width: 100%; font-size: 12px; color: #475569; margin-top: 6px; }
    .ra-zone .ra-ligne td { padding: 2px 0; }
    .ra-zone .ra-ligne td.ra-v { text-align: right; font-weight: 700; color: #0f172a; }
    .ra-zone .ra-pile { width: 100%; border-collapse: separate; border-spacing: 2px 0; margin: 10px -2px 6px; }
    .ra-zone .ra-pile td { height: 10px; padding: 0; }
    .ra-zone .ra-cle { font-size: 10px; color: #475569; }
    .ra-zone .ra-cle span { margin-right: 8px; white-space: nowrap; }
    .ra-zone .ra-bloc { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; }
    .ra-zone .ra-bloc-t { padding: 12px 16px; border-bottom: 1px solid #e2e8f0; }
    .ra-zone .ra-bloc-t h3 { margin: 0; font-size: 15px; }
    .ra-zone .ra-bloc-t p { margin: 2px 0 0; font-size: 10px; letter-spacing: .08em; text-transform: uppercase; color: #94a3b8; font-weight: 700; }
    .ra-zone .ra-rang { width: 100%; font-size: 12px; }
    .ra-zone .ra-rang td { padding: 8px 14px; }
    .ra-zone .ra-piste { background: #f1f5f9; border-radius: 4px; height: 16px; }
    .ra-zone .ra-piste div { height: 16px; border-radius: 0 4px 4px 0; }

    /* ── Noir et blanc ── */
    .ra-zone.ra-mono, .ra-zone.ra-mono .ra-t { color: #000; }
    .ra-zone.ra-mono .ra-t { border: 1.5px solid #000; }
    .ra-zone.ra-mono .ra-t th, .ra-zone.ra-mono .ra-t td { border: 1px solid #9a9a9a; }
    .ra-zone.ra-mono .ra-t th { background: #e6e6e6; color: #000; border: 1px solid #000; border-bottom: 2px solid #000; }
    .ra-zone.ra-mono .ra-t th small { color: #333; }
    .ra-zone.ra-mono .ra-t tr.ra-groupe td { background: #f2f2f2; color: #000; }
    .ra-zone.ra-mono .ra-t tr.ra-rub td.ra-g, .ra-zone.ra-mono .ra-t .ra-cpt, .ra-zone.ra-mono .ra-t .ra-nv { color: #333; }
    .ra-zone.ra-mono .ra-t .ra-tot { background: #f2f2f2; }
    .ra-zone.ra-mono .ra-t tr.ra-detail td { background: #fff; color: #444; }
    .ra-zone.ra-mono .ra-t tr.ra-axe td { background: #e6e6e6; border-top: 1.5px solid #000; }
    .ra-zone.ra-mono .ra-legende { color: #000; }
    .ra-zone.ra-mono .ra-neg, .ra-zone.ra-mono .ra-pos, .ra-zone.ra-mono .ra-t tr.ra-solde td, .ra-zone.ra-mono .ra-t tr.ra-fin .ra-neg { color: #000; }
    .ra-zone.ra-mono .ra-t tr.ra-fin td { color: #000; background: #c8c8c8; border-top: 3px double #000; }
    .ra-zone.ra-mono .ra-t tr.ra-fin .ra-neg { color: #000; }
    .ra-zone.ra-mono .ra-t tr.ra-solde td { background: #dcdcdc; border-top: 1.5px solid #000; }
    .ra-zone.ra-mono .ra-t tr.ra-solde td.ra-tot { background: #d0d0d0; }
    .ra-zone.ra-mono .ra-t tr.ra-fin td.ra-tot { background: #bdbdbd; }
    .ra-zone.ra-mono .ra-t tr.ra-fin td.ra-nv { color: #000; }
    .ra-zone.ra-mono .ra-t th.ra-sec { border-top-color: #000 !important; }
    .ra-zone.ra-mono .ra-pill-p, .ra-zone.ra-mono .ra-pill-n { background: #e5e5e5; color: #000; }
    .ra-zone.ra-mono .ra-b-p { background: #333; }
    .ra-zone.ra-mono .ra-b-n { background: #9ca3af; }
    .ra-zone.ra-mono .ra-carte { border-top-color: #000 !important; }
    .ra-zone.ra-mono .ra-coul { background: #6b7280 !important; }
    .ra-zone.ra-mono .ra-coul-2 { background: #9ca3af !important; }
    .ra-zone.ra-mono .ra-coul-3 { background: #d1d5db !important; }
    .ra-zone.ra-mono .ra-coul-1 { background: #374151 !important; }
    .ra-zone.ra-mono .ra-t tr.ra-axe .ra-axe-code { color: #000; }
</style>
