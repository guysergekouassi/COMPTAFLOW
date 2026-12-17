<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ ($section ?? null) === 'cgu' ? "Conditions d'utilisation" : 'Politique de confidentialité' }} · ComptaFlow</title>
<meta name="description" content="Politique de confidentialité et conditions générales d'utilisation de ComptaFlow, édité par DC-KNOWING (Abidjan, Côte d'Ivoire).">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/manrope@5.0.19/index.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/inter@5.0.18/index.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
:root{--navy:#081a42;--blue:#1f5ae0;--blue-50:#f1f6ff;--ink:#1b2a48;--muted:#5a6a86;--line:#e2e9f5;--soft:#f6f8fc;--warn:#8a5a00;--warn-bg:#fff6e0;
--font-t:'Manrope Variable',Manrope,system-ui,sans-serif;--font-b:'Inter Variable',Inter,system-ui,sans-serif}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;font:400 16px/1.75 var(--font-b);color:var(--ink);background:#fff}
a{color:var(--blue)}
:focus-visible{outline:3px solid #4c86ff;outline-offset:2px;border-radius:6px}
.top{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.9);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
.top .in{width:min(1200px,calc(100% - 32px));margin:auto;height:64px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.brand{display:flex;align-items:center;gap:10px;font:800 18px var(--font-t);color:var(--navy);text-decoration:none}
.brand svg{width:34px;height:34px}
.switch{display:flex;padding:4px;border-radius:11px;background:#eef2f9}
.switch a{padding:7px 12px;border-radius:8px;font:700 13px var(--font-t);color:var(--muted);text-decoration:none;white-space:nowrap}
.switch a.on{background:#fff;color:var(--navy);box-shadow:0 3px 10px -5px rgba(8,26,66,.3)}
.hero{background:linear-gradient(180deg,#f3f7ff,#fff);padding:56px 0 30px}
.hero .in{width:min(1200px,calc(100% - 32px));margin:auto}
.hero h1{font:800 clamp(30px,4vw,46px)/1.1 var(--font-t);letter-spacing:-.035em;color:var(--navy);margin:0 0 12px}
.hero p{color:var(--muted);max-width:720px;margin:0}
.meta{display:flex;flex-wrap:wrap;gap:8px 18px;margin-top:16px;font-size:13.5px;color:var(--muted)}
.meta span{display:inline-flex;gap:7px;align-items:center}
.layout{width:min(1200px,calc(100% - 32px));margin:20px auto 80px;display:grid;grid-template-columns:270px 1fr;gap:48px}
.toc{position:sticky;top:84px;align-self:start;max-height:calc(100vh - 100px);overflow:auto;padding-right:6px}
.toc h2{font:800 12px var(--font-b);letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin:18px 0 8px}
.toc h2:first-child{margin-top:0}
.toc ol{list-style:none;margin:0;padding:0;border-left:2px solid var(--line)}
.toc a{display:block;padding:5px 0 5px 14px;margin-left:-2px;border-left:2px solid transparent;color:#47587a;text-decoration:none;font-size:14px;line-height:1.4}
.toc a:hover{color:var(--blue)}
.toc a.on{border-color:var(--blue);color:var(--blue);font-weight:600}
article{max-width:780px;min-width:0}
.part{margin-bottom:56px}
.part>h2{font:800 30px var(--font-t);letter-spacing:-.03em;color:var(--navy);margin:0 0 6px;scroll-margin-top:90px}
.part>.lead{color:var(--muted);margin:0 0 20px}
section{scroll-margin-top:90px;padding:22px 0;border-top:1px solid var(--line)}
h3{font:800 20px var(--font-t);color:var(--navy);margin:0 0 10px;letter-spacing:-.02em}
h3 .n{display:inline-grid;place-items:center;width:28px;height:28px;margin-right:8px;border-radius:8px;background:var(--blue-50);color:var(--blue);font-size:13px;vertical-align:2px}
p{margin:0 0 12px}
ul{margin:0 0 12px;padding-left:20px}
li{margin:4px 0}
table{width:100%;border-collapse:collapse;font-size:14px;margin:8px 0 14px}
@media (max-width:700px){table{display:block;overflow-x:auto}}
th,td{text-align:left;padding:10px 12px;border-bottom:1px solid var(--line);vertical-align:top}
th{background:var(--soft);font:700 12.5px var(--font-b);color:#3b4b6b;text-transform:uppercase;letter-spacing:.04em}
.box{padding:14px 16px;border-radius:12px;background:var(--soft);border:1px solid var(--line);font-size:15px;margin:10px 0 14px}
.box.blue{background:var(--blue-50);border-color:#d3e1ff}
.contact{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.contact div{padding:16px;border-radius:14px;border:1px solid var(--line)}
.contact b{display:block;font-family:var(--font-t);color:var(--navy)}
footer{border-top:1px solid var(--line);padding:26px 0;color:var(--muted);font-size:13.5px}
footer .in{width:min(1200px,calc(100% - 32px));margin:auto;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
.totop{position:fixed;right:18px;bottom:18px;width:44px;height:44px;border-radius:12px;border:1px solid var(--line);background:#fff;color:var(--navy);box-shadow:0 8px 20px -10px rgba(8,26,66,.4);display:grid;place-items:center;opacity:0;pointer-events:none;transition:.3s;text-decoration:none}
.totop.show{opacity:1;pointer-events:auto}
@media (max-width:900px){
  .layout{grid-template-columns:1fr;gap:10px}
  .toc{position:static;max-height:none;padding:14px 16px;border:1px solid var(--line);border-radius:14px;background:var(--soft)}
  .toc ol{columns:1}
  .contact{grid-template-columns:1fr}
  .switch a{padding:7px 9px;font-size:12px}
  .brand span{display:none}
}
@media print{.top,.toc,.totop{display:none}.layout{display:block}section{break-inside:avoid}}
@media (prefers-reduced-motion:reduce){html{scroll-behavior:auto}*{transition:none!important}}
</style>
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
  <linearGradient id="lg-logo" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#4c91ff"/><stop offset=".5" stop-color="#1760d8"/><stop offset="1" stop-color="#07317e"/></linearGradient>
  <symbol id="logo" viewBox="0 0 386 386"><rect width="386" height="386" rx="86" fill="url(#lg-logo)"/><g transform="translate(46 76)" fill="none" stroke="#fff" stroke-linecap="round"><path d="M182 23a119 119 0 1 0 0 210" stroke-width="31"/><path d="M126 82v103m52-103v103" stroke-width="29"/><path d="M235 81q35 44 0 88M259 57q55 67 0 136" stroke-width="16"/></g></symbol>
</defs></svg>

<header class="top"><div class="in">
  <a class="brand" href="{{ route('landing.index') }}"><svg aria-hidden="true"><use href="#logo"/></svg><span>ComptaFlow</span></a>
  <nav class="switch" aria-label="Documents"><a href="#confidentialite" id="sw-conf" class="on">Confidentialité</a><a href="#cgu" id="sw-cgu">Conditions d'utilisation</a></nav>
</div></header>

<div class="hero"><div class="in">
  <h1>Vos données, vos comptes, nos engagements</h1>
  <p>Comment ComptaFlow traite les données personnelles et comptables, et les règles d'utilisation du service. Textes établis au regard du droit ivoirien, notamment la loi n°2013-450 du 19 juin 2013 relative à la protection des données à caractère personnel.</p>
  <div class="meta"><span><i class="fa-regular fa-calendar"></i> Version du 14/12/2026</span><span><i class="fa-solid fa-building"></i> Éditeur : DC-KNOWING, Abidjan</span><span><i class="fa-solid fa-scale-balanced"></i> Droit applicable : Côte d'Ivoire</span></div>
</div></div>

<div class="layout">
  <nav class="toc" aria-label="Sommaire">
    <h2>Confidentialité</h2>
    <ol>
      <li><a href="#c1">Responsable du traitement</a></li>
      <li><a href="#c2">Données traitées</a></li>
      <li><a href="#c3">Finalités et bases légales</a></li>
      <li><a href="#c4">Hébergement</a></li>
      <li><a href="#c5">Cloisonnement par entreprise</a></li>
      <li><a href="#c6">Intelligence artificielle et sous-traitants</a></li>
      <li><a href="#c7">Liaisons avec d'autres applications</a></li>
      <li><a href="#c8">Transferts hors de Côte d'Ivoire</a></li>
      <li><a href="#c9">Durées de conservation</a></li>
      <li><a href="#c10">Sécurité</a></li>
      <li><a href="#c11">Vos droits</a></li>
      <li><a href="#c12">Cookies</a></li>
      <li><a href="#c13">Contact et réclamation</a></li>
    </ol>
    <h2>Conditions d'utilisation</h2>
    <ol>
      <li><a href="#u1">Objet et acceptation</a></li>
      <li><a href="#u2">Comptes et accès</a></li>
      <li><a href="#u3">Essai gratuit et abonnements</a></li>
      <li><a href="#u4">Cabinets et entreprises</a></li>
      <li><a href="#u5">Responsabilité comptable et fiscale</a></li>
      <li><a href="#u6">Usage de l'IA</a></li>
      <li><a href="#u7">Propriété des données et réversibilité</a></li>
      <li><a href="#u8">Disponibilité et assistance</a></li>
      <li><a href="#u9">Suspension et résiliation</a></li>
      <li><a href="#u10">Responsabilité</a></li>
      <li><a href="#u11">Droit applicable et litiges</a></li>
    </ol>
  </nav>

  <article>
    <!-- ================= CONFIDENTIALITÉ ================= -->
    <div class="part" id="confidentialite">
      <h2>Politique de confidentialité</h2>
      <p class="lead">Ce qui est collecté, pourquoi, où c'est stocké, combien de temps, et comment exercer vos droits.</p>

      <section id="c1"><h3><span class="n">1</span>Responsable du traitement</h3>
        <p>Le responsable du traitement des données relatives aux comptes utilisateurs, à la facturation et à l'assistance est <b>DC-KNOWING</b>, éditeur de ComptaFlow, [forme juridique, capital, RCCM, NCC, adresse du siège à Abidjan].</p>
        <p>Pour les données comptables que vous saisissez ou importez (écritures, tiers, pièces justificatives, salariés figurant dans les écritures de paie), <b>votre entreprise ou votre cabinet est responsable du traitement</b> ; DC-KNOWING agit comme sous-traitant, sur vos instructions, pour héberger et traiter ces données dans le seul but de fournir le service.</p>
        <div class="box">Formalité préalable : DC-KNOWING [a déclaré / doit déclarer] ses traitements auprès de l'ARTCI (Autorité de Régulation des Télécommunications/TIC de Côte d'Ivoire), autorité de protection désignée par la loi n°2013-450. Référence du récépissé : [n° à compléter].</div>
      </section>

      <section id="c2"><h3><span class="n">2</span>Données traitées</h3>
        <table><thead><tr><th>Catégorie</th><th>Exemples</th><th>Origine</th></tr></thead><tbody>
          <tr><td>Identité et compte</td><td>Nom, prénom, adresse e-mail de connexion, mot de passe (stocké sous forme chiffrée irréversible), rôle, habilitations</td><td>Inscription, création par un administrateur</td></tr>
          <tr><td>Entreprise</td><td>Raison sociale, forme juridique, activité, téléphone, adresse, NCC, régime fiscal, dirigeants et associés (liasse)</td><td>Inscription, Paramètres › Entreprise, liasse fiscale</td></tr>
          <tr><td>Données comptables</td><td>Écritures, plan comptable, tiers (clients, fournisseurs, personnel), relevés bancaires, immobilisations, analytique</td><td>Saisie, import, liaisons</td></tr>
          <tr><td>Pièces justificatives</td><td>Factures, reçus, relevés (photo ou PDF), états 301 et 302 déposés</td><td>Scan, imputation par lot, dépôt</td></tr>
          <tr><td>Journaux techniques</td><td>Adresse IP, date et heure de connexion, actions réalisées (journal d'audit), temps de réponse des pages</td><td>Automatique</td></tr>
          <tr><td>Usage de l'IA</td><td>Questions posées, pièces analysées, propositions, corrections, durée, coût, jetons</td><td>Modules IA</td></tr>
          <tr><td>Messagerie et notifications</td><td>Messages internes entre membres d'une même entreprise ou d'un cabinet</td><td>Messagerie de Mon Espace</td></tr>
        </tbody></table>
        <p>ComptaFlow ne demande pas de données sensibles au sens de la loi (origine, opinions, santé…). Des informations de cette nature peuvent toutefois apparaître dans des pièces que vous déposez (par exemple une note de frais médicale) : déposez uniquement ce qui est nécessaire à la comptabilité.</p>
      </section>

      <section id="c3"><h3><span class="n">3</span>Finalités et bases légales</h3>
        <table><thead><tr><th>Finalité</th><th>Fondement</th></tr></thead><tbody>
          <tr><td>Créer et gérer votre compte, ouvrir l'essai gratuit, gérer l'abonnement</td><td>Exécution du contrat</td></tr>
          <tr><td>Tenir la comptabilité, produire les états financiers, la liasse fiscale et le fichier XML DGI</td><td>Exécution du contrat ; obligations comptables et fiscales du client</td></tr>
          <tr><td>Sécuriser le service, tracer les actions, prévenir la fraude</td><td>Intérêt légitime ; obligations de sécurité de la loi n°2013-450</td></tr>
          <tr><td>Proposer des écritures et des analyses par l'IA</td><td>Exécution du contrat, lorsque l'IA est incluse dans votre offre</td></tr>
          <tr><td>Mesurer les performances et améliorer l'application</td><td>Intérêt légitime (données agrégées)</td></tr>
          <tr><td>Envoyer des informations commerciales</td><td>Consentement, retirable à tout moment</td></tr>
        </tbody></table>
      </section>

      <section id="c4"><h3><span class="n">4</span>Hébergement</h3>
        <p>L'application et ses bases de données sont hébergées par [nom de l'hébergeur], dans un centre de données situé à [pays / ville]. Les fichiers (pièces justificatives, liasses, fichiers XML générés) sont stockés sur le même environnement, dans des dossiers séparés par entreprise et par exercice.</p>
        <ul>
          <li>Connexions chiffrées (HTTPS) entre votre navigateur et l'application.</li>
          <li>Sauvegardes [quotidiennes], conservées [30 jours], sur [un second site].</li>
          <li>Accès aux serveurs limité au personnel technique habilité de DC-KNOWING.</li>
        </ul>
      </section>

      <section id="c5"><h3><span class="n">5</span>Cloisonnement par entreprise</h3>
        <p>Chaque entreprise est un compartiment étanche. Toutes les pages, tous les exports et toute l'API ne lisent et ne modifient que les données de l'entreprise ouverte. Un identifiant appartenant à une autre entreprise est refusé, même saisi directement dans l'adresse.</p>
        <ul>
          <li>Les membres d'une entreprise ne voient que cette entreprise, selon leurs habilitations (Gouvernance › Équipe &amp; accès).</li>
          <li>Un cabinet voit les entreprises qu'il gère ; ses collaborateurs, celles qui leur sont affectées.</li>
          <li>Le super administrateur de DC-KNOWING administre les comptes, les abonnements et la configuration ; il n'accède au contenu comptable que pour l'assistance demandée ou une obligation légale, et ces accès sont tracés.</li>
          <li>Les applications liées (SELFLOW, applications externes) n'écrivent que dans les dossiers qui leur ont été liés un à un, avec les permissions accordées.</li>
        </ul>
      </section>

      <section id="c6"><h3><span class="n">6</span>Intelligence artificielle et sous-traitants</h3>
        <p>Lorsque l'IA est activée pour votre entreprise, les éléments nécessaires à la demande (texte de la question, image ou PDF de la pièce, extraits de balance ou de grand livre de l'entreprise ouverte) sont transmis au fournisseur de modèle choisi par l'administrateur de la plateforme. La réponse est une <b>proposition</b> : rien n'est enregistré sans votre validation.</p>
        <table><thead><tr><th>Sous-traitant</th><th>Rôle</th><th>Localisation</th></tr></thead><tbody>
          <tr><td>OpenAI ou OpenRouter</td><td>Modèles de langage (assistant, imputation)</td><td>[États-Unis · à confirmer]</td></tr>
          <tr><td>Anthropic</td><td>Modèles de langage (assistant, imputation)</td><td>[États-Unis · à confirmer]</td></tr>
          <tr><td>Google (Gemini)</td><td>Lecture des pièces scannées, modèles de langage</td><td>[à confirmer]</td></tr>
          <tr><td>Google (connexion)</td><td>Bouton « Continuer avec Google » : identité et e-mail seulement</td><td>[à confirmer]</td></tr>
          <tr><td>[Hébergeur]</td><td>Hébergement, sauvegardes</td><td>[à compléter]</td></tr>
          <tr><td>[Service d'envoi d'e-mails]</td><td>Notifications, réinitialisation de mot de passe</td><td>[à compléter]</td></tr>
        </tbody></table>
        <div class="box blue">Engagements : utilisation des API professionnelles des fournisseurs, dont les conditions excluent l'entraînement des modèles sur les données envoyées [à vérifier contrat par contrat] ; envoi limité aux données utiles à la demande ; chaque appel consigné (durée, coût, lignes proposées et corrigées) et consultable dans Gouvernance › Contrôle &amp; audit.</div>
      </section>

      <section id="c7"><h3><span class="n">7</span>Liaisons avec d'autres applications</h3>
        <p>SELFLOW et les autres applications liées envoient à ComptaFlow un référentiel, des écritures et des pièces justificatives. La liaison est établie par un code à usage unique, valable 365 jours, dont ComptaFlow ne conserve que l'empreinte. Le dossier destinataire est toujours déterminé par la liaison authentifiée, jamais par l'application émettrice. L'administrateur peut retirer une liaison à tout moment ; les écritures déjà reçues restent dans la comptabilité.</p>
      </section>

      <section id="c8"><h3><span class="n">8</span>Transferts hors de Côte d'Ivoire</h3>
        <p>La loi n°2013-450 n'autorise le transfert de données vers un pays tiers que s'il assure un niveau de protection suffisant, et le soumet à l'autorisation préalable de l'ARTCI. Les appels aux fournisseurs d'IA et, le cas échéant, l'hébergement hors de Côte d'Ivoire constituent de tels transferts.</p>
        <p>Situation : [autorisation de transfert obtenue le … / demandée le … · référence ARTCI]. Les entreprises qui ne souhaitent aucun transfert peuvent demander la désactivation de l'IA : la comptabilité reste utilisable sans elle.</p>
      </section>

      <section id="c9"><h3><span class="n">9</span>Durées de conservation</h3>
        <table><thead><tr><th>Données</th><th>Durée de conservation</th></tr></thead><tbody>
          <tr><td>Écritures, livres, états financiers, liasses, pièces justificatives</td><td>Durée de l'abonnement, puis restitution ; au plus <b>10 ans</b> à compter de la clôture de l'exercice, durée de conservation des documents comptables prévue par l'Acte uniforme OHADA relatif au droit comptable [art. 24 AUDCIF · à confirmer]</td></tr>
          <tr><td>Compte utilisateur</td><td>Durée de l'abonnement, puis [12 mois]</td></tr>
          <tr><td>Essai gratuit non poursuivi</td><td>Suppression [90 jours] après la fin de l'essai, après un e-mail de rappel</td></tr>
          <tr><td>Entreprise supprimée par un utilisateur</td><td>Corbeille de <b>30 jours</b> (restaurable), puis suppression</td></tr>
          <tr><td>Journal d'audit et journaux de connexion</td><td>[12 mois]</td></tr>
          <tr><td>Historique des appels IA (métriques)</td><td>[24 mois] ; contenus transmis non conservés par DC-KNOWING au-delà de […]</td></tr>
          <tr><td>Fichiers XML DGI générés</td><td>Comme les documents comptables de l'exercice</td></tr>
          <tr><td>Données de facturation de l'abonnement</td><td>10 ans (obligations comptables de DC-KNOWING)</td></tr>
        </tbody></table>
      </section>

      <section id="c10"><h3><span class="n">10</span>Sécurité</h3>
        <ul>
          <li>Mots de passe chiffrés de façon irréversible ; jeton de sécurité renouvelé à chaque session.</li>
          <li>Habilitations page par page ; contrôle d'accès (activer, suspendre avec motif, révoquer).</li>
          <li>Journal des actions (qui, quoi, quand) et éléments supprimés restaurables.</li>
          <li>API : identifiants secrets transmis une seule fois, appels signés avec horodatage et nonce, limites de fréquence.</li>
          <li>En cas de violation de données, notification à l'ARTCI et aux clients concernés dans les meilleurs délais [délai à fixer].</li>
        </ul>
      </section>

      <section id="c11"><h3><span class="n">11</span>Vos droits</h3>
        <p>Conformément à la loi n°2013-450, toute personne concernée dispose des droits suivants :</p>
        <ul>
          <li><b>information</b> sur les traitements la concernant ;</li>
          <li><b>accès</b> à ses données et obtention d'une copie ;</li>
          <li><b>rectification</b> des données inexactes ou incomplètes ;</li>
          <li><b>suppression</b> des données, sous réserve des obligations légales de conservation comptable ;</li>
          <li><b>opposition</b>, pour un motif légitime, et sans motif pour la prospection commerciale.</li>
        </ul>
        <p>Si vous êtes salarié, client ou fournisseur d'une entreprise utilisatrice, adressez d'abord votre demande à cette entreprise, responsable de sa comptabilité ; DC-KNOWING l'aidera à y répondre. Réponse sous [30 jours], sur justificatif d'identité.</p>
      </section>

      <section id="c12"><h3><span class="n">12</span>Cookies</h3>
        <p>ComptaFlow utilise uniquement des cookies nécessaires au fonctionnement : session de connexion, jeton de protection des formulaires, option « Se souvenir de moi ». Aucun cookie publicitaire. [Si un outil de mesure d'audience est ajouté à la landing, prévoir un bandeau de consentement.]</p>
      </section>

      <section id="c13"><h3><span class="n">13</span>Contact et réclamation</h3>
        <div class="contact">
          <div><b>Correspondant données</b>[nom à désigner]<br>DC-KNOWING</div>
          <div><b>E-mail</b><a href="mailto:it.dcknowing@gmail.com">it.dcknowing@gmail.com</a><br>[adresse dédiée conseillée]</div>
          <div><b>Téléphone</b>07 67 13 19 93<br>Abidjan, Côte d'Ivoire</div>
        </div>
        <p style="margin-top:14px">Si vous estimez que vos droits ne sont pas respectés, vous pouvez saisir l'<b>ARTCI</b>, autorité de protection des données à caractère personnel en Côte d'Ivoire [coordonnées à vérifier sur le site officiel de l'ARTCI].</p>
      </section>
    </div>

    <!-- ================= CGU ================= -->
    <div class="part" id="cgu">
      <h2>Conditions générales d'utilisation</h2>
      <p class="lead">Les règles qui s'appliquent à toute personne qui utilise ComptaFlow.</p>

      <section id="u1"><h3><span class="n">1</span>Objet et acceptation</h3>
        <p>ComptaFlow est une application en ligne de comptabilité conforme au référentiel SYSCOHADA révisé, éditée par DC-KNOWING. Elle permet la saisie et l'import d'écritures, le scan des pièces, le rapprochement bancaire, la comptabilité analytique, la production des états financiers et de la liasse fiscale, ainsi que la réception de données d'autres applications. L'inscription, puis chaque connexion, valent acceptation des présentes conditions.</p>
      </section>
      <section id="u2"><h3><span class="n">2</span>Comptes et accès</h3>
        <ul>
          <li>Chaque utilisateur dispose d'un compte personnel ; les identifiants ne doivent pas être partagés.</li>
          <li>L'administrateur de l'entreprise ou du cabinet crée les membres, attribue les habilitations et répond de leur usage.</li>
          <li>La connexion « Mon Entreprise » utilise un code unique d'entreprise : il doit rester confidentiel et être changé en cas de doute.</li>
          <li>Toute utilisation anormale (tentative d'accès à une autre entreprise, extraction massive, contournement des limites de l'API) peut entraîner la suspension immédiate du compte.</li>
        </ul>
      </section>
      <section id="u3"><h3><span class="n">3</span>Essai gratuit et abonnements</h3>
        <ul>
          <li>L'inscription ouvre un <b>essai gratuit de 7 jours</b>, sans engagement.</li>
          <li>Les offres (Pack Entreprise, Pack Cabinet, options) et leurs prix sont ceux publiés au catalogue au jour de la souscription ; le prix annuel est égal à douze fois le prix mensuel.</li>
          <li>À l'échéance non renouvelée, l'accès est <b>bloqué automatiquement</b> ; les données sont conservées selon la politique de confidentialité et l'accès est rétabli dès le réabonnement.</li>
          <li>Les fonctions d'IA ne sont accessibles que si l'offre les inclut, dans la limite du quota mensuel.</li>
          <li>Modalités de paiement, facturation et remboursement : [à compléter].</li>
        </ul>
      </section>
      <section id="u4"><h3><span class="n">4</span>Cabinets et entreprises</h3>
        <p>Un cabinet peut gérer plusieurs entreprises sous un abonnement unique. Le cabinet garantit qu'il est mandaté par chaque entreprise dont il tient la comptabilité. Si l'abonnement du cabinet arrive à échéance, l'accès à toutes ses entreprises est suspendu et leurs utilisateurs voient « Abonnement échu · contactez votre cabinet ». [Prévoir la procédure de reprise d'un dossier par l'entreprise elle-même en cas de fin de mandat.]</p>
      </section>
      <section id="u5"><h3><span class="n">5</span>Responsabilité comptable et fiscale</h3>
        <p>ComptaFlow est un outil. L'exactitude des écritures, le choix du régime (SN ou SMT), le contenu de la liasse, son visa par l'expert-comptable lorsque la loi l'exige et son dépôt auprès de la DGI restent sous la responsabilité de l'entreprise et de son conseil.</p>
        <div class="box">Les contrôles de cohérence de la liasse et du fichier XML signalent des écarts ; leur absence ne vaut pas certification des comptes. Le format SMT du fichier XML est une adaptation du format officiel du système normal, signalée dans l'application, à valider auprès de la DGI avant un premier dépôt.</div>
      </section>
      <section id="u6"><h3><span class="n">6</span>Usage de l'IA</h3>
        <p>Les lectures de pièces, imputations et réponses produites par l'IA sont des propositions qui peuvent être inexactes. Elles doivent être relues avant validation ; aucune écriture n'est enregistrée sans l'action d'un utilisateur. L'utilisateur s'engage à ne pas soumettre de contenus illicites ou sans rapport avec la comptabilité.</p>
      </section>
      <section id="u7"><h3><span class="n">7</span>Propriété des données et réversibilité</h3>
        <p>Les données comptables appartiennent à l'entreprise. Elles peuvent être exportées à tout moment depuis Import / Export › Exportation de données (Excel .xlsx, CSV, Texte .txt réimportable), ainsi que les états en PDF. L'application, son code, ses modèles de documents et sa marque restent la propriété de DC-KNOWING ou de leurs titulaires.</p>
      </section>
      <section id="u8"><h3><span class="n">8</span>Disponibilité et assistance</h3>
        <p>DC-KNOWING s'efforce d'assurer un accès continu, hors maintenance annoncée. Objectif de disponibilité : [à définir]. Assistance : 07 67 13 19 93 et it.dcknowing@gmail.com, [jours et horaires].</p>
      </section>
      <section id="u9"><h3><span class="n">9</span>Suspension et résiliation</h3>
        <p>Le client peut résilier à l'échéance de son abonnement. DC-KNOWING peut suspendre un compte en cas de manquement grave, après mise en demeure restée sans effet sous [15 jours], ou immédiatement en cas d'atteinte à la sécurité. À la résiliation, le client dispose de [90 jours] pour exporter ses données.</p>
      </section>
      <section id="u10"><h3><span class="n">10</span>Responsabilité</h3>
        <p>DC-KNOWING est tenue d'une obligation de moyens. Sa responsabilité ne peut être engagée pour une décision prise sur la base d'états non vérifiés, ni pour les pénalités résultant d'un dépôt tardif ou erroné. Plafond : [montant des sommes versées sur les 12 derniers mois].</p>
      </section>
      <section id="u11"><h3><span class="n">11</span>Droit applicable et litiges</h3>
        <p>Les présentes conditions sont soumises au droit ivoirien. À défaut d'accord amiable, tout litige relève du [Tribunal de commerce d'Abidjan]. Références utiles : loi n°2013-450 du 19 juin 2013 (données personnelles), loi n°2013-451 du 19 juin 2013 (cybercriminalité), loi n°2013-546 du 30 juillet 2013 (transactions électroniques), Acte uniforme OHADA relatif au droit comptable et à l'information financière.</p>
      </section>
    </div>
  </article>
</div>

<footer><div class="in"><span>© 2026 ComptaFlow · DC-KNOWING</span><span><a href="{{ route('landing.index') }}">Accueil</a> · <a href="{{ route('login') }}">Connexion</a> · <a href="{{ route('landing.pricing') }}">Inscription</a></span></div></footer>
<a class="totop" href="#" id="totop" aria-label="Revenir en haut"><i class="fa-solid fa-arrow-up"></i></a>

<script>
(function(){
  @if(($section ?? null) === 'cgu')
  if(!location.hash){ var c=document.getElementById('cgu'); if(c) c.scrollIntoView(); }
  @endif
  var links=[].slice.call(document.querySelectorAll('.toc a')), map={};
  links.forEach(function(a){ map[a.getAttribute('href').slice(1)]=a; });
  var io=new IntersectionObserver(function(es){ es.forEach(function(e){ if(e.isIntersecting){ links.forEach(function(a){a.classList.remove('on');}); var a=map[e.target.id]; if(a) a.classList.add('on'); var cgu=e.target.id.charAt(0)==='u'; document.getElementById('sw-cgu').classList.toggle('on',cgu); document.getElementById('sw-conf').classList.toggle('on',!cgu); } }); },{rootMargin:'-30% 0px -60% 0px'});
  document.querySelectorAll('article section').forEach(function(s){io.observe(s);});
  var tt=document.getElementById('totop');
  addEventListener('scroll',function(){ tt.classList.toggle('show',scrollY>600); },{passive:true});
})();
</script>
</body>
</html>
