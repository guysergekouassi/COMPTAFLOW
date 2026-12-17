<?php

namespace App\Services\IA;

use App\Models\AiProviderCredential;
use App\Models\AiScanSetting;
use App\Models\IaEntreprise;
use App\Models\IaLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Point d'entrée unique de la configuration IA d'une entreprise.
 *
 * Le Super Admin enregistre les modèles (fournisseur, identifiant, clé chiffrée,
 * prix) puis lie chaque entreprise à l'un d'eux. Par défaut une entreprise n'a
 * PAS d'IA. Les méthodes sont statiques : elles s'appellent aussi bien
 * `ConfigurationIa::estActive($id)` que `app(ConfigurationIa::class)->estActive($id)`.
 */
class ConfigurationIa
{
    public const USAGES = [
        'chat' => 'Assistant / chat',
        'scan' => 'Scan unitaire',
        'scan_lot' => 'Scan par lot',
    ];

    /** Identifiant du dernier appel consigné (pour rattacher les corrections). */
    private static ?int $dernierId = null;

    /**
     * Consignes par défaut du code : la base, toujours envoyée. Les consignes
     * globales puis celles de l'entreprise s'y ajoutent.
     */
    public const CONSIGNES_PAR_DEFAUT = [
        'chat' => <<<'TXT'
Tu es un expert-comptable certifié SYSCOHADA révisé (Acte Uniforme OHADA 2017), spécialisé dans la comptabilité des entreprises d'Afrique de l'Ouest.
RÈGLES DE RÉPONSE :
- Réponds en français, de façon professionnelle et pédagogique.
- Pour les écritures comptables, utilise le format d'import ComptaFlow : JJMMAA;NumFact;Journal;RefPiece;Compte;Libellé;Débit;Crédit;Tiers;
- Si tu génères des écritures, vérifie toujours que Débit = Crédit.
- Explique ton raisonnement comptable quand c'est utile.
- Si des informations manquent, indique-le clairement plutôt que d'inventer des données.
TXT,
        'scan' => <<<'TXT'
CONSIGNES RELATIVES AUX DONNÉES (CRITIQUE) :
1. RÉFÉRENCE : Le champ "reference" DOIT être au format "FACT N°" suivi du numéro (ex: FACT N° 12345). Si aucun numéro n'est trouvé, mets "FACT N° - ".
2. LIBELLÉS (intitule) - FORMAT STRICT :
   - Pour les Factures/Charges : Préfixe "FACT N° {numéro}/" suivi du libellé OCR LITTÉRAL.
   - Pour les Règlements/Paiements : Préfixe "FACT N° {numéro}/RGLT/" suivi du libellé OCR LITTÉRAL.
   - Pour les Opérations Diverses (OD) : Préfixe "FACT N° {numéro}/OD/" suivi du libellé OCR LITTÉRAL.
   - Remplace "{numéro}" par le numéro réel de la facture trouvé dans le document.
   - LITTÉRALITÉ ABSOLUE : Le texte doit être EXACTEMENT celui écrit sur le document. NE PAS RÉSUMER. NE PAS INVENTER.
   - CASSE DU LIBELLÉ : Le libellé après le "/" doit être en **Sentence case** (Première lettre en majuscule, le reste en minuscule).
   - Ne mets PAS de code journal dans l'intitulé.
   - Exemple Charge : "FACT N° 1334/Achat de viande"
   - Exemple Règlement : "FACT N° 456/RGLT/Paiement facture"
   - Exemple OD : "FACT N° 789/OD/Salaire Axel"
3. PLUSIEURS LIGNES D'ÉCRITURE : Si le document comporte plusieurs lignes de dépenses/opérations distinctes, tu DOIS créer une ligne d'écriture pour chaque opération réelle avec son montant et son libellé LITTÉRAL respectif.
4. AUCUNE REFORMULATION : Si le document dit "Achat de consommables divers", utilise ce texte exact, ne résume pas en "Divers achats".
TXT,
    ];

    // ─── Activation et résolution ───────────────────────────────────────────

    /** Lien IA de l'entreprise (ou null si aucun). */
    public static function lien(int $companyId): ?IaEntreprise
    {
        if (!static::tablesPretes()) {
            return null;
        }

        return IaEntreprise::with('credential')->where('company_id', $companyId)->first();
    }

    /** L'IA est utilisable : activée pour l'entreprise ET modèle attribué disponible. */
    public static function estActive(int $companyId): bool
    {
        $lien = static::lien($companyId);

        return (bool) ($lien && $lien->actif && $lien->credential && $lien->credential->is_active);
    }

