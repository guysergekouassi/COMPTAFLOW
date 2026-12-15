<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')
@include('reporting.liasse.styles')

@php
    $smt = $regime === 'smt';
    $resultat = $smt ? $d['smt']['resultat']['KZC'] : $d['cr']['XI']['montant'];
    $totalBilan = $smt ? $d['smt']['actif']['GZ'][2] : $d['bilan']['actif']['BZ']['net'];
    $synthese = \App\Services\Liasse\ControlesLiasse::synthese($d['controles']);
    $inclus = collect($d['pages'])->where('inclus', true);
@endphp

<style>
    body, .layout-page { background: #e9edf3 !important; }
    .content-wrapper { padding: 0 !important; justify-content: flex-start !important; min-height: 0 !important; }
    .lq-barre { position: relative; z-index: 30; background: #fff; border-bottom: 1px solid #dfe5ee; padding: 10px 22px; display: flex; flex-wrap: wrap; align-items: center; gap: 12px; box-shadow: 0 4px 14px -10px rgba(15,23,42,.4); }
    .lq-barre h1 { font-size: 17px !important; font-weight: 800 !important; margin: 0 !important; color: #0f172a; }
    .lq-barre .sous { font-size: 12px; color: #64748b; }
    .content-wrapper .lq-barre > *, .content-wrapper .lq-barre > * > * { width: auto !important; max-width: none !important; flex: 0 0 auto; margin-top: 0 !important; margin-bottom: 0 !important; }
    .content-wrapper .lq-barre > .lq-titre { flex: 1 1 260px; min-width: 0; }
    .lq-regimes { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; }
    .lq-regimes a { padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; text-decoration: none; }
    .lq-regimes a.on { background: #fff; color: #00602b; box-shadow: 0 1px 3px rgba(15,23,42,.12); }
    .lq-chip { font-size: 12px; font-weight: 700; padding: 5px 10px; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; white-space: nowrap; }
    .lq-chip.ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .lq-chip.ko { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .lq-droite { margin-left: auto; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .lq-seg { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; }
    .lq-seg button { border: 0; background: transparent; padding: 6px 11px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; }
    .lq-seg button.on { background: #fff; color: #0f172a; box-shadow: 0 1px 3px rgba(15,23,42,.12); }
    .lq-btn { border: 0; border-radius: 10px; padding: 8px 14px; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; }
    .lq-btn.vert { background: #00602b; color: #fff; }
    .lq-btn.clair { background: #f1f5f9; color: #0f172a; }

    /* Défilement : la liasse a sa propre zone défilante, avec une barre toujours visible
       (la barre de la page est masquée dans l'application). La zone a la hauteur de l'écran sous la barre du
       haut : quand on fait défiler la feuille, la page remonte d'abord (les en-têtes sortent de l'écran), puis
       la feuille défile. --vh100 tient compte de l'échelle d'affichage de l'application. */
    .lq-corps { display: grid; grid-template-columns: 290px minmax(0, 1fr); gap: 0; height: calc(var(--vh100, 100vh) - 70px); min-height: 420px; }
    body:not(:has(.navbar-horizontal)) .lq-corps { height: var(--vh100, 100vh); }
    @media (max-width: 1100px) { .lq-corps { grid-template-columns: minmax(0, 1fr); } .lq-nav { display: none !important; } }
    /* Pas de hauteur minimale pleine page : elle laissait un fond clair vide sous les feuilles. */
    html body .content-wrapper { min-height: 0 !important; }
    /* En-tête replié : il ne reste que le titre et le bouton pour le ré-afficher. */
    .lq-replier { border: 1px solid #cbd5e1; background: #fff; color: #334155; border-radius: 8px; padding: 5px 10px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
    .lq-replier:hover { background: #f1f5f9; }
    body.lq-entete-masque .global-header-minimal { display: none !important; }
    body.lq-entete-masque .lq-barre { padding-top: 6px; padding-bottom: 6px; }
    body.lq-entete-masque .lq-barre > *:not(.lq-titre):not(.lq-replier) { display: none !important; }
    body.lq-entete-masque .lq-barre .sous { display: none; }
    body.lq-entete-masque .lq-replier { margin-left: auto; }
    body.lq-entete-masque .lq-barre h1 { font-size: 14px !important; }
    #lqZone { height: 100%; overflow-y: scroll; overflow-x: auto; scrollbar-width: auto; scrollbar-color: #94a3b8 #e2e8f0; }
    #lqZone::-webkit-scrollbar { width: 14px; height: 14px; }
    #lqZone::-webkit-scrollbar-track { background: #e2e8f0; }
    #lqZone::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 7px; border: 3px solid #e2e8f0; }
    #lqZone::-webkit-scrollbar-thumb:hover { background: #64748b; }
    /* Volet de navigation (comme celui de Word) : recherche d'une page, d'un titre ou d'un mot. */
    .lq-nav { height: 100%; min-height: 0; display: flex; flex-direction: column; background: #f8fafc; border-right: 1px solid #dfe5ee; }
    .lq-nav-tete { padding: 14px 14px 8px; border-bottom: 1px solid #e2e8f0; }
    .lq-nav-tete h3 { font-size: 11px !important; letter-spacing: .1em; text-transform: uppercase; color: #64748b; font-weight: 800 !important; margin: 0 0 8px !important; }
    .lq-recherche { position: relative; }
    .lq-recherche input { width: 100%; border: 1px solid #cbd5e1; border-radius: 9px; padding: 7px 30px 7px 30px; font-size: 13px; background: #fff; }
    .lq-recherche input:focus { outline: 2px solid #00602b33; border-color: #00602b; }
    .lq-recherche .fa-search { position: absolute; left: 10px; top: 10px; color: #94a3b8; font-size: 12px; }
    .lq-recherche .efface { position: absolute; right: 6px; top: 5px; border: 0; background: transparent; color: #94a3b8; font-size: 15px; display: none; }
    .lq-nav-res { display: flex; align-items: center; gap: 6px; font-size: 11.5px; color: #475569; margin-top: 6px; min-height: 22px; }
    .lq-nav-res button { border: 1px solid #cbd5e1; background: #fff; border-radius: 6px; padding: 0 7px; font-size: 12px; line-height: 20px; }
    .lq-nav-liste { flex: 1; overflow-y: auto; padding: 8px 8px 14px; scrollbar-width: thin; }
    .lq-nav-liste a { display: grid; grid-template-columns: 30px minmax(0,1fr); gap: 6px; align-items: center; padding: 5px 8px; border-radius: 8px; color: #0f172a; text-decoration: none; font-size: 12.5px; }
    .lq-nav-liste a:hover, .lq-nav-liste a.actif { background: #fff; box-shadow: 0 1px 3px rgba(15,23,42,.1); }
    .lq-nav-liste a.actif { box-shadow: inset 3px 0 0 #00602b, 0 1px 3px rgba(15,23,42,.1); }
    .lq-nav-liste a .n { font-weight: 800; color: #00602b; font-size: 11px; text-align: center; }
    .lq-nav-liste a.saute { color: #94a3b8; }
    .lq-nav-liste a.saute .n { color: #cbd5e1; }
    .lq-nav-liste a .occ { display: block; font-size: 11px; color: #b45309; }
    .lq-nav-liste a[hidden] { display: none; }
    .lq-nav-vide { font-size: 12px; color: #64748b; padding: 10px; }
    ::highlight(lq-recherche) { background: #fde047; color: #000; }
    ::highlight(lq-courant) { background: #f97316; color: #000; }

    .lq-feuilles { padding: 22px 22px 60px; display: flex; flex-direction: column; align-items: center; gap: 26px; min-width: 0; }
    .lq-bloc { width: 210mm; max-width: 100%; }
    .lq-bloc-tete { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; font-size: 12.5px; color: #334155; font-weight: 700; }
    .lq-bloc-tete .num { background: #00602b; color: #fff; border-radius: 6px; padding: 2px 8px; font-size: 11px; }
    .lq-bloc-tete .num.saute { background: #94a3b8; }
    .lq-bloc-tete a { margin-left: auto; font-size: 12px; color: #00602b; text-decoration: none; }
    .lq-bloc .lf-feuille { box-shadow: 0 10px 30px -12px rgba(15,23,42,.35); }
    .lq-defile { overflow-x: auto; }
    .lq-bloc.saute .lf-feuille { opacity: .45; }
    .lq-depot { background: #fff; border: 2px dashed #94a3b8; border-radius: 14px; padding: 34px 28px; text-align: center; color: #334155; }
    .lq-depot.survol { border-color: #00602b; background: #f0fdf4; }
    .lq-depot i.grand { font-size: 40px; color: #00602b; }
    .lq-depot h4 { font-size: 16px !important; font-weight: 800 !important; margin: 10px 0 4px !important; }
    .lq-depot p { font-size: 12.5px; color: #64748b; margin: 0 0 14px; }
    .lq-depot.plein { border-style: solid; border-color: #a7f3d0; background: #f0fdf4; text-align: left; display: flex; gap: 16px; align-items: center; }
    .lq-depot.plein .fic { font-weight: 800; color: #0f172a; }
    .lq-depot.plein .actions { margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; }
    /* Volet des saisies : onglets, contenu défilant, boutons toujours visibles. */
    .lq-volet { --bs-offcanvas-width: 660px; }
    .lq-volet.large { --bs-offcanvas-width: min(940px, var(--vw100, 100vw)); }
    .lq-fiche-volet { display: flex; flex-direction: column; gap: 12px; }
    .lq-fiche-volet .lf-feuille { zoom: var(--zf, 1); box-shadow: 0 4px 16px -8px rgba(15,23,42,.4); border: 1px solid #e2e8f0; }
    .lq-volet-form { display: flex; flex-direction: column; height: 100%; }
    .lq-volet .offcanvas-header { border-bottom: 1px solid #eef2f7; align-items: flex-start; }
    .lq-volet .offcanvas-title { font-weight: 800; font-size: 16px; }
    .lq-volet .offcanvas-header small { color: #64748b; font-size: 12px; }
    .lq-onglets { display: flex; flex-wrap: wrap; gap: 4px; padding: 8px 14px; border-bottom: 1px solid #eef2f7; list-style: none; margin: 0; }
    .lq-onglets button { border: 0; background: #f1f5f9; color: #475569; border-radius: 8px; padding: 6px 11px; font-size: 12.5px; font-weight: 700; }
    .lq-onglets button.active { background: #00602b; color: #fff; }
    .lq-volet .offcanvas-body { flex: 1; overflow-y: auto; scrollbar-width: auto; padding: 14px 18px; }
    .lq-volet .offcanvas-body::-webkit-scrollbar { width: 10px; }
    .lq-volet .offcanvas-body::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 5px; }
    .lq-volet label { font-size: 11.5px; font-weight: 700; color: #334155; margin: 6px 0 3px; display: block; }
    .lq-volet-pied { display: flex; justify-content: flex-end; gap: 8px; padding: 10px 18px; border-top: 1px solid #eef2f7; background: #fff; }
    .lq-aide { font-size: 12px; color: #64748b; margin: 0 0 10px; }
    .lq-modes { display: flex; flex-direction: column; gap: 2px; background: #f8fafc; border-radius: 10px; padding: 6px 12px; margin-bottom: 8px; }
    .lq-modes label { font-weight: 600 !important; display: flex !important; gap: 8px; align-items: center; margin: 2px 0 !important; }
    .lq-coches.auto { opacity: .6; }
    .lq-coche { display: grid !important; grid-template-columns: 18px 46px minmax(0, 1fr) 12px; gap: 6px; align-items: center; font-weight: 500 !important; margin: 0 !important; padding: 3px 4px; border-radius: 6px; cursor: pointer; }
    .lq-coche:hover { background: #f1f5f9; }
    .lq-coche b { color: #00602b; font-size: 11.5px; }
    .lq-coche span { font-size: 11.5px; color: #334155; }
    .lq-pastille { color: #16a34a; font-style: normal; font-size: 10px; }
    .lq-lien { border: 0; background: none; color: #2563eb; font-size: 11.5px; padding: 0; font-weight: 600; }
    .lq-grille { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 4px 14px; }
    .lq-tab { width: 100%; border-collapse: collapse; font-size: 12px; margin: 4px 0 6px; }
    .lq-tab th { font-size: 11px; color: #475569; font-weight: 700; padding: 3px 4px; text-align: left; }
    .lq-tab td { padding: 2px 3px; }
    .lq-sous { font-size: 12px; font-weight: 800; color: #1e3a8a; margin: 12px 0 4px; }
    .lq-com { margin: 10px 0; }
    .lq-com-tete { display: flex; align-items: center; gap: 8px; }
    .lq-com-tete label { margin: 0; flex: 1; }
    .lq-com-tete .lq-btn { padding: 4px 10px; font-size: 11.5px; }
    .lq-com-msg { font-size: 11.5px; color: #b45309; min-height: 0; }
    .lq-com textarea.propose { background: #fffbeb; border-color: #f59e0b; }
    .lq-menu { position: relative; }
    .lq-menu .dropdown-menu { font-size: 13px; }
    .lf-m { table-layout: fixed; }

    /* Zones à renseigner sur les feuilles (écran seulement : le PDF n'a que le texte). */
    .lf-ed { display: inline-block; min-width: 100%; min-height: 1.1em; outline: none; cursor: text; border-radius: 1px; vertical-align: top; white-space: pre-wrap; }
    .lf-ed:empty { background: #fff4c2; box-shadow: inset 0 0 0 0.15mm #f2c94c; }
    .lf-ed:empty::before { content: attr(data-vide); color: #9ca3af; font-weight: normal; }
    .lf-ed:hover { background: #e8f0fe; box-shadow: inset 0 0 0 0.2mm #2563eb88; }
    .lf-ed:focus { background: #fff; box-shadow: inset 0 0 0 0.3mm #2563eb; }
    .lf-ed.err { background: #fee2e2; box-shadow: inset 0 0 0 0.3mm #dc2626; }
    .lf-ident .lf-ed, .lf-m .lf-ed, .lf-couv-val .lf-ed { white-space: nowrap; }
    .lf-case { cursor: pointer; }
    .lf-case:hover { background: #dbeafe !important; }
    .lf-choix { position: absolute; z-index: 20; font-size: 12px; }
    .lq-chip-ctl { cursor: pointer; }

    /* Lecture plein écran. L'échelle de l'application est annulée (comme l'aperçu des documents) :
       la page est dimensionnée en pixels réels de l'écran. */
    .lq-bloc-actions { margin-left: auto; display: inline-flex; align-items: center; gap: 12px; }
    .lq-bloc-actions a { margin-left: 0 !important; }
    .lq-voir { border: 1px solid #bbf7d0; background: #f0fdf4; color: #00602b; font-size: 12px; font-weight: 700; border-radius: 7px; padding: 2px 9px; }
    .lq-voir:hover { background: #00602b; border-color: #00602b; color: #fff; }
    .lq-vue { position: fixed; inset: 0; z-index: 1075; zoom: calc(1 / var(--echelle-app, 1)); width: 100vw; height: 100vh; display: flex; flex-direction: column; background: #525659; }
    .lq-vue[hidden] { display: none; }
    .lq-vue-barre { flex: 0 0 auto; display: flex; align-items: center; gap: 14px; padding: 7px 14px; background: #0f172a; color: #e2e8f0; font-size: 13px; }
    .lq-vue-titre { flex: 1 1 auto; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 700; color: #fff; }
    .lq-vue-titre .num { background: #00602b; border-radius: 6px; padding: 1px 8px; font-size: 11.5px; margin-right: 4px; }
    .lq-vue-groupe { display: inline-flex; align-items: center; gap: 4px; background: rgba(255,255,255,.08); border-radius: 9px; padding: 3px; }
    .lq-vue-groupe button { border: 0; background: transparent; color: #fff; min-width: 30px; height: 28px; border-radius: 7px; font-size: 13px; }
    .lq-vue-groupe button:hover:not(:disabled) { background: rgba(255,255,255,.16); }
    .lq-vue-groupe button:disabled { opacity: .35; }
    .lq-vue-page { min-width: 92px; text-align: center; font-variant-numeric: tabular-nums; font-weight: 700; }
    .lq-vue-pct { min-width: 64px !important; font-weight: 700; font-variant-numeric: tabular-nums; }
    .lq-vue-pdf { color: #e2e8f0; text-decoration: none; font-weight: 700; padding: 4px 10px; border-radius: 8px; border: 1px solid rgba(255,255,255,.25); }
    .lq-vue-pdf:hover { color: #fff; background: rgba(255,255,255,.12); }
    .lq-vue-fermer { border: 1px solid rgba(255,255,255,.35); background: rgba(255,255,255,.12); color: #fff; font-weight: 700; border-radius: 8px; padding: 5px 14px; }
    .lq-vue-fermer:hover { background: #dc2626; border-color: transparent; }
    .lq-vue-defile { flex: 1 1 auto; min-height: 0; overflow: auto; scrollbar-width: auto; }
    .lq-vue-defile::-webkit-scrollbar { width: 14px; height: 14px; }
    .lq-vue-defile::-webkit-scrollbar-thumb { background: #9ca3af; border-radius: 7px; border: 3px solid #525659; }
    .lq-vue-defile::-webkit-scrollbar-track { background: #3f4245; }
    .lq-vue-pages { width: max-content; margin: 0 auto; display: flex; flex-direction: column; align-items: center; gap: 18px; padding: 16px 24px 40px; box-sizing: border-box; }
    .lq-vue-feuille { position: relative; }
    .lq-vue-lib { color: #e5e7eb; font-size: 11px; font-weight: 700; margin: 0 0 4px 2px; white-space: pre; }
    .lq-vue-feuille .lf-feuille { box-shadow: 0 6px 24px rgba(0,0,0,.45); }
    .lq-vue-seule .lq-vue-lib { display: none; }

    /* Exercice N-1 absent / reconstruit : bandeau d'une ligne en bas de la barre, détails en dépliant flottant. */
    .content-wrapper .lq-barre > .lqo-bandeau, .content-wrapper .lq-barre > .lqo-b-refus { flex: 1 1 100%; width: 100% !important; }
    .lqo-bandeau { display: flex; align-items: center; gap: 10px; min-width: 0; font-size: 12.5px; color: #334155; background: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid #d97706; border-radius: 10px; padding: 4px 6px 4px 10px; }
    .lqo-bandeau[hidden] { display: none; }
    .lqo-bandeau.ok { background: #f0fdf4; border-color: #bbf7d0; border-left-color: #00602b; }
    .lqo-bandeau.perime { border-left-color: #d97706; }
    .lqo-b-icone { color: #b45309; }
    .lqo-bandeau.ok .lqo-b-icone { color: #00602b; }
    .lqo-b-titre { white-space: nowrap; color: #0f172a; }
    .lqo-b-resume { flex: 1 1 auto; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .lqo-b-alerte { color: #b45309; }
    .lqo-b-question { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; font-weight: 700; color: #00602b; }
    .lqo-b-question[hidden] { display: none; }
    .lqo-bandeau .lqo-btn { padding: 3px 10px; font-size: 12px; border-radius: 8px; }
    .lqo-details { position: relative; }
    .lqo-details summary { list-style: none; cursor: pointer; color: #2563eb; font-weight: 700; white-space: nowrap; padding: 3px 6px; border-radius: 6px; }
    .lqo-details summary::-webkit-details-marker { display: none; }
    .lqo-details summary::after { content: ' \25BE'; }
    .lqo-details[open] summary { background: #e0e7ff; }
    .lqo-pop { position: absolute; right: 0; top: calc(100% + 6px); z-index: 60; width: 560px; max-width: 80vw; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; box-shadow: 0 18px 40px -16px rgba(15,23,42,.45); font-size: 12.5px; white-space: normal; }
    .lqo-pop p { margin: 0 0 8px; line-height: 1.5; }
    .lqo-pop form { margin: 6px 0 0; }
    .lqo-b-masquer { border: 0; background: transparent; color: #64748b; font-size: 12px; font-weight: 700; padding: 3px 6px; border-radius: 6px; white-space: nowrap; }
    .lqo-b-masquer:hover { background: rgba(15,23,42,.06); color: #0f172a; }
    .lqo-pastille { cursor: pointer; }
    .lqo-pastille[hidden] { display: none; }
    .lqo-b-refus { font-size: 12.5px; color: #7f1d1d; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 4px 10px; }
    .lq-chip.av { background: #fffbeb; border-color: #fde68a; color: #92400e; }
    .lq-ctl { --bs-offcanvas-width: 560px; }
    .lq-ctl-groupe { margin-bottom: 12px; }
    .lq-ctl-groupe summary { font-weight: 800; font-size: 13px; padding: 6px 2px; cursor: pointer; list-style: none; display: flex; align-items: center; gap: 8px; }
    .lq-ctl-groupe summary span { margin-left: auto; background: #f1f5f9; border-radius: 10px; padding: 0 8px; font-size: 12px; }
    .lq-ctl-groupe.ecart summary { color: #b91c1c; }
    .lq-ctl-groupe.alerte summary { color: #b45309; }
    .lq-ctl-groupe.info summary { color: #1d4ed8; }
    .lq-ctl-groupe.ok summary { color: #047857; }
    .lq-ctl-item { border: 1px solid #e2e8f0; border-left-width: 4px; border-radius: 8px; padding: 8px 10px; margin: 6px 0; font-size: 12.5px; color: #334155; }
    .lq-ctl-item.ecart { border-left-color: #dc2626; }
    .lq-ctl-item.alerte { border-left-color: #f59e0b; }
    .lq-ctl-item.info { border-left-color: #3b82f6; }
    .lq-ctl-item.ok { border-left-color: #10b981; padding: 5px 10px; }
    .lq-ctl-item .t { font-weight: 700; color: #0f172a; }
    .lq-ctl-item .chiffres { font-variant-numeric: tabular-nums; color: #475569; margin-top: 2px; }
    .lq-ctl-item .ou, .lq-ctl-item .corr { margin-top: 3px; }
    .lq-ctl-item .lq-btn { margin-top: 6px; padding: 3px 10px; font-size: 12px; display: inline-flex; }
    .lf-ed.repere { animation: lqRepere 1.6s ease 2; }
    @keyframes lqRepere { 50% { background: #fde047; box-shadow: inset 0 0 0 0.4mm #ca8a04; } }
    .lq-temoin { position: fixed; right: 24px; bottom: 22px; z-index: 1080; background: #065f46; color: #fff; font-size: 12.5px; font-weight: 700; padding: 7px 14px; border-radius: 10px; opacity: 0; transform: translateY(6px); transition: opacity .2s, transform .2s; pointer-events: none; }
    .lq-temoin.visible { opacity: 1; transform: none; }
    .lq-temoin.erreur { background: #b91c1c; max-width: 420px; }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Liasse <span style="color:#00602b">fiscale</span>'])

            <div class="content-wrapper">
                <div class="lq-barre">
                    <div class="lq-titre">
                        <h1>Liasse {{ $smt ? 'Système minimal de trésorerie' : 'Système normal' }}</h1>
                        <div class="sous">{{ $d['ident']['denomination'] }} · exercice clos le {{ $d['ident']['fin']->format('d/m/Y') }} · {{ $inclus->count() }} feuilles, {{ $d['nbPages'] }} pages</div>
                    </div>
                    <div class="lq-regimes">
                        <a href="{{ route('reporting.liasse.regime', 'sn') }}" class="{{ $smt ? '' : 'on' }}">SN</a>
                        <a href="{{ route('reporting.liasse.regime', 'smt') }}" class="{{ $smt ? 'on' : '' }}">SMT</a>
                    </div>
                    <span class="lq-chip">Total bilan : {{ $nf($totalBilan) ?: '0' }}</span>
                    <span class="lq-chip {{ $resultat >= 0 ? 'ok' : 'ko' }}">Résultat : {{ $nf($resultat) ?: '0' }}</span>
                    <button type="button" class="lq-chip lq-chip-ctl {{ $synthese['ecart'] ? 'ko' : ($synthese['alerte'] ? 'av' : 'ok') }}" data-bs-toggle="offcanvas" data-bs-target="#lqControles" id="lqChipControles">
                        <i class="fas fa-list-check"></i> Contrôles :
                        @if($synthese['ecart'] || $synthese['alerte'])
                            {{ $synthese['ecart'] ? $synthese['ecart'] . ' écart' . ($synthese['ecart'] > 1 ? 's' : '') : '' }}{{ $synthese['ecart'] && $synthese['alerte'] ? ', ' : '' }}{{ $synthese['alerte'] ? $synthese['alerte'] . ' à vérifier' : '' }}
                        @else
                            tout est cohérent
                        @endif
                    </button>
                    @if($d['n1']['etat'] !== 'exercice')
                        <button type="button" class="lq-chip lqo-pastille {{ $d['n1']['etat'] === 'reconstruit' ? 'ok' : 'av' }}" data-lqo-afficher hidden title="Afficher le bandeau de l'exercice N-1">
                            <i class="fas {{ $d['n1']['etat'] === 'reconstruit' ? 'fa-clock-rotate-left' : 'fa-circle-exclamation' }}"></i> {{ $d['n1']['etat'] === 'reconstruit' ? 'N-1 reconstruit' : 'N-1 absent' }}
                        </button>
                    @endif
                    <button type="button" class="lq-replier" id="lqReplier" aria-expanded="true" title="Masquer l'en-tête pour agrandir la feuille">
                        <i class="fas fa-chevron-up"></i> <span>Masquer l'en-tête</span>
                    </button>
                    <div class="lq-droite">
                        <div class="lq-seg" id="lqMode">
                            <button type="button" data-mode="couleur" class="on">Couleur</button>
                            <button type="button" data-mode="nb">Noir &amp; blanc</button>
                        </div>
                        <button type="button" class="lq-btn clair" data-bs-toggle="modal" data-bs-target="#lqIdent"><i class="fas fa-id-card"></i> Identification</button>
                        <button type="button" class="lq-btn clair" data-bs-toggle="offcanvas" data-bs-target="#lqSaisies"><i class="fas fa-pen-to-square"></i> Saisies et notes</button>
                        <a class="lq-btn clair" href="{{ route('reporting.liasse.xml', $regime) }}" title="Fichier XML de télédéclaration (e-impots)"><i class="fas fa-file-code"></i> Fichier XML DGI</a>
                        <button type="button" class="lq-btn clair" id="lqVoirTout" title="Lire toute la liasse en plein écran"><i class="fas fa-book-open"></i> Voir tout</button>
                        <div class="btn-group lq-menu">
                            <a class="lq-btn vert" id="lqTelecharger" href="{{ route('reporting.liasse.pdf', $regime) }}" data-pdf-page><i class="fas fa-file-pdf"></i> Télécharger la liasse</a>
                            <button type="button" class="lq-btn vert dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" style="margin-left:2px" aria-label="Autres téléchargements"></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" data-pdf-page href="{{ route('reporting.liasse.pdf', $regime) }}?pages=intercalaires"><i class="fas fa-layer-group me-2"></i>Pages de garde et intercalaires</a></li>
                                @foreach(['301', '302'] as $t)
                                    @if($d['annexes'][$t])
                                        <li><a class="dropdown-item" href="{{ route('reporting.liasse.annexe.voir', [$regime, $t]) }}?telecharger=1"><i class="fas fa-file-arrow-down me-2"></i>État {{ $t }} déposé</a></li>
                                    @else
                                        <li><span class="dropdown-item disabled"><i class="fas fa-file-arrow-down me-2"></i>État {{ $t }} : non déposé</span></li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    @if($d['n1']['etat'] !== 'exercice')
                        @include('reporting.liasse.ouverture_bandeau')
                        <script>
                            // Bandeau masqué ou affiché : retenu par entreprise et par exercice (appliqué avant l'affichage).
                            (function () {
                                var cle = 'lq_n1_masque_{{ $d['entreprise']->id }}_{{ $d['exercice']->id }}';
                                var bandeau = document.getElementById('lqoBandeau'), pastille = document.querySelector('[data-lqo-afficher]');
                                function poser(masque) {
                                    bandeau.hidden = masque; pastille.hidden = !masque;
                                    try { masque ? localStorage.setItem(cle, '1') : localStorage.removeItem(cle); } catch (e) {}
                                    window.dispatchEvent(new Event('resize'));
                                }
                                var m = false;
                                try { m = localStorage.getItem(cle) === '1'; } catch (e) {}
                                bandeau.hidden = m; pastille.hidden = !m;
                                bandeau.querySelector('[data-lqo-masquer]').addEventListener('click', function () { poser(true); });
                                pastille.addEventListener('click', function () { poser(false); });
                            })();
                        </script>
                    @endif
                </div>

                @if(session('success'))<div class="alert alert-success m-3 mb-0">{{ session('success') }}</div>@endif
                @if(session('info'))<div class="alert alert-info m-3 mb-0">{{ session('info') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger m-3 mb-0">{{ $errors->first() }}</div>@endif

                <div class="lq-corps">
                    <nav class="lq-nav" aria-label="Navigation dans la liasse">
                        <div class="lq-nav-tete">
                            <h3>Navigation</h3>
                            <div class="lq-recherche">
                                <i class="fas fa-search"></i>
                                <input type="text" id="lqCherche" placeholder="Page, titre ou mot…" autocomplete="off" aria-label="Rechercher dans la liasse">
                                <button type="button" class="efface" id="lqEfface" aria-label="Effacer">&times;</button>
                            </div>
                            <div class="lq-nav-res" id="lqRes">{{ $inclus->count() }} feuilles · {{ $d['nbPages'] }} pages</div>
                        </div>
                        <div class="lq-nav-liste" id="lqListe">
                            @foreach($d['pages'] as $p)
                                <a href="#feuille-{{ $p['code'] }}" class="{{ $p['inclus'] ? '' : 'saute' }}" data-cible="feuille-{{ $p['code'] }}" data-bloc="bloc-{{ $p['code'] }}"
                                   data-cherche="{{ mb_strtolower(($p['numero_imprime'] ?? '') . ' ' . $p['titre'] . ' ' . implode(' ', $p['cadre'] ?? []) . ' ' . $p['code']) }}">
                                    <span class="n">{{ $p['inclus'] ? ($p['numero_imprime'] ?? '•') : '—' }}</span>
                                    <span>{{ $p['titre'] }}@if(!$p['inclus']) <em style="font-size:11px">({{ $p['fichier'] ? 'non déposé' : 'non imprimé' }})</em>@endif<span class="occ"></span></span>
                                </a>
                            @endforeach
                            <div class="lq-nav-vide" id="lqVide" hidden>Aucune page ne correspond.</div>
                        </div>
                    </nav>

                    <main class="lq-feuilles lf-zone" id="lqZone">
                        @foreach($d['pages'] as $p)
                            @php $libNum = $p['inclus'] ? ($p['numero_imprime'] ? '- ' . $p['numero_imprime'] . ' -' : 'hors numérotation') : 'non imprimé'; @endphp
                            <section class="lq-bloc {{ $p['inclus'] ? '' : 'saute' }}" id="bloc-{{ $p['code'] }}" data-code="{{ $p['code'] }}" data-titre="{{ $p['titre'] }}" data-num="{{ $libNum }}">
                                <div class="lq-bloc-tete">
                                    <span class="num {{ $p['inclus'] ? '' : 'saute' }}">{{ $libNum }}</span>
                                    {{ $p['titre'] }}
                                    @if(!$p['fichier'])
                                        <span class="lq-bloc-actions">
                                            <button type="button" class="lq-voir" data-voir="{{ $p['code'] }}" title="Lire cette page en plein écran"><i class="fas fa-expand"></i> Voir</button>
                                            <a href="{{ route('reporting.liasse.pdf', $regime) }}?page={{ $p['code'] }}" data-pdf-page><i class="fas fa-download"></i> PDF de cette page</a>
                                        </span>
                                    @elseif($d['annexes'][$p['annexe']])
                                        <a href="{{ route('reporting.liasse.annexe.voir', [$regime, $p['annexe']]) }}?telecharger=1"><i class="fas fa-download"></i> Télécharger l'état {{ $p['annexe'] }}</a>
                                    @endif
                                </div>

                                @if($d['n1']['etat'] !== 'exercice')
                                    @php $recN1 = $d['n1']['reconstruction']; @endphp
                                    @if($p['code'] === 'TFT' || ($p['code'] === 'SMT_NOTE_7' && !$recN1))
                                        @include('reporting.liasse.ouverture')
                                    @elseif($recN1 && in_array($p['code'], ['BILAN', 'BILAN_ACTIF', 'BILAN_PASSIF', 'SMT_BILAN', 'SMT_ACTIF', 'SMT_PASSIF', 'SMT_NOTE_7'], true))
                                        <div class="lqo-mention"><i class="fas fa-clock-rotate-left"></i> {{ $p['code'] === 'SMT_NOTE_7' ? 'Trésorerie d\'ouverture tirée du' : 'Colonne N-1 :' }} N-1 reconstruit à partir des à-nouveaux le {{ $recN1['le']->format('d/m/Y') }} (bilan de clôture N-1 après affectation du résultat).</div>
                                    @elseif($recN1 && in_array($p['code'], ['RESULTAT', 'SMT_RESULTAT'], true))
                                        <div class="lqo-mention vide"><i class="fas fa-circle-info"></i> Colonne N-1 vide : le compte de résultat N-1 ne peut pas être reconstruit à partir des à-nouveaux, qui ne reprennent que les comptes de bilan.</div>
                                    @endif
                                @endif
                                @if($p['fichier'])
                                    @php $a = $d['annexes'][$p['annexe']]; @endphp
                                    <div id="feuille-{{ $p['code'] }}">
                                        @if($a)
                                            <div class="lq-depot plein">
                                                <i class="fas fa-file-pdf" style="font-size:34px;color:#b91c1c"></i>
                                                <div>
                                                    <div class="fic">{{ $a['nom'] }}</div>
                                                    <div style="font-size:12px;color:#475569">{{ $a['pages'] }} page(s) · déposé le {{ $a['date'] }} · inséré derrière l'intercalaire de l'état {{ $p['annexe'] }}</div>
                                                </div>
                                                <div class="actions">
                                                    <a class="lq-btn clair" target="_blank" href="{{ route('reporting.liasse.annexe.voir', [$regime, $p['annexe']]) }}"><i class="fas fa-eye"></i> Voir</a>
                                                    <label class="lq-btn clair" style="cursor:pointer; margin:0;"><i class="fas fa-rotate"></i> Remplacer
                                                        <form method="POST" enctype="multipart/form-data" action="{{ route('reporting.liasse.annexe.deposer', [$regime, $p['annexe']]) }}" style="display:none">@csrf<input type="file" name="fichier" accept="application/pdf" onchange="this.form.submit()"></form>
                                                    </label>
                                                    <form method="POST" action="{{ route('reporting.liasse.annexe.retirer', [$regime, $p['annexe']]) }}" onsubmit="return confirm('Retirer l\'état {{ $p['annexe'] }} de la liasse ?')">@csrf @method('DELETE')
                                                        <button class="lq-btn clair" style="color:#b91c1c"><i class="fas fa-trash"></i> Retirer</button>
                                                    </form>
                                                </div>
                                            </div>
                                        @else
                                            <form class="lq-depot" method="POST" enctype="multipart/form-data" action="{{ route('reporting.liasse.annexe.deposer', [$regime, $p['annexe']]) }}" data-depot>
                                                @csrf
                                                <i class="fas fa-cloud-arrow-up grand"></i>
                                                <h4>Déposer l'état {{ $p['annexe'] }} (PDF)</h4>
                                                <p>{{ $p['annexe'] === '301' ? 'État annuel des salaires.' : 'Rémunérations versées à des non-salariés.' }} Glissez le fichier ici ou choisissez-le.
                                                   Il sera inséré derrière l'intercalaire « État {{ $p['annexe'] }} ». Sans fichier, cette place reste vide et n'est pas numérotée.</p>
                                                <label class="lq-btn vert" style="cursor:pointer"><i class="fas fa-folder-open"></i> Choisir le PDF
                                                    <input type="file" name="fichier" accept="application/pdf" style="display:none" onchange="this.form.submit()">
                                                </label>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <div class="lq-defile">@include('reporting.liasse.feuille', ['p' => $p])</div>
                                @endif
                            </section>
                        @endforeach
                    </main>
                </div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>

@include('reporting.liasse.saisies')
@include('reporting.liasse.controles')
@include('reporting.liasse.ouverture_progression')
<div class="lq-temoin" id="lqTemoin" role="status" aria-live="polite"></div>

{{-- Lecture plein écran : une page (« Voir ») ou toute la liasse à la suite (« Voir tout »).
     Les feuilles y sont déplacées, pas copiées : la saisie directe y fonctionne telle quelle. --}}
<div class="lq-vue lf-zone" id="lqVue" hidden role="dialog" aria-modal="true" aria-labelledby="lqVueTitre">
    <div class="lq-vue-barre">
        <div class="lq-vue-titre"><span class="num" id="lqVueNum"></span> <span id="lqVueTitre"></span></div>
        <div class="lq-vue-groupe">
            <button type="button" data-vue-prec title="Page précédente (←)" aria-label="Page précédente"><i class="fas fa-chevron-left"></i></button>
            <span class="lq-vue-page" id="lqVuePage"></span>
            <button type="button" data-vue-suiv title="Page suivante (→)" aria-label="Page suivante"><i class="fas fa-chevron-right"></i></button>
        </div>
        <div class="lq-vue-groupe">
            <button type="button" data-vue-zoom="-1" title="Réduire (−)" aria-label="Réduire"><i class="fas fa-minus"></i></button>
            <button type="button" data-vue-ajuster class="lq-vue-pct" id="lqVueZoom" title="Ajuster à la largeur de l'écran"></button>
            <button type="button" data-vue-zoom="1" title="Agrandir (+)" aria-label="Agrandir"><i class="fas fa-plus"></i></button>
        </div>
        <a class="lq-vue-pdf" id="lqVuePdf" href="#" data-pdf-page><i class="fas fa-download"></i> PDF</a>
        <button type="button" class="lq-vue-fermer" data-vue-fermer title="Fermer (Échap)"><i class="fas fa-xmark"></i> Fermer</button>
    </div>
    <div class="lq-vue-defile" id="lqVueDefile"><div class="lq-vue-pages" id="lqVuePages"></div></div>
</div>

<div class="modal fade" id="lqIdent" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border:0;border-radius:16px;">
            <div class="modal-header border-0">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Identification de l'entité</h5>
                    <small class="text-muted">Mêmes informations que dans les paramètres de l'entreprise : une modification ici s'y retrouve, et inversement.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @include('parametres.partials.identification_fiscale', ['company' => $d['entreprise']])
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var zone = document.getElementById('lqZone');
    var boutons = document.querySelectorAll('#lqMode button');
    function appliquer(mode) {
        zone.classList.toggle('lf-nb', mode === 'nb');
        document.querySelectorAll('.lf-zone').forEach(function (z) { z.classList.toggle('lf-nb', mode === 'nb'); });
        boutons.forEach(function (b) { b.classList.toggle('on', b.dataset.mode === mode); });
        document.querySelectorAll('[data-pdf-page]').forEach(function (a) {
            var u = new URL(a.href); u.searchParams.set('couleur', mode); a.href = u.toString();
        });
        try { localStorage.setItem('cf_etats_impression', mode); } catch (e) {}
    }
    boutons.forEach(function (b) { b.addEventListener('click', function () { appliquer(b.dataset.mode); }); });
    var mode = 'couleur';
    try { mode = localStorage.getItem('cf_etats_impression') || 'couleur'; } catch (e) {}
    appliquer(mode);

    // Zone défilante : la molette sur la feuille fait d'abord remonter la page (les en-têtes sortent de l'écran
    // et la feuille prend toute la hauteur), puis fait défiler la feuille. En remontant, la page redescend
    // quand la feuille est revenue en haut.
    var corps = document.querySelector('.lq-corps');
    if (location.hash) window.scrollTo(0, 0);
    function defileurPage() {
        for (var el = corps.parentElement; el && el !== document.body && el !== document.documentElement; el = el.parentElement) {
            var o = getComputedStyle(el).overflowY;
            if ((o === 'auto' || o === 'scroll') && el.scrollHeight > el.clientHeight + 1) return el;
        }
        var b = document.body;
        if (b.scrollHeight > b.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(b).overflowY)) return b;
        return document.scrollingElement || document.documentElement;
    }
    function limiteHaut() {
        var n = document.querySelector('.navbar-horizontal');
        return n ? Math.max(0, n.getBoundingClientRect().bottom) : 0;
    }
    function defilantSous(cible) {
        for (var el = cible; el && el !== corps; el = el.parentElement) {
            if (el.scrollHeight > el.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(el).overflowY)) return el;
        }
        return null;
    }
    corps.addEventListener('wheel', function (e) {
        if (e.ctrlKey || Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
        var d = e.deltaY * (e.deltaMode === 1 ? 16 : (e.deltaMode === 2 ? window.innerHeight : 1));
        if (!d) return;
        var r = corps.getBoundingClientRect(), k = (r.height / corps.offsetHeight) || 1, page = defileurPage();
        if (d > 0) {
            var reste = r.top - limiteHaut();
            if (reste > 1) {
                var avant = page.scrollTop;
                page.scrollTop += Math.min(d, Math.ceil(reste / k));
                // La page n'a pas bougé (plus rien à faire remonter) : la feuille défile normalement.
                if (page.scrollTop !== avant) e.preventDefault();
            }
        } else {
            var inner = defilantSous(e.target);
            if ((!inner || inner.scrollTop <= 0) && page.scrollTop > 0) {
                var avant2 = page.scrollTop;
                page.scrollTop += d;
                if (page.scrollTop !== avant2) e.preventDefault();
            }
        }
    }, { passive: false });

    // En-tête masqué ou affiché, retenu d'une visite à l'autre.
    (function () {
        var bouton = document.getElementById('lqReplier');
        function poser(masque) {
            document.body.classList.toggle('lq-entete-masque', masque);
            bouton.setAttribute('aria-expanded', masque ? 'false' : 'true');
            bouton.title = masque ? "Afficher l'en-tête" : "Masquer l'en-tête pour agrandir la feuille";
            bouton.querySelector('i').className = 'fas ' + (masque ? 'fa-chevron-down' : 'fa-chevron-up');
            bouton.querySelector('span').textContent = masque ? "Afficher l'en-tête" : "Masquer l'en-tête";
        }
        var m = false;
        try { m = localStorage.getItem('lq_entete_masque') === '1'; } catch (e) {}
        poser(m);
        bouton.addEventListener('click', function () {
            m = !document.body.classList.contains('lq-entete-masque');
            poser(m);
            try { m ? localStorage.setItem('lq_entete_masque', '1') : localStorage.removeItem('lq_entete_masque'); } catch (e) {}
        });
    })();
    function montrer(el, centre) {
        if (!el) return;
        var r = el.getBoundingClientRect(), z = zone.getBoundingClientRect(), k = (z.height / zone.offsetHeight) || 1;
        zone.scrollTop += (r.top - z.top - (centre ? z.height / 2 - r.height / 2 : 8)) / k;
    }
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[href^="#feuille-"], a[href^="#bloc-"]');
        if (!a) return;
        e.preventDefault();
        montrer(document.getElementById(a.getAttribute('href').slice(1).replace('feuille-', 'bloc-')));
        history.replaceState(null, '', a.getAttribute('href'));
    });
    try {
        var memo = sessionStorage.getItem('lq_defile_{{ $regime }}');
        if (memo !== null) { zone.scrollTop = parseInt(memo, 10); sessionStorage.removeItem('lq_defile_{{ $regime }}'); }
        else if (location.hash.indexOf('#feuille-') === 0) { montrer(document.getElementById(location.hash.slice(1).replace('feuille-', 'bloc-'))); }
    } catch (e) {}
    // Contrôles de cohérence : après la page, la zone à renseigner reçoit le curseur.
    var champVise = null;
    document.addEventListener('click', function (e) {
        var a = e.target.closest('[data-focus-champ]');
        champVise = a ? { champ: a.getAttribute('data-focus-champ'), bloc: a.getAttribute('href').replace('#feuille-', 'bloc-') } : null;
    }, true);
    var voletCtl = document.getElementById('lqControles');
    if (voletCtl) voletCtl.addEventListener('hidden.bs.offcanvas', function () {
        if (!champVise) return;
        var sel = '.lf-ed[data-champ="' + champVise.champ + '"]', bloc = document.getElementById(champVise.bloc);
        var el = (bloc && bloc.querySelector(sel)) || document.querySelector(sel);
        champVise = null;
        if (!el) return;
        montrer(el, true);
        el.classList.add('repere');
        setTimeout(function () { el.classList.remove('repere'); }, 3400);
        setTimeout(function () { el.focus(); }, 60);
    });
    // Lien de correction venu d'une autre page (?champ=…#feuille-…) : la zone à renseigner reçoit le curseur.
    try {
        var champUrl = new URLSearchParams(location.search).get('champ');
        if (champUrl) {
            var blocUrl = document.getElementById(location.hash.slice(1).replace('feuille-', 'bloc-'));
            var cibleUrl = (blocUrl && blocUrl.querySelector('.lf-ed[data-champ="' + champUrl + '"]')) || document.querySelector('.lf-ed[data-champ="' + champUrl + '"]');
            if (cibleUrl) {
                setTimeout(function () { montrer(cibleUrl, true); cibleUrl.classList.add('repere'); cibleUrl.focus(); }, 120);
                setTimeout(function () { cibleUrl.classList.remove('repere'); }, 3500);
            }
        }
    } catch (e) {}
    function recharger() {
        try {
            sessionStorage.setItem('lq_defile_{{ $regime }}', zone.scrollTop);
            if (vue.etat()) sessionStorage.setItem('lq_vue_{{ $regime }}', JSON.stringify(vue.etat()));
            var voletOuvert = document.getElementById('lqSaisies');
            var ongletActif = voletOuvert && voletOuvert.classList.contains('show') && voletOuvert.querySelector('.lq-onglets .active');
            if (ongletActif) sessionStorage.setItem('lq_volet_{{ $regime }}', ongletActif.dataset.bsTarget.replace('#lqO-', ''));
        } catch (e) {}
        location.reload();
    }

    // Lecture plein écran : « Voir » (une page, flèches pour la suivante) et « Voir tout » (toute la liasse à la suite).
    var vue = (function () {
        var cadre = document.getElementById('lqVue'), defile = document.getElementById('lqVueDefile'), pages = document.getElementById('lqVuePages');
        var LARGEUR = 210 * 96 / 25.4;   // largeur d'une feuille A4 en pixels CSS
        var PAS = [0.5, 0.67, 0.75, 0.9, 1, 1.1, 1.25, 1.5, 1.75, 2, 2.25, 2.5, 3];
        var mode = null, liste = [], indice = 0, z = 1, places = [], retour = null;
        function blocs(tous) {
            return Array.prototype.slice.call(document.querySelectorAll('#lqZone .lq-bloc')).filter(function (b) {
                return b.querySelector('.lf-feuille') && (tous || !b.classList.contains('saute'));
            });
        }
        // Ajusté à la largeur : la marge des pages (24 px de chaque côté) suit le zoom.
        function ajuste() { return Math.max(0.5, Math.min(2.5, Math.floor((defile.clientWidth - 6) / (LARGEUR + 48) * 100) / 100)); }
        function zoomer(v, garder) {
            var ratio = defile.scrollHeight ? defile.scrollTop / defile.scrollHeight : 0;
            z = Math.max(0.5, Math.min(3, v));
            pages.style.zoom = z;
            document.getElementById('lqVueZoom').textContent = Math.round(z * 100) + ' %';
            if (garder !== false) defile.scrollTop = ratio * defile.scrollHeight;
        }
        // Les feuilles sont déplacées (un repère garde leur place) : rien n'est en double, la saisie reste active.
        function prendre(bloc) {
            var f = bloc.querySelector('.lf-feuille'), repere = document.createComment('lq-vue');
            f.parentNode.insertBefore(repere, f);
            places.push([f, repere]);
            var w = document.createElement('div');
            w.className = 'lq-vue-feuille'; w.dataset.code = bloc.dataset.code;
            var lib = document.createElement('div');
            lib.className = 'lq-vue-lib'; lib.textContent = bloc.dataset.num + '   ' + bloc.dataset.titre;
            w.appendChild(lib); w.appendChild(f);
            pages.appendChild(w);
        }
        function rendre() {
            places.forEach(function (x) { x[1].parentNode.replaceChild(x[0], x[1]); });
            places = []; pages.innerHTML = '';
        }
        function entete() {
            var b = liste[indice];
            if (!b) return;
            document.getElementById('lqVueNum').textContent = b.dataset.num;
            document.getElementById('lqVueTitre').textContent = b.dataset.titre;
            document.getElementById('lqVuePage').textContent = 'Page ' + (indice + 1) + ' / ' + liste.length;
            cadre.querySelector('[data-vue-prec]').disabled = indice === 0;
            cadre.querySelector('[data-vue-suiv]').disabled = indice === liste.length - 1;
            var pdf = document.getElementById('lqVuePdf'), u = new URL('{{ route('reporting.liasse.pdf', $regime) }}', location.href);
            if (mode === 'page') u.searchParams.set('page', b.dataset.code);
            u.searchParams.set('couleur', zone.classList.contains('lf-nb') ? 'nb' : 'couleur');
            pdf.href = u.toString();
            pdf.innerHTML = '<i class="fas fa-download"></i> ' + (mode === 'page' ? 'PDF de cette page' : 'PDF de la liasse');
        }
        function afficherPage(i) {
            rendre();
            indice = Math.max(0, Math.min(liste.length - 1, i));
            prendre(liste[indice]);
            defile.scrollTop = 0;
            entete();
        }
        function ouvrir(m, code, etat) {
            if (mode) fermer();
            retour = document.activeElement;
            mode = m;
            var cible = document.getElementById('bloc-' + code);
            liste = blocs(false);
            if (cible && liste.indexOf(cible) < 0) liste = blocs(true);
            indice = Math.max(0, liste.indexOf(cible));
            cadre.classList.toggle('lq-vue-seule', m === 'page');
            cadre.classList.toggle('lf-nb', zone.classList.contains('lf-nb'));
            cadre.hidden = false;
            document.documentElement.style.overflow = 'hidden';
            zoomer(etat && etat.z ? etat.z : ajuste(), false);
            if (m === 'page') { afficherPage(indice); }
            else { liste.forEach(prendre); aller(indice, true); }
            if (etat && etat.ratio) defile.scrollTop = etat.ratio * defile.scrollHeight;
            entete();
            cadre.querySelector('[data-vue-fermer]').focus({ preventScroll: true });
        }
        function fermer() {
            if (!mode) return;
            var code = (liste[indice] || {}).dataset ? liste[indice].dataset.code : null;
            rendre();
            cadre.hidden = true; mode = null;
            document.documentElement.style.overflow = '';
            if (code) montrer(document.getElementById('bloc-' + code));
            if (retour && retour.focus) retour.focus({ preventScroll: true });
        }
        function k() { var r = defile.getBoundingClientRect(); return (r.height / defile.offsetHeight) || 1; }
        function aller(i, direct) {
            indice = Math.max(0, Math.min(liste.length - 1, i));
            if (mode === 'page') return afficherPage(indice);
            var w = pages.children[indice];
            if (w) defile.scrollTop += (w.getBoundingClientRect().top - defile.getBoundingClientRect().top) / k() - 8;
            entete();
        }
        // Voir tout : la page courante est celle qui occupe le haut de l'écran.
        defile.addEventListener('scroll', function () {
            if (mode !== 'tout') return;
            var haut = defile.getBoundingClientRect().top + defile.getBoundingClientRect().height * 0.35, i = 0;
            Array.prototype.forEach.call(pages.children, function (w, j) { if (w.getBoundingClientRect().top <= haut) i = j; });
            if (i !== indice) { indice = i; entete(); }
        });
        cadre.addEventListener('click', function (e) {
            if (e.target.closest('[data-vue-fermer]')) fermer();
            else if (e.target.closest('[data-vue-prec]')) aller(indice - 1);
            else if (e.target.closest('[data-vue-suiv]')) aller(indice + 1);
            else if (e.target.closest('[data-vue-ajuster]')) zoomer(ajuste());
            else if (e.target.closest('[data-vue-zoom]')) {
                var sens = parseInt(e.target.closest('[data-vue-zoom]').dataset.vueZoom, 10);
                var suivant = sens > 0 ? PAS.find(function (p) { return p > z + 0.01; }) : PAS.slice().reverse().find(function (p) { return p < z - 0.01; });
                zoomer(suivant || z);
            }
        });
        document.addEventListener('keydown', function (e) {
            if (!mode) return;
            var saisie = e.target.closest && e.target.closest('.lf-ed, select, input, textarea');
            if (e.key === 'Escape' && !saisie) { e.preventDefault(); fermer(); }
            if (saisie) return;
            if (e.key === 'ArrowRight' || (mode === 'page' && e.key === 'PageDown')) { e.preventDefault(); aller(indice + 1); }
            if (e.key === 'ArrowLeft' || (mode === 'page' && e.key === 'PageUp')) { e.preventDefault(); aller(indice - 1); }
            if (e.key === '+' || e.key === '=') { e.preventDefault(); cadre.querySelector('[data-vue-zoom="1"]').click(); }
            if (e.key === '-') { e.preventDefault(); cadre.querySelector('[data-vue-zoom="-1"]').click(); }
        });
        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-voir]');
            if (b) ouvrir('page', b.dataset.voir);
            if (e.target.closest('#lqVoirTout')) {
                var actuel = document.querySelector('#lqListe a.actif');
                ouvrir('tout', actuel ? actuel.dataset.bloc.replace('bloc-', '') : null);
            }
        });
        window.addEventListener('resize', function () { if (mode) entete(); });
        return {
            ouvrir: ouvrir,
            etat: function () { return mode ? { mode: mode, code: liste[indice].dataset.code, z: z, ratio: mode === 'tout' && defile.scrollHeight ? defile.scrollTop / defile.scrollHeight : 0 } : null; },
        };
    })();
    // Après un enregistrement qui relit la page, la lecture plein écran reprend où elle était.
    try {
        var vueMemo = JSON.parse(sessionStorage.getItem('lq_vue_{{ $regime }}') || 'null');
        sessionStorage.removeItem('lq_vue_{{ $regime }}');
        if (vueMemo) vue.ouvrir(vueMemo.mode, vueMemo.code, vueMemo);
    } catch (e) {}

    // Volet de navigation : page en cours de lecture.
    var liens = Array.prototype.slice.call(document.querySelectorAll('#lqListe a'));
    var liste = document.getElementById('lqListe');
    if ('IntersectionObserver' in window) {
        var obs = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (e) {
                if (!e.isIntersecting) return;
                liens.forEach(function (a) {
                    var on = a.dataset.bloc === e.target.id;
                    a.classList.toggle('actif', on);
                    if (on && !a.hidden) {
                        var r = a.getBoundingClientRect(), z = liste.getBoundingClientRect();
                        if (r.top < z.top || r.bottom > z.bottom) liste.scrollTop += (r.top - z.top - z.height / 2) / ((z.height / liste.offsetHeight) || 1);
                    }
                });
            });
        }, { root: zone, rootMargin: '-40% 0px -55% 0px' });
        document.querySelectorAll('.lq-bloc').forEach(function (b) { obs.observe(b); });
    }

    // Recherche : numéro de page, titre, ou mot dans le texte des feuilles (surligné).
    var champ = document.getElementById('lqCherche');
    var res = document.getElementById('lqRes');
    var resInitial = res.innerHTML;
    var efface = document.getElementById('lqEfface');
    var vide = document.getElementById('lqVide');
    var surligne = window.CSS && CSS.highlights && window.Highlight;
    var trouves = [], courant = -1, minuteur = null;
    function sansAccent(t) { return t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); }
    function occurrences(bloc, q) {
        var out = [];
        var it = document.createTreeWalker(bloc, NodeFilter.SHOW_TEXT);
        for (var n = it.nextNode(); n; n = it.nextNode()) {
            var t = sansAccent(n.nodeValue), i = t.indexOf(q);
            while (i !== -1) { var r = document.createRange(); r.setStart(n, i); r.setEnd(n, i + q.length); out.push(r); i = t.indexOf(q, i + q.length); }
        }
        return out;
    }
    function aller(i) {
        if (!trouves.length) return;
        courant = (i + trouves.length) % trouves.length;
        var r = trouves[courant];
        if (surligne) CSS.highlights.set('lq-courant', new Highlight(r));
        montrer(r.startContainer.parentElement, true);
        res.querySelector('.pos') && (res.querySelector('.pos').textContent = (courant + 1) + ' / ' + trouves.length);
    }
    function chercher() {
        var q = sansAccent(champ.value.trim());
        efface.style.display = q ? 'block' : 'none';
        trouves = []; courant = -1;
        if (surligne) { CSS.highlights.delete('lq-recherche'); CSS.highlights.delete('lq-courant'); }
        var visibles = 0;
        liens.forEach(function (a) {
            var occ = a.querySelector('.occ'); occ.textContent = '';
            if (!q) { a.hidden = false; visibles++; return; }
            var bloc = document.getElementById(a.dataset.bloc);
            var titre = sansAccent(a.dataset.cherche).indexOf(q) !== -1 || a.querySelector('.n').textContent.trim() === q;
            var mots = q.length >= 2 && bloc ? occurrences(bloc, q) : [];
            trouves = trouves.concat(mots);
            if (mots.length) occ.textContent = mots.length + ' occurrence' + (mots.length > 1 ? 's' : '');
            a.hidden = !(titre || mots.length);
            if (!a.hidden) visibles++;
        });
        vide.hidden = visibles > 0;
        if (surligne && trouves.length) CSS.highlights.set('lq-recherche', new Highlight(...trouves));
        if (!q) { res.innerHTML = resInitial; return; }
        res.innerHTML = visibles + ' page(s)' + (trouves.length ? ' · <span class="pos">' + trouves.length + ' occurrence(s)</span> <button type="button" data-pas="-1" title="Précédente">&#8593;</button><button type="button" data-pas="1" title="Suivante">&#8595;</button>' : '');
    }
    champ.addEventListener('input', function () { clearTimeout(minuteur); minuteur = setTimeout(chercher, 180); });
    champ.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); chercher(); if (trouves.length) { aller(courant + (e.shiftKey ? -1 : 1)); } else { var a = liens.find(function (x) { return !x.hidden; }); a && a.click(); } }
        if (e.key === 'Escape') { champ.value = ''; chercher(); }
    });
    efface.addEventListener('click', function () { champ.value = ''; chercher(); champ.focus(); });
    res.addEventListener('click', function (e) { var b = e.target.closest('[data-pas]'); if (b) aller(courant + parseInt(b.dataset.pas, 10)); });
    document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key === 'f' && document.activeElement !== champ) { e.preventDefault(); champ.focus(); champ.select(); } });

    // Sélection des notes : cocher une case passe en « Ma sélection ».
    var coches = document.getElementById('lqCoches');
    document.querySelectorAll('[data-sel-mode]').forEach(function (r) {
        r.addEventListener('change', function () { coches.classList.toggle('auto', r.value === 'auto' && r.checked); });
    });
    function perso() { var r = document.querySelector('[data-sel-mode][value=perso]'); r.checked = true; coches.classList.remove('auto'); }
    coches.addEventListener('change', function (e) { if (e.target.type === 'checkbox') perso(); });
    coches.addEventListener('click', function (e) {
        var b = e.target.closest('[data-tout],[data-rien]'); if (!b) return;
        var g = b.dataset.tout || b.dataset.rien;
        coches.querySelectorAll('input[data-groupe=' + g + ']').forEach(function (c) { c.checked = !!b.dataset.tout; });
        perso();
    });

    // Saisie directe sur les feuilles : cliquer, taper ; enregistré à la sortie du champ ou après une pause.
    var temoin = document.getElementById('lqTemoin');
    var minuteurTemoin = null;
    function signaler(texte, erreur) {
        temoin.textContent = texte;
        temoin.className = 'lq-temoin visible' + (erreur ? ' erreur' : '');
        clearTimeout(minuteurTemoin);
        minuteurTemoin = setTimeout(function () { temoin.className = 'lq-temoin'; }, erreur ? 6000 : 1800);
    }
    function envoyer(champ, valeur) {
        var fd = new FormData();
        fd.append('champ', champ); fd.append('valeur', valeur);
        fd.append('_token', '{{ csrf_token() }}');
        signaler('Enregistrement…');
        return fetch('{{ route('reporting.liasse.champ', $regime) }}', { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; return j; }); });
    }
    function enregistrer(el) {
        var valeur = el.innerText.replace(/\u00a0/g, ' ').trim();
        if (valeur === el.dataset.brut) return;
        el.dataset.brut = valeur;
        envoyer(el.dataset.champ, valeur).then(function (j) {
            el.classList.remove('err');
            el.dataset.brut = j.valeur == null ? '' : String(j.valeur);
            if (document.activeElement !== el && j.valeur !== valeur) el.innerText = j.affiche || '';
            // Le même champ repris sur d'autres feuilles (couverture, garde, fiche R1…) suit sans recharger.
            document.querySelectorAll('.lf-ed[data-champ="' + el.dataset.champ + '"]').forEach(function (autre) {
                if (autre === el || autre === document.activeElement) return;
                autre.dataset.brut = el.dataset.brut;
                autre.innerText = j.affiche || '';
                autre.classList.remove('err');
            });
            signaler(valeur === '' ? 'Effacé ✓' : 'Enregistré ✓');
            if (j.recharger) recharger();
        }).catch(function (j) {
            el.classList.add('err');
            el.dataset.brut = '\u0000';
            signaler((j && j.errors && j.errors.valeur && j.errors.valeur[0]) || (j && j.message) || 'Enregistrement impossible.', true);
        });
    }
    document.querySelectorAll('.lf-ed').forEach(function (el) {
        var pause = null;
        var choix = (el.dataset.type || '').indexOf('choix:') === 0 ? el.dataset.type.slice(6).split('|') : null;
        el.addEventListener('focus', function () {
            if (el.innerText.trim() !== el.dataset.brut) el.innerText = el.dataset.brut;
            if (choix) {
                var sel = document.createElement('select');
                sel.className = 'lf-choix';
                ['— choisir —'].concat(choix).forEach(function (o, i) { var op = new Option(o, i ? o : ''); op.selected = (i ? o : '') === el.dataset.brut; sel.add(op); });
                sel.addEventListener('change', function () { el.innerText = sel.value; sel.remove(); enregistrer(el); });
                sel.addEventListener('blur', function () { sel.remove(); });
                el.parentNode.insertBefore(sel, el.nextSibling);
                sel.focus();
            }
        });
        el.addEventListener('input', function () { clearTimeout(pause); pause = setTimeout(function () { enregistrer(el); }, 1200); });
        el.addEventListener('blur', function () { clearTimeout(pause); enregistrer(el); });
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && el.dataset.type !== 'multi') { e.preventDefault(); el.blur(); }
            if (e.key === 'Escape') { el.innerText = el.dataset.brut; el.blur(); }
        });
    });
    document.querySelectorAll('.lf-case[data-champ]').forEach(function (c) {
        c.addEventListener('click', function () {
            envoyer(c.dataset.champ, c.dataset.valeur).then(function () { signaler('Enregistré ✓'); recharger(); })
                .catch(function (j) { signaler((j && j.errors && j.errors.valeur && j.errors.valeur[0]) || 'Enregistrement impossible.', true); });
        });
    });

    // Dépôt par glisser-déposer.
    document.querySelectorAll('[data-depot]').forEach(function (f) {
        var input = f.querySelector('input[type=file]');
        ['dragenter', 'dragover'].forEach(function (ev) { f.addEventListener(ev, function (e) { e.preventDefault(); f.classList.add('survol'); }); });
        ['dragleave', 'drop'].forEach(function (ev) { f.addEventListener(ev, function (e) { e.preventDefault(); f.classList.remove('survol'); }); });
        f.addEventListener('drop', function (e) {
            if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; f.submit(); }
        });
    });

    // Ouverture du volet des saisies sur l'onglet voulu (#saisies-com…) ou après un enregistrement.
    var volet = document.getElementById('lqSaisies');
    // Onglets « Fiche R4 » et « Notes DGI » : volet élargi, fiche ajustée à sa largeur.
    function ajusterFiches() {
        volet.querySelectorAll('[data-fiche-volet].active').forEach(function (pane) {
            var l = pane.querySelector('.lq-fiche-volet');
            if (l && l.clientWidth) l.style.setProperty('--zf', ((l.clientWidth - 2) / (210 * 96 / 25.4)).toFixed(3));
        });
    }
    volet.querySelectorAll('[data-bs-toggle=tab]').forEach(function (b) {
        b.addEventListener('show.bs.tab', function () { volet.classList.toggle('large', !!document.querySelector(b.dataset.bsTarget + '[data-fiche-volet]')); });
        b.addEventListener('shown.bs.tab', function () { document.getElementById('lqAncre').value = 'saisies-' + b.dataset.bsTarget.replace('#lqO-', ''); ajusterFiches(); });
    });
    volet.addEventListener('shown.bs.offcanvas', ajusterFiches);
    window.addEventListener('resize', ajusterFiches);
    // Une case cochée relit la page : le volet rouvre sur le même onglet.
    try {
        var ongletMemo = sessionStorage.getItem('lq_volet_{{ $regime }}');
        sessionStorage.removeItem('lq_volet_{{ $regime }}');
        if (ongletMemo && !location.hash && window.bootstrap) {
            var bm = volet.querySelector('[data-bs-target="#lqO-' + ongletMemo + '"]');
            if (bm) { bootstrap.Tab.getOrCreateInstance(bm).show(); bootstrap.Offcanvas.getOrCreateInstance(volet).show(); }
        }
    } catch (e) {}
    if (location.hash.indexOf('#saisies') === 0 && window.bootstrap) {
        var o = location.hash.split('-')[1];
        if (o) { var bt = volet.querySelector('[data-bs-target="#lqO-' + o + '"]'); bt && bootstrap.Tab.getOrCreateInstance(bt).show(); }
        bootstrap.Offcanvas.getOrCreateInstance(volet).show();
    }

    // Commentaires des notes : proposition (règles, ou IA si elle est active).
    document.querySelectorAll('[data-proposer]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cible = document.getElementById(btn.dataset.cible);
            var msg = document.getElementById('msg_' + btn.dataset.cible);
            msg.textContent = btn.dataset.source === 'ia' ? 'L\'IA rédige une proposition…' : '';
            var fd = new FormData();
            fd.append('note', btn.dataset.proposer); fd.append('source', btn.dataset.source);
            fd.append('_token', '{{ csrf_token() }}');
            btn.disabled = true;
            fetch('{{ route('reporting.liasse.proposition', $regime) }}', { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw r; return r.json(); })
                .then(function (j) {
                    cible.value = j.texte || '';
                    cible.classList.add('propose');
                    msg.textContent = (j.message ? j.message + ' ' : '') + 'Proposition à relire : modifiez-la si besoin, elle n\'est enregistrée qu\'avec « Enregistrer ».';
                    cible.focus();
                })
                .catch(function () { cible.style.outline = '2px solid #b91c1c'; msg.textContent = 'La proposition n\'a pas pu être obtenue.'; })
                .finally(function () { btn.disabled = false; });
        });
    });

    // TFT : saisie des lignes FF à FQ, enregistrée à la sortie du champ.
    document.querySelectorAll('[data-tft]').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var fd = new FormData();
            fd.append('ref', inp.dataset.tft); fd.append('valeur', inp.value);
            fd.append('_token', '{{ csrf_token() }}');
            fetch('{{ route('reporting.liasse.tft', $regime) }}', { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw r; recharger(); })
                .catch(function () { inp.style.outline = '2px solid #b91c1c'; });
        });
    });
})();
</script>
</body>
</html>
