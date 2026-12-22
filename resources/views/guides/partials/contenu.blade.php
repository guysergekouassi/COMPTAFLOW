{{-- Contenu du guide d'utilisation, partagé par la page /guide et le PDF.
     Les noms de menus, d'onglets et de boutons sont ceux de l'application (sidebar, MenuLateral, vues).
     Les captures sont dans public/assets/guide/images (repères orange numérotés = <b class="pn">n</b> dans les légendes).
     Chaque <section class="chap"> a pour id une ancre de GuideController::PARTIES. --}}
@php
    $tip = '<svg class="ico"><use href="#i-astuce"/></svg>';
    $warn = '<svg class="ico"><use href="#i-attention"/></svg>';
    $info = '<svg class="ico"><use href="#i-info"/></svg>';
    $err = '<svg class="ico"><use href="#i-erreur"/></svg>';
    $p = fn (int $n) => '<b class="pn">' . $n . '</b>';
@endphp

<div class="intro">
    <h1>Guide d'utilisation de ComptaFlow, de A à Z</h1>
    <p>Pour une personne qui découvre l'application. Chaque chapitre indique <b>le chemin exact dans les menus</b>, <b>les boutons sur lesquels cliquer</b>, <b>ce que vous devez voir à l'écran</b> et <b>les erreurs fréquentes</b>. Les captures viennent de l'application ; les pastilles orange numérotées renvoient aux explications sous chaque image.</p>
    <span class="lead-b">Ce qu'il faut faire en premier, dans l'ordre :</span>
    <div class="first">
        <a href="#inscription"><span>1</span>Créer le compte et démarrer l'essai</a>
        <a href="#identification"><span>2</span>Identifier l'entreprise</a>
        <a href="#exercice"><span>3</span>Créer et activer l'exercice</a>
        <a href="#journaux"><span>4</span>Vérifier plan comptable, tiers et journaux</a>
        <a href="#reprise"><span>5</span>Importer la balance d'ouverture</a>
        <a href="#saisie"><span>6</span>Passer la première écriture</a>
    </div>
    <div class="note">{!! $info !!}<div><b>Lire un chemin de menu.</b> « <b>Traitement › Saisie › Nouvelle saisie</b> » veut dire : cliquez sur l'onglet <b>Traitement</b> de la barre horizontale du haut, puis, dans le menu latéral gauche, sous l'intitulé <b>Saisie</b>, sur <b>Nouvelle saisie</b>. Selon vos habilitations, certains menus peuvent ne pas apparaître : c'est normal (chapitre {{ $chapitres['equipe'][0] }}).</div></div>
</div>

{{-- ===================================================================== DÉMARRER --}}
@include('guides.partials.partie', ['nom' => 'Démarrer', 'sous' => "Créer son compte, se connecter et se repérer"])

<section class="chap" id="inscription">
    @include('guides.partials.tete', ['id' => 'inscription',
        'pourquoi' => "L'essai gratuit de 7 jours commence le jour de l'inscription, avec toutes les fonctions de l'offre. Vos données sont conservées à la fin de l'essai.",
        'chemin' => "Page d'accueil (landing) › S'inscrire gratuitement (adresse /inscription)"])

    <h3>Choisir son pack</h3>
    <p>La page « Une solution, trois profils » présente les packs. Choisissez selon votre situation :</p>
    <table class="t">
        <thead><tr><th>Pack</th><th>Pour qui</th><th>Bouton</th></tr></thead>
        <tbody>
            <tr><td><b>Pack Entreprise</b></td><td>Une entreprise qui tient sa propre comptabilité : un dossier unique, tous les outils comptables, ses collaborateurs.</td><td><span class="btn-ui">S'inscrire comme Entreprise</span></td></tr>
            <tr><td><b>Pack Cabinet</b></td><td>Un cabinet ou un comptable indépendant qui gère plusieurs comptabilités depuis un seul espace (chapitre {{ $chapitres['cabinet'][0] }}).</td><td><span class="btn-ui">Créer mon Espace</span></td></tr>
        </tbody>
    </table>
    @include('guides.partials.capture', ['img' => 'inscription-packs', 'titre' => 'Inscription › choix du pack',
        'legende' => $p(1) . " Pack Entreprise · " . $p(2) . " Pack Cabinet. Le bandeau rappelle l'essai gratuit de 7 jours, sans engagement."])

    <h3>Remplir le formulaire (Pack Entreprise)</h3>
    <ol class="steps">
        <li>Bloc <b>Informations de l'Entreprise</b> : <b>Raison Sociale</b>*, <b>Forme Juridique</b>* (SARL, SAS, SA, SUARL, Entreprise Individuelle), <b>Activité</b>*, <b>Email Entreprise</b>*, puis, facultatifs, <b>Téléphone</b>, <b>Ville</b>, <b>Adresse complète</b>, <b>Boîte Postale</b>, <b>Pays</b>.<span class="voir">Les champs marqués d'une étoile rouge sont obligatoires.</span></li>
        <li>Notez le <b>Code d'accès de l'entreprise</b> proposé (bouton <b>Régénérer</b> pour en tirer un autre). Il sert à l'onglet <b>Mon Entreprise</b> de la page de connexion et à rattacher vos collaborateurs.</li>
        <li>Bloc <b>Compte Administrateur</b> : <b>Nom</b>, <b>Prénom</b>, <b>Email de Connexion</b>, <b>Mot de passe</b> et <b>Confirmer mot de passe</b>. Ce compte est le propriétaire : il a tous les droits.</li>
        <li>Cliquez sur <span class="btn-ui">Créer mon espace</span>.<span class="voir">Vous êtes connecté et le message « Votre compte a été créé avec succès : votre essai gratuit de 7 jours commence aujourd'hui. » s'affiche.</span></li>
    </ol>
    @include('guides.partials.capture', ['img' => 'inscription-formulaire', 'titre' => 'Inscription › formulaire Pack Entreprise',
        'legende' => $p(1) . " Informations de l'Entreprise · " . $p(2) . " code d'accès (à noter) · " . $p(3) . " compte administrateur · " . $p(4) . " Créer mon espace."])
    <p><b>Pack Cabinet</b> : le formulaire ne demande que le <b>Nom du cabinet</b> et vos informations personnelles (Nom, Prénom, Email de Connexion, Mot de passe), puis <span class="btn-ui">Créer mon espace Cabinet</span>. Les entreprises clientes se créent ensuite depuis <b>Mon Espace</b>.</p>
    <div class="err">{!! $err !!}<div><b>Erreurs fréquentes.</b> « Erreur lors de la création de votre compte… » : l'adresse e-mail est souvent déjà utilisée par un autre compte, ou les deux mots de passe diffèrent. Corrigez le champ signalé en rouge ; les autres valeurs saisies sont conservées.</div></div>
    <div class="tip">{!! $tip !!}<div>Vous pouvez aussi vous inscrire avec <b>Se connecter avec Google</b> depuis la page de connexion : le compte est alors lié à votre adresse Google.</div></div>
</section>

<section class="chap" id="connexion">
    @include('guides.partials.tete', ['id' => 'connexion',
        'pourquoi' => "Deux façons d'entrer : avec votre e-mail et votre mot de passe, ou avec l'e-mail et le code unique de l'entreprise.",
        'chemin' => "Page d'accueil › Connexion (adresse /login)"])
    <ol class="steps">
        <li>Onglet <b>MON ESPACE COMPTABLE</b> (par défaut) : saisissez votre <b>Email</b> et votre <b>Mot de passe</b>. L'œil à droite du mot de passe l'affiche en clair.</li>
        <li>Cochez <b>Se souvenir de moi</b> sur un ordinateur personnel uniquement.</li>
        <li>Cliquez sur <span class="btn-ui">Se connecter</span>.<span class="voir">Un administrateur arrive sur son tableau de bord ou sur <b>Mon Espace</b> s'il gère plusieurs dossiers ; un comptable arrive sur son tableau de bord.</span></li>
    </ol>
    @include('guides.partials.capture', ['img' => 'connexion', 'titre' => 'Connexion', 'classe' => 'moyen',
        'legende' => $p(1) . " Mon Espace Comptable (e-mail + mot de passe) · " . $p(2) . " Mon Entreprise (e-mail + code) · " . $p(3) . " Mot de passe oublié ? · " . $p(4) . " Se connecter · " . $p(5) . " S'inscrire gratuitement · " . $p(6) . " Guide d'utilisation : ce guide, accessible sans connexion."])

    <h3>Onglet Mon Entreprise : se connecter avec le code</h3>
    <div class="duo">
        <div>
            <ol class="steps">
                <li>Cliquez sur l'onglet <b>MON ENTREPRISE</b>.</li>
                <li><b>Email</b> : l'adresse de l'entreprise ou la vôtre ; <b>Code unique de l'entreprise</b> : par exemple <code>ENT-XYZ-1234</code>.</li>
                <li>Cliquez sur <span class="btn-ui" style="background:#11875a">Accéder à la comptabilité</span>. Aucun mot de passe n'est demandé.</li>
            </ol>
        </div>
        @include('guides.partials.capture', ['img' => 'connexion-entreprise', 'titre' => 'Connexion › Mon Entreprise',
            'legende' => $p(1) . " Email · " . $p(2) . " code unique · " . $p(3) . " Accéder à la comptabilité."])
    </div>
    <div class="note">{!! $info !!}<div>Le code se trouve dans <b>Mon Espace › Mes Sociétés</b>, sur la carte de l'entreprise. Si la carte affiche « Code non généré », générez-le (chapitre {{ $chapitres['mon-espace'][0] }}).</div></div>

    <h3>Mot de passe oublié</h3>
    <ol class="steps">
        <li>Sur la page de connexion, cliquez sur <b>Mot de passe oublié ?</b>.</li>
        <li>Saisissez l'<b>Email</b> de votre compte puis <span class="btn-ui">Envoyer le lien de réinitialisation</span>.<span class="voir">Un message confirme l'envoi. Le lien est valable 60 minutes et ne sert qu'une fois.</span></li>
        <li>Ouvrez l'e-mail reçu et cliquez sur le lien. Sur la page <b>Nouveau mot de passe</b>, saisissez l'Email, le <b>Nouveau mot de passe</b> (8 caractères minimum, des lettres et des chiffres) et <b>Confirmer le mot de passe</b>.</li>
        <li>Cliquez sur <span class="btn-ui">Enregistrer le nouveau mot de passe</span>. Toutes vos sessions ouvertes sont fermées : reconnectez-vous.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'mot-de-passe-oublie', 'titre' => 'Mot de passe oublié', 'classe' => 'moyen'])
    <div class="err">{!! $err !!}<div><b>Le lien ne fonctionne plus ?</b> Il a expiré (plus de 60 minutes) ou a déjà servi : la page propose un <b>Nouveau lien</b>. Pas d'e-mail ? Regardez dans les courriers indésirables ; par sécurité, le message affiché est le même que l'adresse existe ou non. « Les deux mots de passe ne correspondent pas » : retapez la confirmation.</div></div>
</section>

