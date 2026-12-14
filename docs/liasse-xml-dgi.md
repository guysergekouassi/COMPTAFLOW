# Liasse fiscale : fichier XML de télédéclaration (EDI e-impots)

Ce document décrit comment ComptaFlow produit le fichier XML de la liasse à déposer sur e-impots (DGI de Côte d'Ivoire). Il reproduit ce que fait le classeur `LIASSE-DGI.xlsm`, situé à la racine du dépôt. La dernière section liste ce qui reste incertain.

## 1. Ce que fait le classeur

`LIASSE-DGI.xlsm` (IKA Conseil, « Version 1.1 - Juillet 2020 ») génère le fichier avec la macro `GenererXML` (modules `module_teleliasse_1` à `3`). Le second classeur, `Liasse_Fiscale_V1 (1).xlsm`, n'a aucune partie XML. Il ne sert qu'à la mise en page des feuilles, et ComptaFlow en reprend les modèles (`ClasseurModele`).

### Les trois listes du classeur

Elles se trouvent sur les feuilles « tableaux » et « champs fixes ».

| Tableau Excel | Contenu |
|---|---|
| `ListeTableaux` | 109 tableaux : code, titre, type (Fixe ou Variable), onglet, première et dernière cellule |
| `ListeChampsTableauxFixes` | 4 289 champs fixes : tableau, code ligne, libellés, **code champ**, position ligne/colonne dans le tableau |
| `ListeColonnesTableauxVariables` | 135 colonnes de tableaux variables : tableau, libellé, **code colonne**, position colonne |

### Déroulement de la macro

1. **Contrôles d'entrée.** La macro refuse si le NCC (`'Export XML'!G11`) ou l'exercice (`G12`) est vide.
2. **Champs fixes.** Elle parcourt chaque ligne de `ListeChampsTableauxFixes`, dans l'ordre. La cellule lue est la première cellule du tableau, décalée de (position ligne − 1, position colonne − 1). Un champ n'est écrit que si `Trim(cellule.Text)` n'est pas vide, c'est-à-dire si le texte **affiché** n'est pas vide.
3. **Champs variables.** Pour chaque colonne de `ListeColonnesTableauxVariables`, puis chaque ligne de la première à la dernière ligne du tableau, elle écrit (colonne, n° de ligne, valeur) si la cellule n'est pas vide. NOTE13B, FR2B, NOTE32, NOTE33 et SUPPL1 se terminent par une ligne fixe (« Apporteurs, capital non appelé », « Divers », « NON VENTILE »), qui fait partie de la plage.
4. **Règle `GetValeur`.**
   - Une date est écrite au format `jj/mm/aaaa`.
   - Un nombre qui commence par un zéro (`"0#*"`) est gardé tel quel, comme texte : c'est le cas des codes `03`.
   - Les autres nombres sont arrondis à 4 décimales.
   - Le texte est écrit après `Trim`.
   - L'apostrophe que la macro ajoute devant n'est qu'un marqueur de texte Excel. Elle n'apparaît pas dans le XML.
5. **Export.** `ActiveWorkbook.SaveAsXMLData` utilise la carte XML `EDI_Mappage` (`xl/xmlMaps.xml`). Le nom du fichier est `NO-{exercice}-{NCC}-{jjmmaaaa-hhmmss}.xml`, espaces retirés.

### Schéma (carte `EDI_Mappage`)

Le schéma porte l'annotation « POC liasse normale ».

```xml
<EDI>
  <informations>            <!-- maxOccurs unbounded -->
    <type>NO</type><ncc>…</ncc><exercice>2026</exercice>
  </informations>
  <champsTableauxFixes>
    <champTableauFixe><code>NO_ACTIF_AZ_1</code><valeur>15000000</valeur></champTableauFixe>…
  </champsTableauxFixes>
  <champsTableauxVariables>
    <champTableauVariable><colonne>NO_FR2B_1</colonne><ligne>1</ligne><valeur>Commerce</valeur></champTableauVariable>…
  </champsTableauxVariables>
</EDI>
```

- Tous les éléments sont de type `xs:string`, sans espace de noms.
- Un code de champ fixe se compose de `{type}_{tableau}_{code ligne}_{n° colonne}`, par exemple `NO_ACTIF_AZ_1` pour l'actif AZ, colonne brut.

## 2. Mise en œuvre dans ComptaFlow

| Élément | Fichier |
|---|---|
| Listes du classeur, générées une fois depuis le xlsm, avec la source de chaque valeur dans la liasse | `app/Services/Liasse/Donnees/edi_dgi.php` |
| Construction, règles, sérialisation et validation | `app/Services/Liasse/XmlDgi.php` |
| Page, génération, historique | `app/Http/Controllers/Reporting/LiasseXmlController.php`, `resources/views/reporting/liasse/xml.blade.php` |
| Historique | table `liasse_xml_exports` (création protégée par `hasTable`) ; fichiers dans `storage/app/liasse/{entreprise}/{exercice}/xml/` |
| Routes | `reporting.liasse.xml.accueil` (`/reporting/liasse/xml`), `reporting.liasse.xml` (GET `/{regime}/xml`), `reporting.liasse.xml.generer` (POST), `reporting.liasse.xml.telecharger` (`/xml/historique/{id}`) |
| Tests | `tests/Feature/LiasseXmlDgiTest.php` |

### Les valeurs viennent de la liasse affichée

`XmlDgi::preparer()` prend le dossier construit par `DossierLiasse::construire()`. Le fichier contient donc exactement ce qui est à l'écran : bilan, compte de résultat, TFT, notes, fiches R1 à R3, état des charges, TVA, états supplémentaires et saisies.

Chaque champ du classeur est rattaché à sa source dans ComptaFlow :

- **Correspondance explicite** : fiches R1 et R2, actif, passif, résultat, TFT, notes 2, 3A, 3C, 13, 27B, 31, 34 et 37, commentaires, SUPPL4.
- **Cellule du modèle de la liasse** (`ClasseurModele`) : 748 champs. Les lignes ont été recalées entre LIASSE-DGI et les modèles par l'alignement des libellés, car certaines feuilles sont décalées.
- **Ligne d'une note « tableau »** : 1 131 champs, rapprochés par libellé.
- **Ligne de l'état des charges** : 920 champs.
- **Ligne de l'état TVA** : 38 champs.

### Règles reprises du classeur

- **Ordre.** C'est celui des listes de la macro. Le test `test_conforme_au_classeur_dgi` relit le xlsm et vérifie codes et ordre.
- **Cellules vides et zéros.**
  - Une case de saisie vide n'est pas exportée.
  - Une cellule **calculée** du classeur (formule) affiche 0 : elle est exportée « 0 », comme le ferait la macro.
  - Le drapeau « formule » de chaque champ vient du classeur.
- **Variations.** Les pourcentages de variation sont absents quand N-1 est vide, comme la formule du classeur (`IF(N1, (N-N1)/N1, "")`).
- **Montants.** Ils sont arrondis au franc, comme à l'écran.
- **Pourcentages.** Ils sont exportés en **fraction**, puisque les cellules du classeur sont au format `0%` :
  - capacité 100 % → `1` ;
  - taux d'IS 25 % → `0.25` ;
  - parts d'activité (R2), rentabilités (note 34) et taux d'amortissement (SUPPL4).
- **Nombres.** Point décimal, pas de séparateur de milliers, pas de `.0` pour les entiers, au plus 4 décimales.
- **Dates.** Format `jj/mm/aaaa`. Les codes à zéro de tête (`03`) sont gardés.

### Contrôles bloquants (page « Fichier XML DGI »)

La génération est refusée dans ces cas :

- NCC vide (la macro refuse aussi) ;
- tout contrôle de cohérence de `ControlesLiasse` en **écart** : renseignements obligatoires manquants, pièces déséquilibrées, bilan déséquilibré, TFT qui ne retrouve pas la trésorerie, à-nouveaux, régime, etc. ;
- fichier non conforme au schéma.

Chaque point affiche un lien « Corriger » qui ouvre la feuille de la liasse concernée (`#feuille-{PAGE}`). Quand il y a une zone à saisir, `?champ=` y place le curseur. Les contrôles en **alerte** et les commentaires de plus de 2 000 caractères sont signalés sans bloquer.

### Historique

Chaque génération conserve le fichier et inscrit une ligne avec l'entreprise, l'exercice, l'auteur, la date, le type, le nom, l'empreinte SHA-256, la taille et le nombre de champs. Le nouveau téléchargement vérifie l'entreprise de la session : un identifiant d'une autre entreprise renvoie 404.

## 3. Couverture

Le classeur prévoit 4 289 champs fixes. Une partie n'a pas de donnée dans ComptaFlow et n'est donc jamais exportée. Ces champs restent vides, comme une case non remplie du classeur :

- colonnes d'échéances (« à moins d'un an », « 1 à 2 ans »…) des notes 4A, 7, 8, 16A, 17, 18 et 19 ;
- note 15A, colonnes « Régime fiscal » et « Échéances » ;
- lignes « dont placement » de l'actif ;
- quelques lignes « attribution gratuite d'actions » et « Total produits accessoires » ;
- note 37, lignes de détail des réintégrations et déductions (3 à 14 et 17 à 21) : la liasse ComptaFlow n'a que des lignes libres, seuls les totaux sont exportés ;
- note 27B3 ;
- commentaires de NOTE5B, NOTE12B2, NOTE16B2/3, NOTE16BBIS2 et SUPPL6, que la liasse ne propose pas.

