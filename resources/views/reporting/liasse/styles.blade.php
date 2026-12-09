{{-- Feuilles de la liasse DGI : mêmes règles à l'écran et dans le PDF (dompdf : tableaux, pas de flex). --}}
<style>
    .lf-feuille { background: #fff; color: #000; font-family: Arial, Helvetica, 'DejaVu Sans', sans-serif; font-size: 9.5px; line-height: 1.25; position: relative; }
    .lf-feuille table { border-collapse: collapse; }
    .lf-haut { width: 100%; margin-bottom: 6px; }
    .lf-haut td { vertical-align: top; padding: 0; }
    .lf-num { text-align: center; font-size: 11px; font-weight: bold; padding-top: 6px !important; }
    .lf-cadre { border: 1.5px solid #000; padding: 4px 8px; text-align: center; font-size: 8.5px; font-weight: bold; line-height: 1.35; float: right; min-width: 150px; }
    .lf-ident { width: 100%; margin: 4px 0 10px; font-size: 9px; }
    .lf-ident td { padding: 2.5px 4px 2.5px 0; vertical-align: bottom; white-space: nowrap; }
    .lf-ident .v { border-bottom: 1px dotted #000; width: 100%; font-weight: bold; white-space: normal; }
    .lf-titre { text-align: center; font-size: 15px; font-weight: bold; color: #00602b; letter-spacing: .5px; margin: 8px 0 10px; text-transform: uppercase; }
    .lf-sous-titre { text-align: center; font-size: 10px; font-weight: bold; margin: -6px 0 10px; }

    .lf-t { width: 100%; border: 1px solid #000; font-size: 9px; }
    .lf-t th, .lf-t td { border: 1px solid #7f7f7f; padding: 3.5px 5px; vertical-align: middle; }
    .lf-t thead th { background: #d9e1f2; font-weight: bold; text-align: center; font-size: 8.5px; border-color: #000; }
    .lf-t td.ref { text-align: center; font-weight: bold; width: 30px; }
    .lf-t td.note { text-align: center; width: 34px; }
    .lf-t td.sg { text-align: center; width: 16px; }
    .lf-t td.m { text-align: right; white-space: nowrap; width: 84px; }
    .lf-t tr.gris td { background: #d9d9d9; font-weight: bold; }
    .lf-t tr.gris-fonce td { background: #bfbfbf; font-weight: bold; }
    .lf-t tr.section td { background: #f2f2f2; font-weight: bold; font-style: italic; }
    .lf-t tr.hachure td { height: 10px; background: #fff repeating-linear-gradient(45deg, #fff 0 4px, #bfbfbf 4px 5px); }
    .lf-t td.saisie { background: #ddebf7; }
    .lf-t td.vide { background: #fff repeating-linear-gradient(45deg, #fff 0 4px, #d0d0d0 4px 5px); }
    .lf-t td.lib-retrait { padding-left: 14px; }
    .lf-t .neg { color: #000; }
    .lf-controle { margin-top: 6px; font-size: 8.5px; }
    .lf-controle .ok { color: #00602b; font-weight: bold; }
    .lf-controle .ko { color: #b00000; font-weight: bold; }
    .lf-pied { margin-top: 10px; font-size: 8px; }
    .lf-commentaire { margin-top: 12px; border: 1px solid #7f7f7f; min-height: 40px; padding: 4px 6px; font-size: 8.5px; }

    /* Couverture, garde, intercalaires */
    .lf-couv { border: 3px double #000; padding: 30px 26px; text-align: center; min-height: 900px; }
    .lf-couv .bande-o { height: 220px; width: 14px; background: #f28c28; float: left; }
    .lf-couv .bande-v { height: 220px; width: 14px; background: #009a49; float: left; clear: left; margin-top: 260px; }
    .lf-couv .ministere { font-weight: bold; font-size: 12px; line-height: 1.6; }
    .lf-couv .support { margin: 120px 30px 30px; border: 2px dashed #1f7a8c; padding: 22px; font-size: 21px; font-weight: bold; color: #1f7a8c; line-height: 1.4; }
    .lf-couv .systeme { font-size: 24px; font-weight: bold; color: #e46c0a; text-decoration: underline; margin-top: 40px; }
    .lf-couv .entite { margin-top: 90px; font-size: 13px; font-weight: bold; }
    .lf-inter { border: 3px double #00602b; min-height: 900px; text-align: center; }
    .lf-inter div { padding-top: 380px; font-size: 20px; font-weight: bold; color: #00602b; padding-left: 50px; padding-right: 50px; line-height: 1.5; }
    .lf-garde td { padding: 4px 6px; }
    .lf-coche { display: inline-block; width: 12px; height: 12px; border: 1px solid #000; text-align: center; line-height: 12px; font-size: 10px; font-weight: bold; }

    /* Noir et blanc */
    .lf-nb .lf-titre, .lf-nb .lf-inter div { color: #000; }
    .lf-nb .lf-inter { border-color: #000; }
    .lf-nb .lf-t thead th { background: #e6e6e6; }
    .lf-nb .lf-t td.saisie { background: #fff; }
    .lf-nb .lf-couv .bande-o, .lf-nb .lf-couv .bande-v { background: #9a9a9a; }
    .lf-nb .lf-couv .support { color: #000; border-color: #000; }
    .lf-nb .lf-couv .systeme { color: #000; }
    .lf-nb .lf-controle .ok, .lf-nb .lf-controle .ko { color: #000; }
</style>
<style>
    .lf-t-compact { font-size: 6.6px; }
    .lf-t-compact th, .lf-t-compact td { padding: 2px 3px; }
    .lf-t-compact thead th { font-size: 6.4px; }
    .lf-t-compact td.m { width: auto; }
    .lf-t-compact td.ref { width: 18px; }
    .lf-t-compact td.note { width: 18px; }
    .lf-pdf .lf-ecran { display: none; }
</style>
<style>
    .lf-input { width: 100%; border: 0; background: transparent; text-align: right; font: inherit; font-weight: bold; padding: 0; }
    .lf-input::placeholder { color: #000; font-weight: normal; opacity: .75; }
    .lf-input:focus { outline: 1px solid #2563eb; background: #fff; }
</style>