<section class="chap" id="interface">
    @include('guides.partials.tete', ['id' => 'interface',
        'pourquoi' => "Une fois une comptabilité ouverte, l'écran est toujours organisé de la même façon.",
        'chemin' => "Après la connexion, dans une comptabilité ouverte"])
    @include('guides.partials.capture', ['img' => 'interface', 'titre' => 'Pilotage › Tableau de bord Admin',
        'legende' => $p(1) . " barre horizontale des rubriques · " . $p(2) . " Mon espace : retour à mes entreprises · " . $p(3) . " sélecteur d'EXERCICE · " . $p(4) . " menu latéral de la rubrique · " . $p(5) . " cloche des notifications · " . $p(6) . " menu utilisateur · " . $p(7) . " masquer / afficher le menu latéral."])
    <table class="t">
        <thead><tr><th>Rubrique (barre du haut)</th><th>Ce que contient le menu latéral</th></tr></thead>
        <tbody>
            <tr><td><b>Pilotage</b></td><td>Tableau de bord Admin, Tableau de bord personnel, Notifications ; <b>Rapports</b> (Grand livre, Grand livre des tiers, Balance, Balance des tiers) ; <b>États financiers</b> (Bilan Actif/Passif, Compte de Résultat, Compte d'Exp. Mensuel, Flux de Trésorerie (TFT), TFT Mensuel) ; <b>Document comptable</b> (Liasse Fiscale, Fichier XML DGI).</td></tr>
            <tr><td><b>Traitement</b></td><td><b>Saisie</b> : Nouvelle saisie, Imputation par lot, Analyse Comptable IA, Assistant IA Premium · <b>Consultation</b> : Liste des écritures, Hub des Journaux, Hub des Tiers, Lettrage des Tiers · <b>Suivi</b> : Rejets &amp; brouillons, Exercice comptable.</td></tr>
            <tr><td><b>Immo &amp; Banque</b></td><td>Immobilisations, Rapprochement Bancaire.</td></tr>
            <tr><td><b>Analytique</b></td><td>Axes analytiques, Sections analytiques, Règles de ventilation, Balance analytique, Grand livre analytique, Résultat analytique, Rapport analytique, États analytiques, Exploitation mensuelle analytique, Bilan analytique, TFT analytique.</td></tr>
            <tr><td><b>Paramétrage comptable</b></td><td>Modèle de Plan, Modèle de Tiers, Modèle des Journaux, Postes de Trésorerie.</td></tr>
            <tr><td><b>Import / Export</b></td><td>Importation de données, Exportation de données.</td></tr>
            <tr><td><b>Gouvernance</b></td><td>Équipe &amp; accès, Contrôle &amp; audit, Tâches &amp; validations, Annulation d'imports, Contrôle d'accès.</td></tr>
            <tr><td><b>Correction Écriture</b></td><td>Détection de doublons, Modification par lot, Réimputation, Copie d'écritures.</td></tr>
        </tbody>
    </table>
    <div class="duo">
        @include('guides.partials.capture', ['img' => 'selecteur-exercice', 'titre' => "Sélecteur d'exercice",
            'legende' => "Cliquez sur EXERCICE pour changer d'exercice ou ouvrir « Gérer les exercices ». Toutes les pages portent sur l'exercice affiché ici."])
        @include('guides.partials.capture', ['img' => 'menu-utilisateur', 'titre' => 'Menu utilisateur',
            'legende' => "Clic sur vos initiales, en haut à droite : Notifications, Mon profil, " . $p(1) . " Paramètres, " . $p(2) . " Guide d'utilisation, Déconnexion."])
    </div>
    <div class="tip">{!! $tip !!}<div>Une entrée grisée avec un cadenas (par exemple <b>Imputation par lot</b>) n'est pas incluse dans l'abonnement de l'entreprise : voir le chapitre {{ $chapitres['abonnement'][0] }}. Une entrée absente signifie que vous n'avez pas l'habilitation correspondante.</div></div>
</section>

<section class="chap" id="mon-espace">
    @include('guides.partials.tete', ['id' => 'mon-espace',
        'pourquoi' => "Mon Espace est la page d'accueil de ceux qui gèrent ou suivent plusieurs comptabilités : on y choisit le dossier sur lequel travailler.",
        'chemin' => ["Bouton « Mon espace — Retour à mes entreprises » en haut du menu latéral", "Mon Espace › Tableau de bord · Mes Sociétés · Collaborateurs · Informations · Corbeille · Messagerie"]])
    <ol class="steps">
        <li>Cliquez sur <b>Mes Sociétés</b>. Chaque carte montre le nom de l'entreprise, votre rôle (Propriétaire…), le nombre d'écritures, de comptes, de journaux, de tiers et l'exercice.</li>
        <li>Filtrez au besoin : <b>Toutes</b>, <b>Créées</b>, <b>Affectées</b>, ou tapez dans « Rechercher une entreprise par nom, activité ou code… ».</li>
        <li>Cliquez sur <span class="btn-ui">Accéder</span> sur la carte : la comptabilité s'ouvre sur son tableau de bord et le menu ne montre plus que cette entreprise.</li>
        <li>Pour changer de dossier : bouton <b>Mon espace — Retour à mes entreprises</b>, en haut du menu latéral.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'mon-espace-societes', 'titre' => 'Mon Espace › Mes Sociétés',
        'legende' => $p(1) . " Mes Sociétés · " . $p(2) . " Nouvelle : créer une société · " . $p(3) . " code d'accès à générer · " . $p(4) . " Accéder au dossier · " . $p(5) . " Auto-générer codes (tous les dossiers sans code)."])
    <table class="t">
        <thead><tr><th>Page de Mon Espace</th><th>À quoi elle sert</th></tr></thead>
        <tbody>
            <tr><td><b>Tableau de bord</b></td><td>« Bonjour, … » : synthèse de vos dossiers, filtrable par société.</td></tr>
            <tr><td><b>Mes Sociétés</b></td><td>Ouvrir, créer (<b>Nouvelle</b> › fenêtre « Créer une nouvelle société » : Nom de la société*, Activité*, Forme juridique*, puis champs facultatifs, bouton <b>Créer</b>) ou supprimer une société (corbeille 30 jours).</td></tr>
            <tr><td><b>Collaborateurs</b></td><td>Rattacher un collaborateur à une entreprise (chapitre {{ $chapitres['cabinet'][0] }}).</td></tr>
            <tr><td><b>Fusion &amp; Déversement</b></td><td>Copier le plan comptable, les codes journaux ou les fiches tiers d'une société vers une autre (visible pour les gérants de cabinet).</td></tr>
            <tr><td><b>Informations</b></td><td>Changer votre mot de passe (<b>Nouveau mot de passe</b>, <b>Confirmer</b>, bouton <b>Changer</b>) et voir les comptabilités, leurs codes et leurs collaborateurs.</td></tr>
            <tr><td><b>Corbeille</b></td><td>Sociétés supprimées depuis moins de 30 jours : <b>Restaurer</b> ou <b>Effacer</b> définitivement.</td></tr>
            <tr><td><b>Messagerie</b></td><td>Discussions avec les membres de vos dossiers.</td></tr>
        </tbody>
    </table>
    <div class="note">{!! $info !!}<div>Le <b>Pack Entreprise</b> n'a qu'une comptabilité : vous y entrez directement après la connexion, sans passer par Mon Espace.</div></div>
</section>

{{-- ===================================================================== CONFIGURER --}}
@include('guides.partials.partie', ['nom' => 'Configurer le dossier', 'sous' => "À faire une fois, dans cet ordre, avant la première saisie"])

<section class="chap" id="identification">
    @include('guides.partials.tete', ['id' => 'identification',
        'pourquoi' => "Ces informations alimentent les en-têtes des états, la page de garde et les fiches R1 à R3 de la liasse. Elles ne se saisissent qu'une fois.",
        'chemin' => "Menu utilisateur (initiales en haut à droite) › Paramètres"])
    <ol class="steps">
        <li>Onglet <b>Entreprise</b> (« Fiche entreprise ») : <b>Raison sociale</b>*, <b>Forme juridique</b>, <b>Activité</b>, <b>Capital social (FCFA)</b>, <b>Téléphone</b>, puis la localisation (Adresse, Siège social, Commune, Quartier, Ville, Boîte postale, Pays) et le <b>Logo</b>. L'<b>Adresse e-mail</b> est fixée à la création du dossier. Cliquez sur <span class="btn-ui">Enregistrer la fiche</span>.</li>
        <li>Onglet <b>Identification fiscale</b> (« Identification fiscale (DGI) ») : <b>N° de compte contribuable (NCC)</b>, <b>N° de télédéclarant (NTD)</b>, <b>Centre de dépôt</b>, <b>Forme juridique (code)</b>, <b>Régime fiscal (code)</b>, registres (RCCM, IDU, CNPS…), <b>Code activité principale (CIAP)</b>, intervenants (signataire, expert-comptable…), <b>Domiciliations bancaires</b>, <b>Dirigeants (fiche R3)</b>, membres du conseil, <b>Associés / actionnaires (note 13)</b>. Cliquez sur <span class="btn-ui">Enregistrer l'identification</span>.</li>
        <li>Onglet <b>Liaison</b> : liaisons avec les outils externes (SELFLOW, gestion de sites), établies avec l'administrateur de la plateforme.</li>
        <li>Onglet <b>Mon compte</b> : rappel de votre nom, de l'entreprise ouverte et lien <b>Ouvrir mon profil</b> (mot de passe, photo, sessions).</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'parametres-entreprise', 'titre' => 'Paramètres › Entreprise',
        'legende' => $p(1) . " Entreprise · " . $p(2) . " Identification fiscale · " . $p(3) . " Liaison · " . $p(4) . " Mon compte."])
    @include('guides.partials.capture', ['img' => 'parametres-fiscal', 'titre' => 'Paramètres › Identification fiscale (DGI)'])
    <table class="t">
        <thead><tr><th>Code régime fiscal</th><th>Signification</th><th>Liasse proposée</th></tr></thead>
        <tbody>
            <tr><td><code>1</code></td><td>Réel normal</td><td>SN (système normal)</td></tr>
            <tr><td><code>2</code></td><td>Réel simplifié</td><td>SN</td></tr>
            <tr><td><code>3</code> et <code>4</code></td><td>Très petites entités</td><td>SMT (système minimal de trésorerie)</td></tr>
        </tbody>
    </table>
    <div class="warn">{!! $warn !!}<div><b>Formats contrôlés.</b> Le NCC compte 7 chiffres et une lettre (par exemple <code>1216629H</code>). Une valeur refusée reste en rouge avec son message et rien n'est enregistré tant qu'elle n'est pas corrigée. Ces mêmes données se modifient aussi depuis la liasse (bouton <b>Identification</b>) : une correction à un endroit vaut pour l'autre.</div></div>
</section>

<section class="chap" id="exercice">
    @include('guides.partials.tete', ['id' => 'exercice',
        'pourquoi' => "Toutes les saisies et tous les états portent sur l'exercice affiché dans le sélecteur EXERCICE du menu latéral.",
        'chemin' => "Traitement › Suivi › Exercice comptable"])
    <ol class="steps">
        <li>Cliquez sur <span class="btn-ui">+ Nouvel exercice</span>. La fenêtre « Nouvel Exercice » s'ouvre.</li>
        <li><b>Date de début</b> : tapez <code>01012026</code>, la date devient <code>01/01/2026</code> (ou choisissez-la dans le calendrier). La <b>Date de fin</b> est proposée d'office : un an moins un jour.</li>
        <li><b>Intitulé de l'exercice</b> : « Généré automatiquement » (EXERCICE 2026), modifiable. Cliquez sur <span class="btn-ui">Enregistrer</span>.</li>
        <li>Rien d'autre à faire : l'exercice créé est activé d'office. Son <b>Statut</b> est <b>ACTIVÉ</b> et la carte « Exercice actif » le reprend.<span class="voir">Le sélecteur EXERCICE du menu latéral affiche désormais EXERCICE 2026. Choisir une autre année dans ce sélecteur l'active aussitôt, pour vous seul : vos collègues gardent la leur.</span></li>
    </ol>
    <div class="duo">
        @include('guides.partials.capture', ['img' => 'exercices', 'titre' => 'Traitement › Exercice comptable',
            'legende' => $p(1) . " Nouvel exercice · " . $p(2) . " statut ACTIVÉ · " . $p(3) . " exercice de travail. Les boutons de la colonne Actions : supprimer, passer l'écriture de résultat, clôturer, réouvrir, activer."])
        @include('guides.partials.capture', ['img' => 'exercice-nouveau', 'titre' => 'Fenêtre « Nouvel Exercice »'])
    </div>
    <div class="err">{!! $err !!}<div><b>Erreurs fréquentes.</b> Un exercice ne doit pas chevaucher un autre exercice de la même entreprise. Un exercice <b>Clôturé</b> n'accepte plus de saisie : pour travailler, sélectionnez l'exercice ouvert dans le sélecteur EXERCICE. La suppression d'un exercice est irréversible.</div></div>
</section>

