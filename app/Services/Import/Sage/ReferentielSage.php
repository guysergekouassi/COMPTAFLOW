<?php

namespace App\Services\Import\Sage;

use App\Http\Controllers\Admin\AdminConfigController;
use App\Models\AxeAnalytique;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\PlanTiers;
use App\Models\SectionAnalytique;
use App\Scopes\TenantScope;
use App\Services\Import\CompteCollectifTiers;
use Illuminate\Support\Facades\DB;

/**
 * Comptes, tiers, journaux et sections d'un dossier Sage déposé en .mae.
 *
 * Les règles de numérotation sont celles de l'import fichier par fichier
 * (longueur réglée dans la configuration, numéro d'origine conservé, numéro
 * suivant quand la place est prise). S'y ajoute la mémoire : la table
 * sage_correspondances retient quel élément répond à quel code Sage.
 *
 *   - déjà là : ignoré, on retient seulement la correspondance ;
 *   - nouveau : créé ;
 *   - changé dans Sage depuis le dernier dépôt : mis à jour ;
 *   - changé seulement dans ComptaFlow : laissé tel quel.
 */
final class ReferentielSage
{
    private const CATEGORIES = [
        '40' => 'Fournisseur', '41' => 'Client', '42' => 'Personnel', '43' => 'Organisme sociaux / CNPS',
        '44' => 'État / Impôts', '45' => 'Organisme international', '46' => 'Associé / Groupe',
        '47' => 'Divers Tiers', '48' => 'Dettes sur acquisition (Immos)', '49' => 'Dépréciation',
    ];
    private const PREFIXE_DU_TYPE = ['Client' => '41', 'Fournisseur' => '40', 'Salarié' => '42', 'Autre' => '47'];

    public function __construct(private Company $company, private int $userId) {}

    public static function empreinte(string ...$champs): string
    {
        return substr(sha1(implode("\x01", $champs)), 0, 20);
    }

    /** @return array<string, int> code Sage => id dans ComptaFlow */
    public function correspondances(string $nature): array
    {
        return DB::table('sage_correspondances')->where('company_id', $this->company->id)
            ->where('nature', $nature)->pluck('cible_id', 'code')
            ->mapWithKeys(fn ($id, $code) => [(string) $code => (int) $id])->all();
    }

    /** Celles dont la cible existe encore, avec leur empreinte. */
    private function valides(string $nature, array $idsPresents): array
    {
        $presents = array_flip($idsPresents);

        return DB::table('sage_correspondances')->where('company_id', $this->company->id)->where('nature', $nature)
            ->get(['code', 'cible_id', 'empreinte'])
            ->filter(fn ($c) => isset($presents[$c->cible_id]))
            ->mapWithKeys(fn ($c) => [(string) $c->code => $c])->all();
    }

