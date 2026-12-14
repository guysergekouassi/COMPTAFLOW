# ComptaFlow — Bilan des travaux (décembre 2026)

Branche de travail : `claude/great-curie-m3ox8d` (dépôt guysergekouassi/COMPTAFLOW).
État des tests au 13/12/2026 : **489 tests réussis**. Les 13 échecs restants existaient déjà avant ces travaux : `DeversementReferentielTest` et `LiaisonCleParEntrepriseTest`, côté liaison SELFLOW.

Règle appliquée partout : **cloisonnement total par entreprise**. Chaque page, export et API ne lit et ne modifie que les données de l'entreprise ouverte. Un identifiant appartenant à une autre entreprise est refusé (404 ou 422).

---

## 1. Analytique

| Travail | Explication |
|---|---|
| Plan analytique au format Sage | Une section = N° de plan + N° de compte. Une section peut appartenir à plusieurs axes. Import et export du plan analytique. |
| Import des écritures Sage avec analytique | Six colonnes « N° section », une par plan. Une ligne qui porte un N° de plan est analytique, même sans section. |
| Ventilation proposée à la saisie | Pour un compte suivi en analytique, la répartition entre sections est proposée d'office (règles de ventilation). |
| Balance et grand livre analytiques | Construits sur le modèle de la balance générale. Le détail des écritures s'affiche sous chaque compte. |
| États analytiques regroupés | Une page à onglets : balance, grand livre, compte d'exploitation mensuel, compte de résultat, bilan, TFT. |
| Rapport analytique | Trois affichages au choix (A, B, C). PDF identique à l'écran, en couleur ou en noir et blanc. |
| Pages axes, sections, règles | Refonte visuelle. Toutes les fonctions sont conservées. |

## 2. États financiers et reporting

| Travail | Explication |
|---|---|
| Bilan | Solde calculé par compte. Page refaite, PDF identique à l'écran, en couleur ou en noir et blanc. |
| Compte de résultat | Format officiel SYSCOHADA révisé (TA → XI), avec téléchargement. |
| Noir et blanc | Présentation « rapport imprimé » pour tous les états. |
| Tableaux de bord | Tableau de bord comptable et tableau de performance refaits. |
| Notifications | Page propre, cloisonnée par entreprise, messagerie interne instantanée façon WhatsApp. |

## 3. Liasse fiscale SN / SMT

- Les états sont **calculés depuis la balance** : bilan actif et passif, compte de résultat, TFT, notes annexes.
- Un écart de 40 M entre actif et passif est corrigé. Les numéros de compte lus comme des nombres faisaient passer les classes 1, 6 et 7 en « non rattachés ».
- **PDF reproduit page par page** d'après les modèles DGI : SN en 40 feuilles (modèle JN Consulting), SMT en 22 feuilles (modèle Atelier V Design). La couverture est identique au modèle. Les feuilles A4 sont mises en page au millimètre, et un module (`HtmlPdf`) corrige les largeurs de colonnes que dompdf ignorait.
- **Règles d'impression** :
  - une note sans donnée n'est pas imprimée et passe en « N/A » dans la fiche R4 ;
  - les états 301 et 302 absents sont sautés à l'impression et dans la numérotation ;
  - SN ou SMT est choisi selon le régime fiscal de l'entreprise.
- **Écran de consultation** : il affiche les mêmes feuilles A4, avec un panneau « Saisies de l'exercice » (dates, effectifs, note 31, réintégrations…) et des commentaires de notes proposés par le système.
- **Identification fiscale unique** : NCC, régime, etc. ne se saisissent qu'une fois. Le même formulaire sert dans les Paramètres et dans la liasse.
- En cours : sélection des notes DGI par entreprise, pages de garde et 301/302 au téléchargement, pagination suivant le volume des données, panneau de recherche façon Word, bouton de proposition par l'IA.

## 4. Traitement des écritures

| Travail | Explication |
|---|---|
| Liste des écritures | Grille avec son propre défilement et en-tête fixe. Indicateurs compacts en haut. Filtres automatiques sans bouton « Filtrer ». Pagination en français. |
| Hubs Journaux et Tiers | Les filtres sont réparés : les écritures d'un tiers ou d'un journal s'affichent. Trois causes corrigées : journaux sans type, catégorie de tiers trop stricte, règles de visibilité différentes de la liste. |
| Modification par lot | La liste du bas est cliquable (recherche maison). Sélection par plage avec Maj+clic. Filtres automatiques. Un identifiant d'une autre entreprise est ignoré. |
| Doublons | Comparaison par pièce (date + journal + total). Suppression de la pièce entière. Le code mort est retiré. |
| Rejets & brouillons | Une seule page à deux onglets. Les anciennes adresses redirigent. |
| Menu Traitement | Groupé en Saisie / Consultation / Suivi. |
| Numéro de saisie suivant | Corrigé : la route était interceptée par la fiche écriture, d'où l'erreur « not valid JSON ». |
| Exercice comptable | Page refaite. Saisie de date fiable : barres ajoutées en tapant, valeur conservée, champs plus grands. |

## 5. Immo & Banque (nouvelle rubrique du menu)

