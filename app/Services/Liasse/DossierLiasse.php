<?php

namespace App\Services\Liasse;

use App\Models\Company;
use App\Models\ExerciceComptable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Assemble la liasse d'une entreprise pour un exercice et un régime :
 * pages dans l'ordre officiel, numérotation, données de chaque page,
 * identification de l'entité et états 301 / 302 déposés.
 *
 * Ce qui est affiché à l'écran est exactement ce qui est téléchargé.
 */
class DossierLiasse
{
    public const PAGE_IDENT = 'IDENTIFICATION';
    public const PAGE_TFT = 'TFT_SAISIES';
    public const PAGE_ANNEXES = 'ANNEXES';
    public const PAGE_SAISIES = 'SAISIES';
    public const DISQUE = 'local';

    /** Notes « système normal » dans l'ordre de la fiche R4 : code => intitulé. */
    public const NOTES_SN = [
        '1' => 'DETTES GARANTIES PAR DES SURETES REELLES ET LES ENGAGEMENTS FINANCIERS',
        '2' => 'INFORMATIONS OBLIGATOIRES',
        '3A' => 'IMMOBILISATIONS BRUTES',
        '3B' => 'BIENS PRIS EN LOCATION-ACQUISITION',
        '3C' => 'IMMOBILISATIONS : AMORTISSEMENTS',
        '3C bis' => 'IMMOBILISATIONS : DEPRECIATIONS',
        '3D' => 'IMMOBILISATIONS : PLUS-VALUES ET MOINS VALUE DE CESSION',
        '3E' => 'INFORMATIONS SUR LES REEVALUATIONS EFFECTUEES PAR L\'ENTITE',
        '4' => 'IMMOBILISATIONS FINANCIERES',
        '5' => 'ACTIF CIRCULANT  ET DETTES CIRCULANTES HAO',
        '6' => 'STOCKS ET ENCOURS',
        '7' => 'CLIENTS',
        '8' => 'AUTRES CREANCES',
        '8A' => 'TABLEAU D’ETALEMENT DES CHARGES IMMOBILISEES',
        '8B' => 'TABLEAU D’ETALEMENT DES PROVISIONS POUR CHARGES A REPARTIR',
        '8C' => 'TABLEAU D\'ETALEMENT DES PROVISIONS POUR ENGAGEMENT DE RETRAITE',
        '9' => 'TITRES DE PLACEMENT',
        '10' => 'VALEURS A ENCAISSER',
        '11' => 'DISPONIBILITES',
        '12' => 'ECARTS DE CONVERSION ET TRANSFERT DE CHARGES',
        '13' => 'CAPITAL : VALEUR NOMINALE DES ACTIONS OU PARTS',
        '14' => 'PRIMES ET RESERVES',
        '15A' => 'SUBVENTIONS ET PROVISIONS REGLEMENTEES',
        '15B' => 'AUTRES FONDS PROPRES',
        '16A' => 'DETTES FINANCIERES ET RESSOURCES ASSIMILEES',
        '16B' => 'ENGAGEMENTS DE RETRAITE ET AVANTAGES ASSIMILES : (METHODE ACTUARIELLE)',
        '16B bis' => 'ENGAGEMENTS DE RETRAITE ET AVANTAGES ASSIMILES : (METHODE ACTUARIELLE SUITE)',
        '16C' => 'ACTIFS ET PASSIFS EVENTUELS',
        '17' => 'FOURNISSEURS D\'EXPLOITATION',
        '18' => 'DETTES  FISCALES ET SOCIALES',
        '19' => 'AUTRES DETTES ET PROVISIONS POUR RISQUES A COURT TERME',
        '20' => 'BANQUES, CREDIT D\'ESCOMPTE ET DE TRESORERIE',
        '21' => 'CHIFFRE D\'AFFAIRES  ET AUTRES PRODUITS',
        '22' => 'ACHATS',
        '23' => 'TRANSPORTS',
        '24' => 'SERVICES EXTERIEURS',
        '25' => 'IMPOTS ET TAXES',
        '26' => 'AUTRES CHARGES',
        '27A' => 'CHARGES DE PERSONNEL',
        '27B' => 'EFFECTIFS, MASSE SALARIALE ET PERSONNEL EXTERIEUR',
        '28' => 'DOTATIONS ET CHARGES POUR PROVISIONS ET DEPRECIATIONS',
        '29' => 'CHARGES ET REVENUS FINANCIERS',
        '30' => 'AUTRES  CHARGES ET PRODUITS HAO',
        '31' => 'REPARTITION DU RESULTAT ET AUTRES ELEMENTS CARACTERISTIQUES DES CINQ DERNIERS EXERCICES',
        '32' => 'PRODUCTION DE L\'EXERCICE',
        '33' => 'ACHATS DESTINES A LA PRODUCTION',
        '34' => 'FICHE DE SYNTHESE DES PRINCIPAUX INDICATEURS FINANCIERS',
        '35' => 'LISTE DES INFORMATIONS SOCIALES, ENVIRONNEMENTALES ET SOCIETALES A FOURNIR',
        '36' => 'TABLES DES CODES',
        '37' => 'DETERMINATION IMPOT SUR RESULTAT',
        '38' => 'EVENEMENTS POSTERIEURS A LA CLOTURE DE L\'EXERCICE ',
        '39' => 'CHANGEMENTS DE METHODES COMPTABLES, D’ESTIMATIONS ET CORRECTIONS D’ERREURS ',
        'DGI' => 'ETATS SUPPLEMENTAIRES  DGI et INS',
    ];

    /** Notes du système minimal de trésorerie (fiche R4 SMT). */
    public const NOTES_SMT = [
        '1' => 'DETTES GARANTIES PAR DES SURETES REELLES',
        '2' => 'INFORMATIONS OBLIGATOIRES',
        '3' => 'ACQUISITION ET SUIVI DU MATERIEL, DU MOBILIER ET AUTRES IMMOBILISATIONS',
        '4' => 'ETAT DES STOCKS',
        '5' => 'ETAT DES CREANCES ET DES DETTES NON ECHUES',
        '6' => 'EMPRUNTS ET AUTRES DETTES FINANCIERES',
        '7' => 'JOURNAL DE TRESORERIE',
        '8' => 'JOURNAL DE SUIVI DES CREANCES IMPAYEES',
        '9' => 'JOURNAL DE SUIVI DES DETTES A PAYER',
        '10' => 'MATERIEL, MOBILIER ET AUTRES IMMOBILISATIONS : AMORTISSEMENTS',
        '11' => 'NOTES SUPPLEMENTAIRES',
        '12' => 'TABLE DES CODES',
        'DGI' => 'ETATS SUPPLEMENTAIRES  DGI et INS',
    ];

