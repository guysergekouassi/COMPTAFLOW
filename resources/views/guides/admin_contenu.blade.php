{{--
    Contenu du guide d'utilisation (administrateur).
    Ce fichier est partagé par la page web, le PDF et le document Word :
    n'utiliser que des balises simples (h2, h3, p, ul/ol/li, table, strong, em)
    et les classes gd-note / gd-attention / gd-astuce / gd-chemin.
    Chaque chapitre est une balise <section class="gd-chap" id="..."> ; l'identifiant
    et le titre doivent correspondre à GuideController::CHAPITRES_ADMIN.
    Les chemins de menu (gd-chemin) reflètent la navigation actuelle : à ajuster
    si les menus sont réorganisés.
--}}

<section class="gd-chap" id="demarrage">
    <h2>1. Bienvenue et premiers pas</h2>
    <p>Flow Compta est une application de comptabilité conforme au référentiel <strong>SYSCOHADA révisé</strong>. Elle couvre la saisie des écritures (manuelle ou par scan intelligent), les traitements de fin de période, les états financiers, la liasse fiscale, la comptabilité analytique et la gestion de l'équipe.</p>
    <h3>Se connecter</h3>
    <ol>
        <li>Ouvrez l'adresse de l'application et saisissez votre e-mail et votre mot de passe.</li>
        <li>Si vous gérez plusieurs sociétés, choisissez la société de travail dans <span class="gd-chemin">Mon Espace</span> (bouton en haut de la barre latérale).</li>
        <li>Vérifiez l'exercice affiché dans le sélecteur <strong>EXERCICE</strong> de la barre latérale : toutes les saisies et tous les états portent sur cet exercice.</li>
    </ol>
    <h3>Organisation de l'écran</h3>
    <table>
        <thead><tr><th>Zone</th><th>Rôle</th></tr></thead>
        <tbody>
            <tr><td>Barre de navigation (en haut)</td><td>Choix du grand domaine : Pilotage, Traitement, Immo &amp; Banque, Analytique, Paramétrage comptable, Import / Export, Gouvernance, Correction Écriture. Les paramètres de la société (fiche, identification fiscale, liaison SELFLOW) sont dans le menu utilisateur en haut à droite.</td></tr>
            <tr><td>Barre latérale (à gauche)</td><td>Pages du domaine choisi, sélecteur d'exercice, accès à Mon Espace et déconnexion.</td></tr>
            <tr><td>En-tête de page</td><td>Titre de la page, notifications (cloche) et profil.</td></tr>
            <tr><td>Zone de travail</td><td>Tableaux, formulaires et états. Les tableaux se trient en cliquant sur les titres de colonnes et se filtrent avec la zone de recherche.</td></tr>
        </tbody>
    </table>
    <div class="gd-astuce"><strong>Astuce :</strong> les dates se saisissent au format jj/mm/aaaa. Vous pouvez taper les chiffres à la suite (01012026) : les barres obliques sont ajoutées automatiquement, et un calendrier reste disponible.</div>
</section>

<section class="gd-chap" id="parametrage">
    <h2>2. Paramétrer la société (à faire une seule fois)</h2>
    <p>Avant la première saisie, suivez ces étapes dans l'ordre. Elles se trouvent dans <span class="gd-chemin">Paramétrage comptable</span> (et, pour la fiche de la société, dans <span class="gd-chemin">Menu utilisateur › Paramètres</span>).</p>
    <table>
        <thead><tr><th>Étape</th><th>Page</th><th>Ce qu'il faut faire</th></tr></thead>
        <tbody>
            <tr><td>1</td><td>Fiche Entreprise</td><td>Raison sociale, forme juridique, NCC / RCCM, adresse, régime fiscal (Système Normal ou Système Minimal de Trésorerie), logo.</td></tr>
            <tr><td>2</td><td>Exercice comptable</td><td>Créer l'exercice (bouton <strong>Nouvel exercice</strong>) : date de début et de fin, intitulé proposé automatiquement. Un exercice peut ensuite être activé ou clôturé.</td></tr>
            <tr><td>3</td><td>Modèle de Plan</td><td>Plan comptable SYSCOHADA livré par défaut ; ajoutez vos sous-comptes ou importez votre plan.</td></tr>
            <tr><td>4</td><td>Modèle de Tiers</td><td>Clients, fournisseurs, personnel… rattachés à leur compte collectif (411, 401, 421…).</td></tr>
            <tr><td>5</td><td>Modèle des Journaux</td><td>Codes journaux (ACH, VTE, BQ1, CAI, OD…), type et compte de trésorerie pour les journaux de banque et de caisse.</td></tr>
            <tr><td>6</td><td>Postes et catégories de trésorerie</td><td>Classement des flux de banque/caisse utilisé par le tableau des flux de trésorerie.</td></tr>
            <tr><td>7</td><td>Dossier de Configuration</td><td>Vue d'ensemble : ce qui est prêt et ce qu'il reste à compléter.</td></tr>
        </tbody>
    </table>
    <div class="gd-note"><strong>Reprise d'un ancien logiciel :</strong> le plan, les tiers, les journaux et les écritures peuvent être importés (chapitre 5) au lieu d'être saisis.</div>
    <h3>Exercices comptables</h3>
    <p>La page <span class="gd-chemin">Traitement › Exercice comptable</span> liste les exercices avec leur statut : <strong>Activé</strong> (exercice de travail), <strong>Ouvert</strong> ou <strong>Clôturé</strong>. Un exercice clôturé n'accepte plus de saisie. Pour le nouvel exercice, tapez la date de début : la date de fin (12 mois plus tard) et l'intitulé sont proposés automatiquement.</p>
