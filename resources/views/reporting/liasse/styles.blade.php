{{-- Feuilles de la liasse DGI : une feuille = une page A4, mêmes cotes (mm) à l'écran et dans le PDF.
     dompdf : tableaux et positionnement absolu, pas de flex ni de grid. --}}
@php $lfFont = fn ($f) => !empty($pdf) ? public_path('fonts/liasse/' . $f) : asset('fonts/liasse/' . $f); @endphp
<style>
    @font-face { font-family: 'Carlito'; font-style: normal; font-weight: normal; src: url('{{ $lfFont('Carlito-Regular.ttf') }}') format('truetype'); }
    @font-face { font-family: 'Carlito'; font-style: normal; font-weight: bold; src: url('{{ $lfFont('Carlito-Bold.ttf') }}') format('truetype'); }
    .lf-cal, .lf-cal * { font-family: Carlito, Calibri, sans-serif; }
    .lf-feuille { position: relative; width: 210mm; height: 296.6mm; overflow: hidden; background: #fff; color: #000;
        font-family: Helvetica, Arial, 'Liberation Sans', sans-serif; font-size: 7.6pt; line-height: 1.2; box-sizing: border-box; }
    .lf-feuille * { box-sizing: border-box; }
    .lf-feuille table { border-collapse: collapse; }
    .lf-abs { position: absolute; }
    .lf-num { position: absolute; top: 19.2mm; left: 0; width: 210mm; text-align: center; font-size: 8.5pt; }
    .lf-cadre { position: absolute; top: 23.4mm; right: 18mm; width: 30.5mm; padding: 1.3mm 1mm; border: 0.25mm solid #808080; border-left-width: 0.5mm;
        text-align: center; font-size: 6.6pt; line-height: 1.25; }
    .lf-ident { position: absolute; left: 18.5mm; top: 30.4mm; width: 173.5mm; height: 17mm; font-size: 7.6pt; }
    .lf-ident div { position: absolute; height: 4.2mm; line-height: 4mm; white-space: nowrap; overflow: hidden; }
    .lf-ident .v { border-bottom: 0.2mm dashed #7f7f7f; font-weight: bold; }
    .lf-corps { position: absolute; left: 18mm; top: 49mm; width: 174mm; }
    .lf-titre { text-align: center; font-size: 10.2pt; font-weight: bold; color: #006600; margin: 0 0 2.6mm; white-space: nowrap; }

    /* Tableaux */
    .lf-t { width: 100%; font-size: 6.9pt; }
    .lf-t th, .lf-t td { border: 0.2mm solid #808080; padding: 0.5mm 1mm; vertical-align: middle; overflow: hidden; }
    .lf-t thead th, .lf-t th.h { background: #d9e1f2; font-weight: normal; text-align: center; }
    .lf-t td.c { text-align: center; }
    .lf-t td.m { text-align: right; white-space: nowrap; }
    .lf-t td.b, .lf-t tr.b td { font-weight: bold; }
    .lf-t tr.t td { background: #d9d9d9; font-weight: bold; }
    .lf-t tr.g td { background: #bfbfbf; font-weight: bold; }
    .lf-t td.s { background: #ddebf7; }
    .lf-t td.hach { background: #d0cece url('{{ !empty($pdf) ? public_path('images/liasse/hachures.png') : asset('images/liasse/hachures.png') }}') repeat; }
    .lf-t td.code { background: #e7e6e6; text-align: center; font-weight: bold; }
    .lf-t td.vide, .lf-t th.vide { border: 0; background: transparent; }
    .lf-t .r { padding-left: 2.6mm; }
    .lf-pied { font-size: 6.2pt; font-family: 'Times New Roman', Times, serif; margin-top: 0.6mm; line-height: 1.25; }
    .lf-com { font-family: 'Times New Roman', Times, serif; font-size: 6.6pt; margin-top: 0.6mm; white-space: pre-line; }
    .lf-com b { font-family: 'Times New Roman', Times, serif; }
    .lf-coche { display: inline-block; width: 4mm; height: 3.6mm; border: 0.25mm solid #000; text-align: center; line-height: 3.4mm; font-weight: bold; font-size: 7.5pt; }

    /* Feuilles reprises du classeur modèle */
    .lf-m { border-collapse: collapse; }
    .lf-m td { padding: 0 0.4mm; overflow: hidden; line-height: 1.12; border: 0; }

    /* Couverture */
    .lf-couv-cadre1 { position: absolute; left: 15.9mm; top: 17mm; width: 180mm; height: 262.8mm; border: 0.55mm solid #000; }
    .lf-couv-cadre2 { position: absolute; left: 17.8mm; top: 18.7mm; width: 176.2mm; height: 259.3mm; border: 0.35mm solid #000; }
    .lf-couv-o { position: absolute; left: 18mm; top: 19.3mm; width: 19.6mm; height: 82.3mm; background: #e39c1d; }
    .lf-couv-v { position: absolute; left: 18mm; top: 182mm; width: 19.6mm; height: 96.4mm; background: #548235; }
    .lf-couv-min { position: absolute; left: 40mm; width: 125.6mm; text-align: center; font-family: 'Times New Roman', Times, serif; font-weight: bold; font-size: 11pt; }
    .lf-couv-liasse { position: absolute; left: 18mm; top: 162.6mm; width: 176mm; text-align: center; font-family: "Times New Roman", Times, serif; font-weight: bold;
        font-size: 20.5pt; color: #e39c1d; text-decoration: underline; }
    .lf-couv-exp { position: absolute; left: 40mm; width: 152mm; text-align: center; font-family: 'Times New Roman', Times, serif; font-weight: bold; font-size: 13pt; }
    .lf-couv-exp-titre { font-size: 12pt; text-decoration: underline; letter-spacing: 0.3mm; }
    .lf-couv-lib { position: absolute; left: 42mm; width: 74mm; height: 5.6mm; line-height: 5.6mm; font-family: 'Times New Roman', Times, serif; font-weight: bold; font-size: 9.6pt; white-space: nowrap; }
    .lf-couv-val { position: absolute; left: 117mm; width: 73mm; height: 5.8mm; line-height: 5.6mm; font-weight: bold; font-size: 10pt; white-space: nowrap; overflow: hidden;
        border-bottom: 0.25mm dotted #000; padding-left: 1mm; }

    /* Intercalaires */
    .lf-inter-txt { position: absolute; left: 20mm; width: 170mm; text-align: center; font-weight: bold; font-family: 'Times New Roman', Times, serif; }

    /* Noir et blanc */
    .lf-nb .lf-titre { color: #000; }
    .lf-nb .lf-t thead th, .lf-nb .lf-t th.h { background: #e6e6e6; }
    .lf-nb .lf-t td.s { background: #f2f2f2; }
    .lf-nb .lf-couv-o { background: #a6a6a6; }
    .lf-nb .lf-couv-v { background: #6e6e6e; }
    .lf-nb .lf-couv-liasse { color: #555; }

    /* Saisie à l'écran (masquée dans le PDF) */
    .lf-input { width: 100%; border: 0; background: transparent; font: inherit; padding: 0; margin: 0; color: inherit; }
    .lf-input.m { text-align: right; }
    .lf-input:focus { outline: 0.3mm solid #2563eb; background: #fff; }
    .lf-pdf .lf-ecran { display: none; }
</style>