    /** Notes SMT dont la liasse a la feuille (les autres restent N/A dans la fiche R4). */
    public const NOTES_SMT_IMPRIMABLES = ['2', '7'];

    /** États supplémentaires DGI & INS (fiche récapitulative) : code => [intitulé, régimes]. */
    public const ETATS_DGI = [
        'COMP - CHARGES' => ['ETAT COMPLEMENTAIRE : DETAIL DES CHARGES', 'sn,smt'],
        'COMP - TVA (1)' => ['ETAT COMPLEMENTAIRE : TVA', 'sn'],
        'COMP - TVA (2)' => ['ETAT COMPLEMENTAIRE POUR l\'INS: TVA SUPPORTEE NON DEDUCTIBLE', 'sn'],
        'SUPPL 1' => ['ELEMENTS STATISTIQUES UEMOA', 'sn,smt'],
        'SUPPL 2' => ['REPARTITION DU RESULTAT FISCAL DES SOCIETES DE PERSONNES', 'sn,smt'],
        'SUPPL 3' => ['COMPLEMENT INFORMATIONS ENTITES INDIVIDUELLES', 'sn,smt'],
        'SUPPL 4' => ['TABLEAU DES AMORTISSEMENTS ET INVENTAIRE DES IMMOBILISATIONS', 'sn,smt'],
        'SUPPL 5' => ['DETAIL DES FRAIS ACCESSOIRES SUR ACHATS', 'sn,smt'],
        'SUPPL 6' => ['DETAIL DES AVANTAGES EN NATURE ET EN ESPECES IMPOSES ALLOUES  AU PERSONNEL', 'sn,smt'],
        'SUPPL 7' => ['CREANCES ET DETTES ECHUES DE L\'EXERCICE', 'sn,smt'],
        'BIC' => ['DETERMINATION DU BENEFICE INDUSTRIEL OU COMMERCIAL', 'sn,smt'],
        'BNC' => ['DETERMINATION DU BENEFICE NON COMMERCIAL', 'sn,smt'],
        'BA' => ['DETERMINATION DU BENEFICE AGRICOLE', 'sn,smt'],
        '301' => ['DECLARATION DES REMUNERATIONS VERSEES AUX SALARIES DE L\'ENTREPRISE', 'sn,smt'],
        '302' => ['DECLARATION DES REMUNERATIONS VERSEES A DES CONTRIBUABLES N\'AYANT PAS LA QUALITE DE SALARIES DE L\'ENTREPRISE.', 'sn,smt'],
    ];

    /** Feuilles du classeur modèle propres aux états DGI : code => [clé du modèle, intitulé de page, cadre]. */
    private const DGI_MODELES = [
        'COMP - TVA (2)' => ['COMP_TVA_2', 'État complémentaire n°3 — TVA non déductible (INS)', 'ETAT COMPLEMENTAIRE N°3 PAGE 1/1'],
        'SUPPL 1' => ['SUPPL1', 'État supplémentaire n°1 — Éléments statistiques UEMOA', 'ETAT SUPPLEMENTAIRE N°1'],
        'SUPPL 2' => ['SUPPL2', 'État supplémentaire n°2 — Résultat fiscal des sociétés de personnes', 'ETAT SUPPLEMENTAIRE N°2'],
        'SUPPL 3' => ['SUPPL3', 'État supplémentaire n°3 — Entités individuelles', 'ETAT SUPPLEMENTAIRE N°3'],
        'SUPPL 5' => ['SUPPL5', 'État supplémentaire n°5 — Frais accessoires sur achats', 'ETAT SUPPLEMENTAIRE N°5'],
        'SUPPL 6' => ['SUPPL6', 'État supplémentaire n°6 — Avantages en nature et en espèces', 'ETAT SUPPLEMENTAIRE N°6'],
        'SUPPL 7' => ['SUPPL7', 'État supplémentaire n°7 — Créances et dettes échues', 'ETAT SUPPLEMENTAIRE N°7'],
    ];

    /** Intercalaires des déclarations de bénéfice (feuilles Garde_Bic, Garde_BNC, Garde_ BA du classeur). */
    public const INTERCALAIRES_BENEFICE = [
        'BIC' => 'DETERMINATION DES BENEFICES INDUSTRIELS ET COMMERCIAUX',
        'BNC' => 'DETERMINATION DES BENEFICES NON COMMERCIAUX',
        'BA' => 'DETERMINATION DES BENEFICES AGRICOLES',
    ];

    /** Lignes par page des tableaux qui débordent sur des pages de suite. */
    public const LIGNES_SUPPL4 = 106;
    public const LIGNES_R3 = 11;
    public const LIGNES_ASSOCIES = 10;

    public function __construct(private LiasseSyscohada $liasse, private NotesLiasse $notes, private IdentificationEntreprise $identite, private OuvertureReconstruite $ouverture) {}

    private static function p(string $code, string $titre, ?string $vue, ?array $cadre, array $plus = []): array
    {
        return array_merge(['code' => $code, 'titre' => $titre, 'vue' => $vue, 'cadre' => $cadre, 'numero' => true, 'annexe' => null, 'fichier' => false, 'note' => null, 'page' => null,
            'modele' => null, 'texte' => null, 'intercalaire' => false, 'retenu' => true], $plus);
    }