## 4. Points incertains, à vérifier sur e-impots avant un premier dépôt réel

1. **Sérialisation exacte d'Excel.** Aucun fichier réellement exporté par Excel n'est disponible. Les deux classeurs sont des modèles vides, et l'instantané de la feuille `export` est périmé : il ne correspond pas aux valeurs en cache, donc il est inutilisable comme référence. Les choix suivants sont ceux d'Excel tels que je les connais, non vérifiés sur un fichier réel :
   - déclaration `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>` ;
   - attribut `xmlns:xsi` sur `<EDI>` ;
   - indentation par tabulations ;
   - fins de ligne CRLF ;
   - échappement de `&`, `<` et `>` seulement.

   Le XML reste valide pour le schéma du classeur dans tous les cas.
2. **Nombres.** Excel écrit la valeur brute de la cellule. Le format retenu (entier sans décimale, point décimal, 4 décimales au plus) suit `GetValeur`. Un nombre très grand ou très petit pourrait être écrit autrement par Excel (notation scientifique).
3. **Zéros.** La règle « exporté si la cellule est calculée » reproduit l'affichage du classeur (formule au format `#,##0` qui affiche 0). Dans quelques feuilles, le format masque peut-être les zéros. Le nombre de champs à 0 peut alors différer légèrement de ce que produirait Excel.
4. **SMT.** Le classeur ne prévoit que le système normal : type `NO`, schéma « POC liasse normale ». Pour le SMT, ComptaFlow produit la même enveloppe avec :
   - `type = SMT` et un nom de fichier `SMT-…` ;
   - les codes `SMT_{tableau}_{ligne}_{colonne}` : actif GA à GZ, passif HA à HZ, résultat KA à KZC (colonne 1 = N, 2 = N-1) ;
   - les fiches R1, R2, R3 et la note 2 reprises avec le préfixe `SMT_`.

   C'est une **hypothèse**, signalée sur la page : il faut obtenir le format SMT officiel de la DGI.
5. **Note 37, ligne 28 (impôt).** La colonne 2 reprend l'impôt comptabilisé (`RS` du compte de résultat). Le classeur calcule `résultat fiscal × taux` ou l'IMF : à confirmer.
6. **Contact (R1 ZO).** Le texte entier est exporté dans `ZO1`. Le classeur prévoit plusieurs zones (ZO1, ZO2…) qu'on remplit séparément.
7. **Limite de 2 000 caractères** des commentaires : elle vient de la feuille COMMENTAIRE du classeur. Elle est signalée, pas tronquée.