    /**
     * Modèle à utiliser pour l'entreprise, ou null si l'IA n'y est pas active.
     *
     * @return array{fournisseur:string,modele:string,libelle:string,cle:?string,credential_id:int,prix_entree:float,prix_sortie:float}|null
     */
    public static function pourEntreprise(int $companyId): ?array
    {
        $lien = static::lien($companyId);
        if (!$lien || !$lien->actif || !$lien->credential || !$lien->credential->is_active) {
            return null;
        }

        $credential = $lien->credential;
        try {
            $cle = $credential->api_key;
        } catch (\Throwable $e) {
            // Clé illisible (APP_KEY changée) : on ne divulgue rien, l'appel échouera proprement.
            Log::warning('Clé IA illisible', ['credential_id' => $credential->id]);
            $cle = null;
        }

        return [
            'fournisseur' => $credential->provider,
            'modele' => $credential->model,
            'libelle' => $credential->libelleAffiche(),
            'cle' => $cle !== '' ? $cle : null,
            'credential_id' => $credential->id,
            'prix_entree' => (float) $credential->prix_entree,
            'prix_sortie' => (float) $credential->prix_sortie,
        ];
    }

    /** Libellé du modèle pour l'entreprise courante (pied de page du chat). */
    public static function libelleCourant(?int $companyId = null): ?string
    {
        $companyId ??= static::entrepriseCourante();

        return $companyId ? (static::pourEntreprise($companyId)['libelle'] ?? null) : null;
    }

    /** Entreprise de la session, à défaut celle du compte. */
    public static function entrepriseCourante(): ?int
    {
        $id = session('current_company_id') ?: auth()->user()?->company_id;

        return $id ? (int) $id : null;
    }

    // ─── Consignes ──────────────────────────────────────────────────────────

    /** Consignes complètes : défaut du code + globales + entreprise. */
    public static function instructions(int $companyId, string $usage): string
    {
        $usage = array_key_exists($usage, static::USAGES) ? $usage : 'chat';
        $base = static::CONSIGNES_PAR_DEFAUT[$usage === 'scan_lot' ? 'scan' : $usage];

        $blocs = [trim($base)];
        $globales = static::consignesGlobales();
        if ($globales !== '') {
            $blocs[] = "CONSIGNES GÉNÉRALES DU CABINET (prioritaires sur les règles par défaut en cas de conflit) :\n".$globales;
        }
        $propres = trim((string) (static::lien($companyId)?->instructions ?? ''));
        if ($propres !== '') {
            $blocs[] = "CONSIGNES PROPRES À CETTE ENTREPRISE (prioritaires sur toutes les autres) :\n".$propres;
        }

        return implode("\n\n", $blocs);
    }

    public static function consignesGlobales(): string
    {
        if (!Schema::hasTable('ai_scan_settings') || !Schema::hasColumn('ai_scan_settings', 'instructions_globales')) {
            return '';
        }

        return trim((string) AiScanSetting::courant()->instructions_globales);
    }

    // ─── Quota ──────────────────────────────────────────────────────────────

    /**
     * Quota du mois en cours, ou null si aucun plafond n'est défini.
     *
     * @return array{type:string,libelle:string,limite:float,consomme:float,restant:float,pourcentage:float,atteint:bool,periode:string}|null
     */
    public static function quotaRestant(int $companyId): ?array
    {
        $lien = static::lien($companyId);
        if (!$lien || !$lien->quota_type || $lien->quota_mensuel === null || !isset(IaEntreprise::QUOTA_TYPES[$lien->quota_type])) {
            return null;
        }

        $debut = Carbon::now()->startOfMonth();
        $query = IaLog::where('company_id', $companyId)->where('created_at', '>=', $debut);

        $consomme = (float) match ($lien->quota_type) {
            'scans' => (clone $query)->whereIn('usage', ['scan', 'scan_lot'])->where('status', '!=', 'error')->count(),
            'tokens' => (clone $query)->selectRaw('COALESCE(SUM(COALESCE(prompt_tokens,0) + COALESCE(response_tokens,0)),0) as t')->value('t'),
            'montant' => (clone $query)->sum('cout'),
        };
        $limite = (float) $lien->quota_mensuel;

        return [
            'type' => $lien->quota_type,
            'libelle' => IaEntreprise::QUOTA_TYPES[$lien->quota_type],
            'limite' => $limite,
            'consomme' => round($consomme, 2),
            'restant' => round(max(0, $limite - $consomme), 2),
            'pourcentage' => $limite > 0 ? round(min(100, $consomme * 100 / $limite), 1) : 100.0,
            'atteint' => $consomme >= $limite,
            'periode' => $debut->format('Y-m'),
        ];
    }

