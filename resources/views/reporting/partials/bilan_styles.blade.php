{{-- Styles des états financiers, communs à l'écran et au PDF (dompdf : pas de variables CSS ni de flex). --}}
<style>
    /* Présentation « tableur » : quadrillage fin, bandeau marine, sous-totaux soulignés. */
    .bl-zone .bl-table { width: 100%; border-collapse: collapse; font-size: 12px; color: #0f172a; border: 1px solid #c7d2e3; }
    .bl-zone .bl-table th, .bl-zone .bl-table td { padding: 6px 10px; border: 1px solid #dbe3ef; }
    .bl-zone .bl-lib { text-align: left; }
    .bl-zone .bl-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .bl-zone .bl-bande th { color: #fff; font-size: 10px; letter-spacing: .06em; text-transform: uppercase; font-weight: 700; padding: 9px 10px; border-color: #1e3a8a; }
    .bl-zone .bl-bande th.bl-lib { font-size: 13px; letter-spacing: .14em; }
    .bl-zone .bl-bande-actif th, .bl-zone .bl-bande-passif th { background: #1e3a8a; }
    .bl-zone .bl-masse td { background: #eef3fb; color: #1e3a8a; font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; }
    .bl-zone .bl-lettre { display: inline-block; min-width: 16px; text-align: center; color: #1e3a8a; font-size: 11px; margin-right: 6px; border-right: 1px solid #b6c4de; padding-right: 6px; }
    .bl-zone .bl-poste td { background: #fff; }
    .bl-zone .bl-poste td.bl-lib { padding-left: 30px; color: #1e293b; }
    .bl-zone .bl-fort { font-weight: 700; }
    .bl-zone .bl-n1 { color: #64748b; }
    .bl-zone .bl-compte td { font-size: 10.5px; color: #64748b; background: #fbfcfe; padding-top: 3px; padding-bottom: 3px; font-style: italic; }
    .bl-zone .bl-compte td.bl-lib { padding-left: 46px; }
    .bl-zone .bl-no { font-style: normal; font-family: 'DejaVu Sans Mono', monospace; font-size: 10px; color: #475569; margin-right: 6px; }
    .bl-zone .bl-sous-total td { background: #dde7f7; color: #1e3a8a; font-weight: 700; border-top: 1.5px solid #1e3a8a; }
    .bl-zone .bl-non-ventile td { background: #fffaf0; color: #9a3412; font-style: italic; }
    .bl-zone .bl-total td { background: #1e3a8a; color: #fff; font-weight: 700; font-size: 12.5px; padding: 10px; border-color: #1e3a8a; border-top: 3px double #fff; }
    .bl-zone .bl-neg { color: #b91c1c; }
    .bl-zone .bl-total .bl-neg, .bl-zone .bl-sous-total .bl-neg { color: inherit; }

    /* Synthèse en tête */
    .bl-zone .bl-synthese { width: 100%; border-collapse: collapse; margin: 0 0 16px 0; border: 1px solid #c7d2e3; }
    .bl-zone .bl-synthese td { background: #fff; border-right: 1px solid #dbe3ef; padding: 10px 14px; vertical-align: top; width: 25%; }
    .bl-zone .bl-synthese td:first-child { border-left: 4px solid #1e3a8a; }
    .bl-zone .bl-synthese .bl-k { font-size: 9.5px; letter-spacing: .08em; text-transform: uppercase; color: #64748b; font-weight: 700; }
    .bl-zone .bl-synthese .bl-v { font-size: 18px; font-weight: 700; margin-top: 3px; white-space: nowrap; color: #0f172a; }
    .bl-zone .bl-ok { color: #15803d !important; }
    .bl-zone .bl-ko { color: #b91c1c !important; }

    /* ── Noir et blanc : le style des états imprimés (quadrillage noir, entêtes grisées) ── */
    .bl-zone.bl-mono, .bl-zone.bl-mono .bl-table { color: #000; font-family: Helvetica, Arial, 'DejaVu Sans', sans-serif; }
    .bl-zone.bl-mono .bl-table { border: 1.5px solid #000; }
    .bl-zone.bl-mono .bl-table th, .bl-zone.bl-mono .bl-table td { border: 1px solid #9a9a9a; color: #000; }
    .bl-zone.bl-mono .bl-bande-actif th, .bl-zone.bl-mono .bl-bande-passif th { background: #e6e6e6; color: #000; border: 1px solid #000; border-bottom: 2px solid #000; }
    .bl-zone.bl-mono .bl-masse td { background: #f2f2f2; color: #000; }
    .bl-zone.bl-mono .bl-lettre { color: #000; border-right-color: #000; }
    .bl-zone.bl-mono .bl-poste td.bl-lib { color: #000; }
    .bl-zone.bl-mono .bl-compte td { background: #fff; color: #444; }
    .bl-zone.bl-mono .bl-no { color: #444; }
    .bl-zone.bl-mono .bl-sous-total td { background: #dcdcdc; color: #000; border-top: 1.5px solid #000; }
    .bl-zone.bl-mono .bl-total td { background: #c8c8c8; color: #000; border: 1px solid #000; border-top: 3px double #000; }
    .bl-zone.bl-mono .bl-non-ventile td { background: #fff; color: #333; }
    .bl-zone.bl-mono .bl-neg, .bl-zone.bl-mono .bl-ok, .bl-zone.bl-mono .bl-ko, .bl-zone.bl-mono .bl-n1 { color: #000 !important; }
    .bl-zone.bl-mono .bl-synthese { border: 1.5px solid #000; }
    .bl-zone.bl-mono .bl-synthese td { border-right: 1px solid #000; }
    .bl-zone.bl-mono .bl-synthese td:first-child { border-left: 1.5px solid #000; }
    .bl-zone.bl-mono .bl-synthese .bl-k, .bl-zone.bl-mono .bl-synthese .bl-v { color: #000; }
</style>
<style>
    /* Compte de résultat SYSCOHADA */
    .bl-zone .cr-table th:first-child { text-align: center; }
    .bl-zone .cr-table td.cr-ref { text-align: center; font-weight: 700; color: #1e3a8a; font-size: 11px; }
    .bl-zone .cr-table td.cr-signe, .bl-zone .cr-table td.cr-note { text-align: center; color: #64748b; font-size: 11px; }
    .bl-zone .cr-table .bl-poste td.bl-lib { padding-left: 14px; }
    .bl-zone .cr-table .bl-compte td.bl-lib { padding-left: 30px; }
    .bl-zone .cr-repere { color: #64748b; font-weight: 700; }
    .bl-zone .cr-table .bl-sous-total td { background: #eef3fb; border-top: 1px solid #b6c4de; }
    .bl-zone .cr-table .bl-sous-total.cr-majeur td { background: #dde7f7; border-top: 1.5px solid #1e3a8a; }
    .bl-zone .cr-table .bl-total td.cr-ref, .bl-zone .cr-table .bl-total td.cr-note { color: #fff; }
    .bl-zone .cr-table .bl-sous-total td.cr-ref { color: #1e3a8a; }
    .bl-zone .cr-alerte { margin: 10px 0 0; font-size: 11px; color: #9a3412; background: #fff7ed; border: 1px solid #fed7aa; padding: 6px 10px; }
    .bl-zone.bl-mono .cr-table td.cr-ref, .bl-zone.bl-mono .cr-repere,
    .bl-zone.bl-mono .cr-table td.cr-signe, .bl-zone.bl-mono .cr-table td.cr-note { color: #000; }
    .bl-zone.bl-mono .cr-table .bl-sous-total td { background: #ececec; border-top: 1px solid #000; color: #000; }
    .bl-zone.bl-mono .cr-table .bl-sous-total.cr-majeur td { background: #dcdcdc; border-top: 1.5px solid #000; }
    .bl-zone.bl-mono .cr-table .bl-total td.cr-ref, .bl-zone.bl-mono .cr-table .bl-total td.cr-note { color: #000; }
    .bl-zone.bl-mono .cr-alerte { color: #000; background: #fff; border-color: #000; }
</style>