- **Immobilisations** : registre présentable avec les dotations aux amortissements.
- **Rapprochement bancaire simplifié** :
  1. choisir le journal de banque ;
  2. déposer le relevé Excel ;
  3. faire correspondre les colonnes (date, libellé, débit, crédit).

  Le pointage est automatique. Le résultat montre les lignes rapprochées et non rapprochées (côté banque et côté comptabilité). L'exercice utilisé est l'exercice courant.

## 6. Import / export et guide

- Imports **Texte (.txt), Excel/CSV, XML et HTML** testés de bout en bout. Corrections apportées :
  - le mapping proposait les mauvaises colonnes ;
  - l'en-tête BOM des fichiers UTF-8 cassait la lecture ;
  - les accents étaient perdus en majuscules ;
  - un fichier .xls qui est en réalité du HTML n'était pas lu ;
  - une extension incohérente est maintenant refusée avec un message clair.
- Page d'importation et guide d'importation refaits, import analytique compris.
- Annulation d'un import validé depuis l'écran Gouvernance, sans toucher aux écritures existantes.
- **Export** : « Sage » devient « Texte (.txt) ». « FEC (DGI) » et « Norme fiscale A47 » sont retirés. Excel produit un vrai .xlsx. L'export texte se réimporte tel quel.
- **Guide d'utilisation** réécrit de A à Z en 11 chapitres. Téléchargeable en **PDF paginé** et en **Word**.

## 7. Équipe, accès et gouvernance (côté entreprise)

| Travail | Explication |
|---|---|
| Équipe & accès | Une seule entrée de menu, trois onglets : Équipe & permissions, Modification habilitation, Créer administrateur. Le formulaire de création n'a pas de choix d'entreprise ni de remplissage automatique, et ses validations sont en français. L'admin secondaire passe par le même formulaire, avec ses habilitations cochées sur place. |
| Contrôle d'accès | Activer, désactiver, suspendre ou révoquer un membre. |
| Catalogue des habilitations | Mis à jour. La fusion, `/admin/switch` et les pages mortes sont supprimés. Un test vérifie que chaque page citée existe. |
| Contrôle & audit | Journal des actions lisible par un non-développeur. Audit de l'IA (coût par analyse, durée, taux de réussite et de précision, quota). Éléments supprimés restaurables. |
| Tâches & validations | Mes tâches, tâches confiées et validation des écritures, sur une seule page. |
| Sécurité | Suppression de l'ancienne page `/comptes/creer`, qui créait des utilisateurs rattachés à aucune entreprise. |

## 8. Paramètres, profil et navigation

- **Profil** refait.
- **Paramètres** en onglets : Entreprise, Identification fiscale, Liaison (SELFLOW), Mon compte. L'ancien « dossier de configuration » est supprimé.
- « Configuration Entreprise » devient **« Paramétrage comptable »**. Le bouton « Masquer les options de paramétrage » est retiré. Une barre de défilement est ajoutée sur les 4 pages modèles.
- **Clignotement des pages corrigé**. Le menu affichait toutes les rubriques puis les masquait en JavaScript. C'est désormais le serveur qui n'affiche que la rubrique de la page ouverte.
- Le menu latéral n'affiche que **l'entreprise ouverte**. Le bouton **Mon espace** est plus clair. Une **corbeille** permet de restaurer pendant 30 jours les entreprises supprimées.
- **Connexion instable** : messages clairs en français au lieu d'erreurs techniques, jeton de sécurité renouvelé, pages d'erreur en français.

## 9. Intelligence artificielle

| Travail | Explication |
|---|---|
| Gestion par le Super Admin | Clés API et modèles gérés depuis l'interface, sans modifier le code. Chaque entreprise est reliée à un modèle, avec un quota mensuel, des consignes globales et des consignes propres. |
| Abonnement requis | Si l'IA n'est pas activée, les pages IA sont grisées avec « Abonnement supérieur requis — contactez l'assistance DC-KNOWING ». |
| Couche fournisseurs | OpenAI/OpenRouter, Anthropic et Gemini, avec appel d'outils comptables : balance, grand livre, bilan, résultat, TFT, recherches. |
| L'IA agit dans l'application | Elle propose une écriture (création, modification, suppression). L'utilisateur peut la modifier, puis clique sur « Valider » ; rien n'est enregistré avant. |
| Analyse IA comptable (`/excel-ia`) | Pleine page, envoi avec Entrée, dictée vocale, onglets instantanés. |
| Assistant IA Premium | Interface colorée, une conversation conservée par expert. |
| Scan de facture | Choix du journal, analytique, consignes. Corrigé : la ventilation analytique était perdue à l'enregistrement. |
| Imputation par lot (`/bulk-scan`) | Une carte par facture. Le règlement n'est généré que si la facture est payée. Contrôle avant validation. |
| Mesures | Chaque appel est consigné (durée, jetons, coût, lignes proposées et corrigées) pour l'audit et le quota. |

---

## Lexique rapide