<section class="chap" id="plan-comptable">
    @include('guides.partials.tete', ['id' => 'plan-comptable',
        'pourquoi' => "Le plan SYSCOHADA est la base. Vous fixez la longueur des numéros puis ajoutez vos sous-comptes (banques, caisses, ventes par activité…).",
        'chemin' => "Paramétrage comptable › Modèle de Plan"])
    <ol class="steps">
        <li>Réglez d'abord la longueur : <b>COMPTES À 6 CHIFFRES</b> / <b>COMPTES À 8 CHIFFRES</b>, ou <span class="btn-ui g">Configurer Longueur (Actuelle : 6)</span>. Les numéros importés sont mis à ce format (le numéro d'origine est conservé).</li>
        <li><span class="btn-ui">Ajouter un compte général</span> : <b>Numéro de compte</b> et <b>Intitulé du compte</b>, puis <b>Enregistrer</b>.</li>
        <li>Pour un compte de charges ou de produits suivi en analytique, cliquez sur <b>Modifier</b> et choisissez <b>Saisie analytique : Oui</b> : la ventilation s'ouvre dès que le compte est choisi en saisie.</li>
        <li>Pour reprendre un plan existant : <span class="btn-ui g">Importer Comptes (Excel/CSV)</span>, fichier avec les colonnes <code>numero_de_compte</code> et <code>intitule</code>, puis <b>Lancer l'importation</b>.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'plan-comptable', 'titre' => 'Paramétrage comptable › Modèle de Plan',
        'legende' => $p(1) . " Ajouter un compte général · " . $p(2) . " longueur des comptes · " . $p(3) . " import Excel/CSV. Filtres COMPTE, INTITULÉ, CLASSE et UTILISÉ PAR au-dessus de la liste."])
    <div class="tip">{!! $tip !!}<div>Exemples de sous-comptes : <code>52110000</code> Banque SGCI, <code>52120000</code> Banque Ecobank, <code>57110000</code> Caisse siège. Un compte lié à des écritures ne peut pas être supprimé (le bouton « Vider » le conserve pour préserver l'intégrité des données).</div></div>
</section>

<section class="chap" id="plan-tiers">
    @include('guides.partials.tete', ['id' => 'plan-tiers',
        'pourquoi' => "Chaque client, fournisseur, salarié ou organisme a sa fiche, rattachée à un compte collectif (401, 411, 421…).",
        'chemin' => "Paramétrage comptable › Modèle de Tiers"])
    <ol class="steps">
        <li>Si besoin, <span class="btn-ui g">Configurer Longueur</span> : <b>Longueur des Numéros</b> et <b>Type de Numérotation</b> — Numérique (ex. <code>4100001</code>) ou Alpha-Numérique (ex. <code>40AGM1</code> : racine 2 caractères + nom 3 caractères + séquence).</li>
        <li>Cliquez sur <span class="btn-ui">Nouveau Complice</span> (création d'un tiers). Choisissez la <b>Catégorie</b> : Fournisseurs (40), Clients (41), Salarié (42), Organisme sociaux (43), Impôt (44), Organisme international (45), Associés (46), Divers (47), Dettes sur acquis. Immo (48), Dépréciation (49), Autre.</li>
        <li>Le <b>Numéro de tiers</b> est proposé d'après la catégorie ; choisissez le <b>Compte général</b> de rattachement (facultatif mais recommandé) et le <b>Nom / Intitulé</b>. Cliquez sur <b>Enregistrer</b>.</li>
        <li>Import en masse : <span class="btn-ui g">Importer Excel/CSV</span> avec les colonnes <code>numero_de_tiers</code>, <code>intitule</code>, <code>type_de_tiers</code>.</li>
    </ol>
    <div class="duo">
        @include('guides.partials.capture', ['img' => 'plan-tiers', 'titre' => 'Paramétrage comptable › Modèle de Tiers',
            'legende' => $p(1) . " Nouveau Complice · " . $p(2) . " Importer Excel/CSV · " . $p(3) . " Configurer Longueur."])
        @include('guides.partials.capture', ['img' => 'tiers-nouveau', 'titre' => 'Fenêtre « Nouveau Tiers Master »'])
    </div>
    <div class="note">{!! $info !!}<div>Le numéro de tiers est l'identifiant unique : il ne peut plus être modifié ensuite. Un tiers peut aussi être créé à la volée pendant la saisie (bouton « + » à côté de COMPTE TIERS).</div></div>
</section>

<section class="chap" id="journaux">
    @include('guides.partials.tete', ['id' => 'journaux',
        'pourquoi' => "Un journal regroupe les écritures de même nature : achats, ventes, banque, caisse, opérations diverses, à-nouveaux.",
        'chemin' => "Paramétrage comptable › Modèle des Journaux"])
    <ol class="steps">
        <li>Le plus rapide : <span class="btn-ui g">Charger par défaut</span> crée les journaux usuels. Sinon <span class="btn-ui">Nouveau Code</span>.</li>
        <li>Dans « Configuration des Journaux » : <b>Code Journal</b>, <b>Type</b> (Achats, Ventes, Trésorerie, Opérations Diverses, Standard, REPORT A NOUVEAU), <b>Intitulé</b>, <b>Traitement Analytique</b> (Non / Oui).</li>
        <li>Pour un journal de <b>Trésorerie</b> : <b>Compte (Classe 5)</b> (par exemple <code>52110000</code> pour la banque, <code>57110000</code> pour la caisse), <b>Type de Trésorerie</b> (Caisse, Banque, Autre) et <b>État de Rapprochement</b> (Aucun, Manuel, Automatique). Cliquez sur <b>Enregistrer</b>.</li>
        <li>La longueur et le type des codes se règlent avec <span class="btn-ui g">Configurer (Code : 4 ALPHANUM)</span>.</li>
    </ol>
    <div class="duo">
        @include('guides.partials.capture', ['img' => 'journaux', 'titre' => 'Paramétrage comptable › Modèle des Journaux',
            'legende' => $p(1) . " Nouveau Code · " . $p(2) . " Charger par défaut · " . $p(3) . " Importer Journaux (Excel/CSV : code_journal, intitule, type)."])
        @include('guides.partials.capture', ['img' => 'journal-nouveau', 'titre' => 'Fenêtre « Configuration des Journaux »'])
    </div>
    <table class="t">
        <thead><tr><th>Code conseillé</th><th>Type</th><th>Compte</th></tr></thead>
        <tbody>
            <tr><td><code>ACH</code></td><td>Achats</td><td>—</td></tr>
            <tr><td><code>VTE</code></td><td>Ventes</td><td>—</td></tr>
            <tr><td><code>BQ1</code></td><td>Trésorerie · Banque · rapprochement Manuel</td><td>52110000</td></tr>
            <tr><td><code>CAI</code></td><td>Trésorerie · Caisse</td><td>57110000</td></tr>
            <tr><td><code>OD</code></td><td>Opérations Diverses</td><td>—</td></tr>
            <tr><td><code>RAN</code></td><td>REPORT A NOUVEAU</td><td>—</td></tr>
        </tbody>
    </table>
    <div class="warn">{!! $warn !!}<div>Créez le journal d'à-nouveaux <code>RAN</code> (type « REPORT A NOUVEAU ») : il sert à l'import de la balance d'ouverture (chapitre {{ $chapitres['reprise'][0] }}) et à la reconstruction de la colonne N-1 de la liasse. Sans journal de type Trésorerie rattaché à un compte 52, le rapprochement bancaire affiche « Aucun journal de banque ».</div></div>
</section>

<section class="chap" id="postes-tresorerie">
    @include('guides.partials.tete', ['id' => 'postes-tresorerie',
        'pourquoi' => "Les postes classent les encaissements et décaissements (ventes, salaires, loyers…) pour le TFT mensuel et le plan de trésorerie.",
        'chemin' => "Paramétrage comptable › Postes de Trésorerie"])
    <ol class="steps">
        <li>Cliquez sur <span class="btn-ui">Nouveau Poste</span>.</li>
        <li><b>Nom du Poste</b>* (par exemple « Encaissements clients », « Paiement fournisseurs », « Salaires ») et <b>Catégorie</b>* (flux opérationnels, d'investissement ou de financement). <b>Enregistrer</b>.</li>
        <li>En saisie, chaque ligne de banque ou de caisse reçoit son <b>POSTE TRÉSORERIE</b> (colonne de la grille, ou « + » pour en créer un à la volée).</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'postes-tresorerie', 'titre' => 'Paramétrage comptable › Postes de Trésorerie',
        'legende' => $p(1) . " Nouveau Poste. La liste indique l'intitulé du poste et sa catégorie."])
    <div class="tip">{!! $tip !!}<div>Des lignes déjà saisies sans poste ? La page du plan de trésorerie les signale et propose <b>Affecter un poste</b> (chapitre {{ $chapitres['plan-tresorerie'][0] }}).</div></div>
</section>

<section class="chap" id="analytique">
    @include('guides.partials.tete', ['id' => 'analytique',
        'pourquoi' => "Facultatif : pour connaître le résultat par agence, chantier, projet ou département.",
        'chemin' => "Analytique › Axes analytiques · Sections analytiques · Règles de ventilation"])
    <ol class="steps">
        <li><b>Axes analytiques</b> › <span class="btn-ui">Nouvel axe</span> : <b>Code</b> (par exemple <code>AGE</code>), <b>Nom</b> (Agences), <b>Type</b> (ou « + Créer un nouveau type… »). Le code de l'axe est le « N° plan analytique » des fichiers d'import.</li>
        <li><b>Sections analytiques</b> › <span class="btn-ui">Nouvelle section</span> : cochez le ou les <b>Axes analytiques</b>, saisissez le <b>N° compte analytique</b> (lettres ou chiffres, par exemple <code>0101</code>), l'<b>Abrégé</b> et le <b>Nom de la Section</b> (Agence Nord). <b>Enregistrer</b>.</li>
        <li>Import en masse : <b>Importer</b> › fichier à 4 colonnes dans cet ordre : A N° plan analytique (= code de l'axe), B Abrégé, C Intitulé, D N° compte analytique. Bouton <b>Télécharger le modèle</b> pour partir du bon format.</li>
        <li><b>Règles de ventilation</b> : choisissez le <b>Compte Général (Charges/Produits)</b> (classe 6 ou 7), ajoutez les sections avec <b>Ajouter une ligne</b> et leurs pourcentages, jusqu'à un total de <b>100 %</b>, puis <span class="btn-ui">Enregistrer la Règle</span>. La répartition est proposée à chaque saisie sur ce compte.</li>
    </ol>
    <div class="duo">
        @include('guides.partials.capture', ['img' => 'sections-analytiques', 'titre' => 'Analytique › Sections analytiques',
            'legende' => $p(1) . " Nouvelle section · " . $p(2) . " Importer. Filtre par axe et recherche au-dessus de la liste."])
        @include('guides.partials.capture', ['img' => 'regles-ventilation', 'titre' => 'Analytique › Règles de ventilation'])
    </div>
    <div class="note">{!! $info !!}<div>Une section se reconnaît à son axe <i>et</i> à son numéro : « 1 / BOUTI » et « 2 / BOUTI » sont deux sections différentes. Une section déjà présente (même code dans le même axe) est mise à jour lors d'un import ; les codes chiffrés sont reconnus même si Excel a retiré les zéros (0101 = 101).</div></div>
</section>

<section class="chap" id="reprise">
    @include('guides.partials.tete', ['id' => 'reprise',
        'pourquoi' => "Sans soldes d'ouverture, le bilan, le TFT et la colonne N-1 de la liasse partent de zéro. L'import reprend aussi les données d'un ancien logiciel.",
        'chemin' => "Import / Export › Importation de données"])
    <p>La page « Importer vos données » rappelle les 4 étapes : <b>1</b> Configurer d'abord (nombre de caractères des comptes, tiers et journaux), <b>2</b> Charger le fichier, <b>3</b> Associer les colonnes, <b>4</b> Vérifier puis valider. Ordre conseillé : plan comptable, tiers, journaux, plan analytique, puis écritures.</p>
    @include('guides.partials.capture', ['img' => 'import-referentiels', 'titre' => 'Import / Export › Importation de données',
        'legende' => $p(1) . " Guide d'importation · " . $p(2) . " Référentiels (plan comptable, plan tiers, codes journaux, plan analytique) · " . $p(3) . " Mouvements (écritures)."])

    <h3>Importer la balance d'ouverture ou les à-nouveaux</h3>
    <ol class="steps">
        <li>Préparez un fichier (Excel, CSV ou texte), <b>une ligne par écriture</b>, au format standard ci-dessous, avec le journal <code>RAN</code> et la date du premier jour de l'exercice. Chaque pièce (même N° pièce) doit être équilibrée : débit = crédit.</li>
        <li>Onglet <b>Mouvements (écritures)</b>. Bloc <b>1 Paramètres</b> : <b>Format du fichier</b> (Texte (.txt) — .txt, .csv, .prn ; Excel/CSV — .xlsx, .xls, .xlsm, .ods, .csv ; XML ; HTML) et <b>Exercice qui reçoit les écritures</b>.</li>
        <li>Bloc <b>2 Fichier</b> : <b>Sélectionner le fichier</b> puis <span class="btn-ui">Lancer l'analyse</span>.</li>
        <li>Étape <b>Associez les colonnes de votre fichier aux champs de ComptaFlow</b> : chaque champ (date, journal, compte, débit, crédit…) est associé d'office ; corrigez si besoin en vous aidant de l'« Aperçu du fichier (10 premières lignes) », puis <span class="btn-ui">Valider le mappage</span>.</li>
        <li>Page de contrôle (« Rapport de Validation &amp; Manuel de Correction ») : les lignes sont classées <b>Prêt à l'import</b>, <b>Erreur bloquante</b> ou <b>Attention / Hors OHADA</b>. Si des comptes, journaux ou tiers manquent (« Entités Manquantes Détectées »), cliquez sur <b>Créer</b> pour les créer avec des valeurs par défaut, ou corrigez la ligne avec le crayon.</li>
        <li>Quand tout est valide (« Ecritures équilibrées et valides ! »), cliquez sur <span class="btn-ui">Lancer la migration finale</span>. Rien n'est enregistré avant ce clic. Ne fermez pas la page pendant « Migration en cours… ».</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'import-mouvements', 'titre' => 'Importation de données › Mouvements (écritures)',
        'legende' => $p(1) . " format du fichier · " . $p(2) . " exercice qui reçoit les écritures · " . $p(3) . " Lancer l'analyse. Le tableau rappelle le format standard reconnu d'office."])
    <table class="t">
        <thead><tr><th>Col.</th><th>Contenu</th><th>Col.</th><th>Contenu</th></tr></thead>
        <tbody>
            <tr><td>A</td><td>Date (020126, 02012026, 02/01/2026, 2026-01-02 ou date Excel)</td><td>G</td><td>Débit (1500, 1 500, 1500,50)</td></tr>
            <tr><td>B</td><td>N° pièce (regroupe les lignes d'une écriture)</td><td>H</td><td>Crédit</td></tr>
            <tr><td>C</td><td>Code journal</td><td>I</td><td>Tiers</td></tr>
            <tr><td>D</td><td>Référence</td><td>J</td><td>N° plan analytique (0 = ligne générale)</td></tr>
            <tr><td>E</td><td>Compte</td><td>K</td><td>N° section analytique</td></tr>
            <tr><td>F</td><td>Libellé</td><td></td><td></td></tr>
        </tbody>
    </table>
    <div class="note">{!! $info !!}<div>Un fichier texte sans en-tête dans cet ordre (A, B, C…) est associé automatiquement ; avec un en-tête (Excel, CSV, XML, HTML), les colonnes sont reconnues par leur nom. Le mapping du dernier import est repris s'il a le même nombre de colonnes.</div></div>
    <div class="err">{!! $err !!}<div><b>Erreurs fréquentes.</b> « Le total débit ne correspond pas au total crédit » : une ligne manque ou un montant est faux dans le fichier. « Le mapping ne correspond pas au contenu du fichier » : une colonne est mal associée ; corrigez-la ou cliquez sur <b>Continuer quand même</b> en connaissance de cause. Le bouton <b>Lancer la migration finale</b> reste grisé tant qu'il reste des erreurs bloquantes (<b>Exporter Erreurs</b> donne leur liste).</div></div>
    <div class="tip">{!! $tip !!}<div>Un import validé par erreur s'annule en bloc depuis <b>Gouvernance › Annulation d'imports</b>, sans toucher aux autres écritures (chapitre {{ $chapitres['gouvernance'][0] }}). Les référentiels se reprennent de la même façon depuis l'onglet <b>Référentiels</b> (bouton <b>Charger et associer les colonnes</b> de chaque carte).</div></div>

    <h3>Exporter (sauvegarde ou reprise ailleurs)</h3>
    <p><b>Import / Export › Exportation de données</b> : onglet <b>Référentiels</b> (plan comptable, tiers, journaux en Excel, CSV ou texte ; plan analytique en .xlsx) et onglet <b>Mouvements (écritures)</b> : <b>1 Quelles écritures ?</b> (Période, Journal, Statut « Validées uniquement » recommandé ou « Toutes ») puis <b>2 Format de sortie</b> (Excel, CSV séparateur point-virgule, Texte à tabulations au format JJMMAA des logiciels comptables) et <span class="btn-ui">Générer l'export</span>.</p>
    @include('guides.partials.capture', ['img' => 'export', 'titre' => 'Import / Export › Exportation de données'])
</section>

{{-- ===================================================================== QUOTIDIEN --}}
@include('guides.partials.partie', ['nom' => 'Travailler au quotidien', 'sous' => "Saisir, contrôler, rapprocher"])

<section class="chap" id="saisie">
    @include('guides.partials.tete', ['id' => 'saisie',
        'pourquoi' => "Une pièce s'enregistre quand le total du débit est égal au total du crédit.",
        'chemin' => "Traitement › Saisie › Nouvelle saisie"])
    @include('guides.partials.capture', ['img' => 'saisie', 'titre' => 'Traitement › Nouvelle saisie',
        'legende' => $p(1) . " JOURNAL · " . $p(2) . " MOIS · " . $p(3) . " JOUR · " . $p(4) . " Scanner facture · " . $p(5) . " Libellé de l'opération · " . $p(6) . " lignes de la pièce · " . $p(7) . " Ajouter la ligne · " . $p(8) . " Valider &amp; enregistrer · " . $p(9) . " Enregistrer comme brouillon."])
    <ol class="steps">
        <li>En-tête : l'<b>EXERCICE</b> est rappelé ; choisissez le <b>JOURNAL</b>* (par exemple <code>ACH - Achats</code>), le <b>MOIS</b>* et le <b>JOUR</b>*. Le <b>N° DE SAISIE</b> est attribué automatiquement. Un <b>MODÈLE DE SAISIE</b> pré-remplit les lignes d'une opération répétitive.</li>
        <li>Cliquez sur <span class="btn-ui" style="background:#4f46e5">+ Nouvelle saisie</span> si la grille n'est pas ouverte. Saisissez le <b>Libellé de l'opération</b>* et la <b>Réf. pièce</b> (numéro de facture) ; joignez le justificatif avec <b>Pièce jointe</b>.</li>
        <li>Pour chaque ligne : <b>COMPTE GÉNÉRAL</b>* (tapez le début du numéro ou de l'intitulé), <b>COMPTE TIERS</b> pour un compte 40/41, montant au <b>DÉBIT</b> ou au <b>CRÉDIT</b>, <b>POSTE TRÉSORERIE</b> pour une ligne de banque ou de caisse. Les boutons <b>TVA</b> et <b>ANALYT.</b> calculent la TVA et ouvrent la ventilation analytique.</li>
        <li>Cliquez sur <span class="btn-ui g">Ajouter la ligne</span> après chaque ligne. Le pied indique « Débit … · Crédit … » et le badge rouge <b>Non équilibré</b> tant que la pièce ne s'équilibre pas.</li>
        <li>Quand le badge disparaît, cliquez sur <span class="btn-ui" style="background:#11875a">Valider &amp; enregistrer</span>. La pièce apparaît dans « Écritures du journal » sous la grille.<span class="voir">Pour finir plus tard : <b>Enregistrer comme brouillon</b> (retrouvé dans Rejets &amp; brouillons).</span></li>
    </ol>
    <table class="t">
        <thead><tr><th>Exemple : facture d'achat 1 003 000 TTC</th><th>Compte</th><th>Tiers</th><th>Débit</th><th>Crédit</th></tr></thead>
        <tbody>
            <tr><td>Achats de marchandises</td><td>60110000</td><td></td><td>850 000</td><td></td></tr>
            <tr><td>TVA récupérable 18 %</td><td>44520000</td><td></td><td>153 000</td><td></td></tr>
            <tr><td>SOCOBAT SARL</td><td>40110000</td><td>40100001</td><td></td><td>1 003 000</td></tr>
        </tbody>
    </table>
    <div class="tip">{!! $tip !!}<div>Un compte, un tiers, un journal ou un poste manquant se crée sans quitter la saisie avec les boutons <b>+</b> (fenêtres « Nouveau Compte », « Nouveau Tiers », « Nouveau Journal », « Nouveau Poste »). Le bouton <b>Modèle</b> enregistre la pièce comme modèle (« Nouveau Modèle de Saisie », par exemple « ACHAT FOURNISSEUR TVA 18% »).</div></div>
    <div class="err">{!! $err !!}<div><b>Erreurs fréquentes.</b> <b>Valider &amp; enregistrer</b> reste grisé : la pièce est déséquilibrée ou une ligne n'a pas de compte. Le filtre <b>Déséquilibrées uniquement</b> de la liste retrouve les pièces à corriger. Impossible de saisir : l'exercice sélectionné est clôturé ou la date tombe hors de l'exercice.</div></div>
    <div class="note">{!! $info !!}<div>Si l'entreprise a activé la validation des écritures, la pièce d'un collaborateur sans droit de validation part dans <b>Gouvernance › Tâches &amp; validations</b> avant d'être définitive ; refusée, elle revient dans <b>Rejets &amp; brouillons</b> avec son motif.</div></div>
</section>

<section class="chap" id="ia">
    @include('guides.partials.tete', ['id' => 'ia',
        'pourquoi' => "Photo ou PDF d'une facture : l'IA propose l'écriture, vous la relisez et la validez. Rien n'est enregistré sans vous.",
        'chemin' => ["Traitement › Saisie › Nouvelle saisie › Scanner facture", "Traitement › Saisie › Imputation par lot · Analyse Comptable IA · Assistant IA Premium"]])
    <h3>Scanner une facture</h3>
    <ol class="steps">
        <li>Dans <b>Nouvelle saisie</b>, choisissez le journal et le mois puis cliquez sur <span class="btn-ui g">Scanner facture</span>. La page « Saisie comptable par scan » s'ouvre.</li>
        <li>Zone <b>Importer Facture</b> : <b>CLIQUER OU GLISSER</b> le fichier (photo ou PDF). Pendant « ANALYSE… », l'IA lit le fournisseur, la date, le HT, la TVA et le TTC.</li>
        <li>Tableau <b>ÉCRITURES GÉNÉRÉES</b> : vérifiez chaque ligne (Compte Général, TVA, Compte Tiers, Libellé, Débit, Crédit, Poste Trésorerie). <b>APPLIQUER TVA 18%</b> recalcule la TVA ; « Nouveau Tiers Comptable » crée le fournisseur s'il n'existe pas.</li>
        <li>Quand <b>BALANCE</b> est à zéro, cliquez sur <span class="btn-ui">VALIDER &amp; ENREGISTRER L'ÉCRITURE</span> (ou <b>ENREGISTRER EN BROUILLON</b>).</li>
    </ol>
    <h3>Imputation par lot (plusieurs factures)</h3>
    <ol class="steps">
        <li>Choisissez le <b>Journal des factures</b> (ou « Choisi par l'IA »), le <b>Journal de règlement</b> et le <b>Compte de trésorerie</b>.</li>
        <li>Déposez les fichiers dans « Cliquer ou glisser les factures ici » (PDF, JPG ou PNG, 10 Mo maximum par fichier). Une carte par facture ; l'écriture de règlement n'est proposée que si la facture est payée.</li>
        <li>Relisez chaque carte puis <span class="btn-ui">Valider toutes les factures prêtes</span>.</li>
    </ol>
    <p><b>Analyse Comptable IA</b> analyse un classeur Excel et propose des écritures ; <b>Assistant IA Premium</b> répond à vos questions sur votre comptabilité.</p>
    @include('guides.partials.capture', ['img' => 'ia-verrouillee', 'titre' => 'IA non incluse dans l\'abonnement',
        'legende' => $p(1) . " entrées IA grisées avec un cadenas : la page indique « Abonnement supérieur requis »."])
    <div class="warn">{!! $warn !!}<div>Une proposition automatique doit toujours être relue. Si les entrées IA sont grisées avec un cadenas, l'IA (scan de factures, scan par lot, analyse comptable et assistant) n'est pas incluse dans l'abonnement : contactez l'assistance DC-KNOWING (07 67 13 19 93). « Le quota mensuel d'utilisation de l'IA de votre entreprise est atteint » : le quota se réinitialise chaque mois ou s'augmente auprès de DC-KNOWING.</div></div>
    <div class="note">{!! $info !!}<div>L'historique des analyses, des corrections apportées aux propositions et des volumes se consulte dans <b>Gouvernance › Contrôle &amp; audit</b>, onglet <b>Audit de l'IA</b>.</div></div>
</section>

<section class="chap" id="consultation">
    @include('guides.partials.tete', ['id' => 'consultation',
        'pourquoi' => "Retrouver une pièce, la corriger, reprendre un brouillon ou une écriture refusée.",
        'chemin' => ["Traitement › Consultation › Liste des écritures · Hub des Journaux · Hub des Tiers", "Traitement › Suivi › Rejets & brouillons"]])
    <h3>Liste des écritures</h3>
    <p>En haut, <b>TOTAL DÉBIT</b>, <b>TOTAL CRÉDIT</b> et <b>ÉQUILIBRE</b> de la sélection. Les filtres s'appliquent dès la frappe : « Libellé, référence, n° de compte ou de tiers… », <b>N° de saisie</b>, mois, journal, tiers, et <b>Tous postes / Définis / Non définis</b> pour le poste de trésorerie. Réglez <b>Pièces par page</b> (25, 50, 100). Un clic sur une pièce l'ouvre pour la consulter ou la modifier.</p>
    @include('guides.partials.capture', ['img' => 'liste-ecritures', 'titre' => 'Traitement › Liste des écritures'])
    <p><b>Hub des Journaux</b> regroupe les pièces par journal ; <b>Hub des Tiers</b> donne, pour chaque tiers, ses écritures et son solde (recherche « Rechercher un tiers (n°, nom)… »).</p>
    <h3>Rejets &amp; brouillons</h3>
    <ol class="steps">
        <li>Onglet <b>Rejetées</b> : chaque pièce refusée affiche son <b>Motif</b> (« Libellé incorrect », « Comptes incorrects », « Montant erroné », « Pièce justificative manquante »…). Cliquez sur <b>Corriger</b>, modifiez puis revalidez ; ou <b>Supprimer</b>.</li>
        <li>Onglet <b>Brouillons</b> : les saisies et scans enregistrés en brouillon. <b>Reprendre</b> rouvre la pièce dans Nouvelle saisie ; <b>Supprimer</b> l'efface.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'rejets-brouillons', 'titre' => 'Traitement › Rejets & brouillons',
        'legende' => $p(1) . " Rejetées · " . $p(2) . " Brouillons. « Aucune écriture rejetée » : toutes les pièces soumises ont été acceptées pour cet exercice."])
</section>

<section class="chap" id="corrections">
    @include('guides.partials.tete', ['id' => 'corrections',
        'pourquoi' => "Corriger en masse sans ressaisir : doublons, mauvais compte, libellés, écritures répétitives.",
        'chemin' => "Correction Écriture › Détection de doublons · Modification par lot · Réimputation · Copie d'écritures"])
    <table class="t">
        <thead><tr><th>Page</th><th>Comment faire</th></tr></thead>
        <tbody>
            <tr><td><b>Détection de doublons</b></td><td>Filtrez par journal, mois ou « Montant minimum ». Les pièces identiques sont regroupées (N° saisie, référence, libellé, comptes, auteur) ; la pièce « originale » est signalée, supprimez la copie.</td></tr>
            <tr><td><b>Modification par lot</b></td><td>Filtrez, cochez les lignes (Maj + clic pour une plage), choisissez le champ à modifier — <b>Compte général</b>, <b>Tiers</b>, <b>Libellé</b> ou <b>Référence</b> —, saisissez la nouvelle valeur puis <b>Appliquer</b>.</td></tr>
            <tr><td><b>Réimputation</b></td><td>Filtrez par <b>Compte général</b>, journal, période ; <b>Tout sélectionner</b> ou cochez ; choisissez le <b>Nouveau compte général</b> puis <b>Appliquer la réimputation</b> et confirmez. Seul le compte change : montants, dates, journaux, tiers et n° de saisie restent identiques, l'équilibre est conservé.</td></tr>
            <tr><td><b>Copie d'écritures</b></td><td><b>1 · D'où l'on copie</b> : Journal d'origine, Mois d'origine, <b>Afficher les écritures</b> ; cochez les lignes puis indiquez le journal et le mois de destination. Tout est recopié tel quel ; seuls le journal, le mois et les numéros de saisie changent. Les reports à nouveau ne se copient jamais.</td></tr>
        </tbody>
    </table>
    @include('guides.partials.capture', ['img' => 'correction-doublons', 'titre' => 'Correction Écriture › Détection de doublons'])
    <div class="warn">{!! $warn !!}<div>Ces corrections agissent sur de nombreuses lignes à la fois et sont tracées dans <b>Contrôle &amp; audit</b> (action « Réimputation », « Modification »…). Vérifiez votre filtre avant d'appliquer.</div></div>
</section>

<section class="chap" id="lettrage">
    @include('guides.partials.tete', ['id' => 'lettrage',
        'pourquoi' => "Lettrer, c'est associer une facture et son règlement pour un même tiers : ce qui reste non lettré est ce qui reste à payer ou à encaisser.",
        'chemin' => "Traitement › Consultation › Lettrage des Tiers"])
    <ol class="steps">
        <li><b>SÉLECTIONNER UN TIERS</b> : « -- Choisir un client ou fournisseur -- ». Tant qu'aucun tiers n'est choisi, la page affiche « Prêt à lettrer ? ».</li>
        <li>Deux colonnes s'affichent : <b>Débit</b> et <b>Crédit</b>, avec la date, le libellé et le montant des écritures non lettrées. Cochez la facture d'un côté et le ou les règlements de l'autre (compteur « n sélectionnées »).</li>
        <li>Le pied affiche <b>Total Débit</b>, <b>Total Crédit</b> et <b>Écart</b>. Quand l'écart vaut 0, cliquez sur <span class="btn-ui">Lettrer</span>.</li>
        <li>Cochez <b>Afficher les écritures lettrées</b> pour revoir ce qui a déjà été lettré.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'lettrage', 'titre' => 'Traitement › Lettrage des Tiers',
        'legende' => $p(1) . " choix du client ou du fournisseur."])
    <div class="err">{!! $err !!}<div><b>Le tiers n'apparaît pas ?</b> Les écritures doivent porter le tiers dans la colonne COMPTE TIERS au moment de la saisie. Corrigez-les avec <b>Correction Écriture › Modification par lot</b> (champ Tiers).</div></div>
