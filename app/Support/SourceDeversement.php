<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * L'identité de l'application qui déverse dans un dossier — et l'espace de
 * clés qui lui appartient.
 *
 * ── Pourquoi cette classe ────────────────────────────────────────────────────
 *
 * Un dossier COMPTAFLOW peut désormais recevoir les écritures de plusieurs
 * applications à la fois (SELFLOW, GESTION-DE-SITES, RH-FLOW, applications
 * COMPTA-APK). COMPTAFLOW ne trie pas les sources : il range ce qu'on lui
 * envoie. Il faut donc que deux sources ne puissent **jamais** désigner la
 * même ligne ni la même opération.
 *
 * Les deux applications numérotent leurs lignes et leurs opérations chacune de
 * son côté : `L12` chez GESTION-DE-SITES et `L12` chez RH-FLOW sont deux
 * lignes différentes. Avant ce lot, seule la clé de ligne était préfixée ;
 * l'opération (`operation_selflow`) était rangée telle quelle, si bien que
 * l'`OP7` d'une source pouvait reprendre le numéro de saisie de l'`OP7` d'une
 * autre — deux pièces fusionnées sous un seul numéro, déséquilibrées toutes
 * les deux (écart relevé le 25/11).
 *
 * Chaque source reçoit donc un **espace** : un préfixe tiré de la source et de
 * son identifiant d'entreprise, posé sur la clé de ligne *et* sur la clé
 * d'opération. Les espaces sont construits pour qu'aucun ne soit le début
 * d'un autre :
 *
 * | Source | Espace |
 * |---|---|
 * | SELFLOW | `SELFLOW-{selflow_company_id}-` |
 * | GESTION-DE-SITES (clé ou Bearer) | `GESTION-DE-SITES-{gestionsites_company_id}-` |
 * | Autre application COMPTA-APK | `{CODE}.{partner_company_id}-` |
 *
 * Le point des applications COMPTA-APK n'est pas décoratif : un code est un
 * slug (lettres, chiffres, tirets), il ne contient jamais de point. Sans lui,
 * `rh-flow` d'entreprise `2-7` et `rh-flow-2` d'entreprise `7` donneraient le
 * même préfixe `RH-FLOW-2-7-`.
 */
final class SourceDeversement
{
    /** Valeurs de `integration_origine` des deux liaisons historiques. */
    public const SELFLOW = 'SELFLOW';
    public const GESTION_DE_SITES = 'GESTION_DE_SITES';

    /** Largeur des colonnes `cle_selflow` et `operation_selflow`. */
    public const LONGUEUR_MAX = 64;

    private function __construct(
        /** `SELFLOW`, `GESTION_DE_SITES` ou le code COMPTA-APK en majuscules. */
        public readonly string $origine,
        /** Le préfixe complet, séparateur final compris. */
        public readonly string $espace,
        /** Le début commun à toutes les entreprises de cette source. */
        private readonly string $racine,
    ) {}

    /**
     * L'origine reconnue d'un code d'application du registre.
     *
     * Le registre attribue ses codes par slug, suffixés quand le nom est déjà
     * pris : GESTION-DE-SITES enregistré deux fois devient `gestion-de-sites`
     * puis `gestion-de-sites-2`. `strtoupper()` donnait `GESTION-DE-SITES-2`,
     * qu'aucun contrôle ne reconnaissait : le parcours GESTION-DE-SITES
     * refusait alors l'application même qui l'appelait.
     */
    public static function origineDuCode(?string $code): string
    {
        $code = strtolower(trim((string) $code));

        if ($code === 'selflow') {
            return self::SELFLOW;
        }

        if (self::estGestionDeSites($code)) {
            return self::GESTION_DE_SITES;
        }

        return strtoupper($code);
    }

    /** `gestion-de-sites`, `gestion-de-sites-2`, `gestionsites`… */
    public static function estGestionDeSites(?string $code): bool
    {
        $code = strtolower(trim((string) $code));

        return (bool) preg_match('/^(gestion-de-sites|gestion-des-sites|gestionsites)(-\d+)?$/', $code);
    }

    /**
     * Les applications GESTION-DE-SITES du registre, s'il existe.
     *
     * Le registre est une migration récente : un serveur où elle n'est pas
     * encore jouée doit continuer de servir les liaisons par clé plutôt que de
     * tomber en erreur 500 (leçon de l'erreur 1054 du 22/10/2026).
     */
    public static function applicationsGestionDeSites(): \Illuminate\Support\Collection
    {
        if (!self::registrePresent()) {
            return collect();
        }

        return DB::table('integration_applications')
            ->where(function ($q) {
                $q->where('code', 'gestion-de-sites')
                    ->orWhere('code', 'like', 'gestion-de-sites-%')
                    ->orWhere('code', 'like', 'gestion-des-sites%')
                    ->orWhere('code', 'like', 'gestionsites%');
            })
            ->get()
            ->filter(fn ($app) => self::estGestionDeSites($app->code))
            ->values();
    }

