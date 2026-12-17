{{-- Styles communs aux pages Importation / Exportation de données (préfixe ie-). --}}
<style>
    body { background: #f5f7fb; }
    .ie-page { color: #0f172a; }
    .ie-hero { background: linear-gradient(120deg, #1e3a8a 0%, #1e40af 45%, #2563eb 100%); border-radius: 18px; padding: 26px 30px; color: #fff; display: flex; align-items: center; gap: 24px; flex-wrap: wrap; box-shadow: 0 18px 40px -22px rgba(30, 64, 175, .7); margin-bottom: 22px; position: relative; overflow: hidden; }
    .content-wrapper .ie-hero > * { width: auto !important; }
    .ie-hero::after { content: ""; position: absolute; right: -60px; top: -60px; width: 240px; height: 240px; border-radius: 50%; background: rgba(255, 255, 255, .07); }
    .ie-hero-ic { width: 58px; height: 58px; border-radius: 16px; background: rgba(255, 255, 255, .14); display: flex; align-items: center; justify-content: center; font-size: 24px; flex: 0 0 58px; }
    .ie-hero-txt { flex: 1 1 380px; min-width: 0; }
    .ie-hero h2 { color: #fff; font-size: 22px; font-weight: 800; margin: 0 0 4px; }
    .ie-hero p { color: #dbeafe; margin: 0; font-size: 14px; }
    .ie-hero-actions { display: flex; gap: 10px; flex-wrap: wrap; position: relative; z-index: 1; }
    .ie-btn-blanc { background: #fff; color: #1e40af; border: 0; border-radius: 12px; padding: 10px 16px; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
    .ie-btn-blanc:hover { background: #eff6ff; color: #1e3a8a; }
    .ie-btn-verre { background: rgba(255, 255, 255, .14); color: #fff; border: 1px solid rgba(255, 255, 255, .3); border-radius: 12px; padding: 10px 16px; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
    .ie-btn-verre:hover { background: rgba(255, 255, 255, .24); color: #fff; }

    .ie-etapes { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 22px; }
    .content-wrapper .ie-etapes > * { width: auto !important; }
    .ie-etape { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 12px 14px; display: flex; gap: 12px; align-items: center; }
    .ie-etape b { width: 30px; height: 30px; border-radius: 50%; background: #eff6ff; color: #1d4ed8; display: flex; align-items: center; justify-content: center; font-size: 13px; flex: 0 0 30px; }
    .ie-etape span { font-size: 12.5px; color: #334155; font-weight: 600; line-height: 1.3; }
    .ie-etape small { display: block; color: #64748b; font-weight: 500; }
    @media (max-width: 992px) { .ie-etapes { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

    .ie-onglets { display: inline-flex; background: #e8edf5; border-radius: 14px; padding: 4px; gap: 4px; margin-bottom: 20px; flex-wrap: wrap; }
    .content-wrapper .ie-onglets { width: auto !important; }
    .ie-onglets .nav-link { border: 0; border-radius: 10px; padding: 10px 18px; font-weight: 700; font-size: 13.5px; color: #475569; background: transparent; }
    .ie-onglets .nav-link.active { background: #fff; color: #1e40af; box-shadow: 0 2px 8px -2px rgba(15, 23, 42, .15); }
    .ie-onglets .nav-link .ie-compte { font-size: 11px; background: #dbeafe; color: #1e40af; border-radius: 999px; padding: 1px 8px; margin-left: 6px; }

    .ie-grille { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
    .content-wrapper .ie-grille > * { width: auto !important; }
    @media (max-width: 992px) { .ie-grille { grid-template-columns: minmax(0, 1fr); } }
    .ie-carte { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px 22px; box-shadow: 0 8px 22px -16px rgba(15, 23, 42, .25); display: flex; flex-direction: column; }
    .ie-carte-tete { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
    .ie-ic { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex: 0 0 42px; }
    .ie-ic.bleu { background: #eff6ff; color: #1d4ed8; }
    .ie-ic.indigo { background: #eef2ff; color: #4338ca; }
    .ie-ic.vert { background: #ecfdf5; color: #047857; }
    .ie-ic.ambre { background: #fffbeb; color: #b45309; }
    .ie-carte h5 { font-size: 16px; font-weight: 800; margin: 0; color: #0f172a; }
    .ie-carte .ie-sous { font-size: 12px; color: #64748b; margin: 0; }
    .ie-carte p.ie-desc { font-size: 13px; color: #475569; margin: 6px 0 12px; }
    .ie-cols { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .ie-col { font-size: 11.5px; font-weight: 700; padding: 4px 9px; border-radius: 8px; background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; }
    .ie-col.req { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }
    .ie-col.auto { background: #f8fafc; color: #64748b; border-style: dashed; }
    .ie-ligne { display: grid; grid-template-columns: minmax(0, 1fr) 170px; gap: 10px; margin-top: auto; }
    .content-wrapper .ie-ligne > * { width: auto !important; }
    @media (max-width: 576px) { .ie-ligne { grid-template-columns: minmax(0, 1fr); } }
    .ie-label { font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: .05em; margin-bottom: 4px; display: block; }
    .ie-page .form-control, .ie-page .form-select { border-radius: 10px; border-color: #dbe2ea; min-height: 42px; font-size: 13.5px; }
    .ie-btn { border: 0; border-radius: 11px; padding: 11px 16px; font-weight: 700; font-size: 13.5px; color: #fff; background: #1e40af; display: inline-flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 12px; }
    .ie-btn:hover { background: #1e3a8a; color: #fff; }
    .ie-lien { font-size: 12.5px; font-weight: 700; color: #1d4ed8; text-decoration: none; }
    .ie-lien:hover { text-decoration: underline; }

    .ie-panneau { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; box-shadow: 0 8px 22px -16px rgba(15, 23, 42, .25); display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); }
    .content-wrapper .ie-panneau > * { width: auto !important; }
    @media (max-width: 992px) { .ie-panneau { grid-template-columns: minmax(0, 1fr); } }
    .ie-panneau-g { padding: 24px 26px; border-right: 1px solid #eef2f7; }
    .ie-panneau-d { padding: 24px 26px; background: #f8fafc; border-radius: 0 18px 18px 0; }
    .ie-panneau h4 { font-size: 15px; font-weight: 800; margin: 0 0 14px; color: #0f172a; display: flex; align-items: center; gap: 10px; }
    .ie-panneau h4 .ie-num { width: 26px; height: 26px; border-radius: 50%; background: #1e40af; color: #fff; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; }
    .ie-encart { border-radius: 14px; padding: 14px 16px; font-size: 13px; margin-bottom: 12px; }
    .ie-encart.bleu { background: #eff6ff; color: #1e3a8a; border: 1px solid #dbeafe; }
    .ie-encart.ambre { background: #fffbeb; color: #78350f; border: 1px solid #fde68a; }
    .ie-encart.gris { background: #f8fafc; color: #334155; border: 1px solid #e2e8f0; }
    .ie-encart strong.ie-t { display: block; font-size: 13px; margin-bottom: 4px; }
    .ie-tableau { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 12px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; }
    .ie-tableau th { background: #1e40af; color: #fff; font-weight: 700; padding: 7px 8px; white-space: nowrap; text-align: left; }
    .ie-tableau td { padding: 6px 8px; border-top: 1px solid #eef2f7; white-space: nowrap; }
    .ie-tableau tr.ie-ana td { background: #fffbeb; color: #92400e; }

    .ie-formats { display: grid; gap: 10px; }
    .ie-format { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 2px solid #e2e8f0; border-radius: 14px; background: #fff; cursor: pointer; margin: 0; transition: border-color .15s, background .15s; }
    .ie-format:hover { border-color: #bfdbfe; }
    .ie-format input { display: none; }
    .ie-format.on { border-color: #2563eb; background: #eff6ff; }
    .ie-format b { display: block; font-size: 14px; color: #0f172a; }
    .ie-format small { color: #64748b; font-size: 12px; }
    .ie-radio-ligne { display: flex; gap: 10px; flex-wrap: wrap; }
    .ie-radio { display: flex; align-items: flex-start; gap: 8px; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; cursor: pointer; flex: 1 1 200px; margin: 0; }
    .ie-radio input { margin-top: 3px; }
    .ie-radio b { font-size: 13px; display: block; }
    .ie-radio small { color: #64748b; font-size: 12px; }
</style>