</section>

<section class="chap" id="rapprochement">
    @include('guides.partials.tete', ['id' => 'rapprochement',
        'pourquoi' => "Chaque mois, vérifiez que le relevé de la banque et le compte banque de la comptabilité disent la même chose.",
        'chemin' => "Immo & Banque › Rapprochement Bancaire"])
    <ol class="steps">
        <li><b>1 Banque</b> : choisissez le <b>Journal de banque</b> (par exemple BQ1). « Colonnes déjà mémorisées pour cette banque » s'affiche si vous avez déjà rapproché ce compte.</li>
        <li><b>2 Relevé bancaire</b> : « Déposez le relevé ici ou cliquez pour le choisir » — Excel (.xlsx, .xls) ou CSV, tel que fourni par la banque.</li>
        <li><b>3 Colonnes du relevé</b> : les colonnes sont reconnues automatiquement ; <b>Vérifier ou modifier</b> si besoin. Choisissez <b>Colonnes Débit et Crédit</b> ou <b>Une colonne Montant (signé)</b>, la <b>Ligne d'en-tête</b>, puis <b>Date</b>*, <b>Libellé</b>*, <b>Débit (sorties)</b> / <b>Crédit (entrées)</b> ou <b>Montant</b>*, et facultativement <b>Référence</b> et <b>Solde</b>.</li>
        <li><b>4 Période et solde</b> : <b>Du</b> / <b>Au</b> (devinés d'après le relevé), <b>Solde du relevé en fin de période</b>, <b>Écart de dates toléré</b>. Cliquez sur <span class="btn-ui">Rapprocher</span>.</li>
        <li>Résultat : « Rapprochement équilibré » ou « Écart non expliqué ». Les lignes rapprochées automatiquement (même montant en sens opposé, dates proches, libellé ou référence les plus proches) sont listées ; en dessous, les <b>non rapprochées</b> : présentes à la banque mais pas en comptabilité (frais, agios à comptabiliser), et en comptabilité mais pas encore à la banque (chèques non encaissés).</li>
        <li>Pour rapprocher à la main : cochez une ligne de chaque section non rapprochée puis <b>Rapprocher ces deux lignes</b> ; <b>Défaire</b> annule un rapprochement. <b>Relancer l'automatique</b>, puis exportez en <b>Excel</b> ou <b>PDF</b>.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'rapprochement', 'titre' => 'Immo & Banque › Rapprochement Bancaire',
        'legende' => "Les quatre étapes du nouveau rapprochement ; à droite « Comment ça marche » et « Colonnes utiles du relevé ». En bas, les 10 derniers rapprochements (bouton Ouvrir)."])
    <div class="err">{!! $err !!}<div><b>« Aucun journal de banque »</b> : créez un journal de type « Trésorerie » rattaché à un compte 52 (bouton <b>Paramétrer les journaux</b>). <b>Écart non expliqué</b> : vérifiez le solde du relevé saisi, les écarts sur les lignes rapprochées à la main ou des opérations antérieures à la période.</div></div>