    /**
     * Une requête de schéma par appel authentifié : c'est le prix d'une
     * liaison qui ne tombe pas sur un serveur où la migration du registre
     * n'est pas encore jouée. Pas de mémoire statique : elle survivrait d'une
     * épreuve à l'autre, et un processus de file la garderait après la
     * migration.
     */
    public static function registrePresent(): bool
    {
        return Schema::hasTable('integration_applications')
            && Schema::hasTable('integration_application_companies');
    }

    /**
     * La source d'une requête authentifiée par `integration.auth`.
     *
     * L'identifiant vient de la liaison enregistrée, **jamais du corps** :
     * laisser l'appelant choisir son espace lui permettrait d'écrire dans celui
     * d'une autre source.
     */
    public static function deLaRequete(Request $request, Company $company): self
    {
        $origine = (string) $request->attributes->get('integration_origine', self::SELFLOW);
        $appId = $request->attributes->get('integration_application_id');

        $partenaire = null;
        $code = null;
        if ($appId && self::registrePresent()) {
            $partenaire = DB::table('integration_application_companies')
                ->where('integration_application_id', $appId)
                ->where('company_id', $company->id)
                ->value('partner_company_id');
            $code = DB::table('integration_applications')->where('id', $appId)->value('code');
        }

        if ($origine === self::SELFLOW) {
            $id = $company->selflow_company_id ?? $partenaire ?? $company->id;

            return new self(self::SELFLOW, 'SELFLOW-' . $id . '-', 'SELFLOW-');
        }

        if ($origine === self::GESTION_DE_SITES) {
            $id = $company->gestionsites_company_id ?? $partenaire ?? $company->id;

            return new self(self::GESTION_DE_SITES, 'GESTION-DE-SITES-' . $id . '-', 'GESTION-DE-SITES-');
        }

        $libelle = strtoupper((string) ($code ?: $origine));
        $id = ($partenaire !== null && $partenaire !== '') ? $partenaire : $company->id;

        return new self($origine, $libelle . '.' . $id . '-', $libelle . '.');
    }

    /**
     * La clé d'une ligne ou d'une opération, rangée dans l'espace de la source.
     *
     * - une clé qui porte déjà le nom de la source est gardée telle quelle —
     *   SELFLOW envoie `SELFLOW-{entreprise}-{ligne}` depuis l'origine, et ses
     *   lignes déjà reçues doivent rester reconnues ;
     * - toute autre clé reçoit le préfixe complet, source et identifiant ;
     * - une clé trop longue pour la colonne est refusée plutôt que tronquée :
     *   tronquée, deux clés distinctes pourraient n'en faire plus qu'une.
     *
     * @return array{0: ?string, 1: ?string} [clé, motif du refus]
     */
    public function cle(?string $brute): array
    {
        $brute = trim((string) $brute);

        if ($brute === '') {
            return [null, null];
        }

        // Une clé qui porte déjà le nom de sa source est gardée telle quelle,
        // comme elle l'a toujours été : la reprefixer ferait manquer
        // l'idempotence sur toutes les lignes déjà reçues, et le rejeu
        // dupliquerait la comptabilité. Elle ne peut pas heurter une autre
        // source — la racine lui est propre — ni une autre entreprise de la
        // même source : un dossier n'en accepte qu'une par source.
        $cle = str_starts_with($brute, $this->racine) ? $brute : $this->espace . $brute;

        if (mb_strlen($cle) > self::LONGUEUR_MAX) {
            return [null, sprintf(
                'la clé « %s » dépasse %d caractères une fois préfixée par sa source',
                $cle, self::LONGUEUR_MAX
            )];
        }

        return [$cle, null];
    }

    /**
     * Motif LIKE des clés de cette source — sur la racine, qui suffit à la
     * distinguer des autres sources et couvre les clés gardées telles quelles.
     */
    public function motif(): string
    {
        return addcslashes($this->racine, '%_\\') . '%';
    }

    /**
     * Le nombre de sources qui déversent actuellement dans ce dossier.
     *
     * Sert à savoir si une donnée partagée (une fiche de tiers) n'appartient
     * qu'à une seule source, ou si la réécrire toucherait aussi les autres.
     */
    public static function sourcesActives(Company $company): int
    {
        $sources = 0;

        if ($company->selflow_company_id && !$company->selflow_sync_key_revoked_at) {
            $sources++;
        }

        if ($company->gestionsites_company_id && !$company->gestionsites_sync_key_revoked_at) {
            $sources++;
        }

        if (self::registrePresent()) {
            $sources += DB::table('integration_application_companies as l')
                ->join('integration_applications as a', 'a.id', '=', 'l.integration_application_id')
                ->where('l.company_id', $company->id)
                ->where('l.status', 'active')
                ->where('a.status', 'active')
                ->pluck('a.code')
                ->reject(fn ($code) => $code === 'selflow' || self::estGestionDeSites($code))
                ->count();
        }

        return $sources;
    }
}
