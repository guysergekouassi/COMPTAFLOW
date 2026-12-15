<!DOCTYPE html>
{{-- Version imprimable du guide (A4), rendue par Chromium : php artisan guide:pdf.
     Même contenu et mêmes styles que la page /guide ; pas de barre, de recherche ni de boutons.
     Les numéros de page du sommaire sont posés par tools/guide-pdf.mjs (deux passes). --}}
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Guide d'utilisation de ComptaFlow</title>
<meta name="author" content="DC-KNOWING">
<meta name="subject" content="Guide d'utilisation pas à pas de ComptaFlow">
@include('guides.partials.styles', ['police' => $police])
<style>
@page{size:A4;margin:20mm 15mm 18mm 15mm;
  @top-left{content:"ComptaFlow · Guide d'utilisation";font:700 8.5pt 'Inter Variable',sans-serif;color:#1f5ae0;vertical-align:bottom;padding-bottom:3mm;border-bottom:.4pt solid #d6deeb}
  @top-right{content:"Édition du {{ $dateEdition }}";font:500 8.5pt 'Inter Variable',sans-serif;color:#5a6a86;vertical-align:bottom;padding-bottom:3mm;border-bottom:.4pt solid #d6deeb}
  @bottom-left{content:"DC-KNOWING · 07 67 13 19 93 · it.dcknowing@gmail.com";font:500 8pt 'Inter Variable',sans-serif;color:#8a99b5;vertical-align:top;padding-top:3mm;border-top:.4pt solid #d6deeb}
  @bottom-right{content:"Page " counter(page) " / " counter(pages);font:700 8.5pt 'Inter Variable',sans-serif;color:#081a42;vertical-align:top;padding-top:3mm;border-top:.4pt solid #d6deeb}
}
@page couverture{margin:0;@top-left{content:none;border:0}@top-right{content:none;border:0}@bottom-left{content:none;border:0}@bottom-right{content:none;border:0}}
html,body{background:#fff}
body{font-size:10.5pt;line-height:1.6}
/* Couverture */
.couv{page:couverture;height:297mm;width:210mm;position:relative;overflow:hidden;color:#fff;
  background:radial-gradient(120mm 90mm at 85% 8%,rgba(76,134,255,.55),transparent 70%),radial-gradient(140mm 110mm at 0% 100%,rgba(23,96,216,.6),transparent 70%),linear-gradient(160deg,#081a42 0%,#0d2a66 55%,#123a8f 100%)}
.couv .in{position:absolute;inset:0;padding:30mm 22mm;display:flex;flex-direction:column}
.couv .logo{display:flex;align-items:center;gap:5mm;font:800 20pt var(--font-t)}
.couv .logo svg{width:20mm;height:20mm}
.couv h1{font:800 40pt/1.05 var(--font-t);letter-spacing:-.03em;margin:auto 0 6mm}
.couv p{font:500 13pt/1.6 var(--font-b);color:#c7d6f6;margin:0;max-width:150mm}
.couv .bas{margin-top:22mm;display:flex;justify-content:space-between;align-items:flex-end;border-top:.6pt solid rgba(255,255,255,.3);padding-top:6mm;font:600 10pt var(--font-b);color:#dbe6ff}
.couv .bas b{display:block;font:800 12pt var(--font-t);color:#fff}
/* Sommaire */
.sommaire{break-after:page}
.sommaire h2{font:800 24pt var(--font-t);color:var(--navy);letter-spacing:-.03em;margin:0 0 4mm}
.sommaire .som-p{font:800 8.5pt var(--font-b);letter-spacing:.14em;text-transform:uppercase;color:var(--blue);margin:5mm 0 1.5mm}
.sommaire a{display:flex;align-items:baseline;gap:2.5mm;text-decoration:none;color:var(--ink);font-size:10.5pt;padding:1.1mm 0}
.sommaire a .n{flex:none;width:7mm;height:7mm;border-radius:2mm;background:var(--blue-50);color:var(--blue);display:inline-grid;place-items:center;font:800 8.5pt var(--font-t);align-self:center}
.sommaire a .pt{flex:1;border-bottom:.8pt dotted #b9c6dc;transform:translateY(-1.2mm)}
.sommaire a .pg{font:700 10pt var(--font-t);color:var(--navy);min-width:8mm;text-align:right}
/* Contenu */
.content{max-width:none}
.intro{break-inside:avoid}
/* Une partie commence sur une nouvelle page ; les chapitres s'enchaînent (pas de pages à moitié vides). */
.partie{break-before:page;margin:0 0 6mm}
.intro+.partie{break-before:auto;margin-top:8mm}
.chap{padding:7mm 0 2mm;margin-top:3mm;border-top:.6pt solid var(--line)}
.partie+.chap{padding-top:0;margin-top:0;border-top:0}
.chap-head{break-after:avoid;break-inside:avoid}
.chap h2{font-size:19pt}
.chap h3{font-size:13pt;break-after:avoid}
.where{break-after:avoid}
.steps>li,.tip,.warn,.note,.err,.faq,table.t tr,dl.gloss dt,dl.gloss dd{break-inside:avoid}
.shot{break-inside:avoid;box-shadow:none;margin:4mm 0}
.shot img{width:auto;max-width:100%;max-height:140mm;margin:0 auto}
.shot.etroit{max-width:110mm}.shot.moyen{max-width:140mm}
.duo{gap:4mm}
dl.gloss dt{break-after:avoid}
.done-btn{display:none}
a[href^="http"]{color:inherit;text-decoration:none}
</style>
</head>
<body>
@include('guides.partials.icones')

<section class="couv"><div class="in">
    <div class="logo"><svg aria-hidden="true"><use href="#logo"/></svg>ComptaFlow</div>
    <h1>Guide d'utilisation<br>de A à Z</h1>
    <p>Pas à pas, pour débuter : créer son compte, paramétrer le dossier, saisir, éditer les états, produire la liasse fiscale SN / SMT et le fichier XML DGI, clôturer l'exercice.</p>
    <div class="bas">
        <div><b>DC-KNOWING</b>Assistance : 07 67 13 19 93 · it.dcknowing@gmail.com</div>
        <div style="text-align:right"><b>Édition du {{ $dateEdition }}</b>{{ count($chapitres) }} chapitres · captures de l'application</div>
    </div>
</div></section>

<nav class="sommaire" aria-label="Sommaire">
    <h2>Sommaire</h2>
    @foreach($parties as $partie => $liste)
        <div class="som-p">{{ $partie }}</div>
        @foreach($liste as $ancre => $titre)
            <a href="#{{ $ancre }}"><span class="n">{{ $chapitres[$ancre][0] }}</span><span>{{ $titre }}</span><span class="pt"></span><span class="pg" data-page-de="{{ $ancre }}">–</span></a>
        @endforeach
    @endforeach
</nav>

<main class="content">
    @include('guides.partials.contenu', ['pdf' => true])
</main>
</body>
</html>