</section>

<section class="chap" id="immobilisations">
    @include('guides.partials.tete', ['id' => 'immobilisations',
        'pourquoi' => "Le registre des immobilisations calcule le plan d'amortissement et passe les dotations de l'exercice.",
        'chemin' => "Immo & Banque › Immobilisations"])
    <ol class="steps">
        <li>Cliquez sur <span class="btn-ui">Nouvelle immobilisation</span>, ou, dans le bloc <b>Écritures à immobiliser</b> (débits de classe 2 de l'exercice sans fiche), sur <b>Créer la fiche</b> : le formulaire est pré-rempli depuis l'écriture.</li>
        <li><b>Identification</b> : <b>Libellé du bien</b>*, <b>Code Inventaire</b>, <b>Catégorie</b>* (Corporelle, Incorporelle, Financière).</li>
        <li><b>Comptes Comptables</b> : <b>Compte Immo (Cl. 2)</b>*, <b>Compte Amort. (Cl. 28)</b>*, <b>Compte Dotation (Cl. 68)</b>*.</li>
        <li><b>Valeurs &amp; Dates</b> : <b>Date Acquisition</b>*, <b>Valeur d'Acquisition</b>* (FCFA), <b>Date Mise en Service</b>* ; <b>Amortissement</b> : <b>Durée (Années)</b> et <b>Méthode</b> (Linéaire, Dégressif) — le taux est calculé. <span class="btn-ui">Enregistrer l'Immobilisation</span>.</li>
        <li>Dans le <b>Registre des immobilisations</b>, cliquez sur une ligne pour voir son <b>Plan d'amortissement</b> (Année, Dotation, Cumul, VNC fin, Statut Comptabilisée / Prévisionnelle) ; <b>Recalculer le plan</b> après une modification, <b>PDF</b> pour l'imprimer.</li>
        <li>En fin d'exercice : <span class="btn-ui">Comptabiliser les dotations 2026</span>. Le bloc <b>Contrôle comptabilité ↔ registre</b> doit afficher « Concordant ».</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'immobilisations', 'titre' => 'Immo & Banque › Immobilisations',
        'legende' => $p(1) . " Nouvelle immobilisation · " . $p(2) . " Comptabiliser les dotations de l'exercice. Filtres par catégorie et statut (En service, Cédées)."])
</section>

{{-- ===================================================================== ÉTATS --}}
@include('guides.partials.partie', ['nom' => 'Éditer les états', 'sous' => "Tous les états portent sur l'exercice sélectionné"])

<section class="chap" id="etats-comptables">
    @include('guides.partials.tete', ['id' => 'etats-comptables',
        'pourquoi' => "Commencez toujours par la balance : si elle est équilibrée et que les comptes d'attente (47) sont soldés, les autres états le seront aussi.",
        'chemin' => "Pilotage › Rapports › Grand livre · Grand livre des tiers · Balance · Balance des tiers"])
    <p>Les quatre pages ont la même présentation : <b>Critères de l'état</b> à gauche, <b>documents générés</b> à droite (chaque génération est conservée : aperçu, téléchargement ou suppression).</p>
    <ol class="steps">
        <li><b>PÉRIODE</b> : <b>Du</b> / <b>Au</b>, ou les raccourcis <b>Exercice</b>, <b>T1</b>, <b>T2</b>, <b>T3</b>, <b>T4</b>.</li>
        <li><b>PLAGE DE COMPTES</b> (ou de tiers) : interrupteur <b>Tous les comptes</b>, ou <b>Du compte</b> / <b>Au compte</b> (tapez un début de numéro ou un mot de l'intitulé ; l'ordre des bornes est rétabli automatiquement).</li>
        <li><b>OPTIONS</b> : pour la balance, <b>Présentation</b> en <b>4 colonnes</b>, <b>6 colonnes</b> ou <b>8 colonnes</b> ; <b>Numéros de compte affichés</b> : <b>D'origine</b>, <b>ComptaFlow</b> ou <b>Les deux</b> ; <b>Format du fichier</b> : <b>PDF</b>, <b>Excel</b> ou <b>CSV</b>.</li>
        <li><span class="btn-ui g">Prévisualiser</span> pour vérifier à l'écran, puis <span class="btn-ui">Générer</span>. Le document rejoint la liste de droite (filtres Tous, PDF, Excel, CSV).</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'balance', 'titre' => 'Pilotage › Rapports › Balance',
        'legende' => $p(1) . " raccourcis de période · " . $p(2) . " Tous les comptes ou une plage · " . $p(3) . " présentation 4, 6 ou 8 colonnes · " . $p(4) . " format PDF, Excel ou CSV · " . $p(5) . " Prévisualiser · " . $p(6) . " Générer."])
    <table class="t">
        <thead><tr><th>État</th><th>Contenu</th></tr></thead>
        <tbody>
            <tr><td><b>Balance</b></td><td>Soldes d'ouverture, mouvements et soldes de clôture de chaque compte général.</td></tr>
            <tr><td><b>Balance des tiers</b></td><td>Même chose par tiers (Du tiers / Au tiers).</td></tr>
            <tr><td><b>Grand livre</b></td><td>Détail des écritures de chaque compte, avec solde progressif.</td></tr>
            <tr><td><b>Grand livre des tiers</b></td><td>Détail des écritures de chaque client ou fournisseur : base des relances.</td></tr>
        </tbody>
    </table>
</section>