    /**
     * Pages du régime dans l'ordre des liasses de référence. $notes = codes
     * des notes chiffrées à imprimer (SN), dans l'ordre.
     */
    public static function pages(string $regime, array $notes = ['2'], ?array $dgi = null): array
    {
        $dgi ??= ['COMP - CHARGES', 'COMP - TVA (1)', 'SUPPL 4', '301', '302'];
        $smt = $regime === 'smt';
        $sys = $smt ? 'SYSTEME MINIMAL DE TRESORERIE' : 'SYSTEME NORMAL';
        $l = [
            self::p('COUVERTURE', 'Couverture', 'couverture', null, ['numero' => false]),
            self::p('GARDE', 'Page de garde', 'garde', null, ['numero' => false]),
            self::p('RECEVABILITE', 'Conditions de recevabilité', 'recevabilite', null, ['num_top' => 10.4]),
            self::p('NOTE36', 'Note 36 — Table des codes', 'note36', ['NOTE 36', $sys]),
            self::p('NOTE36_SUITE', 'Note 36 (suite) — Nomenclature', 'note36_suite', ['NOTE 36 (suite)', $sys]),
            self::p('FICHE_R1', 'Fiche R1', 'fiche_r1', ['FICHE R1']),
            self::p('FICHE_R2', 'Fiche R2', 'fiche_r2', ['FICHE R2']),
            self::p('FICHE_R3', 'Fiche R3', 'fiche_r3', ['FICHE R3']),
        ];
        if ($smt) {
            $l[] = self::p('SMT_BILAN', 'Bilan (page 1/1)', 'smt_bilan', ['BILAN ' . $sys, 'PAGE 1/1']);
            $l[] = self::p('SMT_ACTIF', 'Bilan — Actif (page 1/2)', 'smt_actif', ['BILAN ' . $sys, 'PAGE 1/2']);
            $l[] = self::p('SMT_PASSIF', 'Bilan — Passif (page 2/2)', 'smt_passif', ['BILAN ' . $sys, 'PAGE 2/2']);
            $l[] = self::p('SMT_RESULTAT', 'Compte de résultat', 'smt_resultat', ['COMPTE DE RESULTAT', $sys, 'PAGE 1/1']);
            $l[] = self::p('FICHE_R4', 'Fiche R4', 'fiche_r4', ['FICHE R4']);
            if (in_array('2', $notes, true)) {
                $l[] = self::p('NOTE_2', 'Note 2 — Informations obligatoires', 'note_2', ['NOTE 2', $sys], ['note' => '2']);
            }
            if (in_array('7', $notes, true)) {
                $l[] = self::p('SMT_NOTE_7', 'Note 7 — Journal de trésorerie', 'smt_note_7', ['NOTE 7', $sys]);
            }
            $l[] = self::p('INTERCALAIRE_DGI', 'Intercalaire — États supplémentaires', 'intercalaire_dgi', null, ['numero' => false, 'intercalaire' => true]);
        } else {
            $l[] = self::p('BILAN', 'Bilan (page 1/1)', 'bilan', ['BILAN ' . $sys, 'PAGE 1/1']);
            $l[] = self::p('BILAN_ACTIF', 'Bilan — Actif (page 1/2)', 'bilan_actif', ['BILAN ' . $sys, 'PAGE 1/2']);
            $l[] = self::p('BILAN_PASSIF', 'Bilan — Passif (page 2/2)', 'bilan_passif', ['BILAN ' . $sys, 'PAGE 2/2']);
            $l[] = self::p('RESULTAT', 'Compte de résultat', 'resultat', ['COMPTE DE RESULTAT ' . $sys, 'PAGE 1/1']);
            $l[] = self::p('FICHE_R4', 'Fiche R4', 'fiche_r4', ['FICHE R4']);
            $l[] = self::p('TFT', 'Tableau des flux de trésorerie', 'tft', ['FLUX DE TRESORERIE ' . $sys, 'PAGE 1/1']);
            foreach ($notes as $n) {
                $cle = strtoupper(str_replace(' ', '_', (string) $n));
                $modele = isset(ClasseurModele::FEUILLES[$cle]) ? ['modele' => $cle] : [];
                $l[] = self::p('NOTE_' . str_replace(' ', '_', $n), 'Note ' . $n . ' — ' . ucfirst(mb_strtolower(self::NOTES_SN[$n] ?? '')), $modele ? 'modele' : 'note', ['NOTE ' . strtoupper((string) $n), $sys], ['note' => $n] + $modele);
            }
        }
        $l[] = self::p('NOTES_DGI', 'Notes DGI — Récapitulatif', 'notes_dgi', ['NOTES DGI']);
        $avec = fn (string $c) => in_array($c, $dgi, true);
        if ($avec('COMP - CHARGES')) {
            for ($i = 1; $i <= 4; $i++) {
                $l[] = self::p('ETAT_COMP_1_' . $i, 'État complémentaire n°1 — page ' . $i . '/4', 'etat_comp_1', ['ETAT COMPLEMENTAIRE N°1 PAGE ' . $i . '/4'], ['page' => $i]);
            }
        }
        if (!$smt && $avec('COMP - TVA (1)')) {
            $l[] = self::p('ETAT_COMP_2', 'État complémentaire n°2 — TVA', 'etat_comp_2', ['ETAT COMPLEMENTAIRE N°2 PAGE 1/1']);
        }
        foreach (['COMP - TVA (2)', 'SUPPL 1', 'SUPPL 2', 'SUPPL 3', 'SUPPL 4', 'SUPPL 5', 'SUPPL 6', 'SUPPL 7'] as $c) {
            if (!$avec($c) || ($smt && !str_contains(self::ETATS_DGI[$c][1], 'smt'))) {
                continue;
            }
            if ($c === 'SUPPL 4') {
                $l[] = self::p('SUPPL_4', 'État supplémentaire n°4 — Immobilisations', 'suppl_4', ['ETAT SUPPLEMENTAIRE N°4']);
            } else {
                [$cle, $titre, $cadre] = self::DGI_MODELES[$c];
                $l[] = self::p($cle === 'COMP_TVA_2' ? 'ETAT_COMP_3' : 'SUPPL_' . substr($cle, -1), $titre, 'modele', [$cadre], ['modele' => $cle, 'dgi' => $c]);
            }
        }
        foreach (self::INTERCALAIRES_BENEFICE as $c => $texte) {
            if ($avec($c)) {
                $l[] = self::p('GARDE_' . $c, 'Intercalaire ' . $c, 'intercalaire', null, ['texte' => $texte, 'intercalaire' => true]);
            }
        }
        foreach (['301', '302'] as $t) {
            // Toujours listés à l'écran (zone de dépôt) ; imprimés seulement s'ils sont retenus.
            $l[] = self::p('GARDE_' . $t, 'Intercalaire État ' . $t, 'intercalaire', null, ['annexe' => $t, 'intercalaire' => true, 'retenu' => $avec($t)]);
            $l[] = self::p('ETAT_' . $t, 'État ' . $t . ' (fichier déposé)', null, null, ['annexe' => $t, 'fichier' => true, 'retenu' => $avec($t)]);
        }

        return $l;
    }