</section>

<section class="gd-chap" id="saisie">
    <h2>3. Saisir les écritures</h2>
    <p>Toutes les pages de saisie se trouvent dans <span class="gd-chemin">Traitement</span>.</p>
    <h3>Nouvelle saisie</h3>
    <ol>
        <li>Choisissez le journal et la date, puis saisissez la référence de la pièce.</li>
        <li>Ajoutez les lignes : compte, tiers éventuel, libellé, montant au débit ou au crédit.</li>
        <li>Si le compte est suivi en analytique, répartissez le montant entre sections (une règle de ventilation peut le faire automatiquement, voir chapitre 7).</li>
        <li>Enregistrez quand la pièce est équilibrée (total débit = total crédit). Vous pouvez aussi l'enregistrer en <strong>brouillon</strong>.</li>
    </ol>
    <h3>Pages associées</h3>
    <table>
        <thead><tr><th>Page</th><th>Utilité</th></tr></thead>
        <tbody>
            <tr><td>Hub des Journaux</td><td>Consulter et ouvrir chaque journal, voir ses soldes.</td></tr>
            <tr><td>Hub des Tiers</td><td>Fiche et mouvements de chaque tiers.</td></tr>
            <tr><td>Liste des écritures</td><td>Recherche multicritère, consultation, modification, impression.</td></tr>
            <tr><td>Lettrage des Tiers</td><td>Rapprocher factures et règlements d'un même tiers.</td></tr>
            <tr><td>Rejets &amp; brouillons</td><td>Une page à deux onglets : les pièces refusées par l'approbateur (avec le motif, à corriger) et les brouillons enregistrés sans validation, à terminer.</td></tr>
            <tr><td>Immo &amp; Banque › Immobilisations</td><td>Registre des immobilisations et dotations aux amortissements.</td></tr>
            <tr><td>Immo &amp; Banque › Rapprochement bancaire</td><td>Choisir le journal de banque, déposer le relevé Excel, faire correspondre les colonnes : le rapprochement est automatique.</td></tr>
        </tbody>
    </table>
</section>

<section class="gd-chap" id="scan">
    <h2>4. Scan intelligent des pièces</h2>
    <p>Le le bouton <strong>Scanner</strong> de la <span class="gd-chemin">Nouvelle saisie</span> (une pièce) et <span class="gd-chemin">Traitement › Imputation par lot</span> (plusieurs factures ; le règlement n'est généré que si la facture est payée) transforment une facture ou un reçu (photo ou PDF) en écriture proposée.</p>
    <ol>
        <li>Déposez une ou plusieurs pièces.</li>
        <li>L'outil lit la pièce (fournisseur, date, montants HT / TVA / TTC) et propose les comptes et le journal.</li>
        <li>Contrôlez chaque proposition, corrigez si besoin, puis validez : l'écriture rejoint la liste des écritures (ou le circuit d'approbation).</li>
    </ol>
    <p><strong>Analyse Comptable</strong> et <strong>Assistant Premium</strong> répondent à des questions sur vos comptes et aident à l'imputation.</p>
    <div class="gd-attention"><strong>Important :</strong> une proposition automatique doit toujours être relue. L'historique des propositions et des corrections est consultable dans <span class="gd-chemin">Gouvernance › Contrôle &amp; audit › IA</span>.</div>
</section>

