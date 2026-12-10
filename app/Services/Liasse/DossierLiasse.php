<?php

namespace App\Services\Liasse;

use App\Models\Company;
use App\Models\ExerciceComptable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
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

    /** Champs d'identification saisis une fois par exercice. */
    public const CHAMPS_IDENT = [
        'sigle' => 'Sigle usuel',
        'ntd' => 'N° de télédéclarant (NTD)',
        'centre_depot' => 'Centre de dépôt',
        'code_activite' => 'Code activité principale',
        'designation_activite' => 'Désignation de l\'activité',
        'forme_juridique' => 'Code forme juridique',
        'regime_fiscal' => 'Code régime fiscal',
        'boite_postale' => 'Boîte postale',
        'signataire' => 'Nom du signataire',
        'qualite_signataire' => 'Qualité du signataire',
        'nb_exemplaires' => 'Nombre d\'exemplaires',
    ];

    public function __construct(private LiasseSyscohada $liasse) {}

    /** Définition des pages par régime : code, titre, cadre (code imprimé en haut à droite), vue. */
    public static function pages(string $regime): array
    {
        $systeme = $regime === 'smt' ? 'SYSTÈME MINIMAL DE TRÉSORERIE' : 'SYSTÈME NORMAL';
        $communDebut = [
            ['code' => 'COUVERTURE', 'titre' => 'Couverture', 'cadre' => null, 'vue' => 'couverture', 'numero' => false],
            ['code' => 'GARDE', 'titre' => 'Page de garde', 'cadre' => null, 'vue' => 'garde', 'numero' => false],
            ['code' => 'FICHE_R1', 'titre' => 'Fiche R1 — Identification', 'cadre' => ['FICHE R1', $systeme], 'vue' => 'fiche_r1'],
        ];
        $communFin = [
            ['code' => 'ETAT_COMP_1', 'titre' => 'État complémentaire n°1 — Détail des charges', 'cadre' => ['ÉTAT COMPLÉMENTAIRE N°1', $systeme], 'vue' => 'etat_comp_1'],
            ['code' => 'NOTES_DGI', 'titre' => 'Notes DGI — États supplémentaires', 'cadre' => ['NOTES DGI - INS', $systeme], 'vue' => 'notes_dgi'],
            ['code' => 'GARDE_301', 'titre' => 'Intercalaire État 301', 'cadre' => null, 'vue' => 'intercalaire', 'annexe' => '301'],
            ['code' => 'ETAT_301', 'titre' => 'État 301 (fichier déposé)', 'cadre' => null, 'vue' => null, 'annexe' => '301', 'fichier' => true],
            ['code' => 'GARDE_302', 'titre' => 'Intercalaire État 302', 'cadre' => null, 'vue' => 'intercalaire', 'annexe' => '302'],
            ['code' => 'ETAT_302', 'titre' => 'État 302 (fichier déposé)', 'cadre' => null, 'vue' => null, 'annexe' => '302', 'fichier' => true],
        ];

        if ($regime === 'smt') {
            $etats = [
                ['code' => 'SMT_BILAN', 'titre' => 'Bilan (page 1/1)', 'cadre' => ['BILAN', $systeme, 'PAGE 1/1'], 'vue' => 'smt_bilan'],
                ['code' => 'SMT_ACTIF', 'titre' => 'Bilan — Actif (page 1/2)', 'cadre' => ['BILAN', $systeme, 'PAGE 1/2'], 'vue' => 'smt_actif'],
                ['code' => 'SMT_PASSIF', 'titre' => 'Bilan — Passif (page 2/2)', 'cadre' => ['BILAN', $systeme, 'PAGE 2/2'], 'vue' => 'smt_passif'],
                ['code' => 'SMT_RESULTAT', 'titre' => 'Compte de résultat', 'cadre' => ['COMPTE DE RÉSULTAT', $systeme, 'PAGE 1/1'], 'vue' => 'smt_resultat'],
                ['code' => 'FICHE_R4', 'titre' => 'Fiche R4 — Récapitulatif des notes', 'cadre' => ['FICHE R4', $systeme], 'vue' => 'fiche_r4'],
                ['code' => 'SMT_NOTE_7', 'titre' => 'Note 7 — Journal de trésorerie', 'cadre' => ['NOTE 7', $systeme], 'vue' => 'smt_note_7'],
            ];
        } else {
            $etats = [
                ['code' => 'BILAN', 'titre' => 'Bilan (page 1/1)', 'cadre' => ['BILAN', $systeme, 'PAGE 1/1'], 'vue' => 'bilan'],
                ['code' => 'BILAN_ACTIF', 'titre' => 'Bilan — Actif (page 1/2)', 'cadre' => ['BILAN', $systeme, 'PAGE 1/2'], 'vue' => 'bilan_actif'],
                ['code' => 'BILAN_PASSIF', 'titre' => 'Bilan — Passif (page 2/2)', 'cadre' => ['BILAN', $systeme, 'PAGE 2/2'], 'vue' => 'bilan_passif'],
                ['code' => 'RESULTAT', 'titre' => 'Compte de résultat', 'cadre' => ['COMPTE DE RÉSULTAT', $systeme, 'PAGE 1/1'], 'vue' => 'resultat'],
                ['code' => 'FICHE_R4', 'titre' => 'Fiche R4 — Récapitulatif des notes', 'cadre' => ['FICHE R4', $systeme], 'vue' => 'fiche_r4'],
                ['code' => 'TFT', 'titre' => 'Tableau des flux de trésorerie', 'cadre' => ['TFT', $systeme, 'PAGE 1/1'], 'vue' => 'tft'],
            ];
        }

        return array_map(fn ($p) => $p + ['numero' => true, 'annexe' => null, 'fichier' => false], array_merge($communDebut, $etats, $communFin));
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
        $precedent = ExerciceComptable::where('company_id', $companyId)
            ->where('id', '!=', $exercice->id)
            ->whereDate('date_fin', '<', $exercice->date_debut)
            ->orderByDesc('date_fin')->first();

        $balance = $this->liasse->balance($exercice, $companyId);
        $balanceN1 = $precedent ? $this->liasse->balance($precedent, $companyId) : null;

        $bilan = $this->liasse->bilan($exercice, $companyId, $balance);
        $bilanN1 = $precedent ? $this->liasse->bilan($precedent, $companyId, $balanceN1) : null;
        $cr = $this->liasse->compteResultatDepuisBalance($balance);
        $crN1 = $balanceN1 !== null ? $this->liasse->compteResultatDepuisBalance($balanceN1) : null;

        $saisiesTft = $this->lire($companyId, $exercice->id, self::PAGE_TFT);
        $tft = $this->liasse->tft($exercice, $companyId, $bilan, $bilanN1, $cr, $saisiesTft);

        $smt = $smtN1 = null;
        if ($regime === 'smt') {
            $smt = $this->liasse->smt($exercice, $companyId, $bilan, $bilanN1, $balance, $balanceN1);
            $smtN1 = $precedent ? $this->liasse->smt($precedent, $companyId, $bilanN1, null, $balanceN1) : null;
        }

        $annexes = $this->annexes($companyId, $exercice->id);
        $ident = $this->identification($entreprise, $exercice);

        // Pages, numérotation (les annexes absentes sont sautées).
        $pages = [];
        $numero = 0;
        foreach (self::pages($regime) as $p) {
            $p['inclus'] = !$p['annexe'] || $annexes[$p['annexe']] !== null;
            $p['pages_fichier'] = $p['fichier'] && $annexes[$p['annexe']] ? (int) $annexes[$p['annexe']]['pages'] : 0;
            if ($p['inclus'] && $p['numero']) {
                $p['numero_imprime'] = $numero + 1;
                $numero += $p['fichier'] ? max(1, $p['pages_fichier']) : 1;
            } else {
                $p['numero_imprime'] = null;
            }
            $pages[] = $p;
        }

        return [
            'regime' => $regime,
            'systeme' => $regime === 'smt' ? 'SYSTÈME MINIMAL DE TRÉSORERIE' : 'SYSTÈME NORMAL',
            'entreprise' => $entreprise,
            'exercice' => $exercice,
            'precedent' => $precedent,
            'ident' => $ident,
            'balance' => $balance,
            'bilan' => $bilan,
            'bilanN1' => $bilanN1,
            'cr' => $cr,
            'crN1' => $crN1,
            'tft' => $tft,
            'smt' => $smt,
            'smtN1' => $smtN1,
            'charges' => $this->liasse->detailCharges($cr, $crN1),
            'annexes' => $annexes,
            'pages' => $pages,
            'nbPages' => $numero + 2,
            'r4' => $this->ficheR4($regime, $bilan, $cr, $tft),
        ];
    }

    public function identification(Company $e, ExerciceComptable $ex): array
    {
        $s = $this->lire((int) $e->id, (int) $ex->id, self::PAGE_IDENT);
        $debut = Carbon::parse($ex->date_debut);
        $fin = Carbon::parse($ex->date_fin);

        return [
            'denomination' => $e->company_name,
            'adresse' => trim(implode(', ', array_filter([$e->adresse ?: $e->siege_social, $e->commune, $e->quartier, $e->city]))),
            'sigle' => $s['sigle'] ?? '',
            'ncc' => $e->ncc ?: $e->compte_contribuable,
            'ntd' => $s['ntd'] ?? '',
            'rccm' => $e->rccm,
            'cnps' => $e->cnps,
            'telephone' => $e->phone_number,
            'email' => $e->email_adresse,
            'ville' => $e->city,
            'activite' => ($s['designation_activite'] ?? '') ?: $e->activity,
            'code_activite' => $s['code_activite'] ?? '',
            'forme_juridique' => ($s['forme_juridique'] ?? '') ?: $e->juridique_form,
            'regime_fiscal' => ($s['regime_fiscal'] ?? '') ?: $e->regime,
            'centre_depot' => ($s['centre_depot'] ?? '') ?: $e->rattachement_dgi,
            'boite_postale' => ($s['boite_postale'] ?? '') ?: $e->code_postal,
            'signataire' => $s['signataire'] ?? '',
            'qualite_signataire' => $s['qualite_signataire'] ?? '',
            'nb_exemplaires' => $s['nb_exemplaires'] ?? '',
            'capital' => $e->social_capital,
            'debut' => $debut,
            'fin' => $fin,
            'duree' => (int) round($debut->floatDiffInMonths($fin->copy()->addDay())),
            'saisies' => $s,
        ];
    }

    /** Fiche R4 : A (applicable) quand la note porte des montants, N/A sinon. */
    private function ficheR4(string $regime, array $bilan, array $cr, array $tft): array
    {
        $a = $bilan['actif'];
        $p = $bilan['passif'];
        $nz = fn (...$v) => collect($v)->contains(fn ($x) => abs((float) $x) >= 0.5);
        $m = fn ($ref) => $cr[$ref]['montant'] ?? 0;

        if ($regime === 'smt') {
            return [
                ['1', 'Dettes garanties par des sûretés réelles', false],
                ['2', 'Informations obligatoires', true],
                ['3', 'Acquisition et suivi du matériel, du mobilier et autres immobilisations', $nz($a['AZ']['brut'])],
                ['4', 'État des stocks', $nz($a['BB']['net'])],
                ['5', 'État des créances et des dettes non échues', $nz($a['BG']['net'], $p['DP']['net'])],
                ['6', 'Emprunts et autres dettes financières', $nz($p['DA']['net'], $p['DB']['net'])],
                ['7', 'Journal de trésorerie', true],
                ['8', 'Journal de suivi des créances impayées', $nz($a['BI']['net'])],
                ['9', 'Journal de suivi des dettes à payer', $nz($p['DJ']['net'])],
                ['10', 'Matériel, mobilier et autres immobilisations (amortissements)', $nz($a['AZ']['amort'])],
                ['11', 'Notes supplémentaires', false],
                ['12', 'Table des codes', true],
            ];
        }

        return [
            ['1', 'Dettes garanties par des sûretés réelles et engagements financiers', false],
            ['2', 'Informations obligatoires', true],
            ['3A', 'Immobilisations brutes', $nz($a['AZ']['brut'])],
            ['3B', 'Biens pris en location acquisition', $nz($p['DB']['net'])],
            ['3C', 'Immobilisations (amortissements)', $nz($a['AD']['amort'], $a['AI']['amort'])],
            ['3D', 'Immobilisations : plus-values et moins-values de cession', $nz($m('TN'), $m('RO'))],
            ['3E', 'Informations sur les réévaluations', $nz($p['CE']['net'])],
            ['4', 'Immobilisations financières', $nz($a['AQ']['net'])],
            ['5', 'Actif circulant et dettes circulantes HAO', $nz($a['BA']['net'], $p['DH']['net'])],
            ['6', 'Stocks et encours', $nz($a['BB']['net'])],
            ['7', 'Clients', $nz($a['BI']['net'], $p['DI']['net'])],
            ['8', 'Autres créances', $nz($a['BJ']['net'])],
            ['9', 'Titres de placement', $nz($a['BQ']['net'])],
            ['10', 'Valeurs à encaisser', $nz($a['BR']['net'])],
            ['11', 'Disponibilités', $nz($a['BS']['net'])],
            ['12', 'Écarts de conversion et transferts de charges', $nz($a['BU']['net'], $p['DV']['net'], $m('TI'), $m('TM'))],
            ['13', 'Capital', $nz($p['CA']['net'])],
            ['14', 'Primes et réserves', $nz($p['CD']['net'], $p['CF']['net'], $p['CG']['net'], $p['CH']['net'])],
            ['15A', 'Subventions et provisions réglementées', $nz($p['CL']['net'], $p['CM']['net'])],
            ['16A', 'Dettes financières et ressources assimilées', $nz($p['DD']['net'])],
            ['17', 'Fournisseurs d\'exploitation', $nz($p['DJ']['net'], $a['BH']['net'])],
            ['18', 'Dettes fiscales et sociales', $nz($p['DK']['net'])],
            ['19', 'Autres dettes et provisions pour risques à court terme', $nz($p['DM']['net'], $p['DN']['net'])],
            ['20', 'Banques, crédit d\'escompte et de trésorerie', $nz($p['DT']['net'])],
            ['21', 'Chiffre d\'affaires et autres produits', $nz($m('XB'), $m('TH'))],
            ['22', 'Achats', $nz($m('RA'), $m('RC'), $m('RE'))],
            ['23', 'Transports', $nz($m('RG'))],
            ['24', 'Services extérieurs', $nz($m('RH'))],
            ['25', 'Impôts et taxes', $nz($m('RI'))],
            ['26', 'Autres charges', $nz($m('RJ'))],
            ['27A', 'Charges de personnel', $nz($m('RK'))],
            ['28', 'Dotations et charges pour provisions et dépréciations', $nz($m('RL'), $m('TJ'))],
            ['29', 'Charges et revenus financiers', $nz($m('RM'), $m('TK'))],
            ['30', 'Autres charges et produits HAO', $nz($m('RP'), $m('TO'), $m('RQ'))],
            ['31', 'Répartition du résultat et autres éléments caractéristiques des cinq derniers exercices', true],
            ['34', 'Fiche de synthèse des principaux indicateurs financiers', true],
            ['37', 'Détermination de l\'impôt sur le résultat', $nz($m('RS'))],
        ];
    }
}