<section class="chap" id="etats-financiers">
    @include('guides.partials.tete', ['id' => 'etats-financiers',
        'pourquoi' => "Les états de synthèse SYSCOHADA, calculés en direct depuis les écritures.",
        'chemin' => "Pilotage › États financiers › Bilan Actif/Passif · Compte de Résultat · Compte d'Exp. Mensuel · Flux de Trésorerie (TFT) · TFT Mensuel"])
    <ol class="steps">
        <li><b>Bilan Actif/Passif</b> (« Situation patrimoniale ») : choisissez la période (<b>Tout l'exercice</b>, <b>Fin janvier</b>…), cochez <b>Comptes</b> pour voir le détail des comptes de chaque poste et <b>N-1</b> pour la comparaison avec l'exercice précédent.</li>
        <li><b>Compte de Résultat</b> (SYSCOHADA révisé, lignes TA à XI) : période <b>Tout l'exercice</b> ou un mois seul, option <b>Comptes</b>.</li>
        <li>Choisissez <b>Couleur</b> ou <b>Noir &amp; blanc</b> puis <span class="btn-ui">Télécharger</span> (PDF ou Excel).</li>
        <li><b>Compte d'Exp. Mensuel</b>, <b>Flux de Trésorerie (TFT)</b> et <b>TFT Mensuel</b> : tableaux mois par mois avec cartes de synthèse (Total produits, Total charges, Résultat net ; Opérationnel, Investissement, Financement, Variation totale, Solde trésorerie). <b>Vue en Masse</b> regroupe les lignes ; <b>Télécharger</b> exporte.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'bilan', 'titre' => 'Pilotage › États financiers › Bilan Actif/Passif',
        'legende' => $p(1) . " période · " . $p(2) . " détail des comptes · " . $p(3) . " colonne N-1 · " . $p(4) . " couleur ou noir et blanc · " . $p(5) . " Télécharger."])
    <div class="duo">
        @include('guides.partials.capture', ['img' => 'compte-resultat', 'titre' => 'Compte de Résultat'])
        @include('guides.partials.capture', ['img' => 'tft-mensuel', 'titre' => 'TFT Mensuel'])
    </div>
    <div class="err">{!! $err !!}<div><b>Le bilan n'est pas équilibré ?</b> Une pièce est déséquilibrée (filtre <b>Déséquilibrées uniquement</b> de la saisie) ou un compte n'est rattaché à aucun poste. <b>Colonne N-1 vide</b> : l'exercice précédent n'existe pas dans ComptaFlow ; importez-le ou reconstruisez l'ouverture (chapitre {{ $chapitres['liasse-n1'][0] }}).</div></div>
</section>

<section class="chap" id="plan-tresorerie">
    @include('guides.partials.tete', ['id' => 'plan-tresorerie',
        'pourquoi' => "Le plan de trésorerie ventile, mois par mois, les encaissements et décaissements de la banque et de la caisse par poste.",
        'chemin' => ["Page « Poste Trésorerie » (adresse /poste)", "Pilotage › États financiers › TFT Mensuel"]])
    <ol class="steps">
        <li>Le bandeau jaune indique le nombre de « ligne(s) de trésorerie sans poste » sur l'exercice : elles iraient sur la ligne « Non affecté ». Cliquez sur <span class="btn-ui">Affecter un poste</span> et choisissez un poste pour chacune ou pour une sélection.</li>
        <li><b>Lier les écritures</b> rattache automatiquement les écritures aux postes connus.</li>
        <li><span class="btn-ui g">Générer Plan</span> : choisissez la période dans la fenêtre puis générez le PDF du plan de trésorerie par postes.</li>
        <li><b>Nouveau poste</b> crée un poste manquant (comme au chapitre {{ $chapitres['postes-tresorerie'][0] }}).</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'plan-tresorerie', 'titre' => 'Poste Trésorerie › plan de trésorerie',
        'legende' => $p(1) . " Affecter un poste · " . $p(2) . " Générer Plan · " . $p(3) . " Lier les écritures · " . $p(4) . " Nouveau poste."])
</section>

<section class="chap" id="etats-analytiques">
    @include('guides.partials.tete', ['id' => 'etats-analytiques',
        'pourquoi' => "Les états par axe et par section, si vous avez ventilé vos charges et produits.",
        'chemin' => "Analytique › Balance analytique · Grand livre analytique · Résultat analytique · Rapport analytique · États analytiques"])
    <ol class="steps">
        <li><b>États analytiques</b> : choisissez l'état (Balance, Grand livre, Compte d'exploitation mensuel, Compte de résultat, Bilan actif / passif, Tableau des flux de trésorerie), l'<b>axe</b> et la <b>section</b> (ou « Toutes (consolidé) »), puis <span class="btn-ui">Calculer</span>. <b>Couleur</b> / <b>Noir &amp; blanc</b> et <b>PDF</b> pour l'imprimer.</li>
        <li><b>Résultat analytique</b> : <b>AXE ANALYTIQUE</b>, <b>DATE DÉBUT</b>, <b>DATE FIN</b>, <b>Calculer</b> : rentabilité par section.</li>
        <li><b>Balance analytique</b> et <b>Grand livre analytique</b> : <b>Filtrer</b> puis <b>Générer Balance</b> (PDF ou Excel).</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'analytique-etats', 'titre' => 'Analytique › États analytiques'])
</section>

{{-- ===================================================================== LIASSE --}}
@include('guides.partials.partie', ['nom' => 'Liasse fiscale', 'sous' => "Liasse SN / SMT et fichier XML de télédéclaration"])

<section class="chap vert" id="liasse">
    @include('guides.partials.tete', ['id' => 'liasse',
        'pourquoi' => "La liasse se calcule depuis la balance : corriger une écriture corrige la liasse au prochain affichage. Seul ce que la comptabilité ne fournit pas se saisit.",
        'chemin' => "Pilotage › Document comptable › Liasse Fiscale"])
    @include('guides.partials.capture', ['img' => 'liasse', 'titre' => 'Pilotage › Document comptable › Liasse Fiscale',
        'legende' => $p(1) . " SN / SMT · " . $p(2) . " Contrôles · " . $p(3) . " Identification · " . $p(4) . " Saisies et notes · " . $p(5) . " Fichier XML DGI · " . $p(6) . " Voir tout · " . $p(7) . " Télécharger la liasse · " . $p(8) . " Voir (cette page en plein écran). À gauche, la navigation entre les 39 feuilles."])
    <h3>1. Choisir la liasse</h3>
    <p>Boutons <b>SN</b> (système normal : régimes 1 et 2) et <b>SMT</b> (système minimal de trésorerie : régimes 3 et 4, chiffre d'affaires ≤ 60 M en négoce, 40 M en artisanat, 30 M en services). La barre rappelle le <b>Total bilan</b>, le <b>Résultat</b> et le nombre de feuilles et de pages.</p>
    <h3>2. Naviguer, Voir et Voir tout</h3>
    <ol class="steps">
        <li>Le volet <b>NAVIGATION</b> liste les feuilles (Couverture, Page de garde, Fiche R1…, Bilan, Compte de résultat, TFT, notes). Tapez dans « Page, titre ou mot… » pour filtrer.</li>
        <li>Au-dessus de chaque feuille : <b>Voir</b> l'affiche en plein écran (flèches pour passer à la suivante) ; <b>PDF de cette page</b> l'imprime seule.</li>
        <li><b>Voir tout</b> lit toute la liasse à la suite en plein écran.</li>
    </ol>
    <h3>3. Saisir sur les feuilles</h3>
    <ol class="steps">
        <li>Les zones à remplir encore vides sont <b>surlignées en jaune clair</b> à l'écran (jamais à l'impression). Cliquez dans la zone et tapez.</li>
        <li>Quittez la zone, attendez une seconde ou appuyez sur Entrée : un petit témoin <b>« Enregistré »</b> apparaît. Échap annule la frappe en cours ; effacer le texte efface la donnée.</li>
        <li>À saisir en général : dates d'arrêté et de signature, note 2, effectifs et masse salariale (note 27B), réintégrations et déductions (note 37), commentaires, lignes FF à FQ du TFT (en bleu, proposées et modifiables).</li>
        <li>Le volet <b>Saisies et notes</b> regroupe les textes longs, en onglets : <b>Notes à imprimer</b>, <b>Fiches R1 · R2</b>, <b>Note 2</b>, <b>Effectifs</b>, <b>Impôt</b> (SN), <b>Commentaires</b>, <b>Fiche R4</b>, <b>Notes DGI</b>. Rien n'y est enregistré avant <b>Enregistrer</b>, sauf les cases A / N/A des onglets Fiche R4 et Notes DGI, enregistrées au clic.</li>
    </ol>
    <div class="warn">{!! $warn !!}<div>Formats contrôlés : NCC (7 chiffres et une lettre), dates jj/mm/aaaa, montants, e-mail, codes de la note 36 (forme juridique 00 à 09, régime fiscal 1 à 4). Une valeur refusée reste en rouge avec son message ; rien n'est enregistré. Les zones réservées à la DGI ne sont pas modifiables.</div></div>
    <h3>4. Fiche R4 et notes DGI : choisir ce qui est imprimé</h3>
    <ol class="steps">
        <li>Ouvrez <b>Saisies et notes</b> › onglet <b>Fiche R4</b> : la fiche s'affiche telle qu'imprimée, avec une case <b>A</b> (applicable) ou <b>N/A</b> par note.</li>
        <li>Par défaut, une note est « A » si elle contient des données de l'exercice ; la note 36 est toujours « A ».</li>
        <li>Cliquez sur <b>A</b> ou <b>N/A</b> d'une ligne : la note est imprimée ou retirée et la liasse est renumérotée. L'onglet <b>Notes DGI</b> fait de même pour les états supplémentaires DGI.</li>
        <li>Pour revenir au choix automatique : onglet <b>Notes à imprimer</b>. Les notes non retenues restent visibles à l'écran, grisées (« non imprimé »).</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'liasse-r4', 'titre' => 'Liasse › Saisies et notes › Fiche R4'])
    <h3>5. Contrôles de cohérence</h3>
    <p>La pastille <b>Contrôles</b> indique le nombre d'écarts et de points « à vérifier » (ou « tout est cohérent »). Cliquez dessus : chaque contrôle donne le montant attendu, le montant obtenu, l'écart, la page concernée et la saisie qui le corrige ; <b>Saisir sur la feuille</b> amène à la zone.</p>
    @include('guides.partials.capture', ['img' => 'liasse-controles', 'titre' => 'Liasse › Contrôles', 'classe' => 'moyen'])
    <table class="t">
        <thead><tr><th>Statut</th><th>Que faire</th></tr></thead>
        <tbody>
            <tr><td><b style="color:#b42318">écart</b></td><td>À corriger avant le dépôt (pièces déséquilibrées, bilan BZ ≠ DZ, résultat CJ ≠ XI, trésorerie du TFT ≠ BT − DT, renseignements obligatoires manquants…).</td></tr>
            <tr><td><b style="color:#8a5a00">à vérifier</b></td><td>Souvent un classement de comptes : à justifier ou corriger.</td></tr>
            <tr><td><b>information</b> / <b style="color:#11875a">satisfait</b></td><td>Rien à faire. Une tolérance d'un franc couvre les arrondis.</td></tr>
        </tbody>
    </table>
    <h3>6. Télécharger</h3>
    <p><span class="btn-ui" style="background:#00602b">Télécharger la liasse</span> produit un seul PDF numéroté comme le dépôt (couverture et page de garde hors numérotation). La flèche à côté propose les <b>Pages de garde et intercalaires</b> seules et les états <b>301</b> / <b>302</b> déposés (fichiers PDF que vous ajoutez sur leur feuille avec <b>Choisir le PDF</b>). Mode <b>Couleur</b> ou <b>Noir &amp; blanc</b> dans la barre.</p>
</section>

<section class="chap vert" id="liasse-n1">
    @include('guides.partials.tete', ['id' => 'liasse-n1',
        'pourquoi' => "Dossier repris en cours de vie : sans exercice précédent dans ComptaFlow, le bilan N-1 et la trésorerie d'ouverture (ZA) seraient nuls.",
        'chemin' => "Pilotage › Document comptable › Liasse Fiscale (encadré en tête de la liasse et au-dessus du TFT)"])
    <ol class="steps">
        <li>L'encadré annonce le nombre d'à-nouveaux trouvés (journal RAN, AN, REPORT, OUVERTURE… ou type « REPORT A NOUVEAU »), s'ils sont équilibrés et la trésorerie qu'ils ouvrent, et pose la question <b>« Reconstruire l'ouverture à partir des à-nouveaux ? »</b>.</li>
        <li><b>Oui</b> : la fenêtre « Reconstruction en cours… » suit quatre étapes — lecture des à-nouveaux, contrôle d'équilibre, calcul du bilan d'ouverture, enregistrement. Une étape refusée arrête tout et donne la raison, avec un bouton vers l'import.</li>
        <li><b>Non</b> : l'encadré propose d'importer la balance (ou les à-nouveaux) des exercices précédents (chapitre {{ $chapitres['reprise'][0] }}).</li>
        <li>Ensuite, l'en-tête indique la date et l'auteur de la reconstruction et propose <b>Relancer la reconstruction</b> (après une correction des à-nouveaux) et <b>Annuler la reconstruction</b>.</li>
    </ol>
    <table class="t">
        <thead><tr><th>État</th><th>Avec le N-1 reconstruit</th></tr></thead>
        <tbody>
            <tr><td>Bilan (actif, passif), bilan SMT</td><td>Colonne N-1 = bilan d'ouverture, avec la mention « N-1 reconstruit à partir des à-nouveaux le … ».</td></tr>
            <tr><td>TFT</td><td>ZA = trésorerie d'ouverture ; colonne N-1 vide.</td></tr>
            <tr><td>Compte de résultat</td><td>Colonne N-1 vide : il ne se reconstruit pas.</td></tr>
        </tbody>
    </table>
    <div class="warn">{!! $warn !!}<div>Cette action demande l'habilitation « Liasse fiscale : reconstruire la colonne N-1 à partir des à-nouveaux » (<b>Gouvernance › Équipe &amp; accès › Habilitations</b>). Sans elle, l'encadré reste en lecture seule (« Demandez à votre administrateur »). Les à-nouveaux reprennent le bilan <i>après</i> affectation du résultat : pour une liasse N-1 complète (compte de résultat, TFT N-1), importez l'exercice précédent.</div></div>