    /** @param array<string, array{0: int, 1: string}> $liens code => [id, empreinte] */
    private function retenir(string $nature, array $liens): void
    {
        $lignes = [];
        foreach ($liens as $code => [$id, $empreinte]) {
            $lignes[] = [
                'company_id' => $this->company->id, 'nature' => $nature, 'code' => (string) $code,
                'cible_id' => $id, 'empreinte' => $empreinte, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        foreach (array_chunk($lignes, 500) as $lot) {
            DB::table('sage_correspondances')->upsert($lot, ['company_id', 'nature', 'code'], ['cible_id', 'empreinte', 'updated_at']);
        }
    }

    private static function code($brut): string
    {
        return mb_strtoupper(trim((string) $brut));
    }

    private static function libelle($brut, string $defaut): string
    {
        $l = mb_strtoupper(trim((string) $brut));

        return mb_substr($l !== '' ? $l : $defaut, 0, 255);
    }

    /**
     * Le plan comptable, en une fois : reconnaître un compte déjà là demande
     * de voir tous les autres.
     *
     * @param array<int, array{0: string, 1: string}> $lignes [numéro, intitulé]
     */
    public function comptes(array $lignes): array
    {
        $chiffres = (int) ($this->company->account_digits ?: 8);
        $regle = app(AdminConfigController::class);
        $bilan = ['crees' => 0, 'existants' => 0, 'modifies' => 0];

        $existants = DB::table('plan_comptables')->where('company_id', $this->company->id)
            ->get(['id', 'numero_de_compte', 'numero_original']);
        $parNumero = $parOrigine = $sansOrigine = [];
        foreach ($existants as $c) {
            $numero = self::code($c->numero_de_compte);
            $origine = self::code($c->numero_original);
            $parNumero[$numero] = (int) $c->id;
            if ($origine !== '') {
                $parOrigine[$origine] = (int) $c->id;
            }
            if ($origine === '' || $origine === $numero) {
                $sansOrigine[rtrim($numero, '0')][] = (int) $c->id;
            }
        }
        $connus = $this->valides('compte', $existants->pluck('id')->all());
        $attribues = [];
        foreach ($connus as $c) {
            $attribues[(int) $c->cible_id] = true;
        }

        $demandes = $liens = $aCreer = [];
        foreach ($lignes as [$numero, $intitule]) {
            $code = self::code($numero);
            if ($code === '' || isset($demandes[$code])) {
                continue;
            }
            $demandes[$code] = self::libelle($intitule, 'COMPTE ' . $code);
        }

        // 1. Déjà rapproché, ou même numéro (numéro d'origine d'abord).
        $restent = [];
        foreach ($demandes as $code => $libelle) {
            $code = (string) $code;
            $empreinte = self::empreinte($libelle);
            if (isset($connus[$code])) {
                if ($connus[$code]->empreinte !== $empreinte) {
                    DB::table('plan_comptables')->where('id', $connus[$code]->cible_id)
                        ->update(['intitule' => $libelle, 'updated_at' => now()]);
                    $liens[$code] = [(int) $connus[$code]->cible_id, $empreinte];
                    $bilan['modifies']++;
                } else {
                    $bilan['existants']++;
                }
                continue;
            }
            $id = $parOrigine[$code] ?? $parNumero[$code] ?? null;
            if ($id && !isset($attribues[$id])) {
                $attribues[$id] = true;
                $liens[$code] = [$id, $empreinte];
                $bilan['existants']++;
                continue;
            }
            $restent[$code] = $libelle;
        }

        // 2. Même compte écrit avec plus ou moins de zéros (411000 et 41100000).
        // 3. Sinon, création au format du dossier.
        foreach ($restent as $code => $libelle) {
            $code = (string) $code;
            $memes = array_values(array_filter(
                ctype_digit($code) ? ($sansOrigine[rtrim($code, '0')] ?? []) : [],
                fn ($id) => !isset($attribues[$id])
            ));
            if ($memes) {
                $attribues[$memes[0]] = true;
                $liens[$code] = [$memes[0], self::empreinte($libelle)];
                $bilan['existants']++;
                continue;
            }
            $numero = strtoupper((string) $regle->standardizeAccountNumber($code, $chiffres));
            $libre = self::libre($numero, fn ($n) => isset($parNumero[$n]));
            $parNumero[$libre] = 0;
            $classe = is_numeric($libre[0] ?? '') ? (int) $libre[0] : 0;
            $aCreer[$code] = [
                'numero_de_compte' => $libre, 'intitule' => $libelle, 'classe' => $classe,
                'type_de_compte' => in_array($classe, [1, 2, 3, 4, 5, 9], true) ? 'Bilan' : 'Compte de résultat',
                'adding_strategy' => 'imported', 'numero_original' => $code,
                'user_id' => $this->userId, 'company_id' => $this->company->id,
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        foreach (array_chunk($aCreer, 500) as $lot) {
            DB::table('plan_comptables')->insert($lot);
        }
        if ($aCreer) {
            $ids = DB::table('plan_comptables')->where('company_id', $this->company->id)->pluck('id', 'numero_de_compte');
            foreach ($aCreer as $code => $c) {
                $liens[(string) $code] = [(int) $ids[$c['numero_de_compte']], self::empreinte($c['intitule'])];
            }
            $bilan['crees'] = count($aCreer);
        }
        $this->retenir('compte', $liens);

        return $bilan;
    }

    /**
     * Le numéro lui-même s'il est libre, sinon le même terminé par 1, 2, 3…
     * (règle de l'import fichier par fichier).
     */
    private static function libre(string $numero, callable $pris): string
    {
        $candidat = $numero;
        for ($i = 1; $pris($candidat); $i++) {
            $suite = (string) $i;
            $candidat = strlen($suite) < strlen($numero)
                ? substr($numero, 0, strlen($numero) - strlen($suite)) . $suite
                : $numero . $suite;
        }

        return $candidat;
    }

    /** @param array<int, array{0: string, 1: string, 2: string, 3: string}> $lignes [code, nom, type Sage, compte collectif] */
    public function tiers(array $lignes): array
    {
        $longueur = (int) ($this->company->tier_digits ?: 8);
        $numerique = ($this->company->tier_id_type ?: 'numeric') === 'numeric';
        $bilan = ['crees' => 0, 'existants' => 0, 'modifies' => 0];

        $existants = DB::table('plan_tiers')->where('company_id', $this->company->id)->get(['id', 'numero_de_tiers', 'numero_original']);
        $pris = $parCode = [];
        foreach ($existants as $t) {
            $numero = self::code($t->numero_de_tiers);
            $origine = self::code($t->numero_original);
            $pris[$numero] = true;
            if ($origine !== '') {
                $parCode[$origine] = (int) $t->id;
            }
            if ($origine === '' || $origine === $numero) {
                $parCode[$numero] ??= (int) $t->id;
            }
        }
        $connus = $this->valides('tiers', $existants->pluck('id')->all());
        $comptes = $this->correspondances('compte');
        $collectifs = CompteCollectifTiers::pourLaSociete($this->company->id, (int) ($this->company->account_digits ?: 8));

        $liens = $aCreer = $vus = $suites = [];
        foreach ($lignes as [$brut, $nom, $type, $collectif]) {
            $code = self::code($brut);
            if ($code === '' || isset($vus[$code])) {
                continue;
            }
            $vus[$code] = true;
            $libelle = self::libelle($nom, 'TIERS ' . $code);
            $compte = self::code($collectif);
            $empreinte = self::empreinte($libelle, $compte);
            if (isset($connus[$code]) && $connus[$code]->empreinte === $empreinte) {
                $bilan['existants']++;
                continue;
            }

            $prefixe = isset(self::CATEGORIES[substr($compte, 0, 2)]) ? substr($compte, 0, 2) : (self::PREFIXE_DU_TYPE[$type] ?? '47');
            $compteId = $comptes[$compte] ?? $collectifs->trouver([$compte], self::CATEGORIES[$prefixe])?->id;

            if (isset($connus[$code])) {
                DB::table('plan_tiers')->where('id', $connus[$code]->cible_id)
                    ->update(array_filter(['intitule' => $libelle, 'compte_general' => $compteId]) + ['updated_at' => now()]);
                $liens[$code] = [(int) $connus[$code]->cible_id, $empreinte];
                $bilan['modifies']++;
                continue;
            }
            if (isset($parCode[$code])) {
                $liens[$code] = [$parCode[$code], $empreinte];
                $bilan['existants']++;
                continue;
            }

            // Un numéro déjà à la bonne forme est gardé ; sinon le suivant de sa catégorie.
            $numero = ctype_digit($code) ? str_pad($code, $longueur, '0', STR_PAD_RIGHT) : $code;
            if (strlen($numero) !== $longueur || !str_starts_with($numero, $prefixe) || ($numerique && !ctype_digit($numero)) || isset($pris[$numero])) {
                $base = $prefixe;
                if (!$numerique) {
                    $lettres = substr(strtoupper(preg_replace('/[^a-zA-Z]/', '', (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $libelle))), 0, 3);
                    $base .= $lettres !== '' ? $lettres : 'XXX';
                }
                do {
                    $suites[$base] = ($suites[$base] ?? 0) + 1;
                    $numero = $base . str_pad((string) $suites[$base], max(1, $longueur - strlen($base)), '0', STR_PAD_LEFT);
                } while (isset($pris[$numero]));
            }
            $pris[$numero] = true;
            $aCreer[$code] = [
                'numero_de_tiers' => $numero, 'intitule' => $libelle, 'type_de_tiers' => self::CATEGORIES[$prefixe],
                'compte_general' => $compteId, 'numero_original' => $code, 'user_id' => $this->userId,
                'company_id' => $this->company->id, 'created_at' => now(), 'updated_at' => now(),
            ];
            $liens[$code] = [0, $empreinte];
        }
        foreach (array_chunk($aCreer, 500) as $lot) {
            DB::table('plan_tiers')->insert($lot);
        }
        if ($aCreer) {
            $ids = PlanTiers::withoutGlobalScope(TenantScope::class)->where('company_id', $this->company->id)
                ->whereIn('numero_de_tiers', array_column($aCreer, 'numero_de_tiers'))->pluck('id', 'numero_de_tiers');
            foreach ($aCreer as $code => $t) {
                $liens[(string) $code][0] = (int) $ids[$t['numero_de_tiers']];
            }
            $bilan['crees'] = count($aCreer);
        }
        $this->retenir('tiers', $liens);

        return $bilan;
    }

    /** @param array<int, array{0: string, 1: string, 2: string, 3: string, 4: bool}> $lignes [code, intitulé, compte de trésorerie, type Sage, à-nouveaux] */
    public function journaux(array $lignes): array
    {
        $longueur = min(10, (int) ($this->company->journal_code_digits ?: 4));
        $regle = app(AdminConfigController::class);
        $bilan = ['crees' => 0, 'existants' => 0, 'modifies' => 0];

        $existants = DB::table('code_journals')->where('company_id', $this->company->id)->get(['id', 'code_journal', 'numero_original']);
        $pris = $parCode = [];
        foreach ($existants as $j) {
            $numero = self::code($j->code_journal);
            $origine = self::code($j->numero_original);
            $pris[$numero] = true;
            if ($origine !== '') {
                $parCode[$origine] = (int) $j->id;
            }
            if ($origine === '' || $origine === $numero) {
                $parCode[$numero] ??= (int) $j->id;
            }
        }
        $connus = $this->valides('journal', $existants->pluck('id')->all());
        $comptes = $this->correspondances('compte');
        $liens = $vus = [];

        foreach ($lignes as [$brut, $intitule, $compteSage, $typeSage, $aNouveaux]) {
            $code = self::code($brut);
            if ($code === '' || isset($vus[$code])) {
                continue;
            }
            $vus[$code] = true;
            $libelle = self::libelle($intitule, 'JOURNAL ' . $code);
            $compteSage = self::code($compteSage);
            $empreinte = self::empreinte($libelle, $compteSage);
            $compteId = $comptes[$compteSage] ?? null;

            if (isset($connus[$code])) {
                if ($connus[$code]->empreinte !== $empreinte) {
                    DB::table('code_journals')->where('id', $connus[$code]->cible_id)
                        ->update(array_filter(['intitule' => $libelle, 'compte_de_tresorerie' => $compteId]) + ['updated_at' => now()]);
                    $liens[$code] = [(int) $connus[$code]->cible_id, $empreinte];
                    $bilan['modifies']++;
                } else {
                    $bilan['existants']++;
                }
                continue;
            }
            if (isset($parCode[$code])) {
                $liens[$code] = [$parCode[$code], $empreinte];
                $bilan['existants']++;
                continue;
            }

            // « BQE-97 » donne BQ97 : le tiret tombe, les chiffres restent.
            $propre = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $code))) ?: 'JRN';
            $numero = self::libre((string) $regle->standardizeJournalCode($propre, $longueur), fn ($n) => isset($pris[$n]));
            $pris[$numero] = true;
            [$type, $poste] = self::typeDeJournal((string) $typeSage, $code, $libelle, $compteSage, (bool) $aNouveaux);

            // Sans les événements du modèle : les journaux saisis de chaque
            // exercice sont ouverts une seule fois, à la fin.
            $journal = CodeJournal::withoutEvents(fn () => CodeJournal::create([
                'company_id' => $this->company->id, 'user_id' => $this->userId, 'code_journal' => $numero,
                'intitule' => $libelle, 'type' => $type, 'poste_tresorerie' => $poste,
                'compte_de_tresorerie' => $compteId, 'traitement_analytique' => 0, 'numero_original' => $code,
            ]));
            $liens[$code] = [(int) $journal->id, $empreinte];
            $bilan['crees']++;
        }
        $this->retenir('journal', $liens);

        return $bilan;
    }

    /** @return array{0: string, 1: ?string} type et poste de trésorerie, dans les mots de ComptaFlow */
    private static function typeDeJournal(string $typeSage, string $code, string $libelle, string $compte, bool $aNouveaux): array
    {
        $texte = $code . ' ' . $libelle;
        if ($typeSage === 'Trésorerie' || str_starts_with($compte, '5')) {
            $poste = str_starts_with($compte, '57') || preg_match('/CAIS|CASH/', $texte) ? 'Caisse'
                : (str_starts_with($compte, '52') || preg_match('/BANQ|BANK|BQ|BNQ/', $texte) ? 'Banque' : 'Autre');

            return ['Trésorerie', $poste];
        }
        if ($aNouveaux) {
            return ['REPORT A NOUVEAU', null];
        }
        if ($typeSage === 'Achats' || $typeSage === 'Ventes') {
            return [$typeSage, null];
        }
        if ($typeSage === '' && preg_match('/ACH|FOURN/', $texte)) {
            return ['Achats', null];
        }
        if ($typeSage === '' && preg_match('/VEN|VTE|CLIENT/', $texte)) {
            return ['Ventes', null];
        }

        return ['Opérations Diverses', null];
    }

    /** @param array<int, array{0: int, 1: string, 2: string}> $lignes [n° de plan, code, intitulé] */
    public function sections(array $lignes): array
    {
        $bilan = ['crees' => 0, 'existants' => 0, 'modifies' => 0, 'axes' => 0];
        if (!$lignes) {
            return $bilan;
        }
        $axes = [];
        foreach (AxeAnalytique::where('company_id', $this->company->id)->get(['id', 'code', 'libelle']) as $axe) {
            $axes[SectionAnalytique::cleDeCorrespondance($axe->code)] = (int) $axe->id;
        }
        $existantes = [];
        foreach (SectionAnalytique::where('company_id', $this->company->id)->get(['id', 'axe_id', 'code']) as $s) {
            $existantes[$s->axe_id][SectionAnalytique::cleDeCorrespondance($s->code)] = (int) $s->id;
        }
        $ids = $existantes ? array_merge(...array_map('array_values', array_values($existantes))) : [];
        $connues = $this->valides('section', $ids);
        $liens = [];

        foreach ($lignes as [$plan, $code, $intitule]) {
            $code = trim((string) $code);
            $cle = (int) $plan . '|' . self::code($code);
            $libelle = mb_substr(trim((string) $intitule) ?: $code, 0, 255);
            $empreinte = self::empreinte($libelle);
            if (isset($connues[$cle])) {
                if ($connues[$cle]->empreinte !== $empreinte) {
                    SectionAnalytique::whereKey($connues[$cle]->cible_id)->update(['libelle' => $libelle]);
                    $liens[$cle] = [(int) $connues[$cle]->cible_id, $empreinte];
                    $bilan['modifies']++;
                } else {
                    $bilan['existants']++;
                }
                continue;
            }
            // Le plan n° 2 de Sage est l'axe de code 2 (même règle que l'import du plan analytique).
            $cleAxe = SectionAnalytique::cleDeCorrespondance((string) (int) $plan);
            if (!isset($axes[$cleAxe])) {
                $axes[$cleAxe] = (int) AxeAnalytique::create([
                    'code' => (string) (int) $plan, 'libelle' => 'Plan analytique ' . (int) $plan,
                    'type' => 'divers', 'company_id' => $this->company->id,
                ])->id;
                $bilan['axes']++;
            }
            $cleSection = SectionAnalytique::cleDeCorrespondance($code);
            $id = $existantes[$axes[$cleAxe]][$cleSection] ?? null;
            if ($id) {
                $bilan['existants']++;
            } else {
                $id = (int) SectionAnalytique::create([
                    'axe_id' => $axes[$cleAxe], 'code' => $code, 'libelle' => $libelle, 'company_id' => $this->company->id,
                ])->id;
                $existantes[$axes[$cleAxe]][$cleSection] = $id;
                $bilan['crees']++;
            }
            $liens[$cle] = [$id, $empreinte];
        }
        $this->retenir('section', $liens);

        return $bilan;
    }
}
