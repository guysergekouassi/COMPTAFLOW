# Liasse fiscale SYSCOHADA (Côte d'Ivoire)

Ce document explique au comptable comment ComptaFlow produit les deux liasses
déposées à la DGI : d'où vient chaque chiffre, ce qui est imprimé, comment
choisir les notes et ce que vérifient les contrôles de cohérence.

Écran : **Rapports › Liasse fiscale**, boutons **SN** (système normal) et
**SMT** (système minimal de trésorerie). Les deux liasses portent sur
l'entreprise et l'exercice choisis dans la barre latérale ; rien n'est partagé
entre entreprises.

---

## 1. Les deux liasses

| | Système normal (SN) | Système minimal de trésorerie (SMT) |
|---|---|---|
| Pour qui | Régime réel normal ou réel simplifié (codes 1 et 2 de la note 36) | Très petites entités : chiffre d'affaires ≤ 60 M (négoce), 40 M (artisanat), 30 M (services) — AUDCIF art. 13 |
| Base des états | Comptabilité d'engagement (balance) | Comptabilité de trésorerie (journal de caisse et de banque), corrigée des variations de stocks, créances, dettes et des dotations |
| États | Bilan (actif, passif), compte de résultat, TFT, notes 1 à 39 | Bilan, compte de résultat SMT, note 2, note 7 (journal de trésorerie) |
| Commun | Couverture, page de garde, conditions de recevabilité, note 36, fiches R1, R2, R3, R4, récapitulatif des états DGI, états complémentaires et supplémentaires, intercalaires et états 301 / 302 déposés | |

Les feuilles reproduisent page pour page les modèles de la DGI (mêmes cadres,
mêmes codes de ligne), au format A4.

---

## 2. D'où viennent les chiffres

Tout part de la **balance de l'exercice** (somme des écritures, à-nouveaux
compris) et, pour la colonne N-1, de la balance de l'exercice précédent s'il
existe dans l'application. Sans exercice précédent (ou s'il est vide), la
colonne N-1 peut être **reconstruite à partir des à-nouveaux** (voir § 7).
Rien n'est ressaisi : corriger une écriture corrige la liasse au prochain
affichage.

### Système normal

| État | Source |
|---|---|
| Bilan actif / passif | Balance : chaque compte est rattaché à un poste par son préfixe (tables SYSCOHADA). Brut = soldes des comptes d'actif, amortissements et dépréciations = comptes 28 / 29 / 39 / 49 / 59. Un compte qui ne trouve pas de poste est signalé par le contrôle « Bilan équilibré ». |
| Compte de résultat | Balance, classes 6, 7 et 8 (lignes TA à XI). Les charges sont en négatif. |
| Tableau des flux (TFT) | ZA = trésorerie N-1 (BT − DT du bilan N-1, ou du bilan d'ouverture reconstruit à partir des à-nouveaux, § 7). Flux d'exploitation (FA à FE) calculés depuis le résultat, les dotations, reprises, cessions et la variation du BFR (bilans N et N-1). Flux d'investissement et de financement (FF à FQ) **proposés** depuis les mouvements de l'exercice hors à-nouveaux (comptes 21 à 27, 10, 14, 16, 17, 465, 82…) ; chaque ligne en bleu peut être corrigée directement sur la feuille. |
| Note 3A / 3C | Mouvements de l'exercice des comptes 20 à 27 (3A) et 28 (3C) : ouverture, augmentations, diminutions, clôture. |
| Notes 4 à 30 | Tableaux de comptes de la balance (N et N-1) : chaque ligne liste ses préfixes de comptes. |
| Note 13 | Capital (bilan) et associés (identification). |
| Note 27B | Effectifs et masse salariale saisis sur la feuille. |
| Note 31, 34 | Calculées (cinq derniers exercices, indicateurs). |
| Note 37 | Résultat comptable (XI) + réintégrations − déductions saisies. |
| Autres notes et états DGI | Feuilles du classeur modèle de la DGI, calculées depuis la balance ; les cellules blanches se saisissent sur la feuille. |
| Fiches R1 à R3, page de garde | Identification de l'entreprise (la même que dans **Paramètres › Entreprise**) et saisies de l'exercice. |

### Système minimal de trésorerie

| État | Source |
|---|---|
| Journal de trésorerie (note 7) | Toutes les pièces de l'exercice qui touchent un compte 52, 53, 54, 55, 57 ou 58 (hors à-nouveaux). Pour chaque pièce, la contrepartie est classée : ventes et clients → recettes sur ventes ; autres crédits → autres recettes ; achats et fournisseurs, loyers (622), salaires (66, 42, 43), impôts (64, 44), intérêts (67), autres → dépenses. Les apports (10), emprunts et remboursements (16, 17), investissements (2) et prélèvements (108) figurent au journal mais **pas** au compte de résultat. |
| Compte de résultat SMT | KX = recettes, JX = dépenses, KZ = KX − JX ; puis + variation des stocks (VA), + variation des créances clients (VB), − variation des dettes fournisseurs (VC), − dotations (JG, comptes 68 / 69) = résultat KZC. |
| Bilan SMT | Immobilisations, stocks, créances, caisse (57), banque (52 à 56, 58) depuis la balance ; emprunts, fournisseurs et créditeurs ; résultat = KZC ; capitaux propres hors résultat (HA) = le solde qui équilibre. |

---

## 3. Saisir sur les feuilles

Tout ce que la comptabilité ne fournit pas se saisit **directement sur la
feuille** : cliquer sur la zone, taper, puis quitter la zone (ou attendre une
seconde, ou Entrée). L'enregistrement est immédiat, un petit témoin
« Enregistré » apparaît ; Échap annule la frappe en cours. Effacer le texte
efface la donnée.

- Les zones à remplir encore vides sont surlignées en jaune clair à l'écran,
  **jamais à l'impression** (le PDF ne contient que le texte).
- Les zones réservées à la DGI ne sont pas modifiables.
- Formats contrôlés : NCC (7 chiffres et une lettre, ex. 1216629H), dates
  (jj/mm/aaaa), montants et nombres, e-mail, codes de la note 36 (forme
  juridique 00 à 09, régime fiscal 1 à 4). Une valeur refusée reste en rouge
  avec le message ; rien n'est enregistré.
- **Identification unique** : NCC, dénomination, adresse, dirigeants,
  banques… saisis sur la liasse modifient la fiche de l'entreprise partagée
  avec les Paramètres (et inversement).
- Les saisies propres à l'exercice (date d'arrêté, date de signature, note 2,
  effectifs, note 37, commentaires, cellules des états DGI, lignes FF à FQ du
  TFT) sont enregistrées pour l'exercice et l'entreprise en cours.
