{{-- Styles communs des pages de paramétrage analytique (axes, sections, règles). Préfixe an-. --}}
<style>
    body { background: #f5f7fb; }
    .an-hero { background: linear-gradient(120deg, #1e3a8a 0%, #1e40af 50%, #2563eb 100%); color: #fff; border-radius: 18px; padding: 22px 26px; display: flex; align-items: center; gap: 20px; flex-wrap: wrap; margin-bottom: 20px; box-shadow: 0 18px 40px -24px rgba(30, 64, 175, .8); position: relative; overflow: hidden; }
    .content-wrapper .an-hero > * { width: auto !important; }
    .an-hero::after { content: ""; position: absolute; right: -50px; bottom: -80px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255, 255, 255, .07); }
    .an-hero-ic { width: 54px; height: 54px; border-radius: 15px; background: rgba(255, 255, 255, .15); display: flex; align-items: center; justify-content: center; font-size: 22px; flex: 0 0 54px; }
    .an-hero-txt { flex: 1 1 360px; min-width: 0; }
    .an-hero h2 { color: #fff; font-size: 20px; font-weight: 800; margin: 0 0 4px; }
    .an-hero p { color: #dbeafe; font-size: 13.5px; margin: 0; }
    .an-hero-actions { display: flex; gap: 10px; flex-wrap: wrap; position: relative; z-index: 1; }
    .an-btn-blanc { background: #fff; color: #1e40af !important; border: 0; border-radius: 12px; padding: 10px 16px; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
    .an-btn-blanc:hover { background: #eff6ff; }
    .an-btn-verre { background: rgba(255, 255, 255, .14); color: #fff !important; border: 1px solid rgba(255, 255, 255, .3); border-radius: 12px; padding: 10px 16px; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
    .an-btn-verre:hover { background: rgba(255, 255, 255, .24); }

    .an-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 20px; }
    .content-wrapper .an-kpis > * { width: auto !important; }
    .an-kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 16px; display: flex; gap: 12px; align-items: center; }
    .an-kpi-ic { width: 40px; height: 40px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 16px; flex: 0 0 40px; }
    .an-kpi-lbl { font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: .05em; }
    .an-kpi-val { font-size: 20px; font-weight: 800; color: #0f172a; line-height: 1.15; }

    .an-carte { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 8px 22px -16px rgba(15, 23, 42, .25); }
    .an-carte-tete { display: flex; align-items: center; gap: 12px; padding: 16px 20px; border-bottom: 1px solid #eef2f7; flex-wrap: wrap; }
    .content-wrapper .an-carte-tete > * { width: auto !important; }
    .an-carte-tete h5 { margin: 0; font-size: 15px; font-weight: 800; color: #0f172a; }
    .an-carte-tete .an-sous { font-size: 12px; color: #64748b; }
    .an-pastille { font-size: 11.5px; font-weight: 800; border-radius: 999px; padding: 3px 10px; background: #eff6ff; color: #1e40af; }

    .an-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13.5px; }
    .an-table thead th { background: #f8fafc; color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; padding: 12px 16px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
    .an-table tbody td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .an-table tbody tr:hover td { background: #f8fbff; }
    .an-table tr.an-groupe td { background: #f1f5ff !important; border-bottom: 1px solid #dbe4ff; padding: 9px 16px; }
    .an-code { font-family: ui-monospace, Menlo, monospace; font-weight: 800; color: #1e40af; background: #eff6ff; border: 1px solid #dbeafe; border-radius: 8px; padding: 3px 8px; font-size: 12.5px; white-space: nowrap; }
    .an-axe { display: inline-flex; align-items: center; gap: 6px; font-weight: 800; font-size: 12px; border-radius: 8px; padding: 4px 10px; color: #fff; white-space: nowrap; }
    .an-type { font-size: 12px; font-weight: 700; color: #475569; background: #f1f5f9; border-radius: 999px; padding: 3px 10px; white-space: nowrap; }
    .an-muet { color: #94a3b8; }
    .an-actions { display: inline-flex; gap: 6px; }
    .an-ico-btn { width: 34px; height: 34px; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #475569; display: inline-flex; align-items: center; justify-content: center; transition: all .15s; }
    .an-ico-btn:hover { border-color: #2563eb; color: #2563eb; background: #eff6ff; }
    .an-ico-btn.rouge:hover { border-color: #dc2626; color: #dc2626; background: #fef2f2; }
    .an-vide { text-align: center; padding: 40px 20px; color: #64748b; }
    .an-vide i { font-size: 32px; color: #cbd5e1; margin-bottom: 10px; display: block; }

    .an-axes-grille { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px; }
    .content-wrapper .an-axes-grille > * { width: auto !important; }
    .an-axe-carte { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px; display: flex; flex-direction: column; gap: 10px; box-shadow: 0 8px 22px -18px rgba(15, 23, 42, .3); border-top: 4px solid var(--an-c, #2563eb); }
    .an-axe-carte h6 { font-size: 16px; font-weight: 800; color: #0f172a; margin: 0; }
    .an-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .an-chip { font-size: 11.5px; font-weight: 700; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 3px 8px; color: #334155; }
</style>