    // ─────────────────────────────────────────────────────────────────────

    public function lire(int $companyId, int $exerciceId, string $page): array
    {
        return DB::table('liasse_data')
            ->where('company_id', $companyId)->where('exercice_id', $exerciceId)->where('page_code', $page)
            ->pluck('value', 'field_code')->all();
    }

    public function ecrire(int $companyId, int $exerciceId, string $page, array $valeurs): void
    {
        foreach ($valeurs as $champ => $valeur) {
            DB::table('liasse_data')->updateOrInsert(
                ['company_id' => $companyId, 'exercice_id' => $exerciceId, 'page_code' => $page, 'field_code' => (string) $champ],
                ['value' => $valeur === null ? null : (string) $valeur, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    /** États 301 / 302 déposés : type => [chemin, nom, pages, taille, date] ou null. */
    public function annexes(int $companyId, int $exerciceId): array
    {
        $d = $this->lire($companyId, $exerciceId, self::PAGE_ANNEXES);
        $out = [];
        foreach (['301', '302'] as $t) {
            $info = isset($d[$t]) ? json_decode($d[$t], true) : null;
            $out[$t] = ($info && Storage::disk(self::DISQUE)->exists($info['chemin'] ?? '')) ? $info : null;
        }

        return $out;
    }

    public function deposerAnnexe(int $companyId, int $exerciceId, string $type, \Illuminate\Http\UploadedFile $fichier): array
    {
        $dossier = "liasse/{$companyId}/{$exerciceId}";
        $chemin = $fichier->storeAs($dossier, "etat_{$type}.pdf", self::DISQUE);
        $info = [
            'chemin' => $chemin,
            'nom' => $fichier->getClientOriginalName(),
            'taille' => $fichier->getSize(),
            'pages' => $this->compterPages(Storage::disk(self::DISQUE)->path($chemin)),
            'date' => now()->format('d/m/Y H:i'),
        ];
        $this->ecrire($companyId, $exerciceId, self::PAGE_ANNEXES, [$type => json_encode($info)]);

        return $info;
    }

    public function retirerAnnexe(int $companyId, int $exerciceId, string $type): void
    {
        $a = $this->annexes($companyId, $exerciceId)[$type] ?? null;
        if ($a) {
            Storage::disk(self::DISQUE)->delete($a['chemin']);
        }
        DB::table('liasse_data')->where('company_id', $companyId)->where('exercice_id', $exerciceId)
            ->where('page_code', self::PAGE_ANNEXES)->where('field_code', $type)->delete();
    }

    /** Nombre de pages d'un PDF (FPDI, puis lecture brute en secours). */
    public function compterPages(string $chemin): int
    {
        try {
            $m = new \Mpdf\Mpdf(['tempDir' => storage_path('app/mpdf')]);

            return max(1, (int) $m->setSourceFile($chemin));
        } catch (\Throwable $e) {
            $brut = @file_get_contents($chemin) ?: '';
            $n = preg_match_all('/\/Type\s*\/Page(?!s)/', $brut);

            return max(1, (int) $n);
        }
    }

    // ─────────────────────────────────────────────────────────────────────

    /**
     * Toutes les données du dossier. Les pages d'annexes absentes restent
     * dans la liste (zone de dépôt) mais sont exclues du téléchargement et
     * de la numérotation.
     */
    public function construire(Company $entreprise, ExerciceComptable $exercice, string $regime): array
    {
        $companyId = (int) $entreprise->id;
        $precedent = OuvertureReconstruite::precedent($exercice, $companyId);

        // Colonne N-1 : l'exercice précédent s'il existe et contient des écritures ;
        // sinon le bilan d'ouverture reconstruit à partir des à-nouveaux (s'il a été demandé).
        $n1 = $this->etatN1($exercice, $companyId, $precedent);
        $reconstruit = $n1['etat'] === 'reconstruit';
        $depuisExercice = $n1['etat'] === 'exercice';

        $balance = $this->liasse->balance($exercice, $companyId);
        $balanceN1 = $depuisExercice ? $this->liasse->balance($precedent, $companyId) : ($reconstruit ? $n1['reconstruction']['balance'] : null);

        $bilan = $this->liasse->bilan($exercice, $companyId, $balance);
        $bilanN1 = $balanceN1 !== null ? $this->liasse->bilan($depuisExercice ? $precedent : null, $companyId, $balanceN1) : null;
        $cr = $this->liasse->compteResultatDepuisBalance($balance);
        // Le compte de résultat N-1 ne se reconstruit pas depuis les à-nouveaux (comptes de bilan seulement).
        $crN1 = $depuisExercice ? $this->liasse->compteResultatDepuisBalance($balanceN1) : null;

        $saisiesTft = $this->lire($companyId, $exercice->id, self::PAGE_TFT);
        $tft = $this->liasse->tft($exercice, $companyId, $bilan, $bilanN1, $cr, $saisiesTft);
        $tftN1 = $depuisExercice ? $this->liasse->tft($precedent, $companyId, $bilanN1, null, $crN1, $this->lire($companyId, $precedent->id, self::PAGE_TFT)) : null;

        $smt = $smtN1 = null;
        if ($regime === 'smt') {
            $smt = $this->liasse->smt($exercice, $companyId, $bilan, $bilanN1, $balance, $balanceN1);
            $smtN1 = $depuisExercice ? $this->liasse->smt($precedent, $companyId, $bilanN1, null, $balanceN1)
                : ($reconstruit ? $this->liasse->smtOuverture($bilanN1, $balanceN1) : null);
        }

        $saisies = $this->lire($companyId, $exercice->id, self::PAGE_SAISIES);
        $json = function (string $cle) use ($saisies) {
            $v = json_decode((string) ($saisies[$cle] ?? ''), true);

            return is_array($v) ? $v : [];
        };
        $ident = $this->identification($entreprise, $exercice);
        $annexes = $this->annexes($companyId, $exercice->id);

        // Notes annexes.
        $mvt = $this->liasse->mouvementsHorsAN($exercice, $companyId);
        $notes = $this->notes->tableaux($balance, $balanceN1);
        $notes['2'] = $this->notes->informations($saisies, $regime);
        $notes['3A'] = $this->notes->immobilisations('3A', $balance, $mvt);
        $notes['3C'] = $this->notes->immobilisations('3C', $balance, $mvt);
        $notes['13'] = $this->notes->capital($ident, $bilan);
        $notes['27B'] = $this->notes->effectifs($json('effectifs'), $cr);
        $notes['31'] = $this->notes->cinqExercices($bilan, $bilanN1, $cr, $crN1, $balance, $balanceN1, $notes['27B'], $saisies);
        $notes['34'] = $this->notes->indicateurs($bilan, $bilanN1, $cr, $crN1, $tft, $tftN1, $balance, $balanceN1);
        $notes['37'] = $this->notes->impot($cr, $saisies);
        // Feuilles reprises du classeur modèle (notes et états DGI sans feuille dédiée).
        $classeur = new ClasseurModele(ClasseurModele::tableBalance($balance, $balanceN1), $saisies);
        $modeles = [];
        foreach (array_keys(ClasseurModele::FEUILLES) as $cle) {
            $modeles[$cle] = $classeur->feuille((string) $cle);
        }
        foreach (self::NOTES_SN as $code => $titre) {
            $cle = strtoupper(str_replace(' ', '_', (string) $code));
            if (!isset($notes[$code]) && isset($modeles[$cle])) {
                $notes[$code] = ['code' => (string) $code, 'type' => 'modele', 'modele' => $cle, 'titre' => $titre, 'donnees' => $modeles[$cle]['donnees']];
            }
        }
        foreach ($notes as $code => &$n) {
            $n['commentaire'] = $saisies['commentaire_' . self::cle($code)] ?? null;
        }
        unset($n);

        // Notes et états retenus : la sélection de l'exercice, sinon ceux qui ont des données.
        $etatTva = $this->etatTva($balance, $balanceN1, $mvt, $depuisExercice ? $this->liasse->mouvementsHorsAN($precedent, $companyId) : null);
        $tva = collect($etatTva)->contains(fn ($l) => $l['type'] === 'C' && abs((float) $l['n']) >= 0.5);
        $selection = $this->selection($saisies, $regime);
        $choixNotes = self::notesSelectionnables($regime);
        $auto = $regime === 'smt'
            ? self::NOTES_SMT_IMPRIMABLES
            : array_values(array_filter($choixNotes, fn ($c) => $notes[$c]['donnees'] ?? false));
        $imprimees = $selection === null ? $auto : array_values(array_intersect($choixNotes, $selection['notes']));
        $dgiAuto = array_map('strval', array_keys(array_filter([
            'COMP - CHARGES' => true, 'COMP - TVA (1)' => $tva, 'SUPPL 4' => true,
            '301' => $annexes['301'] !== null, '302' => $annexes['302'] !== null,
        ] + array_map(fn ($x) => $modeles[$x[0]]['donnees'], self::DGI_MODELES))));
        $choixDgi = self::etatsSelectionnables($regime);
        $dgiRetenus = array_values(array_intersect($choixDgi, $selection === null ? $dgiAuto : $selection['dgi']));

        // Pages, pages de suite des tableaux qui débordent, numérotation (les annexes absentes sont sautées).
        $suppl4 = $this->lignesSuppl4($companyId, $this->immobilisations($companyId, $exercice));
        $pages = [];
        $numero = 0;
        foreach (self::pages($regime, $imprimees, $dgiRetenus) as $p) {
            $p['geo'] = self::geometrie($regime, $p, $notes);
            $p['inclus'] = !$p['annexe'] || ($p['retenu'] && (!$p['fichier'] || $annexes[$p['annexe']] !== null));
            $p['pages_fichier'] = $p['fichier'] && $annexes[$p['annexe']] ? (int) $annexes[$p['annexe']]['pages'] : 0;
            foreach ($this->suites($p, $ident, $notes, $suppl4) as $q) {
                if ($q['inclus'] && $q['numero']) {
                    $q['numero_imprime'] = $numero + 1;
                    $numero += $q['fichier'] ? max(1, $q['pages_fichier']) : 1;
                } else {
                    $q['numero_imprime'] = null;
                }
                $pages[] = $q;
            }
        }

        $r2 = array_values(array_filter($json('activites'), fn ($l) => is_array($l) && trim(implode('', array_map('strval', $l))) !== ''));
        if (!$r2 && $ident['activite']) {
            $r2 = [['designation' => $ident['activite'], 'code' => $ident['code_activite'], 'montant' => (string) round((float) ($cr['XB']['montant'] ?? 0))]];
        }

        $d = [
            'regime' => $regime,
            'systeme' => $regime === 'smt' ? 'SYSTEME MINIMAL DE TRESORERIE' : 'SYSTEME NORMAL',
            'entreprise' => $entreprise,
            'exercice' => $exercice,
            'precedent' => $precedent,
            'n1' => $n1,
            'ident' => $ident,
            'saisies' => $saisies,
            'activites' => $r2,
            'balance' => $balance,
            'balanceN1' => $balanceN1,
            'bilan' => $bilan,
            'bilanN1' => $bilanN1,
            'cr' => $cr,
            'crN1' => $crN1,
            'tft' => $tft,
            'tftN1' => $tftN1,
            'smt' => $smt,
            'smtN1' => $smtN1,
            'notes' => $notes,
            'notesImprimees' => $imprimees,
            'modeles' => $modeles,
            'selection' => $selection,
            'choixNotes' => $choixNotes,
            'choixDgi' => $choixDgi,
            'dgiRetenus' => $dgiRetenus,
            'suppl4' => $suppl4,
            'charges' => $this->etatCharges($balance, $balanceN1),
            'tva' => $etatTva,
            'annexes' => $annexes,
            'pages' => $pages,
            'nbPages' => $numero,
        ];
        $d['r4'] = $this->ficheR4($regime, $imprimees, $dgiRetenus);
        $d['dgi'] = $this->notesDgi($regime, $dgiRetenus);
        $d['controles'] = (new ControlesLiasse())->controler($d + ['mvt' => $mvt]);

        return $d;
    }

    /**
     * D'où vient la colonne N-1 : « exercice » (l'exercice précédent, avec des écritures),
     * « reconstruit » (bilan d'ouverture reconstruit à partir des à-nouveaux) ou
     * « absent ». Hors « exercice », donne aussi l'état des à-nouveaux de l'exercice :
     * présents, équilibrés, trésorerie qu'ils ouvrent, et si la reconstruction est à jour.
     */
    public function etatN1(ExerciceComptable $exercice, int $companyId, ?ExerciceComptable $precedent = null): array
    {
        $precedent ??= OuvertureReconstruite::precedent($exercice, $companyId);
        if (!OuvertureReconstruite::n1Absent($precedent, $companyId)) {
            return ['etat' => 'exercice', 'reconstruction' => null, 'an' => null, 'a_jour' => true, 'precedent_vide' => false, 'disponible' => true];
        }
        $rec = $this->ouverture->lire($companyId, $exercice->id);
        $an = $this->ouverture->aNouveaux($exercice, $companyId);
        $bilanSeul = array_filter($an['balance'], fn ($a) => !in_array(((string) $a['numero'])[0] ?? '', ['6', '7', '8'], true));
        $an['tresorerie'] = $an['nb_ecritures'] ? OuvertureReconstruite::tresorerie($this->ouverture->bilan($bilanSeul, $companyId)) : 0.0;
        $an['exploitables'] = OuvertureReconstruite::exploitables($an);
        unset($an['balance']);

        return [
            'etat' => $rec ? 'reconstruit' : 'absent',
            'reconstruction' => $rec,
            'an' => $an,
            'a_jour' => !$rec || $rec['empreinte'] === OuvertureReconstruite::empreinte($bilanSeul),
            'precedent_vide' => (bool) $precedent,
            'disponible' => OuvertureReconstruite::disponible(),
        ];
    }

    /** Page de la liasse de référence dont la feuille reprend la mise en page. */
    public const REFERENCE = [
        'sn' => ['COUVERTURE' => 1, 'GARDE' => 2, 'RECEVABILITE' => 3, 'NOTE36' => 4, 'NOTE36_SUITE' => 5, 'FICHE_R1' => 6, 'FICHE_R2' => 7,
            'FICHE_R3' => 8, 'BILAN' => 9, 'BILAN_ACTIF' => 10, 'BILAN_PASSIF' => 11, 'RESULTAT' => 12, 'FICHE_R4' => 13, 'TFT' => 14,
            'NOTE_1' => 15, 'NOTE_2' => 16, 'NOTE_3A' => 17, 'NOTE_3C' => 18, 'NOTE_6' => 19, 'NOTE_7' => 20, 'NOTE_8' => 21, 'NOTE_11' => 22,
            'NOTE_13' => 23, 'NOTE_18' => 24, 'NOTE_21' => 25, 'NOTE_22' => 26, 'NOTE_24' => 27, 'NOTE_25' => 28, 'NOTE_27A' => 29,
            'NOTE_27B' => 30, 'NOTE_31' => 31, 'NOTE_34' => 32, 'NOTE_37' => 33, 'NOTES_DGI' => 34, 'ETAT_COMP_1_1' => 35, 'ETAT_COMP_1_2' => 36,
            'ETAT_COMP_1_3' => 37, 'ETAT_COMP_1_4' => 38, 'ETAT_COMP_2' => 39, 'SUPPL_4' => 40],
        'smt' => ['COUVERTURE' => 1, 'GARDE' => 2, 'RECEVABILITE' => 3, 'NOTE36' => 4, 'NOTE36_SUITE' => 5, 'FICHE_R1' => 6, 'FICHE_R2' => 7,
            'FICHE_R3' => 8, 'SMT_BILAN' => 9, 'SMT_ACTIF' => 10, 'SMT_PASSIF' => 11, 'SMT_RESULTAT' => 12, 'FICHE_R4' => 13, 'NOTE_2' => 14,
            'SMT_NOTE_7' => 15, 'INTERCALAIRE_DGI' => 16, 'NOTES_DGI' => 17, 'ETAT_COMP_1_1' => 18, 'ETAT_COMP_1_2' => 19, 'ETAT_COMP_1_3' => 20,
            'ETAT_COMP_1_4' => 21, 'SUPPL_4' => 22],
    ];

    public static function geometrie(string $regime, array $p, array $notes = []): array
    {
        static $geo;
        $geo ??= require __DIR__ . '/Donnees/geometrie.php';
        $ref = self::REFERENCE[$regime][$p['code']] ?? null;
        if (!$ref && $p['modele'] !== null && $p['note'] === null) {
            $ref = 26; // états DGI repris du classeur : mise en page d'une note
        }
        if (!$ref && $p['note'] !== null) {
            // Notes absentes des liasses de référence : mise en page d'une note du même type.
            $type = $notes[$p['note']]['cols'] ?? null;
            $ref = ['ech' => 20, 'echv' => 24, 'stock' => 19, 'varv' => 24][$type] ?? 26;
        }
        if (!$ref && $p['code'] === 'ETAT_COMP_2' && $regime === 'smt') {
            $ref = 39;
        }

        return $ref ? ($geo[$regime][$ref] ?? $geo['sn'][$ref] ?? []) : [];
    }

    public static function cle(string $code): string
    {
        return strtolower(str_replace(' ', '_', $code));
    }

    public function identification(Company $e, ExerciceComptable $ex): array
    {
        $i = $this->identite->lire($e);
        $debut = Carbon::parse($ex->date_debut);
        $fin = Carbon::parse($ex->date_fin);

        return $i + [
            'denomination' => $e->company_name,
            'debut' => $debut,
            'fin' => $fin,
            'duree' => (int) round($debut->floatDiffInMonths($fin->copy()->addDay())),
        ];
    }

    /** État complémentaire n°1 : lignes du modèle (4 pages) avec N, N-1, variations. */
    public function etatCharges(array $balance, ?array $balanceN1): array
    {
        $pages = require __DIR__ . '/Donnees/etat_charges.php';
        $sn = $sn1 = $tn = $tn1 = 0.0;
        foreach ($pages as &$page) {
            foreach ($page as &$l) {
                [$type, $code, $lib, $pref] = $l;
                if ($type === 'C') {
                    $n = NotesLiasse::montant($balance, $pref, 'DC');
                    $n1 = NotesLiasse::montant($balanceN1, $pref, 'DC');
                    $sn += $n;
                    $sn1 += $n1;
                } elseif ($type === 'S') {
                    [$n, $n1] = [$sn, $sn1];
                    $tn += $sn;
                    $tn1 += $sn1;
                    $sn = $sn1 = 0.0;
                } else {
                    [$n, $n1] = [$tn, $tn1];
                }
                $l = ['type' => $type, 'code' => $code, 'lib' => $lib, 'n' => $n, 'n1' => $n1, 'var' => $n - $n1, 'pct' => NotesLiasse::pct($n, $n1)];
            }
            unset($l);
        }
        unset($page);

        return $pages;
    }

    /** État complémentaire n°2 : TVA, mouvements de la période (comptes 443 et 445, hors à-nouveaux). */
    public function etatTva(array $balance, ?array $balanceN1, \Closure $mvt, ?\Closure $mvtN1): array
    {
        $m = fn (?\Closure $f, array $pref, string $sens) => $f ? array_sum(array_map(fn ($x) => $f($x, $sens), $pref)) : 0.0;
        $def = [
            ['T.V.A. facturée sur ventes de la période', ['4431'], 'credit'],
            ['T.V.A. facturée sur prestations de services de la période', ['4432'], 'credit'],
            ['T.V.A. facturée sur travaux de la période', ['4433'], 'credit'],
            ['T.V.A. facturée sur production livrée à soi-même de la période', ['4434'], 'credit'],
            ['T.V.A. sur factures à établir de la période', ['4435'], 'credit'],
            ['T.V.A. facturée de la période', [], 'A'],
            ['T.V.A. exigible de la période', [], 'V'],
            ['T.V.A. récupérable sur immobilisations de la période', ['4451'], 'debit'],
            ['T.V.A. récupérable sur achats de la période', ['4452'], 'debit'],
            ['T.V.A. récupérable sur transport de la période', ['4453'], 'debit'],
            ['T.V.A. récupérable sur services extérieurs et autres charges de la période', ['4454'], 'debit'],
            ['T.V.A. récupérable sur factures non parvenues de la période', ['4455'], 'debit'],
            ['T.V.A. transférée par d\'autres entités de la période', ['4456'], 'debit'],
            ['T.V.A. Récupérable de la période', [], 'B'],
            ['T.V.A. Récupérée de la période', [], 'V'],
            ['Prorata de déduction', [], 'P'],
            ['État, T.V.A. due', [], 'D'],
            ['État, crédit de T.V.A. à reporter', [], 'V'],
            ['T.V.A. Due ou crédit de T.V.A.', [], 'X'],
        ];
        $out = [];
        $cumul = [0.0, 0.0];
        $tot = [];
        foreach ($def as [$lib, $pref, $sens]) {
            $type = in_array($sens, ['debit', 'credit'], true) ? 'C' : $sens;
            $v = [null, null];
            if ($type === 'C') {
                $v = [$m($mvt, $pref, $sens), $m($mvtN1, $pref, $sens)];
                $cumul[0] += $v[0];
                $cumul[1] += $v[1];
            } elseif ($type === 'A' || $type === 'B') {
                $v = $tot[$type] = $cumul;
                $cumul = [0.0, 0.0];
            } elseif ($type === 'D' || $type === 'X') {
                $v = [$tot['A'][0] - $tot['B'][0], $tot['A'][1] - $tot['B'][1]];
            }
            $out[] = ['lib' => $lib, 'type' => $type, 'n' => $v[0], 'n1' => $v[1]];
        }

        return $out;
    }

    /** État supplémentaire n°4 : inventaire des immobilisations (module Immobilisations). */
    public function immobilisations(int $companyId, ExerciceComptable $ex): array
    {
        if (!Schema::hasTable('immobilisations')) {
            return [];
        }
        $fin = Carbon::parse($ex->date_fin);
        $debut = Carbon::parse($ex->date_debut);
        $out = [];
        foreach (\App\Models\Immobilisation::where('company_id', $companyId)->orderBy('date_acquisition')->get() as $i) {
            $acq = $i->date_acquisition ? Carbon::parse($i->date_acquisition) : null;
            if ($acq && $acq->gt($fin)) {
                continue;
            }
            $mes = $i->date_mise_en_service ? Carbon::parse($i->date_mise_en_service) : $acq;
            $taux = (float) ($i->taux_amortissement ?: ($i->duree_amortissement ? 100 / $i->duree_amortissement : 0));
            $base = (float) $i->valeur_acquisition - (float) $i->valeur_residuelle;
            $annuite = $base * $taux / 100;
            $cumul = function (Carbon $au) use ($mes, $annuite, $base) {
                if (!$mes || $au->lt($mes)) {
                    return 0.0;
                }

                return min($base, $annuite * ($mes->floatDiffInYears($au->copy()->addDay())));
            };
            $anterieurs = $cumul($debut->copy()->subDay());
            $total = $cumul($fin);
            $out[] = [
                'compte' => $i->compte_immobilisation_id ? (string) DB::table('plan_comptables')->where('id', $i->compte_immobilisation_id)->value('numero_de_compte') : '',
                'numero' => $i->code, 'libelle' => $i->libelle, 'acquisition' => $acq, 'service' => $mes,
                'valeur' => (float) $i->valeur_acquisition, 'taux' => $taux,
                'anterieurs' => round($anterieurs), 'dotation' => round($total - $anterieurs), 'cumul' => round($total),
                'vnc' => round((float) $i->valeur_acquisition - $total),
            ];
        }

        usort($out, fn ($a, $b) => strcmp($a['compte'], $b['compte']));

        return $out;
    }

    /** Fiche R4 : chaque note A (retenue, imprimée) ou N/A ; la table des codes est toujours jointe. */
    private function ficheR4(string $regime, array $imprimees, array $dgi): array
    {
        $out = [];
        foreach ($regime === 'smt' ? self::NOTES_SMT : self::NOTES_SN as $c => $lib) {
            $c = (string) $c;
            $a = match (true) {
                $c === 'DGI' => $dgi !== [],
                $regime === 'smt' => $c === '12' || in_array($c, $imprimees, true),
                default => $c === '36' || in_array($c, $imprimees, true),
            };
            $out[] = [$c, $lib, $a];
        }

        return $out;
    }

    /** Fiche récapitulative des états DGI & INS : [code, intitulé, retenu] (modèle complet, lignes libres en fin). */
    private function notesDgi(string $regime, array $dgi): array
    {
        $l = [];
        foreach (self::ETATS_DGI as $c => [$lib, $regimes]) {
            if (str_contains($regimes, $regime)) {
                $l[] = [$c, $lib, in_array($c, $dgi, true)];
            }
        }
        $l[] = ['……', 'AUTRES A PRECISER  (2)', false];
        $l[] = ['…….', 'AUTRES A PRECISER  (2)', false];

        return $l;
    }

    /** Notes que l'utilisateur peut cocher pour le régime (celles dont la liasse a la feuille). */
    public static function notesSelectionnables(string $regime): array
    {
        return $regime === 'smt'
            ? self::NOTES_SMT_IMPRIMABLES
            : array_values(array_map('strval', array_diff(array_keys(self::NOTES_SN), ['36', 'DGI'])));
    }

    /** États DGI & INS que l'utilisateur peut cocher pour le régime. */
    public static function etatsSelectionnables(string $regime): array
    {
        return array_map('strval', array_keys(array_filter(self::ETATS_DGI, fn ($e) => str_contains($e[1], $regime))));
    }

    /** Sélection enregistrée pour l'exercice ({notes, dgi}) ou null : choix automatique selon les données. */
    public function selection(array $saisies, string $regime): ?array
    {
        $v = json_decode((string) ($saisies['selection_' . $regime] ?? ''), true);
        if (!is_array($v) || ($v['mode'] ?? '') !== 'perso') {
            return null;
        }
        $liste = fn ($x) => array_values(array_filter(array_map('strval', (array) $x), fn ($c) => $c !== ''));

        return ['notes' => $liste($v['notes'] ?? []), 'dgi' => $liste($v['dgi'] ?? [])];
    }

    /**
     * Une page par tranche de données : les tableaux qui débordent (classeur modèle,
     * état supplémentaire n°4, fiche R3, associés de la note 13) continuent sur des pages de suite.
     */
    private function suites(array $p, array $ident, array $notes, array $suppl4): array
    {
        $n = 1;
        $tranches = null;
        if (!empty($p['modele'])) {
            $m = ClasseurModele::modele($p['modele']);
            [$gx, $gw, $top] = self::zoneModele($p['geo'], (string) (ClasseurModele::modele($p['modele'])['cells']['A7'][0] ?? ''));
            $tranches = ClasseurModele::tranches($m, ClasseurModele::echelle($m, $gw), (285 - $top) * 0.93);
            $n = count($tranches);
        } elseif ($p['code'] === 'SUPPL_4') {
            $n = (int) ceil(count($suppl4) / self::LIGNES_SUPPL4);
        } elseif ($p['code'] === 'FICHE_R3') {
            $n = (int) ceil(max(count($ident['dirigeants'] ?? []), count($ident['conseil'] ?? [])) / self::LIGNES_R3);
        } elseif ($p['code'] === 'NOTE_13') {
            $n = (int) ceil(count($notes['13']['associes'] ?? []) / self::LIGNES_ASSOCIES);
        }
        $n = max(1, $n);
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            $q = $p;
            $q['suite'] = $i;
            $q['suites'] = $n;
            if ($tranches) {
                $q['tranche'] = $tranches[$i - 1];
            }
            if ($i > 1) {
                $q['code'] = $p['code'] . '_S' . $i;
                $q['titre'] = $p['titre'] . ' (suite ' . $i . '/' . $n . ')';
            }
            $out[] = $q;
        }

        return $out;
    }

    /** Zone du corps d'une feuille du classeur modèle : [gauche, largeur, haut] en mm. */
    public static function zoneModele(array $g, string $titre): array
    {
        $gx = ($g['x'] ?? 9) - 0.8;
        $gw = ($g['right'] ?? 200.5) - $gx + 0.6;
        $gt = $g['titre'] ?? [46.7, 10.3];
        $top = $gt[0] + $gt[1] * 0.3528 * 1.2 * (substr_count(trim($titre), "\n") + 1) + 2.6;

        return [$gx, $gw, $top];
    }

    /** Lignes de l'état supplémentaire n°4 : une ligne de compte puis ses immobilisations. */
    private function lignesSuppl4(int $companyId, array $immos): array
    {
        $libelles = DB::table('plan_comptables')->where('company_id', $companyId)
            ->whereIn('numero_de_compte', array_unique(array_filter(array_column($immos, 'compte'))))
            ->pluck('intitule', 'numero_de_compte')->all();
        $rows = [];
        $compte = null;
        foreach ($immos as $i) {
            if ($i['compte'] !== $compte) {
                $compte = $i['compte'];
                $rows[] = ['g' => true, 'compte' => $compte, 'lib' => mb_strtoupper((string) ($libelles[$compte] ?? '')), 'taux' => $i['taux']];
            }
            $rows[] = $i;
        }

        return $rows;
    }

    public function proposerCommentaire(array $note): string
    {
        return NotesLiasse::proposer($note);
    }

    /**
     * Proposition IA d'un commentaire de note : un appel JSON au modèle de
     * l'entreprise, avec ses consignes ; null si l'IA n'est pas active ou échoue.
     * Le texte est seulement proposé : il n'est enregistré qu'après validation.
     */
    public function proposerCommentaireIa(int $companyId, $user, array $note, string $base): ?string
    {
        if (!self::iaDisponible($companyId)) {
            return null;
        }
        $donnees = array_intersect_key($note, array_flip(['code', 'titre', 'lignes', 'n', 'n1', 'textes', 'rn', 'fiscal', 'totEff', 'rk']));
        $systeme = \App\Services\IA\ConfigurationIa::instructions($companyId, 'chat')
            . "\n\nTu rédiges le commentaire d'une note annexe de la liasse fiscale SYSCOHADA révisé (DGI Côte d'Ivoire). "
            . 'Réponds uniquement en JSON : {"commentaire": "…"}. Deux à quatre phrases en français, factuelles, '
            . 'fondées sur les chiffres fournis (variations N / N-1, montants en FCFA), sans inventer d\'information.';
        $consigne = 'Note ' . ($note['code'] ?? '') . ' : ' . ($note['titre'] ?? '') . "\nDonnées : "
            . json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR)
            . "\nProposition de départ (règles) : " . $base;

        try {
            $r = app(\App\Services\IA\AgentComptable::class)->extraireJson($companyId, $user, 'chat', $systeme, mb_substr($consigne, 0, 20000), []);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
        $texte = trim((string) ($r['donnees']['commentaire'] ?? ''));

        return $texte !== '' ? mb_substr($texte, 0, 2000) : null;
    }

    /** L'IA est-elle active pour l'entreprise (bouton « Proposer » IA affiché) ? */
    public static function iaDisponible(int $companyId): bool
    {
        if (!class_exists(\App\Services\IA\AgentComptable::class) || !class_exists(\App\Services\IA\ConfigurationIa::class)) {
            return false;
        }
        try {
            return \App\Services\IA\ConfigurationIa::estActive($companyId);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
