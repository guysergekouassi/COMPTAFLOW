<!doctype html>
<html lang="fr" class="layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')
@php
    $url = rtrim((string) config('app.url'), '/');
    $lienPayload = fn ($cle) => Route::has('superadmin.payloads.download') ? route('superadmin.payloads.download', $cle) : '#';
@endphp
<style>
    .dci { --b:#1e40af; --b2:#2563eb; --bl:#eff4ff; --line:#e5eaf2; --mut:#64748b; --ink:#0f172a; color:var(--ink); }
    .dci-top { display:flex; flex-wrap:wrap; gap:12px; align-items:center; margin-bottom:18px; }
    .content-wrapper .dci-top > * { width:auto !important; max-width:none !important; }
    .dci-top p { flex:1 1 360px; margin:0; color:var(--mut); font-size:13.5px; }
    .dci-btn { border:0; border-radius:10px; padding:8px 14px; font-weight:700; font-size:12.5px; display:inline-flex; align-items:center; gap:7px; text-decoration:none; white-space:nowrap; }
    .dci-btn.pri { background:var(--b2); color:#fff; } .dci-btn.pri:hover { background:var(--b); color:#fff; }
    .dci-btn.sec { background:#fff; color:#1e293b; border:1px solid var(--line); } .dci-btn.sec:hover { background:#f8fafc; color:#1e293b; }
    .dci-layout { display:grid; grid-template-columns:230px minmax(0,1fr); gap:22px; align-items:start; }
    @media (max-width:1100px) { .dci-layout { grid-template-columns:minmax(0,1fr); } .dci-toc { display:none; } }
    .dci-toc { position:sticky; top:16px; background:#fff; border:1px solid var(--line); border-radius:16px; padding:12px; }
    .dci-toc h6 { font-size:11px; letter-spacing:.08em; text-transform:uppercase; color:var(--mut); font-weight:800; margin:4px 8px 8px; }
    .dci-toc a { display:flex; gap:10px; align-items:center; padding:7px 8px; border-radius:9px; font-size:12.5px; color:#1e293b; text-decoration:none; font-weight:600; }
    .dci-toc a:hover, .dci-toc a.on { background:var(--bl); color:var(--b); }
    .dci-toc a .n { width:20px; height:20px; border-radius:6px; background:#f1f5f9; display:grid; place-items:center; font-size:10.5px; font-weight:800; color:var(--mut); flex:0 0 20px; }
    .dci-toc a.on .n { background:var(--b2); color:#fff; }
    .dci-sec { background:#fff; border:1px solid var(--line); border-radius:18px; padding:24px 26px; margin-bottom:18px; scroll-margin-top:16px; }
    .dci-sec > h2 { font-size:18px !important; font-weight:800 !important; margin:0 0 4px !important; display:flex; gap:10px; align-items:center; }
    .dci-sec > h2 .ic { width:34px; height:34px; border-radius:10px; background:var(--bl); color:var(--b); display:grid; place-items:center; font-size:15px; }
    .dci-sec > .lead { color:var(--mut); font-size:13.5px; margin:0 0 16px; }
    .dci-sec h3 { font-size:14px !important; font-weight:800 !important; margin:18px 0 8px !important; }
    .dci-sec p, .dci-sec li { font-size:13.5px; line-height:1.6; color:#1e293b; }
    .dci-sec code { background:#f1f5f9; color:#0f3a8a; padding:1px 6px; border-radius:6px; font-size:12.5px; }
    .dci-two { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
    @media (max-width:900px) { .dci-two { grid-template-columns:minmax(0,1fr); } }
    .dci-box { border:1px solid var(--line); border-radius:14px; padding:16px; background:#fbfcfe; }
    .dci-box h4 { font-size:14px !important; font-weight:800 !important; margin:0 0 6px !important; display:flex; align-items:center; gap:8px; }
    .dci-box ul { margin:0; padding-left:18px; }
    .dci-flow { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; counter-reset:f; }
    @media (max-width:1000px) { .dci-flow { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    .dci-flow div { position:relative; border:1px solid var(--line); border-radius:14px; padding:14px 14px 12px; background:#fff; font-size:12.5px; color:#334155; }
    .dci-flow div::before { counter-increment:f; content:counter(f); width:24px; height:24px; border-radius:50%; background:var(--b2); color:#fff; font-weight:800; font-size:12px; display:grid; place-items:center; margin-bottom:8px; }
    .dci-flow strong { display:block; color:var(--ink); font-size:13px; margin-bottom:3px; }
    .dci-pre { background:#0f172a; color:#e2e8f0; border-radius:12px; padding:14px 16px; font:12px/1.6 ui-monospace,SFMono-Regular,Menlo,monospace; white-space:pre-wrap; overflow-wrap:anywhere; margin:8px 0 0; }
    .dci-pre .c { color:#94a3b8; }
    .dci-tab { width:100%; border-collapse:separate; border-spacing:0; font-size:13px; }
    .dci-tab th { font-size:11px; text-transform:uppercase; letter-spacing:.05em; color:var(--mut); font-weight:800; padding:8px 10px; border-bottom:1px solid var(--line); background:#f8fafc; text-align:left; }
    .dci-tab td { padding:9px 10px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
    .dci-tag { display:inline-block; font-size:10.5px; font-weight:800; border-radius:999px; padding:2px 9px; }
    .dci-tag.ok { background:#ecfdf5; color:#047857; } .dci-tag.todo { background:#fff7ed; color:#c2410c; } .dci-tag.cible { background:var(--bl); color:var(--b); }
    .dci-doc { display:flex; gap:12px; align-items:center; padding:12px 0; border-bottom:1px solid #f1f5f9; }
    .content-wrapper .dci-doc > * { width:auto !important; }
    .dci-doc .t { flex:1; min-width:0; }
    .dci-doc .t strong { display:block; font-size:13.5px; }
    .dci-doc .t span { font-size:12px; color:var(--mut); }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
<div class="layout-container">
@include('components.sidebar')
<div class="layout-page">
@include('components.header', ['page_title' => 'Documentation des intégrations'])
<div class="content-wrapper">
<div class="container-xxl flex-grow-1 container-p-y">
<div class="dci">
    <div class="dci-top">
        <p>Comment les applications de la Suite FLOW et les éditeurs externes se relient à COMPTAFLOW et y déversent leurs écritures. Établi d'après le code en service (routes API, contrôleurs) et l'état de la liaison SELFLOW.</p>
        @if(Route::has('superadmin.payloads.index'))<a class="dci-btn pri" href="{{ route('superadmin.payloads.index') }}"><i class="fa-solid fa-file-code"></i> Contrats de payload</a>@endif
        @if(Route::has('superadmin.applications.index'))<a class="dci-btn sec" href="{{ route('superadmin.applications.index') }}"><i class="fa-solid fa-diagram-project"></i> Applications &amp; liaisons</a>@endif
    </div>

    <div class="dci-layout">
        <nav class="dci-toc">
            <h6>Sommaire</h6>
            <a href="#principe"><span class="n">1</span> Le principe</a>
            <a href="#maison"><span class="n">2</span> Lier une app maison</a>
            <a href="#cible"><span class="n">3</span> À faire côté application</a>
            <a href="#externes"><span class="n">4</span> Apps externes</a>
            <a href="#deverser"><span class="n">5</span> Déverser les écritures</a>
            <a href="#securite"><span class="n">6</span> Sécurité</a>
            <a href="#selflow"><span class="n">7</span> État SELFLOW</a>
            <a href="#references"><span class="n">8</span> Documents de référence</a>
        </nav>

        <div>
            <section class="dci-sec" id="principe">
                <h2><span class="ic"><i class="fa-solid fa-compass"></i></span> Le principe</h2>
                <p class="lead">COMPTAFLOW est l'application d'écritures comptables : les autres applications y déversent, COMPTAFLOW tient les livres.</p>
                <div class="dci-two">
                    <div class="dci-box">
                        <h4><i class="fa-solid fa-house-signal text-primary"></i> Apps maison — la Suite FLOW</h4>
                        <ul>
                            <li>SELFLOW, Contact Flow, RH-FLOW… : indépendantes, mais reliées.</li>
                            <li>Liaison par un code <code>NOMAPP:CODE</code>, puis association des dossiers un à un.</li>
                            <li>Plusieurs dossiers possibles ; un jeton par dossier.</li>
                        </ul>
                    </div>
                    <div class="dci-box">
                        <h4><i class="fa-solid fa-plug text-primary"></i> Apps externes — éditeurs tiers</h4>
                        <ul>
                            <li>Une entreprise externe qui veut envoyer ses écritures.</li>
                            <li>Client ID + secret, et les contrats de payload.</li>
                            <li>Un seul dossier dédié ; ne voit jamais les autres dossiers.</li>
                        </ul>
                    </div>
                </div>
                <h3>Ce qui circule</h3>
                <p>Dans un seul sens : l'application <strong>envoie</strong> à COMPTAFLOW son référentiel (plan comptable, journaux, tiers), puis ses <strong>écritures</strong> (le payload principal), puis la pièce PDF de chaque opération. COMPTAFLOW reconnaît seul l'application, le dossier et l'exercice à la réception.</p>
            </section>

            <section class="dci-sec" id="maison">
                <h2><span class="ic"><i class="fa-solid fa-handshake-simple"></i></span> Lier une application maison</h2>
                <p class="lead">Quatre gestes, sans fichier de configuration ni secret partagé à la main.</p>
                <div class="dci-flow">
                    <div><strong>Ajouter l'application</strong>Le Super Admin saisit son nom et son URL dans « Applications &amp; liaisons ».</div>
                    <div><strong>Copier le code</strong>COMPTAFLOW affiche <code>RH-FLOW:cf_link_…</code>, une seule fois, valable 1 an.</div>
                    <div><strong>Coller chez la cible</strong>L'application rappelle COMPTAFLOW (code + son URL) : la liaison est établie aussitôt.</div>
                    <div><strong>Lier les dossiers</strong>Clic sur un dossier COMPTAFLOW, puis sur le dossier de la cible : « Lier ».</div>
                </div>
                <h3>Les deux codes</h3>
                <table class="dci-tab">
                    <thead><tr><th>Code</th><th>Qui le génère</th><th>Qui le colle / le présente</th><th>Usage</th></tr></thead>
                    <tbody>
                        <tr><td><code>NOMAPP:cf_link_…</code></td><td>COMPTAFLOW</td><td>Collé dans l'application cible</td><td>Établir la liaison ; lire les paires de dossiers ; présenté par COMPTAFLOW quand il liste les dossiers de la cible.</td></tr>
                        <tr><td><code>COMPTAFLOW:…</code></td><td>L'application cible</td><td>Envoyé au rappel (<code>partner_code</code>) ou collé par le Super Admin</td><td>Présenté par COMPTAFLOW à la cible (<code>X-Integration-Partner-Code</code>) : la cible sait que l'appel vient bien de COMPTAFLOW.</td></tr>
                    </tbody>
                </table>
            </section>

            <section class="dci-sec" id="cible">
                <h2><span class="ic"><i class="fa-solid fa-list-check"></i></span> À faire côté application cible</h2>
                <p class="lead">Ce que RH-FLOW, Contact Flow ou toute app de la Suite doit implémenter pour se lier à COMPTAFLOW.</p>
                <table class="dci-tab">
                    <thead><tr><th>#</th><th>Élément</th><th>Détail</th></tr></thead>
                    <tbody>
                        <tr><td>1</td><td>Écran « Lier COMPTAFLOW »</td><td>Deux champs : adresse de COMPTAFLOW (<code>{{ $url }}</code>) et code <code>NOMAPP:CODE</code>. Optionnel : afficher un code <code>COMPTAFLOW:…</code> généré par l'application.</td></tr>
                        <tr><td>2</td><td>Rappel de liaison</td><td><code>POST {COMPTAFLOW}/api/integration/pairing/redeem</code> avec <code>pairing_code</code>, <code>app_url</code>, <code>partner_code</code>. Stocker chiffrés <code>client_id</code> / <code>client_secret</code> reçus, et le code.</td></tr>
                        <tr><td>3</td><td>Catalogue des dossiers</td><td><code>GET {APP}/api/integration/companies</code> en HTTPS : vérifier <code>X-Integration-Pairing-Code</code> (et <code>X-Integration-Partner-Code</code>), répondre <code>{"data":[{"id","name"}]}</code> avec SES dossiers.</td></tr>
                        <tr><td>4</td><td>Lire les paires</td><td><code>GET {COMPTAFLOW}/api/integration/dossiers</code> avec le code : savoir quel dossier COMPTAFLOW correspond à chacun des siens.</td></tr>
                        <tr><td>5</td><td>Jeton puis dépôts</td><td><code>POST /api/integration/token</code> (par dossier), puis référentiel, écritures, pièces avec <code>Authorization: Bearer</code>, <code>X-Request-Timestamp</code>, <code>X-Request-Nonce</code>.</td></tr>
                    </tbody>
                </table>
                <pre class="dci-pre"><span class="c"># Rappel de liaison (étape 2)</span>
curl -X POST {{ $url }}/api/integration/pairing/redeem \
  -H "Content-Type: application/json" \
  -d '{"pairing_code":"RH-FLOW:cf_link_…","app_url":"https://rh.dc-knowing.com","partner_code":"COMPTAFLOW:…"}'</pre>
                <p class="mt-3 mb-0">Le détail complet (réponses, codes d'erreur) est dans le contrat 1 : <a href="{{ $lienPayload('liaison') }}">télécharger « Liaison &amp; authentification »</a>.</p>
            </section>

            <section class="dci-sec" id="externes">
                <h2><span class="ic"><i class="fa-solid fa-plug"></i></span> Applications externes</h2>
                <p class="lead">Une entreprise externe qui veut déverser ses écritures.</p>
                <ol>
                    <li>Le Super Admin l'enregistre (onglet « Apps externes ») : Client ID et secret s'affichent une seule fois.</li>
                    <li>Son dossier dédié est créé par le Super Admin, ou demandé par l'application (<code>POST /api/integration/external/company-requests</code>) puis accepté ; le gérant reçoit un lien d'activation.</li>
                    <li>L'éditeur reçoit les contrats de payload et demande un jeton par <code>POST /api/integration/token</code> (sans <code>company_id</code> : son dossier est unique).</li>
                </ol>
            </section>

            <section class="dci-sec" id="deverser">
                <h2><span class="ic"><i class="fa-solid fa-file-invoice-dollar"></i></span> Déverser les écritures</h2>
                <p class="lead">Trois envois, dans cet ordre. Chacun a son contrat téléchargeable.</p>
                <table class="dci-tab">
                    <thead><tr><th>Envoi</th><th>Route</th><th>Règles clés</th><th></th></tr></thead>
                    <tbody>
                        <tr><td><strong>Référentiel</strong></td><td><code>POST /api/external/referentiel/deverser</code></td><td>Passe par le module d'import ; numéro d'origine conservé ; rien n'est écrasé ni supprimé.</td><td><a href="{{ $lienPayload('referentiel') }}">TXT</a></td></tr>
                        <tr><td><strong>Écritures</strong></td><td><code>POST /api/external/ecritures/deverser</code></td><td>Une opération équilibrée par appel, <code>atomique: true</code> ; un compte par ligne ; exercice choisi par la date ; <code>cle_source</code> unique (idempotence).</td><td><a href="{{ $lienPayload('ecritures') }}">TXT</a></td></tr>
                        <tr><td><strong>Pièce PDF</strong></td><td><code>POST /api/external/pieces-justificatives/deverser</code></td><td>Même <code>operation_source</code> que les écritures ; PDF ≤ 10 Mo ; empreinte SHA-256.</td><td><a href="{{ $lienPayload('pieces') }}">TXT</a></td></tr>
                    </tbody>
                </table>
            </section>

            <section class="dci-sec" id="securite">
                <h2><span class="ic"><i class="fa-solid fa-shield-halved"></i></span> Sécurité</h2>
                <div class="dci-two">
                    <div class="dci-box"><h4>Secrets</h4><ul>
                        <li>Code de liaison : empreinte SHA-256 en base ; copie chiffrée (clé de l'application) seulement pour appeler la cible.</li>
                        <li>Client secret : haché, affiché une seule fois ; jetons Bearer d'une heure, hachés.</li>
                        <li>« Générer un nouveau code » ou « Nouveau secret » révoque les jetons en cours.</li>
                    </ul></div>
                    <div class="dci-box"><h4>Isolation des dossiers</h4><ul>
                        <li>Le dossier vient du jeton, jamais du JSON ; un <code>company_id</code> contradictoire est refusé (403).</li>
                        <li>Une application ne lit que SES paires de dossiers ; une app externe ne voit aucun autre dossier.</li>
                        <li>Un dossier n'est lié qu'à un seul dossier par application, et inversement.</li>
                    </ul></div>
                    <div class="dci-box"><h4>Débit et rejeu</h4><ul>
                        <li>Liaison 5/min, jeton 10/min, lecture des dossiers 30/min, dépôts 20 à 60/min.</li>
                        <li>Horodatage ±5 min et nonce unique par requête (409 si rejoué).</li>
                    </ul></div>
                    <div class="dci-box"><h4>Traçabilité</h4><ul>
                        <li>Chaque appel est journalisé (application, dossier, route, statut, durée), données sensibles masquées.</li>
                        <li>Consultable dans « Applications &amp; liaisons », par application.</li>
                    </ul></div>
                </div>
            </section>

            <section class="dci-sec" id="selflow">
                <h2><span class="ic"><i class="fa-solid fa-link"></i></span> État de la liaison SELFLOW</h2>
                <p class="lead">SELFLOW reste sur sa liaison historique par clé de dossier (<code>X-Company-Key</code>), gérée dans « Liaisons SELFLOW » et soumise au registre des applications (révocation, permissions, journal).</p>
                <table class="dci-tab">
                    <thead><tr><th>Sujet</th><th>État</th><th>Détail</th></tr></thead>
                    <tbody>
                        <tr><td>Référentiel</td><td><span class="dci-tag ok">En service</span></td><td>Passe par l'import COMPTAFLOW : longueur de compte, codes journaux, numérotation des tiers du dossier.</td></tr>
                        <tr><td>Opération entière</td><td><span class="dci-tag ok">En service</span></td><td>Déversement par opération (plus ligne par ligne), atomique : une ligne refusée annule tout.</td></tr>
                        <tr><td>Idempotence et exercice</td><td><span class="dci-tag ok">En service</span></td><td>Clé par ligne préfixée par la source ; exercice choisi par la date, exercice clos refusé.</td></tr>
                        <tr><td>Pièces justificatives</td><td><span class="dci-tag ok">En service</span></td><td>PDF envoyé après acceptation des écritures.</td></tr>
                        <tr><td>Écritures par le module d'import</td><td><span class="dci-tag todo">À faire</span></td><td>Un compte inconnu est encore créé à la volée au lieu de suivre le modèle de plan du dossier.</td></tr>
                        <tr><td>Analytique (point de vente)</td><td><span class="dci-tag todo">À faire</span></td><td>Envoyé par SELFLOW, pas encore lu par COMPTAFLOW.</td></tr>
                        <tr><td>Bascule d'exercice</td><td><span class="dci-tag todo">À faire</span></td><td>Aucune création automatique de l'exercice suivant, ni d'un côté ni de l'autre.</td></tr>
                        <tr><td>Passage au jeton Bearer</td><td><span class="dci-tag cible">Cible</span></td><td>SELFLOW pourra adopter la liaison par code comme les autres apps de la Suite.</td></tr>
                    </tbody>
                </table>
            </section>

            <section class="dci-sec" id="references">
                <h2><span class="ic"><i class="fa-solid fa-folder-open"></i></span> Documents de référence</h2>
                <p class="lead">Cahiers des charges d'origine, conservés pour l'historique. En cas d'écart, cette page et les contrats de payload font foi.</p>
                @foreach($documents as $document)
                    <div class="dci-doc">
                        <i class="fa-regular fa-file-lines text-primary fs-5"></i>
                        <div class="t"><strong>{{ $document['title'] }}</strong><span>{{ $document['description'] }}@if($document['updated_at']) · {{ $document['updated_at'] }}@endif</span></div>
                        @if($document['available'])
                            <a class="dci-btn sec" href="{{ route('superadmin.integration-docs.show', $document['slug']) }}"><i class="fa-regular fa-eye"></i> Consulter</a>
                            <a class="dci-btn sec" href="{{ route('superadmin.integration-docs.download', $document['slug']) }}"><i class="fa-solid fa-download"></i></a>
                        @else
                            <span class="text-muted small">Absent de ce déploiement</span>
                        @endif
                    </div>
                @endforeach
            </section>
        </div>
    </div>
</div>
</div>
</div>
</div>
</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const liens = [...document.querySelectorAll('.dci-toc a')];
    const obs = new IntersectionObserver(function (entrees) {
        entrees.forEach(function (e) {
            if (e.isIntersecting) liens.forEach(a => a.classList.toggle('on', a.getAttribute('href') === '#' + e.target.id));
        });
    }, { rootMargin: '-20% 0px -70% 0px' });
    document.querySelectorAll('.dci-sec').forEach(s => obs.observe(s));
});
</script>
</body>
</html>
