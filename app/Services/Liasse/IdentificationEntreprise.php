<?php

namespace App\Services\Liasse;

use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Identification fiscale de l'entreprise, en un seul endroit.
 *
 * Les champs qui existent déjà sur `companies` (NCC, RCCM, téléphone, ville…)
 * y restent : on les lit et on les écrit là. Les autres sont rangés dans
 * `company_identifications.donnees` (JSON). La liasse fiscale et la page des
 * paramètres de l'entreprise passent toutes deux par ce service : rien n'est
 * saisi deux fois.
 */
class IdentificationEntreprise
{
    /** Codes forme juridique (note 36). */
    public const FORMES = [
        '00' => 'Société Anonyme (SA) à participation publique',
        '01' => 'Société Anonyme (SA)',
        '02' => 'Société par Actions Simplifiée (SAS)',
        '03' => 'Société à Responsabilité Limitée (SARL)',
        '04' => 'Société en Commandite Simple (SCS)',
        '05' => 'Société en Nom Collectif (SNC)',
        '06' => 'Société en Participation (SP)',
        '07' => 'Groupement d\'Intérêt Economique (GIE)',
        '08' => 'Association',
        '09' => 'Autre forme juridique (à préciser)',
    ];

    /** Codes régime fiscal (note 36) : 1 et 2 → Système normal, 3 et 4 → Système minimal de trésorerie. */
    public const REGIMES = [
        '1' => 'Réel normal',
        '2' => 'Réel simplifié',
        '3' => 'Synthétique',
        '4' => 'Forfait',
    ];

    public const CONTROLES = [
        'Entité sous contrôle public',
        'Entité sous contrôle privé national',
        'Entité sous contrôle privé étranger',
    ];

    /**
     * Champs simples : clé => [libellé, colonne de `companies` ou null, groupe].
     * Les groupes servent à présenter le formulaire.
     */
    public const CHAMPS = [
        'sigle' => ['Sigle usuel', null, 'Entité'],
        'ncc' => ['N° de compte contribuable (NCC)', 'ncc', 'Entité'],
        'ntd' => ['N° de télédéclarant (NTD)', null, 'Entité'],
        'centre_depot' => ['Centre des impôts de rattachement (centre de dépôt)', 'rattachement_dgi', 'Entité'],
        'forme_juridique' => ['Forme juridique (code)', null, 'Entité'],
        'regime_fiscal' => ['Régime fiscal (code)', null, 'Entité'],
        'pays_siege' => ['Code pays du siège social', null, 'Entité'],
        'capital' => ['Capital social', 'social_capital', 'Entité'],
        'valeur_nominale' => ['Valeur nominale des actions ou parts', null, 'Entité'],
        'greffe' => ['Greffe', null, 'Registres'],
        'rccm' => ['N° registre du commerce (RCCM)', 'rccm', 'Registres'],
        'idu' => ['N° répertoire des entités (IDU)', 'idu', 'Registres'],
        'cnps' => ['N° de caisse sociale (CNPS)', 'cnps', 'Registres'],
        'code_importateur' => ['N° code importateur', null, 'Registres'],
        'code_activite' => ['Code activité principale (CIAP)', null, 'Activité'],
        'activite' => ['Désignation précise de l\'activité principale', 'activity', 'Activité'],
        'capacite' => ['% capacité de production utile', null, 'Activité'],
        'nb_etab_pays' => ['Nombre d\'établissements dans le pays', null, 'Activité'],
        'nb_etab_hors' => ['Nombre d\'établissements hors du pays (comptabilité distincte)', null, 'Activité'],
        'premiere_annee' => ['Première année d\'exercice dans le pays', null, 'Activité'],
        'type_controle' => ['Contrôle de l\'entité', null, 'Activité'],
        'telephone' => ['N° de téléphone', 'phone_number', 'Coordonnées'],
        'email' => ['Adresse e-mail', 'email_adresse', 'Coordonnées'],
        'bp_code' => ['Code boîte postale', null, 'Coordonnées'],
        'boite_postale' => ['Boîte postale', 'code_postal', 'Coordonnées'],
        'ville' => ['Ville', 'city', 'Coordonnées'],
        'commune' => ['Commune', 'commune', 'Coordonnées'],
        'adresse' => ['Adresse géographique complète', 'adresse', 'Coordonnées'],
        'contact' => ['Personne à contacter (nom, adresse, téléphone, e-mail, qualité)', null, 'Intervenants'],
        'etablissement_etats' => ['Salarié ou professionnel comptable ayant établi les états financiers', null, 'Intervenants'],
        'expert_visa' => ['Expert-comptable ayant délivré l\'attestation de visa', 'expert_comptable_nom', 'Intervenants'],
        'expert_cac' => ['Commissaire aux comptes (attestation d\'exécution de mission)', null, 'Intervenants'],
        'signataire' => ['Nom du signataire des états financiers', null, 'Intervenants'],
        'qualite_signataire' => ['Qualité du signataire', null, 'Intervenants'],
    ];