- **Lettrage** : rapprochement, pour un même tiers, des factures et de leurs règlements. Il sert aux grands livres et au suivi des impayés. À conserver.
- **Postes de trésorerie** : chaque ligne de classe 5 (banque, caisse) peut porter un poste (encaissement ou décaissement, rangé dans les activités opérationnelles, d'investissement ou de financement). Ces postes alimentent le tableau mensuel de la page « Postes de trésorerie ». Une ligne « Non affecté » est en cours d'ajout dans ce tableau.
- **Les TFT** :
  - **TFT de la liasse** : méthode indirecte, calculé depuis le bilan N et N-1, le compte de résultat et les mouvements de l'exercice ;
  - **TFT de reporting** : matrice mensuelle ;
  - **TFT mensuel** : méthode directe, depuis les mouvements de banque et de caisse ;
  - **tableau des postes** : seul calcul qui dépend de l'affectation des postes.

---

## 10. Deuxième série (14/12/2026)

### Liasse fiscale
- **Sélection des notes** par entreprise et exercice : « Automatique » (notes avec données) ou « Ma sélection ». Seules les notes cochées s'impriment ; la fiche R4 et la fiche DGI les marquent « A », les autres « N/A ».
- **Toutes les feuilles du classeur Excel B-Home** sont produites : les 27 feuilles qui manquaient sont mises en page comme le classeur et leurs formules sont recalculées depuis la balance, avec 250 valeurs sur 250 identiques au classeur. Les cellules à saisir se remplissent à l'écran.
- **Nombre de pages selon les données** : un tableau trop long continue sur des pages « (suite) ». Exemple : 86 pages avec toutes les notes cochées.
- **Téléchargements** : « PDF de cette page » sur chaque page, « Pages de garde et intercalaires » (y compris BIC, BNC, BA), états 301 et 302 déposés.
- **Écran** : barre de défilement, volet de recherche à gauche façon Word (page, titre, mot ; Ctrl+F), panneau des saisies à onglets qui défile.
- **Bouton IA « Proposer »** pour les commentaires de notes : visible si l'IA est active, proposition modifiable, enregistrée seulement à la validation.

### États comptables et trésorerie
- **Grand livre, grand livre des tiers, balance, balance des tiers** : une page commune, avec les critères à gauche (période, raccourcis T1–T4, plages de comptes, format) et les documents générés à droite. Corrections au passage :
  - les pages tiers plantaient ;
  - les documents générés ne s'affichaient pas ;
  - l'export Excel plantait.
- **Plan de trésorerie par postes** : ajout d'une ligne « Non affecté » par mois et d'une page `/poste/non-affectes` pour affecter les lignes sans poste. La « Variation nette » est corrigée ; elle valait toujours 0.
- **Animation de Noël** du 1er au 31 décembre : neige, paillettes, message rouge et blanc, boutons rouge et blanc. Elle se ferme, s'arrête seule en janvier et n'apparaît jamais dans les PDF.

### Super admin : Pilotage
- **Tableau de bord** qui décrit la plateforme : usage réel, abonnements, utilisateurs, IA, liaisons, points d'attention.
- **Activité & performance** (une page, deux onglets) : activité par entreprise et par utilisateur en français lisible ; **temps de réponse de chaque page et de chaque action**, mesuré par un middleware et agrégé par jour.
- **Notifications** : réception, et envoi d'annonces aux entreprises.
- **Configuration** : visibilité des pages (par nom métier) et clés IA.
- **Abonnements**, sur le modèle de SELFLOW :
  - activation, réabonnement, réactivation, blocage manuel ;
  - **blocage automatique à l'échéance** ;
  - indicateurs du mois suivant.
- **Offres** modifiables ; le prix annuel vaut 12 fois le mensuel.
- **Cabinet et entreprises** : un cabinet échu coupe toutes ses entreprises, qui voient « Abonnement échu — contactez votre cabinet ».
- La page **Honoraires** est supprimée. Les anciennes tables restent en base en attendant votre décision.
- **Applications & liaisons** : apps maison et apps externes sur une page. Liaison par code `NOMAPP:code`, puis liaison des dossiers un à un. La liaison SELFLOW est conservée telle quelle.
- **Contrats de payload** réécrits d'après le vrai code, et **documentation des intégrations** refaite.
- Tâches super admin supprimées, titre en double corrigé, menu en deux sections : **Pilotage** et **Gouvernance**.

### Super admin : Gouvernance
- **Entreprises** avec un onglet « Exercices comptables ». Les modifications se font dans de grandes fenêtres.
- **Confirmation de suppression** : une carte au centre affiche la **chaîne réelle des conséquences**, avec les nombres. S'il y a des écritures, il faut retaper un nom ou une adresse pour confirmer.
- **Création en 2 pages** :
  - Nouvelle entreprise : avec ses exercices, son administrateur et son offre ;
  - Utilisateurs : administrateur, admin secondaire ou comptable avec habilitations, et un onglet de modification des habilitations.
- **Contrôle d'accès** : activer, désactiver, suspendre (avec motif) ou révoquer.
- **Affectations** : nouvelle page sans pré-remplissage.
- **Supervision interne** : création de **super admins secondaires** aux droits limités.
- **Mon compte** : archives, corbeille et mot de passe sur une page à trois sections.