    public static function quotaAtteint(int $companyId): bool
    {
        return (bool) (static::quotaRestant($companyId)['atteint'] ?? false);
    }

    // ─── Journal des appels ─────────────────────────────────────────────────

    /**
     * Consigne un appel à l'IA (n'interrompt jamais l'appelant).
     * $mesure : succes, duree_ms, tokens_entree, tokens_sortie, cout (calculé
     * depuis les prix du modèle s'il est absent), lignes_proposees,
     * lignes_corrigees, erreur ; facultatifs : image_hash, image_nom, json_brut.
     */
    public static function consigner(int $companyId, ?int $userId, string $usage, array $mesure): void
    {
        self::$dernierId = null;
        try {
            if (!static::tablesPretes()) {
                return;
            }
            $modele = static::pourEntreprise($companyId);
            $entree = (int) ($mesure['tokens_entree'] ?? 0);
            $sortie = (int) ($mesure['tokens_sortie'] ?? 0);
            $cout = $mesure['cout'] ?? ($modele
                ? ($entree * $modele['prix_entree'] + $sortie * $modele['prix_sortie']) / 1_000_000
                : 0);
            $succes = (bool) ($mesure['succes'] ?? false);

            $log = IaLog::create([
                'company_id' => $companyId,
                'user_id' => $userId,
                'usage' => array_key_exists($usage, static::USAGES) ? $usage : 'chat',
                'ai_provider_credential_id' => $modele['credential_id'] ?? null,
                'fournisseur' => $modele['fournisseur'] ?? null,
                'modele' => $modele['modele'] ?? null,
                'prompt_tokens' => $entree ?: null,
                'response_tokens' => $sortie ?: null,
                'duree_ms' => isset($mesure['duree_ms']) ? max(0, (int) $mesure['duree_ms']) : null,
                'cout' => round((float) $cout, 2),
                'lignes_proposees' => max(0, (int) ($mesure['lignes_proposees'] ?? 0)),
                'lignes_corrigees' => isset($mesure['lignes_corrigees']) ? max(0, (int) $mesure['lignes_corrigees']) : null,
                'status' => $succes ? 'success' : 'error',
                'erreur_message' => isset($mesure['erreur']) ? mb_substr((string) $mesure['erreur'], 0, 250) : null,
                'image_hash' => $mesure['image_hash'] ?? null,
                'image_nom' => $mesure['image_nom'] ?? null,
                'json_brut' => $mesure['json_brut'] ?? null,
            ]);
            self::$dernierId = $log->id;
        } catch (\Throwable $e) {
            Log::warning('Consignation IA impossible', ['company_id' => $companyId, 'usage' => $usage, 'exception' => $e->getMessage()]);
        }
    }

    public static function dernierIdConsigne(): ?int
    {
        return self::$dernierId;
    }

    /**
     * Enregistre, au moment de la validation, combien de lignes proposées ont
     * été modifiées par le comptable. Limité à l'entreprise donnée.
     */
    public static function enregistrerCorrections(int $companyId, int $usageId, int $lignesCorrigees, ?int $lignesProposees = null): bool
    {
        $log = IaLog::where('company_id', $companyId)->whereKey($usageId)->first();
        if (!$log) {
            return false;
        }
        $proposees = $lignesProposees ?? (int) $log->lignes_proposees;
        $log->update([
            'lignes_proposees' => max(0, $proposees),
            'lignes_corrigees' => min(max(0, $lignesCorrigees), max(0, $proposees)),
        ]);

        return true;
    }

    /** Estimation grossière des jetons quand le fournisseur ne les renvoie pas. */
    public static function estimerTokens(string $texte): int
    {
        return (int) ceil(mb_strlen($texte) / 4);
    }

    /**
     * Les tables de la configuration IA par entreprise (migration du 09/12/2026)
     * sont-elles en place ? Sans elles, l'IA reste inactive et la page super
     * admin l'explique au lieu d'échouer.
     */
    public static function tablesPretes(): bool
    {
        return \App\Support\SchemaDisponible::table('ia_entreprises')
            && \App\Support\SchemaDisponible::colonne('ia_logs', 'usage')
            && \App\Support\SchemaDisponible::colonne('ai_provider_credentials', 'nom_cle');
    }
}