    /** Listes : clé => colonnes. */
    public const LISTES = [
        'banques' => ['banque' => 'Banque', 'compte' => 'Numéro de compte'],
        'dirigeants' => ['nom' => 'Nom et prénoms', 'nationalite' => 'Nationalité', 'autre_nationalite' => 'Autres nationalités', 'qualite' => 'Qualité', 'nif' => 'N° d\'identification fiscale', 'adresse' => 'Adresse'],
        'conseil' => ['nom' => 'Nom et prénoms', 'structure' => 'Structure représentée', 'qualite' => 'Qualité', 'adresse' => 'Adresse'],
        'associes' => ['nom' => 'Nom et prénoms ou raison sociale', 'ncc' => 'N° de compte contribuable', 'nationalite' => 'Nationalité', 'autre_nationalite' => 'Autre nationalité', 'pays' => 'Pays de résidence', 'nature' => 'Nature des actions ou parts', 'nombre' => 'Nombre'],
    ];

    /** Lignes au-delà d'une page (11 dirigeants, 10 associés…) : imprimées sur des pages de suite de la liasse. */
    public const MAX_LIGNES = ['banques' => 11, 'dirigeants' => 60, 'conseil' => 60, 'associes' => 100];

    public static function disponible(): bool
    {
        return Schema::hasTable('company_identifications');
    }

    private function json(int $companyId): array
    {
        if (!self::disponible()) {
            return [];
        }
        $brut = DB::table('company_identifications')->where('company_id', $companyId)->value('donnees');
        $d = $brut ? json_decode($brut, true) : [];

        return is_array($d) ? $d : [];
    }

    /** Toutes les données d'identification de l'entreprise (champs simples + listes). */
    public function lire(Company $e): array
    {
        $j = $this->json((int) $e->id);
        $out = [];
        foreach (self::CHAMPS as $cle => [, $colonne]) {
            $v = $colonne ? $e->{$colonne} : ($j[$cle] ?? null);
            $out[$cle] = is_string($v) ? trim($v) : $v;
        }
        // Repli sur les colonnes historiques.
        $out['ncc'] = $out['ncc'] ?: $e->compte_contribuable;
        $out['adresse'] = $out['adresse'] ?: trim(implode(', ', array_filter([$e->siege_social, $e->quartier, $e->commune])));
        $out['forme_juridique'] = $out['forme_juridique'] ?: self::codeForme($e->juridique_form);
        $out['regime_fiscal'] = $out['regime_fiscal'] ?: self::codeRegime($e->regime);
        $out['pays_siege'] = $out['pays_siege'] ?: '03';
        foreach (self::LISTES as $cle => $cols) {
            $lignes = array_values(array_filter((array) ($j[$cle] ?? []), fn ($l) => is_array($l) && implode('', array_map('strval', $l)) !== ''));
            $out[$cle] = $lignes;
        }

        return $out;
    }