</section>

<section class="chap vert" id="xml-dgi">
    @include('guides.partials.tete', ['id' => 'xml-dgi',
        'pourquoi' => "Le fichier XML de télédéclaration à déposer sur e-impots reprend exactement la liasse affichée.",
        'chemin' => ["Pilotage › Document comptable › Fichier XML DGI", "ou bouton « Fichier XML DGI » de la liasse"]])
    <ol class="steps">
        <li>La page « Fichier XML de télédéclaration — Système normal » liste les <b>Contrôles bloquants</b> : chaque point a un lien <b>Corriger</b> qui ouvre la feuille de la liasse concernée, curseur dans la zone à saisir.</li>
        <li>Corrigez jusqu'à ce qu'il n'y ait plus de contrôle bloquant (NCC vide, contrôle de cohérence en écart, fichier non conforme au schéma). Les points <b>À vérifier</b> (alertes, commentaires de plus de 2 000 caractères) ne bloquent pas.</li>
        <li>Consultez l'<b>Aperçu du fichier</b> (<b>Par tableau</b> ou <b>XML brut</b>, filtre « code, libellé ou valeur ») et « Ce qui sera exporté ».</li>
        <li>Cliquez sur <span class="btn-ui" style="background:#00602b">Générer et télécharger</span>. Le fichier s'appelle par exemple <code>NO-2026-1216629H-31122026-101500.xml</code> et rejoint « Fichiers générés exercice 2026 », d'où il se retélécharge.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'liasse-xml', 'titre' => 'Fichier XML DGI',
        'legende' => $p(1) . " Générer et télécharger (actif quand aucun contrôle ne bloque) · " . $p(2) . " Contrôles bloquants, chacun avec son lien Corriger."])
    <div class="warn">{!! $warn !!}<div>Avant un premier dépôt réel sur e-impots, faites valider le fichier par votre centre des impôts. Pour le SMT, le format (type <code>SMT</code>) est une adaptation signalée sur la page, en attendant le format officiel de la DGI.</div></div>
</section>

{{-- ===================================================================== CLÔTURE ET ORGANISATION --}}
@include('guides.partials.partie', ['nom' => 'Clôturer et organiser', 'sous' => "Fin d'exercice, équipe, contrôle, abonnement, cabinet"])

<section class="chap" id="cloture">
    @include('guides.partials.tete', ['id' => 'cloture',
        'pourquoi' => "Une fois clôturé, l'exercice n'accepte plus de saisie ni de modification. Les à-nouveaux sont générés dans l'exercice suivant.",
        'chemin' => "Traitement › Suivi › Exercice comptable"])
    <ol class="steps">
        <li>Traitez les <b>Rejets &amp; brouillons</b> et les écritures « en attente de validation » (<b>Gouvernance › Tâches &amp; validations</b>, onglet Validations).</li>
        <li>Passez les dotations aux amortissements (<b>Immo &amp; Banque › Immobilisations › Comptabiliser les dotations</b>) et les écritures d'inventaire.</li>
        <li>Lancez <b>Correction Écriture › Détection de doublons</b>, rapprochez les banques, contrôlez la balance (comptes 47 soldés).</li>
        <li>Éditez le bilan, le compte de résultat, le TFT, la liasse et le fichier XML DGI.</li>
        <li>Faites une copie : <b>Import / Export › Exportation de données</b>, onglet Mouvements (écritures).</li>
        <li>Dans la liste des exercices, colonne <b>Actions</b>, cliquez sur <b>Passer l'écriture de résultat</b> (bénéfice au crédit du compte 1301, perte au débit du 1309).</li>
        <li>Cliquez sur le cadenas <b>Clôturer</b>. La fenêtre « Clôturer l'Exercice » rappelle ce que la clôture va écrire : le report à nouveau des comptes de bilan (classes 1 à 5) dans l'exercice suivant. Confirmez avec <span class="btn-ui" style="background:#ca8a04">Clôturer</span>.<span class="voir">Le statut passe à « Clôturé » ; l'exercice suivant est créé s'il n'existait pas. Activez-le pour continuer.</span></li>
    </ol>
    @include('guides.partials.capture', ['img' => 'cloture', 'titre' => 'Fenêtre « Clôturer l\'Exercice »', 'classe' => 'moyen'])
    <div class="err">{!! $err !!}<div><b>La clôture est refusée ?</b> Lisez le message :
        <ul class="liste">
            <li>« Il reste n écritures en attente de validation » : validez ou rejetez-les d'abord.</li>
            <li>« Veuillez d'abord passer l'écriture de résultat avec le bouton dédié » : étape 6.</li>
            <li>« La clôture anticipée est impossible : l'exercice contient des écritures datées après aujourd'hui » : corrigez leurs dates.</li>
            <li>« L'exercice suivant est déjà clôturé » ou « Un autre exercice chevauche… » : ajustez les dates des exercices.</li>
        </ul></div></div>
    <div class="note">{!! $info !!}<div><b>Réouvrir</b> un exercice (bouton à cadenas ouvert) supprime les reports à nouveau générés : à réserver aux corrections exceptionnelles, puis clôturez de nouveau.</div></div>
</section>

<section class="chap" id="equipe">
    @include('guides.partials.tete', ['id' => 'equipe',
        'pourquoi' => "Chacun ne voit que les pages auxquelles il a droit, dans l'entreprise ouverte.",
        'chemin' => ["Gouvernance › Équipe & accès", "Gouvernance › Contrôle d'accès"]])
    @include('guides.partials.capture', ['img' => 'equipe', 'titre' => 'Gouvernance › Équipe & accès',
        'legende' => $p(1) . " Membres (filtres Tous, Actifs, Suspendus, Désactivés) · " . $p(2) . " Habilitations · " . $p(3) . " Ajouter un utilisateur."])
    <h3>Ajouter un utilisateur</h3>
    <ol class="steps">
        <li>Onglet <b>Ajouter un utilisateur</b> (ou bouton <b>Ajouter</b>). <b>Type de compte</b> : <b>Administrateur</b> (accès total, équipe comprise), <b>Admin secondaire</b> (administre seulement les pages cochées) ou <b>Comptable / collaborateur</b> (travaille sur les pages cochées).</li>
        <li><b>Identité et connexion</b> : <b>Prénom</b>*, <b>Nom</b>*, <b>Adresse email</b>*, <b>Mot de passe provisoire</b>* (10 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial) et <b>Confirmation</b>*.</li>
        <li><b>Habilitations</b> : les cases pré-cochées dépendent du type choisi ; ajustez-les. Vérifiez le <b>Récapitulatif</b> puis <span class="btn-ui">Créer le compte</span>.</li>
        <li>Communiquez le mot de passe provisoire à la personne : elle le change depuis son profil.</li>
    </ol>
    <h3>Régler les habilitations</h3>
    <ol class="steps">
        <li>Onglet <b>Habilitations</b>, choisissez le membre dans la liste de gauche.</li>
        <li><b>Accès total</b> (toutes les pages de la comptabilité, présentes et futures) ou <b>Accès personnalisé</b> (uniquement les pages cochées).</li>
        <li>Cochez par rubrique (Pilotage, Traitement, Analytique, Rapports, États financiers, Paramétrage, Import / Export, Gouvernance) ; « Rechercher une page ou un droit… », <b>Tout cocher</b>, <b>Tout décocher</b>. Cliquez sur <span class="btn-ui">Enregistrer les habilitations</span>.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'habilitations', 'titre' => 'Équipe & accès › Habilitations'])
    <h3>Contrôle d'accès</h3>
    <p>Pour chaque membre : « Ce qu'il peut ouvrir » et les <b>Gestes</b> : <b>Suspendre</b> (coupure immédiate, par exemple pendant une absence ; <b>Rétablir</b> pour lever la suspension), <b>Désactiver</b> (la personne ne peut plus se connecter, ses données restent ; <b>Activer</b> pour revenir), <b>Révoquer</b> l'accès, <b>Modifier les habilitations</b>.</p>
    @include('guides.partials.capture', ['img' => 'controle-acces', 'titre' => 'Gouvernance › Contrôle d\'accès'])
    <div class="tip">{!! $tip !!}<div>Pour un débutant, ne cochez pas « Tâches &amp; validations : valider les écritures » : ses pièces arriveront dans <b>Tâches &amp; validations</b> pour être relues avant d'être définitives.</div></div>
</section>

<section class="chap" id="gouvernance">
    @include('guides.partials.tete', ['id' => 'gouvernance',
        'pourquoi' => "Répartir le travail, savoir qui a fait quoi, restaurer ce qui a été supprimé, annuler un import.",
        'chemin' => "Gouvernance › Tâches & validations · Contrôle & audit · Annulation d'imports"])
    <h3>Tâches &amp; validations</h3>
    <ul class="liste">
        <li>Onglet <b>Mes tâches</b> : « Les tâches qui me sont confiées » ; indiquez l'avancement, la personne qui vous l'a confiée le voit aussitôt.</li>
        <li>Onglet <b>Tâches confiées</b> : <b>Confier une tâche</b> (Tâche, Pour, Échéance, Priorité, Consignes, Pièce jointe) puis <b>Confier la tâche</b> ; suivi de l'avancement par personne.</li>
        <li>Onglet <b>Validations</b> : « Écritures en attente de validation ». <b>Voir</b> la pièce, puis <b>Valider</b> ou <b>Rejeter</b> en choisissant le <b>Motif du rejet</b> (Libellé incorrect, Comptes incorrects, Comptes imprécis, Montant erroné, Pièce justificative manquante) et <b>Confirmer le rejet</b>.</li>
    </ul>
    @include('guides.partials.capture', ['img' => 'taches', 'titre' => 'Gouvernance › Tâches & validations'])
    <h3>Contrôle &amp; audit</h3>
    <ul class="liste">
        <li><b>Journal d'activité</b> : recherche (« Un compte, un tiers, un libellé, un montant… »), <b>Du</b> / <b>Au</b>, <b>Utilisateur</b>, <b>Action</b> (Création, Modification, Suppression, Réimputation, Importation), <b>Concerne</b>, puis <b>Filtrer</b>.</li>
        <li><b>Audit de l'IA</b> : documents analysés, taux de réussite, corrections.</li>
        <li><b>Éléments supprimés</b> : la corbeille de la comptabilité ; les éléments supprimés s'y restaurent.</li>
    </ul>
    @include('guides.partials.capture', ['img' => 'controle-audit', 'titre' => 'Gouvernance › Contrôle & audit'])
    <h3>Annulation d'imports</h3>
    <p>Un import d'écritures validé par erreur se retire ici avec ses ventilations analytiques. Les écritures enregistrées avant lui — les reports à nouveau notamment — ne sont jamais touchées. Cliquez sur <b>Annuler</b> sur la ligne (ou cochez plusieurs imports puis <b>Annuler la sélection</b>) et confirmez avec <b>Retirer ces écritures</b>.</p>
    @include('guides.partials.capture', ['img' => 'annulation-imports', 'titre' => "Gouvernance › Annulation d'imports"])
    <div class="note">{!! $info !!}<div><b>Corbeille des sociétés</b> : une entreprise supprimée depuis Mon Espace reste 30 jours dans <b>Mon Espace › Corbeille</b>, avec son paramétrage ; <b>Restaurer</b> la rétablit, <b>Effacer</b> la supprime définitivement.</div></div>
</section>

<section class="chap" id="notifications">
    @include('guides.partials.tete', ['id' => 'notifications',
        'pourquoi' => "La cloche signale les messages, les tâches et les validations qui vous attendent.",
        'chemin' => ["Cloche en haut à droite", "Pilotage › Notifications"]])
    <ol class="steps">
        <li>Le chiffre rouge sur la cloche (et dans le menu <b>Notifications</b>) indique les éléments non lus ; il se met à jour seul toutes les 20 secondes.</li>
        <li>Onglet <b>Discussions</b> : la messagerie de l'entreprise ; « Rechercher une personne », puis écrivez votre message.</li>
        <li>Onglet <b>Notifications</b> : tâches confiées, écritures à valider ou rejetées, échéances ; <b>Tout marquer comme lu</b>.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'notifications', 'titre' => 'Pilotage › Notifications'])