- Le volet **Saisies et notes** reste disponible pour les textes longs.

---

## 4. Ce qui est imprimé

- **Télécharger la liasse** produit un seul PDF, numéroté comme le dépôt :
  couverture et page de garde hors numérotation, puis les pages dans l'ordre
  de la DGI. Le menu propose aussi les pages de garde et intercalaires seules,
  et les états 301 / 302 déposés. Chaque feuille a son bouton « PDF de cette
  page ».
- Mode **Couleur** ou **Noir & blanc** (bouton de la barre).
- Les tableaux trop longs (dirigeants au-delà de 11 lignes, associés au-delà
  de 10, immobilisations de l'état supplémentaire 4 au-delà de 106 lignes,
  états DGI longs) continuent sur des **pages de suite** numérotées.
- Les **notes et états non retenus** ne sont pas imprimés ; ils restent
  visibles, grisés, à l'écran (« non imprimé »).
- Les **états 301 et 302** sont des fichiers PDF déposés par l'utilisateur :
  leur intercalaire et le fichier sont insérés à leur place ; sans fichier,
  intercalaire et état sont sautés.

---

## 5. Sélection des notes : A / N/A de la fiche R4

La fiche R4 liste toutes les notes avec une case **A** (applicable) ou
**N/A** (non applicable) ; le récapitulatif des notes DGI fait de même pour les
états supplémentaires.

- **Par défaut (automatique)** : en SN, une note est « A » si elle contient des
  données de l'exercice (soldes non nuls, saisies) ; la note 36 est toujours
  « A ». En SMT, les notes 2 et 7 sont imprimées (la note 12 est toujours
  « A »). Les états DGI retenus d'office : détail des charges, TVA si de la TVA
  est comptabilisée, état supplémentaire 4, et les états dont la feuille
  contient des données ou les 301 / 302 déposés.
- **Choix personnalisé** : cliquer sur la case A ou N/A d'une ligne de la
  fiche R4 (ou du récapitulatif DGI) coche la ligne, imprime ou retire la note
  et renumérote la liasse. Le choix vaut pour l'exercice et le régime ; on
  revient au choix automatique depuis l'onglet « Notes à imprimer » du volet
  Saisies.
- La fiche R4 imprimée reflète exactement les notes jointes.

---

## 6. Contrôles de cohérence

Le bouton **Contrôles** de la barre indique le nombre d'écarts ; il ouvre le
panneau des contrôles, recalculés à chaque affichage. Chaque contrôle donne
le montant attendu, le montant obtenu, l'écart, **où** il se trouve et **quelle
saisie** le corrige ; « Saisir sur la feuille » amène à la zone concernée.

