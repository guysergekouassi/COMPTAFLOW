{{-- Styles des états financiers, communs à l'écran et au PDF (dompdf : pas de variables CSS ni de flex). --}}
<style>
    .bl-zone .bl-table { width: 100%; border-collapse: collapse; font-size: 12px; color: #0f172a; }
    .bl-zone .bl-table th, .bl-zone .bl-table td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; }
    .bl-zone .bl-lib { text-align: left; }
    .bl-zone .bl-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .bl-zone .bl-bande th { color: #fff; font-size: 10.5px; letter-spacing: .06em; text-transform: uppercase; font-weight: 700; padding: 10px; border: none; }
    .bl-zone .bl-bande th.bl-lib { font-size: 13px; letter-spacing: .12em; }
    .bl-zone .bl-bande-actif th { background: #1d4ed8; }
    .bl-zone .bl-bande-passif th { background: #4338ca; }
    .bl-zone .bl-masse td { background: #eef2ff; color: #1e3a8a; font-weight: 800; font-size: 11.5px; text-transform: uppercase; letter-spacing: .03em; border-bottom: 1px solid #c7d2fe; }
    .bl-zone .bl-lettre { display: inline-block; width: 18px; height: 18px; line-height: 18px; text-align: center; border-radius: 5px; background: #1d4ed8; color: #fff; font-size: 10px; margin-right: 6px; }
    .bl-zone .bl-poste td { background: #fff; }
    .bl-zone .bl-poste td.bl-lib { padding-left: 34px; color: #334155; }
    .bl-zone .bl-fort { font-weight: 700; }
    .bl-zone .bl-n1 { color: #64748b; }
    .bl-zone .bl-compte td { font-size: 10.5px; color: #64748b; background: #fcfcfd; padding-top: 4px; padding-bottom: 4px; border-bottom: 1px dashed #e2e8f0; }
    .bl-zone .bl-compte td.bl-lib { padding-left: 52px; }
    .bl-zone .bl-no { display: inline-block; font-family: 'DejaVu Sans Mono', monospace; font-size: 10px; background: #f1f5f9; color: #475569; padding: 1px 5px; border-radius: 4px; margin-right: 4px; }
    .bl-zone .bl-sous-total td { background: #dbeafe; color: #1e3a8a; font-weight: 800; border-bottom: 2px solid #fff; }
    .bl-zone .bl-non-ventile td { background: #fff7ed; color: #9a3412; font-style: italic; }
    .bl-zone .bl-total td { background: #0f172a; color: #fff; font-weight: 800; font-size: 13px; padding: 12px 10px; border: none; }
    .bl-zone .bl-neg { color: #dc2626; }
    .bl-zone .bl-total .bl-neg, .bl-zone .bl-sous-total .bl-neg { color: inherit; }

    /* Synthèse en tête */
    .bl-zone .bl-synthese { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin: 0 -10px 16px -10px; }
    .bl-zone .bl-synthese td { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; vertical-align: top; }
    .bl-zone .bl-synthese .bl-k { font-size: 9.5px; letter-spacing: .08em; text-transform: uppercase; color: #64748b; font-weight: 700; }
    .bl-zone .bl-synthese .bl-v { font-size: 18px; font-weight: 800; margin-top: 4px; white-space: nowrap; }
    .bl-zone .bl-ok { color: #15803d; }
    .bl-zone .bl-ko { color: #dc2626; }

    /* ── Noir et blanc : mêmes tableaux, sans couleur ── */
    .bl-zone.bl-mono .bl-bande-actif th, .bl-zone.bl-mono .bl-bande-passif th { background: #111; }
    .bl-zone.bl-mono .bl-masse td { background: #ececec; color: #000; border-bottom-color: #bbb; }
    .bl-zone.bl-mono .bl-lettre { background: #000; }
    .bl-zone.bl-mono .bl-sous-total td { background: #d9d9d9; color: #000; }
    .bl-zone.bl-mono .bl-total td { background: #000; }
    .bl-zone.bl-mono .bl-non-ventile td { background: #f5f5f5; color: #333; }
    .bl-zone.bl-mono .bl-neg, .bl-zone.bl-mono .bl-ok, .bl-zone.bl-mono .bl-ko { color: #000; }
    .bl-zone.bl-mono .bl-poste td.bl-lib, .bl-zone.bl-mono .bl-n1, .bl-zone.bl-mono .bl-compte td { color: #222; }
    .bl-zone.bl-mono .bl-table { color: #000; }
</style>
