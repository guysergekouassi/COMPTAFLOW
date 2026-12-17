{{-- Compléments des états analytiques (écran et PDF). --}}
<style>
    .text-gradient { background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .ra-zone .ra-t tr.ra-detail td { font-size: 10.5px; color: #64748b; background: #fcfcfd; padding-top: 3px; padding-bottom: 3px; border-bottom: 1px dashed #e2e8f0; }
    .ra-zone .ra-t tr.ra-detail td.ra-g { padding-left: 44px; }
    .ra-page .ra-barre-outils { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 14px 0 16px; }
    .ra-page .ra-seg { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; }
    .ra-page .ra-seg button { border: 0; background: transparent; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; white-space: nowrap; }
    .ra-page .ra-seg button.on { background: #fff; color: #1d4ed8; box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
    .ra-page .ra-carte-page { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
    .ra-page .ra-carte-page > .ra-tete { display: flex; justify-content: space-between; align-items: center; padding: 14px 20px; border-bottom: 1px solid #e2e8f0; gap: 12px; flex-wrap: wrap; }
    .ra-page .ra-carte-page > .ra-tete h3 { margin: 0; font-size: 16px; }
    .ra-page .ra-carte-page > .ra-tete p { margin: 2px 0 0; font-size: 10px; letter-spacing: .08em; text-transform: uppercase; color: #94a3b8; font-weight: 700; }
    .ra-page .ra-defile { overflow-x: auto; }
    .ra-page .ra-dates { display: inline-flex; gap: 6px; align-items: center; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 4px 8px; white-space: nowrap; }
    .ra-page .ra-dates input[type=date], .ra-page .ra-dates select { border: 0; background: #f1f5f9; border-radius: 8px; padding: 5px 8px; font-size: 12px; max-width: 220px; }
    .ra-page .ra-vide { padding: 40px; text-align: center; color: #64748b; }
    .ra-page .ea-onglets { display: flex; flex-wrap: wrap; gap: 6px; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 6px; margin-top: 14px; }
    .ra-page .ea-onglets a { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; font-weight: 700; color: #475569; font-size: 12.5px; text-decoration: none; white-space: nowrap; }
    .ra-page .ea-onglets a i { font-size: 16px; }
    .ra-page .ea-onglets a:hover { background: #f1f5f9; }
    .ra-page .ea-onglets a.on { background: #1d4ed8; color: #fff; }
</style>