</section>

<section class="chap" id="abonnement">
    @include('guides.partials.tete', ['id' => 'abonnement',
        'pourquoi' => "L'essai gratuit, les échéances et les options (dont l'IA) sont gérés par DC-KNOWING ; l'application vous prévient à l'avance.",
        'chemin' => "Bandeau en haut des pages · page « Accès suspendu »"])
    <table class="t">
        <thead><tr><th>Ce que vous voyez</th><th>Signification</th><th>Que faire</th></tr></thead>
        <tbody>
            <tr><td>Bandeau bleu « Vous êtes actuellement sur un plan gratuit à durée indéterminée (essai gratuit). »</td><td>Plan gratuit sans échéance.</td><td>Rien. La croix le masque pour la journée.</td></tr>
            <tr><td>« Essai gratuit : il se termine dans n jours (le jj/mm/aaaa)… » avec une pastille J-n</td><td>Essai de 7 jours en cours.</td><td>Choisissez une offre et contactez DC-KNOWING (ou votre cabinet).</td></tr>
            <tr><td>« Votre abonnement (…) arrive à échéance dans n jours » — orange à 7 jours, rouge à 3 jours</td><td>Renouvellement proche.</td><td>Contactez DC-KNOWING pour éviter la coupure.</td></tr>
            <tr><td>Page « Accès suspendu » : « Essai gratuit terminé — choisissez une offre », « Abonnement échu », « Abonnement échu — contactez votre cabinet »</td><td>Accès coupé. Les données sont conservées.</td><td><b>Voir les offres</b>, contacter l'interlocuteur indiqué, ou <b>Mes autres dossiers</b>.</td></tr>
            <tr><td>Entrées IA grisées, page « Abonnement supérieur requis »</td><td>IA non incluse.</td><td><b>Écrire à l'assistance</b> ou WhatsApp depuis la page.</td></tr>
        </tbody>
    </table>
    <div class="note">{!! $info !!}<div>Un abonnement de cabinet échu suspend toutes les entreprises qu'il couvre : elles affichent « Abonnement échu — contactez votre cabinet ». Assistance DC-KNOWING : <b>07 67 13 19 93</b> · it.dcknowing@gmail.com.</div></div>
</section>

<section class="chap" id="cabinet">
    @include('guides.partials.tete', ['id' => 'cabinet',
        'pourquoi' => "Un seul espace pour tous vos dossiers clients, et vos collaborateurs affectés à chacun.",
        'chemin' => "Mon Espace › Mes Sociétés · Collaborateurs · Fusion & Déversement · Corbeille · Messagerie"])
    <ol class="steps">
        <li><b>Mes Sociétés › Nouvelle</b> : « Créer une nouvelle société » (Nom de la société*, Mail société, Activité*, Forme juridique* parmi SARL, SA, SAS, SASU, SNC, EI, Association, ONG, puis capital, téléphone, adresse, code postal, ville, pays). <b>Créer</b> : un code d'accès unique est généré.</li>
        <li>Ouvrez le dossier avec <b>Accéder</b> et refaites pour lui les chapitres {{ $chapitres['identification'][0] }} à {{ $chapitres['reprise'][0] }}.</li>
        <li><b>Nouveau membre</b> (menu latéral de Mon Espace) : « Inviter / Créer » un collaborateur (Prénom, Nom, Email, Mot de passe, Étendue de l'accès).</li>
        <li><b>Collaborateurs</b> : <b>ENTREPRISE CIBLE</b>, <b>COLLABORATEUR</b>, <b>ÉTENDUE DE L'ACCÈS SUR CETTE COMPTABILITÉ</b> (« Accès total au dossier (par défaut) » ou « Restreindre : habilitations à cocher »), puis <span class="btn-ui">Lier à l'entreprise</span>. Le tableau liste chaque collaborateur, ses entreprises, son rôle et son statut ; l'action « Désaffecter » le retire d'un dossier.</li>
        <li><b>Fusion &amp; Déversement</b> : <b>Source (données à copier)</b>, <b>Cible (destination)</b>, <b>Éléments à copier</b> (Plan Comptable, Codes Journaux, Fiches Tiers), puis <b>Lancer le déversement</b> : pratique pour démarrer un nouveau client avec votre paramétrage type.</li>
    </ol>
    @include('guides.partials.capture', ['img' => 'mon-espace-collaborateurs', 'titre' => 'Mon Espace › Collaborateurs',
        'legende' => $p(1) . " entreprise cible · " . $p(2) . " collaborateur · " . $p(3) . " étendue de l'accès · " . $p(4) . " Lier à l'entreprise."])
    <div class="tip">{!! $tip !!}<div><b>Auto-générer codes</b> crée en une fois le code d'accès de toutes les sociétés qui n'en ont pas encore : vos clients peuvent alors se connecter avec l'onglet « Mon Entreprise ».</div></div>
    @include('guides.partials.capture', ['img' => 'comptable-tableau', 'titre' => 'Vue d\'un collaborateur (comptable) : son tableau de bord',
        'legende' => "Un comptable ne voit que les rubriques de ses habilitations (ici : Immo & Banque et Correction Écriture)."])
</section>

{{-- ===================================================================== AIDE --}}
@include('guides.partials.partie', ['nom' => 'Aide', 'sous' => "Questions fréquentes, dépannage et vocabulaire"])

<section class="chap" id="faq">
    @include('guides.partials.tete', ['id' => 'faq', 'pourquoi' => "Les situations les plus courantes et leur solution."])
    <div class="faq"><h4>Je ne vois pas un menu dont parle le guide.</h4><div><p>Vous n'avez pas l'habilitation : demandez-la à l'administrateur (<b>Gouvernance › Équipe &amp; accès › Habilitations</b>). Vérifiez aussi l'onglet de la barre du haut : chaque onglet n'affiche que sa rubrique. Une entrée grisée avec un cadenas relève de l'abonnement (IA).</p></div></div>
    <div class="faq"><h4>Mes états sont vides ou portent sur la mauvaise année.</h4><div><p>Regardez le sélecteur <b>EXERCICE</b> du menu latéral : tous les états portent sur l'exercice affiché. Changez-le, ou créez et activez l'exercice (chapitre {{ $chapitres['exercice'][0] }}).</p></div></div>
    <div class="faq"><h4>« Valider &amp; enregistrer » reste grisé.</h4><div><p>La pièce est déséquilibrée (badge « Non équilibré ») ou une ligne n'a pas de compte général. Corrigez les montants jusqu'à débit = crédit.</p></div></div>
    <div class="faq"><h4>J'ai importé un mauvais fichier.</h4><div><p><b>Gouvernance › Annulation d'imports</b> › <b>Annuler</b> sur l'import, puis <b>Retirer ces écritures</b>. Les autres écritures ne sont pas touchées.</p></div></div>
    <div class="faq"><h4>Le bilan n'est pas équilibré / la liasse affiche des écarts.</h4><div><p>Ouvrez <b>Contrôles</b> dans la liasse : chaque écart dit où il se trouve et quelle saisie le corrige. Les causes habituelles : pièce déséquilibrée, compte non rattaché à un poste, compte 13 déjà mouvementé.</p></div></div>
    <div class="faq"><h4>La colonne N-1 est vide.</h4><div><p>L'exercice précédent n'est pas dans ComptaFlow : importez-le (chapitre {{ $chapitres['reprise'][0] }}) ou reconstruisez l'ouverture depuis les à-nouveaux (chapitre {{ $chapitres['liasse-n1'][0] }}).</p></div></div>
    <div class="faq"><h4>Impossible de clôturer l'exercice.</h4><div><p>Lisez le message : écritures en attente de validation, écriture de résultat non passée, écritures datées dans le futur, exercice suivant déjà clôturé ou chevauchant (chapitre {{ $chapitres['cloture'][0] }}).</p></div></div>
    <div class="faq"><h4>« Votre session a expiré. Rechargez la page puis recommencez. »</h4><div><p>Vous êtes resté longtemps inactif : rechargez la page (F5), reconnectez-vous si besoin. Les brouillons enregistrés sont conservés.</p></div></div>
    <div class="faq"><h4>Le code « Mon Entreprise » est refusé.</h4><div><p>Vérifiez l'e-mail et le code (majuscules, tirets). Si la carte de la société affiche « Code non généré », générez-le depuis <b>Mon Espace › Mes Sociétés</b>.</p></div></div>
    <div class="faq"><h4>Le rapprochement indique un écart non expliqué.</h4><div><p>Vérifiez le solde du relevé saisi à l'étape 4, puis les lignes « présentes à la banque, absentes en comptabilité » (frais, agios) à comptabiliser.</p></div></div>
    <div class="faq"><h4>Le fichier XML ne se génère pas.</h4><div><p>Un contrôle bloquant reste en écart : cliquez sur <b>Corriger</b> à côté de chacun. Le NCC doit être renseigné (Paramètres › Identification fiscale).</p></div></div>
    <div class="faq"><h4>Qui contacter ?</h4><div><p>Votre administrateur (messagerie, chapitre {{ $chapitres['notifications'][0] }}) pour les droits ; votre cabinet si votre dossier est tenu par un cabinet ; l'assistance DC-KNOWING (07 67 13 19 93 · it.dcknowing@gmail.com) pour l'abonnement et les incidents.</p></div></div>
</section>

<section class="chap" id="glossaire">
    @include('guides.partials.tete', ['id' => 'glossaire', 'pourquoi' => "Les mots de la comptabilité et de l'application utilisés dans ce guide."])
    <dl class="gloss">
        <dt>À-nouveaux (RAN)</dt><dd>Soldes des comptes de bilan (classes 1 à 5) reportés en début d'exercice, dans le journal de report à nouveau.</dd>
        <dt>Axe / section analytique</dt><dd>Un axe est une façon d'analyser (agences, projets) ; une section est une case de cet axe (Agence Nord).</dd>
        <dt>Balance</dt><dd>Tableau des soldes de tous les comptes ; débit total = crédit total.</dd>
        <dt>Brouillon</dt><dd>Pièce enregistrée sans être validée, à reprendre dans Rejets &amp; brouillons.</dd>
        <dt>Clôture</dt><dd>Fin d'un exercice : plus aucune saisie, génération des à-nouveaux dans l'exercice suivant.</dd>
        <dt>Code d'accès de l'entreprise</dt><dd>Code unique permettant la connexion « Mon Entreprise » et le rattachement des collaborateurs.</dd>
        <dt>Compte collectif</dt><dd>Compte général qui regroupe des tiers : 401 fournisseurs, 411 clients, 421 personnel…</dd>
        <dt>Exercice</dt><dd>Période comptable, en général de 12 mois, sur laquelle portent saisies et états.</dd>
        <dt>Fiche R4</dt><dd>Liste des notes de la liasse, chacune marquée A (applicable, imprimée) ou N/A.</dd>
        <dt>Grand livre</dt><dd>Détail, compte par compte, de toutes les écritures avec solde progressif.</dd>
        <dt>Habilitation</dt><dd>Droit d'ouvrir une page ou de faire une action, accordé à un membre de l'équipe.</dd>
        <dt>Journal</dt><dd>Registre où sont classées les écritures de même nature (ACH, VTE, BQ1, CAI, OD, RAN).</dd>
        <dt>Lettrage</dt><dd>Association, pour un même tiers, d'une facture et de son règlement.</dd>
        <dt>Liasse fiscale</dt><dd>Ensemble des états financiers et annexes déposés à la DGI.</dd>
        <dt>NCC / NTD</dt><dd>Numéro de compte contribuable / numéro de télédéclarant attribués par la DGI.</dd>
        <dt>Pièce (N° de saisie)</dt><dd>Ensemble des lignes d'une même écriture ; elle doit être équilibrée.</dd>
        <dt>Poste de trésorerie</dt><dd>Rubrique qui classe un encaissement ou un décaissement (ventes, salaires…).</dd>
        <dt>Rapprochement bancaire</dt><dd>Comparaison du relevé de la banque et du compte banque de la comptabilité.</dd>
        <dt>Réimputation</dt><dd>Changement du compte général de lignes déjà saisies, sans toucher aux montants.</dd>
        <dt>SN / SMT</dt><dd>Système normal / système minimal de trésorerie : les deux liasses SYSCOHADA de la DGI.</dd>
        <dt>SYSCOHADA</dt><dd>Système comptable de l'OHADA, appliqué en Côte d'Ivoire.</dd>
        <dt>TFT</dt><dd>Tableau des flux de trésorerie : d'où vient l'argent et où il va (opérationnel, investissement, financement).</dd>
        <dt>Tiers</dt><dd>Client, fournisseur, salarié ou organisme avec qui l'entreprise a des créances ou des dettes.</dd>
        <dt>VNC</dt><dd>Valeur nette comptable d'une immobilisation : valeur brute moins amortissements.</dd>
        <dt>XML DGI</dt><dd>Fichier de télédéclaration de la liasse, à déposer sur e-impots.</dd>
    </dl>
</section>