<section class="gd-chap" id="import-export">
    <h2>5. Importer et exporter des données</h2>
    <p>Rendez-vous dans <span class="gd-chemin">Import / Export</span>. Le bouton <strong>Guide d'importation</strong> de la page détaille les colonnes attendues pour chaque fichier.</p>
    <h3>Formats acceptés à l'import</h3>
    <table>
        <thead><tr><th>Format</th><th>Extensions</th><th>Remarque</th></tr></thead>
        <tbody>
            <tr><td>Texte</td><td>.txt, .csv, .prn</td><td>Colonnes séparées par tabulation, point-virgule ou virgule (détection automatique).</td></tr>
            <tr><td>Excel</td><td>.xlsx, .xls, .ods, .csv</td><td>Première feuille ; une ligne d'en-tête est reconnue automatiquement.</td></tr>
            <tr><td>XML</td><td>.xml</td><td>Une balise par ligne et une sous-balise par colonne.</td></tr>
            <tr><td>HTML</td><td>.html, .htm</td><td>Premier tableau de la page (exports « Excel » de certains logiciels).</td></tr>
        </tbody>
    </table>
    <h3>Référentiels</h3>
    <ul>
        <li><strong>Plan comptable</strong> : numéro de compte, intitulé.</li>
        <li><strong>Plan tiers</strong> : numéro de tiers, intitulé, type, compte général.</li>
        <li><strong>Journaux</strong> : code, intitulé, type, compte de trésorerie.</li>
        <li><strong>Plan analytique</strong> : depuis <span class="gd-chemin">Analytique › Sections analytiques › Importer</span>.</li>
    </ul>
    <h3>Mouvements (écritures)</h3>
    <p>Format standard, une ligne par écriture :</p>
    <table>
        <thead><tr><th>Col.</th><th>Contenu</th><th>Col.</th><th>Contenu</th></tr></thead>
        <tbody>
            <tr><td>A</td><td>Date (jj/mm/aaaa ou jjmmaa)</td><td>G</td><td>Débit</td></tr>
            <tr><td>B</td><td>N° de saisie (regroupe les lignes d'une pièce)</td><td>H</td><td>Crédit</td></tr>
            <tr><td>C</td><td>Code journal</td><td>I</td><td>N° tiers</td></tr>
            <tr><td>D</td><td>Référence de la pièce</td><td>J</td><td>N° plan analytique (0 = ligne générale)</td></tr>
            <tr><td>E</td><td>Compte général</td><td>K</td><td>N° section analytique</td></tr>
            <tr><td>F</td><td>Libellé</td><td></td><td></td></tr>
        </tbody>
    </table>
    <p>Une ligne dont le N° plan analytique est différent de 0 ventile la ligne générale qui la précède. L'import se fait en 4 étapes : <strong>fichier → correspondance des colonnes → contrôle → validation</strong>. Rien n'est enregistré avant la validation, et un import validé peut être annulé (<span class="gd-chemin">Gouvernance › Annulation d'imports</span>).</p>
    <h3>Exporter</h3>
    <p>La page <strong>Exportation de données</strong> produit le plan comptable, les tiers, les journaux, le plan analytique et les écritures (sur l'exercice ou une période choisie, par journal et par statut) aux formats <strong>Excel (.xlsx)</strong>, <strong>CSV</strong> et <strong>Texte (.txt)</strong>. Le format texte reprend le format standard ci-dessus : il peut être réimporté tel quel.</p>
</section>

<section class="gd-chap" id="corrections">
    <h2>6. Corriger des écritures</h2>
    <p>Le domaine <span class="gd-chemin">Correction Écriture</span> regroupe les outils de correction en masse :</p>
    <table>
        <thead><tr><th>Outil</th><th>Quand l'utiliser</th></tr></thead>
        <tbody>
            <tr><td>Détection de doublons</td><td>Repérer les pièces saisies ou importées deux fois.</td></tr>
            <tr><td>Modification par lot</td><td>Changer en une fois le libellé, la date ou le journal d'un ensemble d'écritures.</td></tr>
            <tr><td>Réimputation</td><td>Transférer des montants d'un compte (ou d'un tiers) vers un autre.</td></tr>
            <tr><td>Copie d'écritures</td><td>Dupliquer des écritures récurrentes (loyers, abonnements…).</td></tr>
        </tbody>
    </table>
    <div class="gd-attention">Les écritures d'un exercice clôturé ne peuvent plus être modifiées. Toute modification est tracée dans <span class="gd-chemin">Gouvernance › Contrôle &amp; audit</span>.</div>
</section>

<section class="gd-chap" id="etats">
    <h2>7. États comptables et financiers</h2>
    <p>Ils se trouvent dans <span class="gd-chemin">Pilotage</span> (rubriques Rapports et États financiers). Tous portent sur l'exercice sélectionné et se téléchargent en PDF ou Excel.</p>
    <table>
        <thead><tr><th>État</th><th>Contenu</th></tr></thead>
        <tbody>
            <tr><td>Balance / Balance des tiers</td><td>Soldes d'ouverture, mouvements et soldes de clôture par compte ou par tiers.</td></tr>
            <tr><td>Grand livre / Grand livre des tiers</td><td>Détail des écritures par compte ou par tiers, avec solde progressif.</td></tr>
            <tr><td>Bilan Actif / Passif</td><td>Bilan SYSCOHADA avec comparaison N-1.</td></tr>
            <tr><td>Compte de Résultat</td><td>Charges, produits et soldes intermédiaires ; version mensuelle disponible.</td></tr>
            <tr><td>Flux de Trésorerie (TFT)</td><td>Tableau des flux de trésorerie ; version mensuelle disponible.</td></tr>
            <tr><td>Liasse fiscale SN / SMT</td><td>Liasse du Système Normal ou du Système Minimal de Trésorerie, avec page d'identification et export PDF.</td></tr>
        </tbody>
    </table>
    <h3>Annexes 301 et 302</h3>
    <p>Depuis la page de la liasse, déposez les états annexes <strong>301</strong> et <strong>302</strong> (fichier fourni par l'administration) : ils sont joints à la liasse, consultables et peuvent être retirés pour être remplacés.</p>
</section>

<section class="gd-chap" id="analytique">
    <h2>8. Comptabilité analytique</h2>
    <p>Le domaine <span class="gd-chemin">Analytique</span> se paramètre en trois temps :</p>
    <ol>
        <li><strong>Axes analytiques</strong> : les façons d'analyser (Agences, Projets…). Le code de l'axe est le « N° plan analytique » des fichiers d'import.</li>
        <li><strong>Sections analytiques</strong> : les cases de chaque axe (Agence Nord, Chantier A…). La liste est groupée par axe et peut être importée ou exportée.</li>
        <li><strong>Règles de ventilation</strong> : pour un compte de charges ou de produits, la répartition par défaut entre sections (total = 100 %). Elle est proposée à chaque saisie sur ce compte.</li>
    </ol>
    <p>Les états analytiques (balance, grand livre, résultat, rapport, exploitation mensuelle, bilan et TFT analytiques) se lisent comme leurs équivalents généraux, section par section.</p>
</section>

<section class="gd-chap" id="gouvernance">
    <h2>9. Gouvernance : équipe, droits et contrôle</h2>
    <table>
        <thead><tr><th>Page</th><th>Utilité</th></tr></thead>
        <tbody>
            <tr><td>Équipe &amp; accès</td><td>Une page à onglets : Équipe &amp; permissions (les membres et leurs droits), Modification habilitation (ajuster les droits d'un membre) et Créer un administrateur (principal ou secondaire, avec ses habilitations cochées directement).</td></tr>
            <tr><td>Contrôle &amp; audit</td><td>Journal des actions lisible (qui, quoi, quand), audit de l'IA (coût, durée, taux de réussite et de précision, quota) et éléments supprimés restaurables.</td></tr>
            <tr><td>Tâches &amp; validations</td><td>Mes tâches, tâches confiées à l'équipe et validation des écritures soumises à approbation.</td></tr>
            <tr><td>Annulation d'imports</td><td>Annuler en bloc un import d'écritures.</td></tr>
            <tr><td>Contrôle d'accès</td><td>Activer, désactiver, suspendre ou révoquer l'accès d'un membre.</td></tr>
        </tbody>
    </table>
</section>

<section class="gd-chap" id="mon-espace">
    <h2>10. Mon Espace</h2>
    <p><span class="gd-chemin">Mon Espace</span> regroupe ce qui concerne votre compte : vos sociétés et la création d'une nouvelle société, vos collaborateurs, le déversement de données entre sociétés, la corbeille (sociétés supprimées, restaurables pendant 30 jours), vos informations personnelles (mot de passe) et la messagerie interne.</p>
</section>

<section class="gd-chap" id="cloture">
    <h2>11. Fin d'exercice et bonnes pratiques</h2>
    <ul>
        <li>Chaque mois : lettrer les tiers, rapprocher la banque, traiter les brouillons et les écritures rejetées.</li>
        <li>Avant la clôture : contrôler la balance (équilibre, comptes d'attente soldés), passer les dotations aux amortissements, éditer bilan, compte de résultat et TFT.</li>
        <li>Clôturer l'exercice depuis <span class="gd-chemin">Traitement › Exercice comptable</span>, puis créer et activer le suivant : les à-nouveaux sont repris.</li>
        <li>Exporter régulièrement vos écritures (format Excel ou Texte) pour conserver une copie.</li>
    </ul>
    <div class="gd-note">Besoin d'aide ? La cloche de notifications signale les tâches et approbations en attente ; la messagerie de Mon Espace permet de contacter votre administrateur.</div>
</section>