| Contrôle | Règle | Si écart |
|---|---|---|
| Pièces équilibrées | Chaque pièce : débit = crédit | Liste des pièces : à corriger dans la saisie des écritures (tous les états en dépendent). |
| À-nouveaux (exercice précédent présent) | Trésorerie d'ouverture N (à-nouveaux des comptes 52 à 58) = trésorerie de clôture N-1 (BT − DT) | Générer ou corriger les reports à nouveau. |
| À-nouveaux (N-1 reconstruit) | Trésorerie du bilan d'ouverture reconstruit = trésorerie (BT − DT) des à-nouveaux actuels ; à-nouveaux inchangés depuis la reconstruction | Écart : les à-nouveaux ont changé, relancer la reconstruction. À vérifier : d'autres comptes ont changé. Écart aussi si les à-nouveaux sont devenus déséquilibrés ou ont été supprimés. |
| Exercice N-1 absent (point à vérifier) | Ni exercice précédent avec écritures, ni reconstruction : bilan N-1 et ZA à zéro | Reconstruire l'ouverture à partir des à-nouveaux (s'ils sont présents et équilibrés), sinon importer la balance ou les à-nouveaux. |
| Bilan équilibré (SN) | Actif BZ = passif DZ ; aucun compte hors poste | Balance déséquilibrée ou comptes non rattachés (listés). |
| Bilan équilibré (SMT) | Capitaux propres hors résultat HA (qui équilibre le bilan) = capitaux propres comptables hors résultat | Le résultat de trésorerie diffère du résultat comptable : voir ci-dessous. |
| Résultat | SN : passif CJ = compte de résultat XI. SMT : HB = KZC | Compte 13 déjà mouvementé, comptes de gestion non classés. |
| Résultat SMT = résultat comptable (point à vérifier) | KZC = XI | Vente, achat ou charge réglé sans compte de tiers, écriture de trésorerie sans contrepartie. |
| Trésorerie du TFT (SN) | ZH = BT − DT du bilan | Vérifier le bilan N-1 (ZA) et les lignes FF à FQ saisies. Le contrôle indique quand ZA vient du N-1 reconstruit (et sa date). |
| Note 3A | Brut à la clôture = actif immobilisé brut (AD + AI + AP + AQ) | Comptes d'immobilisation non standards. |
| Note 3C | Cumul des amortissements = amortissements de l'actif AD + AI (hors dépréciations 29) | Amortissements hors comptes 281 à 284. |
| Dotations (point à vérifier) | Dotations de la note 3C = comptes 6812 + 6813 | Dotation sans écriture au compte 28 correspondant (ou l'inverse). |
| Totaux des notes (points à vérifier) | Note 4 = AQ, 6 = BB, 7 = BI, 8 = BJ, 9 = BQ, 10 = BR, 11 = BS, 15A = CL + CM, 16A = DA, DB, DC, 17 = DJ, 18 = DK, 19 = DM, 20 = DT, 21 = XB, 22 = RA, 23 = RG, 24 = RH, 25 = RI, 26 = RJ, 27A = RK, 30 = RP et TO (notes imprimées seulement) | Sous-compte rangé sur un autre poste que celui de la note. |
| Note 7 (SMT) | Recettes − dépenses du journal = variation des comptes 52 à 58 de l'exercice | Pièce de trésorerie sans contrepartie ou déséquilibrée. |
| Régime et chiffre d'affaires | SMT : CA ≤ 30 M (services), 40 M (artisanat), 60 M (négoce) ; SN avec CA ≤ 30 M signalé pour information ; liasse conforme au code du régime fiscal (1-2 → SN, 3-4 → SMT) | Corriger le régime (fiche R2, zone ZY) ou changer de liasse. |
| Renseignements obligatoires | Dénomination, NCC, NTD, adresse, centre de dépôt, code et libellé d'activité, forme juridique, régime fiscal, signataire et qualité, date de signature, nombre d'exemplaires, au moins un dirigeant, visa de l'expert-comptable (SN), effectifs de la note 27B s'il y a des charges de personnel | Zone surlignée de la page indiquée. |

Statuts : **écart** (à corriger avant le dépôt), **à vérifier** (souvent un
classement de comptes ; à justifier ou corriger), **information**, **satisfait**.
Une tolérance d'un franc couvre les arrondis.

---

## 7. Exercice N-1 absent : reconstruire l'ouverture à partir des à-nouveaux

Quand l'exercice précédent n'existe pas dans ComptaFlow (dossier repris en
cours de vie) ou qu'il ne contient aucune écriture, la liasse partirait d'un
bilan N-1 et d'une trésorerie d'ouverture nuls : ZA = 0 et les variations du
BFR du TFT seraient égales aux postes du bilan N. Un encadré l'explique en tête
de la liasse et au-dessus du TFT (et de la note 7 en SMT), et pose la question
**« Reconstruire l'ouverture à partir des à-nouveaux ? »**.

**Quels à-nouveaux.** Les écritures de l'exercice N marquées « report à
nouveau » (drapeau posé par la clôture d'exercice et par l'import quand le
journal est RAN, AN, REPORT, OUVERTURE…) et celles passées dans un journal
d'à-nouveaux de l'entreprise (code RAN, AN, REP, REPORT, OUVERTURE, BILAN_OUV
ou type « REPORT A NOUVEAU » / « A NOUVEAU »). L'encadré annonce leur nombre,
le journal, s'ils sont équilibrés et la trésorerie qu'ils ouvrent.

**Qui peut reconstruire.** Lancer, relancer et annuler exigent l'habilitation
« Liasse fiscale : reconstruire la colonne N-1 à partir des à-nouveaux »
(`liasse.ouverture.reconstruire`, rubrique États financiers). L'administrateur
l'a d'office (accès total) ; elle s'accorde à un collaborateur, ou se retire à
un administrateur passé en accès personnalisé, depuis **Équipe & accès ›
Habilitations**. Sans elle, l'encadré reste visible en lecture seule
(« Demandez à votre administrateur ») et le serveur refuse l'action (403).

**Oui.** Une fenêtre « Reconstruction en cours… » suit quatre étapes, chacune
exécutée par le serveur sur les données du moment (une étape refusée arrête le
processus, rien n'est enregistré avant la dernière) :

1. *Lecture des à-nouveaux* : refus s'il n'y en a aucun.
2. *Contrôle d'équilibre* : débit = crédit (tolérance d'un franc), sinon refus.
3. *Calcul du bilan d'ouverture* : les comptes de bilan (classes 1 à 5) sont
   rangés sur les postes du bilan comme la balance de clôture ; refus si
   l'actif ne vaut pas le passif (compte de gestion reporté, compte sans poste).
4. *Enregistrement* : table `liasse_ouvertures`, une ligne par entreprise et
   par exercice (balance d'ouverture, totaux, trésorerie, journaux lus,
   empreinte des à-nouveaux, auteur, date).

En cas de refus, la fenêtre donne la raison et un bouton vers l'import.

**Non.** L'encadré affiche « Importez la balance (ou les à-nouveaux) des
exercices précédents » et un bouton vers **Import › Import écritures**
(écritures historiques : l'exercice N-1 complet, ou ses à-nouveaux dans le
journal RAN). Une fois l'exercice précédent importé avec ses écritures, la
colonne N-1 vient de lui et la reconstruction n'est plus utilisée.

**Ce qui change dans la liasse.**

| État | N-1 reconstruit |
|---|---|
| Bilan (actif, passif), bilan SMT | Colonne N-1 = bilan d'ouverture reconstruit. Mention « N-1 reconstruit à partir des à-nouveaux le … » au-dessus de la feuille. |
| TFT | ZA = trésorerie d'ouverture (BT − DT du bilan d'ouverture) ; FB à FE calculés sur ce bilan. Colonne N-1 du TFT vide. |
| Note 7 (SMT) | Trésorerie d'ouverture = caisse et banque du bilan d'ouverture. |
| Compte de résultat (SN et SMT) | Colonne N-1 **vide**, avec une mention : il ne se reconstruit pas. |
| Notes | Colonnes N-1 des comptes de bilan remplies ; comptes de gestion N-1 à zéro ; notes 31 et 34 sans colonne N-1. |

L'en-tête de la liasse indique la date et l'auteur de la reconstruction, les
chiffres repris, et propose **Relancer la reconstruction** (après une
correction des à-nouveaux) et **Annuler la reconstruction** (retour à un N-1
vide). Si les à-nouveaux changent après coup, l'encadré et le contrôle des
à-nouveaux le signalent.

**Limite à connaître.** Les à-nouveaux reprennent le bilan de clôture N-1
**après affectation du résultat** : le résultat N-1 apparaît dans les réserves
ou le report à nouveau (compte 11 / 12), et non sur la ligne CJ, sauf s'il a
été reporté au compte 13. Les dividendes décidés à l'affectation sont déjà
sortis des capitaux propres (dette 465). Le compte de résultat N-1, le TFT N-1
et les mouvements N-1 (état de la TVA, note 3) ne peuvent pas être
reconstruits : pour une liasse N-1 complète, importez l'exercice précédent.