    /** Enregistre (champs simples et listes) ; seuls les champs présents dans $data sont modifiés. */
    public function enregistrer(Company $e, array $data): void
    {
        $j = $this->json((int) $e->id);
        $colonnes = [];
        foreach (self::CHAMPS as $cle => [, $colonne]) {
            if (!array_key_exists($cle, $data)) {
                continue;
            }
            $v = is_string($data[$cle]) ? mb_substr(trim($data[$cle]), 0, 500) : null;
            $v = $v === '' ? null : $v;
            if ($colonne) {
                if ($colonne === 'social_capital' && $v !== null) {
                    $v = (float) str_replace([' ', "\u{00a0}", ','], ['', '', '.'], $v);
                }
                $colonnes[$colonne] = $v;
            } else {
                $j[$cle] = $v;
            }
        }
        // Les codes forme / régime alimentent aussi les libellés historiques de la fiche entreprise.
        if (array_key_exists('forme_juridique', $data) && isset(self::FORMES[$data['forme_juridique']])) {
            if (preg_match('/\(([A-Z]+)\)/', self::FORMES[$data['forme_juridique']], $m)) {
                $colonnes['juridique_form'] = $m[1];
            }
        }
        if (array_key_exists('regime_fiscal', $data) && isset(self::REGIMES[$data['regime_fiscal']])) {
            $colonnes['regime'] = self::REGIMES[$data['regime_fiscal']];
        }
        foreach (self::LISTES as $cle => $cols) {
            if (!array_key_exists($cle, $data) || !is_array($data[$cle])) {
                continue;
            }
            $lignes = [];
            foreach (array_slice(array_values($data[$cle]), 0, self::MAX_LIGNES[$cle]) as $l) {
                if (!is_array($l)) {
                    continue;
                }
                $ligne = [];
                foreach ($cols as $c => $lib) {
                    $ligne[$c] = mb_substr(trim((string) ($l[$c] ?? '')), 0, 255);
                }
                if (implode('', $ligne) !== '') {
                    $lignes[] = $ligne;
                }
            }
            $j[$cle] = $lignes;
        }

        // Une colonne pas encore créée sur ce serveur (migration en attente) n'est pas écrite.
        $colonnes = array_filter($colonnes, fn ($c) => self::colonne($c), ARRAY_FILTER_USE_KEY);
        if ($colonnes) {
            $e->forceFill($colonnes)->save();
        }
        if (self::disponible()) {
            DB::table('company_identifications')->updateOrInsert(
                ['company_id' => $e->id],
                ['donnees' => json_encode($j, JSON_UNESCAPED_UNICODE), 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    private static array $colonnes = [];

    private static function colonne(string $c): bool
    {
        return self::$colonnes[$c] ??= Schema::hasColumn('companies', $c);
    }

    public static function codeForme(?string $texte): string
    {
        $t = mb_strtoupper(trim((string) $texte));
        if ($t === '') {
            return '';
        }
        if (isset(self::FORMES[$t])) {
            return $t;
        }
        foreach (['SAS' => '02', 'SARL' => '03', 'SCS' => '04', 'SNC' => '05', 'GIE' => '07', 'ASSOCIATION' => '08', 'SA' => '01', 'SP' => '06'] as $abr => $code) {
            if (preg_match('/\b' . $abr . '\b/u', $t)) {
                return $code;
            }
        }

        return '09';
    }

    public static function codeRegime(?string $texte): string
    {
        $t = mb_strtolower(trim((string) $texte));
        if ($t === '') {
            return '';
        }
        if (isset(self::REGIMES[$t])) {
            return $t;
        }

        return match (true) {
            str_contains($t, 'simplifi') || $t === 'rsi' => '2',
            str_contains($t, 'synth') || str_contains($t, 'minimal') || str_contains($t, 'smt') || str_contains($t, 'micro') || str_contains($t, 'entreprenant') => '3',
            str_contains($t, 'forfait') => '4',
            str_contains($t, 'normal') || $t === 'rni' || str_contains($t, 'réel') || str_contains($t, 'reel') => '1',
            default => '',
        };
    }

    /** Régime de la liasse décidé par le régime fiscal de l'entreprise : sn, smt, ou null s'il n'est pas renseigné. */
    public function regimeLiasse(Company $e): ?string
    {
        $code = $this->lire($e)['regime_fiscal'];

        return match ($code) {
            '1', '2' => 'sn',
            '3', '4' => 'smt',
            default => null,
        };
    }
}
